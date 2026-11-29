{{-- Bandeau de texte qui defile (fixe si l'on a demande moins d'animations). $options : text (variables permises), speed (secondes pour un passage) --}}
@if(trim($options['text']) !== '')
    <div class="screen-ticker" role="marquee"><span style="animation-duration: {{ (int) $options['speed'] }}s;">{{ $options['text'] }}</span></div>
@endif
