@extends('school.layout')

@section('title', 'Années scolaires & périodes')
@section('breadcrumb', 'Années & périodes')

@section('content')

<div class="page-heading">
    <div>
        <h1>Années scolaires & périodes</h1>
        <p class="subtitle">Définissez l'année scolaire active et découpez-la en trimestres ou semestres.</p>
    </div>
</div>

<div class="stats">
    <div class="stat">
        <div class="stat-top">
            <span>Années configurées</span>
            <span class="stat-icon">🗓</span>
        </div>
        <div class="stat-number">{{ $academicYears->count() }}</div>
        <div class="stat-note">Historique établissement</div>
    </div>

    <div class="stat">
        <div class="stat-top">
            <span>Année en cours</span>
            <span class="stat-icon">✓</span>
        </div>
        <div class="stat-number" style="font-size:22px;">{{ $currentYear?->name ?? 'Aucune' }}</div>
        <div class="stat-note">Utilisée par défaut pour les nouvelles classes</div>
    </div>

    <div class="stat">
        <div class="stat-top">
            <span>Périodes enregistrées</span>
            <span class="stat-icon">▤</span>
        </div>
        <div class="stat-number">{{ $totalTerms }}</div>
        <div class="stat-note">Trimestres / Semestres</div>
    </div>
</div>

<div class="panel" style="margin-bottom:24px;">
    <div class="panel-head">
        <h2>Nouvelle année scolaire</h2>
    </div>

    <form method="POST" action="{{ route('school.academic-years.store', $school->slug) }}">
        @csrf

        <div class="form-grid">
            <div class="field">
                <label for="name">Libellé de l'année *</label>
                <input
                    id="name"
                    type="text"
                    name="name"
                    value="{{ old('name', now()->year . '-' . (now()->year + 1)) }}"
                    placeholder="Ex : 2026-2027"
                    maxlength="20"
                    required
                >
            </div>

            <div class="field">
                <label for="is_current">Activation</label>
                <select id="is_current" name="is_current">
                    <option value="1" @selected(old('is_current', '1') == '1')>Définir comme année en cours</option>
                    <option value="0" @selected(old('is_current') == '0')>Créer sans activer immédiatement</option>
                </select>
            </div>

            <div class="field">
                <label for="starts_at">Date de début *</label>
                <input
                    id="starts_at"
                    type="date"
                    name="starts_at"
                    value="{{ old('starts_at', now()->year . '-10-01') }}"
                    required
                >
            </div>

            <div class="field">
                <label for="ends_at">Date de fin *</label>
                <input
                    id="ends_at"
                    type="date"
                    name="ends_at"
                    value="{{ old('ends_at', (now()->year + 1) . '-07-31') }}"
                    required
                >
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">+ Créer l'année scolaire</button>
            </div>
        </div>
    </form>
</div>

@forelse($academicYears as $year)
    <div class="panel" style="margin-bottom:20px;">
        <div class="panel-head">
            <div>
                <h2 style="display:flex;align-items:center;gap:10px;">
                    <span>{{ $year->name }}</span>
                    @if($year->is_current)
                        <span class="pill">Année en cours</span>
                    @elseif($year->status === 'archived')
                        <span class="pill" style="background:#f1f5f9;color:#475569;">Archivée</span>
                    @else
                        <span class="pill" style="background:#fff4e5;color:#b45309;">Inactive</span>
                    @endif
                </h2>
                <p class="muted" style="margin:6px 0 0;font-size:12px;">
                    Du {{ $year->starts_at->format('d/m/Y') }} au {{ $year->ends_at->format('d/m/Y') }}
                </p>
            </div>

            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                @unless($year->is_current)
                    <form method="POST" action="{{ route('school.academic-years.activate', [$school->slug, $year->id]) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn btn-primary">Activer cette année</button>
                    </form>
                @endunless

                @if(!$year->is_current && $year->terms->isEmpty())
                    <form method="POST"
                          action="{{ route('school.academic-years.destroy', [$school->slug, $year->id]) }}"
                          onsubmit="return confirm('Supprimer cette année scolaire ?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-light" style="color:#dc2626;border:1px solid #fecaca;">
                            Supprimer
                        </button>
                    </form>
                @endif
            </div>
        </div>

        <div style="padding:20px 22px;">
            <h3 style="margin:0 0 14px;font-size:14px;">Périodes (trimestres / semestres)</h3>

            @if($year->terms->isNotEmpty())
                <div class="table-wrap" style="margin-bottom:18px;border:1px solid var(--line);border-radius:10px;">
                    <table>
                        <thead>
                            <tr>
                                <th>Ordre</th>
                                <th>Période</th>
                                <th>Dates</th>
                                <th>Statut</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($year->terms as $term)
                                <tr>
                                    <td>#{{ $term->sort_order }}</td>
                                    <td><strong>{{ $term->name }}</strong></td>
                                    <td>{{ $term->starts_at->format('d/m/Y') }} → {{ $term->ends_at->format('d/m/Y') }}</td>
                                    <td>
                                        @if($term->is_current)
                                            <span class="pill">Période active</span>
                                        @else
                                            <span class="muted">Planifiée</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div style="display:flex;gap:8px;flex-wrap:wrap;">
                                            @unless($term->is_current)
                                                <form method="POST" action="{{ route('school.academic-terms.activate', [$school->slug, $term->id]) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="btn btn-light">Activer</button>
                                                </form>
                                            @endunless

                                            <form method="POST"
                                                  action="{{ route('school.academic-terms.destroy', [$school->slug, $term->id]) }}"
                                                  onsubmit="return confirm('Supprimer cette période ?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-light" style="color:#dc2626;">Supprimer</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="muted" style="font-size:12px;margin:0 0 16px;">
                    Aucune période définie pour {{ $year->name }} (ex : 1er Trimestre, 2e Trimestre, 3e Trimestre).
                </p>
            @endif

            <form method="POST"
                  action="{{ route('school.academic-terms.store', [$school->slug, $year->id]) }}"
                  style="background:#fafbfc;border:1px solid var(--line);border-radius:12px;padding:16px;">
                @csrf

                <div class="form-grid" style="padding:0;">
                    <div class="field">
                        <label>Nom de la période *</label>
                        <input
                            type="text"
                            name="name"
                            placeholder="Ex : 1er Trimestre"
                            maxlength="100"
                            required
                        >
                    </div>

                    <div class="field">
                        <label>Ordre *</label>
                        <input
                            type="number"
                            name="sort_order"
                            value="{{ $year->terms->count() + 1 }}"
                            min="1"
                            max="20"
                            required
                        >
                    </div>

                    <div class="field">
                        <label>Début *</label>
                        <input
                            type="date"
                            name="starts_at"
                            value="{{ $year->starts_at->toDateString() }}"
                            min="{{ $year->starts_at->toDateString() }}"
                            max="{{ $year->ends_at->toDateString() }}"
                            required
                        >
                    </div>

                    <div class="field">
                        <label>Fin *</label>
                        <input
                            type="date"
                            name="ends_at"
                            value="{{ $year->ends_at->toDateString() }}"
                            min="{{ $year->starts_at->toDateString() }}"
                            max="{{ $year->ends_at->toDateString() }}"
                            required
                        >
                    </div>

                    <div class="form-actions" style="padding-top:4px;">
                        <label style="display:flex;align-items:center;gap:8px;font-size:12px;margin-right:auto;">
                            <input type="checkbox" name="is_current" value="1" style="width:auto;">
                            Définir comme période active
                        </label>
                        <button type="submit" class="btn btn-primary">+ Ajouter la période</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@empty
    <div class="panel">
        <div class="empty">
            <h3>Aucune année scolaire enregistrée</h3>
            <p>Créez votre première année scolaire ci-dessus pour structurer les classes et les futures périodes d'évaluation.</p>
        </div>
    </div>
@endforelse

@endsection
