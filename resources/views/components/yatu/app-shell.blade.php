@props(['title', 'user' => null, 'breadcrumbs' => []])

@php($user = $user ?? auth()->user())

<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" href="{{ asset('images/yatu.svg') }}" type="image/svg+xml">
    <title>{{ $title }} | {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="yatu-admin font-sans"
    x-data="{
        restoreNavigationFocus() {
            if (this.$refs.navigation.open) return;

            const toggle = this.$refs.menuToggle;
            const target = toggle.getClientRects().length
                ? toggle
                : (this.$refs.desktopSidebar.querySelector('[aria-current=page]') ?? this.$refs.main);

            target.focus({ preventScroll: true });
        }
    }"
    x-on:resize.window="if ($refs.navigation.open && $refs.desktopSidebar.getClientRects().length) $refs.navigation.close()">
    <a class="yatu-admin-skip" href="#yatu-main">{{ __('Skip to content') }}</a>

    <aside class="yatu-admin-sidebar" x-ref="desktopSidebar" aria-label="{{ __('Workspace sidebar') }}">
        <x-yatu.sidebar />
    </aside>

    <div class="yatu-admin-workspace">
        <x-yatu.topbar :user="$user" />

        <main id="yatu-main" class="yatu-admin-main" x-ref="main" tabindex="-1">
            @if ($breadcrumbs)
                <x-yatu.breadcrumb :items="$breadcrumbs" />
            @endif

            {{ $slot }}
        </main>
    </div>

    <dialog id="yatu-navigation" class="yatu-admin-drawer" x-ref="navigation"
        aria-labelledby="yatu-navigation-title"
        x-on:click.self="$el.close()"
        x-on:close="restoreNavigationFocus()"
        x-on:keydown.tab="
            const focus = $focus.within($el);
            if ($event.shiftKey ? focus.isFirst(document.activeElement) : focus.isLast(document.activeElement)) {
                $event.preventDefault();
                ($event.shiftKey ? focus.getLast() : focus.getFirst()).focus();
            }
        ">
        <div class="yatu-admin-drawer-content">
            <x-yatu.sidebar drawer />
        </div>
    </dialog>

    @livewireScriptConfig
</body>
</html>
