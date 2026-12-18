@props(['drawer' => false])

<div class="yatu-admin-brand">
    <img src="{{ asset('images/yatu.svg') }}" alt="" width="36" height="36">
    <div class="yatu-admin-brand-copy">
        <span class="yatu-admin-wordmark" @if ($drawer) id="yatu-navigation-title" @endif>YATU</span>
        <span class="yatu-admin-brand-caption">{{ __('Admin workspace') }}</span>
    </div>
    @if ($drawer)
        <x-yatu.button variant="ghost" size="icon" autofocus x-on:click="$refs.navigation.close()"
            aria-label="{{ __('Close navigation') }}">
            <x-yatu.icon name="x" />
        </x-yatu.button>
    @endif
</div>

<nav class="yatu-admin-nav" aria-label="{{ __('Primary navigation') }}">
    <p class="yatu-admin-nav-label">{{ __('Dashboard') }}</p>
    <ul class="yatu-admin-nav-list">
        <li>
            <a class="yatu-admin-nav-item" href="{{ route(\Illuminate\Support\Facades\Route::has('dashboard.overview') ? 'dashboard.overview' : 'admin.overview') }}"
                @if (request()->routeIs('dashboard.overview', 'admin.overview')) aria-current="page" @endif>
                <x-yatu.icon name="layout-dashboard" />
                {{ __('Overview') }}
            </a>
        </li>
        @if (\Illuminate\Support\Facades\Route::has('dashboard.templates.index'))
            <li class="yatu-admin-nav-branch">
                <a class="yatu-admin-nav-item" href="{{ route('dashboard.templates.index') }}"
                    @if (request()->routeIs('dashboard.templates.index')) aria-current="page" @endif>
                    <x-yatu.icon name="layers" />
                    {{ __('Dashboard Templates') }}
                </a>
            </li>
        @endif
    </ul>

    <ul class="yatu-admin-nav-list yatu-admin-nav-footer">
        <li>
            <a class="yatu-admin-nav-item" href="{{ route('home') }}">
                <x-yatu.icon name="house" />
                {{ __('Public home') }}
            </a>
        </li>
    </ul>
</nav>
