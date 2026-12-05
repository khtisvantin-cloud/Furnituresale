<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#172720">
    <title>{{ __('auth_ui.page_title_forgot') }} | {{ __('auth_ui.brand_name') }}</title>
    @include('partials.favicons')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Khmer:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --ink: #1d2923;
            --forest: #244b3a;
            --forest-hover: #1c3b2c;
            --cream: #e8d9bc;
            --paper: #f7f8f5;
        }

        body {
            min-height: 100vh;
            color: var(--ink);
            background: var(--paper);
            font-family: "Plus Jakarta Sans", "Noto Sans Khmer", ui-sans-serif, system-ui, -apple-system, sans-serif;
        }

        .auth-card {
            max-width: 480px;
            border: 1px solid #e5eae4;
            border-radius: 22px;
            box-shadow: 0 24px 70px rgb(23 39 32 / 9%);
            overflow: hidden;
        }

        .auth-card-accent {
            height: 6px;
            background: linear-gradient(90deg, #172720 0%, #244b3a 60%, #e8d9bc 100%);
        }

        .brand-mark {
            display: inline-grid;
            width: 42px;
            height: 42px;
            place-items: center;
            color: #233a2e;
            background: var(--cream);
            border-radius: 13px;
        }

        .lang-switch {
            display: inline-flex;
            gap: 2px;
            padding: 3px;
            background: #f2f5f2;
            border: 1px solid #e3e9e4;
            border-radius: 999px;
        }

        .lang-pill {
            padding: 4px 11px;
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

        .auth-title {
            margin-top: 28px;
            font-family: Georgia, "Times New Roman", "Noto Sans Khmer", serif;
            font-size: 33px;
            font-weight: 400;
            letter-spacing: -.03em;
        }

        html[lang="km"] .auth-title {
            font-family: "Noto Sans Khmer", sans-serif;
            font-size: 26px;
            font-weight: 700;
            letter-spacing: 0;
        }

        .form-control {
            min-height: 50px;
            border-color: #dce3dd;
            border-radius: 10px;
        }

        .form-control:focus {
            border-color: #5b876a;
            box-shadow: 0 0 0 4px rgb(36 75 58 / 12%);
        }

        .btn-auth {
            min-height: 50px;
            color: #fff;
            background: var(--forest);
            border-color: var(--forest);
            border-radius: 10px;
            font-weight: 600;
        }

        .btn-auth:hover {
            color: #fff;
            background: var(--forest-hover);
            border-color: var(--forest-hover);
        }

        .auth-link {
            color: #526c5a;
            font-size: 13px;
            text-decoration: none;
        }

        .auth-link:hover {
            color: var(--forest);
            text-decoration: underline;
        }
    </style>
</head>
<body>
    @php($backHref = !empty($returnRole) ? route('login', ['role' => $returnRole]) : route('landing'))
    <main class="container min-vh-100 d-flex align-items-center justify-content-center py-4">
        <section class="auth-card card border-0 w-100" aria-labelledby="forgot-heading">
            <div class="auth-card-accent"></div>
            <div class="card-body p-4 p-md-5">
                <div class="d-flex align-items-center justify-content-between gap-2">
                    <a href="{{ route('landing') }}" class="d-inline-flex align-items-center gap-3 text-dark text-decoration-none">
                        <span class="brand-mark" aria-hidden="true"><i class="fa-solid fa-couch"></i></span>
                        <span class="fw-semibold">{{ __('auth_ui.brand_name') }}</span>
                    </a>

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

                <h1 id="forgot-heading" class="auth-title">{{ __('auth_ui.forgot_heading') }}</h1>
                <p class="text-secondary small mb-4">{{ __('auth_ui.forgot_intro') }}</p>

                @if (session('status'))
                    <div class="alert alert-success d-flex align-items-start gap-2" role="status">
                        <i class="fa-solid fa-circle-check mt-1" aria-hidden="true"></i>
                        <span>{{ session('status') }}</span>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger d-flex align-items-start gap-2" role="alert">
                        <i class="fa-solid fa-circle-exclamation mt-1" aria-hidden="true"></i>
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif

                <form id="forgot-form"
                      action="{{ route('password.email') }}"
                      method="POST"
                      data-email-required="{{ __('auth_ui.validation_email_required') }}"
                      data-email-invalid="{{ __('auth_ui.validation_email_invalid') }}">
                    @csrf
                    <div class="mb-4">
                        <label for="email" class="form-label fw-semibold small">{{ __('auth_ui.email_label') }}</label>
                        <input id="email"
                               name="email"
                               type="email"
                               inputmode="email"
                               spellcheck="false"
                               value="{{ old('email') }}"
                               placeholder="{{ __('auth_ui.email_placeholder') }}"
                               class="form-control @error('email') is-invalid @enderror"
                               aria-required="true"
                               aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                               aria-describedby="forgot-email-error"
                               autocomplete="email"
                               required
                               autofocus>
                        <div id="forgot-email-error" class="invalid-feedback @error('email') d-block @enderror" role="alert">
                            @error('email'){{ $message }}@enderror
                        </div>
                    </div>

                    <button id="forgot-submit"
                            type="submit"
                            class="btn btn-auth w-100 d-inline-flex align-items-center justify-content-center gap-2"
                            data-loading-label="{{ __('auth_ui.forgot_submitting') }}">
                        <span id="forgot-spinner" class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
                        <span id="forgot-btn-text">{{ __('auth_ui.forgot_submit') }}</span>
                    </button>
                </form>

                <div class="text-center mt-4">
                    <a href="{{ $backHref }}" class="auth-link">
                        <i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i> {{ __('auth_ui.return_to_sign_in') }}
                    </a>
                </div>
            </div>
        </section>
    </main>

    <script>
        (() => {
            const form = document.getElementById('forgot-form');
            const emailInput = document.getElementById('email');
            const errorNode = document.getElementById('forgot-email-error');
            const submitBtn = document.getElementById('forgot-submit');
            const spinner = document.getElementById('forgot-spinner');
            const submitText = document.getElementById('forgot-btn-text');
            const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

            if (!form || !emailInput || !errorNode) {
                return;
            }
            form.noValidate = true;

            const validate = () => {
                const value = emailInput.value.trim();
                let msg = '';
                if (!value) {
                    msg = form.dataset.emailRequired || '';
                } else if (!emailPattern.test(value)) {
                    msg = form.dataset.emailInvalid || '';
                }
                const invalid = msg !== '';
                emailInput.classList.toggle('is-invalid', invalid);
                emailInput.setAttribute('aria-invalid', String(invalid));
                errorNode.textContent = msg;
                errorNode.classList.toggle('d-block', invalid);
                return !invalid;
            };

            emailInput.addEventListener('blur', validate);
            form.addEventListener('submit', (event) => {
                if (!validate()) {
                    event.preventDefault();
                    emailInput.focus();
                    return;
                }
                if (submitBtn) {
                    submitBtn.disabled = true;
                    spinner?.classList.remove('d-none');
                    if (submitText && submitBtn.dataset.loadingLabel) {
                        submitText.textContent = submitBtn.dataset.loadingLabel;
                    }
                }
            });
        })();
    </script>
</body>
</html>
