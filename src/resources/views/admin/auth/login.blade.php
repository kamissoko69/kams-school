
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion | KAMSTECH SCHOOL</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0; min-height: 100vh; display: grid;
            place-items: center; background: #080f1e;
            color: #f8fafc; font-family: Arial, sans-serif;
            padding: 20px;
        }
        .login {
            width: 100%; max-width: 420px; padding: 38px;
            background: #111c30; border: 1px solid #263650;
            border-radius: 18px;
        }
        .logo { color: #60a5fa; font-weight: 800; letter-spacing: 2px; }
        h1 { font-size: 25px; margin: 28px 0 8px; }
        p { color: #94a3b8; line-height: 1.5; }
        label { display: block; margin: 20px 0 8px; color: #cbd5e1; }
        input {
            width: 100%; padding: 14px; border-radius: 9px;
            border: 1px solid #334155; background: #0b1425;
            color: white; outline: none;
        }
        input:focus { border-color: #3b82f6; }
        button {
            width: 100%; padding: 15px; margin-top: 25px;
            border: 0; border-radius: 9px; background: #2563eb;
            color: white; font-weight: bold; cursor: pointer;
        }
        button:hover { background: #1d4ed8; }
        .error {
            background: #451a24; color: #fecaca;
            padding: 12px; border-radius: 8px; margin-top: 15px;
        }
        .remember { display: flex; gap: 9px; align-items: center; }
        .remember input { width: auto; }
        footer { margin-top: 28px; font-size: 12px; color: #64748b; }
    </style>
</head>
<body>
    <main class="login">
        <div class="logo">KAMSTECH GROUP</div>
        <h1>Administration centrale</h1>
        <p>Connectez-vous pour gérer la plateforme KAMSTECH SCHOOL.</p>

        @if ($errors->any())
            <div class="error">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('admin.login.store') }}">
            @csrf

            <label for="email">Adresse e-mail</label>
            <input id="email" type="email" name="email"
                   value="{{ old('email') }}" required autofocus>

            <label for="password">Mot de passe</label>
            <input id="password" type="password" name="password" required>

            <label class="remember">
                <input type="checkbox" name="remember" value="1">
                Se souvenir de moi
            </label>

            <button type="submit">Se connecter</button>
        </form>

        <footer>© {{ date('Y') }} KAMSTECH GROUP — Tous droits réservés.</footer>
    </main>
</body>
</html>
