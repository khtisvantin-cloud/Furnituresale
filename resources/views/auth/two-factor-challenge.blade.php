<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#172720">
    <title>{{ __('auth_ui.page_title_two_factor') }} | {{ __('auth_ui.brand_name') }}</title>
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
        }

        .login-shell {
            min-height: 100vh;
            padding: 24px;
        }

        .login-frame {
            width: min(1100px, 100%);
            min-height: min(700px, calc(100vh - 48px));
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

        .brand-content {
            position: relative;
            z-index: 1;
            display: flex;
            height: 100%;
            min-height: 640px;
            flex-direction: column;
            justify-content: space-between;
            padding: 48px;
        }

        .brand-logo-img {
            display: block;
            width: 260px;
            max-width: 100%;
            height: auto;
            object-fit: contain;
            filter: drop-shadow(0 6px 18px rgb(0 0 0 / 28%));
        }

        .brand-eyebrow {
            color: var(--cream-accent);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .16em;
            text-transform: uppercase;
        }

        .brand-copy h2 {
            margin: 18px 0;
            font-family: "Plus Jakarta Sans", "Noto Sans Khmer", sans-serif;
            font-size: clamp(32px, 3.4vw, 46px);
            font-weight: 700;
            letter-spacing: -.025em;
            line-height: 1.15;
        }

        html[lang="km"] .brand-copy h2 {
            font-family: "Noto Sans Khmer", sans-serif;
            font-size: clamp(26px, 2.8vw, 36px);
            font-weight: 600;
            line-height: 1.4;
        }

        .brand-copy p {
            color: rgb(255 255 255 / 76%);
            font-size: 14.5px;
            line-height: 1.75;
        }

        .security-card {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 16px 18px;
            background: rgb(255 255 255 / 9%);
            border: 1px solid rgb(232 217 188 / 22%);
            border-radius: 16px;
        }

        .security-icon {
            display: grid;
            width: 42px;
            height: 42px;
            flex: 0 0 42px;
            place-items: center;
            color: var(--cream);
            background: rgb(232 217 188 / 15%);
            border-radius: 12px;
        }

        .form-panel {
            display: flex;
            min-height: 640px;
            flex-direction: column;
            justify-content: center;
            padding: 44px 56px;
        }

        .login-form-wrap {
            width: min(100%, 420px);
            margin: 0 auto;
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
            padding: 5px 12px;
            border-radius: 999px;
            color: #5d6961;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
        }

        .lang-pill.active {
            color: #fff;
            background: var(--forest);
        }

        .shield-badge {
            display: inline-flex;
            width: 52px;
            height: 52px;
            align-items: center;
            justify-content: center;
            margin-bottom: 16px;
            background: var(--cream-soft);
            border: 1px solid rgb(215 200 170 / 60%);
            border-radius: 15px;
            color: var(--forest);
            font-size: 22px;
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
            margin-bottom: 10px;
            font-family: "Plus Jakarta Sans", "Noto Sans Khmer", sans-serif;
            font-size: 30px;
            font-weight: 700;
            letter-spacing: -.025em;
        }

        html[lang="km"] .form-heading {
            font-family: "Noto Sans Khmer", sans-serif;
            font-size: 26px;
            font-weight: 700;
        }

        .code-input {
            min-height: 58px;
            font-size: 22px;
            font-weight: 700;
            letter-spacing: .28em;
            text-align: center;
            border-color: #dce3dd;
            border-radius: 12px;
        }

        .code-input:focus {
            border-color: #5b876a;
            box-shadow: 0 0 0 4px rgb(36 75 58 / 12%);
        }

        .btn-verify {
            min-height: 52px;
            color: #fff;
            background: var(--forest);
            border: 1px solid var(--forest);
            border-radius: 11px;
            font-weight: 600;
        }

        .btn-verify:hover {
            color: #fff;
            background: var(--forest-hover);
            border-color: var(--forest-hover);
        }

        .btn-outline-forest {
            min-height: 46px;
            color: var(--forest);
            border: 1px solid #cdd8cf;
            border-radius: 10px;
            font-size: 13.5px;
            font-weight: 600;
            background: #fff;
        }

        .btn-outline-forest:hover {
            color: var(--forest-hover);
            background: #f4f8f5;
            border-color: var(--forest);
        }

        .notice-success {
            background: #edf6f0;
            border: 1px solid #bddac6;
            color: #1b4330;
            border-radius: 12px;
        }

        .notice-error {
            background: #fdf2f2;
            border: 1px solid #f3c3c7;
            color: #842029;
            border-radius: 12px;
        }

        @media (max-width: 991.98px) {
            .login-frame { max-width: 700px; min-height: auto; }
            .brand-content { min-height: auto; padding: 28px 32px; }
            .form-panel { min-height: auto; padding: 34px 36px; }
        }

        @media (max-width: 767.98px) {
            .login-shell { padding: 0; background: #fff; }
            .login-frame { min-height: 100vh; border: 0; border-radius: 0; box-shadow: none; }
            .brand-content { padding: 22px 20px; }
            .brand-logo-img { width: 196px; }
            .brand-copy p, .security-card { display: none; }
            .brand-copy h2 { font-size: 24px; margin: 6px 0 0; }
            .form-panel { padding: 24px 20px 36px; justify-content: flex-start; }
        }
    </style>
</head>
<body>
    <main class="login-shell d-flex align-items-center justify-content-center">
        <div class="login-frame row g-0">
            <aside class="brand-panel col-lg-5" aria-label="{{ __('auth_ui.brand_name') }}">
                <div class="brand-content">
                    <a href="{{ route('login') }}" class="d-inline-flex align-items-center text-white text-decoration-none">
                        <img src="{{ asset('images/brand-logo-light.png') }}?v=2" alt="{{ __('auth_ui.brand_name') }}" class="brand-logo-img">
                        <span class="visually-hidden">{{ __('auth_ui.brand_name') }}</span>
                    </a>

                    <div class="brand-copy">
                        <div class="brand-eyebrow">{{ __('auth_ui.two_factor_eyebrow') }}</div>
                        <h2>{{ __('auth_ui.brand_headline') }}</h2>
                        <p>{{ __('auth_ui.brand_description') }}</p>
                        <div class="security-card mt-4">
                            <span class="security-icon" aria-hidden="true"><i class="fa-solid fa-user-shield"></i></span>
                            <div>
                                <small class="d-block text-white-50">{{ __('auth_ui.role_admin') }}</small>
                                <strong class="small">{{ $maskedEmail }}</strong>
                            </div>
                        </div>
                    </div>

                    <div class="small text-white-50">{{ __('auth_ui.brand_footnote') }}</div>
                </div>
            </aside>

            <section class="form-panel col-lg-7" aria-labelledby="two-factor-heading">
                <div class="login-form-wrap">
                    <div class="d-flex justify-content-end mb-3">
                        <nav class="lang-switch" aria-label="{{ __('auth_ui.language_switcher_label') }}">
                            <a href="{{ route('locale.switch', 'en') }}"
                               lang="en"
                               class="lang-pill {{ app()->getLocale() === 'en' ? 'active' : '' }}">
                                {{ __('auth_ui.lang_en_short') }}
                            </a>
                            <a href="{{ route('locale.switch', 'km') }}"
                               lang="km"
                               class="lang-pill {{ app()->getLocale() === 'km' ? 'active' : '' }}">
                                {{ __('auth_ui.lang_km_short') }}
                            </a>
                        </nav>
                    </div>

                    <div class="shield-badge" aria-hidden="true">
                        <i class="fa-solid fa-shield-halved"></i>
                    </div>

                    <div class="form-eyebrow">{{ __('auth_ui.two_factor_eyebrow') }}</div>
                    <h1 id="two-factor-heading" class="form-heading">{{ __('auth_ui.two_factor_heading') }}</h1>
                    <p class="text-secondary small mb-4">
                        {{ $hasTotp
                            ? __('auth_ui.two_factor_intro_totp', ['email' => $maskedEmail])
                            : __('auth_ui.two_factor_intro_email', ['email' => $maskedEmail]) }}
                    </p>

                    @if (session('status'))
                        <div class="alert notice-success alert-dismissible fade show py-2 px-3 small mb-3" role="status">
                            <i class="fa-solid fa-envelope-circle-check me-2" aria-hidden="true"></i>{{ session('status') }}
                            <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if ($showLocalLogHint)
                        <div class="alert alert-light border small text-muted py-2 px-3 mb-3" role="note">
                            <i class="fa-solid fa-terminal me-1" aria-hidden="true"></i>
                            {{ __('auth_ui.two_factor_local_log_hint') }}
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="alert notice-error py-2 px-3 small mb-3" role="alert">
                            <i class="fa-solid fa-circle-exclamation me-1" aria-hidden="true"></i>
                            {{ $errors->first() }}
                        </div>
                    @endif

                    <form id="two-factor-form"
                          action="{{ route('two-factor.verify') }}"
                          method="POST"
                          data-code-required="{{ __('auth_ui.validation_otp_required') }}"
                          data-code-invalid="{{ __('auth_ui.validation_otp_invalid') }}">
                        @csrf
                        <div class="mb-3">
                            <label for="code" class="form-label fw-semibold small">{{ __('auth_ui.two_factor_code_label') }}</label>
                            <input
                                id="code"
                                name="code"
                                type="text"
                                inputmode="numeric"
                                autocomplete="one-time-code"
                                maxlength="16"
                                placeholder="{{ __('auth_ui.two_factor_code_placeholder') }}"
                                required
                                autofocus
                                aria-required="true"
                                aria-invalid="{{ $errors->has('code') ? 'true' : 'false' }}"
                                aria-describedby="code-help code-error"
                                class="form-control code-input @error('code') is-invalid @enderror"
                            >
                            <div id="code-error" class="invalid-feedback @error('code') d-block @enderror" role="alert">
                                @error('code'){{ $message }}@enderror
                            </div>
                            <div id="code-help" class="form-text small mt-2">
                                {{ __('auth_ui.two_factor_code_help') }}
                            </div>
                        </div>

                        <button id="verify-submit"
                                type="submit"
                                class="btn btn-verify w-100 d-inline-flex align-items-center justify-content-center gap-2"
                                data-loading-label="{{ __('auth_ui.two_factor_verifying_button') }}">
                            <span id="verify-spinner" class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
                            <span id="verify-text">{{ __('auth_ui.two_factor_verify_button') }}</span>
                        </button>
                    </form>

                    <div class="d-flex flex-column gap-2 mt-3">
                        <form id="resend-form" action="{{ route('two-factor.resend') }}" method="POST">
                            @csrf
                            <button id="resend-submit"
                                    type="submit"
                                    class="btn btn-outline-forest w-100"
                                    data-loading-label="{{ __('auth_ui.two_factor_resending_button') }}">
                                <i class="fa-solid fa-rotate-right me-1" aria-hidden="true"></i>
                                <span>{{ __('auth_ui.two_factor_resend_button') }}</span>
                            </button>
                        </form>

                        <form action="{{ route('two-factor.cancel') }}" method="POST" class="text-center">
                            @csrf
                            <button type="submit" class="btn btn-link btn-sm text-secondary text-decoration-none">
                                <i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i>
                                {{ __('auth_ui.two_factor_cancel_link') }}
                            </button>
                        </form>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (() => {
            const form = document.getElementById('two-factor-form');
            const codeInput = document.getElementById('code');
            const codeError = document.getElementById('code-error');
            const verifyBtn = document.getElementById('verify-submit');
            const verifySpinner = document.getElementById('verify-spinner');
            const verifyText = document.getElementById('verify-text');
            const resendForm = document.getElementById('resend-form');
            const resendBtn = document.getElementById('resend-submit');

            if (form) {
                form.noValidate = true;
                form.addEventListener('submit', (event) => {
                    const raw = (codeInput?.value || '').trim().replace(/\s+/g, '');
                    const validOtpOrRecovery = /^\d{6}$/.test(raw) || /^[A-Za-z0-9]{4}-[A-Za-z0-9]{4}$/.test(raw);

                    if (!raw || !validOtpOrRecovery) {
                        event.preventDefault();
                        const message = !raw ? form.dataset.codeRequired : form.dataset.codeInvalid;
                        codeInput.classList.add('is-invalid');
                        codeInput.setAttribute('aria-invalid', 'true');
                        codeError.textContent = message;
                        codeError.classList.add('d-block');
                        codeInput.focus();
                        return;
                    }

                    verifyBtn.disabled = true;
                    verifyBtn.setAttribute('aria-busy', 'true');
                    verifySpinner?.classList.remove('d-none');
                    if (verifyText && verifyBtn.dataset.loadingLabel) {
                        verifyText.textContent = verifyBtn.dataset.loadingLabel;
                    }
                });
            }

            resendForm?.addEventListener('submit', () => {
                if (resendBtn) {
                    resendBtn.disabled = true;
                    const labelSpan = resendBtn.querySelector('span');
                    if (labelSpan && resendBtn.dataset.loadingLabel) {
                        labelSpan.textContent = resendBtn.dataset.loadingLabel;
                    }
                }
            });
        })();
    </script>
</body>
</html>
