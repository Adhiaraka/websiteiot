<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-body">
    <main class="auth-shell">
        <section class="auth-visual" aria-label="Laboratorium IoT">
            <div>
                <p class="eyebrow">Laboratorium IoT</p>
                <h1>Gerak Jatuh Bebas</h1>
                <p class="auth-copy">Pantau praktik siswa, data MQTT, input manual, dan grafik hasil percobaan dalam satu dashboard.</p>
            </div>
        </section>

        <section class="auth-card">
            <div class="auth-heading">
                <p class="section-kicker">Masuk akun</p>
                <h2>Login Dashboard</h2>
            </div>

            @if ($errors->any())
                <div class="notice notice-error">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('login.store') }}" class="stack-form">
                @csrf
                <label>
                    <span>Email</span>
                    <input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
                </label>
                <label>
                    <span>Password</span>
                    <input type="password" name="password" autocomplete="current-password" required>
                </label>
                <label class="check-row">
                    <input type="checkbox" name="remember" value="1">
                    <span>Ingat saya</span>
                </label>
                <button type="submit" class="primary-button">
                    <i data-lucide="log-in"></i>
                    Login
                </button>
            </form>

            <p class="auth-switch">Belum punya akun? <a href="{{ route('register') }}">Registrasi</a></p>
        </section>
    </main>
</body>
</html>
