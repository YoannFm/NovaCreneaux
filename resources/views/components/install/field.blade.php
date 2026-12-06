{{--
    Champ de l'assistant d'installation : libelle, saisie, aide et erreur du champ. Un mot de passe a un bouton pour
    l'afficher (script du gabarit, attribut data-reveal). Autres attributs (required, autocomplete, min...) transmis.
--}}
@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null])
<div class="mb-3">
    <label class="form-label" for="install-{{ $name }}">{{ $label }}</label>
    @if($type === 'password')
        <div class="input-group">
            <input type="password" id="install-{{ $name }}" name="{{ $name }}" {{ $attributes->class(['form-control', 'is-invalid' => $errors->has($name)]) }}>
            <button type="button" class="btn btn-outline-secondary" data-reveal="install-{{ $name }}" aria-label="Afficher le mot de passe"><i class="bi bi-eye"></i></button>
        </div>
    @else
        <input type="{{ $type }}" id="install-{{ $name }}" name="{{ $name }}" value="{{ $value }}" {{ $attributes->class(['form-control', 'is-invalid' => $errors->has($name)]) }}>
    @endif
    @if($hint)
        <div class="form-text">{{ $hint }}</div>
    @endif
</div>
