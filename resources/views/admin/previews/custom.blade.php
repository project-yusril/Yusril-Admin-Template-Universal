@php
    $catalog = $data['catalog'];
    $conflict = ! $preview && ($data['conflict'] ?? false);
    $draft = $conflict ? ($data['submittedLayout'] ?? null) : null;
    $widgets = array_values(array_filter(
        ($draft ?? $data['layout'])['widgets'],
        static fn (array $widget): bool => array_key_exists($widget['type'], $catalog),
    ));
    $grid = 'grid grid-cols-1 gap-3 sm:grid-cols-6 lg:grid-cols-12';
    $card = 'min-w-0 rounded-xl border border-divider bg-surface p-3 [overflow-wrap:anywhere] sm:col-span-[var(--widget-tablet-width)] lg:col-span-[var(--widget-width)]';
    $field = 'min-h-11 max-w-full rounded-lg border border-divider bg-surface px-3';
@endphp

@if ($preview || $conflict)
    <section id="layout" aria-labelledby="custom-widgets-title" class="space-y-4" tabindex="-1">
        @if ($conflict)
            <div role="alert" class="space-y-2 rounded-xl border border-divider bg-surface p-4">
                <p class="font-semibold">{{ __('Your layout changed in another tab or session. Nothing was saved.') }}</p>
                @if ($draft !== null)
                    <p class="text-secondary">{{ __('Your draft is shown below. Copy its JSON before loading the latest layout if you want to keep it.') }}</p>
                @endif
                <a class="inline-flex min-h-11 items-center font-semibold text-primary-hover underline underline-offset-4"
                    href="{{ route('dashboards.show', ['slug' => 'custom', ...\Illuminate\Support\Arr::except($context, ['preview'])]) }}">{{ __('Load latest layout') }}</a>
            </div>
        @endif

        <h2 id="custom-widgets-title" class="text-lg font-bold">{{ $draft === null ? __('Dashboard widgets') : __('Your unsaved draft') }}</h2>
        <ul role="list" class="{{ $grid }}">
            @forelse ($widgets as $widget)
                @php
                    $metric = $catalog[$widget['type']];
                @endphp
                <li class="{{ $card }}" style="--widget-width: {{ $widget['w'] }}; --widget-tablet-width: {{ min(6, $widget['w']) }}">
                    <dl>
                        <dt class="text-sm font-semibold text-secondary">{{ $metric['label'] }}</dt>
                        <dd class="mt-1 text-xl font-bold tabular-nums">{{ $metric['value'] }}</dd>
                        <dd class="mt-1 text-sm text-secondary">{{ $metric['description'] }}</dd>
                    </dl>
                </li>
            @empty
                <li class="col-span-full rounded-lg border border-divider bg-surface p-4 text-secondary">{{ __('No widgets in this layout.') }}</li>
            @endforelse
        </ul>

        @if ($preview)
            <a class="inline-flex min-h-11 items-center font-semibold text-primary-hover underline underline-offset-4"
                href="{{ route('dashboards.show', ['slug' => 'custom', ...\Illuminate\Support\Arr::except($context, ['preview'])]) }}#layout">{{ __('Open layout editor') }}</a>
        @endif
        @if ($draft !== null)
            <div class="min-w-0 space-y-2 rounded-xl border border-divider bg-surface p-4">
                <h3 class="font-semibold">{{ __('Draft layout JSON') }}</h3>
                <pre class="whitespace-pre-wrap [overflow-wrap:anywhere] text-sm">{{ json_encode(['schemaVersion' => 1, 'widgets' => $widgets], JSON_PRETTY_PRINT | JSON_INVALID_UTF8_SUBSTITUTE) }}</pre>
            </div>
        @endif
    </section>
@else
    @php
        $writeUrl = route('dashboards.custom.layout');
        $importText = old('action') === 'import' && is_string(old('layout')) ? old('layout') : '';
    @endphp

    @if ($errors->any())
        <div role="alert" class="rounded-xl border border-divider bg-surface p-4">
            <p class="font-semibold">{{ __('The layout could not be saved.') }}</p>
            <ul class="mt-2 list-disc space-y-1 ps-5 [overflow-wrap:anywhere] text-sm text-secondary">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="space-y-6" x-data="{
        widgets: {{ \Illuminate\Support\Js::from($widgets) }},
        catalog: {{ \Illuminate\Support\Js::from($catalog) }},
        type: {{ \Illuminate\Support\Js::from(array_key_first($catalog) ?? '') }},
        serial: 0,
        confirmReset: false,
        movedTo: null,
        get layoutJson() {
            return JSON.stringify({ schemaVersion: 1, widgets: this.widgets });
        },
        insertWidget(index, type, w) {
            if (this.widgets.length >= 12 || !Object.hasOwn(this.catalog, type)) return;
            let instance;
            do {
                instance = 'widget-' + ++this.serial;
            } while (this.widgets.some(widget => widget.instance === instance));
            this.widgets.splice(index, 0, { instance, type, w });
            this.$nextTick(() => this.focusWidth(instance));
        },
        moveWidget(index, step, button) {
            const to = index + step;
            if (to < 0 || to >= this.widgets.length) return;
            const [widget] = this.widgets.splice(index, 1);
            this.widgets.splice(to, 0, widget);
            this.movedTo = to + 1;
            this.$nextTick(() => (button.disabled ? button.parentElement.querySelector('[data-move-widget]:not(:disabled)') : button)?.focus());
        },
        removeWidget(index) {
            this.widgets.splice(index, 1);
            const next = this.widgets[index] ?? this.widgets[index - 1];
            this.$nextTick(() => next ? this.focusWidth(next.instance) : this.$refs.widgetType?.focus());
        },
        focusWidth(instance) {
            document.getElementById('custom-width-' + instance)?.focus();
        },
    }">
        @if (session()->has('custom_layout_saved'))
            <span hidden x-init="$nextTick(() => $dispatch('yatu:layout-saved', { revision: {{ (int) session('custom_layout_saved') }} }))"></span>
        @endif

        <section id="layout" aria-labelledby="custom-arrange-title" class="space-y-4 rounded-xl border border-divider bg-surface p-4 sm:p-5" tabindex="-1" x-cloak>
            <div>
                <h2 id="custom-arrange-title" class="text-lg font-bold">{{ __('Arrange widgets') }}</h2>
                <p class="mt-1 text-sm text-secondary">{{ __('Add up to 12 widgets. Changes are not applied until you save the layout.') }}</p>
            </div>

            <form method="POST" action="{{ $writeUrl }}" class="space-y-4">
                @csrf
                @include('admin.previews.context')
                <input type="hidden" name="expected_revision" value="{{ $data['revision'] }}">
                <input type="hidden" name="layout" x-bind:value="layoutJson">

                @if ($catalog !== [])
                    <div class="flex flex-wrap items-end gap-3">
                        <label class="flex min-w-0 flex-col gap-1 text-sm font-semibold">
                            {{ __('Widget type') }}
                            <select x-ref="widgetType" x-model="type" class="{{ $field }} font-normal">
                                @foreach ($catalog as $key => $metric)
                                    <option value="{{ $key }}">{{ $metric['label'] }}</option>
                                @endforeach
                            </select>
                        </label>
                        <x-yatu.button variant="outline" x-bind:disabled="widgets.length >= 12" x-on:click="insertWidget(widgets.length, type, 4)">{{ __('Add widget') }}</x-yatu.button>
                    </div>
                @else
                    <p class="text-sm text-secondary">{{ __('No widget types are available to this account.') }}</p>
                @endif

                <p role="status" class="text-sm text-secondary"><span x-text="widgets.length"></span> / 12 {{ __('widgets') }}</p>
                <p role="status" class="sr-only"><span x-show="movedTo !== null">{{ __('Widget moved to position') }} <span x-text="movedTo"></span></span></p>
                <ol role="list" class="space-y-2">
                    <template x-for="(widget, index) in widgets" x-bind:key="widget.instance">
                        <li class="flex flex-wrap items-end justify-between gap-3 rounded-lg border border-divider bg-canvas p-3">
                            <div class="flex min-w-0 flex-wrap items-end gap-3">
                                <p class="min-w-0 self-center font-semibold [overflow-wrap:anywhere]"><span x-text="index + 1"></span>. <span x-text="catalog[widget.type].label"></span></p>
                                <div class="flex flex-col gap-1 text-sm font-semibold">
                                    <label x-bind:for="'custom-width-' + widget.instance">{{ __('Widget width') }}</label>
                                    <select x-bind:id="'custom-width-' + widget.instance" x-model.number="widget.w" aria-label="{{ __('Widget width') }}" class="{{ $field }} font-normal">
                                        @for ($width = 1; $width <= 12; $width++)
                                            <option value="{{ $width }}">{{ $width }}</option>
                                        @endfor
                                    </select>
                                </div>
                            </div>
                            <div class="flex min-w-0 flex-wrap gap-2">
                                <x-yatu.button variant="outline" data-move-widget x-bind:disabled="index === 0" x-on:click="moveWidget(index, -1, $el)">{{ __('Move widget up') }}</x-yatu.button>
                                <x-yatu.button variant="outline" data-move-widget x-bind:disabled="index === widgets.length - 1" x-on:click="moveWidget(index, 1, $el)">{{ __('Move widget down') }}</x-yatu.button>
                                <x-yatu.button variant="outline" x-bind:disabled="widgets.length >= 12" x-on:click="insertWidget(index + 1, widget.type, widget.w)">{{ __('Duplicate widget') }}</x-yatu.button>
                                <x-yatu.button variant="ghost" x-on:click="removeWidget(index)">{{ __('Remove widget') }}</x-yatu.button>
                            </div>
                        </li>
                    </template>
                </ol>

                <div class="flex flex-wrap gap-2">
                    <x-yatu.button type="submit" name="action" value="save">{{ __('Save layout') }}</x-yatu.button>
                    <x-yatu.button variant="outline" x-ref="resetToggle" aria-controls="custom-reset" x-bind:aria-expanded="confirmReset.toString()"
                        x-on:click="confirmReset = !confirmReset; if (confirmReset) $nextTick(() => $refs.cancelReset.focus())">{{ __('Reset layout') }}</x-yatu.button>
                </div>
            </form>

            <form id="custom-reset" method="POST" action="{{ $writeUrl }}" x-show="confirmReset" class="space-y-3 rounded-lg border border-divider bg-canvas p-3">
                @csrf
                @include('admin.previews.context')
                <input type="hidden" name="expected_revision" value="{{ $data['revision'] }}">
                <input type="hidden" name="layout" x-bind:value="layoutJson">
                <input type="hidden" name="confirm_reset" value="1">
                <p class="text-sm text-secondary">{{ __('Resetting will replace your saved layout with the default and discard unsaved changes.') }}</p>
                <div class="flex flex-wrap gap-2">
                    <x-yatu.button variant="outline" x-ref="cancelReset" x-on:click="confirmReset = false; $refs.resetToggle.focus()">{{ __('Cancel') }}</x-yatu.button>
                    <x-yatu.button type="submit" name="action" value="reset">{{ __('Confirm reset') }}</x-yatu.button>
                </div>
            </form>
        </section>

        <section aria-labelledby="custom-draft-title" class="space-y-3" x-cloak>
            <h2 id="custom-draft-title" class="text-lg font-bold">{{ __('Layout preview') }}</h2>
            <ul role="list" class="{{ $grid }}">
                <template x-for="widget in widgets" x-bind:key="widget.instance">
                    <li class="{{ $card }}" x-bind:style="{ '--widget-width': widget.w, '--widget-tablet-width': Math.min(6, widget.w) }">
                        <dl>
                            <dt class="text-sm font-semibold text-secondary" x-text="catalog[widget.type].label"></dt>
                            <dd class="mt-1 text-xl font-bold tabular-nums" x-text="catalog[widget.type].value"></dd>
                            <dd class="mt-1 text-sm text-secondary" x-text="catalog[widget.type].description"></dd>
                        </dl>
                    </li>
                </template>
                <li x-show="widgets.length === 0" class="col-span-full rounded-lg border border-divider bg-surface p-4 text-secondary">{{ __('No widgets in this layout.') }}</li>
            </ul>
        </section>
    </div>

    <section aria-labelledby="custom-import-title" class="space-y-3 rounded-xl border border-divider bg-surface p-4 sm:p-5">
        <h2 id="custom-import-title" class="text-lg font-bold">{{ __('Import layout') }}</h2>
        <p id="custom-import-help" class="text-sm text-secondary">{{ __('Paste layout JSON to replace the saved layout. Only widgets available to your account can be imported.') }}</p>
        <form method="POST" action="{{ $writeUrl }}" class="space-y-3">
            @csrf
            @include('admin.previews.context')
            <input type="hidden" name="expected_revision" value="{{ $data['revision'] }}">
            <label for="custom-layout-json" class="block text-sm font-semibold">{{ __('Layout JSON') }}</label>
            <textarea id="custom-layout-json" name="layout" rows="5" required aria-describedby="custom-import-help"
                class="block w-full min-w-0 rounded-lg border border-divider bg-surface p-3 font-mono text-sm">{{ $importText }}</textarea>
            <x-yatu.button type="submit" variant="outline" name="action" value="import">{{ __('Import layout') }}</x-yatu.button>
        </form>
    </section>
@endif
