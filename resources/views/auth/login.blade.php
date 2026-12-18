<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" href="{{ asset('images/yatu.svg') }}" type="image/svg+xml">
    <title>{{ __('yatu-auth.title') }} | {{ config('app.name') }}</title>
    @vite('resources/css/app.css')
</head>
<body class="min-h-screen bg-canvas font-sans text-content">
    <main class="mx-auto grid min-h-screen max-w-lg content-center px-4 py-8 sm:px-8 sm:py-12">
        <header class="mb-6 flex items-center gap-3">
            <img src="{{ asset('images/yatu.svg') }}" alt="" width="40" height="40">
            <p class="text-sm font-semibold tracking-widest uppercase">{{ config('app.name') }}</p>
        </header>

        <section class="rounded-xl border border-divider border-t-4 border-t-primary bg-surface p-5 shadow-sm sm:p-8" aria-labelledby="login-title">
            <h1 id="login-title" class="text-3xl font-semibold tracking-tight">{{ __('yatu-auth.title') }}</h1>
            <p class="mt-2 text-secondary">{{ __('yatu-auth.description') }}</p>

            @if (session('status'))
                <p role="status" class="mt-6 rounded-lg border border-divider bg-canvas px-4 py-3 text-sm wrap-break-word">
                    {{ session('status') }}
                </p>
            @endif

            @if ($errors->any() || session('error'))
                <div role="alert" class="mt-6 rounded-lg border border-red-700 px-4 py-3 text-sm wrap-break-word text-red-700">
                    <p class="font-semibold">{{ __('yatu-auth.error_title') }}</p>
                    @if (session('error'))
                        <p>{{ session('error') }}</p>
                    @endif
                    @foreach ($errors->getMessages() as $field => $messages)
                        @if (! in_array($field, ['email', 'password', 'remember'], true))
                            @foreach ($messages as $message)
                                <p>{{ $message }}</p>
                            @endforeach
                        @endif
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-5">
                @csrf
                @php($email = old('email'))

                <div>
                    <label for="email" class="block text-sm font-medium">{{ __('yatu-auth.email') }}</label>
                    <input id="email" name="email" type="email" value="{{ is_string($email) ? $email : '' }}"
                        autocomplete="username" autocapitalize="none" spellcheck="false" required
                        class="mt-2 block min-h-12 w-full rounded-lg border border-secondary/70 bg-surface px-3 py-2 text-base focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus aria-invalid:border-red-700"
                        @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                    @error('email')
                        <p id="email-error" class="mt-2 text-sm wrap-break-word text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium">{{ __('yatu-auth.password') }}</label>
                    <input id="password" name="password" type="password" autocomplete="current-password" required
                        class="mt-2 block min-h-12 w-full rounded-lg border border-secondary/70 bg-surface px-3 py-2 text-base focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus aria-invalid:border-red-700"
                        @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                    @error('password')
                        <p id="password-error" class="mt-2 text-sm wrap-break-word text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="remember" class="flex min-h-11 w-fit cursor-pointer items-center gap-3 text-sm select-none">
                        <input id="remember" name="remember" type="checkbox" value="1" @checked(old('remember') === '1')
                            class="size-5 shrink-0 accent-primary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus"
                            @error('remember') aria-invalid="true" aria-describedby="remember-error" @enderror>
                        <span>{{ __('yatu-auth.remember') }}</span>
                    </label>
                    @error('remember')
                        <p id="remember-error" class="mt-2 text-sm wrap-break-word text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="min-h-12 w-full rounded-lg bg-primary px-4 py-2 font-semibold text-on-primary hover:bg-primary-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus">
                    {{ __('yatu-auth.submit') }}
                </button>
            </form>
        </section>
    </main>
</body>
</html>
