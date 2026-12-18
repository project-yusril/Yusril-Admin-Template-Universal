<x-yatu.app-shell :title="__('Upload RAG text')">
    <div class="mx-auto max-w-4xl space-y-6">
        <div class="flex flex-wrap gap-x-5 [overflow-wrap:anywhere]">
            <a class="inline-flex min-h-11 items-center font-semibold text-primary-hover underline underline-offset-4" href="{{ route('dashboards.show', ['slug' => 'rag-llm']) }}">{{ __('Back to RAG dashboard') }}</a>
            <a class="inline-flex min-h-11 items-center font-semibold text-primary-hover underline underline-offset-4" href="{{ route('dashboards.rag.upload.history') }}">{{ __('Upload history') }}</a>
        </div>

        <div class="min-w-0 space-y-5 rounded-2xl border border-divider bg-surface p-5 [overflow-wrap:anywhere] sm:p-7">
            <header class="space-y-2">
                <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">{{ __('Upload RAG text') }}</h1>
                <p class="text-secondary">{{ __('Uploads are private and are not added to source search.') }}</p>
                <p class="text-secondary">{{ __('Chunks contain up to 5 words with 1 word of overlap. Plain text has no page numbers.') }}</p>
            </header>

            <form method="POST" action="{{ route('dashboards.rag.upload.store') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div class="max-w-lg space-y-2">
                    <label for="rag-upload-file" class="block font-semibold">{{ __('UTF-8 text file') }}</label>
                    <p id="rag-upload-file-help" class="text-sm text-secondary">{{ __('Choose a .txt file up to :max bytes.', ['max' => $maxBytes]) }}</p>
                    <input id="rag-upload-file" name="file" type="file" accept=".txt,text/plain" required
                        aria-describedby="rag-upload-file-help{{ $errors->has('file') ? ' rag-upload-file-error' : '' }}"
                        @if ($errors->has('file')) aria-invalid="true" @endif
                        class="block min-h-11 w-full min-w-0 max-w-full rounded-lg border border-secondary bg-surface text-sm file:me-2 file:min-h-11 file:border-0 file:bg-canvas file:px-3 file:font-semibold file:text-content">
                    @error('file')
                        <p id="rag-upload-file-error" role="alert" class="rounded-lg border border-divider border-s-4 border-s-primary bg-canvas p-3 text-sm">
                            <strong class="block">{{ $message }}</strong>
                            {{ __('Reselect the file before trying again.') }}
                        </p>
                    @enderror
                </div>
                <x-yatu.button type="submit">{{ __('Upload and preview chunks') }}</x-yatu.button>
            </form>
        </div>

        @if ($upload !== null)
            <section id="rag-upload-results" aria-labelledby="rag-upload-results-title" class="min-w-0 space-y-4 rounded-2xl border border-divider bg-surface p-5 [overflow-wrap:anywhere] sm:p-7">
                <header class="space-y-1">
                    <h2 id="rag-upload-results-title" class="text-xl font-bold">{{ __('Chunk preview') }}</h2>
                    <p class="text-sm font-semibold text-secondary">{{ __('Not searchable') }}</p>
                </header>

                <dl class="grid grid-cols-1 gap-3 rounded-xl bg-canvas p-4 text-sm sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <dt class="text-secondary">{{ __('File name') }}</dt>
                        <dd class="font-semibold"><bdi>{{ $upload['name'] }}</bdi></dd>
                    </div>
                    <div>
                        <dt class="text-secondary">{{ __('Version') }}</dt>
                        <dd class="font-semibold tabular-nums">{{ $upload['version'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-secondary">{{ __('Size in bytes') }}</dt>
                        <dd class="font-semibold tabular-nums">{{ $upload['size'] }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-secondary">{{ __('SHA-256 checksum') }}</dt>
                        <dd class="font-mono"><bdi>{{ $upload['checksum'] }}</bdi></dd>
                    </div>
                </dl>

                <ol role="list" class="space-y-3">
                    @foreach ($upload['chunks'] as $chunk)
                        <li class="rounded-lg border border-divider bg-surface p-3">
                            <p class="flex flex-wrap gap-x-3 text-sm font-semibold">
                                <span>{{ __('Chunk :ordinal', ['ordinal' => $chunk['ordinal']]) }}</span>
                                <span class="text-secondary">{{ __('Words :start-:end', ['start' => $chunk['start'], 'end' => $chunk['end']]) }}</span>
                            </p>
                            <p dir="auto" class="mt-1 whitespace-pre-wrap text-content">{{ $chunk['text'] }}</p>
                        </li>
                    @endforeach
                </ol>
            </section>
        @endif
    </div>
</x-yatu.app-shell>
