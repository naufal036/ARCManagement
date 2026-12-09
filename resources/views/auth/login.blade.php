<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>ARC Management - Masuk</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet">
    @if (file_exists(public_path('images/logo1.png')))
        <link rel="icon" type="image/png" href="{{ asset('images/logo1.png') }}">
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            --login-sapphire: #3C5070;
            --login-royal-blue: #112250;
            --login-gold: #E0C58F;
            --login-swan-wing: #F5F0E9;
            --login-shellstone: #D9CBC2;
        }

        body.login-body {
            margin: 0;
            background: var(--login-swan-wing);
            color: var(--login-royal-blue);
            font-family: Inter, ui-sans-serif, system-ui, sans-serif;
        }

        .login-page {
            display: grid;
            grid-template-columns: 42% 58%;
            min-height: 100vh;
        }

        .login-panel {
            display: flex;
            flex-direction: column;
            min-width: 0;
            min-height: 100vh;
            padding: 48px clamp(28px, 5.45vw, 82px) 28px;
            background: var(--login-swan-wing);
        }

        .login-brand {
            display: flex;
            align-items: center;
            gap: 16px;
            width: fit-content;
            color: var(--login-royal-blue);
            text-decoration: none;
        }

        .login-brand__logo {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            object-fit: contain;
        }

        .login-brand__name {
            display: block;
            font-size: 20px;
            font-weight: 800;
            letter-spacing: -0.035em;
            line-height: 1.3;
        }

        .login-brand__description {
            display: block;
            margin-top: 2px;
            color: var(--login-sapphire);
            font-size: 13px;
            line-height: 1.4;
        }

        .login-content {
            display: flex;
            flex: 1;
            align-items: center;
            padding: 42px 0;
        }

        .login-form-wrap {
            width: 100%;
            max-width: 460px;
            margin: 0 auto;
        }

        .login-title {
            margin: 0;
            color: var(--login-royal-blue);
            font-size: clamp(28px, 2.45vw, 36px);
            font-weight: 800;
            letter-spacing: -0.045em;
            line-height: 1.2;
        }

        .login-description {
            margin: 12px 0 30px;
            color: var(--login-sapphire);
            font-size: 15px;
            line-height: 1.6;
        }

        .login-form {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .login-field label {
            display: block;
            margin-bottom: 8px;
            color: var(--login-royal-blue);
            font-size: 14px;
            font-weight: 700;
        }

        .login-input {
            box-sizing: border-box;
            width: 100%;
            min-height: 46px;
            padding: 11px 15px;
            border: 1px solid var(--login-shellstone);
            border-radius: 12px;
            background: transparent;
            color: var(--login-royal-blue);
            font: inherit;
            font-size: 14px;
            transition: border-color 150ms ease, box-shadow 150ms ease;
        }

        .login-input::placeholder {
            color: rgb(60 80 112 / 62%);
        }

        .login-input:focus {
            border-color: var(--login-sapphire);
            outline: none;
            box-shadow: 0 0 0 3px rgb(60 80 112 / 14%);
        }

        .login-password {
            position: relative;
        }

        .login-password .login-input {
            padding-right: 48px;
        }

        .login-password__toggle {
            position: absolute;
            top: 50%;
            right: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 4px;
            transform: translateY(-50%);
            border: 0;
            background: transparent;
            color: var(--login-sapphire);
            cursor: pointer;
        }

        .login-password__toggle:hover {
            color: var(--login-royal-blue);
        }

        .login-password__toggle:focus-visible,
        .login-forgot:focus-visible,
        .login-submit:focus-visible,
        .reset-modal__button:focus-visible {
            outline: 3px solid rgb(60 80 112 / 28%);
            outline-offset: 3px;
        }

        .login-password__toggle svg {
            width: 19px;
            height: 19px;
        }

        .login-options {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            color: var(--login-royal-blue);
            font-size: 14px;
        }

        .login-remember {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            cursor: pointer;
        }

        .login-remember input {
            width: 18px;
            height: 18px;
            margin: 0;
            accent-color: var(--login-royal-blue);
        }

        .login-forgot {
            color: var(--login-royal-blue);
            font-weight: 600;
            text-decoration: none;
        }

        .login-forgot:hover {
            color: var(--login-sapphire);
        }

        .login-submit {
            width: 100%;
            min-height: 48px;
            padding: 12px 18px;
            border: 0;
            border-radius: 12px;
            background: var(--login-royal-blue);
            color: var(--login-swan-wing);
            font: inherit;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: background-color 150ms ease;
        }

        .login-submit:hover {
            background: var(--login-sapphire);
        }

        .login-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding-top: 18px;
            border-top: 1px solid var(--login-shellstone);
            color: var(--login-sapphire);
            font-size: 12px;
        }

        .login-hero {
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-width: 0;
            min-height: 100vh;
            overflow: hidden;
            padding: 8vh clamp(40px, 4.7vw, 76px) 12vh;
            box-sizing: border-box;
            background: var(--login-royal-blue);
            color: var(--login-swan-wing);
        }

        .login-blueprint {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
        }

        .login-hero-content,
        .login-features {
            position: relative;
            z-index: 1;
        }

        .login-eyebrow {
            display: flex;
            align-items: center;
            gap: 18px;
            margin-bottom: clamp(34px, 5vh, 52px);
            color: var(--login-gold);
        }

        .login-eyebrow svg {
            width: 34px;
            height: 34px;
            flex: 0 0 auto;
        }

        .login-eyebrow__divider {
            width: 1px;
            height: 36px;
            background: rgb(217 203 194 / 55%);
        }

        .login-eyebrow__label {
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 0.28em;
        }

        .login-hero-title {
            max-width: 740px;
            margin: 0;
            font-size: clamp(34px, 3.8vw, 56px);
            font-weight: 800;
            letter-spacing: -0.045em;
            line-height: 1.08;
        }

        .login-hero-title__accent {
            display: block;
            color: var(--login-gold);
        }

        .login-hero-description {
            max-width: 660px;
            margin: 26px 0 0;
            color: var(--login-swan-wing);
            font-size: 16px;
            line-height: 1.7;
        }

        .login-features {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }

        .login-feature {
            min-width: 0;
            padding: 15px 20px 0 0;
            border-top: 1px solid var(--login-gold);
        }

        .login-feature + .login-feature {
            padding-left: 22px;
            border-left: 1px solid rgb(217 203 194 / 55%);
        }

        .login-feature__title {
            margin: 0;
            color: var(--login-gold);
            font-size: 15px;
            font-weight: 700;
            line-height: 1.4;
        }

        .login-feature__description {
            margin: 5px 0 0;
            color: var(--login-swan-wing);
            font-size: 13px;
            line-height: 1.55;
        }

        .reset-modal-backdrop {
            position: fixed;
            inset: 0;
            z-index: 50;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
            background: rgb(17 34 80 / 62%);
            backdrop-filter: blur(4px);
        }

        .reset-modal {
            box-sizing: border-box;
            width: 100%;
            max-width: 420px;
            padding: 32px 28px;
            border: 1px solid var(--login-shellstone);
            border-radius: 20px;
            background: #FFFFFF;
            text-align: center;
            box-shadow: 0 24px 48px -12px rgb(17 34 80 / 28%);
        }

        .reset-modal__icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 56px;
            height: 56px;
            margin: 0 auto 16px;
            border-radius: 9999px;
            background: #ECFDF5;
            color: #059669;
        }

        .reset-modal__title {
            margin: 0;
            color: var(--login-royal-blue);
            font-size: 20px;
            font-weight: 800;
            letter-spacing: -0.025em;
            line-height: 1.3;
        }

        .reset-modal__text {
            margin: 12px 0 24px;
            color: var(--login-sapphire);
            font-size: 14px;
            line-height: 1.65;
        }

        .reset-modal__button {
            width: 100%;
            min-height: 46px;
            padding: 12px 18px;
            border: 0;
            border-radius: 12px;
            background: var(--login-royal-blue);
            color: var(--login-swan-wing);
            font: inherit;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: background-color 150ms ease;
        }

        .reset-modal__button:hover {
            background: var(--login-sapphire);
        }

        @media (max-width: 1023px) {
            .login-page {
                display: block;
            }

            .login-panel {
                box-sizing: border-box;
                width: 100%;
                padding-inline: clamp(24px, 8vw, 72px);
            }

            .login-hero {
                display: none;
            }

            .login-form-wrap {
                max-width: 460px;
            }
        }

        @media (max-width: 520px) {
            .login-panel {
                padding-top: 28px;
                padding-bottom: 22px;
            }

            .login-brand__logo {
                width: 52px;
                height: 52px;
            }

            .login-brand__name {
                font-size: 18px;
            }

            .login-brand__description {
                font-size: 12px;
            }

            .login-content {
                padding: 42px 0;
            }

            .login-title {
                font-size: 29px;
            }

            .login-footer {
                flex-wrap: wrap;
                font-size: 11px;
            }
        }
    </style>
</head>
<body class="login-body antialiased">
    @php
        $statusMessage = session('status');
        $isPasswordResetSuccess = in_array($statusMessage, ['passwords.reset', __('passwords.reset')], true);
        $emailErrors = collect($errors->get('email'))->map(function ($message) {
            return in_array($message, ['auth.failed', 'These credentials do not match our records.'], true)
                ? 'Email atau kata sandi salah.'
                : $message;
        })->all();
        $passwordErrors = collect($errors->get('password'))->map(function ($message) {
            return in_array($message, ['auth.failed', 'These credentials do not match our records.'], true)
                ? 'Email atau kata sandi salah.'
                : $message;
        })->all();
    @endphp

    <div class="login-page">
        <main class="login-panel">
            <a href="{{ route('login') }}" class="login-brand" aria-label="ARC Management">
                <img src="{{ asset('images/logo1.png') }}" alt="Logo ARC Management" class="login-brand__logo">
                <span>
                    <span class="login-brand__name">ARC Management</span>
                    <span class="login-brand__description">Construction consulting company</span>
                </span>
            </a>

            <div class="login-content">
                <div class="login-form-wrap">
                    <div class="mb-8">
                        <h1 class="login-title">Selamat Datang Kembali</h1>
                        <p class="login-description">Masukkan email dan kata sandi Anda untuk mengakses akun.</p>
                    </div>

                    @if (! $isPasswordResetSuccess)
                        <x-auth-session-status class="mb-4" :status="$statusMessage" />
                    @endif

                    <form method="POST" action="{{ route('login') }}" class="login-form">
                        @csrf

                        <div class="login-field">
                            <label for="email">Email</label>
                            <input id="email" type="email" name="email" value="{{ old('email') }}"
                                placeholder="nama@arcmanagement.com"
                                required autofocus autocomplete="username"
                                class="login-input">
                            <x-input-error :messages="$emailErrors" class="mt-1.5" />
                        </div>

                        <div class="login-field">
                            <label for="password">Password</label>
                            <div class="login-password">
                                <input id="password" type="password" name="password"
                                    placeholder="Masukkan kata sandi"
                                    required autocomplete="current-password"
                                    class="login-input">

                                <button type="button" onclick="togglePassword()" aria-label="Tampilkan kata sandi"
                                    class="login-password__toggle">
                                    <svg id="eye-icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                        stroke-width="1.5" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                    </svg>
                                </button>
                            </div>
                            <x-input-error :messages="$passwordErrors" class="mt-1.5" />
                        </div>

                        <div class="login-options">
                            <label for="remember_me" class="login-remember">
                                <input id="remember_me" type="checkbox" name="remember">
                                <span>Ingat Saya</span>
                            </label>

                            @if (Route::has('password.request'))
                                <a href="{{ route('password.request') }}" class="login-forgot">
                                    Lupa Kata Sandi?
                                </a>
                            @endif
                        </div>

                        <button type="submit" class="login-submit">Masuk</button>
                    </form>
                </div>
            </div>

            <footer class="login-footer">
                <span>© 2026 ARC Management</span>
                <span>Internal operations platform</span>
            </footer>
        </main>

        <aside class="login-hero">
            <svg class="login-blueprint" viewBox="0 0 1000 800" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
                <g fill="none" stroke="#3C5070" stroke-width="1" opacity="0.5">
                    <path d="M0 130H1000M0 260H1000M0 390H1000M0 520H1000M0 650H1000M120 0V800M300 0V800M480 0V800M660 0V800M840 0V800" opacity="0.28" />
                    <path d="M520 610 760 490V215L520 340ZM760 490 1000 365V90L760 215ZM520 610V340M520 390 760 270 1000 145M520 445 760 325 1000 200M520 500 760 380 1000 255M520 555 760 435 1000 310M600 570V300M680 530V260M840 450V180M920 410V140" />
                    <path d="M390 690 650 560V405L390 535ZM650 560 910 430V275L650 405ZM390 575 650 445 910 315M390 615 650 485 910 355M470 650V495M550 610V455M730 520V365M810 480V325" opacity="0.7" />
                </g>
            </svg>

            <div class="login-hero-content">
                <div class="login-eyebrow">
                    <svg viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 27h24M7 24V10h18v14M5 10 16 4l11 6M11 24V14h3v10M18 24V14h3v10M13 10V7h6v3" />
                    </svg>
                    <span class="login-eyebrow__divider"></span>
                    <span class="login-eyebrow__label">OPERATIONAL INTELLIGENCE</span>
                </div>

                <h2 class="login-hero-title">
                    Satu ruang kerja untuk proyek konstruksi yang
                    <span class="login-hero-title__accent">lebih terkendali.</span>
                </h2>
                <p class="login-hero-description">Pantau progres, kontrak, tim, dokumen, dan laporan pengawasan melalui sistem yang terintegrasi untuk kebutuhan operasional PT Dasa Hartana Consultant.</p>
            </div>

            <div class="login-features">
                <div class="login-feature">
                    <h3 class="login-feature__title">Project control</h3>
                    <p class="login-feature__description">Visibilitas proyek dan progress lapangan.</p>
                </div>
                <div class="login-feature">
                    <h3 class="login-feature__title">Document governance</h3>
                    <p class="login-feature__description">Arsip terstruktur dengan workflow yang jelas.</p>
                </div>
                <div class="login-feature">
                    <h3 class="login-feature__title">Field reporting</h3>
                    <p class="login-feature__description">Laporan pengawasan untuk keputusan yang cepat.</p>
                </div>
            </div>
        </aside>
    </div>

    @if ($isPasswordResetSuccess)
        <div id="password-reset-success-modal"
             class="reset-modal-backdrop"
             role="dialog"
             aria-modal="true"
             aria-labelledby="password-reset-modal-title"
             onclick="if (event.target === this) closeResetSuccessModal()">
            <div class="reset-modal">
                <div class="reset-modal__icon">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M20 6 9 17l-5-5" />
                    </svg>
                </div>

                <h2 id="password-reset-modal-title" class="reset-modal__title">
                    Kata Sandi Berhasil Diperbarui
                </h2>

                <p class="reset-modal__text">
                    Kata sandi akun Anda telah berhasil diubah melalui perangkat ini. Silakan masuk kembali menggunakan kata sandi baru Anda.
                </p>

                <button type="button" onclick="closeResetSuccessModal()" class="reset-modal__button">
                    Oke
                </button>
            </div>
        </div>
    @endif

    <script>
        function togglePassword() {
            const pwdInput = document.getElementById("password");
            const eyeIcon = document.getElementById("eye-icon");

            if (pwdInput.type === "password") {
                pwdInput.type = "text";
                eyeIcon.innerHTML =
                    `<path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />`;
            } else {
                pwdInput.type = "password";
                eyeIcon.innerHTML =
                    `<path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />`;
            }
        }

        function closeResetSuccessModal() {
            const modal = document.getElementById("password-reset-success-modal");
            if (modal) {
                modal.remove();
            }
            const emailInput = document.getElementById("email");
            if (emailInput) {
                emailInput.focus();
            }
        }

        document.addEventListener("keydown", function (event) {
            if (event.key === "Escape") {
                closeResetSuccessModal();
            }
        });
    </script>
</body>
</html>
