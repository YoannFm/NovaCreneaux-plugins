{{-- Champs d'une astuce ajoutee ici (ajout et modification). Variables : $prefix (id des champs), $tip (?CustomTip), $places, $bag (erreurs), $help (ecriture des liens). --}}
@php
    $errors = $errors->getBag($bag);
    // Apres un refus, le formulaire renvoye garde la saisie ; sinon les valeurs de l'astuce
    $value = fn (string $field) => $errors->any() ? old($field) : $tip?->{$field};
@endphp
<div class="col-12">
    <label class="form-label" for="{{ $prefix }}-text">Texte</label>
    <input type="text" id="{{ $prefix }}-text" name="text" class="form-control @if($errors->has('text')) is-invalid @endif" maxlength="300" required
           value="{{ $value('text') }}" placeholder="Le CDI prête aussi des [calculatrices] pour les contrôles.">
    <div class="form-text">{{ $help }} Sans crochets, un lien « En savoir plus » s'ajoute à la fin.</div>
    @if($errors->has('text'))<div class="invalid-feedback">{{ $errors->first('text') }}</div>@endif
</div>
<div class="col-md-8">
    <label class="form-label" for="{{ $prefix }}-url">Lien des [texte] (facultatif)</label>
    <input type="text" id="{{ $prefix }}-url" name="url" class="form-control @if($errors->has('url')) is-invalid @endif" maxlength="255"
           value="{{ $value('url') }}" placeholder="https://exemple.fr/page, /p/reglement ou $BASEURL/ext/agenda">
    @if($errors->has('url'))<div class="invalid-feedback">{{ $errors->first('url') }}</div>@endif
</div>
<div class="col-md-4">
    <label class="form-label" for="{{ $prefix }}-place">Affichée sur</label>
    <select id="{{ $prefix }}-place" name="place" class="form-select">
        @foreach($places as $place => $label)
            <option value="{{ $place }}" @selected($value('place') === $place)>{{ $label }}</option>
        @endforeach
    </select>
</div>
