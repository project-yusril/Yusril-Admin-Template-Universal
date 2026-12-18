@php
    $x = static fn ($epoch) => $data['last'] === $data['first'] ? 162 : 44 + 236 * ($epoch - $data['first']) / ($data['last'] - $data['first']);
    $maximum = $isRate ? $data['rateMax'] : $data['lossMax'];
    $height = $isRate ? 88 : 158;
    $baseline = $height - 28;
    $y = static fn ($value) => $baseline - ($baseline - 24) * $value / $maximum;
    $series = $isRate ? ['learning_rate' => 'yatu-loss-rate'] : ['train_loss' => 'yatu-loss-train', 'validation_loss' => 'yatu-loss-validation'];
@endphp
<svg class="yatu-loss-chart block w-full rounded-lg border border-divider bg-canvas" viewBox="0 0 310 {{ $height }}" aria-hidden="true">
    @foreach (($isRate ? [0, 1] : [0, 0.5, 1]) as $fraction)
        @php($value = $fraction * $maximum)
        <line x1="44" x2="280" y1="{{ $y($value) }}" y2="{{ $y($value) }}" stroke="currentColor" opacity=".2" />
        <text x="36" y="{{ $y($value) + 4 }}" text-anchor="end">{{ $value }}</text>
    @endforeach
    @foreach ($data['epochRange'] as $epoch)
        <text x="{{ $x($epoch) }}" y="{{ $height - 10 }}" text-anchor="middle">{{ $epoch }}</text>
    @endforeach
    @foreach ($series as $metric => $class)
        @php($previous = null)
        @foreach ($data['epochRange'] as $epoch)
            @php($point = $run->epochs->get($epoch)?->{$metric})
            @if ($point !== null && $previous !== null)
                <line class="{{ $class }}" x1="{{ $x($epoch - 1) }}" y1="{{ $y($previous) }}" x2="{{ $x($epoch) }}" y2="{{ $y($point) }}" stroke-width="2.5" />
            @endif
            @php($previous = $point)
        @endforeach
        @foreach ($data['epochRange'] as $epoch)
            @php($record = $run->epochs->get($epoch))
            @if ($record?->{$metric} !== null)
                <circle class="{{ $class }}" cx="{{ $x($epoch) }}" cy="{{ $y($record->{$metric}) }}" r="4" />
                @if ($record->checkpoint_code !== null)
                    <a href="{{ $checkpointUrl($runKey, $epoch) }}" tabindex="-1">
                        <title>{{ $record->checkpoint_code }} · {{ $isRate ? $formatMetric($record->{$metric}, 3, 6) : $formatMetric($record->{$metric}) }}</title>
                        <circle cx="{{ $x($epoch) }}" cy="{{ $y($record->{$metric}) }}" r="12" fill="transparent" />
                    </a>
                @endif
            @endif
        @endforeach
    @endforeach
</svg>
