<!DOCTYPE html>
<html lang="fr" data-bs-theme="{{ $dark ? 'dark' : 'light' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @if($refresh > 0)
        <meta http-equiv="refresh" content="{{ $refresh }}">
    @endif
    <meta name="robots" content="noindex">
    <title>{{ setting('app_name', 'NovaCreneaux') }}</title>
    @php
        $c = $dark
            ? ['bg' => '#111318', 'card' => '#1c1f26', 'text' => '#f1f3f5', 'muted' => '#9aa3ad', 'line' => '#2c313a']
            : ['bg' => '#f4f5f7', 'card' => '#ffffff', 'text' => '#1a1d23', 'muted' => '#5f6b7a', 'line' => '#e3e6ea'];
    @endphp
    <style>
        {{-- Variables du theme lues par le modele de la page (couleurs vides = celles de l'ecran, clair ou sombre) --}}
        :root { --accent: {{ \App\Support\ThemeSettings::value(\App\Support\ThemeSettings::ACCENT) }}; --card-bg: {{ $c['card'] }}; --text-muted: {{ $c['muted'] }}; }
        * { box-sizing: border-box; }
        body { margin: 0; background: {{ $c['bg'] }}; color: {{ $c['text'] }}; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; font-size: clamp(16px, 1.6vw, 30px); }
        .screen-clock { font-size: 1.6em; font-weight: 700; font-variant-numeric: tabular-nums; line-height: 1.2; }
        .screen-date { color: {{ $c['muted'] }}; }
        .screen-board { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 16em), 1fr)); gap: 1em; }
        .screen-board section { background: {{ $c['card'] }}; border-radius: .6em; padding: .8em 1em; }
        .screen-board h2 { margin: 0 0 .5em; font-size: 1.15em; }
        .slot { display: flex; justify-content: space-between; align-items: center; padding: .45em 0; border-top: 1px solid {{ $c['line'] }}; gap: .6em; }
        .slot.past { opacity: .4; }
        .hours { color: {{ $c['muted'] }}; font-variant-numeric: tabular-nums; }
        .free { font-weight: 700; padding: .15em .6em; border-radius: 1em; white-space: nowrap; }
        .ok { background: #1f8a4c; color: #fff; }
        .low { background: #e0a100; color: #1a1d23; }
        .none { background: #c0392b; color: #fff; }
        .muted { color: {{ $c['muted'] }}; }
        .screen-ticker { overflow: hidden; white-space: nowrap; }
        .screen-ticker span { display: inline-block; padding-left: 100%; animation: screen-ticker linear infinite; }
        @keyframes screen-ticker { from { transform: translateX(0); } to { transform: translateX(-100%); } }
        @media (prefers-reduced-motion: reduce) { .screen-ticker span { animation: none; padding-left: 0; } }
    </style>
</head>
<body>
    {{-- Contenu personnalisable : Paramètres > E-mails, PDF et pages > Écran d'affichage --}}
    @include('documents.page', ['document' => 'affichage.ecran'])
</body>
</html>
