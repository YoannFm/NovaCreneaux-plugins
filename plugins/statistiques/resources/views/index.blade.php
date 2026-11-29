@extends('layouts.admin')
@php $pageTitle = 'Statistiques'; @endphp
@section('content')

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.plugin.statistiques.index') }}" class="row g-3 align-items-end">
            <div class="col-sm-3">
                <label class="form-label" for="from">Du</label>
                <input type="date" id="from" name="from" class="form-control" value="{{ $report->period->from->toDateString() }}">
            </div>
            <div class="col-sm-3">
                <label class="form-label" for="to">Au</label>
                <input type="date" id="to" name="to" class="form-control" value="{{ $report->period->to->toDateString() }}">
            </div>
            <div class="col-sm-4">
                <label class="form-label" for="resource">Ressource</label>
                <select id="resource" name="resource" class="form-select">
                    <option value="">Toutes les ressources</option>
                    @foreach($resources as $item)
                        <option value="{{ $item->id }}" @selected($resource?->id === $item->id)>{{ $item->name }}@if($item->deleted_at) (supprimée)@endif</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-2">
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-funnel"></i> Afficher</button>
            </div>
        </form>
        <div class="d-flex flex-wrap gap-2 mt-3 align-items-center">
            @foreach($shortcuts as $label => $period)
                <a href="{{ route('admin.plugin.statistiques.index', $period->query() + array_filter(['resource' => $resource?->id])) }}" class="btn btn-sm btn-outline-secondary">{{ $label }}</a>
            @endforeach
            <a href="{{ route('admin.plugin.statistiques.export', $report->period->query() + array_filter(['resource' => $resource?->id])) }}" class="btn btn-sm btn-outline-primary ms-sm-auto">
                <i class="bi bi-download"></i> Exporter en CSV
            </a>
            @if($bilan)
                <a href="#bilan" class="btn btn-sm btn-outline-secondary"><i class="bi bi-envelope-paper"></i> Bilan par e-mail</a>
            @endif
        </div>
    </div>
</div>

<p class="text-muted small">
    Période {{ $report->period->label() }} ({{ $report->period->days() }} jours)@if($resource), {{ $resource->name }}@endif.
    Aucun nom n'est affiché ni exporté.
</p>

@php
    $peak = $report->peak();
    $tiles = [
        ['Réservations', $report->total, 'bi-calendar-check', 'primary', null],
        [\Illuminate\Support\Str::ucfirst(\App\Support\Customization::userTermPlural()) . ' différents', $report->people, 'bi-people', 'success', null],
        ['Annulations', $report->cancellations, 'bi-calendar-x', 'danger', $report->cancellations > 0
            ? "{$report->cancellationsBy['user']} par le titulaire, {$report->cancellationsBy['admin']} par l'établissement" : null],
        [$report->period->isDaily() ? 'Jour le plus chargé' : 'Semaine la plus chargée', $peak ? "{$peak['label']} ({$peak['count']})" : '-', 'bi-graph-up-arrow', 'warning', null],
    ];
@endphp
<div class="row g-3 mb-4">
    @foreach($tiles as [$label, $value, $icon, $color, $note])
        <div class="col-6 col-xl-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <h5 class="card-title">{{ $label }}</h5>
                        <i class="bi {{ $icon }} h4 text-{{ $color }}"></i>
                    </div>
                    <div class="h3 mb-0">{{ $value }}</div>
                    @if($note)<div class="small text-muted">{{ $note }}</div>@endif
                </div>
            </div>
        </div>
    @endforeach
</div>

@php $timelineMax = max([1, ...array_values($report->timeline)]); @endphp
<div class="card mb-4">
    <div class="card-header"><h5 class="card-title mb-0"><i class="bi bi-bar-chart me-2"></i>{{ $report->period->isDaily() ? 'Réservations par jour' : 'Réservations par semaine' }}</h5></div>
    <div class="card-body">
        <div class="d-flex align-items-end gap-1" style="height:10rem" role="img" aria-label="Réservations par {{ $report->period->isDaily() ? 'jour' : 'semaine' }}">
            @foreach($report->timeline as $label => $count)
                <div class="flex-fill rounded-top" title="{{ $label }} : {{ $count }}"
                     style="height:{{ max(1, round($count * 100 / $timelineMax)) }}%;background:{{ $count ? 'var(--accent)' : 'var(--border)' }};min-width:2px"></div>
            @endforeach
        </div>
        <div class="d-flex justify-content-between small text-muted mt-1">
            <span>{{ array_key_first($report->timeline) }}</span><span>{{ array_key_last($report->timeline) }}</span>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">@include('statistiques::_bars', ['title' => 'Par ressource', 'icon' => 'bi-collection', 'counts' => $report->byResource])</div>
    <div class="col-lg-6">@include('statistiques::_bars', ['title' => 'Par jour de la semaine', 'icon' => 'bi-calendar-week', 'counts' => $report->byWeekday])</div>
    <div class="col-lg-6">@include('statistiques::_bars', ['title' => 'Par heure de début', 'icon' => 'bi-clock', 'counts' => $report->byHour])</div>
    @if($report->byClass !== null)
        <div class="col-lg-6">@include('statistiques::_bars', ['title' => 'Par ' . \Illuminate\Support\Str::lcfirst($groupLabel), 'icon' => 'bi-mortarboard', 'counts' => $report->byClass])</div>
    @endif
</div>

@if($bilan)
    @include('statistiques::_report', $bilan)
@endif

@endsection
