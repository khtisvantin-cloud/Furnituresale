@extends('layouts.admin')

@section('page-title', __('dashboard.title_account'))

@push('styles')
<style>
    .account-avatar-stage {
        width: 112px;
        height: 112px;
        border-radius: 50%;
        overflow: hidden;
        border: 3px solid #fff;
        box-shadow: 0 8px 22px rgb(24 36 28 / 12%);
        background: linear-gradient(135deg, #2d5c46, #183528);
        color: var(--fs-cream);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 34px;
        font-weight: 700;
        letter-spacing: .03em;
    }

    .account-avatar-stage img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    .account-upload-box {
        background: #faf7f0;
        border: 1px dashed #d6cdbd;
        border-radius: 14px;
        padding: 16px;
    }

    .account-section-icon {
        width: 34px;
        height: 34px;
        border-radius: 10px;
        background: #f0e8d7;
        color: var(--fs-forest);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        flex: 0 0 34px;
    }
</style>
@endpush

@section('content')
@php
    $avatarUrl = $user->avatarUrl();
    $roleLabel = $user->isAdmin() ? __('dashboard.role_admin') : __('dashboard.role_cashier');
@endphp

<div class="mb-4">
    <p class="text-muted mb-0">{{ __('dashboard.account_subtitle') }}</p>
</div>

<div class="row g-4 align-items-start">
    <div class="col-lg-4">
        <section class="card border-0 shadow-sm">
            <div class="card-body p-4 text-center">
                <div class="mb-3 d-flex justify-content-center">
                    <div class="account-avatar-stage" id="accountAvatarStage">
                        <img id="accountAvatarPreviewImg"
                             src="{{ $avatarUrl ?? '' }}"
                             alt="{{ $user->name }}"
                             class="{{ $avatarUrl ? '' : 'd-none' }}"
                             onerror="this.classList.add('d-none'); document.getElementById('accountAvatarPreviewInitials')?.classList.remove('d-none');">
                        <span id="accountAvatarPreviewInitials" class="{{ $avatarUrl ? 'd-none' : '' }}">{{ $user->initials() }}</span>
                    </div>
                </div>

                <h2 class="h5 fw-bold mb-1">{{ $user->name }}</h2>
                <div class="text-muted small mb-3 text-break">{{ $user->email }}</div>

                <span class="badge rounded-pill px-3 py-2"
                      style="background: {{ $user->isAdmin() ? '#1e4433' : '#6c665b' }}; color: #fff; font-weight: 600;">
                    <i class="fa-solid {{ $user->isAdmin() ? 'fa-shield-halved' : 'fa-cash-register' }} me-1" aria-hidden="true"></i>
                    {{ $roleLabel }}
                </span>

                <hr class="my-4" style="border-color: #ece6da;">

                <div class="text-start small">
                    <div class="d-flex align-items-center justify-content-between py-1">
                        <span class="text-muted">{{ __('dashboard.account_role_label') }}</span>
                        <span class="fw-semibold">{{ $roleLabel }}</span>
                    </div>
                    <div class="d-flex align-items-center gap-2 mt-3 p-2 rounded-3" style="background: #f6f3ec; color: #2d4438;">
                        <i class="fa-solid {{ $user->isAdmin() ? 'fa-shield-halved text-success' : 'fa-lock text-secondary' }}" aria-hidden="true"></i>
                        <span>{{ $user->isAdmin() ? __('dashboard.account_two_factor_protected') : __('dashboard.account_password_protected') }}</span>
                    </div>
                    @if ($user->isAdmin())
                        <a href="{{ route('staff.index') }}#two-factor-security" class="btn btn-sm btn-outline-secondary w-100 mt-3">
                            <i class="fa-solid fa-user-shield me-1" aria-hidden="true"></i>
                            {{ __('dashboard.account_manage_2fa') }}
                        </a>
                    @endif
                </div>
            </div>
        </section>
    </div>

    <div class="col-lg-8">
        <section class="card border-0 shadow-sm mb-4">
            <div class="card-header py-3 px-4 d-flex align-items-center gap-2">
                <span class="account-section-icon" aria-hidden="true"><i class="fa-solid fa-id-card"></i></span>
                <h2 class="h5 mb-0 fw-bold">{{ __('dashboard.account_profile_card_title') }}</h2>
            </div>
            <div class="card-body px-4 pb-4 pt-2">
                @unless ($hasAvatarColumn)
                    <div class="alert alert-warning small mb-3">
                        <div class="fw-semibold mb-1">{{ __('dashboard.account_avatar_migration_required') }}</div>
                        <code>php artisan migrate --path=database/migrations/2026_12_01_000001_add_avatar_to_users_table.php</code>
                    </div>
                @endunless

                <form action="{{ route('account.update') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    <div class="account-upload-box mb-4">
                        <label for="avatar" class="form-label fw-semibold mb-2">
                            {{ __('dashboard.account_photo_label') }}
                        </label>
                        <input id="avatar"
                               name="avatar"
                               type="file"
                               accept="image/jpeg,image/png,image/webp"
                               class="form-control @error('avatar') is-invalid @enderror"
                               @disabled(! $hasAvatarColumn)>
                        <div class="form-text mt-2">{{ __('dashboard.account_photo_hint') }}</div>
                        @error('avatar')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror

                        @if ($avatarUrl)
                            <div class="form-check mt-3">
                                <input id="remove_avatar"
                                       name="remove_avatar"
                                       type="checkbox"
                                       value="1"
                                       class="form-check-input"
                                       @checked(old('remove_avatar'))>
                                <label for="remove_avatar" class="form-check-label small text-danger fw-medium">
                                    {{ __('dashboard.account_remove_photo') }}
                                </label>
                            </div>
                        @endif
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label for="account_name" class="form-label fw-semibold">
                                {{ __('dashboard.account_name_label') }} <span class="text-danger">*</span>
                            </label>
                            <input id="account_name"
                                   name="name"
                                   type="text"
                                   value="{{ old('name', $user->name) }}"
                                   maxlength="255"
                                   autocomplete="name"
                                   class="form-control @error('name') is-invalid @enderror"
                                   required>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="account_email" class="form-label fw-semibold">
                                {{ __('dashboard.account_email_label') }} <span class="text-danger">*</span>
                            </label>
                            <input id="account_email"
                                   name="email"
                                   type="email"
                                   value="{{ old('email', $user->email) }}"
                                   maxlength="255"
                                   autocomplete="email"
                                   class="form-control @error('email') is-invalid @enderror"
                                   required>
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-shift-dark">
                            <i class="fa-solid fa-floppy-disk me-2" aria-hidden="true"></i>
                            {{ __('dashboard.account_save_profile') }}
                        </button>
                    </div>
                </form>
            </div>
        </section>

        <section class="card border-0 shadow-sm">
            <div class="card-header py-3 px-4 d-flex align-items-center gap-2">
                <span class="account-section-icon" aria-hidden="true"><i class="fa-solid fa-key"></i></span>
                <div>
                    <h2 class="h5 mb-0 fw-bold">{{ __('dashboard.account_security_card_title') }}</h2>
                    <div class="small text-muted">{{ __('dashboard.account_security_card_subtitle') }}</div>
                </div>
            </div>
            <div class="card-body px-4 pb-4 pt-2">
                <form action="{{ route('account.password.update') }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label for="current_password" class="form-label fw-semibold">
                            {{ __('dashboard.account_current_password') }} <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                            <input id="current_password"
                                   name="current_password"
                                   type="password"
                                   autocomplete="current-password"
                                   class="form-control @error('current_password') is-invalid @enderror"
                                   required>
                            <button type="button"
                                    class="btn btn-outline-secondary toggle-password-btn"
                                    data-target="current_password"
                                    aria-label="{{ __('auth_ui.show_password') }}">
                                <i class="fa-regular fa-eye" aria-hidden="true"></i>
                            </button>
                            @error('current_password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label for="new_password" class="form-label fw-semibold">
                                {{ __('dashboard.account_new_password') }} <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <input id="new_password"
                                       name="password"
                                       type="password"
                                       minlength="8"
                                       autocomplete="new-password"
                                       class="form-control @error('password') is-invalid @enderror"
                                       required>
                                <button type="button"
                                        class="btn btn-outline-secondary toggle-password-btn"
                                        data-target="new_password"
                                        aria-label="{{ __('auth_ui.show_password') }}">
                                    <i class="fa-regular fa-eye" aria-hidden="true"></i>
                                </button>
                                @error('password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label for="new_password_confirmation" class="form-label fw-semibold">
                                {{ __('dashboard.account_confirm_password') }} <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <input id="new_password_confirmation"
                                       name="password_confirmation"
                                       type="password"
                                       minlength="8"
                                       autocomplete="new-password"
                                       class="form-control"
                                       required>
                                <button type="button"
                                        class="btn btn-outline-secondary toggle-password-btn"
                                        data-target="new_password_confirmation"
                                        aria-label="{{ __('auth_ui.show_password') }}">
                                    <i class="fa-regular fa-eye" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-outline-dark fw-semibold px-4" style="border-radius: 10px;">
                            <i class="fa-solid fa-lock me-2" aria-hidden="true"></i>
                            {{ __('dashboard.account_update_password') }}
                        </button>
                    </div>
                </form>
            </div>
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const fileInput = document.getElementById('avatar');
    const removeCheckbox = document.getElementById('remove_avatar');
    const previewImg = document.getElementById('accountAvatarPreviewImg');
    const previewInitials = document.getElementById('accountAvatarPreviewInitials');
    const initialSrc = previewImg?.getAttribute('src') || '';
    let objectUrl = null;

    const showInitials = () => {
        if (!previewImg || !previewInitials) return;
        previewImg.classList.add('d-none');
        previewInitials.classList.remove('d-none');
    };

    const showImage = (src) => {
        if (!previewImg || !previewInitials || !src) return;
        previewImg.src = src;
        previewImg.classList.remove('d-none');
        previewInitials.classList.add('d-none');
    };

    fileInput?.addEventListener('change', () => {
        if (objectUrl) {
            URL.revokeObjectURL(objectUrl);
            objectUrl = null;
        }
        const file = fileInput.files?.[0];
        if (!file) {
            if (initialSrc && !removeCheckbox?.checked) {
                showImage(initialSrc);
            } else {
                showInitials();
            }
            return;
        }
        if (removeCheckbox) {
            removeCheckbox.checked = false;
        }
        objectUrl = URL.createObjectURL(file);
        showImage(objectUrl);
    });

    removeCheckbox?.addEventListener('change', () => {
        if (removeCheckbox.checked) {
            if (fileInput) fileInput.value = '';
            if (objectUrl) {
                URL.revokeObjectURL(objectUrl);
                objectUrl = null;
            }
            showInitials();
        } else if (initialSrc) {
            showImage(initialSrc);
        }
    });

    document.querySelectorAll('.toggle-password-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.getAttribute('data-target');
            const input = targetId ? document.getElementById(targetId) : null;
            const icon = btn.querySelector('i');
            if (!input || !icon) return;

            const isPassword = input.type === 'password';
            input.type = isPassword ? 'text' : 'password';
            icon.classList.toggle('fa-eye', !isPassword);
            icon.classList.toggle('fa-eye-slash', isPassword);
        });
    });
})();
</script>
@endpush
