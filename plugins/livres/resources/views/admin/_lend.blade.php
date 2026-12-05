<div class="card h-100">
    <div class="card-header"><h5 class="card-title mb-0"><i class="bi bi-plus-circle me-1"></i> Nouveau prêt</h5></div>
    <div class="card-body">
        <form method="POST" action="{{ route('admin.plugin.livres.loans.store') }}">
            @csrf
            <div class="mb-3">
                <label class="form-label" for="lend-book">Livre</label>
                @include('livres::_picker', ['id' => 'lend-book', 'name' => 'book_id', 'placeholder' => 'Titre, auteur ou ISBN',
                    'url' => route('admin.plugin.livres.search', ['ressource' => $resource->id])])
                @error('book_id')<div class="small text-danger mt-1">{{ $message }}</div>@enderror
            </div>
            <div class="mb-3">
                <label class="form-label" for="lend-user">Personne</label>
                @include('livres::_picker', ['id' => 'lend-user', 'name' => 'user_id', 'placeholder' => 'Nom, adresse e-mail ou classe',
                    'url' => route('admin.plugin.livres.users')])
                @error('user_id')<div class="small text-danger mt-1">{{ $message }}</div>@enderror
            </div>
            @if($catalog->byCopies())
                <div class="mb-3">
                    <label class="form-label" for="lend-copy">Exemplaire</label>
                    <input type="text" id="lend-copy" name="copy_code" class="form-control" maxlength="50" value="{{ old('copy_code') }}" placeholder="Vide : le premier libre">
                </div>
            @endif
            <p class="small text-muted">À rendre dans {{ $catalog->loan_days }} jours. Le personnel prête sans limite ni blocage : un avertissement s'affiche en cas de retard ou de limite dépassée.</p>
            <button class="btn btn-primary"><i class="bi bi-check-lg"></i> Prêter</button>
        </form>
    </div>
</div>
