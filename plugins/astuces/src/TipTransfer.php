<?php

namespace NovaPlugin\Astuces;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use NovaPlugin\Astuces\Models\CustomTip;

/**
 * Export et import des astuces en JSON : astuces ajoutees par l'administration et astuces coupees, pour reprendre
 * les memes sur un autre site. L'import ajoute sans rien supprimer : une astuce deja presente (meme endroit, meme
 * texte) est gardee telle quelle. Tout ou rien : un fichier avec une astuce invalide n'importe rien.
 */
class TipTransfer
{
    public const FORMAT = 'novacreneaux-astuces';
    public const VERSION = 1;
    public const MAX_TIPS = 500;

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
        ];
    }

    /** @param  list<string>  $ids  @return list<string> sans les astuces ajoutees ici, dont le numero est propre a chaque site */
    private static function sharedIds(array $ids): array
    {
        return array_values(array_filter($ids, fn (string $id) => ! str_starts_with($id, CustomTip::ID_PREFIX)));
    }

    /**
     * @return array{added: int, kept: int, disabled: int}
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
            'disabled.*' => ['string', 'max:100', 'regex:/^[a-z0-9_.-]+$/'],
        ] + collect(CustomTip::rules())->mapWithKeys(fn ($rules, $field) => ["tips.*.{$field}" => $rules])->all());
        if ($validator->fails()) {
            throw new \InvalidArgumentException('Fichier refusé : ' . $validator->errors()->first());
        }

        return DB::transaction(function () use ($data) {
            $report = ['added' => 0, 'kept' => 0, 'disabled' => 0];
            foreach ($data['tips'] as $tip) {
                $created = CustomTip::firstOrCreate(['place' => $tip['place'], 'text' => $tip['text']],
                    ['url' => $tip['url'] ?? null, 'is_active' => $tip['active'] ?? true]);
                $report[$created->wasRecentlyCreated ? 'added' : 'kept']++;
            }
            foreach (array_diff(self::sharedIds($data['disabled']), $this->book->disabledIds()) as $id) {
                $this->book->setDisabled($id, true);
                $report['disabled']++;
            }

            return $report;
        });
    }
}
