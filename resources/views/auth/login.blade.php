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
            --ink: #17231d;
            --muted: #6b766f;
            --forest: #1b4332;
            --forest-hover: #143325;
            --forest-dark: #14221a;
            --gold: #e5b976;
            --cream: #e9d6ab;
            --cream-soft: #f8f2e4;
            --cream-accent: #f0d3a2;
            --sage: #dce8df;
            --paper: #fbfaf6;
        }

        body {
            min-height: 100vh;
            color: var(--ink);
            background: var(--paper);
            font-family: "Plus Jakarta Sans", "Noto Sans Khmer", ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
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
            background: var(--paper);
            border: 0;
            border-radius: 0;
        }

        .brand-panel {
            position: relative;
            overflow: hidden;
            color: #fff;
            isolation: isolate;
            background: var(--forest-dark);
        }

        .brand-panel::before {
            position: absolute;
            z-index: -1;
            inset: -3%;
            content: "";
            background-image:
                radial-gradient(circle at 24% 58%, rgb(24 22 16 / 42%) 0%, transparent 62%),
                linear-gradient(95deg, rgb(20 22 18 / 58%) 0%, rgb(24 24 18 / 30%) 52%, rgb(20 20 16 / 8%) 100%),
                url("{{ asset('images/login-hero.jpg') }}");
            background-position: center;
            background-size: cover;
            animation: room-photo-drift 28s ease-in-out infinite alternate;
        }

        .brand-panel::after {
            position: absolute;
            content: "";
            width: 310px;
            height: 310px;
            right: -115px;
            top: -15px;
            border: 1px solid rgb(255 255 255 / 24%);
            border-radius: 50%;
            pointer-events: none;
            z-index: 0;
        }

        .brand-arc-left {
            position: absolute;
            width: 240px;
            height: 240px;
            left: -135px;
            top: 205px;
            border: 1px solid rgb(255 255 255 / 20%);
            border-radius: 50%;
            pointer-events: none;
            z-index: 0;
        }

        .brand-sparkle {
            position: absolute;
            color: rgb(255 255 255 / 55%);
            pointer-events: none;
            z-index: 0;
            line-height: 1;
        }

        @keyframes room-photo-drift {
            from { transform: scale(1); }
            to { transform: scale(1.08) translate3d(-1.2%, 1%, 0); }
        }

        .brand-content {
            position: relative;
            z-index: 1;
            display: flex;
            height: 100%;
            min-height: 100vh;
            flex-direction: column;
            justify-content: space-between;
            padding: 36px 44px 32px;
        }

        .brand-logo-img {
            display: block;
            width: 176px;
            max-width: 100%;
            height: auto;
            object-fit: contain;
            filter: drop-shadow(0 4px 14px rgb(0 0 0 / 30%));
        }

        .brand-copy {
            max-width: 440px;
            padding: 44px 0 36px;
            animation: brand-copy-arrive .8s cubic-bezier(.2, .75, .25, 1) both;
        }

        @keyframes brand-copy-arrive {
            from { opacity: 0; transform: translateY(16px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .brand-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--cream-accent);
            font-size: 11.5px;
            font-weight: 700;
            letter-spacing: .16em;
            text-transform: uppercase;
        }

        .brand-eyebrow::before {
            content: "";
            width: 22px;
            height: 2px;
            border-radius: 999px;
            background: var(--gold);
        }

        .brand-copy h2 {
            max-width: 420px;
            margin: 18px 0;
            font-family: "Plus Jakarta Sans", "Noto Sans Khmer", sans-serif;
            font-size: clamp(34px, 3.4vw, 48px);
            font-weight: 700;
            letter-spacing: -.025em;
            line-height: 1.15;
            color: #fff;
        }

        html[lang="km"] .brand-copy h2 {
            font-family: "Noto Sans Khmer", sans-serif;
            font-size: clamp(29px, 3.1vw, 40px);
            font-weight: 700;
            letter-spacing: 0;
            line-height: 1.4;
        }

        .brand-copy p {
            max-width: 390px;
            color: rgb(255 255 255 / 78%);
            font-size: 15.5px;
            line-height: 1.75;
            margin-bottom: 22px;
        }

        .showroom-card {
            display: flex;
            max-width: 360px;
            align-items: center;
            gap: 14px;
            padding: 13px 16px;
            background: rgb(58 50 38 / 46%);
            border: 1px solid rgb(255 255 255 / 22%);
            border-radius: 14px;
            backdrop-filter: blur(12px);
        }

        .showroom-icon {
            display: grid;
            width: 38px;
            height: 38px;
            flex: 0 0 38px;
            place-items: center;
            color: #f3d7a0;
            background: rgb(255 255 255 / 12%);
            border: 1px solid rgb(255 255 255 / 18%);
            border-radius: 10px;
        }

        .showroom-card small {
            display: block;
            margin-bottom: 1px;
            color: rgb(255 255 255 / 72%);
            font-size: 11.5px;
        }

        .showroom-card strong {
            font-size: 13.5px;
            font-weight: 600;
            color: #ffffff;
        }

        .brand-feature-pills {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            max-width: 360px;
            margin-top: 12px;
        }

        .brand-feature-pill {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 6px 12px;
            border-radius: 999px;
            background: rgb(24 30 22 / 62%);
            border: 1px solid rgb(233 214 171 / 24%);
            backdrop-filter: blur(10px);
            color: rgb(255 255 255 / 92%);
            font-size: 11.5px;
            font-weight: 600;
        }

        .brand-feature-pill i {
            color: var(--gold);
            font-size: 11px;
        }

        .brand-footnote {
            color: rgb(255 255 255 / 74%);
            font-size: 11.5px;
            letter-spacing: .01em;
        }

        .form-panel {
            display: flex;
            min-height: 100vh;
            flex-direction: column;
            justify-content: center;
            padding: 32px 44px;
            background:
                radial-gradient(circle at 88% 12%, rgb(243 231 206 / 45%) 0%, transparent 48%),
                radial-gradient(circle at 12% 90%, rgb(27 67 50 / 4%) 0%, transparent 42%),
                var(--paper);
        }

        .login-form-wrap {
            width: min(100%, 510px);
            margin: 0 auto;
        }

        .panel-topbar {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            margin-bottom: 16px;
        }

        .lang-switch {
            display: inline-flex;
            align-items: center;
            gap: 2px;
            padding: 3px;
            background: #ffffff;
            border: 1px solid #e6dfd1;
            border-radius: 999px;
            box-shadow: 0 2px 8px rgb(24 36 28 / 5%);
        }

        .lang-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 13px;
            border-radius: 999px;
            color: #5a655e;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            transition: background-color .16s ease, color .16s ease, box-shadow .16s ease;
        }

        .lang-pill:hover {
            color: var(--forest);
        }

        .lang-pill.active {
            color: #ffffff;
            background: var(--forest);
            box-shadow: 0 2px 6px rgb(27 67 50 / 24%);
        }

        .login-card-surface {
            background: #ffffff;
            border: 1px solid #efeae0;
            border-radius: 22px;
            padding: 38px 40px 32px;
            box-shadow: 0 20px 50px rgb(24 38 30 / 7%);
        }

        .form-eyebrow {
            margin-bottom: 8px;
            color: #3f584b;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .12em;
            text-transform: uppercase;
        }

        .form-heading {
            margin-bottom: 8px;
            font-family: "Plus Jakarta Sans", "Noto Sans Khmer", sans-serif;
            font-size: 31px;
            font-weight: 700;
            letter-spacing: -.025em;
            color: var(--ink);
        }

        html[lang="km"] .form-heading {
            font-family: "Noto Sans Khmer", sans-serif;
            font-size: 27px;
            font-weight: 700;
            letter-spacing: 0;
        }

        .form-intro {
            margin-bottom: 22px;
            color: var(--muted);
            font-size: 14px;
            line-height: 1.65;
        }

        .role-switch {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 5px;
            margin-bottom: 12px;
            padding: 5px;
            background: #f5f1e8;
            border: 1px solid #ebe4d6;
            border-radius: 12px;
        }

        .role-option {
            display: inline-flex;
            min-height: 42px;
            align-items: center;
            justify-content: center;
            gap: 7px;
            padding: 8px 14px;
            color: #556159;
            border: 1px solid transparent;
            border-radius: 9px;
            font-size: 13.5px;
            font-weight: 600;
            text-align: center;
            text-decoration: none;
            transition: color .18s ease, background-color .18s ease, border-color .18s ease, box-shadow .18s ease;
        }

        .role-option:hover {
            color: var(--forest);
        }

        .role-option:focus-visible {
            outline: 2px solid var(--forest);
            outline-offset: 1px;
        }

        .role-option.active {
            color: #ffffff;
            background: var(--forest);
            border-color: var(--forest);
            box-shadow: 0 3px 10px rgb(27 67 50 / 22%);
        }

        .role-option.active i {
            color: #ffffff;
        }

        .role-hint {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 20px;
            padding: 10px 14px;
            background: var(--cream-soft);
            border: 1px solid #eadcc2;
            border-radius: 10px;
            color: #4c4230;
            font-size: 12.5px;
        }

        .role-hint i {
            color: #4a5548;
        }

        .demo-fill-bar {
            display: flex;
            align-items: center;
            justify-content: center;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 16px;
            padding: 2px 0;
            font-size: 11.5px;
        }

        .demo-fill-label {
            color: #4a5850;
            font-weight: 600;
        }

        .demo-fill-label i {
            color: #2f3b33;
        }

        .demo-fill-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 8px;
            border: 1px solid #dde3df;
            background: #ffffff;
            color: #24332b;
            font-size: 11.5px;
            font-weight: 600;
            transition: all .15s ease;
        }

        .demo-fill-pill:hover {
            background: var(--forest);
            border-color: var(--forest);
            color: #ffffff;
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

        .input-field-wrap,
        .password-field {
            display: flex;
            min-height: 50px;
            align-items: center;
            overflow: hidden;
            background: #fff;
            border: 1px solid #d7ddd9;
            border-radius: 11px;
            transition: border-color .18s ease, box-shadow .18s ease;
        }

        .input-field-wrap:focus-within,
        .password-field:focus-within {
            border-color: #2b5442;
            box-shadow: 0 0 0 3px rgb(27 67 50 / 12%);
        }

        .input-field-wrap.has-error,
        .input-field-wrap.has-error:focus-within,
        .password-field.has-error,
        .password-field.has-error:focus-within {
            border-color: #dc3545;
            box-shadow: 0 0 0 4px rgb(220 53 69 / 11%);
        }

        .field-leading-icon {
            display: inline-grid;
            width: 42px;
            flex: 0 0 42px;
            place-items: center;
            color: #87928b;
            font-size: 14px;
            pointer-events: none;
            transition: color .15s ease;
        }

        .input-field-wrap:focus-within .field-leading-icon,
        .password-field:focus-within .field-leading-icon {
            color: var(--forest);
        }

        .form-control {
            min-height: 48px;
            padding: 12px 14px 12px 2px;
            border: 0;
            border-radius: 0;
            color: var(--ink);
            font-size: 14.5px;
            background: transparent;
        }

        .form-control::placeholder {
            color: #9ba59e;
        }

        .form-control:focus,
        .form-control.is-invalid,
        .form-control.is-invalid:focus {
            min-width: 0;
            border: 0;
            background-image: none;
            box-shadow: none;
            outline: 0;
        }

        .password-toggle {
            display: inline-grid;
            width: 46px;
            min-width: 46px;
            height: 48px;
            place-items: center;
            color: #6c7770;
            background: transparent;
            border: 0;
            border-radius: 0 10px 10px 0;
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

        .caps-lock-hint {
            display: flex;
            align-items: center;
            gap: 6px;
            margin-top: 6px;
            padding: 5px 10px;
            border-radius: 8px;
            background: #fef6e4;
            border: 1px solid #eed29a;
            color: #8a5609;
            font-size: 12px;
            font-weight: 600;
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
            box-shadow: 0 0 0 3px rgb(30 68 51 / 16%);
        }

        .form-check-label {
            color: #5a665e;
            font-size: 13px;
            cursor: pointer;
            user-select: none;
        }

        .btn-login {
            min-height: 50px;
            color: #fff;
            background: var(--forest);
            border: 1.5px solid var(--forest);
            border-radius: 11px;
            font-size: 14.5px;
            font-weight: 600;
            letter-spacing: .01em;
            transition: background-color .18s ease, border-color .18s ease, color .18s ease, transform .18s ease, box-shadow .18s ease;
        }

        .btn-login:hover,
        .btn-login:focus-visible {
            color: #f9eed4;
            background: var(--forest-hover);
            border-color: var(--gold);
            transform: translateY(-1px);
            box-shadow: 0 10px 22px rgb(23 39 32 / 18%);
        }

        .btn-login:disabled {
            color: #fff;
            background: var(--forest);
            border-color: var(--forest);
            opacity: .86;
            transform: none;
            cursor: wait;
        }

        .auth-divider {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 16px 0 14px;
            color: #8a948d;
            font-size: 12px;
            font-weight: 500;
            text-transform: lowercase;
        }

        .auth-divider::before,
        .auth-divider::after {
            content: "";
            flex: 1 1 0;
            height: 1px;
            background: #ebe5d9;
        }

        .btn-google {
            min-height: 48px;
            color: #202b25;
            background: #ffffff;
            border: 1px solid #d7ddd9;
            border-radius: 11px;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            transition: background-color .16s ease, border-color .16s ease, box-shadow .16s ease, transform .16s ease;
        }

        .btn-google:hover,
        .btn-google:focus-visible {
            color: #14221a;
            background: #f8faf8;
            border-color: #b7c4bc;
            box-shadow: 0 6px 16px rgb(24 38 30 / 7%);
            transform: translateY(-1px);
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
            margin-top: 22px;
            color: #7d8880;
            font-size: 11.5px;
        }

        .secure-note i {
            color: var(--forest);
        }

        /* Tablet layout (768px - 991.98px) */
        @media (max-width: 991.98px) {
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
                padding: 32px 32px 42px;
            }
        }

        /* Mobile layout (< 768px) */
        @media (max-width: 767.98px) {
            .login-shell {
                background: #fdfcf9;
                align-items: stretch !important;
            }

            .brand-content {
                padding: 24px 22px 26px;
                gap: 14px;
            }

            .brand-logo-img {
                width: 196px;
            }

            .brand-copy {
                padding: 0;
            }

            .brand-copy h2 {
                font-size: 28px;
                margin: 8px 0 6px;
            }

            .brand-copy p,
            .showroom-card,
            .brand-feature-pills {
                display: none;
            }

            .form-panel {
                padding: 20px 16px 32px;
                justify-content: flex-start;
            }

            .login-card-surface {
                padding: 24px 20px 22px;
                border-radius: 18px;
            }

            .panel-topbar {
                margin-bottom: 14px;
            }

            .form-heading {
                font-size: 28px;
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
    @php
        $activeRole = old('role', $role);
        $demoAccounts = $localDemoAccounts ?? [];
    @endphp
    <main class="login-shell d-flex align-items-center justify-content-center">
        <div class="login-frame row g-0">
            <aside class="brand-panel col-lg-6" aria-label="{{ __('auth_ui.brand_name') }}">
                <span class="brand-arc-left" aria-hidden="true"></span>
                <span class="brand-sparkle" style="top: 9%; left: 53%; font-size: 11px;" aria-hidden="true">&#10022;</span>
                <span class="brand-sparkle" style="top: 17%; left: 58%; font-size: 8px;" aria-hidden="true">&#10022;</span>
                <span class="brand-sparkle" style="top: 23%; left: 72%; font-size: 10px;" aria-hidden="true">&#10022;</span>
                <span class="brand-sparkle" style="top: 34%; left: 48%; font-size: 9px;" aria-hidden="true">&#10022;</span>
                <div class="brand-content">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <a href="{{ route('login') }}" class="d-inline-flex align-items-center text-white text-decoration-none">
                            <img src="{{ asset('images/brand-logo-light.png') }}?v=2" alt="{{ __('auth_ui.brand_name') }}" class="brand-logo-img">
                            <span class="visually-hidden">{{ __('auth_ui.brand_name') }}</span>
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

                        <div class="brand-feature-pills">
                            <span class="brand-feature-pill">
                                <i class="fa-solid fa-receipt" aria-hidden="true"></i>
                                <span>{{ __('auth_ui.brand_pill_pos') }}</span>
                            </span>
                            <span class="brand-feature-pill">
                                <i class="fa-solid fa-boxes-stacked" aria-hidden="true"></i>
                                <span>{{ __('auth_ui.brand_pill_stock') }}</span>
                            </span>
                            <span class="brand-feature-pill">
                                <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                                <span>{{ __('auth_ui.brand_pill_2fa') }}</span>
                            </span>
                        </div>
                    </div>

                    <div class="brand-footnote">{{ __('auth_ui.brand_footnote') }}</div>
                </div>
            </aside>

            <section class="form-panel col-lg-6" aria-labelledby="login-heading">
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

                    <div class="login-card-surface">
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
                                <div id="email-field-wrap" class="input-field-wrap @error('email') has-error @enderror">
                                    <span class="field-leading-icon" aria-hidden="true">
                                        <i class="fa-regular fa-envelope"></i>
                                    </span>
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
                                </div>
                                <div id="email-error" class="invalid-feedback @error('email') d-block @enderror" role="alert">
                                    @error('email'){{ $message }}@enderror
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="password" class="form-label">{{ __('auth_ui.password_label') }}</label>
                                <div id="password-field-wrap" class="password-field @error('password') has-error @enderror">
                                    <span class="field-leading-icon" aria-hidden="true">
                                        <i class="fa-solid fa-lock"></i>
                                    </span>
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
                                <div id="caps-lock-warning" class="caps-lock-hint d-none" role="status" aria-live="polite">
                                    <i class="fa-solid fa-keyboard" aria-hidden="true"></i>
                                    <span>{{ __('auth_ui.caps_lock_warning') }}</span>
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

                            <div class="auth-divider" aria-hidden="true">
                                <span>{{ __('auth_ui.or_divider') }}</span>
                            </div>

                            <a id="google-login-link"
                               href="{{ route('auth.google', ['role' => $activeRole]) }}"
                               data-base-href="{{ route('auth.google') }}"
                               class="btn btn-google w-100 d-inline-flex align-items-center justify-content-center gap-2">
                                <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">
                                    <path fill="#EA4335" d="M12 10.2v3.9h5.5c-.24 1.26-.96 2.32-2.04 3.04l3.3 2.56c1.92-1.77 3.04-4.38 3.04-7.48 0-.72-.06-1.42-.18-2.02H12z"/>
                                    <path fill="#4285F4" d="M12 22c2.75 0 5.06-.91 6.75-2.46l-3.3-2.56c-.91.61-2.08.98-3.45.98-2.65 0-4.9-1.79-5.7-4.2H2.89v2.64C4.57 19.74 8.01 22 12 22z"/>
                                    <path fill="#FBBC05" d="M6.3 13.76A5.99 5.99 0 0 1 6 12c0-.61.11-1.21.3-1.76V7.6H2.89A9.97 9.97 0 0 0 2 12c0 1.61.39 3.13 1.09 4.4l3.21-2.64z"/>
                                    <path fill="#34A853" d="M12 6.04c1.5 0 2.84.52 3.9 1.53l2.92-2.92C17.05 2.99 14.74 2 12 2 8.01 2 4.57 4.26 2.89 7.6l3.41 2.64c.8-2.41 3.05-4.2 5.7-4.2z"/>
                                </svg>
                                <span>{{ __('auth_ui.google_sign_in') }}</span>
                            </a>

                            @if (! empty($demoAccounts))
                                <div id="local-demo-bar" class="demo-fill-bar">
                                    <span class="demo-fill-label">
                                        <i class="fa-solid fa-bolt me-1" aria-hidden="true"></i>{{ __('auth_ui.demo_quick_fill_label') }}
                                    </span>
                                    @if (! empty($demoAccounts['admin']))
                                        <button type="button"
                                                class="demo-fill-pill js-demo-fill"
                                                data-demo-role="admin"
                                                data-demo-email="{{ $demoAccounts['admin'] }}">
                                            <i class="fa-regular fa-address-card" aria-hidden="true"></i>
                                            <span>{{ __('auth_ui.demo_fill_admin') }}</span>
                                        </button>
                                    @endif
                                    @if (! empty($demoAccounts['cashier']))
                                        <button type="button"
                                                class="demo-fill-pill js-demo-fill"
                                                data-demo-role="cashier"
                                                data-demo-email="{{ $demoAccounts['cashier'] }}">
                                            <i class="fa-regular fa-address-card" aria-hidden="true"></i>
                                            <span>{{ __('auth_ui.demo_fill_cashier') }}</span>
                                        </button>
                                    @endif
                                </div>
                            @endif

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
                        </form>
                    </div>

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
            const emailFieldWrap = document.getElementById('email-field-wrap');
            const emailError = document.getElementById('email-error');
            const passwordInput = document.getElementById('password');
            const passwordFieldWrap = document.getElementById('password-field-wrap');
            const passwordError = document.getElementById('password-error');
            const passwordToggle = document.getElementById('toggle-password');
            const capsLockWarning = document.getElementById('caps-lock-warning');
            const roleInput = document.getElementById('role-input');
            const roleOptions = document.querySelectorAll('[data-role-option]');
            const roleHint = document.getElementById('role-hint');
            const roleHintIcon = document.getElementById('role-hint-icon');
            const roleHintText = document.getElementById('role-hint-text');
            const adminRegisterCta = document.getElementById('admin-register-cta');
            const cashierRegisterCta = document.getElementById('cashier-register-cta');
            const forgotLink = document.getElementById('forgot-password-link');
            const googleLoginLink = document.getElementById('google-login-link');
            const submitBtn = document.getElementById('login-submit');
            const spinner = document.getElementById('login-spinner');
            const submitText = document.getElementById('login-btn-text');
            const submitArrow = document.getElementById('login-btn-arrow');

            if (form) {
                form.noValidate = true;
            }

            // Show / Hide Password & Caps Lock Detection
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

            if (passwordInput && capsLockWarning) {
                const syncCapsLock = (event) => {
                    if (typeof event.getModifierState !== 'function') {
                        return;
                    }
                    capsLockWarning.classList.toggle('d-none', !event.getModifierState('CapsLock'));
                };
                passwordInput.addEventListener('keydown', syncCapsLock);
                passwordInput.addEventListener('keyup', syncCapsLock);
                passwordInput.addEventListener('blur', () => capsLockWarning.classList.add('d-none'));
            }

            // Inline Email & Password Validation (never scold on premature blur of untouched empty autofocus input)
            const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
            let emailTouched = false;
            let passwordTouched = false;
            let submitAttempted = false;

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
                    return setFieldError(emailInput, emailError, form.dataset.emailRequired || '', emailFieldWrap);
                }
                if (!emailPattern.test(value)) {
                    return setFieldError(emailInput, emailError, form.dataset.emailInvalid || '', emailFieldWrap);
                }
                return setFieldError(emailInput, emailError, '', emailFieldWrap);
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

            const applyRoleSelection = (selectedRole, targetHref = null) => {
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

                if (googleLoginLink && googleLoginLink.dataset.baseHref) {
                    const googleUrl = new URL(googleLoginLink.dataset.baseHref, window.location.origin);
                    googleUrl.searchParams.set('role', selectedRole);
                    googleLoginLink.href = googleUrl.toString();
                }

                if (adminRegisterCta) {
                    adminRegisterCta.classList.toggle('d-none', selectedRole !== 'admin');
                }

                if (cashierRegisterCta) {
                    cashierRegisterCta.classList.toggle('d-none', selectedRole !== 'cashier');
                }

                if (targetHref) {
                    const nextUrl = new URL(targetHref, window.location.origin);
                    window.history.replaceState({}, '', nextUrl);
                }
            };

            // Interactive Role Switcher
            roleOptions.forEach((option) => {
                option.addEventListener('click', (event) => {
                    if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                        return;
                    }
                    event.preventDefault();
                    applyRoleSelection(option.dataset.roleOption, option.href);
                });
            });

            // Local Development Quick Demo Account Fill
            document.querySelectorAll('.js-demo-fill').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const demoRole = btn.dataset.demoRole || 'admin';
                    const demoEmail = btn.dataset.demoEmail || '';
                    const matchingOption = document.querySelector(`[data-role-option="${demoRole}"]`);
                    applyRoleSelection(demoRole, matchingOption?.href || null);

                    if (emailInput && demoEmail !== '') {
                        emailInput.value = demoEmail;
                        if (emailError) {
                            setFieldError(emailInput, emailError, '', emailFieldWrap);
                        }
                        passwordInput?.focus();
                    }
                });
            });

            if (emailInput) {
                emailInput.addEventListener('blur', () => {
                    const hasTypedValue = emailInput.value.trim() !== '';
                    if (hasTypedValue || submitAttempted || emailInput.classList.contains('is-invalid')) {
                        emailTouched = true;
                        validateEmail();
                    }
                });
                emailInput.addEventListener('input', () => {
                    if (emailTouched || emailInput.classList.contains('is-invalid')) {
                        validateEmail();
                    }
                });
            }

            if (passwordInput) {
                passwordInput.addEventListener('blur', () => {
                    if (submitAttempted || passwordInput.classList.contains('is-invalid')) {
                        passwordTouched = true;
                        validatePassword();
                    }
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
                    submitAttempted = true;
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
