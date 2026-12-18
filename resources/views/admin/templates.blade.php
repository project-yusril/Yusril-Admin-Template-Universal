@php
    $query = array_filter(
        \Illuminate\Support\Arr::only($filters, ['q', 'category', 'sort', 'view', 'favorites', 'selected']),
        static fn ($value) => $value !== null && $value !== '' && $value !== false,
    );
    $implicit = $selected && ($implicitSelection ?? false);
    if ($implicit) {
        unset($query['selected']);
    }

    $index = static fn (array $changes = []) => route('dashboard.templates.index', array_replace($query, $changes));
    $preview = static fn (string $slug) => route('dashboards.show', ['slug' => $slug, 'preview' => 1, 'return' => $query]);
    $view = $filters['view'] ?? 'grid';
    $category = $filters['category'] ?? '';
    $favoritesOnly = !empty($filters['favorites']);
    $defaultSlug = $defaultDashboard['slug'] ?? 'gallery';
    $defaultName = $defaultDashboard['name'] ?? __('Dashboard Templates');
    $status = session('status');
    $error = session('error');
    $hasError = $error || $errors->any();
    $previewAssets = ['ecommerce', 'rag-llm', 'deep-learning', 'academic', 'custom'];
    $pageAnchors = ['rag-llm' => ['documents', 'source-search'], 'ecommerce' => ['orders', 'inventory'], 'deep-learning' => ['runs'], 'academic' => ['schedule'], 'custom' => ['layout']];
@endphp

<x-yatu.app-shell :title="__('Dashboard Templates')">
    <div @class(['yatu-gallery', 'yatu-gallery--selected' => $selected, 'yatu-gallery--implicit' => $implicit])>
        <div class="yatu-gallery-main">
            <x-yatu.breadcrumb :items="[
                ['label' => __('Dashboard'), 'route' => 'dashboard.overview'],
                ['label' => __('Dashboard Templates')],
            ]" />

            <header class="yatu-gallery-heading">
                <span class="yatu-admin-tile-icon"><x-yatu.icon name="layers" /></span>
                <div>
                    <h1>{{ __('Dashboard Templates') }}</h1>
                    <p>{{ __('Browse dashboards, try a demo, or choose where you land after signing in.') }}</p>
                </div>
            </header>

            <nav class="yatu-gallery-categories" aria-label="{{ __('Template categories') }}">
                <a href="{{ $index(['category' => null]) }}" @if (!$category) aria-current="true" @endif>
                    {{ __('All Templates') }} <span>{{ array_sum(array_column($categories, 'count')) }}</span>
                </a>
                @foreach ($categories as $categorySlug => $entry)
                    <a href="{{ $index(['category' => $categorySlug]) }}"
                        @if ($category === $categorySlug) aria-current="true" @endif>
                        {{ $entry['label'] }} <span>{{ $entry['count'] }}</span>
                    </a>
                @endforeach
            </nav>

            <form action="{{ route('dashboard.templates.index') }}" method="GET" class="yatu-gallery-controls"
                aria-label="{{ __('Filter dashboard templates') }}">
                @foreach (\Illuminate\Support\Arr::except($query, ['q', 'sort']) as $key => $value)
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endforeach
                <label class="yatu-gallery-search">
                    <span class="sr-only">{{ __('Search templates') }}</span>
                    <svg class="yatu-icon" width="18" height="18" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="7" /><path d="m20 20-4-4" />
                    </svg>
                    <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('Search templates...') }}">
                </label>
                <label class="yatu-gallery-sort">
                    <span class="sr-only">{{ __('Sort templates') }}</span>
                    <select name="sort">
                        <option value="featured" @selected(($filters['sort'] ?? 'featured') === 'featured')>{{ __('Featured') }}</option>
                        <option value="name-asc" @selected(($filters['sort'] ?? null) === 'name-asc')>{{ __('Name: A to Z') }}</option>
                        <option value="name-desc" @selected(($filters['sort'] ?? null) === 'name-desc')>{{ __('Name: Z to A') }}</option>
                    </select>
                </label>
                <x-yatu.button variant="outline" size="sm" type="submit">{{ __('Filter') }}</x-yatu.button>
            </form>

            <div class="yatu-gallery-results-bar">
                <h2 id="yatu-gallery-results" tabindex="-1">
                    {{ trans_choice('{0} No templates|{1} :count template|[2,*] :count templates', $templates->count()) }}
                </h2>
                <div class="yatu-gallery-options">
                    <a href="{{ $index(['favorites' => $favoritesOnly ? null : 1]) }}" class="yatu-button yatu-button--outline yatu-button--sm"
                        @if ($favoritesOnly) aria-current="true" @endif>
                        {{ __('Favorites') }}
                    </a>
                    <nav class="yatu-gallery-views" aria-label="{{ __('Template layout') }}">
                        <a href="{{ $index(['view' => 'grid']) }}" title="{{ __('Grid view') }}"
                            aria-label="{{ __('Grid view') }}" @if ($view === 'grid') aria-current="true" @endif>
                            <x-yatu.icon name="layout-dashboard" />
                        </a>
                        <a href="{{ $index(['view' => 'list']) }}" title="{{ __('List view') }}"
                            aria-label="{{ __('List view') }}" @if ($view === 'list') aria-current="true" @endif>
                            <x-yatu.icon name="menu" />
                        </a>
                    </nav>
                </div>
            </div>

            @if (!$confirm && $hasError)
                <div class="yatu-gallery-notice yatu-gallery-notice--error" role="alert">
                    @if ($error)<p>{{ $error }}</p>@endif
                    @foreach ($errors->all() as $message)<p>{{ $message }}</p>@endforeach
                </div>
            @elseif (!$confirm && $status)
                <p class="yatu-gallery-notice yatu-gallery-notice--success" role="status">{{ $status }}</p>
            @endif

            <div class="yatu-gallery-results">
                @if ($templates->isEmpty())
                    <div class="yatu-gallery-empty">
                        <x-yatu.icon name="layers" />
                        <p>{{ $favoritesOnly ? __('No favorites match these filters.') : __('No templates match these filters.') }}</p>
                        <a class="yatu-button yatu-button--outline" href="{{ route('dashboard.templates.index', ['selected' => 'none', 'view' => $view]) }}">
                            {{ __('Clear filters') }}
                        </a>
                    </div>
                @else
                    <ul @class(['yatu-gallery-cards', 'yatu-gallery-cards--list' => $view === 'list'])>
                        @foreach ($templates as $template)
                            @php
                                $slug = $template['slug'];
                                $isSelected = $selected && $selected['slug'] === $slug;
                                $isFavorite = in_array($slug, $favorites, true);
                                $isDefault = $defaultSlug === $slug;
                                $detailUrl = $index(['selected' => $slug]).'#template-'.$slug;
                            @endphp
                            <li @class(['yatu-gallery-card', 'yatu-gallery-card--selected' => $isSelected, 'yatu-gallery-card--implicit' => $isSelected && $implicit])>
                                <div class="yatu-gallery-thumb" aria-hidden="true">
                                    <span><x-yatu.icon name="layout-dashboard" /> {{ $template['name'] }}</span>
                                    @if (in_array($slug, $previewAssets, true))
                                        <img src="{{ asset('images/previews/'.$slug.'.svg') }}" alt="" decoding="async"
                                            x-on:error="$el.hidden = true" x-init="if ($el.complete && !$el.naturalWidth) $el.hidden = true">
                                    @endif
                                </div>

                                <div class="yatu-gallery-card-content">
                                    <div class="yatu-gallery-card-title">
                                        <span class="yatu-gallery-domain-icon" aria-hidden="true">
                                            @if ($template['icon'] === 'shopping-cart')
                                                <svg class="yatu-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <path d="M2 3h2l2.5 12h12L21 7H5" /><circle cx="9" cy="20" r="1" /><circle cx="18" cy="20" r="1" />
                                                </svg>
                                            @elseif ($template['icon'] === 'brain')
                                                <svg class="yatu-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <path d="M12 5a3 3 0 0 0-6 0 4 4 0 0 0-2 7 4 4 0 0 0 3 7 3 3 0 0 0 5 1m0-15a3 3 0 0 1 6 0 4 4 0 0 1 2 7 4 4 0 0 1-3 7 3 3 0 0 1-5 1V5M4 12h3m10 0h3M8 8h4m0 8h4" />
                                                </svg>
                                            @else
                                                <x-yatu.icon :name="in_array($template['icon'], ['layers', 'layout-dashboard', 'shield-check', 'network', 'graduation-cap'], true) ? $template['icon'] : 'layout-dashboard'" />
                                            @endif
                                        </span>
                                        <h3>
                                            <a id="template-{{ $slug }}" href="{{ $detailUrl }}" class="yatu-gallery-select"
                                                @if ($isSelected && !$implicit) aria-current="true" @endif>
                                                {{ $template['name'] }}
                                                @if ($isSelected)
                                                    <span class="yatu-gallery-selected-label">
                                                        <span class="yatu-gallery-check" aria-hidden="true">&#10003;</span> {{ __('Selected') }}
                                                    </span>
                                                @endif
                                            </a>
                                        </h3>
                                        <form action="{{ route('dashboard.templates.favorite', ['slug' => $slug] + $query) }}" method="POST" class="yatu-gallery-favorite">
                                            @csrf
                                            <input type="hidden" name="favorite" value="{{ $isFavorite ? '0' : '1' }}">
                                            <x-yatu.button type="submit" variant="ghost" size="icon"
                                                aria-label="{{ __('Favorite: :name', ['name' => $template['name']]) }}"
                                                title="{{ $isFavorite ? __('Remove from favorites') : __('Add to favorites') }}"
                                                aria-pressed="{{ $isFavorite ? 'true' : 'false' }}">
                                                <svg class="yatu-icon" width="19" height="19" viewBox="0 0 24 24" fill="none"
                                                    stroke="currentColor" stroke-width="1.75" stroke-linejoin="round" aria-hidden="true">
                                                    <path d="m12 3 2.8 5.7 6.3.9-4.6 4.4 1.1 6.3-5.6-3-5.6 3 1.1-6.3L2.9 9.6l6.3-.9L12 3Z" />
                                                </svg>
                                            </x-yatu.button>
                                        </form>
                                    </div>
                                    <p class="yatu-gallery-description">{{ $template['description'] }}</p>
                                    @if ($template['tags'] || $isDefault)
                                        <ul class="yatu-gallery-tags" aria-label="{{ __('Template labels') }}">
                                            @if ($isDefault)<li class="yatu-gallery-current">{{ __('Current start page') }}</li>@endif
                                            @foreach (array_slice($template['tags'], 0, 3) as $tag)<li>{{ $tag }}</li>@endforeach
                                        </ul>
                                    @endif
                                </div>

                                <div class="yatu-gallery-card-actions">
                                    <a class="yatu-button yatu-button--outline yatu-button--sm" href="{{ $preview($slug) }}"
                                        aria-label="{{ __('Preview :name', ['name' => $template['name']]) }}">{{ __('Preview') }}</a>
                                    <a class="yatu-button yatu-button--primary yatu-button--sm" href="{{ $index(['selected' => $slug, 'confirm' => 1]) }}"
                                        aria-label="{{ __('Use Template: :name', ['name' => $template['name']]) }}">{{ __('Use Template') }}</a>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>

        @if ($selected)
            @php
                $slug = $selected['slug'];
                $backToCard = $index(['selected' => 'none']).'#template-'.$slug;
                $selectedUrl = $index(['selected' => $slug]);
                $pages = $selected['pages'];
            @endphp

            <aside class="yatu-gallery-detail" aria-labelledby="yatu-gallery-detail-title"
                @if (!$implicit)
                    x-data
                    @if (!$confirm)
                        x-on:keydown.escape="if (!matchMedia('(min-width: 80rem)').matches) $refs.backToTemplates.click()"
                    @endif
                @endif>
                <div class="yatu-gallery-detail-scroll">
                    @if (!$implicit)
                        <h1 class="yatu-gallery-mobile-title">{{ __('Dashboard Templates') }}</h1>
                    @endif
                    <a class="yatu-gallery-back" href="{{ $backToCard }}" x-ref="backToTemplates">
                        <x-yatu.icon class="yatu-gallery-back-icon" name="chevron-right" /> {{ __('Back to templates') }}
                    </a>
                    <h2 id="yatu-gallery-detail-title" tabindex="-1"
                        @if (!$implicit && !$confirm && !$allPages)
                            x-init="if (!matchMedia('(min-width: 80rem)').matches && !location.hash.startsWith('#yatu-gallery-')) $nextTick(() => $el.focus({ preventScroll: true }))"
                        @endif>
                        {{ $confirm ? __('Review start page change') : __('Template Details') }}
                    </h2>

                    @if ($hasError)
                        <div @class(['yatu-gallery-detail-notice' => !$confirm, 'yatu-gallery-notice', 'yatu-gallery-notice--error']) role="alert"
                            @if ($confirm) tabindex="-1" x-init="$nextTick(() => $el.focus())" @endif>
                            @if ($error)<p>{{ $error }}</p>@endif
                            @foreach ($errors->all() as $message)<p>{{ $message }}</p>@endforeach
                        </div>
                    @elseif ($status)
                        <p @class(['yatu-gallery-detail-notice' => !$confirm, 'yatu-gallery-notice', 'yatu-gallery-notice--success']) role="status">{{ $status }}</p>
                    @endif

                    @if ($confirm)
                        <p>{{ __('Review where you will land after signing in.') }}</p>
                        <dl class="yatu-gallery-change">
                            <div><dt>{{ __('Current start page') }}</dt><dd>{{ $defaultName }}</dd></div>
                            <div><dt>{{ __('New start page') }}</dt><dd>{{ $selected['name'] }}</dd></div>
                        </dl>
                        <p>{{ __('This changes only your start page. Your data, permissions, and enabled modules stay the same.') }}</p>
                    @else
                        <div class="yatu-gallery-thumb yatu-gallery-thumb--detail" aria-hidden="true">
                            <span><x-yatu.icon name="layout-dashboard" /> {{ $selected['name'] }}</span>
                            @if (in_array($slug, $previewAssets, true))
                                <img src="{{ asset('images/previews/'.$slug.'.svg') }}" alt="" decoding="async"
                                    x-on:error="$el.hidden = true" x-init="if ($el.complete && !$el.naturalWidth) $el.hidden = true">
                            @endif
                        </div>

                        <div class="yatu-gallery-detail-summary">
                            <h3>{{ $selected['name'] }}</h3>
                            <p class="yatu-gallery-detail-category">{{ $selected['category_label'] }}</p>
                            <p>{{ $selected['description'] }}</p>
                            <a class="yatu-gallery-text-link" href="{{ $preview($slug) }}">{{ __('Preview dashboard') }}</a>
                        </div>

                        @if ($selected['features'])
                            <section class="yatu-gallery-detail-section" aria-labelledby="yatu-gallery-features">
                                <h3 id="yatu-gallery-features">{{ __('Key Features') }}</h3>
                                <ul class="yatu-gallery-features">
                                    @foreach ($selected['features'] as $feature)
                                        <li><span aria-hidden="true">&#10003;</span> {{ $feature }}</li>
                                    @endforeach
                                </ul>
                            </section>
                        @endif

                        <section class="yatu-gallery-detail-section" aria-labelledby="yatu-gallery-pages">
                            <div class="yatu-gallery-detail-section-title">
                                <h3 id="yatu-gallery-pages" tabindex="-1" @if ($allPages) x-init="$el.focus()" @endif>
                                    {{ __('Included Pages') }} <span>{{ count($pages) }}</span>
                                </h3>
                                @if (count($pages) > 10)
                                    <a class="yatu-gallery-text-link" id="yatu-gallery-page-toggle"
                                        href="{{ $allPages ? $selectedUrl.'#yatu-gallery-page-toggle' : $index(['selected' => $slug, 'pages' => 1]).'#yatu-gallery-pages' }}">
                                        {{ $allPages ? __('Show fewer') : __('View All') }}
                                    </a>
                                @endif
                            </div>
                            @if ($pages)
                                <ul class="yatu-gallery-pages">
                                    @foreach ($allPages ? $pages : array_slice($pages, 0, 10) as $page)
                                        @php($pageSlug = \Illuminate\Support\Str::slug($page))
                                        <li>
                                            @if (in_array($pageSlug, $pageAnchors[$slug] ?? [], true))
                                                <a href="{{ $preview($slug).'#'.$pageSlug }}"><x-yatu.icon name="layers" /> {{ $page }}</a>
                                            @else
                                                <span><x-yatu.icon name="layers" /> {{ $page }}</span>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                <p>{{ __('No included pages are available.') }}</p>
                            @endif
                        </section>

                        @if (!empty($selected['tech_stack']))
                            <section class="yatu-gallery-detail-section" aria-labelledby="yatu-gallery-stack">
                                <h3 id="yatu-gallery-stack">{{ __('Tech Stack') }}</h3>
                                <ul class="yatu-gallery-tags">
                                    @foreach ($selected['tech_stack'] as $technology)<li>{{ $technology }}</li>@endforeach
                                </ul>
                            </section>
                        @endif
                    @endif
                </div>

                <div class="yatu-gallery-detail-footer">
                    @if ($confirm)
                        <form action="{{ route('dashboard.templates.apply', ['slug' => $slug, 'selected' => $slug] + $query) }}" method="POST"
                            x-data="{ submitting: false }" x-on:submit="if (submitting) $event.preventDefault(); else submitting = true"
                            x-on:pageshow.window="submitting = false" x-on:keydown.escape="if (!submitting) $refs.cancelReview.click()">
                            @csrf
                            <input type="hidden" name="expected_default" value="{{ $defaultSlug }}">
                            <a class="yatu-button yatu-button--outline" href="{{ $selectedUrl }}#yatu-gallery-use"
                                x-ref="cancelReview" @if (!$hasError) x-init="$el.focus({ preventScroll: true })" @endif>{{ __('Cancel') }}</a>
                            <x-yatu.button type="submit" x-bind:aria-disabled="submitting ? 'true' : 'false'">{{ __('Apply') }}</x-yatu.button>
                            <p role="status" x-show="submitting" x-cloak>{{ __('Saving your start page...') }}</p>
                        </form>
                    @else
                        <a id="yatu-gallery-use" class="yatu-button yatu-button--primary" href="{{ $index(['selected' => $slug, 'confirm' => 1]) }}">
                            {{ __('Use This Template') }}
                        </a>
                    @endif
                </div>
            </aside>
        @endif
    </div>
</x-yatu.app-shell>
