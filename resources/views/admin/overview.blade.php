@php($user = $user ?? auth()->user())

<x-yatu.app-shell :title="__('Overview')" :user="$user" :breadcrumbs="[
    ['label' => __('Home'), 'route' => 'home'],
    ['label' => __('Overview')],
]">
    <header class="yatu-overview-heading">
        <span class="yatu-admin-tile-icon"><x-yatu.icon name="layout-dashboard" /></span>
        <div>
            <h1>{{ __('Overview') }}</h1>
            <p>{{ __('Your starting point in the YATU admin workspace.') }}</p>
        </div>
    </header>

    <section class="yatu-overview-welcome" aria-labelledby="yatu-welcome-title">
        <div>
            <p class="yatu-admin-eyebrow">{{ __('Yusril Admin Template Universal') }}</p>
            <h2 id="yatu-welcome-title">{{ __('Welcome, :name', ['name' => $user->name]) }}</h2>
            <p>{{ __('Use the sidebar to move between this workspace and the public home page.') }}</p>
        </div>

        <svg class="yatu-overview-illustration" width="216" height="144" viewBox="0 0 216 144" fill="none" aria-hidden="true" focusable="false">
            <path d="M12 36h192M12 72h192M12 108h192M36 12v120M84 12v120M132 12v120M180 12v120" stroke="currentColor" stroke-opacity=".14" stroke-dasharray="2 5" />
            <path d="m108 66 57 24-57 24-57-24 57-24Z" fill="var(--yatu-surface)" stroke="currentColor" />
            <path d="m108 49 57 24-57 24-57-24 57-24Z" fill="var(--yatu-admin-selected)" stroke="currentColor" />
            <path d="m108 32 57 24-57 24-57-24 57-24Z" fill="var(--yatu-surface)" stroke="currentColor" stroke-width="1.5" />
            <path d="m108 46 24 10-24 10-24-10 24-10Z" fill="var(--yatu-admin-selected)" stroke="currentColor" />
            <circle cx="36" cy="36" r="3" fill="currentColor" /><circle cx="180" cy="108" r="3" fill="currentColor" />
        </svg>
    </section>

    <div class="yatu-overview-grid">
        <x-yatu.card>
            <x-slot:header>
                <span class="yatu-admin-tile-icon"><x-yatu.icon name="shield-check" /></span>
                <h2>{{ __('Your session') }}</h2>
            </x-slot:header>
            <p>{{ __('You are signed in as :name.', ['name' => $user->name]) }}</p>
            <x-slot:footer>
                <x-yatu.button route="home" variant="outline">{{ __('Visit public home') }}</x-yatu.button>
            </x-slot:footer>
        </x-yatu.card>

        <x-yatu.card>
            <x-slot:header>
                <span class="yatu-admin-tile-icon"><x-yatu.icon name="layers" /></span>
                <h2>{{ __('Dashboard Templates') }}</h2>
            </x-slot:header>
            <p>{{ __('Browse the available dashboards or choose your start page.') }}</p>
            <x-slot:footer>
                <x-yatu.button route="dashboard.templates.index">{{ __('Browse templates') }}</x-yatu.button>
            </x-slot:footer>
        </x-yatu.card>
    </div>
</x-yatu.app-shell>
