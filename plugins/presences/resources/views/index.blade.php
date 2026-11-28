@extends('layouts.admin')
@php
    $pageTitle = 'Appel';
    $groupLabel = \App\Support\Customization::get('group_label');
    $dayUrl = fn ($d) => route('admin.plugin.presences.index', ['date' => $d->toDateString()]);
    // Statut => [libelle, couleur du bouton] ; '' = non pointe
    $colors = ['present' => 'success', 'absent' => 'danger', 'excused' => 'primary', '' => 'secondary'];
    $choices = [];
    foreach (\NovaPlugin\Presences\Models\Mark::LABELS + ['' => \NovaPlugin\Presences\Models\Mark::UNMARKED_LABEL] as $value => $label) {
        $choices[$value] = [$label, $colors[$value]];
    }
@endphp
@section('content')

{{-- Barre de navigation : un jour a la fois, comme le planning des reservations --}}
<div class="card mb-3">
    <div class="card-body d-flex flex-wrap align-items-center gap-3">
        <div class="d-flex align-items-center gap-2">
            <a href="{{ $dayUrl($day->subDay()) }}" class="btn btn-outline-secondary" id="day-prev" title="Jour précédent (flèche gauche)" aria-label="Jour précédent">
                <i class="bi bi-chevron-left"></i>
            </a>
            <div class="text-center px-2" style="min-width:13rem;">
                <div class="fw-semibold" style="font-size:1.1rem;">{{ ucfirst($day->isoFormat('dddd D MMMM YYYY')) }}</div>
                <div class="small text-muted">@if($day->isToday()) Aujourd'hui @elseif($day->isYesterday()) Hier @else &nbsp; @endif</div>
            </div>
            @if($day->lt(today()))
                <a href="{{ $dayUrl($day->addDay()) }}" class="btn btn-outline-secondary" id="day-next" title="Jour suivant (flèche droite)" aria-label="Jour suivant">
                    <i class="bi bi-chevron-right"></i>
                </a>
                <a href="{{ $dayUrl(today()) }}" class="btn btn-sm btn-link">Aujourd'hui</a>
            @else
                <span class="btn btn-outline-secondary disabled" aria-hidden="true"><i class="bi bi-chevron-right"></i></span>
            @endif
        </div>
        <form method="GET" class="d-flex align-items-center gap-2" id="day-form">
            <input type="date" name="date" class="form-control form-control-sm" value="{{ $day->toDateString() }}" max="{{ today()->toDateString() }}" aria-label="Aller à la date" style="width:auto;">
            <noscript><button type="submit" class="btn btn-sm btn-primary">Afficher</button></noscript>
        </form>
        <button type="button" class="btn btn-sm btn-outline-secondary ms-lg-auto" data-bs-toggle="collapse" data-bs-target="#export-panel" aria-expanded="false" aria-controls="export-panel">
            <i class="bi bi-download me-1"></i> Exporter
        </button>
    </div>
    <div class="collapse border-top" id="export-panel">
        <form method="GET" action="{{ route('admin.plugin.presences.export') }}" class="card-body row g-2 align-items-end" id="export-form">
            <div class="col-6 col-md-2"><label class="form-label small" for="export-from">Du</label>
                <input type="date" id="export-from" name="from" value="{{ $day->toDateString() }}" max="{{ today()->toDateString() }}" class="form-control form-control-sm"></div>
            <div class="col-6 col-md-2"><label class="form-label small" for="export-to">Au</label>
                <input type="date" id="export-to" name="to" value="{{ $day->toDateString() }}" max="{{ today()->toDateString() }}" class="form-control form-control-sm"></div>
            <div class="col-6 col-md-2"><label class="form-label small" for="export-format">Format</label>
                <select id="export-format" name="format" class="form-select form-select-sm">
                    @foreach(\NovaPlugin\Presences\AttendanceExport::FORMATS as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                </select></div>
            <div class="col-6 col-md-3" id="export-layout-field"><label class="form-label small" for="export-layout">Mise en page du PDF</label>
                <select id="export-layout" name="layout" class="form-select form-select-sm">
                    @foreach(\NovaPlugin\Presences\AttendanceExport::LAYOUTS as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                </select></div>
            <div class="col-12 col-md-3"><button type="submit" class="btn btn-sm btn-primary w-100"><i class="bi bi-download me-1"></i> Télécharger</button></div>
        </form>
    </div>
</div>

@if($slots->isEmpty())
    <div class="card mb-4"><div class="card-body text-muted">Aucune réservation ce jour-là.</div></div>
@else
<form method="POST" action="{{ route('admin.plugin.presences.store') }}" class="mb-4">
    @csrf
    <input type="hidden" name="date" value="{{ $day->toDateString() }}">
    @foreach($slots as $reservations)
        @php $slot = $reservations->first()->slot; @endphp
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between flex-wrap gap-2">
                <span class="fw-semibold">{{ $slot->resource->name }} - {{ $slot->name }}</span>
                <span class="text-muted small">{{ substr($slot->start_time, 0, 5) }} - {{ substr($slot->end_time, 0, 5) }}</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table mb-0 align-middle">
                        <thead class="table-light"><tr><th>Nom</th><th>{{ $groupLabel }}</th><th>Présence</th><th style="min-width:14rem">Remarque</th></tr></thead>
                        <tbody>
                        @foreach($reservations->sortBy(fn ($r) => $r->user->name) as $reservation)
                            @php $mark = $marks[$reservation->id] ?? null; $current = $mark?->status ?? ''; $id = $reservation->id; @endphp
                            <tr>
                                <td>{{ $reservation->user->name }}</td>
                                <td class="text-muted">{{ $reservation->user->classe ?: '-' }}</td>
                                <td class="text-nowrap">
                                    <div class="btn-group btn-group-sm" role="group" aria-label="Présence de {{ $reservation->user->name }}">
                                        @foreach($choices as $value => [$label, $color])
                                            <input type="radio" class="btn-check" name="marks[{{ $id }}]" value="{{ $value }}" id="m{{ $id }}-{{ $value ?: 'none' }}" autocomplete="off" @checked($current === $value)>
                                            <label class="btn btn-outline-{{ $color }}" for="m{{ $id }}-{{ $value ?: 'none' }}">{{ $label }}</label>
                                        @endforeach
                                    </div>
                                </td>
                                <td>
                                    <input type="text" name="notes[{{ $id }}]" value="{{ $mark?->note }}" maxlength="{{ \NovaPlugin\Presences\Models\Mark::NOTE_MAX }}"
                                           class="form-control form-control-sm" placeholder="Justificatif, retard..." aria-label="Remarque pour {{ $reservation->user->name }}">
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endforeach
    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Enregistrer l'appel</button>
    <span class="small text-muted ms-2">Une ligne « Non pointé » est effacée, remarque comprise.</span>
</form>
@endif

<div class="card">
    <div class="card-header d-flex justify-content-between flex-wrap gap-2">
        <span class="fw-semibold"><i class="bi bi-person-x me-1"></i> Absences des {{ $summaryDays }} derniers jours</span>
        <span class="text-muted small">du {{ $day->subDays($summaryDays - 1)->format('d/m/Y') }} au {{ $day->format('d/m/Y') }}</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table mb-0 align-middle">
                <thead class="table-light">
                    <tr><th>Nom</th><th>{{ $groupLabel }}</th><th class="text-end">Séances pointées</th><th class="text-end">Absences</th><th class="text-end">dont justifiées</th></tr>
                </thead>
                <tbody>
                @forelse($summary as $row)
                    <tr>
                        <td>{{ $row['user']->name }}</td>
                        <td class="text-muted">{{ $row['user']->classe ?: '-' }}</td>
                        <td class="text-end">{{ $row['marked'] }}</td>
                        <td class="text-end fw-semibold {{ $row['absent'] ? 'text-danger' : '' }}">{{ $row['absent'] + $row['excused'] }}</td>
                        <td class="text-end">{{ $row['excused'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">Aucune absence sur cette période.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@endsection

@push('footer-scripts')
<script>
(function () {
    // La mise en page ne concerne que le PDF
    var format = document.getElementById('export-format');
    var layoutField = document.getElementById('export-layout-field');
    var syncLayout = function () { layoutField.classList.toggle('d-none', format.value !== 'pdf'); };
    format.addEventListener('change', syncLayout);
    syncLayout();

    // La date choisie s'affiche aussitot
    var form = document.getElementById('day-form');
    form.querySelector('input').addEventListener('change', function () { form.submit(); });

    // Fleches du clavier : jour precedent ou suivant (sauf pendant une saisie)
    document.addEventListener('keydown', function (event) {
        if (event.altKey || event.ctrlKey || event.metaKey) return;
        if (/^(INPUT|SELECT|TEXTAREA)$/.test(document.activeElement.tagName)) return;
        if (event.key === 'ArrowLeft') document.getElementById('day-prev').click();
        if (event.key === 'ArrowRight') document.getElementById('day-next')?.click();
    });
})();
</script>
@endpush
