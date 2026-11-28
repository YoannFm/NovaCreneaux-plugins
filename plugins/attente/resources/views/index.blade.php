@extends('layouts.app')
@php $pageTitle = "Liste d'attente"; @endphp
@section('content')
<div class="mx-auto" style="max-width:900px">
    <h1 class="h3 mb-3"><i class="bi bi-hourglass-split me-2"></i>Liste d'attente</h1>
    <p class="text-muted">Inscrivez-vous sur un créneau complet : dès qu'une place se libère, elle est attribuée dans l'ordre d'inscription.</p>

    <div class="card mb-4">
        <div class="card-header fw-semibold">Mes inscriptions</div>
        <ul class="list-group list-group-flush">
            @forelse($entries as $entry)
                <li class="list-group-item d-flex justify-content-between align-items-center gap-2 flex-wrap">
                    <span>
                        <strong>{{ $entry->slot->resource->name }}</strong>, {{ $entry->slot->name }}
                        <span class="text-muted">{{ ucfirst($entry->reservation_date->isoFormat('dddd D MMMM')) }}, {{ substr($entry->slot->start_time, 0, 5) }} - {{ substr($entry->slot->end_time, 0, 5) }}</span>
                        <span class="badge bg-secondary ms-1">{{ $entry->position() }}<sup>{{ $entry->position() === 1 ? 're' : 'e' }}</sup> dans la file</span>
                    </span>
                    <form method="POST" action="{{ route('plugin.attente.destroy', $entry->id) }}">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger">Quitter</button>
                    </form>
                </li>
            @empty
                <li class="list-group-item text-muted">Vous n'attendez sur aucun créneau.</li>
            @endforelse
        </ul>
    </div>

    <div class="card">
        <div class="card-header fw-semibold">Créneaux complets</div>
        <ul class="list-group list-group-flush">
            @forelse($full as ['slot' => $slot, 'date' => $date])
                @php $waiting = $entries->first(fn ($e) => $e->slot_id === $slot->id && $e->reservation_date->toDateString() === $date); @endphp
                <li class="list-group-item d-flex justify-content-between align-items-center gap-2 flex-wrap">
                    <span>
                        <strong>{{ $slot->resource->name }}</strong>, {{ $slot->name }}
                        <span class="text-muted">{{ ucfirst(\Carbon\Carbon::parse($date)->isoFormat('dddd D MMMM')) }}, {{ substr($slot->start_time, 0, 5) }} - {{ substr($slot->end_time, 0, 5) }}</span>
                    </span>
                    @if($waiting)
                        <span class="badge bg-info text-dark">Inscription en cours</span>
                    @else
                        <form method="POST" action="{{ route('plugin.attente.store') }}">
                            @csrf
                            <input type="hidden" name="slot_id" value="{{ $slot->id }}">
                            <input type="hidden" name="date" value="{{ $date }}">
                            <button class="btn btn-sm btn-primary"><i class="bi bi-hourglass me-1"></i>M'inscrire</button>
                        </form>
                    @endif
                </li>
            @empty
                <li class="list-group-item text-muted">Aucun créneau complet sur les jours que vous pouvez réserver.</li>
            @endforelse
        </ul>
    </div>
</div>
@endsection
