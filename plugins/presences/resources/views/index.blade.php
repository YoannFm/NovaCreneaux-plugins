@extends('layouts.admin')
@php $pageTitle = 'Appel'; $groupLabel = \App\Support\Customization::get('group_label'); @endphp
@section('content')

<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <a class="btn btn-outline-secondary btn-sm" href="{{ route('admin.plugin.presences.index', ['date' => $day->subDay()->toDateString()]) }}" title="Jour précédent"><i class="bi bi-chevron-left"></i></a>
    <form method="GET" action="{{ route('admin.plugin.presences.index') }}" class="d-flex gap-2">
        <input type="date" name="date" value="{{ $day->toDateString() }}" max="{{ today()->toDateString() }}" class="form-control form-control-sm" aria-label="Jour">
        <button class="btn btn-sm btn-primary">Afficher</button>
    </form>
    @if($day->lt(today()))
        <a class="btn btn-outline-secondary btn-sm" href="{{ route('admin.plugin.presences.index', ['date' => $day->addDay()->toDateString()]) }}" title="Jour suivant"><i class="bi bi-chevron-right"></i></a>
    @endif
    <span class="ms-sm-2 fw-semibold">{{ ucfirst($day->isoFormat('dddd D MMMM YYYY')) }}</span>
</div>

@if($slots->isEmpty())
    <div class="card"><div class="card-body text-muted">Aucune réservation ce jour-là.</div></div>
@else
<form method="POST" action="{{ route('admin.plugin.presences.store') }}">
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
                        <thead class="table-light"><tr><th>Nom</th><th>{{ $groupLabel }}</th><th class="text-end">Présence</th></tr></thead>
                        <tbody>
                        @foreach($reservations->sortBy(fn ($r) => $r->user->name) as $reservation)
                            @php $current = $marks[$reservation->id] ?? ''; $name = "marks[{$reservation->id}]"; @endphp
                            <tr>
                                <td>{{ $reservation->user->name }}</td>
                                <td class="text-muted">{{ $reservation->user->classe ?: '-' }}</td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm" role="group" aria-label="Présence de {{ $reservation->user->name }}">
                                        @foreach(['present' => ['Présent', 'success'], 'absent' => ['Absent', 'danger'], '' => ['Non pointé', 'secondary']] as $value => [$label, $color])
                                            <input type="radio" class="btn-check" name="{{ $name }}" value="{{ $value }}" id="m{{ $reservation->id }}-{{ $value ?: 'none' }}" autocomplete="off" @checked($current === $value)>
                                            <label class="btn btn-outline-{{ $color }}" for="m{{ $reservation->id }}-{{ $value ?: 'none' }}">{{ $label }}</label>
                                        @endforeach
                                    </div>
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
</form>
@endif

@endsection
