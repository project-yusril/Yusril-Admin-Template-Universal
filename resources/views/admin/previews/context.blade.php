@if (isset($context['preview']))
    <input type="hidden" name="preview" value="1">
@endif
@foreach ($context['return'] ?? [] as $key => $value)
    @if ($value !== null)
        <input type="hidden" name="return[{{ $key }}]" value="{{ is_bool($value) ? (int) $value : $value }}">
    @endif
@endforeach
