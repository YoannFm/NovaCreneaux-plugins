{{--
    Astuces « Le saviez-vous ? » : une a la fois, fleches pour passer aux autres. Variables : $tips (liste
    [html echappe, key, up, down, mine] ; vide : rien), $delay (secondes entre deux astuces, 0 : fleches seulement ;
    le defilement s'arrete sous la souris ou le clavier), $apparence (presentation choisie dans les reglages :
    simple, grand ou accent ; une valeur vide se lit comme « grand »), $profileHint (rappel du choix de Mon profil).
--}}
@if($tips !== [])
<div data-nc-astuces @if($delay > 0 && count($tips) > 1) data-nc-astuces-delay="{{ $delay }}" @endif>
    @foreach($tips as $tip)
        <div data-nc-astuce @if(! $loop->first) hidden @endif>
            <div @class(['nc-astuce-accent p-3 rounded' => $apparence === 'accent'])>
                <p @class(['fs-5 lh-base' => $apparence !== 'simple', 'mb-0'])>{!! $tip['html'] !!}</p>
                @if($tip['key'])
                <div class="d-flex align-items-center flex-wrap gap-2 mt-3" data-nc-votes>
                    <span class="small text-muted">Cette astuce vous est utile ?</span>
                    @foreach([1 => ['bi-hand-thumbs-up', 'btn-success', "J'aime cette astuce", 'up'], -1 => ['bi-hand-thumbs-down', 'btn-danger', "Je n'aime pas cette astuce", 'down']] as $value => $button)
                        <form method="POST" action="{{ route('plugin.astuces.vote') }}" class="d-inline" data-nc-vote-form>
                            @csrf
                            <input type="hidden" name="key" value="{{ $tip['key'] }}">
                            <input type="hidden" name="value" value="{{ $value }}">
                            <button type="submit" class="btn btn-sm {{ $tip['mine'] === $value ? $button[1] : 'btn-outline-secondary' }}"
                                    data-nc-vote-btn="{{ $value }}" aria-pressed="{{ $tip['mine'] === $value ? 'true' : 'false' }}" aria-label="{{ $button[2] }}">
                                <i class="bi {{ $button[0] }}"></i> <span data-nc-vote-{{ $button[3] }}>{{ $tip[$button[3]] }}</span>
                            </button>
                        </form>
                    @endforeach
                </div>
                @endif
            </div>
        </div>
    @endforeach
    @if(count($tips) > 1 || $profileHint)
    <div @class(['d-flex align-items-center flex-wrap gap-2 mt-3', 'pt-3 border-top' => $apparence !== 'accent'])>
        @if($profileHint)
        <p class="small text-muted mb-0">Vous pouvez désactiver ces astuces dans <a href="{{ route('profile.edit') }}">Mon profil</a>.</p>
        @endif
        @if(count($tips) > 1)
        <div class="d-flex align-items-center gap-2 ms-auto">
            <button type="button" class="btn btn-sm btn-outline-secondary" data-nc-astuce-move="-1" aria-label="Astuce précédente"><i class="bi bi-chevron-left"></i></button>
            <span class="small text-muted" data-nc-astuce-count>1 / {{ count($tips) }}</span>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-nc-astuce-move="1" aria-label="Astuce suivante"><i class="bi bi-chevron-right"></i></button>
        </div>
        @endif
    </div>
    @endif
</div>
@once
<style>
[data-nc-astuces] a { color: var(--accent-text); font-weight: 600; }
[data-nc-astuce] .nc-astuce-accent { background: var(--light-bg); border-left: 3px solid var(--accent); }
</style>
<script>
(function () {
    function move(box, step) {
        var tips = box.querySelectorAll('[data-nc-astuce]');
        var current = Array.prototype.findIndex.call(tips, function (tip) { return !tip.hidden; });
        var next = (current + step + tips.length) % tips.length;
        tips[current].hidden = true;
        tips[next].hidden = false;
        box.querySelector('[data-nc-astuce-count]').textContent = (next + 1) + ' / ' + tips.length;
    }
    document.addEventListener('click', function (event) {
        var button = event.target.closest('[data-nc-astuce-move]');
        var box = button && button.closest('[data-nc-astuces]');
        if (box) move(box, Number(button.dataset.ncAstuceMove));
    });
    document.querySelectorAll('[data-nc-astuces-delay]').forEach(function (box) {
        // Pas de changement sous la souris ou le clavier : la personne lit ou va cliquer
        setInterval(function () {
            if (!box.matches(':hover') && !box.contains(document.activeElement)) move(box, 1);
        }, Number(box.dataset.ncAstucesDelay) * 1000);
    });

    // Vote sans recharger la page : on met a jour les totaux et le bouton choisi ; en cas d'echec, envoi normal du formulaire
    function setState(group, value, active) {
        var btn = group.querySelector('[data-nc-vote-btn="' + value + '"]');
        btn.classList.toggle(value === 1 ? 'btn-success' : 'btn-danger', active);
        btn.classList.toggle('btn-outline-secondary', !active);
        btn.setAttribute('aria-pressed', active ? 'true' : 'false');
    }
    document.addEventListener('submit', function (event) {
        var form = event.target.closest('[data-nc-vote-form]');
        if (!form) return;
        event.preventDefault();
        var group = form.closest('[data-nc-votes]');
        fetch(form.action, {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            body: new FormData(form)
        }).then(function (response) { return response.ok ? response.json() : Promise.reject(); })
          .then(function (data) {
            group.querySelector('[data-nc-vote-up]').textContent = data.up;
            group.querySelector('[data-nc-vote-down]').textContent = data.down;
            setState(group, 1, data.mine === 1);
            setState(group, -1, data.mine === -1);
          }).catch(function () { form.submit(); });
    });
})();
</script>
@endonce
@endif
