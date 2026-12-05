<div class="card h-100">
    <div class="card-header"><h5 class="card-title mb-0"><i class="bi bi-arrow-down-up me-1"></i> Exporter et importer</h5></div>
    <div class="card-body">
        <p class="small text-muted">Le catalogue de {{ $resource->name }} en fichier JSON : pour le reprendre sur un autre site ou depuis un autre logiciel.
            L'import ajoute et met à jour (même ISBN, ou même titre et même auteur), sans rien supprimer. Les prêts ne sont pas dans le fichier.</p>
        <a href="{{ route('admin.plugin.livres.export', $resource) }}" class="btn btn-outline-primary mb-3"><i class="bi bi-download"></i> Exporter</a>
        <form method="POST" action="{{ route('admin.plugin.livres.import', $resource) }}" enctype="multipart/form-data" class="d-flex flex-wrap gap-2">
            @csrf
            <input type="file" name="file" accept=".json,application/json" class="form-control @error('file') is-invalid @enderror" required aria-label="Fichier à importer">
            @error('file')<div class="invalid-feedback">{{ $message }}</div>@enderror
            <button class="btn btn-outline-secondary"><i class="bi bi-upload"></i> Importer</button>
        </form>
    </div>
</div>
