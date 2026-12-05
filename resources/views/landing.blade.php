<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#172720">
    <title>{{ __('auth_ui.brand_name') }} Dashboard</title>
    @include('partials.favicons')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Khmer:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --ink: #1d2923;
            --muted: #6c7770;
            --forest: #244b3a;
            --forest-hover: #1c3b2c;
            --forest-dark: #172720;
            --cream: #e8d9bc;
            --cream-soft: #f7f1e3;
            --paper: #f7f8f5;
        }

        body {
            min-height: 100vh;
            color: var(--ink);
            background:
                radial-gradient(ellipse at 18% 12%, rgb(36 75 58 / 8%), transparent 45%),
                radial-gradient(ellipse at 85% 88%, rgb(232 217 188 / 38%), transparent 45%),
                var(--paper);
            font-family: "Plus Jakarta Sans", "Noto Sans Khmer", ui-sans-serif, system-ui, -apple-system, sans-serif;
        }

        .landing-card {
            max-width: 580px;
            overflow: hidden;
            border: 1px solid #e4eae4;
            border-radius: 24px;
            box-shadow: 0 24px 70px rgb(23 39 32 / 10%);
            background: #fff;
        }

        .landing-banner {
            padding: 34px 38px 30px;
            color: #fff;
            background:
                radial-gradient(ellipse at 90% 15%, rgb(232 217 188 / 26%), transparent 42%),
                linear-gradient(145deg, #294a39 0%, #1d362b 58%, #172720 100%);
        }

        .brand-mark {
            display: inline-flex;
            width: 48px;
            height: 48px;
            align-items: center;
            justify-content: center;
            color: #233a2e;
            background: var(--cream);
            border-radius: 14px;
            font-size: 20px;
        }

        .landing-banner h1 {
            margin: 18px 0 6px;
            font-family: Georgia, "Times New Roman", "Noto Sans Khmer", serif;
            font-size: clamp(28px, 4vw, 36px);
            font-weight: 400;
        }

        html[lang="km"] .landing-banner h1 {
            font-family: "Noto Sans Khmer", sans-serif;
            font-size: 26px;
            font-weight: 700;
        }

        .lang-switch {
            display: inline-flex;
            gap: 2px;
            padding: 3px;
            background: rgb(255 255 255 / 12%);
            border: 1px solid rgb(232 217 188 / 25%);
            border-radius: 999px;
        }

        .lang-pill {
            padding: 4px 11px;
            border-radius: 999px;
            color: rgb(255 255 255 / 80%);
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
        }

        .lang-pill.active {
            color: #1d2923;
            background: var(--cream);
        }

        .role-cards {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }

        .role-tile {
            display: block;
            cursor: pointer;
            padding: 16px;
            border: 1.5px solid #dfe6e0;
            border-radius: 14px;
            background: #fbfcfb;
            transition: border-color .16s ease, background-color .16s ease, box-shadow .16s ease;
        }

        .role-tile.selected,
        .role-tile:has(input:checked) {
            border-color: var(--forest);
            background: #f3f8f5;
            box-shadow: 0 0 0 3px rgb(36 75 58 / 10%);
        }

        .role-tile:has(input:focus-visible) {
            outline: 2px solid var(--forest);
            outline-offset: 2px;
        }

        .role-tile-icon {
            display: inline-flex;
            width: 38px;
            height: 38px;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            background: var(--cream-soft);
            color: var(--forest);
            margin-bottom: 10px;
        }

        .btn-forest {
            min-height: 52px;
            color: #fff;
            background: var(--forest);
            border-color: var(--forest);
            border-radius: 12px;
            font-weight: 600;
        }

        .btn-forest:hover {
            color: #fff;
            background: var(--forest-hover);
            border-color: var(--forest-hover);
        }

        .notice-success {
            background: #edf6f0;
            border: 1px solid #bddac6;
            color: #1b4330;
            border-radius: 12px;
        }

        @media (max-width: 575.98px) {
            .landing-banner { padding: 26px 22px; }
            .role-cards { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <main class="container min-vh-100 d-flex align-items-center justify-content-center py-4">
        <section class="landing-card w-100" aria-labelledby="landing-heading">
            <div class="landing-banner">
                <div class="d-flex align-items-center justify-content-between gap-2">
                    <div class="d-inline-flex align-items-center gap-3">
                        <span class="brand-mark" aria-hidden="true"><i class="fa-solid fa-couch"></i></span>
                        <span class="fw-semibold">{{ __('auth_ui.brand_name') }}</span>
                    </div>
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

                <h1 id="landing-heading">{{ __('auth_ui.landing_title') }}</h1>
                <p class="mb-0 text-white-50 small">{{ __('auth_ui.landing_subtitle') }}</p>
            </div>

            <div class="p-4 p-md-5">
                @if (session('success') || session('status'))
                    <div class="alert notice-success alert-dismissible fade show mb-4" role="status">
                        <i class="fa-solid fa-circle-check me-2" aria-hidden="true"></i>
                        {{ session('success') ?? session('status') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                @auth
                    <a href="{{ route('showroom.index') }}" class="btn btn-forest btn-lg w-100 d-inline-flex align-items-center justify-content-center gap-2">
                        <span>{{ __('auth_ui.landing_go_dashboard') }}</span>
                        <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                    </a>
                @else
                    <form action="{{ route('login') }}" method="GET" class="text-start">
                        <fieldset class="border-0 p-0 m-0 mb-4">
                            <legend class="form-label fw-semibold mb-2 fs-6">{{ __('auth_ui.landing_choose_role') }}</legend>

                            <div class="role-cards">
                                <label class="role-tile selected" data-role-card="admin">
                                    <input type="radio" name="role" value="admin" class="visually-hidden" checked>
                                    <div class="role-tile-icon" aria-hidden="true"><i class="fa-solid fa-user-shield"></i></div>
                                    <div class="fw-semibold">{{ __('auth_ui.role_admin') }}</div>
                                    <div class="small text-muted mt-1">{{ __('auth_ui.role_admin_hint') }}</div>
                                </label>
                                <label class="role-tile" data-role-card="cashier">
                                    <input type="radio" name="role" value="cashier" class="visually-hidden">
                                    <div class="role-tile-icon" aria-hidden="true"><i class="fa-solid fa-cash-register"></i></div>
                                    <div class="fw-semibold">{{ __('auth_ui.role_cashier') }}</div>
                                    <div class="small text-muted mt-1">{{ __('auth_ui.role_cashier_hint') }}</div>
                                </label>
                            </div>
                        </fieldset>

                        <button type="submit" class="btn btn-forest btn-lg w-100 d-inline-flex align-items-center justify-content-center gap-2">
                            <span>{{ __('auth_ui.landing_continue') }}</span>
                            <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                        </button>
                    </form>
                @endauth
            </div>
        </section>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (() => {
            const radios = document.querySelectorAll('input[name="role"]');
            const tiles = document.querySelectorAll('[data-role-card]');
            radios.forEach((radio) => {
                radio.addEventListener('change', () => {
                    tiles.forEach((tile) => {
                        tile.classList.toggle('selected', tile.dataset.roleCard === radio.value);
                    });
                });
            });
        })();
    </script>
</body>
</html>
