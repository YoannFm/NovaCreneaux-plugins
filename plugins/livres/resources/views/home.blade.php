{{-- Bloc de l'accueil : rien (pas de carte) sans livre en cours --}}
@if($loans->isNotEmpty())
    <ul class="list-unstyled mb-2">
        @foreach($loans as $loan)
            <li class="mb-1">
                <strong>{{ $loan->book->title }}</strong> :
                @if($loan->isReserved())
                    à venir chercher avant le {{ $loan->pickup_until->isoFormat('dddd D MMMM') }}
                @elseif($loan->isOverdue())
                    <span class="text-danger fw-semibold">en retard, à rendre depuis le {{ $loan->due_on->isoFormat('D MMMM') }}</span>
                @else
                    à rendre le {{ $loan->due_on->isoFormat('dddd D MMMM') }}
                @endif
            </li>
        @endforeach
    </ul>
    <a href="{{ route('plugin.livres.index') }}" class="small">Voir mes livres <i class="bi bi-arrow-right"></i></a>
@endif
