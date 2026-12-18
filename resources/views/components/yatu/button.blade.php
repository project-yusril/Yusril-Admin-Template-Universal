@props(['variant' => 'primary', 'size' => 'md', 'type' => 'button', 'route' => null])

@php
    $variant = in_array($variant, ['primary', 'outline', 'ghost'], true) ? $variant : 'primary';
    $size = in_array($size, ['sm', 'md', 'icon'], true) ? $size : 'md';
    $type = in_array($type, ['button', 'submit', 'reset'], true) ? $type : 'button';
    $attributes = $attributes->class("yatu-button yatu-button--{$variant} yatu-button--{$size}");
@endphp

@if ($route !== null)
    <a href="{{ route($route) }}" {{ $attributes }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes }}>{{ $slot }}</button>
@endif
