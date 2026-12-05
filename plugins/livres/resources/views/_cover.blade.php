{{-- Miniature de la couverture (ou une icone), taille en pixels : `size` (largeur), hauteur = 1,5 fois --}}
@php $size ??= 36; @endphp
@if($book->coverUrl())
    <img src="{{ $book->coverUrl() }}" alt="" loading="lazy" width="{{ $size }}" height="{{ (int) ($size * 1.5) }}"
         class="rounded border flex-shrink-0" style="object-fit:cover">
@else
    <span class="rounded border flex-shrink-0 d-inline-flex align-items-center justify-content-center bg-body-tertiary text-body-secondary"
          style="width:{{ $size }}px;height:{{ (int) ($size * 1.5) }}px" aria-hidden="true"><i class="bi bi-book"></i></span>
@endif
