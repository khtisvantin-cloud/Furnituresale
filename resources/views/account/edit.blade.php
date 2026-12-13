@extends('layouts.admin')

@section('page-title', __('dashboard.title_account'))

@push('styles')
<style>
    .account-profile-card {
        overflow: hidden;
        border-radius: 18px !important;
        background: #ffffff !important;
        border: 1px solid #eae4d8 !important;
        box-shadow: 0 6px 22px rgb(24 36 28 / 5%) !important;
    }

    .account-cover-banner {
        height: 98px;
        background:
            radial-gradient(ellipse at 85% 20%, rgb(233 214 171 / 28%), transparent 50%),
            linear-gradient(135deg, #244f3c 0%, #173628 58%, #10251b 100%);
        position: relative;
    }

    .account-avatar-holder {
        position: relative;
        width: 116px;
        height: 116px;
        margin: -58px auto 12px;
    }

    .account-avatar-stage {
        width: 116px;
        height: 116px;
        border-radius: 50%;
        overflow: hidden;
        border: 4px solid #ffffff;
        box-shadow: 0 10px 24px rgb(20 36 28 / 16%);
        background: linear-gradient(135deg, #2d5c46, #183528);
        color: var(--fs-cream);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 35px;
        font-weight: 700;
        letter-spacing: .03em;
    }

    .account-avatar-stage img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    .account-camera-btn {
        position: absolute;
        right: 2px;
        bottom: 2px;
        width: 34px;
        height: 34px;
        border-radius: 50%;
        border: 2.5px solid #ffffff;
        background: #1e4433;
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 13px;
        box-shadow: 0 3px 10px rgb(0 0 0 / 18%);
        cursor: pointer;
        transition: background-color 0.15s ease, transform 0.15s ease;
    }

    .account-camera-btn:hover {
        background: #143023;
        transform: scale(1.06);
    }

    .account-stat-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }

    .account-stat-tile {
        background: #faf7f0;
        border: 1px solid #ece5d8;
        border-radius: 12px;
        padding: 10px 12px;
        text-align: center;
    }

    .account-stat-value {
        font-size: 16px;
        font-weight: 800;
        color: #17221b;
        font-variant-numeric: tabular-nums;
    }

    .account-stat-label {
        font-size: 11.5px;
        color: #657068;
        margin-top: 1px;
    }

    .account-dropzone {
        position: relative;
        background: #faf7f0;
        border: 1.5px dashed #cfc5b3;
        border-radius: 14px;
        padding: 18px 20px;
        cursor: pointer;
        transition: background-color 0.16s ease, border-color 0.16s ease;
    }

    .account-dropzone:hover,
    .account-dropzone.is-dragover {
        background: #f3ede0;
        border-color: #1e4433;
    }

    .account-dropzone.is-disabled {
        opacity: 0.6;
        cursor: not-allowed;
    }

    .account-dropzone-icon {
        width: 42px;
        height: 42px;
        border-radius: 11px;
        background: #eae2d1;
        color: #1e4433;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 17px;
        flex: 0 0 42px;
    }

    .account-section-icon {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        background: #f0e8d7;
        color: var(--fs-forest);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        flex: 0 0 36px;
    }

    .pw-meter-bars {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 6px;
        margin-top: 8px;
    }

    .pw-meter-bar {
        height: 5px;
        border-radius: 999px;
        background: #e7e1d5;
        transition: background-color 0.2s ease;
    }

    .pw-rule-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 11.5px;
        color: #6c766f;
        padding: 3px 9px;
        border-radius: 999px;
        background: #f5f1e8;
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    .pw-rule-pill.is-met {
        background: #e6f5ed;
        color: #15693b;
        font-weight: 600;
    }
</style>
@endpush

@section('content')
@php
    $avatarUrl = $user->avatarUrl();
    $roleLabel = $user->isAdmin() ? __('dashboard.role_admin') : __('dashboard.role_cashier');
    $securityLabel = $user->isAdmin()
        ? ($user->hasConfirmedTotp() ? __('dashboard.account_2fa_app_and_email') : __('dashboard.account_2fa_email_only'))
        : __('dashboard.account_password_protected');
@endphp

<div class="row g-4 align-items-start">
    <!-- Left Column: Profile Summary Card -->
    <div class="col-lg-4">
        <section class="account-profile-card">
            <div class="account-cover-banner"></div>

            <div class="px-4 pb-4 text-center">
                <div class="account-avatar-holder">
                    <div class="account-avatar-stage" id="accountAvatarStage">
                        <img id="accountAvatarPreviewImg"
                             src="{{ $avatarUrl ?? '' }}"
                             alt="{{ $user->name }}"
                             class="{{ $avatarUrl ? '' : 'd-none' }}"
                             onerror="this.classList.add('d-none'); document.getElementById('accountAvatarPreviewInitials')?.classList.remove('d-none');">
                        <span id="accountAvatarPreviewInitials" class="{{ $avatarUrl ? 'd-none' : '' }}">{{ $user->initials() }}</span>
                    </div>
                    @if ($hasAvatarColumn)
                        <button type="button"
                                id="avatarCameraTrigger"
                                class="account-camera-btn"
                                title="{{ __('dashboard.account_change_photo_short') }}"
                                aria-label="{{ __('dashboard.account_change_photo_short') }}">
                            <i class="fa-solid fa-camera" aria-hidden="true"></i>
                        </button>
                    @endif
                </div>

                <h2 class="h5 fw-bold mb-1">{{ $user->name }}</h2>
                <div class="text-muted small text-break">{{ $user->email }}</div>
                @if (!empty($user->phone))
                    <div class="text-muted small mt-1">
                        <i class="fa-solid fa-phone me-1" style="font-size: 11px;" aria-hidden="true"></i>{{ $user->phone }}
                    </div>
                @endif

                <div class="mt-3">
                    <span class="badge rounded-pill px-3 py-2"
                          style="background: {{ $user->isAdmin() ? '#1e4433' : '#6c665b' }}; color: #fff; font-weight: 600;">
                        <i class="fa-solid {{ $user->isAdmin() ? 'fa-shield-halved' : 'fa-cash-register' }} me-1" aria-hidden="true"></i>
                        {{ $roleLabel }}
                    </span>
                </div>

                <!-- Activity Summary Tiles -->
                <div class="account-stat-grid mt-4">
                    <div class="account-stat-tile">
                        <div class="account-stat-value">{{ number_format($salesCount ?? 0) }}</div>
                        <div class="account-stat-label">{{ __('dashboard.account_sales_recorded') }}</div>
                    </div>
                    <div class="account-stat-tile">
                        <div class="account-stat-value">{{ $joinedDate ?? '—' }}</div>
                        <div class="account-stat-label">{{ __('dashboard.account_member_since') }}</div>
                    </div>
                </div>

                <hr class="my-3" style="border-color: #ece6da;">

                <div class="text-start small">
                    <div class="d-flex align-items-center justify-content-between py-1">
                        <span class="text-muted">{{ __('dashboard.account_role_label') }}</span>
                        <span class="fw-semibold">{{ $roleLabel }}</span>
                    </div>

                    <div class="d-flex align-items-center gap-2 mt-2 p-2 rounded-3" style="background: #f6f3ec; color: #2d4438;">
                        <i class="fa-solid {{ $user->isAdmin() ? 'fa-shield-halved text-success' : 'fa-lock text-secondary' }}" aria-hidden="true"></i>
                        <span class="fw-medium">{{ $securityLabel }}</span>
                    </div>

                    @if ($user->isAdmin())
                        <a href="{{ route('staff.index') }}#two-factor-security"
                           class="btn btn-sm btn-outline-secondary w-100 mt-3"
                           style="border-radius: 10px;">
                            <i class="fa-solid fa-user-shield me-1" aria-hidden="true"></i>
                            {{ __('dashboard.account_manage_2fa') }}
                        </a>
                    @endif
                </div>
            </div>
        </section>
    </div>

    <!-- Right Column: Profile Info & Password -->
    <div class="col-lg-8">
        <!-- Card 1: Profile Information -->
        <section class="card border-0 shadow-sm mb-4" style="border-radius: 18px;">
            <div class="card-header py-3 px-4 d-flex align-items-center gap-2">
                <span class="account-section-icon" aria-hidden="true"><i class="fa-solid fa-id-card"></i></span>
                <div>
                    <h2 class="h5 mb-0 fw-bold">{{ __('dashboard.account_profile_card_title') }}</h2>
                    <div class="small text-muted">{{ __('dashboard.account_subtitle') }}</div>
                </div>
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

                    <!-- Modern Drag & Drop Photo Box -->
                    <div class="mb-4">
                        <label for="avatar" class="form-label fw-semibold mb-2">
                            {{ __('dashboard.account_photo_label') }}
                        </label>

                        <input id="avatar"
                               name="avatar"
                               type="file"
                               accept="image/jpeg,image/png,image/webp"
                               class="visually-hidden"
                               @disabled(! $hasAvatarColumn)>

                        <input type="hidden" name="remove_avatar" id="removeAvatarInput" value="{{ old('remove_avatar') ? '1' : '0' }}">

                        <div id="avatarDropzone"
                             class="account-dropzone d-flex align-items-center justify-content-between flex-wrap gap-3 {{ $hasAvatarColumn ? '' : 'is-disabled' }}"
                             role="button"
                             tabindex="0"
                             aria-controls="avatar">
                            <div class="d-flex align-items-center gap-3 min-w-0">
                                <span class="account-dropzone-icon" aria-hidden="true">
                                    <i class="fa-solid fa-cloud-arrow-up"></i>
                                </span>
                                <div class="min-w-0">
                                    <div id="avatarSelectedFileName" class="fw-semibold text-dark text-truncate" style="font-size: 13.5px;">
                                        {{ __('dashboard.account_dropzone_title') }}
                                    </div>
                                    <div id="avatarSelectedFileMeta" class="small text-muted" style="font-size: 12px;">
                                        {{ __('dashboard.account_photo_hint') }}
                                    </div>
                                </div>
                            </div>

                            <span class="btn btn-sm btn-outline-dark fw-semibold px-3" style="border-radius: 9px; pointer-events: none;">
                                <i class="fa-regular fa-image me-1" aria-hidden="true"></i>{{ __('dashboard.account_choose_photo') }}
                            </span>
                        </div>

                        @error('avatar')
                            <div class="invalid-feedback d-block mt-2">{{ $message }}</div>
                        @enderror

                        @if ($avatarUrl)
                            <div class="mt-2 d-flex align-items-center justify-content-between flex-wrap gap-2">
                                <button type="button"
                                        id="removeAvatarBtn"
                                        class="btn btn-sm btn-link text-danger text-decoration-none p-0 fw-medium {{ old('remove_avatar') ? 'd-none' : '' }}">
                                    <i class="fa-regular fa-trash-can me-1" aria-hidden="true"></i>{{ __('dashboard.account_remove_photo') }}
                                </button>

                                <div id="removeAvatarNotice" class="small text-danger fw-medium {{ old('remove_avatar') ? '' : 'd-none' }}">
                                    <i class="fa-solid fa-circle-info me-1" aria-hidden="true"></i>
                                    {{ __('dashboard.account_photo_removed_pending') }}
                                    <button type="button" id="undoRemoveAvatarBtn" class="btn btn-sm btn-link p-0 ms-2 fw-bold text-dark">
                                        {{ __('dashboard.account_undo_remove') }}
                                    </button>
                                </div>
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

                        @if ($hasPhoneColumn ?? false)
                            <div class="col-md-6">
                                <label for="account_phone" class="form-label fw-semibold">
                                    {{ __('dashboard.account_phone_label') }}
                                </label>
                                <input id="account_phone"
                                       name="phone"
                                       type="tel"
                                       value="{{ old('phone', $user->phone) }}"
                                       maxlength="50"
                                       autocomplete="tel"
                                       placeholder="{{ __('dashboard.account_phone_placeholder') }}"
                                       class="form-control @error('phone') is-invalid @enderror">
                                @error('phone')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        @endif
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

        <!-- Card 2: Change Password with Live Strength Meter -->
        <section class="card border-0 shadow-sm" style="border-radius: 18px;">
            <div class="card-header py-3 px-4 d-flex align-items-center gap-2">
                <span class="account-section-icon" aria-hidden="true"><i class="fa-solid fa-key"></i></span>
                <div>
                    <h2 class="h5 mb-0 fw-bold">{{ __('dashboard.account_security_card_title') }}</h2>
                    <div class="small text-muted">{{ __('dashboard.account_security_card_subtitle') }}</div>
                </div>
            </div>

            <div class="card-body px-4 pb-4 pt-2">
                <form action="{{ route('account.password.update') }}" method="POST" id="accountPasswordForm"
                      data-weak="{{ __('dashboard.pw_strength_weak') }}"
                      data-fair="{{ __('dashboard.pw_strength_fair') }}"
                      data-good="{{ __('dashboard.pw_strength_good') }}"
                      data-strong="{{ __('dashboard.pw_strength_strong') }}"
                      data-match-ok="{{ __('dashboard.pw_match_ok') }}"
                      data-match-no="{{ __('dashboard.pw_match_no') }}">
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

                    <div class="row g-3 mb-3">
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
                            <div id="pwMatchFeedback" class="small mt-1 d-none"></div>
                        </div>
                    </div>

                    <!-- Live Password Strength Meter -->
                    <div id="pwStrengthBox" class="mb-4 p-3 rounded-3 border" style="background: #fdfbf7; border-color: #ece6da !important;">
                        <div class="d-flex justify-content-between align-items-center small">
                            <span class="text-muted fw-medium">{{ __('dashboard.pw_strength_label') }}</span>
                            <span id="pwStrengthText" class="fw-bold text-muted">—</span>
                        </div>
                        <div class="pw-meter-bars">
                            <span class="pw-meter-bar" data-bar="1"></span>
                            <span class="pw-meter-bar" data-bar="2"></span>
                            <span class="pw-meter-bar" data-bar="3"></span>
                            <span class="pw-meter-bar" data-bar="4"></span>
                        </div>
                        <div class="d-flex flex-wrap gap-2 mt-2 pt-1">
                            <span id="pwRuleLen" class="pw-rule-pill">
                                <i class="fa-regular fa-circle" aria-hidden="true"></i>{{ __('dashboard.pw_rule_length') }}
                            </span>
                            <span id="pwRuleCase" class="pw-rule-pill">
                                <i class="fa-regular fa-circle" aria-hidden="true"></i>{{ __('dashboard.pw_rule_case') }}
                            </span>
                            <span id="pwRuleNum" class="pw-rule-pill">
                                <i class="fa-regular fa-circle" aria-hidden="true"></i>{{ __('dashboard.pw_rule_number') }}
                            </span>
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
    const dropzone = document.getElementById('avatarDropzone');
    const cameraTrigger = document.getElementById('avatarCameraTrigger');
    const fileNameEl = document.getElementById('avatarSelectedFileName');
    const fileMetaEl = document.getElementById('avatarSelectedFileMeta');
    const defaultTitle = fileNameEl?.textContent?.trim() || '';
    const defaultHint = fileMetaEl?.textContent?.trim() || '';

    const removeInput = document.getElementById('removeAvatarInput');
    const removeBtn = document.getElementById('removeAvatarBtn');
    const removeNotice = document.getElementById('removeAvatarNotice');
    const undoRemoveBtn = document.getElementById('undoRemoveAvatarBtn');

    const previewImg = document.getElementById('accountAvatarPreviewImg');
    const previewInitials = document.getElementById('accountAvatarPreviewInitials');
    const initialSrc = previewImg?.getAttribute('src') || '';
    let objectUrl = null;

    const formatBytes = (bytes) => {
        if (bytes < 1024) return `${bytes} B`;
        if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
        return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
    };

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

    const setRemoveState = (removing) => {
        if (removeInput) removeInput.value = removing ? '1' : '0';
        removeBtn?.classList.toggle('d-none', removing);
        removeNotice?.classList.toggle('d-none', !removing);
    };

    const handleSelectedFile = (file) => {
        if (objectUrl) {
            URL.revokeObjectURL(objectUrl);
            objectUrl = null;
        }
        if (!file) {
            if (fileNameEl) fileNameEl.textContent = defaultTitle;
            if (fileMetaEl) fileMetaEl.textContent = defaultHint;
            if (initialSrc && removeInput?.value !== '1') {
                showImage(initialSrc);
            } else {
                showInitials();
            }
            return;
        }

        setRemoveState(false);
        if (fileNameEl) fileNameEl.textContent = file.name;
        if (fileMetaEl) fileMetaEl.textContent = `${formatBytes(file.size)} · ${defaultHint}`;
        objectUrl = URL.createObjectURL(file);
        showImage(objectUrl);
    };

    const openPicker = () => {
        if (fileInput && !fileInput.disabled) fileInput.click();
    };

    cameraTrigger?.addEventListener('click', openPicker);
    dropzone?.addEventListener('click', openPicker);
    dropzone?.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            openPicker();
        }
    });

    if (dropzone && fileInput && !fileInput.disabled) {
        ['dragenter', 'dragover'].forEach((evt) => {
            dropzone.addEventListener(evt, (e) => {
                e.preventDefault();
                dropzone.classList.add('is-dragover');
            });
        });
        ['dragleave', 'drop'].forEach((evt) => {
            dropzone.addEventListener(evt, (e) => {
                e.preventDefault();
                dropzone.classList.remove('is-dragover');
            });
        });
        dropzone.addEventListener('drop', (e) => {
            const droppedFile = e.dataTransfer?.files?.[0];
            if (!droppedFile) return;
            try {
                const dt = new DataTransfer();
                dt.items.add(droppedFile);
                fileInput.files = dt.files;
            } catch (err) {}
            handleSelectedFile(droppedFile);
        });
    }

    fileInput?.addEventListener('change', () => {
        handleSelectedFile(fileInput.files?.[0] || null);
    });

    removeBtn?.addEventListener('click', () => {
        if (fileInput) fileInput.value = '';
        if (fileNameEl) fileNameEl.textContent = defaultTitle;
        if (fileMetaEl) fileMetaEl.textContent = defaultHint;
        if (objectUrl) {
            URL.revokeObjectURL(objectUrl);
            objectUrl = null;
        }
        setRemoveState(true);
        showInitials();
    });

    undoRemoveBtn?.addEventListener('click', () => {
        setRemoveState(false);
        if (initialSrc) showImage(initialSrc);
    });

    // Password Visibility Toggles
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

    // Live Password Strength & Confirmation Match
    const pwForm = document.getElementById('accountPasswordForm');
    const newPw = document.getElementById('new_password');
    const confirmPw = document.getElementById('new_password_confirmation');
    const strengthText = document.getElementById('pwStrengthText');
    const matchFeedback = document.getElementById('pwMatchFeedback');
    const ruleLen = document.getElementById('pwRuleLen');
    const ruleCase = document.getElementById('pwRuleCase');
    const ruleNum = document.getElementById('pwRuleNum');
    const bars = document.querySelectorAll('.pw-meter-bar');

    const toggleRule = (el, met) => {
        if (!el) return;
        el.classList.toggle('is-met', met);
        const icon = el.querySelector('i');
        if (icon) {
            icon.className = met ? 'fa-solid fa-circle-check' : 'fa-regular fa-circle';
        }
    };

    const updateStrength = () => {
        if (!newPw || !pwForm) return;
        const val = newPw.value;
        const hasLen = val.length >= 8;
        const hasCase = /[a-z]/.test(val) && /[A-Z]/.test(val);
        const hasNumOrSym = /[\d\W_]/.test(val);
        const isLong = val.length >= 12;

        toggleRule(ruleLen, hasLen);
        toggleRule(ruleCase, hasCase);
        toggleRule(ruleNum, hasNumOrSym);

        let score = 0;
        if (val.length > 0) {
            score = 1;
            if (hasLen) score++;
            if (hasLen && (hasCase || hasNumOrSym)) score++;
            if (hasLen && hasCase && hasNumOrSym && (isLong || val.length >= 10)) score++;
        }

        const levels = [
            { label: '—', color: '#e7e1d5', textClass: 'text-muted' },
            { label: pwForm.dataset.weak || 'Weak', color: '#dc3545', textClass: 'text-danger' },
            { label: pwForm.dataset.fair || 'Fair', color: '#d9881e', textClass: 'text-warning' },
            { label: pwForm.dataset.good || 'Good', color: '#2d6a4f', textClass: 'text-success' },
            { label: pwForm.dataset.strong || 'Strong', color: '#157347', textClass: 'text-success' },
        ];
        const current = levels[score];

        if (strengthText) {
            strengthText.textContent = current.label;
            strengthText.className = `fw-bold ${current.textClass}`;
        }
        bars.forEach((bar, idx) => {
            bar.style.backgroundColor = idx < score ? current.color : '#e7e1d5';
        });

        updateMatch();
    };

    const updateMatch = () => {
        if (!newPw || !confirmPw || !matchFeedback || !pwForm) return;
        if (!confirmPw.value) {
            matchFeedback.classList.add('d-none');
            return;
        }
        const matches = newPw.value === confirmPw.value;
        matchFeedback.classList.remove('d-none');
        matchFeedback.className = `small mt-1 fw-medium ${matches ? 'text-success' : 'text-danger'}`;
        matchFeedback.textContent = matches
            ? `✓ ${pwForm.dataset.matchOk || 'Passwords match'}`
            : `✕ ${pwForm.dataset.matchNo || 'Passwords do not match'}`;
    };

    newPw?.addEventListener('input', updateStrength);
    confirmPw?.addEventListener('input', updateMatch);
})();
</script>
@endpush
