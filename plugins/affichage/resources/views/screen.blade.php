<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="refresh" content="{{ $refresh }}">
    <meta name="robots" content="noindex">
    <title>{{ setting('app_name', 'NovaCreneaux') }}</title>
    @php
        $c = $dark
            ? ['bg' => '#111318', 'card' => '#1c1f26', 'text' => '#f1f3f5', 'muted' => '#9aa3ad', 'line' => '#2c313a']
            : ['bg' => '#f4f5f7', 'card' => '#ffffff', 'text' => '#1a1d23', 'muted' => '#5f6b7a', 'line' => '#e3e6ea'];
    @endphp
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: {{ $c['bg'] }}; color: {{ $c['text'] }}; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; font-size: clamp(16px, 1.6vw, 30px); }
        header { display: flex; justify-content: space-between; align-items: center; padding: 1.2em 1.6em .6em; gap: 1em; flex-wrap: wrap; }
        h1 { margin: 0; font-size: 1.6em; }
        .clock { font-size: 1.6em; font-weight: 700; font-variant-numeric: tabular-nums; }
        .date { color: {{ $c['muted'] }}; }
        main { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 16em), 1fr)); gap: 1em; padding: 0 1.6em 1.6em; }
        section { background: {{ $c['card'] }}; border-radius: .6em; padding: .8em 1em; }
        h2 { margin: 0 0 .5em; font-size: 1.15em; }
        .slot { display: flex; justify-content: space-between; align-items: center; padding: .45em 0; border-top: 1px solid {{ $c['line'] }}; gap: .6em; }
        .slot.past { opacity: .4; }
        .hours { color: {{ $c['muted'] }}; font-variant-numeric: tabular-nums; }
        .free { font-weight: 700; padding: .15em .6em; border-radius: 1em; white-space: nowrap; }
        .ok { background: #1f8a4c; color: #fff; }
        .low { background: #e0a100; color: #1a1d23; }
        .none { background: #c0392b; color: #fff; }
        .muted { color: {{ $c['muted'] }}; }
    </style>
</head>
<body>
<header>
    <h1>{{ setting('app_name', 'NovaCreneaux') }}</h1>
    <div style="text-align:right">
        <div class="clock">{{ $now->format('H:i') }}</div>
        <div class="date">{{ ucfirst($now->isoFormat('dddd D MMMM')) }}</div>
    </div>
</header>
<main>
    @forelse($rows as $resource)
        <section>
            <h2>{{ $resource['name'] }}</h2>
            @if(! $resource['open'])
                <p class="muted">Fermé aujourd'hui</p>
            @else
                @foreach($resource['slots'] as $slot)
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
</main>
</body>
</html>
