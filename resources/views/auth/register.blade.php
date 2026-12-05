@php
    $isAdminRegister = ($registerRole ?? \App\Models\User::ROLE_CASHIER) === \App\Models\User::ROLE_ADMIN;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#172720">
    <title>{{ $isAdminRegister ? __('auth_ui.page_title_register_admin') : __('auth_ui.page_title_register') }} | {{ __('auth_ui.brand_name') }}</title>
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
            padding: 24px;
        }

        .login-frame {
            width: min(1160px, 100%);
            min-height: min(760px, calc(100vh - 48px));
            overflow: hidden;
            background: #fff;
            border: 1px solid #e5eae4;
            border-radius: 24px;
            box-shadow: 0 24px 70px rgb(23 39 32 / 10%);
        }

        .brand-panel {
            position: relative;
            overflow: hidden;
            color: #fff;
            background:
                radial-gradient(ellipse at 92% 10%, rgb(232 217 188 / 26%), transparent 38%),
                linear-gradient(145deg, #294a39 0%, #1d362b 55%, #172720 100%);
        }

        .brand-panel::before,
        .brand-panel::after {
            position: absolute;
            content: "";
            border: 1px solid rgb(232 217 188 / 12%);
            border-radius: 50%;
            pointer-events: none;
        }

        .brand-panel::before {
            width: 430px;
            height: 430px;
            right: -210px;
            top: 110px;
        }

        .brand-panel::after {
            width: 330px;
            height: 330px;
            right: -160px;
            top: 160px;
        }

        .brand-content {
            position: relative;
            z-index: 1;
            display: flex;
            height: 100%;
            min-height: 680px;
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
            font-size: 15px;
            font-weight: 650;
            letter-spacing: .02em;
        }

        .brand-copy {
            max-width: 430px;
            padding: 56px 0 44px;
        }

        .brand-eyebrow {
            color: var(--cream-accent);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .16em;
            text-transform: uppercase;
        }

        .brand-copy h2 {
            max-width: 410px;
            margin: 18px 0;
            font-family: Georgia, "Times New Roman", "Noto Sans Khmer", serif;
            font-size: clamp(36px, 3.6vw, 52px);
            font-weight: 400;
            letter-spacing: -.03em;
            line-height: 1.12;
            color: #fff;
        }

        html[lang="km"] .brand-copy h2 {
            font-family: "Noto Sans Khmer", sans-serif;
            font-size: clamp(28px, 3vw, 38px);
            font-weight: 600;
            letter-spacing: 0;
            line-height: 1.38;
        }

        .brand-copy p {
            max-width: 375px;
            color: rgb(255 255 255 / 76%);
            font-size: 15px;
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
            font-size: 11px;
        }

        .showroom-card strong {
            font-size: 13px;
            font-weight: 600;
            color: #f9f3e7;
        }

        .brand-footnote {
            color: rgb(232 217 188 / 65%);
            font-size: 11px;
            letter-spacing: .04em;
        }

        .form-panel {
            display: flex;
            min-height: 680px;
            flex-direction: column;
            justify-content: center;
            padding: 40px 56px;
            background: #fff;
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
        }

        .lang-pill:hover {
            color: var(--forest);
        }

        .lang-pill.active {
            color: #fff;
            background: var(--forest);
        }

        .login-form-wrap {
            width: min(100%, 420px);
            margin: 0 auto;
        }

        .form-eyebrow {
            margin-bottom: 8px;
            color: var(--forest);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .14em;
            text-transform: uppercase;
        }

        .form-heading {
            margin-bottom: 8px;
            font-family: Georgia, "Times New Roman", "Noto Sans Khmer", serif;
            font-size: 34px;
            font-weight: 400;
            letter-spacing: -.03em;
            color: var(--ink);
        }

        html[lang="km"] .form-heading {
            font-family: "Noto Sans Khmer", sans-serif;
            font-size: 26px;
            font-weight: 700;
            letter-spacing: 0;
        }

        .form-intro {
            margin-bottom: 18px;
            color: var(--muted);
            font-size: 13.5px;
            line-height: 1.65;
        }

        .role-badge {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 20px;
            padding: 9px 13px;
            background: var(--cream-soft);
            border: 1px solid rgb(215 200 170 / 55%);
            border-radius: 10px;
            color: #493f2c;
            font-size: 12px;
            font-weight: 500;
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
            min-height: 40px;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 8px 12px;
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

        .role-option.active {
            color: var(--forest);
            background: #fff;
            box-shadow: 0 2px 6px rgb(23 39 32 / 10%);
        }

        .role-badge i {
            color: var(--forest);
        }

        .notice-error {
            background: #fdf2f2;
            border: 1px solid #f3c3c7;
            color: #842029;
            border-radius: 12px;
            padding: 12px 15px;
            font-size: 13.5px;
        }

        .form-label {
            margin-bottom: 6px;
            color: #2f3b33;
            font-size: 12.5px;
            font-weight: 600;
        }

        .form-control {
            min-height: 48px;
            padding: 11px 14px;
            border-color: #dce3dd;
            border-radius: 10px;
            color: var(--ink);
            font-size: 14px;
        }

        .form-control:focus {
            border-color: #5b876a;
            box-shadow: 0 0 0 4px rgb(36 75 58 / 12%);
        }

        .form-control.is-invalid {
            border-color: #dc3545;
            background-image: none;
        }

        .password-field {
            display: flex;
            min-height: 48px;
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
            width: 46px;
            min-width: 46px;
            height: 46px;
            place-items: center;
            color: #6c7770;
            background: transparent;
            border: 0;
        }

        .password-toggle:hover,
        .password-toggle:focus-visible {
            color: var(--forest);
            background: #f3f7f4;
        }

        .btn-login {
            min-height: 50px;
            color: #fff;
            background: var(--forest);
            border: 1px solid var(--forest);
            border-radius: 11px;
            font-size: 14.5px;
            font-weight: 600;
            transition: background-color .18s ease, transform .18s ease;
        }

        .btn-login:hover,
        .btn-login:focus-visible {
            color: #fff;
            background: var(--forest-hover);
            border-color: var(--forest-hover);
            transform: translateY(-1px);
        }

        .btn-login:disabled {
            color: #fff;
            background: var(--forest);
            opacity: .86;
            cursor: wait;
        }

        .back-link {
            color: #59675e;
            font-size: 13px;
            text-decoration: none;
        }

        .back-link:hover {
            color: var(--forest);
            text-decoration: underline;
        }

        @media (max-width: 991.98px) {
            .login-shell { padding: 20px; }
            .login-frame { max-width: 720px; min-height: auto; }
            .brand-content { min-height: auto; padding: 30px 36px; gap: 18px; }
            .brand-copy { max-width: 100%; padding: 6px 0; }
            .brand-copy h2 { font-size: 30px; margin: 8px 0; }
            .brand-footnote { display: none; }
            .form-panel { min-height: auto; padding: 34px 38px 40px; }
        }

        @media (max-width: 767.98px) {
            .login-shell { padding: 0; background: #fff; }
            .login-frame { min-height: 100vh; border: 0; border-radius: 0; box-shadow: none; }
            .brand-content { padding: 22px 20px; }
            .brand-copy p, .showroom-card { display: none; }
            .brand-copy h2 { font-size: 24px; margin: 6px 0 0; }
            .form-panel { padding: 24px 20px 34px; justify-content: flex-start; }
            .form-control { font-size: 16px; }
        }
    </style>
</head>
<body>
    <main class="login-shell d-flex align-items-center justify-content-center">
        <div class="login-frame row g-0">
            <aside class="brand-panel col-lg-5" aria-label="{{ __('auth_ui.brand_name') }}">
                <div class="brand-content">
                    <a href="{{ route('landing') }}" class="d-inline-flex align-items-center gap-3 text-white text-decoration-none">
                        <span class="brand-mark" aria-hidden="true"><i class="fa-solid fa-couch"></i></span>
                        <span class="brand-name">{{ __('auth_ui.brand_name') }}</span>
                    </a>

                    <div class="brand-copy">
                        <div class="brand-eyebrow">{{ __('auth_ui.brand_eyebrow') }}</div>
                        <h2>{{ __('auth_ui.brand_headline') }}</h2>
                        <p>{{ __('auth_ui.brand_description') }}</p>
                        <div class="showroom-card">
                            <span class="showroom-icon" aria-hidden="true">
                                <i class="fa-solid {{ $isAdminRegister ? 'fa-user-shield' : 'fa-cash-register' }}"></i>
                            </span>
                            <span>
                                <small>{{ $isAdminRegister ? __('auth_ui.role_admin') : __('auth_ui.role_cashier') }}</small>
                                <strong>{{ __('auth_ui.showroom_card_strong') }}</strong>
                            </span>
                        </div>
                    </div>

                    <div class="brand-footnote">{{ __('auth_ui.brand_footnote') }}</div>
                </div>
            </aside>

            <section class="form-panel col-lg-7" aria-labelledby="register-heading">
                <div class="login-form-wrap">
                    <div class="panel-topbar">
                        <nav class="lang-switch" aria-label="{{ __('auth_ui.language_switcher_label') }}">
                            <a href="{{ route('locale.switch', 'en') }}"
                               lang="en"
                               class="lang-pill {{ app()->getLocale() === 'en' ? 'active' : '' }}">
                                <i class="fa-solid fa-globe" aria-hidden="true"></i> {{ __('auth_ui.lang_en_short') }}
                            </a>
                            <a href="{{ route('locale.switch', 'km') }}"
                               lang="km"
                               class="lang-pill {{ app()->getLocale() === 'km' ? 'active' : '' }}">
                                {{ __('auth_ui.lang_km_short') }}
                            </a>
                        </nav>
                    </div>

                    <div class="form-eyebrow">
                        {{ $isAdminRegister ? __('auth_ui.register_admin_eyebrow') : __('auth_ui.register_eyebrow') }}
                    </div>
                    <h1 id="register-heading" class="form-heading">
                        {{ $isAdminRegister ? __('auth_ui.register_admin_heading') : __('auth_ui.register_heading') }}
                    </h1>
                    <p class="form-intro">
                        {{ $isAdminRegister ? __('auth_ui.register_admin_intro') : __('auth_ui.register_intro') }}
                    </p>

                    <nav class="role-switch" aria-label="{{ __('auth_ui.choose_account_type') }}">
                        <a href="{{ route('register.admin') }}"
                           class="role-option {{ $isAdminRegister ? 'active' : '' }}"
                           @if ($isAdminRegister) aria-current="page" @endif>
                            <i class="fa-solid fa-user-shield" aria-hidden="true"></i>
                            <span>{{ __('auth_ui.role_admin') }}</span>
                        </a>
                        <a href="{{ route('register') }}"
                           class="role-option {{ ! $isAdminRegister ? 'active' : '' }}"
                           @if (! $isAdminRegister) aria-current="page" @endif>
                            <i class="fa-solid fa-cash-register" aria-hidden="true"></i>
                            <span>{{ __('auth_ui.role_cashier') }}</span>
                        </a>
                    </nav>

                    <div class="role-badge">
                        <i class="fa-solid {{ $isAdminRegister ? 'fa-shield-halved' : 'fa-cash-register' }}" aria-hidden="true"></i>
                        <span>{{ $isAdminRegister ? __('auth_ui.register_admin_role_badge') : __('auth_ui.register_role_badge') }}</span>
                    </div>

                    @if ($errors->any())
                        <div class="alert notice-error alert-dismissible fade show mb-3" role="alert">
                            <div class="d-flex align-items-start gap-2">
                                <i class="fa-solid fa-circle-exclamation mt-1" aria-hidden="true"></i>
                                <span>{{ $errors->first() }}</span>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    <form id="register-form"
                          action="{{ $isAdminRegister ? route('register.admin.store') : route('register.store') }}"
                          method="POST"
                          data-name-required="{{ __('auth_ui.validation_name_required') }}"
                          data-email-required="{{ __('auth_ui.validation_email_required') }}"
                          data-email-invalid="{{ __('auth_ui.validation_email_invalid') }}"
                          data-password-min="{{ __('auth_ui.validation_password_min') }}"
                          data-password-mismatch="{{ __('auth_ui.validation_password_mismatch') }}"
                          data-key-required="{{ __('auth_ui.validation_admin_key_required') }}">
                        @csrf

                        <div class="mb-3">
                            <label for="name" class="form-label">{{ __('auth_ui.name_label') }}</label>
                            <input
                                id="name"
                                name="name"
                                type="text"
                                maxlength="255"
                                value="{{ old('name') }}"
                                placeholder="{{ __('auth_ui.name_placeholder') }}"
                                required
                                autofocus
                                autocomplete="name"
                                aria-required="true"
                                aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}"
                                aria-describedby="name-error"
                                class="form-control @error('name') is-invalid @enderror"
                            >
                            <div id="name-error" class="invalid-feedback @error('name') d-block @enderror" role="alert">
                                @error('name'){{ $message }}@enderror
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label">{{ __('auth_ui.email_label') }}</label>
                            <input
                                id="email"
                                name="email"
                                type="email"
                                inputmode="email"
                                spellcheck="false"
                                maxlength="255"
                                value="{{ old('email') }}"
                                placeholder="{{ __('auth_ui.email_placeholder') }}"
                                required
                                autocomplete="email"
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
                            <div id="password-wrap" class="password-field @error('password') has-error @enderror">
                                <input
                                    id="password"
                                    name="password"
                                    type="password"
                                    minlength="8"
                                    placeholder="{{ __('auth_ui.new_password_placeholder') }}"
                                    required
                                    autocomplete="new-password"
                                    aria-required="true"
                                    aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                                    aria-describedby="password-help password-error"
                                    class="form-control @error('password') is-invalid @enderror"
                                >
                                <button type="button"
                                        class="password-toggle"
                                        data-toggle-target="password"
                                        data-show-label="{{ __('auth_ui.show_password') }}"
                                        data-hide-label="{{ __('auth_ui.hide_password') }}"
                                        aria-label="{{ __('auth_ui.show_password') }}"
                                        aria-controls="password"
                                        aria-pressed="false">
                                    <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                </button>
                            </div>
                            <div id="password-help" class="form-text small">{{ __('auth_ui.register_password_hint') }}</div>
                            <div id="password-error" class="invalid-feedback @error('password') d-block @enderror" role="alert">
                                @error('password'){{ $message }}@enderror
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="password_confirmation" class="form-label">{{ __('auth_ui.confirm_password_label') }}</label>
                            <div id="confirm-wrap" class="password-field">
                                <input
                                    id="password_confirmation"
                                    name="password_confirmation"
                                    type="password"
                                    minlength="8"
                                    placeholder="{{ __('auth_ui.confirm_password_placeholder') }}"
                                    required
                                    autocomplete="new-password"
                                    aria-required="true"
                                    aria-describedby="confirm-error"
                                    class="form-control"
                                >
                                <button type="button"
                                        class="password-toggle"
                                        data-toggle-target="password_confirmation"
                                        data-show-label="{{ __('auth_ui.show_password') }}"
                                        data-hide-label="{{ __('auth_ui.hide_password') }}"
                                        aria-label="{{ __('auth_ui.show_password') }}"
                                        aria-controls="password_confirmation"
                                        aria-pressed="false">
                                    <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                </button>
                            </div>
                            <div id="confirm-error" class="invalid-feedback" role="alert"></div>
                        </div>

                        @if ($isAdminRegister && ($requiresRegistrationKey ?? false))
                            <div class="mb-4">
                                <label for="registration_key" class="form-label">{{ __('auth_ui.admin_key_label') }}</label>
                                <input
                                    id="registration_key"
                                    name="registration_key"
                                    type="password"
                                    placeholder="{{ __('auth_ui.admin_key_placeholder') }}"
                                    required
                                    autocomplete="off"
                                    aria-required="true"
                                    aria-invalid="{{ $errors->has('registration_key') ? 'true' : 'false' }}"
                                    aria-describedby="registration-key-help registration-key-error"
                                    class="form-control @error('registration_key') is-invalid @enderror"
                                >
                                <div id="registration-key-help" class="form-text small">{{ __('auth_ui.admin_key_help') }}</div>
                                <div id="registration-key-error" class="invalid-feedback @error('registration_key') d-block @enderror" role="alert">
                                    @error('registration_key'){{ $message }}@enderror
                                </div>
                            </div>
                        @endif

                        <button id="register-submit"
                                type="submit"
                                class="btn btn-login w-100 d-inline-flex align-items-center justify-content-center gap-2"
                                data-loading-label="{{ __('auth_ui.register_submitting') }}">
                            <span id="register-spinner" class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
                            <span id="register-btn-text">{{ $isAdminRegister ? __('auth_ui.register_admin_submit') : __('auth_ui.register_submit') }}</span>
                            <i id="register-btn-arrow" class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                        </button>

                        <div class="text-center mt-3 pt-3 border-top">
                            <span class="text-muted small">{{ __('auth_ui.already_have_account') }}</span>
                            <a href="{{ route('login', ['role' => $isAdminRegister ? 'admin' : 'cashier']) }}" class="back-link fw-semibold ms-1" style="color: var(--forest);">
                                {{ $isAdminRegister ? __('auth_ui.sign_in_as_admin') : __('auth_ui.sign_in_as_cashier') }}
                            </a>
                        </div>

                        <div class="text-center mt-2">
                            <a href="{{ route('landing') }}" class="back-link">
                                <i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i> {{ __('auth_ui.back_to_home') }}
                            </a>
                        </div>
                    </form>
                </div>
            </section>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (() => {
            document.querySelectorAll('[data-toggle-target]').forEach((button) => {
                button.addEventListener('click', () => {
                    const input = document.getElementById(button.dataset.toggleTarget);
                    if (!input) {
                        return;
                    }
                    const isVisible = input.type === 'text';
                    const nextLabel = isVisible ? button.dataset.showLabel : button.dataset.hideLabel;
                    input.type = isVisible ? 'password' : 'text';
                    button.setAttribute('aria-pressed', String(!isVisible));
                    button.setAttribute('aria-label', nextLabel);
                    button.querySelector('i').classList.toggle('fa-eye', isVisible);
                    button.querySelector('i').classList.toggle('fa-eye-slash', !isVisible);
                });
            });

            const form = document.getElementById('register-form');
            const nameInput = document.getElementById('name');
            const nameError = document.getElementById('name-error');
            const emailInput = document.getElementById('email');
            const emailError = document.getElementById('email-error');
            const passwordInput = document.getElementById('password');
            const passwordWrap = document.getElementById('password-wrap');
            const passwordError = document.getElementById('password-error');
            const confirmInput = document.getElementById('password_confirmation');
            const confirmWrap = document.getElementById('confirm-wrap');
            const confirmError = document.getElementById('confirm-error');
            const keyInput = document.getElementById('registration_key');
            const keyError = document.getElementById('registration-key-error');
            const submitBtn = document.getElementById('register-submit');
            const spinner = document.getElementById('register-spinner');
            const submitText = document.getElementById('register-btn-text');
            const submitArrow = document.getElementById('register-btn-arrow');
            const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

            if (!form) {
                return;
            }
            form.noValidate = true;

            const setError = (input, errorNode, message, wrap = null) => {
                const invalid = message !== '';
                input.classList.toggle('is-invalid', invalid);
                input.setAttribute('aria-invalid', String(invalid));
                wrap?.classList.toggle('has-error', invalid);
                errorNode.textContent = message;
                errorNode.classList.toggle('d-block', invalid);
                return !invalid;
            };

            const validateName = () => setError(
                nameInput,
                nameError,
                nameInput.value.trim() === '' ? (form.dataset.nameRequired || '') : ''
            );

            const validateEmail = () => {
                const val = emailInput.value.trim();
                if (!val) {
                    return setError(emailInput, emailError, form.dataset.emailRequired || '');
                }
                if (!emailPattern.test(val)) {
                    return setError(emailInput, emailError, form.dataset.emailInvalid || '');
                }
                return setError(emailInput, emailError, '');
            };

            const validatePassword = () => setError(
                passwordInput,
                passwordError,
                passwordInput.value.length < 8 ? (form.dataset.passwordMin || '') : '',
                passwordWrap
            );

            const validateConfirm = () => setError(
                confirmInput,
                confirmError,
                confirmInput.value !== passwordInput.value || confirmInput.value === ''
                    ? (form.dataset.passwordMismatch || '')
                    : '',
                confirmWrap
            );

            const validateRegistrationKey = () => {
                if (!keyInput || !keyError) {
                    return true;
                }
                return setError(
                    keyInput,
                    keyError,
                    keyInput.value.trim() === '' ? (form.dataset.keyRequired || '') : ''
                );
            };

            nameInput?.addEventListener('blur', validateName);
            emailInput?.addEventListener('blur', validateEmail);
            passwordInput?.addEventListener('blur', validatePassword);
            confirmInput?.addEventListener('blur', validateConfirm);
            keyInput?.addEventListener('blur', validateRegistrationKey);

            form.addEventListener('submit', (event) => {
                const okName = validateName();
                const okEmail = validateEmail();
                const okPass = validatePassword();
                const okConfirm = validateConfirm();
                const okKey = validateRegistrationKey();

                if (!okName || !okEmail || !okPass || !okConfirm || !okKey) {
                    event.preventDefault();
                    (!okName ? nameInput : !okEmail ? emailInput : !okPass ? passwordInput : !okConfirm ? confirmInput : keyInput)?.focus();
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
        })();
    </script>
</body>
</html>
