<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#172720">
    <title>{{ __('auth_ui.page_title_reset') }} | {{ __('auth_ui.brand_name') }}</title>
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
            font-size: 25px;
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

        .password-field {
            display: flex;
            min-height: 50px;
            align-items: center;
            background: #fff;
            border: 1px solid #dce3dd;
            border-radius: 10px;
            overflow: hidden;
        }

        .password-field:focus-within {
            border-color: #5b876a;
            box-shadow: 0 0 0 4px rgb(36 75 58 / 12%);
        }

        .password-field.has-error {
            border-color: #dc3545;
        }

        .password-field .form-control,
        .password-field .form-control:focus {
            border: 0;
            box-shadow: none;
            background-image: none;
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
        }

        .password-toggle:hover {
            color: var(--forest);
            background: #f3f7f4;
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
    <main class="container min-vh-100 d-flex align-items-center justify-content-center py-4">
        <section class="auth-card card border-0 w-100" aria-labelledby="reset-heading">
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

                <h1 id="reset-heading" class="auth-title">{{ __('auth_ui.reset_heading') }}</h1>
                <p class="text-secondary small mb-4">{{ __('auth_ui.reset_intro') }}</p>

                @if ($errors->any())
                    <div class="alert alert-danger d-flex align-items-start gap-2" role="alert">
                        <i class="fa-solid fa-circle-exclamation mt-1" aria-hidden="true"></i>
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif

                <form id="reset-form" action="{{ route('password.update') }}" method="POST">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">

                    <div class="mb-3">
                        <label for="email" class="form-label fw-semibold small">{{ __('auth_ui.email_label') }}</label>
                        <input id="email"
                               name="email"
                               type="email"
                               inputmode="email"
                               value="{{ old('email', $email) }}"
                               class="form-control @error('email') is-invalid @enderror"
                               autocomplete="username"
                               aria-required="true"
                               required>
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label fw-semibold small">{{ __('auth_ui.new_password_label') }}</label>
                        <div class="password-field @error('password') has-error @enderror">
                            <input id="password"
                                   name="password"
                                   type="password"
                                   placeholder="{{ __('auth_ui.new_password_placeholder') }}"
                                   class="form-control @error('password') is-invalid @enderror"
                                   autocomplete="new-password"
                                   minlength="8"
                                   aria-required="true"
                                   required>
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
                        @error('password')
                            <div class="text-danger small mt-1" role="alert">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <label for="password_confirmation" class="form-label fw-semibold small">{{ __('auth_ui.confirm_password_label') }}</label>
                        <div class="password-field">
                            <input id="password_confirmation"
                                   name="password_confirmation"
                                   type="password"
                                   placeholder="{{ __('auth_ui.confirm_password_placeholder') }}"
                                   class="form-control"
                                   autocomplete="new-password"
                                   minlength="8"
                                   aria-required="true"
                                   required>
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
                    </div>

                    <button id="reset-submit"
                            type="submit"
                            class="btn btn-auth w-100 d-inline-flex align-items-center justify-content-center gap-2"
                            data-loading-label="{{ __('auth_ui.reset_submitting') }}">
                        <span id="reset-spinner" class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
                        <span id="reset-btn-text">{{ __('auth_ui.reset_submit') }}</span>
                    </button>
                </form>

                <div class="text-center mt-4">
                    <a href="{{ route('landing') }}" class="auth-link">
                        <i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i> {{ __('auth_ui.return_to_sign_in') }}
                    </a>
                </div>
            </div>
        </section>
    </main>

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

            const form = document.getElementById('reset-form');
            const submitBtn = document.getElementById('reset-submit');
            const spinner = document.getElementById('reset-spinner');
            const submitText = document.getElementById('reset-btn-text');

            form?.addEventListener('submit', () => {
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
