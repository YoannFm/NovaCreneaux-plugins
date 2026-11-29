{{-- Bilan par e-mail (administrateurs) : en bas de la page des statistiques. Variables : $accounts, $extras, $addresses --}}
<section id="bilan" class="mt-5">
<h2 class="h4 mb-3"><i class="bi bi-envelope-paper me-1"></i> Bilan par e-mail</h2>

<div class="card mb-4">
    <div class="card-header fw-semibold"><i class="bi bi-send me-1"></i> Envoyer le bilan maintenant</div>
    <div class="card-body">
        <form method="POST" action="{{ route('admin.plugin.statistiques.report.send') }}" class="d-flex flex-wrap align-items-end gap-2">
            @csrf
            <div>
                <label class="form-label" for="days">Période couverte</label>
                <div class="input-group" style="max-width:14rem">
                    <input type="number" id="days" name="days" value="{{ old('days', 7) }}" min="1" max="{{ \NovaPlugin\Statistiques\Http\ReportController::SEND_NOW_MAX_DAYS }}"
                           class="form-control @error('days') is-invalid @enderror">
                    <span class="input-group-text">derniers jours</span>
                </div>
            </div>
            <button class="btn btn-primary"><i class="bi bi-envelope-arrow-up me-1"></i> Envoyer maintenant</button>
        </form>
        @error('days')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        <p class="form-text mb-0 mt-2">
            Aujourd'hui compris. Part tout de suite aux {{ $addresses->count() }} adresse(s) ci-dessous, sans changer l'envoi programmé
            (rythme, jour et heure : Extensions &gt; Statistiques &gt; Réglages).
        </p>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header fw-semibold"><i class="bi bi-people me-1"></i> Comptes qui ont la permission « Recevoir le bilan par e-mail »</div>
    <div class="card-body p-0">
        @if($accounts->isEmpty())
            <p class="text-muted p-3 mb-0">Aucun compte n'a cette permission. Donnez-la à un rôle dans Rôles, ou ajoutez une adresse ci-dessous.</p>
        @else
        <form method="POST" action="{{ route('admin.plugin.statistiques.report.accounts') }}">
            @csrf @method('PUT')
            <div class="table-responsive">
                <table class="table mb-0 align-middle">
                    <thead class="table-light"><tr><th>Compte</th><th>Envoyer</th><th style="min-width:16rem">Autre adresse</th></tr></thead>
                    <tbody>
                    @foreach($accounts as ['user' => $user, 'mode' => $mode, 'email' => $email])
                        @php $field = "accounts.{$user->id}"; $mode = old("{$field}.mode", $mode); @endphp
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $user->name }}</div>
                                <div class="small text-muted">{{ $user->email }}@if(! $user->wantsMail(\NovaPlugin\Statistiques\ReportRecipients::MAIL)) · <span class="text-warning-emphasis">a refusé ce bilan dans son profil</span>@endif</div>
                            </td>
                            <td>
                                <select name="accounts[{{ $user->id }}][mode]" class="form-select form-select-sm" aria-label="Envoi pour {{ $user->name }}" data-mode>
                                    <option value="account" @selected($mode === 'account')>À son adresse</option>
                                    <option value="redirect" @selected($mode === 'redirect')>À une autre adresse</option>
                                    <option value="skip" @selected($mode === 'skip')>Ne rien envoyer</option>
                                </select>
                            </td>
                            <td>
                                <input type="email" name="accounts[{{ $user->id }}][email]" value="{{ old("{$field}.email", $email) }}" maxlength="255"
                                       class="form-control form-control-sm @error("{$field}.email") is-invalid @enderror" placeholder="adresse@exemple.fr"
                                       aria-label="Autre adresse pour {{ $user->name }}" data-email>
                                @error("{$field}.email")<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-3 border-top">
                <button class="btn btn-primary"><i class="bi bi-save me-1"></i> Enregistrer</button>
                <span class="form-text ms-2">« À une autre adresse » est envoyé même si le titulaire a refusé le bilan dans son profil.</span>
            </div>
        </form>
        @endif
    </div>
</div>

<div class="card">
    <div class="card-header fw-semibold"><i class="bi bi-envelope-plus me-1"></i> Adresses sans compte</div>
    <ul class="list-group list-group-flush">
        @forelse($extras as $extra)
            <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
                <span>{{ $extra->email }} @if($extra->label)<span class="text-muted">· {{ $extra->label }}</span>@endif</span>
                <form method="POST" action="{{ route('admin.plugin.statistiques.report.extra.destroy', $extra->id) }}">
                    @csrf @method('DELETE')
                    <button class="btn btn-sm btn-outline-danger" aria-label="Retirer {{ $extra->email }}"><i class="bi bi-x-lg"></i></button>
                </form>
            </li>
        @empty
            <li class="list-group-item text-muted">Aucune adresse en plus.</li>
        @endforelse
    </ul>
    <div class="card-body border-top">
        <form method="POST" action="{{ route('admin.plugin.statistiques.report.extra.store') }}" class="row g-2 align-items-end">
            @csrf
            <div class="col-sm-5"><label class="form-label" for="extra-email">Adresse</label>
                <input type="email" id="extra-email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required maxlength="255" placeholder="direction@exemple.fr">
                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-sm-4"><label class="form-label" for="extra-label">Nom (facultatif)</label>
                <input type="text" id="extra-label" name="label" value="{{ old('label') }}" class="form-control" maxlength="100" placeholder="Direction"></div>
            <div class="col-sm-3"><button class="btn btn-outline-primary w-100"><i class="bi bi-plus-lg"></i> Ajouter</button></div>
        </form>
    </div>
</div>
</section>

@push('footer-scripts')
<script>
// Une erreur d'un formulaire du bilan : la page revient en haut, on la montre
var invalid = document.querySelector('#bilan .is-invalid, #bilan .text-danger');
if (invalid) invalid.scrollIntoView({ block: 'center' });

// L'autre adresse n'a de sens qu'avec « À une autre adresse »
document.querySelectorAll('[data-mode]').forEach(function (select) {
    var email = select.closest('tr').querySelector('[data-email]');
    var sync = function () { email.disabled = select.value !== 'redirect'; };
    select.addEventListener('change', sync);
    sync();
});
</script>
@endpush
