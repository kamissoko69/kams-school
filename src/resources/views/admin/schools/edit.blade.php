@extends('admin.layout')

@section('title', 'Modifier l’établissement')
@section('heading', 'Modification')

@section('content')
    <h1>Modifier {{ $school->name }}</h1>
    <p class="muted">Modifiez les informations et l'abonnement de cet établissement.</p>

    <form method="POST" action="{{ route('admin.schools.update', $school) }}">
        @csrf
        @method('PUT')

        @include('admin.schools._form', [
            'buttonLabel' => 'Enregistrer les modifications',
            'school' => $school,
            'subscription' => $subscription
        ])
    </form>
@endsection