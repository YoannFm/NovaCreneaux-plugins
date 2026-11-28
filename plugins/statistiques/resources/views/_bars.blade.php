{{-- Barres horizontales sans bibliotheque : $title, $icon, $counts (libelle => nombre). Couleurs du theme (clair et sombre). --}}
@php $max = max([1, ...array_values($counts)]); @endphp
<div class="card h-100">
    <div class="card-header"><h5 class="card-title mb-0"><i class="bi {{ $icon }} me-2"></i>{{ $title }}</h5></div>
    <div class="card-body">
        @forelse($counts as $label => $count)
            <div class="d-flex align-items-center gap-2 mb-2 small">
                <div class="text-truncate" style="width:9rem;flex-shrink:0" title="{{ $label }}">{{ $label }}</div>
                <div class="flex-grow-1 rounded" style="background:var(--light-bg);height:.9rem">
                    <div class="rounded h-100" style="width:{{ round($count * 100 / $max, 1) }}%;background:var(--accent)"></div>
                </div>
                <div class="text-end fw-semibold" style="width:3rem">{{ $count }}</div>
            </div>
        @empty
            <p class="text-muted small mb-0">Aucune réservation sur cette période.</p>
        @endforelse
    </div>
</div>
