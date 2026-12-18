<div {{ $attributes->class('yatu-card') }}>
    @isset($header)
        <div class="yatu-card-header">{{ $header }}</div>
    @endisset

    {{ $slot }}

    @isset($footer)
        <div class="yatu-card-footer">{{ $footer }}</div>
    @endisset
</div>
