<div class="card mb-4">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h5 class="card-title mb-0"><i class="bi bi-book me-1"></i> Catalogue ({{ $books->total() }})</h5>
        <form method="GET" action="{{ route('admin.plugin.livres.index') }}" class="d-flex gap-2" role="search">
            <input type="hidden" name="ressource" value="{{ $resource->id }}">
            <input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm" placeholder="Titre, auteur ou ISBN" aria-label="Rechercher un livre">
            <button class="btn btn-sm btn-outline-secondary"><i class="bi bi-search"></i></button>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Livre</th><th>ISBN</th><th>Disponibles</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            @forelse($books as $book)
                @php $available = $book->available($catalog); @endphp
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-3">
                            @include('livres::_cover')
                            <div>
                                <strong>{{ $book->title }}</strong>@if($book->author)<div class="small">{{ $book->author }}</div>@endif
                                @if($book->publisher || $book->edition)<div class="small text-muted">{{ collect([$book->publisher, $book->edition])->filter()->join(', ') }}</div>@endif
                            </div>
                        </div>
                    </td>
                    <td class="small text-nowrap">{{ $book->isbn ?? '-' }}</td>
                    <td><span class="badge {{ $available > 0 ? 'bg-success' : 'bg-secondary' }}">{{ $available }} / {{ $book->total($catalog) }}</span></td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('admin.plugin.livres.index', ['ressource' => $resource->id, 'livre' => $book->id]) }}#livre" class="btn btn-sm btn-outline-primary" aria-label="Modifier"><i class="bi bi-pencil"></i></a>
                        <form method="POST" action="{{ route('admin.plugin.livres.books.destroy', $book) }}" class="d-inline" onsubmit="return confirm('Supprimer ce livre et son historique ?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger" aria-label="Supprimer"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-muted">{{ $search === '' ? 'Aucun livre : ajoutez-en ci-dessous ou importez un fichier.' : 'Aucun livre ne correspond.' }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($books->hasPages())
        <div class="card-footer">{{ $books->links() }}</div>
    @endif
</div>
