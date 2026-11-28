@php $trend = $summary->trend(); @endphp
<div class="d-flex align-items-baseline gap-2">
    <span class="h2 mb-0">{{ $summary->thisWeek }}</span>
    <span class="text-muted">réservation{{ $summary->thisWeek > 1 ? 's' : '' }} depuis lundi</span>
</div>
<p class="small text-muted mb-2">
    @if($trend === null)
        Rien à comparer avec la semaine passée.
    @else
        <span class="{{ $trend >= 0 ? 'text-success' : 'text-danger' }}"><i class="bi bi-arrow-{{ $trend >= 0 ? 'up' : 'down' }}-right"></i> {{ $trend > 0 ? '+' : '' }}{{ $trend }} %</span>
        par rapport aux mêmes jours de la semaine passée ({{ $summary->lastWeek }}).
    @endif
</p>
@if($summary->topResource !== null)
    <p class="small mb-2">La plus demandée : <strong>{{ $summary->topResource }}</strong> ({{ $summary->topCount }})</p>
@endif
<a href="{{ route('admin.plugin.statistiques.index') }}" class="small">Voir les statistiques <i class="bi bi-arrow-right"></i></a>
