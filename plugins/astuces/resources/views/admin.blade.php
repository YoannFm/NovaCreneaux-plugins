@extends('layouts.admin')
@php
    $pageTitle = 'Astuces';
    $help = "Le texte entre crochets devient le lien. [texte](adresse) fait un lien vers une autre adresse ; \$BASEURL vaut l'adresse du site, par exemple [l'agenda](\$BASEURL/ext/agenda).";
@endphp
@section('content')

<p class="text-muted">
    Les astuces « Le saviez-vous ? » s'affichent une à la fois, avec des flèches pour passer aux autres : sur l'accueil pour chacun,
    sur le tableau de bord pour le personnel. Une astuce sans objet pour la personne (double authentification déjà activée,
    page qui ne lui est pas ouverte) ne lui est pas montrée. Le crayon modifie une astuce.
    @if(auth()->user()->isAdmin())
        L'ordre des astuces, le défilement automatique, les astuces qui se cachent quand elles ne servent plus et le choix laissé
        à chacun dans Mon profil se règlent dans les <a href="{{ route('admin.plugins.settings', 'astuces') }}">réglages de l'extension</a>.
    @endif
</p>

@foreach($places as $place => $label)
<div class="card mb-4">
    <div class="card-header"><h5 class="card-title mb-0">{{ $label }}</h5></div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr>
                <th style="width:1%"><input type="checkbox" class="form-check-input" data-astuces-all aria-label="Tout cocher : {{ $label }}"></th>
                <th>Astuce</th><th>Origine</th><th class="text-end">Affichée</th>
            </tr></thead>
            <tbody>
            @foreach($declared[$place] ?? [] as $tip)
                @php
                    $row = 'astuce-' . str_replace('.', '-', $tip['id']);
                    $failed = $errors->getBag('texte')->any() && old('tip') === $tip['id'];
                    $bag = $errors->getBag('texte');
                    $changed = $tip['override']['text'] !== null || $tip['override']['url'] !== null;
                    $url = $failed ? old('url') : $tip['override']['url'];
                    $text = $failed ? old('text') : ($tip['override']['text'] ?? $tip['text']);
                @endphp
                <tr>
                    <td><input type="checkbox" class="form-check-input" name="tips[]" value="{{ $tip['id'] }}" form="astuces-selection" aria-label="Cocher cette astuce"></td>
                    <td>
                        {{ $tip['override']['text'] ?? $tip['text'] }}
                        @if($tip['override']['text'] !== null)<div class="small text-muted">Texte changé ici. D'origine : {{ $tip['text'] }}</div>@endif
                        @if($tip['override']['url'] !== null)<div class="small text-muted">Lien changé ici : {{ $tip['override']['url'] }}</div>@endif
                        @if($tip['votes'])
                            <div class="small text-muted" title="Avis des comptes sur cette astuce">
                                <i class="bi bi-hand-thumbs-up"></i> {{ $tip['votes']['up'] }}<i class="bi bi-hand-thumbs-down ms-3"></i> {{ $tip['votes']['down'] }}
                            </div>
                        @endif
                        <div class="collapse{{ $failed ? ' show' : '' }} mt-2" id="{{ $row }}-edit">
                            <form method="POST" action="{{ route('admin.plugin.astuces.declared.update') }}" class="row g-2">
                                @csrf @method('PUT')
                                <input type="hidden" name="tip" value="{{ $tip['id'] }}">
                                <div class="col-12">
                                    <label class="form-label" for="{{ $row }}-text">Texte</label>
                                    <input type="text" id="{{ $row }}-text" name="text" maxlength="300"
                                           class="form-control @if($failed && $bag->has('text')) is-invalid @endif" value="{{ $text }}">
                                    <div class="form-text">{{ $help }} Vide : texte d'origine.</div>
                                    @if($failed && $bag->has('text'))<div class="invalid-feedback">{{ $bag->first('text') }}</div>@endif
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="{{ $row }}-url">Lien des [texte]</label>
                                    <input type="text" id="{{ $row }}-url" name="url" maxlength="255" placeholder="Lien d'origine"
                                           class="form-control @if($failed && $bag->has('url')) is-invalid @endif" value="{{ $url }}">
                                    <div class="form-text">Adresse web (https://exemple.fr/page), page du site (/p/reglement) ou $BASEURL/... Vide : lien d'origine.</div>
                                    @if($failed && $bag->has('url'))<div class="invalid-feedback">{{ $bag->first('url') }}</div>@endif
                                </div>
                                @if($failed && $bag->has('tip'))<div class="col-12 text-danger small">{{ $bag->first('tip') }}</div>@endif
                                <div class="col-12 d-flex gap-2">
                                    <button type="submit" class="btn btn-primary btn-sm">Enregistrer</button>
                                    @if($changed)
                                        <button type="submit" form="{{ $row }}-restore" class="btn btn-outline-secondary btn-sm">Remettre l'origine</button>
                                    @endif
                                </div>
                            </form>
                            @if($changed)
                            <form id="{{ $row }}-restore" method="POST" action="{{ route('admin.plugin.astuces.declared.update') }}">
                                @csrf @method('PUT')
                                <input type="hidden" name="tip" value="{{ $tip['id'] }}">
                            </form>
                            @endif
                        </div>
                    </td>
                    <td><span class="badge bg-secondary">{{ $tip['source'] }}</span></td>
                    <td class="text-end text-nowrap">
                        <button type="submit" form="{{ $row }}-toggle" class="btn btn-sm {{ $tip['active'] ? 'btn-success' : 'btn-outline-secondary' }}">
                            {{ $tip['active'] ? 'Oui' : 'Non' }}
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#{{ $row }}-edit"
                                aria-expanded="{{ $failed ? 'true' : 'false' }}" aria-controls="{{ $row }}-edit" aria-label="Modifier le texte"><i class="bi bi-pencil"></i></button>
                        <form id="{{ $row }}-toggle" method="POST" action="{{ route('admin.plugin.astuces.declared.toggle') }}">
                            @csrf
                            <input type="hidden" name="tip" value="{{ $tip['id'] }}">
                        </form>
                    </td>
                </tr>
            @endforeach
            @foreach($custom->where('place', $place) as $tip)
                @php $failed = $errors->getBag('astuce' . $tip->id)->any(); @endphp
                <tr>
                    <td><input type="checkbox" class="form-check-input" name="tips[]" value="{{ $tip->tipId() }}" form="astuces-selection" aria-label="Cocher cette astuce"></td>
                    <td>
                        {{ $tip->text }}@if($tip->url)<div class="small text-muted">{{ $tip->url }}</div>@endif
                        @if($counts[$tip->tipId()] ?? null)
                            <div class="small text-muted" title="Avis des comptes sur cette astuce">
                                <i class="bi bi-hand-thumbs-up"></i> {{ $counts[$tip->tipId()]['up'] }}<i class="bi bi-hand-thumbs-down ms-3"></i> {{ $counts[$tip->tipId()]['down'] }}
                            </div>
                        @endif
                        <div class="collapse{{ $failed ? ' show' : '' }} mt-2" id="edit-astuce-{{ $tip->id }}">
                            <form method="POST" action="{{ route('admin.plugin.astuces.update', $tip) }}" class="row g-2">
                                @csrf @method('PUT')
                                @include('astuces::_fields', ['prefix' => 'edit-astuce-' . $tip->id, 'tip' => $tip, 'bag' => 'astuce' . $tip->id, 'help' => $help])
                                <div class="col-12"><button type="submit" class="btn btn-primary btn-sm">Enregistrer</button></div>
                            </form>
                        </div>
                    </td>
                    <td><span class="badge bg-primary">Ajoutée ici</span></td>
                    <td class="text-end text-nowrap">
                        <button type="submit" form="toggle-astuce-{{ $tip->id }}" class="btn btn-sm {{ $tip->is_active ? 'btn-success' : 'btn-outline-secondary' }}">
                            {{ $tip->is_active ? 'Oui' : 'Non' }}
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#edit-astuce-{{ $tip->id }}"
                                aria-expanded="{{ $failed ? 'true' : 'false' }}" aria-controls="edit-astuce-{{ $tip->id }}" aria-label="Modifier"><i class="bi bi-pencil"></i></button>
                        <button type="submit" form="delete-astuce-{{ $tip->id }}" class="btn btn-sm btn-outline-danger" aria-label="Supprimer"
                                onclick="return confirm('Supprimer cette astuce ?')"><i class="bi bi-trash"></i></button>
                        <form id="toggle-astuce-{{ $tip->id }}" method="POST" action="{{ route('admin.plugin.astuces.custom.toggle', $tip) }}">@csrf @method('PATCH')</form>
                        <form id="delete-astuce-{{ $tip->id }}" method="POST" action="{{ route('admin.plugin.astuces.destroy', $tip) }}">@csrf @method('DELETE')</form>
                    </td>
                </tr>
            @endforeach
            @if(($declared[$place] ?? collect())->isEmpty() && $custom->where('place', $place)->isEmpty())
                <tr><td colspan="4" class="text-muted">Aucune astuce.</td></tr>
            @endif
            </tbody>
        </table>
    </div>
</div>
@endforeach

<div class="card mb-4">
    <div class="card-header"><h5 class="card-title mb-0"><i class="bi bi-trash me-1"></i> Supprimer</h5></div>
    <div class="card-body">
        <p class="text-muted small">Une astuce ajoutée ici est effacée. Une astuce du site ou d'une extension vient de son code : elle ne peut pas être
            effacée, elle revient à l'origine (texte, lien, et de nouveau affichée). Pour qu'elle n'apparaisse plus, mettez « Affichée » sur Non.</p>
        <div class="d-flex flex-wrap gap-2">
            <form id="astuces-selection" method="POST" action="{{ route('admin.plugin.astuces.destroy-selection') }}"
                  onsubmit="return confirm('Supprimer les astuces cochées ?')">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn-outline-danger"><i class="bi bi-trash me-1"></i> Supprimer les astuces cochées</button>
            </form>
            <form method="POST" action="{{ route('admin.plugin.astuces.destroy-all') }}"
                  onsubmit="return confirm('Supprimer toutes les astuces ajoutées ici et remettre les autres à l\'origine ?')">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn-danger"><i class="bi bi-trash3 me-1"></i> Tout supprimer</button>
            </form>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><h5 class="card-title mb-0"><i class="bi bi-plus-circle me-1"></i> Ajouter une astuce</h5></div>
    <div class="card-body">
        <form method="POST" action="{{ route('admin.plugin.astuces.store') }}" class="row g-3">
            @csrf
            @include('astuces::_fields', ['prefix' => 'new', 'tip' => null, 'bag' => 'default', 'help' => $help])
            <div class="col-12">
                <button type="submit" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Ajouter</button>
            </div>
        </form>
    </div>
</div>

<div class="card mt-4">
    <div class="card-header"><h5 class="card-title mb-0"><i class="bi bi-arrow-left-right me-1"></i> Exporter et importer</h5></div>
    <div class="card-body">
        <p class="text-muted small">Le fichier contient les astuces ajoutées ici, la liste des astuces coupées et les textes et liens changés, pour les reprendre sur un autre site.
            L'import ajoute sans rien supprimer ; une astuce déjà présente ou déjà changée ici est gardée telle quelle.</p>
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
<script>
// Case de l'en-tete : coche ou decoche toutes les astuces de son tableau
document.querySelectorAll('[data-astuces-all]').forEach(function (all) {
    all.addEventListener('change', function () {
        all.closest('table').querySelectorAll('input[name="tips[]"]').forEach(function (box) { box.checked = all.checked; });
    });
});
</script>
@endsection
