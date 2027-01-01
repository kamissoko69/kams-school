
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion — {{ $school->name }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            background: #f1f5f9;
            font-family: Arial, sans-serif;
            color: #172033;
        }
        .login {
            background: white;
            width: min(420px, 92%);
            padding: 35px;
            border-radius: 15px;
            box-shadow: 0 10px 35px #00000012;
        }
        .logo { max-width: 100px; max-height: 75px; }
        h1 { margin-bottom: 8px; }
        .muted { color: #64748b; }
        label { display: block; margin: 18px 0 7px; font-weight: bold; }
        input {
            width: 100%;
            padding: 13px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
        }
        button {
            width: 100%;
            padding: 14px;
            margin-top: 24px;
            background: {{ $school->primary_color }};
            color: white;
            border: 0;
            border-radius: 8px;
            font-weight: bold;
            cursor: pointer;
        }
        .error { color: #b91c1c; margin-top: 15px; }
    </style>
</head>
<body>
    <main class="login">
        @if($school->logo)
            <img class="logo" src="{{ $school->logo }}" alt="Logo">
        @endif

        <h1>{{ $school->name }}</h1>
        <p class="muted">Connectez-vous à votre espace scolaire.</p>

        @if($errors->any())
            <div class="error">
                @foreach($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('school.login.store', $school->slug) }}">
            @csrf

            <label>Adresse e-mail</label>
            <input type="email" name="email"
                   value="{{ old('email') }}" required autofocus>

            <label>Mot de passe</label>
            <input type="password" name="password" required>

            <button type="submit">Se connecter</button>
        </form>
    </main>
</body>
</html>
