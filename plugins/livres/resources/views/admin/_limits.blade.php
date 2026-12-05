<div class="card">
    <div class="card-header"><h5 class="card-title mb-0"><i class="bi bi-person-lines-fill me-1"></i> Livres en même temps par rôle</h5></div>
    <div class="card-body">
        <p class="small text-muted">Prêts et réservations en cours, tous catalogues confondus. Vide : {{ $defaultLimit }} (réglage de l'extension). 0 : pas de réservation en ligne.</p>
        <form method="POST" action="{{ route('admin.plugin.livres.limits') }}" class="row g-3">
            @csrf @method('PUT')
            @foreach($roles as $role)
                <div class="col-sm-6 col-lg-3">
                    <label class="form-label" for="limit-{{ $role->id }}">{{ $role->label }}</label>
                    <input type="number" id="limit-{{ $role->id }}" name="limits[{{ $role->id }}]" class="form-control @error("limits.{$role->id}") is-invalid @enderror"
                           min="0" max="50" placeholder="{{ $defaultLimit }}" value="{{ old("limits.{$role->id}", $limits[$role->id] ?? '') }}">
                    @error("limits.{$role->id}")<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            @endforeach
            <div class="col-12"><button class="btn btn-primary"><i class="bi bi-check-lg"></i> Enregistrer</button></div>
        </form>
    </div>
</div>
