<?php

namespace NovaPlugin\Astuces;

use App\Plugins\PluginTips;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use NovaPlugin\Astuces\Models\CustomTip;

/**
 * Export et import des astuces en JSON : astuces ajoutees par l'administration, astuces coupees, et pour celles du site
 * et des extensions les textes et liens changes et l'affichage permanent (`texts` depuis 1.1.0, `links` depuis 1.2.0,
 * `always` depuis 1.2.1 : un fichier plus ancien n'en a pas), pour reprendre les memes sur un autre site. L'import
 * ajoute sans rien supprimer : une astuce deja presente (meme endroit, meme texte) et une astuce deja changee sur ce
 * site sont gardees telles quelles. Tout ou rien : un fichier avec une astuce invalide n'importe rien.
 */
class TipTransfer
{
    public const FORMAT = 'novacreneaux-astuces';
    public const VERSION = 1;
    public const MAX_TIPS = 500;
    /** Identifiant d'une astuce declaree (`extension.cle`) */
    private const ID_REGEX = '/^[a-z0-9_.-]{1,100}$/';

    public function __construct(private TipBook $book) {}

    public function export(): array
    {
        return [
            'format' => self::FORMAT,
            'version' => self::VERSION,
            'tips' => CustomTip::orderBy('id')->get()->map(fn (CustomTip $tip) => [
                'place' => $tip->place, 'text' => $tip->text, 'url' => $tip->url, 'active' => $tip->is_active,
            ])->all(),
            'disabled' => self::sharedIds($this->book->disabledIds()),
            ...$this->overridesExport(),
        ];
    }

    /** @return array{texts: array<string, string>, links: array<string, string>, always: list<string>} choix faits ici, par astuce */
    private function overridesExport(): array
    {
        $overrides = array_filter($this->book->overrides(), self::isShared(...), ARRAY_FILTER_USE_KEY);

        return [
            'texts' => array_filter(array_map(fn (array $override) => $override['text'], $overrides)),
            'links' => array_filter(array_map(fn (array $override) => $override['url'], $overrides)),
            'always' => array_keys(array_filter($overrides, fn (array $override) => $override['always'])),
        ];
    }

    /** @param  list<string>  $ids  @return list<string> sans les astuces ajoutees ici, dont le numero est propre a chaque site */
    private static function sharedIds(array $ids): array
    {
        return array_values(array_filter($ids, self::isShared(...)));
    }

    private static function isShared(string $id): bool
    {
        return ! str_starts_with($id, CustomTip::ID_PREFIX);
    }

    /**
     * @return array{added: int, kept: int, disabled: int, changed: int}
     * @throws \InvalidArgumentException fichier illisible ou invalide (message pour l'administrateur)
     */
    public function import(string $json): array
    {
        $data = json_decode($json, true);
        if (! is_array($data) || ($data['format'] ?? null) !== self::FORMAT || ($data['version'] ?? null) !== self::VERSION) {
            throw new \InvalidArgumentException('Ce fichier n\'est pas un export d\'astuces.');
        }
        $validator = Validator::make($data, [
            'tips' => ['present', 'array', 'max:' . self::MAX_TIPS],
            'tips.*' => ['array'],
            'tips.*.active' => ['boolean'],
            'disabled' => ['present', 'array', 'max:' . self::MAX_TIPS],
            'disabled.*' => ['string', 'regex:' . self::ID_REGEX],
            'texts' => ['sometimes', 'array', 'max:' . self::MAX_TIPS],
            'texts.*' => ['string', 'max:' . PluginTips::TEXT_MAX, 'regex:/\S/', TipText::textRule()],
            'links' => ['sometimes', 'array', 'max:' . self::MAX_TIPS],
            'links.*' => array_values(array_diff(TipText::urlRules(), ['nullable'])),
            'always' => ['sometimes', 'array', 'max:' . self::MAX_TIPS],
            'always.*' => ['string', 'regex:' . self::ID_REGEX],
        ] + collect(CustomTip::rules())->mapWithKeys(fn ($rules, $field) => ["tips.*.{$field}" => $rules])->all());
        $overridden = [...array_keys($data['texts'] ?? []), ...array_keys($data['links'] ?? []), ...($data['always'] ?? [])];
        $badIds = array_filter($overridden, fn ($id) => ! is_string($id) || ! preg_match(self::ID_REGEX, $id));
        if ($validator->fails() || $badIds !== []) {
            throw new \InvalidArgumentException('Fichier refusé : ' . ($validator->errors()->first() ?: 'identifiant d\'astuce invalide.'));
        }

        return DB::transaction(function () use ($data, $overridden) {
            $report = ['added' => 0, 'kept' => 0, 'disabled' => 0, 'changed' => 0];
            foreach ($data['tips'] as $tip) {
                $created = CustomTip::firstOrCreate(['place' => $tip['place'], 'text' => $tip['text']],
                    ['url' => $tip['url'] ?? null, 'is_active' => $tip['active'] ?? true]);
                $report[$created->wasRecentlyCreated ? 'added' : 'kept']++;
            }
            foreach (array_diff(self::sharedIds($data['disabled']), $this->book->disabledIds()) as $id) {
                $this->book->setDisabled($id, true);
                $report['disabled']++;
            }
            foreach (array_diff(self::sharedIds(array_unique($overridden)), array_keys($this->book->overrides())) as $id) {
                $this->book->setOverride($id, $data['texts'][$id] ?? null, $data['links'][$id] ?? null, in_array($id, $data['always'] ?? [], true));
                $report['changed']++;
            }

            return $report;
        });
    }
}
