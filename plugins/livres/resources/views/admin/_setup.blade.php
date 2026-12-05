<div class="card mb-4">
    <div class="card-header"><h5 class="card-title mb-0"><i class="bi bi-gear me-1"></i> Réglages du catalogue de {{ $resource->name }}</h5></div>
    <div class="card-body">
        <form method="POST" action="{{ route('admin.plugin.livres.catalog', $resource) }}" class="row g-3">
            @csrf @method('PUT')
            <div class="col-12">
                <input type="hidden" name="is_active" value="0">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" @checked(old('is_active', $catalog->is_active))>
                    <label class="form-check-label" for="is_active">Catalogue de livres ouvert pour {{ $resource->name }}</label>
                </div>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="stock_mode">Stock</label>
                <select id="stock_mode" name="stock_mode" class="form-select">
                    @foreach(\NovaPlugin\Livres\Models\Catalog::STOCK_MODES as $value => $label)
                        <option value="{{ $value }}" @selected(old('stock_mode', $catalog->stock_mode) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="loan_mode">Prêts</label>
                <select id="loan_mode" name="loan_mode" class="form-select">
                    @foreach(\NovaPlugin\Livres\Models\Catalog::LOAN_MODES as $value => $label)
                        <option value="{{ $value }}" @selected(old('loan_mode', $catalog->loan_mode) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="pickup_days">Délai pour venir chercher un livre réservé (jours)</label>
                <input type="number" id="pickup_days" name="pickup_days" class="form-control @error('pickup_days') is-invalid @enderror" min="1" max="30" required value="{{ old('pickup_days', $catalog->pickup_days) }}">
                @error('pickup_days')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div class="form-text">Passé ce délai, la réservation est annulée et le livre redevient disponible.</div>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="loan_days">Durée d'un prêt (jours)</label>
                <input type="number" id="loan_days" name="loan_days" class="form-control @error('loan_days') is-invalid @enderror" min="1" max="365" required value="{{ old('loan_days', $catalog->loan_days) }}">
                @error('loan_days')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div class="form-text">Comptée à partir du jour où le livre est remis.</div>
            </div>
            <div class="col-12">
                <p class="small text-muted mb-2">Rappels, retards, blocage et limite par personne : Extensions &gt; Livres &gt; Réglages.</p>
                <button class="btn btn-primary"><i class="bi bi-check-lg"></i> Enregistrer</button>
            </div>
        </form>
    </div>
</div>
