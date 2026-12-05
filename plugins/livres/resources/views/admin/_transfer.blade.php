<div class="card h-100">
    <div class="card-header"><h5 class="card-title mb-0"><i class="bi bi-arrow-down-up me-1"></i> Exporter et importer</h5></div>
    <div class="card-body">
        <p class="small text-muted">Le catalogue de {{ $resource->name }} en fichier JSON, pour le reprendre sur un autre site. Les prêts ne sont pas dans le fichier.
            L'import accepte aussi un CSV (tableur, logiciel documentaire). Il ajoute et met à jour (même ISBN, ou même titre et même auteur), sans rien supprimer.</p>
        <details class="small text-muted mb-3">
            <summary>Colonnes d'un fichier CSV</summary>
            <p class="mt-2 mb-1">La première ligne nomme les colonnes ; les autres colonnes sont ignorées.</p>
            <ul class="mb-1">
                <li><strong>Titre</strong> (obligatoire), <strong>Auteur</strong>, <strong>ISBN</strong> (ou EAN), <strong>Éditeur</strong>, <strong>Année</strong> ;</li>
                <li><strong>Code-barres</strong> (ou Exemplaire) : le code d'un exemplaire, plusieurs séparés par <code>|</code> ;</li>
                <li><strong>Quantité</strong> (ou Exemplaires) : le nombre de livres.</li>
            </ul>
            Une ligne par livre ou une ligne par exemplaire : les lignes d'un même livre sont regroupées.
        </details>
        <a href="{{ route('admin.plugin.livres.export', $resource) }}" class="btn btn-outline-primary mb-3"><i class="bi bi-download"></i> Exporter</a>
        <form method="POST" action="{{ route('admin.plugin.livres.import', $resource) }}" enctype="multipart/form-data" class="d-flex flex-wrap gap-2">
            @csrf
            <input type="file" name="file" accept=".json,.csv,.txt,application/json,text/csv" class="form-control @error('file') is-invalid @enderror" required aria-label="Fichier à importer">
            @error('file')<div class="invalid-feedback">{{ $message }}</div>@enderror
            <button class="btn btn-outline-secondary"><i class="bi bi-upload"></i> Importer</button>
        </form>
    </div>
</div>
