<x-yatu.app-shell :title="__('Upload history')">
    <div class="mx-auto max-w-4xl space-y-6 [overflow-wrap:anywhere]">
        <div class="flex flex-wrap gap-x-5">
            <a class="inline-flex min-h-11 items-center font-semibold text-primary-hover underline underline-offset-4" href="{{ route('dashboards.show', ['slug' => 'rag-llm']) }}">{{ __('Back to RAG dashboard') }}</a>
            <a class="inline-flex min-h-11 items-center font-semibold text-primary-hover underline underline-offset-4" href="{{ route('dashboards.rag.upload') }}">{{ __('Upload RAG text') }}</a>
        </div>

        <div class="min-w-0 space-y-5 rounded-2xl border border-divider bg-surface p-5 sm:p-7">
            <header class="space-y-2">
                <h1 id="rag-upload-history-title" class="text-2xl font-bold tracking-tight sm:text-3xl">{{ __('Upload history') }}</h1>
                <p class="text-sm font-semibold text-secondary">{{ __('Not searchable') }}</p>
            </header>

            <form method="GET" action="{{ route('dashboards.rag.upload.history') }}" class="space-y-3">
                <div class="max-w-lg space-y-2">
                    <label for="rag-upload-history-query" class="block font-semibold">{{ __('Filter by file name') }}</label>
                    <input id="rag-upload-history-query" type="search" name="q" value="{{ $query }}" dir="auto"
                        @if ($errors->has('q')) aria-invalid="true" aria-describedby="rag-upload-history-query-error" @endif
                        class="block min-h-11 w-full min-w-0 rounded-lg border border-secondary bg-surface px-3">
                    @error('q')
                        <p id="rag-upload-history-query-error" role="alert" class="rounded-lg border border-divider border-s-4 border-s-primary bg-canvas p-3 text-sm">{{ $message }}</p>
                    @enderror
                </div>
                <div class="flex flex-wrap items-center gap-x-4 gap-y-1">
                    <x-yatu.button type="submit">{{ __('Filter uploads') }}</x-yatu.button>
                    @if ($query !== '')
                        <a class="inline-flex min-h-11 items-center font-semibold text-primary-hover underline underline-offset-4" href="{{ route('dashboards.rag.upload.history') }}">{{ __('Clear file name filter') }}</a>
                    @endif
                </div>
            </form>

            @error('page')
                <p id="rag-upload-history-page-error" role="alert" class="rounded-lg border border-divider border-s-4 border-s-primary bg-canvas p-3 text-sm">{{ $message }}</p>
            @enderror

            @if ($uploads->isEmpty())
                <p class="rounded-lg bg-canvas p-4 text-secondary">
                    @if ($uploads->total() > 0)
                        {{ __('No uploads on this page.') }}
                    @else
                        {{ $query !== '' ? __('No uploads match this file name.') : __('No text files uploaded yet.') }}
                    @endif
                </p>
            @else
                <ul id="rag-upload-history-results" role="list" class="space-y-3">
                    @foreach ($uploads as $upload)
                        @php
                            $uploadedAt = $upload->created_at === null ? null : \Illuminate\Support\Carbon::parse($upload->created_at, 'UTC')->utc();
                        @endphp
                        <li class="min-w-0 space-y-2 rounded-xl border border-divider bg-canvas p-4">
                            <h2 class="font-semibold"><bdi>{{ $upload->filename }}</bdi></h2>
                            <dl class="grid gap-x-5 gap-y-2 text-sm sm:grid-cols-3">
                                <div class="min-w-0">
                                    <dt class="text-secondary">{{ __('Version') }}</dt>
                                    <dd class="font-semibold tabular-nums">{{ $upload->version }}</dd>
                                </div>
                                <div class="min-w-0">
                                    <dt class="text-secondary">{{ __('Size in bytes') }}</dt>
                                    <dd class="font-semibold tabular-nums">{{ $upload->size_bytes }}</dd>
                                </div>
                                <div class="min-w-0">
                                    <dt class="text-secondary">{{ __('Uploaded at') }}</dt>
                                    <dd class="font-semibold tabular-nums">
                                        @if ($uploadedAt !== null)
                                            <time datetime="{{ $uploadedAt->toIso8601String() }}">{{ $uploadedAt->format('Y-m-d H:i:s') }} UTC</time>
                                        @else
                                            {{ __('Not available') }}
                                        @endif
                                    </dd>
                                </div>
                            </dl>
                            <a class="inline-flex min-h-11 max-w-full items-center text-sm font-semibold text-primary-hover underline underline-offset-4"
                                href="{{ route('dashboards.rag.upload.preview', ['upload' => $upload->id]) }}">{{ __('View chunks for :name (version :version)', ['name' => $upload->filename, 'version' => $upload->version]) }}</a>
                        </li>
                    @endforeach
                </ul>
            @endif

            @if ($uploads->total() > 0 && $uploads->hasPages())
                @php
                    $pageQuery = $query === '' ? [] : ['q' => $query];
                    $currentPage = $uploads->currentPage();
                    $lastPage = $uploads->lastPage();
                @endphp
                <nav id="rag-upload-history-pagination" aria-label="{{ __('Upload history pagination') }}" class="flex flex-wrap items-center gap-x-4 gap-y-1 border-t border-divider pt-2 text-sm">
                    @if ($currentPage <= $lastPage)
                        <span class="text-secondary tabular-nums" aria-current="page">{{ __('Page :current of :last', ['current' => $currentPage, 'last' => $lastPage]) }}</span>
                    @endif
                    @if (!$uploads->onFirstPage())
                        <a rel="prev" class="inline-flex min-h-11 items-center font-semibold text-primary-hover underline underline-offset-4"
                            href="{{ route('dashboards.rag.upload.history', [...$pageQuery, 'page' => min($currentPage - 1, $lastPage)]) }}">{{ __('Previous page') }}</a>
                    @endif
                    @if ($uploads->hasMorePages())
                        <a rel="next" class="inline-flex min-h-11 items-center font-semibold text-primary-hover underline underline-offset-4"
                            href="{{ route('dashboards.rag.upload.history', [...$pageQuery, 'page' => $currentPage + 1]) }}">{{ __('Next page') }}</a>
                    @endif
                </nav>
            @endif
        </div>
    </div>
</x-yatu.app-shell>
