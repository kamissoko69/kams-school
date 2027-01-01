@extends('admin.layout')

@section('title', 'Ajouter une école')
@section('heading', 'Nouvel établissement')

@section('content')
    <h1>Ajouter un établissement</h1>
    <p class="muted">Enregistrez une nouvelle école sur la plateforme.</p>

    <form method="POST" action="{{ route('admin.schools.store') }}">
        @csrf
        @include('admin.schools._form', [
            'buttonLabel' => 'Créer l’établissement',
            'school' => null,
            'subscription' => null
        ])
    </form>
@endsection