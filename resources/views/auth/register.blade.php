<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Registrasi - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-body">
    <main class="auth-shell">
        <section class="auth-visual" aria-label="Laboratorium IoT">
            <div>
                <p class="eyebrow">Akun praktik</p>
                <h1>Kelola Hasil Percobaan</h1>
                <p class="auth-copy">Siswa mencatat benda dan berat setelah data masuk. Guru memantau kelas, siswa, dan hasil praktiknya.</p>
            </div>
        </section>

        <section class="auth-card">
            <div class="auth-heading">
                <p class="section-kicker">Buat akun</p>
                <h2>Registrasi</h2>
            </div>

            @if ($errors->any())
                <div class="notice notice-error">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('register.store') }}" class="stack-form" data-register-form>
                @csrf
                <label>
                    <span>Nama</span>
                    <input type="text" name="name" value="{{ old('name') }}" autocomplete="name" required autofocus>
                </label>
                <label>
                    <span>Email</span>
                    <input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required>
                </label>
                <div class="segmented-control" role="group" aria-label="Pilih role">
                    <label>
                        <input type="radio" name="role" value="siswa" @checked(old('role', 'siswa') === 'siswa')>
                        <span>Siswa</span>
                    </label>
                    <label>
                        <input type="radio" name="role" value="guru" @checked(old('role') === 'guru')>
                        <span>Guru</span>
                    </label>
                </div>
                <label data-class-field>
                    <span>Kelas siswa</span>
                    <select name="class_name">
                        <option value="">Pilih kelas</option>
                        @foreach ($classes as $class)
                            <option value="{{ $class }}" @selected(old('class_name') === $class)>{{ $class }}</option>
                        @endforeach
                    </select>
                </label>
                <label>
                    <span>Password</span>
                    <input type="password" name="password" autocomplete="new-password" required>
                </label>
                <label>
                    <span>Konfirmasi password</span>
                    <input type="password" name="password_confirmation" autocomplete="new-password" required>
                </label>
                <button type="submit" class="primary-button">
                    <i data-lucide="user-plus"></i>
                    Daftar
                </button>
            </form>

            <p class="auth-switch">Sudah punya akun? <a href="{{ route('login') }}">Login</a></p>
        </section>
    </main>
</body>
</html>
