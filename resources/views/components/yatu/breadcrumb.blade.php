@props(['items' => []])

@if ($items)
    <nav aria-label="{{ __('Breadcrumb') }}">
        <ol {{ $attributes->class('yatu-admin-breadcrumb') }}>
            @foreach ($items as $item)
                <li>
                    @unless ($loop->first)
                        <x-yatu.icon name="chevron-right" />
                    @endunless
                    @if (! $loop->last && isset($item['route']))
                        <a href="{{ route($item['route']) }}">{{ $item['label'] }}</a>
                    @else
                        <span>{{ $item['label'] }}</span>
                    @endif
                </li>
            @endforeach
        </ol>
    </nav>
@endif
