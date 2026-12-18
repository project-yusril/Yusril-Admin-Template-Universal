<x-yatu.app-shell :title="__('Source excerpt')">
    <div class="mx-auto max-w-4xl space-y-6">
        <a class="inline-flex min-h-11 items-center font-semibold text-primary-hover underline underline-offset-4" href="{{ $backUrl }}#source-search">{{ __('Back to source results') }}</a>
        <article aria-labelledby="source-title" class="min-w-0 space-y-4 rounded-2xl border border-divider bg-surface p-5 [overflow-wrap:anywhere] sm:p-7">
            <header>
                <p class="mb-2 font-mono text-xs font-semibold tracking-wider text-primary-hover uppercase">{{ __('Demo Data') }}</p>
                <h1 id="source-title" class="text-2xl font-bold sm:text-3xl">{{ __('Source excerpt') }}</h1>
                <p class="mt-2 font-semibold">{{ $source->filename }}</p>
            </header>
            <dl class="grid grid-cols-2 gap-3 rounded-xl bg-canvas p-4 text-sm sm:grid-cols-4">
                <div><dt class="text-secondary">{{ __('Collection') }}</dt><dd class="font-semibold">{{ $source->collection_key }}</dd></div>
                <div><dt class="text-secondary">{{ __('Version') }}</dt><dd class="font-semibold">{{ $source->version }}</dd></div>
                <div><dt class="text-secondary">{{ __('Excerpt') }}</dt><dd class="font-semibold">{{ $source->ordinal }}</dd></div>
                <div><dt class="text-secondary">{{ __('Words') }}</dt><dd class="font-semibold">{{ $source->start_word }}&ndash;{{ $source->end_word }}</dd></div>
            </dl>
            <blockquote class="whitespace-pre-wrap rounded-xl border border-divider bg-canvas p-4 text-content">{{ $source->body }}</blockquote>
            <p class="text-sm text-secondary">{{ __('This plain-text source has no page number. No answer was generated.') }}</p>
        </article>
    </div>
</x-yatu.app-shell>
