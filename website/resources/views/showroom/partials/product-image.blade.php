@php
    $imgWidth = $width ?? 52;
    $imgHeight = $height ?? 52;
    $imgClass = $class ?? 'rounded-3';
    $iconClass = $iconSize ?? 'fa-couch';
    $resolvedUrl = $product->imageUrl();
@endphp
@if ($resolvedUrl)
    <img src="{{ $resolvedUrl }}"
         alt="{{ $product->name }}"
         width="{{ $imgWidth }}"
         height="{{ $imgHeight }}"
         loading="lazy"
         class="{{ $imgClass }} border"
         style="width: {{ $imgWidth }}px; height: {{ $imgHeight }}px; object-fit: cover;"
         onerror="this.classList.add('d-none'); this.nextElementSibling?.classList.remove('d-none'); this.nextElementSibling?.classList.add('d-inline-flex');">
    <span class="d-none {{ $imgClass }} border align-items-center justify-content-center"
          style="width: {{ $imgWidth }}px; height: {{ $imgHeight }}px; background: #f4f1ea; color: #244b3a;"
          aria-label="No image">
        <i class="fa-solid {{ $iconClass }}" aria-hidden="true"></i>
    </span>
@else
    <span class="d-inline-flex {{ $imgClass }} border align-items-center justify-content-center"
          style="width: {{ $imgWidth }}px; height: {{ $imgHeight }}px; background: #f4f1ea; color: #244b3a;"
          aria-label="No image">
        <i class="fa-solid {{ $iconClass }}" aria-hidden="true"></i>
    </span>
@endif
