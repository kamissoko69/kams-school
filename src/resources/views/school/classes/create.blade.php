
@extends('school.layout')

@section('title', 'Créer une classe')
@section('breadcrumb', 'Nouvelle classe')

@section('content')

<style>
    .class-form-container {
        max-width: 1050px;
        margin: 0 auto;
    }

    .class-form-card {
        background: #fff;
        border: 1px solid #e8eaf0;
        border-radius: 16px;
        padding: 28px;
        margin-bottom: 22px;
    }

    .class-form-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 22px;
    }

    .class-form-field {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .class-form-field.full {
        grid-column: 1 / -1;
    }

    .class-form-field label {
        font-size: 14px;
        font-weight: 600;
        color: #303746;
    }

    .class-form-field input,
    .class-form-field select {
        width: 100%;
        min-height: 46px;
        border: 1px solid #dfe3eb;
        border-radius: 9px;
        padding: 10px 13px;
        font-size: 14px;
        background: #fff;
        color: #202938;
        box-sizing: border-box;
    }

    .class-form-field input:focus,
    .class-form-field select:focus {
        outline: none;
        border-color: var(--primary-color, #2563eb);
        box-shadow: 0 0 0 3px rgba(37, 99, 235, .09);
    }

    .class-form-field small {
        color: #8992a2;
        font-size: 12px;
    }

    .class-form-error {
        color: #c62828;
        font-size: 12px;
    }

    .class-form-actions {
        display: flex;
        justify-content: flex-end;
        gap: 12px;
        margin-top: 25px;
        flex-wrap: wrap;
    }

    .class-info-box {
        display: flex;
        gap: 13px;
        align-items: flex-start;
        background: #f2f6ff;
        border: 1px solid #dce7ff;
        border-radius: 11px;
        padding: 16px;
        color: #334b78;
        margin-bottom: 22px;
        font-size: 13px;
        line-height: 1.6;
    }

    @media(max-width: 650px) {
        .class-form-grid {
            grid-template-columns: 1fr;
        }

        .class-form-card {
            padding: 18px;
        }
    }
</style>

<div class="class-form-container">

    <div class="page-heading">
        <div>
            <h1>Créer une classe</h1>
            <p class="subtitle">
                Configurez une nouvelle classe pour votre établissement.
            </p>
        </div>

        <a href="{{ route('school.classes.index', $school->slug) }}"
           class="btn btn-light">
            Retour aux classes
        </a>
    </div>

    @if ($errors->any())
        <div style="background:#fff1f1;color:#a32121;border:1px solid #ffd5d5;padding:14px 18px;border-radius:10px;margin-bottom:20px;">
            <strong>Veuillez corriger les erreurs suivantes :</strong>
            <ul style="margin:8px 0 0 18px;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="class-info-box">
        <span style="font-size:21px;">ℹ</span>
        <div>
            <strong>Comment ça fonctionne ?</strong><br>
            Commencez par créer la classe. Une fois enregistrée, vous pourrez
            importer la liste des élèves depuis un fichier Excel, consulter
            les effectifs et gérer les informations de chaque élève.
        </div>
    </div>

    <form method="POST"
          action="{{ route('school.classes.store', $school->slug) }}">

        @csrf

        <div class="class-form-card">

            <h2 style="font-size:18px;margin:0 0 6px;">
                Informations générales
            </h2>

            <p style="font-size:13px;color:#8992a2;margin:0 0 24px;">
                Renseignez les informations principales de la classe.
            </p>

            <div class="class-form-grid">

                <div class="class-form-field">
                    <label for="name">Nom de la classe *</label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="{{ old('name') }}"
                        placeholder="Exemple : 6ème A"
                        maxlength="100"
                        required
                    >
                    @error('name')
                        <span class="class-form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="class-form-field">
                    <label for="level">Niveau scolaire</label>
                    <select id="level" name="level">
                        <option value="">Choisir un niveau</option>
                        @foreach ([
                            'Préscolaire',
                            'Fondamental 1',
                            'Fondamental 2',
                            'Secondaire',
                            'Lycée',
                            'Enseignement supérieur',
                            'Formation professionnelle'
                        ] as $level)
                            <option value="{{ $level }}"
                                @selected(old('level') === $level)>
                                {{ $level }}
                            </option>
                        @endforeach
                    </select>
                    @error('level')
                        <span class="class-form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="class-form-field">
                    <label for="cycle">Cycle (calcul du bulletin)</label>
                    <select id="cycle" name="cycle">
                        <option value="">Détection automatique</option>
                        @foreach (\App\Models\SchoolClass::CYCLES as $cycleKey => $cycleLabel)
                            <option value="{{ $cycleKey }}" @selected(old('cycle') === $cycleKey)>
                                {{ $cycleLabel }}
                            </option>
                        @endforeach
                    </select>
                    <small>1er cycle : moyenne simple. 2e cycle &amp; Lycée : (m+2n)/3 avec coefficients.</small>
                    @error('cycle')
                        <span class="class-form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="class-form-field">
                    <label for="academic_year">Année scolaire *</label>
                    <input
                        type="text"
                        id="academic_year"
                        name="academic_year"
                        value="{{ old('academic_year', $currentAcademicYear ?? (now()->year . '-' . (now()->year + 1))) }}"
                        placeholder="2026-2027"
                        maxlength="20"
                        required
                    >
                    <small>Exemple : 2026-2027</small>
                    @error('academic_year')
                        <span class="class-form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="class-form-field">
                    <label for="capacity">Capacité maximale</label>
                    <input
                        type="number"
                        id="capacity"
                        name="capacity"
                        value="{{ old('capacity') }}"
                        min="1"
                        max="5000"
                        placeholder="Exemple : 60"
                    >
                    <small>Nombre maximum d'élèves autorisés.</small>
                    @error('capacity')
                        <span class="class-form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="class-form-field full">
                    <label for="status">Statut de la classe *</label>
                    <select id="status" name="status" required>
                        <option value="active"
                            @selected(old('status', 'active') === 'active')>
                            Active
                        </option>
                        <option value="inactive"
                            @selected(old('status') === 'inactive')>
                            Inactive
                        </option>
                    </select>
                    @error('status')
                        <span class="class-form-error">{{ $message }}</span>
                    @enderror
                </div>

            </div>

            <div class="class-form-actions">
                <a href="{{ route('school.classes.index', $school->slug) }}"
                   class="btn btn-light">
                    Annuler
                </a>

                <button type="submit" class="btn btn-primary">
                    Créer la classe →
                </button>
            </div>

        </div>
    </form>

</div>

@endsection
