@extends('layouts.admin')
@php $pageTitle = 'Astuces'; @endphp
@section('content')

<p class="text-muted">
    Les astuces « Le saviez-vous ? » s'affichent une à la fois, avec des flèches pour passer aux autres : sur l'accueil pour chacun,
    sur le tableau de bord pour le personnel. Une astuce sans objet pour la personne (double authentification déjà activée,
    page qui ne lui est pas ouverte) ne lui est pas montrée. Chacun peut masquer les astuces dans Mon profil.
</p>

@foreach($places as $place => $label)
<div class="card mb-4">
    <div class="card-header"><h5 class="card-title mb-0">{{ $label }}</h5></div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Astuce</th><th>Origine</th><th class="text-end">Affichée</th></tr></thead>
            <tbody>
            @foreach($declared[$place] ?? [] as $tip)
                <tr>
                    <td>{{ $tip['text'] }}</td>
                    <td><span class="badge bg-secondary">{{ $tip['source'] }}</span></td>
                    <td class="text-end">
                        <form method="POST" action="{{ route('admin.plugin.astuces.declared.toggle') }}">
                            @csrf
                            <input type="hidden" name="tip" value="{{ $tip['id'] }}">
                            <button type="submit" class="btn btn-sm {{ $tip['active'] ? 'btn-success' : 'btn-outline-secondary' }}">
                                {{ $tip['active'] ? 'Oui' : 'Non' }}
                            </button>
                        </form>
                    </td>
                </tr>
            @endforeach
            @foreach($custom->where('place', $place) as $tip)
                <tr>
                    <td>{{ $tip->text }}@if($tip->url)<div class="small text-muted">{{ $tip->url }}</div>@endif</td>
                    <td><span class="badge bg-primary">Ajoutée ici</span></td>
                    <td class="text-end text-nowrap">
                        <button type="submit" form="toggle-astuce-{{ $tip->id }}" class="btn btn-sm {{ $tip->is_active ? 'btn-success' : 'btn-outline-secondary' }}">
                            {{ $tip->is_active ? 'Oui' : 'Non' }}
                        </button>
                        <button type="submit" form="delete-astuce-{{ $tip->id }}" class="btn btn-sm btn-outline-danger" aria-label="Supprimer"
                                onclick="return confirm('Supprimer cette astuce ?')"><i class="bi bi-trash"></i></button>
                        <form id="toggle-astuce-{{ $tip->id }}" method="POST" action="{{ route('admin.plugin.astuces.custom.toggle', $tip) }}">@csrf @method('PATCH')</form>
                        <form id="delete-astuce-{{ $tip->id }}" method="POST" action="{{ route('admin.plugin.astuces.destroy', $tip) }}">@csrf @method('DELETE')</form>
                    </td>
                </tr>
            @endforeach
            @if(($declared[$place] ?? collect())->isEmpty() && $custom->where('place', $place)->isEmpty())
                <tr><td colspan="3" class="text-muted">Aucune astuce.</td></tr>
            @endif
            </tbody>
        </table>
    </div>
</div>
@endforeach

<div class="card">
    <div class="card-header"><h5 class="card-title mb-0"><i class="bi bi-plus-circle me-1"></i> Ajouter une astuce</h5></div>
    <div class="card-body">
        <form method="POST" action="{{ route('admin.plugin.astuces.store') }}" class="row g-3">
            @csrf
            <div class="col-12">
                <label class="form-label" for="text">Texte</label>
                <input type="text" id="text" name="text" class="form-control @error('text') is-invalid @enderror" maxlength="300" required
                       value="{{ old('text') }}" placeholder="Le CDI prête aussi des [calculatrices] pour les contrôles.">
                <div class="form-text">Le texte entre crochets devient le lien. Sans crochets, un lien « En savoir plus » s'ajoute à la fin.</div>
                @error('text')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-8">
                <label class="form-label" for="url">Lien (facultatif)</label>
                <input type="text" id="url" name="url" class="form-control @error('url') is-invalid @enderror" maxlength="255"
                       value="{{ old('url') }}" placeholder="https://exemple.fr/page ou /p/reglement">
                @error('url')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label" for="place">Affichée sur</label>
                <select id="place" name="place" class="form-select">
                    @foreach($places as $place => $label)
                        <option value="{{ $place }}" @selected(old('place') === $place)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Ajouter</button>
            </div>
        </form>
    </div>
</div>

<div class="card mt-4">
    <div class="card-header"><h5 class="card-title mb-0"><i class="bi bi-arrow-left-right me-1"></i> Exporter et importer</h5></div>
    <div class="card-body">
        <p class="text-muted small">Le fichier contient les astuces ajoutées ici et la liste des astuces coupées, pour les reprendre sur un autre site.
            L'import ajoute sans rien supprimer ; une astuce déjà présente est gardée telle quelle.</p>
        <div class="d-flex flex-wrap gap-3 align-items-end">
            <a href="{{ route('admin.plugin.astuces.export') }}" class="btn btn-outline-primary"><i class="bi bi-download me-1"></i> Exporter (.json)</a>
            <form method="POST" action="{{ route('admin.plugin.astuces.import') }}" enctype="multipart/form-data" class="d-flex flex-wrap gap-2 align-items-end">
                @csrf
                <div>
                    <label class="form-label" for="file">Fichier à importer</label>
                    <input type="file" id="file" name="file" accept=".json,application/json" class="form-control @error('file') is-invalid @enderror" required>
                    @error('file')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <button type="submit" class="btn btn-primary"><i class="bi bi-upload me-1"></i> Importer</button>
            </form>
        </div>
    </div>
</div>
@endsection
