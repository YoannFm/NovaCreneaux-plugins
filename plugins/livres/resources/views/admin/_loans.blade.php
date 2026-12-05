<div class="card h-100">
    <div class="card-header"><h5 class="card-title mb-0"><i class="bi bi-arrow-left-right me-1"></i> Prêts et réservations en cours</h5></div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Livre</th><th>Personne</th><th>État</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            @forelse($loans as $loan)
                <tr>
                    <td>{{ $loan->book->title }}@if($loan->copy)<div class="small text-muted">Exemplaire {{ $loan->copy->code }}</div>@endif</td>
                    <td>{{ $loan->user?->name ?? 'Compte supprimé' }}@if($loan->user?->classe)<div class="small text-muted">{{ $loan->user->classe }}</div>@endif</td>
                    <td>
                        @if($loan->isReserved())
                            <span class="badge bg-info text-dark">À remettre</span>
                            <div class="small text-muted">avant le {{ $loan->pickup_until->isoFormat('D MMMM') }}</div>
                        @elseif($loan->isOverdue())
                            <span class="badge bg-danger">En retard</span>
                            <div class="small text-muted">depuis le {{ $loan->due_on->isoFormat('D MMMM') }}</div>
                        @else
                            <span class="badge bg-success">Prêté</span>
                            <div class="small text-muted">à rendre le {{ $loan->due_on->isoFormat('D MMMM') }}</div>
                        @endif
                    </td>
                    <td class="text-end">
                        <div class="d-flex justify-content-end flex-wrap gap-1">
                            @if($loan->isReserved())
                                <form method="POST" action="{{ route('admin.plugin.livres.loans.hand-over', $loan) }}" class="d-flex gap-1">
                                    @csrf
                                    @if($catalog->byCopies())
                                        <input type="text" name="copy_code" class="form-control form-control-sm" style="width:7rem" maxlength="50"
                                               placeholder="Exemplaire" aria-label="Code de l'exemplaire (vide : le premier libre)">
                                    @endif
                                    <button class="btn btn-sm btn-primary text-nowrap"><i class="bi bi-box-arrow-right"></i> Remettre</button>
                                </form>
                                <form method="POST" action="{{ route('admin.plugin.livres.loans.cancel', $loan) }}" onsubmit="return confirm('Annuler cette réservation ?')">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-danger">Annuler</button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('admin.plugin.livres.loans.return', $loan) }}">
                                    @csrf
                                    <button class="btn btn-sm btn-success text-nowrap"><i class="bi bi-box-arrow-in-left"></i> Rendu</button>
                                </form>
                                <form method="POST" action="{{ route('admin.plugin.livres.loans.extend', $loan) }}">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-secondary" title="{{ $catalog->loan_days }} jours de plus">Prolonger</button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-muted">Aucun prêt ni réservation en cours.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
