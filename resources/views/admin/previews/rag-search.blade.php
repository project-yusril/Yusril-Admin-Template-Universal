@php
    $sourceSearchUrl = route('dashboards.show', ['slug' => 'rag-llm']);
    $hasSourceQuery = $ragSearch['query'] !== '';
@endphp

<section id="source-search" aria-labelledby="source-search-title" tabindex="-1" class="min-w-0 space-y-3 rounded-xl border border-divider bg-surface p-5 [overflow-wrap:anywhere]">
    <h2 id="source-search-title" class="text-lg font-bold">{{ __('Search source excerpts') }}</h2>
    <p class="text-sm text-secondary">{{ __('Search ready excerpts in your account by keyword. Document filters below the overview do not narrow this search.') }}</p>

    <form method="GET" action="{{ $sourceSearchUrl }}#source-search" role="search" aria-labelledby="source-search-title" class="yatu-preview-filter flex flex-wrap items-end gap-3">
        @include('admin.previews.context')
        @foreach ($documentFilters as $name => $value)
            @if ($value !== null)
                <input type="hidden" name="{{ $name }}" value="{{ $value }}">
            @endif
        @endforeach

        <div class="min-w-0 grow basis-48">
            <label for="source-query" class="block text-sm font-semibold">{{ __('Source query') }}</label>
            <input id="source-query" type="search" name="source_q" maxlength="160" value="{{ $ragSearch['query'] }}" class="mt-1 rounded-lg border border-divider bg-surface px-3"
                @error('source_q') aria-invalid="true" aria-describedby="source-query-error" @enderror>
        </div>
        <div class="min-w-0 grow basis-36">
            <label for="source-top-k" class="block text-sm font-semibold">{{ __('Top results') }}</label>
            <select id="source-top-k" name="top_k" class="mt-1 rounded-lg border border-divider bg-surface px-3"
                @error('top_k') aria-invalid="true" aria-describedby="source-top-k-error" @enderror>
                @for ($topK = 1; $topK <= 5; $topK++)
                    <option value="{{ $topK }}" @selected($ragSearch['topK'] === $topK)>{{ $topK }}</option>
                @endfor
            </select>
        </div>
        <x-yatu.button type="submit" class="min-h-11">{{ __('Search sources') }}</x-yatu.button>
        @if ($hasSourceQuery)
            <a href="{{ route('dashboards.show', ['slug' => 'rag-llm', ...$context, ...$documentFilters]) }}#source-search" class="inline-flex min-h-11 items-center font-semibold text-primary-hover underline underline-offset-4">{{ __('Clear search') }}</a>
        @endif
    </form>

    @error('source_q')
        <p id="source-query-error" role="alert" class="rounded-lg bg-canvas p-4 text-content">{{ $message }}</p>
    @enderror
    @error('top_k')
        <p id="source-top-k-error" role="alert" class="rounded-lg bg-canvas p-4 text-content">{{ $message }}</p>
    @enderror

    @if ($ragSearch['results']->isNotEmpty())
        <ol class="space-y-3">
            @foreach ($ragSearch['results'] as $result)
                <li class="rounded-lg border border-divider bg-canvas p-3">
                    <h3 class="font-semibold">{{ $result->filename }}</h3>
                    <p class="text-sm text-secondary">
                        {{ __('Collection: :collection', ['collection' => $result->collection_key]) }} &middot;
                        {{ __('Version :version', ['version' => $result->version]) }} &middot;
                        {{ __('Source :ordinal', ['ordinal' => $result->ordinal]) }} &middot;
                        {{ __('Words :start-:end', ['start' => $result->start_word, 'end' => $result->end_word]) }}
                    </p>
                    <blockquote class="mt-2 whitespace-pre-wrap border-s-2 border-divider ps-3 text-secondary">{{ $result->body }}</blockquote>
                    <a href="{{ route('dashboards.rag.source', [
                        'document' => $result->document_id,
                        'version' => $result->version,
                        'ordinal' => $result->ordinal,
                        ...$context,
                        ...$documentFilters,
                        'source_q' => $ragSearch['query'],
                        'top_k' => $ragSearch['topK'],
                    ]) }}" class="mt-1 inline-flex min-h-11 items-center font-semibold text-primary-hover underline underline-offset-4"
                        aria-label="{{ __('Open source: :filename, version :version, source :ordinal, words :start-:end', [
                            'filename' => $result->filename,
                            'version' => $result->version,
                            'ordinal' => $result->ordinal,
                            'start' => $result->start_word,
                            'end' => $result->end_word,
                        ]) }}">{{ __('Open source') }}</a>
                </li>
            @endforeach
        </ol>
    @elseif ($hasSourceQuery)
        <p role="status" class="rounded-lg bg-canvas p-4 text-secondary">{{ __('No matching sources.') }}</p>
    @else
        <p class="text-secondary">{{ __('Enter a query to find matching source excerpts.') }}</p>
    @endif
</section>
