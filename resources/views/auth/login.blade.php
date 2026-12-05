<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#172720">
    <title>{{ __('auth_ui.page_title_login') }} | {{ __('auth_ui.brand_name') }}</title>
    @include('partials.favicons')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Khmer:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            color-scheme: light;
            --ink: #1d2923;
            --muted: #6c7770;
            --forest: #244b3a;
            --forest-hover: #1c3b2c;
            --forest-dark: #172720;
            --cream: #e8d9bc;
            --cream-soft: #f7f1e3;
            --cream-accent: #d7c8aa;
            --sage: #dce8df;
            --paper: #f7f8f5;
        }

        body {
            min-height: 100vh;
            color: var(--ink);
            background: var(--paper);
            font-family: "Plus Jakarta Sans", "Noto Sans Khmer", ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            line-height: 1.5;
        }

        html[lang="km"] body {
            line-height: 1.7;
        }

        .login-shell {
            min-height: 100vh;
            padding: 0;
        }

        .login-frame {
            width: 100%;
            min-height: 100vh;
            overflow: hidden;
            background: #fff;
            border: 0;
            border-radius: 0;
            box-shadow: none;
        }

        .brand-panel {
            position: relative;
            overflow: hidden;
            color: #fff;
            isolation: isolate;
            background: #172720;
        }

        .brand-panel::after {
            position: absolute;
            content: "";
            border: 1px solid rgb(232 217 188 / 12%);
            border-radius: 50%;
            pointer-events: none;
            z-index: 0;
        }

        .brand-panel::before {
            position: absolute;
            z-index: -1;
            inset: -4%;
            content: "";
            background-image:
                linear-gradient(145deg, rgb(21 43 33 / 75%), rgb(13 31 24 / 84%)),
                url("{{ asset('images/1794729342_images (6).jpg') }}");
            background-position: center;
            background-size: cover;
            animation: room-photo-drift 28s ease-in-out infinite alternate;
        }

        .brand-panel::after {
            width: 330px;
            height: 330px;
            right: -160px;
            top: 160px;
        }

        @keyframes room-photo-drift {
            from { transform: scale(1); }
            to { transform: scale(1.09) translate3d(-1.2%, 1%, 0); }
        }

        .brand-content {
            position: relative;
            z-index: 1;
            display: flex;
            height: 100%;
            min-height: 100vh;
            flex-direction: column;
            justify-content: space-between;
            padding: 48px;
        }

        .brand-mark {
            display: inline-flex;
            width: 44px;
            height: 44px;
            flex: 0 0 44px;
            align-items: center;
            justify-content: center;
            color: #233a2e;
            background: var(--cream);
            border-radius: 14px;
            font-size: 19px;
            box-shadow: 0 6px 18px rgb(0 0 0 / 16%);
        }

        .brand-name {
            font-size: 16px;
            font-weight: 650;
            letter-spacing: .02em;
        }

        .brand-copy {
            max-width: 430px;
            padding: 56px 0 44px;
            animation: brand-copy-arrive .8s cubic-bezier(.2, .75, .25, 1) both;
        }

        @keyframes brand-copy-arrive {
            from { opacity: 0; transform: translateY(16px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .brand-eyebrow {
            color: var(--cream-accent);
            font-size: 12px;
            font-weight: 700;
            letter-spacing: .16em;
            text-transform: uppercase;
        }

        .brand-copy h2 {
            max-width: 410px;
            margin: 18px 0;
            font-family: Georgia, "Times New Roman", "Noto Sans Khmer", serif;
            font-size: clamp(36px, 3.6vw, 54px);
            font-weight: 400;
            letter-spacing: -.03em;
            line-height: 1.12;
            color: #fff;
        }

        html[lang="km"] .brand-copy h2 {
            font-family: "Noto Sans Khmer", sans-serif;
            font-size: clamp(30px, 3.2vw, 42px);
            font-weight: 600;
            letter-spacing: 0;
            line-height: 1.38;
        }

        .brand-copy p {
            max-width: 375px;
            color: rgb(255 255 255 / 76%);
            font-size: 16px;
            line-height: 1.75;
        }

        .showroom-card {
            display: flex;
            max-width: 375px;
            align-items: center;
            gap: 16px;
            padding: 17px 19px;
            background: rgb(255 255 255 / 9%);
            border: 1px solid rgb(232 217 188 / 20%);
            border-radius: 16px;
            backdrop-filter: blur(8px);
        }

        .showroom-icon {
            display: grid;
            width: 42px;
            height: 42px;
            flex: 0 0 42px;
            place-items: center;
            color: #ecd9b8;
            background: rgb(232 217 188 / 14%);
            border-radius: 12px;
        }

        .showroom-card small {
            display: block;
            margin-bottom: 3px;
            color: rgb(255 255 255 / 64%);
            font-size: 12px;
        }

        .showroom-card strong {
            font-size: 14px;
            font-weight: 600;
            color: #f9f3e7;
        }

        .brand-footnote {
            color: rgb(232 217 188 / 65%);
            font-size: 12px;
            letter-spacing: .04em;
        }

        .form-panel {
            display: flex;
            min-height: 100vh;
            flex-direction: column;
            justify-content: center;
            padding: 44px 56px;
            background: #fff;
        }

        .panel-topbar {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            margin-bottom: 20px;
        }

        .lang-switch {
            display: inline-flex;
            align-items: center;
            gap: 2px;
            padding: 3px;
            background: #f2f5f2;
            border: 1px solid #e3e9e4;
            border-radius: 999px;
        }

        .lang-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 12px;
            border-radius: 999px;
            color: #5d6961;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            transition: background-color .16s ease, color .16s ease, box-shadow .16s ease;
        }

        .lang-pill:hover {
            color: var(--forest);
        }

        .lang-pill.active {
            color: #fff;
            background: var(--forest);
            box-shadow: 0 2px 6px rgb(36 75 58 / 22%);
        }

        .login-form-wrap {
            width: min(100%, 410px);
            margin: 0 auto;
        }

        .form-eyebrow {
            margin-bottom: 10px;
            color: var(--forest);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .14em;
            text-transform: uppercase;
        }

        .form-heading {
            margin-bottom: 8px;
            font-family: Georgia, "Times New Roman", "Noto Sans Khmer", serif;
            font-size: 36px;
            font-weight: 400;
            letter-spacing: -.03em;
            color: var(--ink);
        }

        html[lang="km"] .form-heading {
            font-family: "Noto Sans Khmer", sans-serif;
            font-size: 28px;
            font-weight: 700;
            letter-spacing: 0;
        }

        .form-intro {
            margin-bottom: 24px;
            color: var(--muted);
            font-size: 14px;
            line-height: 1.65;
        }

        .role-switch {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 5px;
            margin-bottom: 10px;
            padding: 5px;
            background: #f0f3f0;
            border: 1px solid #e4eae4;
            border-radius: 12px;
        }

        .role-option {
            display: inline-flex;
            min-height: 42px;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 9px 12px;
            color: #5e6b62;
            border-radius: 9px;
            font-size: 13px;
            font-weight: 600;
            text-align: center;
            text-decoration: none;
            transition: color .18s ease, background-color .18s ease, box-shadow .18s ease;
        }

        .role-option:hover {
            color: var(--forest);
        }

        .role-option:focus-visible {
            outline: 2px solid var(--forest);
            outline-offset: 1px;
        }

        .role-option.active {
            color: var(--forest);
            background: #fff;
            box-shadow: 0 2px 6px rgb(23 39 32 / 10%);
        }

        .role-hint {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 22px;
            padding: 9px 13px;
            background: var(--cream-soft);
            border: 1px solid rgb(215 200 170 / 55%);
            border-radius: 10px;
            color: #493f2c;
            font-size: 12px;
        }

        .role-hint i {
            color: var(--forest);
        }

        .notice-banner {
            border-radius: 12px;
            padding: 13px 16px;
            font-size: 13.5px;
        }

        .notice-success {
            background: #edf6f0;
            border: 1px solid #bddac6;
            color: #1b4330;
        }

        .notice-error {
            background: #fdf2f2;
            border: 1px solid #f3c3c7;
            color: #842029;
        }

        .form-label {
            margin-bottom: 7px;
            color: #2f3b33;
            font-size: 12.5px;
            font-weight: 600;
        }

        .form-control {
            min-height: 50px;
            padding: 12px 14px;
            border-color: #dce3dd;
            border-radius: 10px;
            color: var(--ink);
            font-size: 14.5px;
            transition: border-color .18s ease, box-shadow .18s ease;
        }

        .form-control::placeholder {
            color: #9ba59e;
        }

        .form-control:focus {
            border-color: #5b876a;
            box-shadow: 0 0 0 4px rgb(36 75 58 / 12%);
        }

        .form-control.is-invalid {
            border-color: #dc3545;
            background-image: none;
        }

        .form-control.is-invalid:focus {
            border-color: #dc3545;
            box-shadow: 0 0 0 4px rgb(220 53 69 / 12%);
        }

        .password-field {
            display: flex;
            min-height: 50px;
            align-items: center;
            overflow: hidden;
            background: #fff;
            border: 1px solid #dce3dd;
            border-radius: 10px;
            transition: border-color .18s ease, box-shadow .18s ease;
        }

        .password-field:focus-within {
            border-color: #5b876a;
            box-shadow: 0 0 0 4px rgb(36 75 58 / 12%);
        }

        .password-field.has-error,
        .password-field.has-error:focus-within {
            border-color: #dc3545;
            box-shadow: 0 0 0 4px rgb(220 53 69 / 12%);
        }

        .password-field .form-control,
        .password-field .form-control:focus,
        .password-field .form-control.is-invalid {
            min-width: 0;
            border: 0;
            background-image: none;
            box-shadow: none;
            outline: 0;
        }

        .password-toggle {
            display: inline-grid;
            width: 48px;
            min-width: 48px;
            height: 48px;
            place-items: center;
            color: #6c7770;
            background: transparent;
            border: 0;
            border-radius: 0 9px 9px 0;
            transition: color .15s ease, background-color .15s ease;
        }

        .password-toggle:hover,
        .password-toggle:focus-visible {
            color: var(--forest);
            background: #f3f7f4;
        }

        .password-toggle:focus-visible {
            outline: 2px solid #5b876a;
            outline-offset: -4px;
        }

        .invalid-feedback {
            font-size: 12.5px;
            margin-top: 6px;
        }

        .form-check-input {
            width: 1.08em;
            height: 1.08em;
            border-color: #c2cdc4;
            cursor: pointer;
        }

        .form-check-input:checked {
            background-color: var(--forest);
            border-color: var(--forest);
        }

        .form-check-input:focus {
            border-color: var(--forest);
            box-shadow: 0 0 0 3px rgb(36 75 58 / 16%);
        }

        .form-check-label {
            color: #5a665e;
            font-size: 13px;
            cursor: pointer;
            user-select: none;
        }

        .btn-login {
            min-height: 52px;
            color: #fff;
            background: var(--forest);
            border: 1px solid var(--forest);
            border-radius: 11px;
            font-size: 14.5px;
            font-weight: 600;
            letter-spacing: .01em;
            transition: background-color .18s ease, transform .18s ease, box-shadow .18s ease;
        }

        .btn-login:hover,
        .btn-login:focus-visible {
            color: #fff;
            background: var(--forest-hover);
            border-color: var(--forest-hover);
            transform: translateY(-1px);
            box-shadow: 0 10px 22px rgb(23 39 32 / 16%);
        }

        .btn-login:disabled {
            color: #fff;
            background: var(--forest);
            border-color: var(--forest);
            opacity: .86;
            transform: none;
            cursor: wait;
        }

        .back-link {
            color: #59675e;
            font-size: 13px;
            text-decoration: none;
            transition: color .15s ease;
        }

        .back-link:hover,
        .back-link:focus-visible {
            color: var(--forest);
            text-decoration: underline;
        }

        .secure-note {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            margin-top: 30px;
            color: #7d8880;
            font-size: 11.5px;
        }

        .secure-note i {
            color: var(--forest);
        }

        /* Tablet layout (768px - 991.98px) */
        @media (max-width: 991.98px) {
            .login-shell {
                padding: 0;
            }

            .login-frame {
                max-width: none;
                min-height: 100vh;
            }

            .brand-content {
                min-height: auto;
                padding: 32px 36px;
                gap: 20px;
            }

            .brand-copy {
                max-width: 100%;
                padding: 8px 0 4px;
            }

            .brand-copy h2 {
                max-width: 100%;
                font-size: 32px;
                margin: 10px 0;
            }

            .brand-copy p {
                max-width: 540px;
                margin-bottom: 16px;
                font-size: 15px;
            }

            .brand-footnote {
                display: none;
            }

            .form-panel {
                min-height: auto;
                padding: 36px 40px 42px;
            }
        }

        /* Mobile layout (< 768px) */
        @media (max-width: 767.98px) {
            .login-shell {
                padding: 0;
                background: #fff;
                align-items: stretch !important;
            }

            .login-frame {
                width: 100%;
                min-height: 100vh;
                border: 0;
                border-radius: 0;
                box-shadow: none;
            }

            .brand-content {
                padding: 24px 22px 26px;
                gap: 14px;
            }

            .brand-copy {
                padding: 0;
            }

            .brand-copy h2 {
                font-size: 28px;
                margin: 8px 0 6px;
            }

            .brand-copy p,
            .showroom-card {
                display: none;
            }

            .form-panel {
                padding: 24px 20px 34px;
                justify-content: flex-start;
            }

            .panel-topbar {
                margin-bottom: 16px;
            }

            .form-heading {
                font-size: 30px;
            }

            .form-control {
                font-size: 16px;
            }

            .remember-row {
                flex-wrap: wrap;
                gap: 10px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                scroll-behavior: auto !important;
                transition-duration: .01ms !important;
                animation-duration: .01ms !important;
                animation-iteration-count: 1 !important;
            }
        }
    </style>
</head>
<body>
    @php($activeRole = old('role', $role))
    <main class="login-shell d-flex align-items-center justify-content-center">
        <div class="login-frame row g-0">
            <aside class="brand-panel col-lg-5" aria-label="{{ __('auth_ui.brand_name') }}">
                <div class="brand-content">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <a href="{{ route('landing') }}" class="d-inline-flex align-items-center gap-3 text-white text-decoration-none">
                            <span class="brand-mark" aria-hidden="true"><i class="fa-solid fa-couch"></i></span>
                            <span class="brand-name">{{ __('auth_ui.brand_name') }}</span>
                        </a>
                    </div>

                    <div class="brand-copy">
                        <div class="brand-eyebrow">{{ __('auth_ui.brand_eyebrow') }}</div>
                        <h2>{{ __('auth_ui.brand_headline') }}</h2>
                        <p>{{ __('auth_ui.brand_description') }}</p>
                        <div class="showroom-card">
                            <span class="showroom-icon" aria-hidden="true"><i class="fa-solid fa-chart-line"></i></span>
                            <span>
                                <small>{{ __('auth_ui.showroom_card_small') }}</small>
                                <strong>{{ __('auth_ui.showroom_card_strong') }}</strong>
                            </span>
                        </div>
                    </div>

                    <div class="brand-footnote">{{ __('auth_ui.brand_footnote') }}</div>
                </div>
            </aside>

            <section class="form-panel col-lg-7" aria-labelledby="login-heading">
                <div class="login-form-wrap">
                    <div class="panel-topbar">
                        <nav class="lang-switch" aria-label="{{ __('auth_ui.language_switcher_label') }}">
                            <a href="{{ route('locale.switch', 'en') }}"
                               lang="en"
                               hreflang="en"
                               class="lang-pill {{ app()->getLocale() === 'en' ? 'active' : '' }}"
                               @if (app()->getLocale() === 'en') aria-current="true" @endif>
                                <i class="fa-solid fa-globe" aria-hidden="true"></i> {{ __('auth_ui.lang_en_short') }}
                            </a>
                            <a href="{{ route('locale.switch', 'km') }}"
                               lang="km"
                               hreflang="km"
                               class="lang-pill {{ app()->getLocale() === 'km' ? 'active' : '' }}"
                               @if (app()->getLocale() === 'km') aria-current="true" @endif>
                                {{ __('auth_ui.lang_km_short') }}
                            </a>
                        </nav>
                    </div>

                    <div class="form-eyebrow">{{ __('auth_ui.form_eyebrow') }}</div>
                    <h1 id="login-heading" class="form-heading">{{ __('auth_ui.welcome_back') }}</h1>
                    <p class="form-intro">{{ __('auth_ui.form_intro') }}</p>

                    <nav class="role-switch" aria-label="{{ __('auth_ui.choose_account_type') }}">
                        <a href="{{ route('login', ['role' => 'admin']) }}"
                           data-role-option="admin"
                           class="role-option {{ $activeRole === 'admin' ? 'active' : '' }}"
                           @if ($activeRole === 'admin') aria-current="page" @endif>
                            <i class="fa-solid fa-user-shield" aria-hidden="true"></i>
                            <span>{{ __('auth_ui.role_admin') }}</span>
                        </a>
                        <a href="{{ route('login', ['role' => 'cashier']) }}"
                           data-role-option="cashier"
                           class="role-option {{ $activeRole === 'cashier' ? 'active' : '' }}"
                           @if ($activeRole === 'cashier') aria-current="page" @endif>
                            <i class="fa-solid fa-cash-register" aria-hidden="true"></i>
                            <span>{{ __('auth_ui.role_cashier') }}</span>
                        </a>
                    </nav>

                    <div id="role-hint"
                         class="role-hint"
                         data-admin-hint="{{ __('auth_ui.role_admin_hint') }}"
                         data-cashier-hint="{{ __('auth_ui.role_cashier_hint') }}"
                         aria-live="polite">
                        <i id="role-hint-icon"
                           class="fa-solid {{ $activeRole === 'admin' ? 'fa-shield-halved' : 'fa-store' }}"
                           aria-hidden="true"></i>
                        <span id="role-hint-text">
                            {{ $activeRole === 'admin' ? __('auth_ui.role_admin_hint') : __('auth_ui.role_cashier_hint') }}
                        </span>
                    </div>

                    @if (session('status') || session('success'))
                        <div class="alert notice-banner notice-success alert-dismissible fade show mb-4" role="status" aria-live="polite">
                            <div class="d-flex align-items-start gap-2">
                                <i class="fa-solid fa-circle-check mt-1" aria-hidden="true"></i>
                                <span>{{ session('status') ?? session('success') }}</span>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if (session('error') || $errors->any())
                        <div class="alert notice-banner notice-error alert-dismissible fade show mb-4" role="alert" aria-live="assertive">
                            <div class="d-flex align-items-start gap-2">
                                <i class="fa-solid fa-circle-exclamation mt-1" aria-hidden="true"></i>
                                <div>
                                    <strong class="d-block mb-1">{{ __('auth_ui.login_failed_title') }}</strong>
                                    <span>{{ session('error') ?? $errors->first() }}</span>
                                </div>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    <form id="login-form"
                          action="{{ route('login.store') }}"
                          method="POST"
                          data-email-required="{{ __('auth_ui.validation_email_required') }}"
                          data-email-invalid="{{ __('auth_ui.validation_email_invalid') }}"
                          data-password-required="{{ __('auth_ui.validation_password_required') }}">
                        @csrf
                        <input id="role-input" type="hidden" name="role" value="{{ $activeRole }}">
                        @error('role')
                            <div class="text-danger small mb-3" role="alert">{{ $message }}</div>
                        @enderror

                        <div class="mb-3">
                            <label for="email" class="form-label">{{ __('auth_ui.email_label') }}</label>
                            <input
                                id="email"
                                name="email"
                                type="email"
                                inputmode="email"
                                spellcheck="false"
                                value="{{ old('email') }}"
                                placeholder="{{ __('auth_ui.email_placeholder') }}"
                                required
                                autofocus
                                autocomplete="username"
                                aria-required="true"
                                aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                                aria-describedby="email-error"
                                class="form-control @error('email') is-invalid @enderror"
                            >
                            <div id="email-error" class="invalid-feedback @error('email') d-block @enderror" role="alert">
                                @error('email'){{ $message }}@enderror
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label">{{ __('auth_ui.password_label') }}</label>
                            <div id="password-field-wrap" class="password-field @error('password') has-error @enderror">
                                <input
                                    id="password"
                                    name="password"
                                    type="password"
                                    placeholder="{{ __('auth_ui.password_placeholder') }}"
                                    required
                                    autocomplete="current-password"
                                    aria-required="true"
                                    aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                                    aria-describedby="password-error"
                                    class="form-control @error('password') is-invalid @enderror"
                                >
                                <button
                                    id="toggle-password"
                                    type="button"
                                    class="password-toggle"
                                    aria-label="{{ __('auth_ui.show_password') }}"
                                    title="{{ __('auth_ui.show_password') }}"
                                    aria-controls="password"
                                    aria-pressed="false"
                                    data-show-label="{{ __('auth_ui.show_password') }}"
                                    data-hide-label="{{ __('auth_ui.hide_password') }}"
                                >
                                    <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                </button>
                            </div>
                            <div id="password-error" class="invalid-feedback @error('password') d-block @enderror" role="alert">
                                @error('password'){{ $message }}@enderror
                            </div>
                        </div>

                        <div class="remember-row d-flex align-items-center justify-content-between mb-4">
                            <div class="form-check">
                                <input id="remember"
                                       name="remember"
                                       type="checkbox"
                                       value="1"
                                       class="form-check-input"
                                       @checked(old('remember'))>
                                <label for="remember" class="form-check-label">{{ __('auth_ui.remember_me') }}</label>
                            </div>
                            <a id="forgot-password-link"
                               href="{{ route('password.request', ['role' => $activeRole]) }}"
                               data-base-href="{{ route('password.request') }}"
                               class="back-link fw-medium">{{ __('auth_ui.forgot_password_link') }}</a>
                        </div>

                        <button id="login-submit"
                                type="submit"
                                class="btn btn-login w-100 d-inline-flex align-items-center justify-content-center gap-2"
                                data-default-label="{{ __('auth_ui.sign_in_button') }}"
                                data-loading-label="{{ __('auth_ui.signing_in_button') }}">
                            <span id="login-spinner" class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
                            <span id="login-btn-text">{{ __('auth_ui.sign_in_button') }}</span>
                            <i id="login-btn-arrow" class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                        </button>

                        <div id="admin-register-cta"
                             class="text-center mt-3 pt-3 border-top {{ $activeRole === 'admin' ? '' : 'd-none' }}">
                            <span class="text-muted small">{{ __('auth_ui.no_admin_account') }}</span>
                            <a href="{{ route('register.admin') }}" class="back-link fw-semibold ms-1" style="color: var(--forest);">
                                <i class="fa-solid fa-user-shield me-1" aria-hidden="true"></i>{{ __('auth_ui.register_admin_link') }}
                            </a>
                        </div>

                        <div id="cashier-register-cta"
                             class="text-center mt-3 pt-3 border-top {{ $activeRole === 'cashier' ? '' : 'd-none' }}">
                            <span class="text-muted small">{{ __('auth_ui.no_cashier_account') }}</span>
                            <a href="{{ route('register') }}" class="back-link fw-semibold ms-1" style="color: var(--forest);">
                                <i class="fa-solid fa-user-plus me-1" aria-hidden="true"></i>{{ __('auth_ui.register_cashier_link') }}
                            </a>
                        </div>

                        <div class="text-center mt-3">
                            <a href="{{ route('landing') }}" class="back-link">
                                <i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i> {{ __('auth_ui.back_to_home') }}
                            </a>
                        </div>
                    </form>

                    <div class="secure-note">
                        <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                        <span>{{ __('auth_ui.secure_note') }}</span>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (() => {
            const form = document.getElementById('login-form');
            const emailInput = document.getElementById('email');
            const emailError = document.getElementById('email-error');
            const passwordInput = document.getElementById('password');
            const passwordFieldWrap = document.getElementById('password-field-wrap');
            const passwordError = document.getElementById('password-error');
            const passwordToggle = document.getElementById('toggle-password');
            const roleInput = document.getElementById('role-input');
            const roleOptions = document.querySelectorAll('[data-role-option]');
            const roleHint = document.getElementById('role-hint');
            const roleHintIcon = document.getElementById('role-hint-icon');
            const roleHintText = document.getElementById('role-hint-text');
            const adminRegisterCta = document.getElementById('admin-register-cta');
            const cashierRegisterCta = document.getElementById('cashier-register-cta');
            const forgotLink = document.getElementById('forgot-password-link');
            const submitBtn = document.getElementById('login-submit');
            const spinner = document.getElementById('login-spinner');
            const submitText = document.getElementById('login-btn-text');
            const submitArrow = document.getElementById('login-btn-arrow');

            if (form) {
                form.noValidate = true;
            }

            // Show / Hide Password
            if (passwordInput && passwordToggle) {
                passwordToggle.addEventListener('click', () => {
                    const isVisible = passwordInput.type === 'text';
                    const nextLabel = isVisible
                        ? passwordToggle.dataset.showLabel
                        : passwordToggle.dataset.hideLabel;

                    passwordInput.type = isVisible ? 'password' : 'text';
                    passwordToggle.setAttribute('aria-pressed', String(!isVisible));
                    passwordToggle.setAttribute('aria-label', nextLabel);
                    passwordToggle.setAttribute('title', nextLabel);
                    passwordToggle.querySelector('i').classList.toggle('fa-eye', isVisible);
                    passwordToggle.querySelector('i').classList.toggle('fa-eye-slash', !isVisible);
                    passwordInput.focus({ preventScroll: true });
                });
            }

            // Interactive Role Switcher (preserves typed credentials & works progressively)
            roleOptions.forEach((option) => {
                option.addEventListener('click', (event) => {
                    if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                        return;
                    }
                    event.preventDefault();
                    const selectedRole = option.dataset.roleOption;
                    if (!selectedRole || !roleInput) {
                        return;
                    }

                    roleInput.value = selectedRole;
                    roleOptions.forEach((item) => {
                        const isActive = item.dataset.roleOption === selectedRole;
                        item.classList.toggle('active', isActive);
                        if (isActive) {
                            item.setAttribute('aria-current', 'page');
                        } else {
                            item.removeAttribute('aria-current');
                        }
                    });

                    if (roleHint && roleHintText && roleHintIcon) {
                        const isAdmin = selectedRole === 'admin';
                        roleHintText.textContent = isAdmin
                            ? roleHint.dataset.adminHint
                            : roleHint.dataset.cashierHint;
                        roleHintIcon.className = isAdmin
                            ? 'fa-solid fa-shield-halved'
                            : 'fa-solid fa-store';
                    }

                    if (forgotLink && forgotLink.dataset.baseHref) {
                        const forgotUrl = new URL(forgotLink.dataset.baseHref, window.location.origin);
                        forgotUrl.searchParams.set('role', selectedRole);
                        forgotLink.href = forgotUrl.toString();
                    }

                    if (adminRegisterCta) {
                        adminRegisterCta.classList.toggle('d-none', selectedRole !== 'admin');
                    }

                    if (cashierRegisterCta) {
                        cashierRegisterCta.classList.toggle('d-none', selectedRole !== 'cashier');
                    }

                    const nextUrl = new URL(option.href, window.location.origin);
                    window.history.replaceState({}, '', nextUrl);
                });
            });

            // Inline Email & Password Validation
            const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
            let emailTouched = false;
            let passwordTouched = false;

            const setFieldError = (input, errorNode, message, wrapper = null) => {
                const hasError = message !== '';
                input.classList.toggle('is-invalid', hasError);
                input.setAttribute('aria-invalid', String(hasError));
                if (wrapper) {
                    wrapper.classList.toggle('has-error', hasError);
                }
                errorNode.textContent = message;
                errorNode.classList.toggle('d-block', hasError);
                return !hasError;
            };

            const validateEmail = () => {
                if (!emailInput || !emailError || !form) {
                    return true;
                }
                const value = emailInput.value.trim();
                if (value === '') {
                    return setFieldError(emailInput, emailError, form.dataset.emailRequired || '');
                }
                if (!emailPattern.test(value)) {
                    return setFieldError(emailInput, emailError, form.dataset.emailInvalid || '');
                }
                return setFieldError(emailInput, emailError, '');
            };

            const validatePassword = () => {
                if (!passwordInput || !passwordError || !form) {
                    return true;
                }
                if (passwordInput.value === '') {
                    return setFieldError(passwordInput, passwordError, form.dataset.passwordRequired || '', passwordFieldWrap);
                }
                return setFieldError(passwordInput, passwordError, '', passwordFieldWrap);
            };

            if (emailInput) {
                emailInput.addEventListener('blur', () => {
                    emailTouched = true;
                    validateEmail();
                });
                emailInput.addEventListener('input', () => {
                    if (emailTouched || emailInput.classList.contains('is-invalid')) {
                        validateEmail();
                    }
                });
            }

            if (passwordInput) {
                passwordInput.addEventListener('blur', () => {
                    passwordTouched = true;
                    validatePassword();
                });
                passwordInput.addEventListener('input', () => {
                    if (passwordTouched || passwordInput.classList.contains('is-invalid')) {
                        validatePassword();
                    }
                });
            }

            const resetSubmitState = () => {
                if (!submitBtn) {
                    return;
                }
                submitBtn.disabled = false;
                submitBtn.removeAttribute('aria-busy');
                spinner?.classList.add('d-none');
                submitArrow?.classList.remove('d-none');
                if (submitText && submitBtn.dataset.defaultLabel) {
                    submitText.textContent = submitBtn.dataset.defaultLabel;
                }
            };

            window.addEventListener('pageshow', resetSubmitState);

            if (form) {
                form.addEventListener('submit', (event) => {
                    emailTouched = true;
                    passwordTouched = true;
                    const isEmailValid = validateEmail();
                    const isPasswordValid = validatePassword();

                    if (!isEmailValid || !isPasswordValid) {
                        event.preventDefault();
                        (!isEmailValid ? emailInput : passwordInput)?.focus();
                        return;
                    }

                    if (submitBtn) {
                        submitBtn.disabled = true;
                        submitBtn.setAttribute('aria-busy', 'true');
                        spinner?.classList.remove('d-none');
                        submitArrow?.classList.add('d-none');
                        if (submitText && submitBtn.dataset.loadingLabel) {
                            submitText.textContent = submitBtn.dataset.loadingLabel;
                        }
                    }
                });
            }
        })();
    </script>
</body>
</html>
