<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion Admin — jovlotoX</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --blue:      #1565C0;
            --blue-dark: #003C8F;
            --orange:    #FF6D00;
        }

        * { margin:0; padding:0; box-sizing:border-box; }

        body {
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            background: linear-gradient(135deg, var(--blue-dark) 0%, var(--blue) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .login-card {
            background: #fff;
            border-radius: 24px;
            padding: 48px;
            width: 420px;
            box-shadow: 0 32px 80px rgba(0,0,30,0.3);
        }

        .logo-wrap {
            text-align: center;
            margin-bottom: 36px;
        }

        .logo-icon {
            width: 64px; height: 64px;
            background: linear-gradient(135deg, var(--blue-dark), var(--blue));
            border-radius: 18px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 30px;
            margin-bottom: 12px;
            box-shadow: 0 8px 24px rgba(21,101,192,0.35);
        }

        .logo-wrap h1 {
            font-size: 24px;
            font-weight: 900;
            color: var(--blue);
            letter-spacing: 1px;
        }

        .logo-wrap p {
            font-size: 12px;
            color: #9E9E9E;
            letter-spacing: 2px;
            text-transform: uppercase;
            margin-top: 4px;
        }

        .form-group { margin-bottom: 18px; }

        label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #333;
            margin-bottom: 7px;
        }

        input[type="email"],
        input[type="password"] {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #E8ECF0;
            border-radius: 12px;
            font-size: 15px;
            font-family: 'Inter', sans-serif;
            outline: none;
            transition: border-color 0.2s;
        }

        input:focus { border-color: var(--blue); }

        .error-msg {
            background: rgba(198,40,40,0.08);
            color: #C62828;
            border-left: 3px solid #C62828;
            padding: 12px 16px;
            border-radius: 10px;
            font-size: 13px;
            margin-bottom: 18px;
        }

        .btn-login {
            width: 100%;
            padding: 15px;
            background: var(--blue);
            color: #fff;
            font-family: 'Inter', sans-serif;
            font-size: 15px;
            font-weight: 800;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.2s;
            margin-top: 8px;
            letter-spacing: 0.3px;
        }

        .btn-login:hover {
            background: var(--blue-dark);
            transform: translateY(-1px);
            box-shadow: 0 8px 20px rgba(21,101,192,0.4);
        }

        .security-note {
            text-align: center;
            margin-top: 24px;
            font-size: 11px;
            color: #9E9E9E;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
        }

        .remember-row {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 20px;
        }

        .remember-row input[type="checkbox"] {
            width: auto;
            border: none;
            cursor: pointer;
        }

        .remember-row label {
            font-size: 13px;
            color: #616161;
            margin-bottom: 0;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="logo-wrap">
            <div class="logo-icon">🏆</div>
            <h1>jovlotoX</h1>
            <p>Panel Administrateur</p>
        </div>

        @if (session('error'))
            <div class="error-msg">⚠️ {{ session('error') }}</div>
        @endif

        @if ($errors->any())
            <div class="error-msg">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('admin.login.post') }}">
            @csrf

            <div class="form-group">
                <label for="email">Adresse e-mail</label>
                <input type="email" id="email" name="email"
                       value="{{ old('email') }}"
                       placeholder="admin@jovlotox.com"
                       autocomplete="email"
                       required autofocus>
            </div>

            <div class="form-group">
                <label for="password">Mot de passe</label>
                <input type="password" id="password" name="password"
                       placeholder="••••••••••••"
                       autocomplete="current-password"
                       required>
            </div>

            <div class="remember-row">
                <input type="checkbox" id="remember" name="remember">
                <label for="remember">Rester connecté</label>
            </div>

            <button type="submit" class="btn-login">
                Accéder au Panel
            </button>
        </form>

        <div class="security-note">
            🔒 Connexion chiffrée HTTPS · Accès réservé aux administrateurs autorisés
        </div>
    </div>
</body>
</html>
