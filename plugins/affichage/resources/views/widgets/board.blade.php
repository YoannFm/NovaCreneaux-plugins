{{-- Places libres de chaque creneau du jour, une carte par ressource (aucun nom). $options : past (creneaux termines), closed (ressources fermees) --}}
<div class="screen-board">
    @php $shown = array_filter($rows, fn ($resource) => $resource['open'] || $options['closed']); @endphp
    @forelse($shown as $resource)
        <section>
            <h2>{{ $resource['name'] }}</h2>
            @if(! $resource['open'])
                <p class="muted">Fermé aujourd'hui</p>
            @else
                @foreach($resource['slots'] as $slot)
                    @continue($slot['state'] === 'past' && ! $options['past'])
                    <div class="slot {{ $slot['state'] }}">
                        <span>{{ $slot['name'] }} <span class="hours">{{ $slot['start'] }} - {{ $slot['end'] }}</span></span>
                        @if($slot['state'] === 'past')
                            <span class="muted">Terminé</span>
                        @else
                            @php $class = $slot['free'] === 0 ? 'none' : ($slot['free'] * 4 <= $slot['capacity'] ? 'low' : 'ok'); @endphp
                            <span class="free {{ $class }}">{{ $slot['free'] === 0 ? 'Complet' : $slot['free'] . ' place' . ($slot['free'] > 1 ? 's' : '') }}</span>
                        @endif
                    </div>
                @endforeach
            @endif
        </section>
    @empty
        <section><p class="muted">Aucune ressource ouverte.</p></section>
    @endforelse
</div>
