{{-- Habitudes de reservation d'un compte (API 7, fiche admin). $habits = NovaPlugin\Statistiques\AccountHabits.
     Vue vide si aucune reservation sur l'annee : la fiche ne montre alors pas de carte. --}}
@if($habits->total > 0)
@php
    $jours = [1 => 'Lun', 2 => 'Mar', 3 => 'Mer', 4 => 'Jeu', 5 => 'Ven', 6 => 'Sam', 7 => 'Dim'];
    $joursLongs = [1 => 'le lundi', 2 => 'le mardi', 3 => 'le mercredi', 4 => 'le jeudi', 5 => 'le vendredi', 6 => 'le samedi', 7 => 'le dimanche'];
    $maxHeure = max([1, ...array_values($habits->byHour)]);
    $maxJour = max([1, ...array_values($habits->byWeekday)]);
@endphp
<div class="nc-habits">
    <p class="text-muted small mb-3">
        {{ $habits->total }} réservation{{ $habits->total > 1 ? 's' : '' }} sur les 12 derniers mois.
        @if($habits->peakHours !== null)
            Réserve surtout
            @if($habits->peakHours[1] - $habits->peakHours[0] > 1)
                entre {{ $habits->peakHours[0] }}h et {{ $habits->peakHours[1] }}h,
            @else
                vers {{ $habits->peakHours[0] }}h,
            @endif
        @endif
        @if($habits->peakWeekday !== null)plutôt {{ $joursLongs[$habits->peakWeekday] }}.@endif
    </p>

    <div class="row g-4 mb-4">
        <div class="col-md-6">
            <h6 class="small text-muted text-uppercase mb-2">Heures de réservation</h6>
            @foreach($habits->byHour as $heure => $nombre)
                <div class="d-flex align-items-center gap-2 mb-1" style="font-size:.82rem">
                    <div class="text-end" style="width:2.6rem;flex-shrink:0">{{ $heure }}h</div>
                    <div class="flex-grow-1 rounded" style="background:var(--light-bg);height:.8rem">
                        <div class="rounded h-100" style="width:{{ $nombre === 0 ? 0 : max(3, round($nombre * 100 / $maxHeure)) }}%;background:var(--accent)"></div>
                    </div>
                    <div class="text-end text-muted" style="width:2rem">{{ $nombre ?: '' }}</div>
                </div>
            @endforeach
        </div>
        <div class="col-md-6">
            <h6 class="small text-muted text-uppercase mb-2">Jours de la semaine</h6>
            @foreach($jours as $num => $label)
                <div class="d-flex align-items-center gap-2 mb-1" style="font-size:.82rem">
                    <div class="text-end" style="width:2.6rem;flex-shrink:0">{{ $label }}</div>
                    <div class="flex-grow-1 rounded" style="background:var(--light-bg);height:.8rem">
                        <div class="rounded h-100" style="width:{{ $habits->byWeekday[$num] === 0 ? 0 : max(3, round($habits->byWeekday[$num] * 100 / $maxJour)) }}%;background:var(--accent)"></div>
                    </div>
                    <div class="text-end text-muted" style="width:2rem">{{ $habits->byWeekday[$num] ?: '' }}</div>
                </div>
            @endforeach
        </div>
    </div>

    <h6 class="small text-muted text-uppercase mb-2">Calendrier des réservations</h6>
    <div style="overflow-x:auto">
        <table class="nc-cal" role="presentation">
            <thead>
                <tr>
                    <td class="nc-cal-corner"></td>
                    @foreach($habits->months as $mois)
                        <td colspan="{{ $mois['span'] }}" class="nc-cal-month">{{ $mois['label'] }}</td>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($jours as $num => $label)
                    <tr>
                        <td class="nc-cal-day">@if(in_array($num, [1, 3, 5], true)){{ $label }}@endif</td>
                        @foreach($habits->weeks as $semaine)
                            @php($case = $semaine[$num - 1])
                            @if($case === null)
                                <td><span class="nc-dot nc-empty"></span></td>
                            @else
                                <td><span class="nc-dot nc-{{ $case['state'] }}{{ $case['state'] === 'reserved' ? ' nc-l' . $case['level'] : '' }}"
                                    title="{{ \Carbon\CarbonImmutable::parse($case['date'])->translatedFormat('D d/m/Y') }} : {{ $case['state'] === 'closed' ? 'fermé' : $case['count'] . ' réservation' . ($case['count'] > 1 ? 's' : '') }}"></span></td>
                            @endif
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="d-flex align-items-center gap-3 mt-2 small text-muted flex-wrap">
        <span class="d-inline-flex align-items-center gap-1">Moins <span class="nc-dot nc-open"></span><span class="nc-dot nc-reserved nc-l1"></span><span class="nc-dot nc-reserved nc-l2"></span><span class="nc-dot nc-reserved nc-l3"></span><span class="nc-dot nc-reserved nc-l4"></span> Plus</span>
        <span class="d-inline-flex align-items-center gap-1"><span class="nc-dot nc-open"></span> Ouvert, sans réservation</span>
        <span class="d-inline-flex align-items-center gap-1"><span class="nc-dot nc-closed"></span> Établissement fermé</span>
    </div>
</div>

<style>
    .nc-habits .nc-cal { border-collapse:separate; border-spacing:3px; }
    .nc-habits .nc-cal-month { font-size:.72rem; color:var(--text-muted); text-align:left; padding:0 0 2px 1px; }
    .nc-habits .nc-cal-day { font-size:.68rem; color:var(--text-muted); padding-right:4px; text-align:right; white-space:nowrap; }
    .nc-habits .nc-cal-corner { width:1.8rem; }
    .nc-habits .nc-dot { display:inline-block; width:11px; height:11px; border-radius:2px; background:var(--nc-empty); vertical-align:middle; }
    .nc-habits .nc-empty { background:transparent; }
    .nc-habits .nc-open { background:var(--nc-open); }
    .nc-habits .nc-closed { background:var(--nc-closed); }
    .nc-habits .nc-l1 { background:#9be9a8; }
    .nc-habits .nc-l2 { background:#40c463; }
    .nc-habits .nc-l3 { background:#30a14e; }
    .nc-habits .nc-l4 { background:#216e39; }
    .nc-habits { --nc-open:#ebedf0; --nc-closed:#f3c6c6; }
    [data-bs-theme="dark"] .nc-habits { --nc-open:#2d333b; --nc-closed:#5a2b2b; }
    [data-bs-theme="dark"] .nc-habits .nc-l1 { background:#0e4429; }
    [data-bs-theme="dark"] .nc-habits .nc-l2 { background:#006d32; }
    [data-bs-theme="dark"] .nc-habits .nc-l3 { background:#26a641; }
    [data-bs-theme="dark"] .nc-habits .nc-l4 { background:#39d353; }
</style>
@endif
