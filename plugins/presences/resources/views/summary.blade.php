@extends('layouts.admin')
@php $pageTitle = 'Absences'; @endphp
@section('content')

<div class="card mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.plugin.presences.summary') }}" class="row g-3 align-items-end">
            <div class="col-sm-4"><label class="form-label" for="from">Du</label>
                <input type="date" id="from" name="from" value="{{ $from->toDateString() }}" class="form-control"></div>
            <div class="col-sm-4"><label class="form-label" for="to">Au</label>
                <input type="date" id="to" name="to" value="{{ $to->toDateString() }}" class="form-control"></div>
            <div class="col-sm-4"><button class="btn btn-primary w-100"><i class="bi bi-funnel"></i> Afficher</button></div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table mb-0 align-middle">
                <thead class="table-light">
                    <tr><th>Nom</th><th>{{ \App\Support\Customization::get('group_label') }}</th><th class="text-end">Séances pointées</th><th class="text-end">Absences</th><th class="text-end">Taux d'absence</th></tr>
                </thead>
                <tbody>
                @forelse($rows as $row)
                    <tr>
                        <td>{{ $row['user']->name }}</td>
                        <td class="text-muted">{{ $row['user']->classe ?: '-' }}</td>
                        <td class="text-end">{{ $row['marked'] }}</td>
                        <td class="text-end fw-semibold {{ $row['absent'] ? 'text-danger' : '' }}">{{ $row['absent'] }}</td>
                        <td class="text-end">{{ round($row['absent'] * 100 / $row['marked']) }} %</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">Aucun appel sur cette période.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@endsection
