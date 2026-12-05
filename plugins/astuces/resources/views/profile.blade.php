{{-- Carte Astuces de Mon profil. Variable : $shown --}}
@if(session('status') === 'astuces-updated')
    <div class="alert alert-success alert-dismissible">
        <i class="bi bi-check-circle me-1"></i> Choix enregistré.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif
<form method="POST" action="{{ route('plugin.astuces.preference') }}">
    @csrf @method('PATCH')
    <input type="hidden" name="shown" value="0">
    <div class="form-check form-switch mb-3">
        <input class="form-check-input" type="checkbox" role="switch" id="astuces-shown" name="shown" value="1" @checked($shown)>
        <label class="form-check-label" for="astuces-shown">Afficher les astuces « Le saviez-vous ? »</label>
    </div>
    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Enregistrer</button>
</form>
