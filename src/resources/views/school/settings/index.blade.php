@extends('school.layout')

@section('title', 'Paramètres — ' . $school->name)
@section('breadcrumb', 'Administration / Paramètres')

@section('content')

<div class="page-heading">
    <div>
        <h1>Paramètres de l'établissement</h1>
        <p class="subtitle">
            Configurez l'identité, l'apparence, les bulletins et les options régionales de {{ $school->name }}.
        </p>
    </div>

    <a href="{{ route('school.home', $school->slug) }}" class="btn btn-light">
        ← Retour à l'accueil
    </a>
</div>

<form method="POST" action="{{ route('school.settings.update', $school->slug) }}">
    @csrf
    @method('PUT')

    @php $fieldIndex = 0; @endphp

    @forelse($groups as $groupKey => $groupLabel)
        @php $items = $groupedSettings->get($groupKey, collect()); @endphp
        @if($items->isNotEmpty())
            <div class="panel" style="margin-bottom:20px;">
                <div class="panel-head">
                    <h2>{{ $groupLabel }}</h2>
                </div>

                <div class="form-grid">
                    @foreach($items as $setting)
                        <div class="field" @if($setting->type === 'text') style="grid-column:1 / -1;" @endif>
                            <label for="setting-{{ $setting->key }}">{{ $setting->label }}</label>

                            <input type="hidden" name="settings[{{ $fieldIndex }}][key]" value="{{ $setting->key }}">
                            <input type="hidden" name="settings[{{ $fieldIndex }}][type]" value="{{ $setting->type }}">

                            @if($setting->type === 'boolean')
                                <select id="setting-{{ $setting->key }}" name="settings[{{ $fieldIndex }}][value]">
                                    <option value="1" {{ old("settings.$fieldIndex.value", $setting->value) === '1' ? 'selected' : '' }}>Oui (activé)</option>
                                    <option value="0" {{ old("settings.$fieldIndex.value", $setting->value) === '0' ? 'selected' : '' }}>Non (désactivé)</option>
                                </select>
                            @elseif($setting->type === 'color')
                                <input
                                    id="setting-{{ $setting->key }}"
                                    type="color"
                                    name="settings[{{ $fieldIndex }}][value]"
                                    value="{{ old("settings.$fieldIndex.value", $setting->value ?: '#111827') }}"
                                    style="height:44px;padding:4px;">
                            @elseif($setting->type === 'text')
                                <textarea
                                    id="setting-{{ $setting->key }}"
                                    name="settings[{{ $fieldIndex }}][value]"
                                    rows="3">{{ old("settings.$fieldIndex.value", $setting->value) }}</textarea>
                            @elseif($setting->type === 'integer')
                                <input
                                    id="setting-{{ $setting->key }}"
                                    type="number"
                                    name="settings[{{ $fieldIndex }}][value]"
                                    value="{{ old("settings.$fieldIndex.value", $setting->value) }}">
                            @else
                                <input
                                    id="setting-{{ $setting->key }}"
                                    type="text"
                                    name="settings[{{ $fieldIndex }}][value]"
                                    value="{{ old("settings.$fieldIndex.value", $setting->value) }}">
                            @endif

                            @if($setting->description)
                                <small>{{ $setting->description }}</small>
                            @endif
                        </div>
                        @php $fieldIndex++; @endphp
                    @endforeach
                </div>
            </div>
        @endif
    @empty
        <div class="panel">
            <div class="empty">Aucun paramètre configuré pour le moment.</div>
        </div>
    @endforelse

    <div class="panel" style="padding:18px 23px;">
        <div class="form-actions" style="padding-top:0;">
            <a href="{{ route('school.home', $school->slug) }}" class="btn btn-light">Annuler</a>
            <button type="submit" class="btn btn-primary">Enregistrer les paramètres</button>
        </div>
    </div>
</form>

@endsection
