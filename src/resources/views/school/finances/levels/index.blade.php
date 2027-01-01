@extends('school.layout')

@section('title', 'Niveaux financiers')
@section('breadcrumb', 'Finances / Niveaux')

@section('content')

<div class="page-heading">
    <div>
        <h1>Niveaux d'enseignement</h1>
        <p class="subtitle">Définissez les niveaux utilisés pour tarifer la scolarité (ex : Jardin, Primaire, 7ème-9ème, Lycée).</p>
    </div>
</div>

@include('school.finances._nav')

<div class="panel" style="margin-bottom:20px;">
    <div class="panel-head">
        <h2>Ajouter un niveau</h2>
    </div>

    <form method="POST" action="{{ route('school.finances.levels.store', $school->slug) }}">
        @csrf
        <div class="form-grid">
            <div class="field">
                <label for="name">Nom du niveau *</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" placeholder="Ex : Fondamental 1 / Lycée" maxlength="100" required>
            </div>
            <div class="field">
                <label for="order">Ordre d'affichage *</label>
                <input id="order" type="number" name="order" value="{{ old('order', $levels->count() + 1) }}" min="1" max="99" required>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">+ Ajouter le niveau</button>
            </div>
        </div>
    </form>
</div>

<div class="panel">
    <div class="panel-head">
        <h2>Niveaux configurés</h2>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Ordre</th>
                    <th>Nom</th>
                    <th>Tarifs liés</th>
                    <th>Contrats liés</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($levels as $level)
                    <tr>
                        <td>#{{ $level->order }}</td>
                        <td><strong>{{ $level->name }}</strong></td>
                        <td>{{ $level->school_fees_count }}</td>
                        <td>{{ $level->student_fee_contracts_count }}</td>
                        <td>
                            <form method="POST"
                                  action="{{ route('school.finances.levels.destroy', [$school->slug, $level->id]) }}"
                                  onsubmit="return confirm('Supprimer ce niveau ?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-light" style="color:#dc2626;">Supprimer</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <div class="empty">Aucun niveau configuré. Ajoutez votre premier niveau ci-dessus.</div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection
