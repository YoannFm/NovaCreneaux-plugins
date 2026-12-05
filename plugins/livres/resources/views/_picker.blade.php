{{--
    Recherche avec suggestions (JSON : id, label, detail, warn, image facultative).
    Avec `name` : choix d'un element (champ cache `name`, son libelle dans `name_label`), comme le planning du site.
    Sans `name` : recherche simple, le champ `query` est rempli avec la suggestion choisie et le formulaire part.
--}}
@php $name ??= null; @endphp
<div data-livres-pick data-url="{{ $url }}">
    @if($name)
        <div data-pick-selected class="d-flex align-items-center gap-2 mb-2 {{ old($name) ? '' : 'd-none' }}">
            <span class="badge bg-primary-subtle text-primary-emphasis fs-6 text-wrap text-start" data-pick-label>{{ old("{$name}_label") }}</span>
            <button type="button" class="btn btn-sm btn-link p-0" data-pick-change>Changer</button>
        </div>
        <input type="hidden" name="{{ $name }}" value="{{ old($name) }}" data-pick-id>
        <input type="hidden" name="{{ $name }}_label" value="{{ old("{$name}_label") }}" data-pick-text>
    @endif
    <input type="search" id="{{ $id }}" class="form-control {{ $name && old($name) ? 'd-none' : '' }}" autocomplete="off"
           @unless($name) name="{{ $query }}" value="{{ $value ?? '' }}" @endunless
           placeholder="{{ $placeholder }}" data-pick-input>
    <div class="list-group mt-1" role="listbox" aria-label="Suggestions" data-pick-results></div>
</div>
@once
<script>
(function () {
    var timers = new WeakMap();

    function choose(box, item) {
        var id = box.querySelector('[data-pick-id]');
        var input = box.querySelector('[data-pick-input]');
        box.querySelector('[data-pick-results]').replaceChildren();
        if (!id) {
            input.value = item.label;
            input.form.submit();
            return;
        }
        id.value = item ? item.id : '';
        box.querySelector('[data-pick-text]').value = item ? item.label : '';
        box.querySelector('[data-pick-label]').textContent = item ? item.label : '';
        box.querySelector('[data-pick-selected]').classList.toggle('d-none', !item);
        input.classList.toggle('d-none', !!item);
        if (!item) { input.value = ''; input.focus(); }
    }

    function show(box, items) {
        var results = box.querySelector('[data-pick-results]');
        results.replaceChildren();
        if (!items.length) {
            var none = document.createElement('div');
            none.className = 'list-group-item small text-muted';
            none.textContent = 'Aucun résultat.';
            results.append(none);
        }
        items.forEach(function (item) {
            // Texte uniquement (textContent) : un titre ne peut pas injecter de HTML
            var button = document.createElement('button');
            button.type = 'button';
            button.className = 'list-group-item list-group-item-action d-flex justify-content-between align-items-center gap-2';
            var label = document.createElement('span');
            label.className = 'd-flex align-items-center gap-2';
            if (item.image) {
                var image = document.createElement('img');
                image.src = item.image;
                image.alt = '';
                image.width = 24;
                image.height = 36;
                image.className = 'rounded border';
                image.style.objectFit = 'cover';
                label.append(image);
            }
            label.append(document.createTextNode(item.label));
            var detail = document.createElement('span');
            detail.className = 'small text-nowrap ' + (item.warn ? 'text-danger' : 'text-muted');
            detail.textContent = item.detail;
            button.append(label, detail);
            button.addEventListener('click', function () { choose(box, item); });
            results.append(button);
        });
    }

    document.addEventListener('input', function (event) {
        var input = event.target.closest('[data-pick-input]');
        if (!input) return;
        var box = input.closest('[data-livres-pick]');
        clearTimeout(timers.get(box));
        var term = input.value.trim();
        if (term.length < 2) { box.querySelector('[data-pick-results]').replaceChildren(); return; }
        timers.set(box, setTimeout(function () {
            var url = new URL(box.dataset.url, window.location.href);
            url.searchParams.set('q', term);
            fetch(url, { headers: { 'Accept': 'application/json' } })
                .then(function (response) { return response.ok ? response.json() : []; })
                .then(function (items) { show(box, items); });
        }, 250));
    });

    document.addEventListener('click', function (event) {
        var change = event.target.closest('[data-pick-change]');
        if (change) choose(change.closest('[data-livres-pick]'), null);
    });
})();
</script>
@endonce
