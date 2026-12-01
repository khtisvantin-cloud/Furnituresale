@php
    $avatarSize = $size ?? 38;
    $avatarUrl = $user->avatarUrl();
    $avatarInitials = $user->initials();
@endphp
@if ($avatarUrl)
    <img src="{{ $avatarUrl }}"
         alt="{{ $user->name }}"
         width="{{ $avatarSize }}"
         height="{{ $avatarSize }}"
         class="profile-avatar"
         style="width: {{ $avatarSize }}px; height: {{ $avatarSize }}px; object-fit: cover; display: block;"
         onerror="this.classList.add('d-none'); this.nextElementSibling?.classList.remove('d-none'); this.nextElementSibling?.classList.add('d-inline-flex');">
    <span class="profile-avatar d-none"
          style="width: {{ $avatarSize }}px; height: {{ $avatarSize }}px; font-size: {{ max(11, (int) round($avatarSize * 0.34)) }}px;"
          aria-hidden="true">{{ $avatarInitials }}</span>
@else
    <span class="profile-avatar"
          style="width: {{ $avatarSize }}px; height: {{ $avatarSize }}px; font-size: {{ max(11, (int) round($avatarSize * 0.34)) }}px;"
          aria-hidden="true">{{ $avatarInitials }}</span>
@endif
