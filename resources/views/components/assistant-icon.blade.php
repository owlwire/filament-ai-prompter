@props(['icon' => null])

@php
    $isImage = is_string($icon) && (
        str_starts_with($icon, 'http://')
        || str_starts_with($icon, 'https://')
        || str_starts_with($icon, '/')
        || str_starts_with($icon, 'data:image/')
        || preg_match('/\.(svg|png|jpe?g|gif|webp|avif)(\?.*)?$/i', $icon)
    );
@endphp

@if ($icon === null)
    <x-filament-ai-prompter::owl {{ $attributes }} />
@elseif ($icon instanceof \Illuminate\Contracts\Support\Htmlable)
    <span {{ $attributes->class('ow-icon-html') }}>{{ $icon }}</span>
@elseif ($isImage)
    <img src="{{ $icon }}" alt="" {{ $attributes->class('ow-icon-image') }} />
@else
    <x-filament::icon :icon="$icon" {{ $attributes }} />
@endif
