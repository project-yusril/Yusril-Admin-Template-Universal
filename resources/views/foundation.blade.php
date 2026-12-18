<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" href="{{ asset('images/yatu.svg') }}" type="image/svg+xml">
    <title>{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-canvas font-sans text-content">
    <main class="mx-auto grid min-h-screen max-w-3xl content-center px-5 py-12 sm:px-10">
        <div class="mb-10 flex items-center gap-3">
            <img src="{{ asset('images/yatu.svg') }}" alt="" width="40" height="40">
            <p class="text-sm font-semibold tracking-widest uppercase">{{ config('app.name') }}</p>
        </div>
        <p class="mb-3 font-mono text-xs font-medium text-secondary uppercase">Development build / 02</p>
        <h1 class="max-w-xl text-4xl font-semibold leading-tight tracking-tight sm:text-5xl">Application foundation</h1>
        <p class="mt-4 max-w-md text-base leading-relaxed text-secondary">Sign in to preview dashboards and choose where your workspace opens.</p>
        <a class="mt-4 w-fit rounded-lg font-semibold text-primary-hover underline underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus" href="{{ auth()->check() ? route('admin.overview') : route('login') }}">{{ auth()->check() ? __('Open workspace') : __('Sign in') }}</a>
        <livewire:foundation-status />
    </main>
    @livewireScriptConfig
</body>
</html>
