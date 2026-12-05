<div class="d-flex flex-wrap gap-4 mb-2">
    <div><span class="h3 mb-0">{{ $borrowed }}</span> <span class="text-muted">prêté{{ $borrowed > 1 ? 's' : '' }}</span></div>
    <div><span class="h3 mb-0 {{ $overdue ? 'text-danger' : '' }}">{{ $overdue }}</span> <span class="text-muted">en retard</span></div>
    <div><span class="h3 mb-0">{{ $toHandOver }}</span> <span class="text-muted">à remettre</span></div>
</div>
<a href="{{ route('admin.plugin.livres.index') }}" class="small">Voir les livres <i class="bi bi-arrow-right"></i></a>
