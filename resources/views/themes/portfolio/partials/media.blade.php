{{-- Image with graceful fallback. Usage: @include('theme::partials.media', ['src' => 'images/x.jpg', 'alt' => '', 'label' => 'Text']) --}}
@php
    $src   = $src ?? null;
    $alt   = $alt ?? '';
    $label = $label ?? '';
    $isRemote = $src && \Illuminate\Support\Str::startsWith($src, ['http://', 'https://', '//', 'data:']);
    $hasFile  = $src && ($isRemote || file_exists(public_path($src)));
@endphp
@if ($hasFile)
    <img src="{{ $isRemote ? $src : asset($src) }}" alt="{{ $alt }}" loading="lazy" decoding="async">
@else
    <div class="media-fallback" role="img" aria-label="{{ $alt ?: $label }}">
        <span>{{ $label }}</span>
    </div>
@endif
