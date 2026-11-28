<?php

namespace NovaPlugin\Attente;

use App\Events\ReservationCancelled;
use App\Models\Resource;
use App\Models\Slot;
use App\Models\User;
use App\Plugins\PluginSettings;
use App\Services\AvailabilityService;
use App\Services\ReservationService;
use App\Services\SiteNotifier;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use NovaPlugin\Attente\Models\Entry;

/**
 * Liste d'attente : on ne s'inscrit que sur un creneau que le site refuse seulement parce qu'il est complet (memes
 * regles que le bouton Reserver). Quand une place se libere, la premiere personne de la file l'obtient (ou est
 * prevenue), selon le reglage ; une personne qui ne peut plus reserver (limite atteinte, suspension) est passee.
 */
class WaitingList
{
    public const ID = 'attente';
    public const MAIL = 'attente.place';

    public function __construct(
        private ReservationService $reservations,
        private AvailabilityService $availability,
        private PluginSettings $settings,
        private SiteNotifier $notifier,
    ) {}

    /** Creneaux complets ou ce compte pourrait s'inscrire, sur les jours qu'il peut reserver. @return list<array{slot: Slot, date: string}> */
    public function fullSlotsFor(User $user): array
    {
        $resources = Resource::with('activeSlots')->where('is_active', true)->orderBy('name')->get();
        $dates = array_map(fn (int $i) => today()->addDays($i)->toDateString(), range(0, $user->advanceDays()));
        $statuses = $this->reservations->statuses($user, $resources, $dates, $this->availability->freeSpots($resources->flatMap->activeSlots, $dates));

        $full = [];
        foreach ($dates as $date) {
            foreach ($resources as $resource) {
                foreach ($resource->activeSlots->sortBy('start_time') as $slot) {
                    if (($statuses[$slot->id][$date]['code'] ?? null) === 'slot_full') {
                        $full[] = ['slot' => $slot->setRelation('resource', $resource), 'date' => $date];
                    }
                }
            }
        }

        return $full;
    }

    /** @return ?string raison du refus, ou null si la personne est inscrite */
    public function join(User $user, Slot $slot, string $date): ?string
    {
        if (Entry::where('user_id', $user->id)->whereDate('reservation_date', '>=', today()->toDateString())->count() >= $this->setting('max_inscriptions')) {
            return "Vous attendez déjà sur {$this->setting('max_inscriptions')} créneau(x) : quittez une liste d'attente d'abord.";
        }
        $failure = $this->reservations->checkBookable($user, $slot, $date);
        if (($failure['code'] ?? null) !== 'slot_full') {
            return $failure === null ? 'Une place est libre : réservez-la directement.' : $failure['error'];
        }
        Entry::firstOrCreate(['user_id' => $user->id, 'slot_id' => $slot->id, 'reservation_date' => $date]);

        return null;
    }

    /** Une reservation est annulee : la place va a la premiere personne de la file qui peut encore reserver. */
    public function fillFreedPlace(ReservationCancelled $event): void
    {
        $slotId = $event->reservation->slot_id;
        $date = $event->reservation->reservation_date->toDateString();
        // Creneau supprime ou desactive (ses reservations sont annulees avec lui) : plus rien a attendre
        if (! Slot::find($slotId)?->isOpenForBooking()) {
            return;
        }
        $entries = Entry::with('user', 'slot.resource')->queue($slotId, $date)->get()->filter(fn (Entry $entry) => $entry->user?->is_active);

        if ($this->setting('mode') === 'prevenir') {
            $this->warnFirst($entries->whereNull('notified_at'));

            return;
        }
        foreach ($entries as $entry) {
            $result = $this->reservations->create($entry->user, $slotId, $date);
            if ($result['ok']) {
                $this->notifier->send($entry->user, "Place obtenue grâce à la liste d'attente", $this->describe($entry), 'success');

                return;
            }
            if ($result['code'] === 'slot_full') {
                return;
            }
        }
    }

    /** @param  Collection<int, Entry>  $waiting */
    private function warnFirst(Collection $waiting): void
    {
        $entry = $waiting->first();
        if ($entry === null) {
            return;
        }
        $entry->update(['notified_at' => now()]);
        $this->notifier->send($entry->user, "Une place s'est libérée", $this->describe($entry) . "\nRéservez-la vite : la première personne qui la prend l'obtient.", 'info');
        if ($entry->user->wantsMail(self::MAIL)) {
            try {
                Mail::to($entry->user->email)->send(new PlaceFreedMail($entry));
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }

    private function describe(Entry $entry): string
    {
        return "{$entry->slot->resource->name}, {$entry->slot->name}, " . $entry->reservation_date->isoFormat('dddd D MMMM YYYY')
            . ' (' . substr($entry->slot->start_time, 0, 5) . ' - ' . substr($entry->slot->end_time, 0, 5) . ')';
    }

    private function setting(string $key): mixed
    {
        return $this->settings->get(self::ID, $key);
    }
}
