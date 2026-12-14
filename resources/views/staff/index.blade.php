@extends('layouts.admin')

@section('page-title', __('dashboard.title_staff'))

@push('styles')
<style>
    .staff-card {
        background: #ffffff;
        border: 1px solid #e7e1d6 !important;
        border-radius: 16px;
        box-shadow: 0 4px 18px rgb(24 36 28 / 5%) !important;
    }

    .staff-card-header {
        background: #ffffff !important;
        border-bottom: 1px solid #f0ebe2;
        padding: 18px 22px;
        border-top-left-radius: 16px !important;
        border-top-right-radius: 16px !important;
    }

    .btn-staff-forest {
        background: #1e4433;
        color: #ffffff;
        border: 1.5px solid #1e4433;
        border-radius: 10px;
        padding: 10px 18px;
        font-weight: 600;
        font-size: 13.5px;
        transition: all .18s ease;
    }

    .btn-staff-forest:hover,
    .btn-staff-forest:focus-visible {
        background: #163527;
        border-color: #d9b574;
        color: #f9eed4;
    }

    .btn-staff-outline {
        background: #f9f2e3;
        color: #1e4433;
        border: 1px solid #dec798;
        border-radius: 10px;
        font-weight: 600;
        font-size: 13px;
        padding: 7px 14px;
        transition: all .15s ease;
    }

    .btn-staff-outline:hover {
        background: #1e4433;
        border-color: #1e4433;
        color: #f9eed4;
    }

    .staff-note-box {
        background: #f7f4ec;
        border: 1px solid #e3dac7;
        border-radius: 10px;
        color: #4b5650;
        padding: 12px 14px;
        font-size: 12.5px;
    }

    .staff-role-admin {
        background: #1e4433;
        color: #f9eed4;
        font-weight: 600;
        padding: 5px 10px;
        border-radius: 999px;
    }

    .staff-role-cashier {
        background: #f4ead6;
        color: #5c4318;
        border: 1px solid #e2cfab;
        font-weight: 600;
        padding: 5px 10px;
        border-radius: 999px;
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-0">
    <div class="row g-4">
        <div class="col-lg-4">
            <section class="card staff-card border-0 mb-4">
                <div class="card-header staff-card-header d-flex align-items-center gap-2">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-3"
                          style="width: 32px; height: 32px; background: #f4ead6; color: #1e4433;"
                          aria-hidden="true">
                        <i class="fa-solid fa-user-plus"></i>
                    </span>
                    <h2 class="h6 mb-0 fw-bold">{{ __('dashboard.staff_register_title') }}</h2>
                </div>
                <div class="card-body p-4">
                    <p class="small text-muted mb-4">{{ __('dashboard.staff_register_desc') }}</p>

                    <form action="{{ route('staff.store') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label for="name" class="form-label small fw-semibold">{{ __('dashboard.staff_full_name') }}</label>
                            <input id="name" name="name" value="{{ old('name') }}" maxlength="255"
                                   class="form-control @error('name') is-invalid @enderror" autocomplete="name" required>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label small fw-semibold">{{ __('dashboard.staff_email_address') }}</label>
                            <input id="email" name="email" type="email" value="{{ old('email') }}" maxlength="255"
                                   class="form-control @error('email') is-invalid @enderror" autocomplete="email" required>
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="role" class="form-label small fw-semibold">{{ __('dashboard.staff_account_role') }}</label>
                            <select id="role" name="role" class="form-select @error('role') is-invalid @enderror" required>
                                <option value="cashier" @selected(old('role', 'cashier') === 'cashier')>{{ __('dashboard.staff_role_cashier') }}</option>
                                <option value="admin" @selected(old('role') === 'admin')>{{ __('dashboard.staff_role_administrator') }}</option>
                            </select>
                            @error('role')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label small fw-semibold">{{ __('dashboard.staff_initial_password') }}</label>
                            <input id="password" name="password" type="password"
                                   class="form-control @error('password') is-invalid @enderror"
                                   autocomplete="new-password" minlength="8" required>
                            @error('password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-4">
                            <label for="password_confirmation" class="form-label small fw-semibold">{{ __('dashboard.staff_confirm_password') }}</label>
                            <input id="password_confirmation" name="password_confirmation" type="password"
                                   class="form-control" autocomplete="new-password" minlength="8" required>
                        </div>

                        <button type="submit" class="btn btn-staff-forest w-100">
                            <i class="fa-solid fa-user-plus me-2" aria-hidden="true"></i>{{ __('dashboard.staff_create_btn') }}
                        </button>
                    </form>

                    <div class="staff-note-box mt-4 mb-0" role="note">
                        <i class="fa-solid fa-shield-halved me-2" style="color: #1e4433;" aria-hidden="true"></i>
                        {{ __('dashboard.staff_admin_only_note') }}
                    </div>
                </div>
            </section>

            <section id="two-factor-security" class="card staff-card border-0">
                <div class="card-header staff-card-header d-flex align-items-center justify-content-between gap-2">
                    <h2 class="h6 mb-0 fw-bold">
                        <i class="fa-solid fa-shield-halved me-2" style="color: #1e4433;" aria-hidden="true"></i>
                        {{ __('auth_ui.two_factor_settings_title') }}
                    </h2>
                    <span class="badge rounded-pill" style="background: #eaf4ee; color: #1e4433; border: 1px solid #c7ddd0;">
                        {{ __('auth_ui.two_factor_email_active') }}
                    </span>
                </div>
                <div class="card-body p-4">
                    <p class="small text-muted mb-3">{{ __('auth_ui.two_factor_settings_desc') }}</p>

                    @if (session('fresh_recovery_codes'))
                        <div class="alert alert-warning small" role="region" aria-label="{{ __('dashboard.staff_backup_codes_label') }}">
                            <strong class="d-block mb-2"><i class="fa-solid fa-key me-1" aria-hidden="true"></i> {{ __('dashboard.staff_backup_codes_heading') }}</strong>
                            <div class="row row-cols-2 g-1 font-monospace">
                                @foreach (session('fresh_recovery_codes') as $recoveryCode)
                                    <div class="col"><code>{{ $recoveryCode }}</code></div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if (auth()->user()->hasConfirmedTotp())
                        <div class="d-flex align-items-center gap-2 mb-3 small text-success fw-semibold">
                            <i class="fa-solid fa-mobile-screen-button" aria-hidden="true"></i>
                            <span>{{ __('auth_ui.two_factor_totp_active') }}</span>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <form action="{{ route('staff.two-factor.recovery-codes') }}" method="POST">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-secondary" style="border-radius: 8px;">
                                    <i class="fa-solid fa-rotate me-1" aria-hidden="true"></i>
                                    {{ __('auth_ui.two_factor_regenerate_codes') }}
                                </button>
                            </form>
                            <form action="{{ route('staff.two-factor.disable') }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger" style="border-radius: 8px;">
                                    {{ __('auth_ui.two_factor_disable_totp') }}
                                </button>
                            </form>
                        </div>
                    @elseif (!empty($pendingTotpSecret))
                        <div class="p-3 rounded bg-light border mb-3">
                            <div class="small fw-semibold mb-1">{{ __('auth_ui.two_factor_secret_label') }}</div>
                            <code class="d-block user-select-all fs-6 text-dark mb-2">{{ $pendingTotpSecret }}</code>
                            @if (!empty($provisioningUri))
                                <div class="small text-muted text-break">URI: <code>{{ $provisioningUri }}</code></div>
                            @endif
                        </div>

                        <form action="{{ route('staff.two-factor.confirm') }}" method="POST">
                            @csrf
                            <div class="mb-3">
                                <label for="totp_code" class="form-label small fw-semibold">{{ __('auth_ui.two_factor_confirm_code_label') }}</label>
                                <input id="totp_code"
                                       name="totp_code"
                                       type="text"
                                       inputmode="numeric"
                                       autocomplete="one-time-code"
                                       maxlength="6"
                                       placeholder="000000"
                                       class="form-control @error('totp_code') is-invalid @enderror"
                                       required>
                                @error('totp_code')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <button type="submit" class="btn btn-sm btn-staff-forest w-100">
                                {{ __('auth_ui.two_factor_confirm_totp') }}
                            </button>
                        </form>
                    @else
                        <form action="{{ route('staff.two-factor.setup') }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-staff-outline w-100">
                                <i class="fa-solid fa-qrcode me-1" aria-hidden="true"></i>
                                {{ __('auth_ui.two_factor_setup_totp') }}
                            </button>
                        </form>
                    @endif
                </div>
            </section>
        </div>

        <div class="col-lg-8">
            <section class="card staff-card border-0">
                <div class="card-header staff-card-header d-flex align-items-center justify-content-between gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-3"
                              style="width: 32px; height: 32px; background: #f4ead6; color: #1e4433;"
                              aria-hidden="true">
                            <i class="fa-solid fa-users-gear"></i>
                        </span>
                        <h2 class="h6 mb-0 fw-bold">{{ __('dashboard.staff_directory_title') }}</h2>
                    </div>
                    <span class="badge rounded-pill bg-light text-secondary border px-3 py-1">
                        {{ __('dashboard.staff_accounts_count', ['count' => number_format($users->total())]) }}
                    </span>
                </div>
                <div class="card-body p-4">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th scope="col">{{ __('dashboard.staff_col_name') }}</th>
                                    <th scope="col">{{ __('dashboard.staff_col_email') }}</th>
                                    <th scope="col">{{ __('dashboard.staff_col_role') }}</th>
                                    <th scope="col">{{ __('dashboard.staff_col_security') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($users as $user)
                                    <tr>
                                        <td class="fw-semibold text-dark">
                                            <div class="d-flex align-items-center gap-2">
                                                @include('partials.user-avatar', ['user' => $user, 'size' => 32])
                                                <span>{{ $user->name }}</span>
                                            </div>
                                        </td>
                                        <td>
                                            <div>{{ $user->email }}</div>
                                            @if (!empty($user->phone))
                                                <div class="small text-muted"><i class="fa-solid fa-phone me-1" style="font-size: 10px;" aria-hidden="true"></i>{{ $user->phone }}</div>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge {{ $user->role === 'admin' ? 'staff-role-admin' : 'staff-role-cashier' }}">
                                                {{ $user->role === 'admin' ? __('dashboard.staff_role_admin') : __('dashboard.staff_role_cashier') }}
                                            </span>
                                        </td>
                                        <td>
                                            @if ($user->role === 'admin')
                                                <span class="badge bg-success-subtle text-success border border-success-subtle">
                                                    <i class="fa-solid fa-shield-halved me-1" aria-hidden="true"></i>
                                                    {{ $user->two_factor_confirmed_at ? __('dashboard.staff_security_2fa_app_email') : __('dashboard.staff_security_2fa_email') }}
                                                </span>
                                            @else
                                                <span class="text-muted small">{{ __('dashboard.staff_security_password') }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-4">{{ __('dashboard.staff_empty') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3">{{ $users->links() }}</div>
                </div>
            </section>
        </div>
    </div>
</div>
@endsection
