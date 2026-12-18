@props(['user'])

<header class="yatu-admin-topbar">
    <div class="yatu-admin-topbar-start">
        <x-yatu.button class="yatu-admin-menu-toggle" variant="ghost" size="icon"
            x-ref="menuToggle" x-cloak x-on:click="$refs.navigation.showModal()"
            aria-haspopup="dialog" aria-controls="yatu-navigation" aria-label="{{ __('Open navigation') }}">
            <x-yatu.icon name="menu" />
        </x-yatu.button>
        <span class="yatu-admin-topbar-label">{{ __('Workspace') }}</span>
        <span class="yatu-admin-mobile-wordmark">YATU</span>
    </div>

    <div class="yatu-admin-account">
        <span class="yatu-admin-avatar" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(trim($user->name), 0, 1)) }}</span>
        <span class="yatu-admin-account-name">{{ $user->name }}</span>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <x-yatu.button type="submit" variant="outline" size="sm">
                <x-yatu.icon name="log-out" />
                {{ __('Sign out') }}
            </x-yatu.button>
        </form>
    </div>
</header>
