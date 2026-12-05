@php $action = $edited ? route('admin.plugin.livres.books.update', $edited) : route('admin.plugin.livres.books.store', $resource); @endphp
<div class="card h-100" id="livre">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0"><i class="bi bi-{{ $edited ? 'pencil' : 'plus-circle' }} me-1"></i> {{ $edited ? 'Modifier le livre' : 'Ajouter un livre' }}</h5>
        @if($edited)<a href="{{ route('admin.plugin.livres.index', ['ressource' => $resource->id]) }}" class="small">Annuler</a>@endif
    </div>
    <div class="card-body">
        <form method="POST" action="{{ $action }}" class="row g-3" id="book-form" enctype="multipart/form-data">
            @csrf
            @if($edited) @method('PUT') @endif
            <div class="col-12">
                <label class="form-label" for="isbn">ISBN</label>
                <div class="input-group">
                    <input type="text" id="isbn" name="isbn" class="form-control @error('isbn') is-invalid @enderror" maxlength="20"
                           value="{{ old('isbn', $edited?->isbn) }}" placeholder="978..." inputmode="numeric">
                    <button type="button" class="btn btn-outline-secondary" data-isbn-fill data-url="{{ route('admin.plugin.livres.isbn') }}">
                        <i class="bi bi-magic"></i> Remplir
                    </button>
                    @error('isbn')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="form-text" data-isbn-status>Facultatif. « Remplir » cherche le titre, l'auteur et l'éditeur (Open Library, puis Google Books).</div>
            </div>
            <div class="col-md-7">
                <label class="form-label" for="title">Titre</label>
                <input type="text" id="title" name="title" class="form-control @error('title') is-invalid @enderror" maxlength="255" required value="{{ old('title', $edited?->title) }}">
                @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-5">
                <label class="form-label" for="author">Auteur</label>
                <input type="text" id="author" name="author" class="form-control @error('author') is-invalid @enderror" maxlength="255" value="{{ old('author', $edited?->author) }}">
                @error('author')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-7">
                <label class="form-label" for="publisher">Éditeur</label>
                <input type="text" id="publisher" name="publisher" class="form-control @error('publisher') is-invalid @enderror" maxlength="255" value="{{ old('publisher', $edited?->publisher) }}">
                @error('publisher')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-5">
                <label class="form-label" for="edition">Édition</label>
                <input type="text" id="edition" name="edition" class="form-control @error('edition') is-invalid @enderror" maxlength="100" value="{{ old('edition', $edited?->edition) }}" placeholder="2021, poche...">
                @error('edition')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            @if($catalog->byCopies())
                <div class="col-12">
                    <label class="form-label" for="new_copies">{{ $edited ? 'Ajouter des exemplaires' : 'Exemplaires' }}</label>
                    <textarea id="new_copies" name="new_copies" rows="3" class="form-control @error('new_copies') is-invalid @enderror" placeholder="Un code par ligne (cote ou code-barres)">{{ old('new_copies') }}</textarea>
                    @error('new_copies')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            @else
                <div class="col-md-4">
                    <label class="form-label" for="quantity">Quantité</label>
                    <input type="number" id="quantity" name="quantity" class="form-control @error('quantity') is-invalid @enderror" min="0" max="9999" required value="{{ old('quantity', $edited?->quantity ?? 1) }}">
                    @error('quantity')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            @endif
            <div class="col-12">
                <label class="form-label" for="cover">Couverture</label>
                <div class="d-flex align-items-center gap-3">
                    <span data-cover-slot data-url="{{ route('admin.plugin.livres.isbn-cover') }}" data-isbn="{{ $edited?->isbn }}" data-has-cover="{{ $edited?->cover ? 1 : 0 }}">
                        @include('livres::_cover', ['book' => $edited ?? new \NovaPlugin\Livres\Models\Book(), 'size' => 48])
                    </span>
                    <div class="flex-grow-1">
                        <input type="file" id="cover" name="cover" accept="image/jpeg,image/png,image/gif,image/webp" class="form-control @error('cover') is-invalid @enderror">
                        @error('cover')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        @if($edited?->cover)
                            <div class="form-check mt-1">
                                <input type="hidden" name="remove_cover" value="0">
                                <input class="form-check-input" type="checkbox" id="remove_cover" name="remove_cover" value="1">
                                <label class="form-check-label small" for="remove_cover">Retirer la couverture</label>
                            </div>
                        @else
                            <div class="form-text">Facultatif. Sans image, elle est cherchée d'après l'ISBN : « Remplir » la montre tout de suite.</div>
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-12">
                <button class="btn btn-primary"><i class="bi bi-check-lg"></i> {{ $edited ? 'Enregistrer' : 'Ajouter' }}</button>
            </div>
        </form>

        @if($edited && $catalog->byCopies())
            <h6 class="mt-4">Exemplaires ({{ $edited->copies->count() }})</h6>
            <div class="d-flex flex-wrap gap-2">
                @forelse($edited->copies as $copy)
                    <form method="POST" action="{{ route('admin.plugin.livres.copies.destroy', $copy) }}" class="d-inline" onsubmit="return confirm('Supprimer cet exemplaire ?')">
                        @csrf @method('DELETE')
                        <span class="badge bg-secondary-subtle text-secondary-emphasis fs-6 fw-normal">
                            {{ $copy->code }}
                            <button class="btn btn-link btn-sm p-0 ms-1 text-danger" aria-label="Supprimer l'exemplaire {{ $copy->code }}"><i class="bi bi-x-lg"></i></button>
                        </span>
                    </form>
                @empty
                    <span class="text-muted small">Aucun exemplaire : ajoutez leurs codes ci-dessus.</span>
                @endforelse
            </div>
        @endif
    </div>
</div>
<script>
(function () {
    var button = document.querySelector('[data-isbn-fill]');
    var status = document.querySelector('[data-isbn-status]');
    var slot = document.querySelector('[data-cover-slot]');
    var file = document.getElementById('cover');
    var original = slot.innerHTML;

    // Apercu de la couverture : l'image choisie, sinon celle trouvee d'apres l'ISBN ; rien trouve = l'apercu d'avant
    function showCover(src) {
        var image = document.createElement('img');
        image.alt = '';
        image.width = 48;
        image.height = 72;
        image.className = 'rounded border flex-shrink-0';
        image.style.objectFit = 'cover';
        image.onerror = function () { slot.innerHTML = original; };
        image.src = src;
        slot.replaceChildren(image);
    }

    function showIsbnCover(isbn) {
        // Une couverture deja enregistree n'est remplacee que pour un autre ISBN (comme a l'enregistrement)
        if (file.files.length || (slot.dataset.hasCover === '1' && isbn === slot.dataset.isbn)) return;
        var url = new URL(slot.dataset.url, window.location.href);
        url.searchParams.set('isbn', isbn);
        showCover(url);
    }

    file.addEventListener('change', function () {
        if (file.files.length) showCover(URL.createObjectURL(file.files[0]));
        else slot.innerHTML = original;
    });

    button.addEventListener('click', function () {
        var url = new URL(button.dataset.url, window.location.href);
        url.searchParams.set('isbn', document.getElementById('isbn').value);
        button.disabled = true;
        status.textContent = 'Recherche...';
        fetch(url, { headers: { 'Accept': 'application/json' } })
            .then(function (response) { return response.json().then(function (data) { return { ok: response.ok, data: data }; }); })
            .then(function (result) {
                if (!result.ok) { status.textContent = result.data.message || 'Recherche impossible.'; return; }
                ['isbn', 'title', 'author', 'publisher', 'edition'].forEach(function (field) {
                    if (result.data[field]) document.getElementById(field).value = result.data[field];
                });
                showIsbnCover(result.data.isbn);
                status.textContent = 'Rempli : vérifiez avant d\'enregistrer.';
            })
            .catch(function () { status.textContent = 'Recherche impossible : remplissez à la main.'; })
            .finally(function () { button.disabled = false; });
    });
})();
</script>
