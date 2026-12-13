@extends('layouts.admin')

@section('page-title', 'Staff accounts')

@section('content')
<div class="row g-4">
    <div class="col-lg-4">
        <section class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h2 class="h5 mb-0 fw-bold">Register a staff account</h2>
            </div>
            <div class="card-body">
                <p class="small text-muted mb-4">Create a secure login for a cashier or another administrator. Passwords must be at least 8 characters.</p>

                <form action="{{ route('staff.store') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label for="name" class="form-label">Full name</label>
                        <input id="name" name="name" value="{{ old('name') }}" maxlength="255"
                               class="form-control @error('name') is-invalid @enderror" autocomplete="name" required>
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label">Email address</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" maxlength="255"
                               class="form-control @error('email') is-invalid @enderror" autocomplete="email" required>
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="role" class="form-label">Account role</label>
                        <select id="role" name="role" class="form-select @error('role') is-invalid @enderror" required>
                            <option value="cashier" @selected(old('role', 'cashier') === 'cashier')>Cashier</option>
                            <option value="admin" @selected(old('role') === 'admin')>Administrator</option>
                        </select>
                        @error('role')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Initial password</label>
                        <input id="password" name="password" type="password"
                               class="form-control @error('password') is-invalid @enderror"
                               autocomplete="new-password" minlength="8" required>
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <label for="password_confirmation" class="form-label">Confirm password</label>
                        <input id="password_confirmation" name="password_confirmation" type="password"
                               class="form-control" autocomplete="new-password" minlength="8" required>
                    </div>

                    <button type="submit" class="btn btn-primary w-100" style="background:#244b3a;border-color:#244b3a;">
                        <i class="fa-solid fa-user-plus me-2" aria-hidden="true"></i>Create account
                    </button>
                </form>

                <div class="alert alert-light border small text-muted mt-4 mb-0" role="note">
                    <i class="fa-solid fa-shield-halved me-2" aria-hidden="true"></i>
                    Account creation is restricted to administrators. All admin sign-ins are protected with two-factor authentication.
                </div>
            </div>
        </section>

        <section id="two-factor-security" class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between">
                <h2 class="h6 mb-0 fw-bold">
                    <i class="fa-solid fa-shield-halved text-success me-2" aria-hidden="true"></i>
                    {{ __('auth_ui.two_factor_settings_title') }}
                </h2>
                <span class="badge bg-success">{{ __('auth_ui.two_factor_email_active') }}</span>
            </div>
            <div class="card-body">
                <p class="small text-muted mb-3">{{ __('auth_ui.two_factor_settings_desc') }}</p>

                @if (session('fresh_recovery_codes'))
                    <div class="alert alert-warning small" role="region" aria-label="Backup recovery codes">
                        <strong class="d-block mb-2"><i class="fa-solid fa-key me-1"></i> Backup recovery codes (save these now):</strong>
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
                            <button type="submit" class="btn btn-sm btn-outline-secondary">
                                <i class="fa-solid fa-rotate me-1" aria-hidden="true"></i>
                                {{ __('auth_ui.two_factor_regenerate_codes') }}
                            </button>
                        </form>
                        <form action="{{ route('staff.two-factor.disable') }}" method="POST">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger">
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
                        <button type="submit" class="btn btn-sm btn-success w-100">
                            {{ __('auth_ui.two_factor_confirm_totp') }}
                        </button>
                    </form>
                @else
                    <form action="{{ route('staff.two-factor.setup') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-success w-100">
                            <i class="fa-solid fa-qrcode me-1" aria-hidden="true"></i>
                            {{ __('auth_ui.two_factor_setup_totp') }}
                        </button>
                    </form>
                @endif
            </div>
        </section>
    </div>

    <div class="col-lg-8">
        <section class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between">
                <h2 class="h5 mb-0 fw-bold">Team directory</h2>
                <span class="badge bg-secondary">{{ $users->total() }} accounts</span>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th scope="col">Name</th>
                                <th scope="col">Email</th>
                                <th scope="col">Role</th>
                                <th scope="col">Security</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($users as $user)
                                <tr>
                                    <td class="fw-semibold">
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
                                        <span class="badge {{ $user->role === 'admin' ? 'bg-primary' : 'bg-secondary' }}"
                                              @if ($user->role === 'admin') style="background:#244b3a !important;" @endif>
                                            {{ ucfirst($user->role) }}
                                        </span>
                                    </td>
                                    <td>
                                        @if ($user->role === 'admin')
                                            <span class="badge bg-success-subtle text-success border border-success-subtle">
                                                <i class="fa-solid fa-shield-halved me-1" aria-hidden="true"></i>
                                                {{ $user->two_factor_confirmed_at ? '2FA (App + Email)' : '2FA (Email)' }}
                                            </span>
                                        @else
                                            <span class="text-muted small">Password</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">No staff accounts found.</td>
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
@endsection
