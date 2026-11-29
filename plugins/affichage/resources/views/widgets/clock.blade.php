{{-- Heure (et date) au moment de l'affichage ; la page se recharge seule. $options : date --}}
<div class="screen-clock">{{ $now->format('H:i') }}</div>
@if($options['date'])
    <div class="screen-date">{{ ucfirst($now->isoFormat('dddd D MMMM')) }}</div>
@endif
