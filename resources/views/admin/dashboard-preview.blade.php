<x-yatu.app-shell :title="$template['name']">
    <div class="mx-auto max-w-6xl space-y-6">
        <a class="inline-flex min-h-11 items-center font-semibold text-primary-hover underline underline-offset-4" href="{{ $backUrl }}">{{ __('Back to templates') }}</a>
        @if (session('status'))
            <p role="status" class="rounded-lg border border-divider bg-surface p-4">{{ session('status') }}</p>
        @endif
        <header class="rounded-2xl border border-divider bg-surface p-5 sm:p-7">
            <p class="mb-2 font-mono text-xs font-semibold tracking-wider text-primary-hover uppercase">{{ __('Demo Data') }} · {{ $preview ? __('Read-only preview') : __('Dashboard') }}</p>
            <h1 class="break-words text-2xl font-bold tracking-tight sm:text-3xl">{{ $template['name'] }}</h1>
            <p class="mt-2 text-secondary">{{ $template['description'] }}</p>
        </header>

        @if ($template['slug'] === 'rag-llm')
            <dl class="grid gap-3 sm:grid-cols-3">
                @foreach ([__('Documents') => $data['documents']->count(), __('Ready documents') => $data['readyCount'], __('Indexed excerpts') => $data['chunkCount']] as $label => $value)
                    <div class="rounded-xl border border-divider bg-surface p-5"><dt class="text-secondary">{{ $label }}</dt><dd class="mt-1 text-2xl font-bold tabular-nums">{{ $value }}</dd></div>
                @endforeach
            </dl>
            <section id="documents" aria-labelledby="documents-title" class="space-y-3 rounded-xl border border-divider bg-surface p-5">
                <h2 id="documents-title" class="text-lg font-bold">{{ __('Documents') }}</h2>
                <p class="text-secondary">{{ __('Inspect source excerpts from your account. No external model or index service is contacted.') }}</p>
                @forelse ($data['documents'] as $document)
                    <details class="rounded-lg border border-divider p-3 open:bg-canvas">
                        <summary class="min-h-10 cursor-pointer break-words py-2 font-semibold">{{ $document->filename }} · {{ ucfirst($document->status) }}</summary>
                        <p class="mb-3 text-sm text-secondary">{{ __('Collection') }}: {{ $document->collection_key }} · {{ __('Version') }} {{ $document->version }} · {{ $document->chunk_size }} {{ __('words per excerpt') }}, {{ $document->chunk_overlap }} {{ __('overlap') }}</p>
                        <ol class="space-y-3">
                            @forelse ($data['chunks']->get($document->id, []) as $chunk)
                                <li class="rounded-lg border border-divider bg-surface p-3">
                                    <p class="text-sm font-semibold text-primary-hover">{{ __('Source') }} {{ $chunk->ordinal }} · {{ __('Words') }} {{ $chunk->start_word }}–{{ $chunk->end_word }}</p>
                                    <blockquote class="mt-1 break-words text-secondary">{{ $chunk->body }}</blockquote>
                                </li>
                            @empty
                                <li class="text-secondary">{{ __('No indexed source is available for this document.') }}</li>
                            @endforelse
                        </ol>
                    </details>
                @empty
                    <p class="rounded-lg bg-canvas p-4 text-secondary">{{ __('No demo documents have been loaded for this account.') }}</p>
                @endforelse
            </section>
        @else
            @php($money = static fn ($value) => 'Rp'.number_format($value, 0, ',', '.'))
            <dl class="grid gap-3 sm:grid-cols-3">
                @foreach ([__('Net goods revenue') => $money($data['netGoods']), __('Net cash') => $money($data['netCash']), __('Paid orders') => $data['orders']->count()] as $label => $value)
                    <div class="rounded-xl border border-divider bg-surface p-5"><dt class="text-secondary">{{ $label }}</dt><dd class="mt-1 text-2xl font-bold tabular-nums">{{ $value }}</dd></div>
                @endforeach
            </dl>
            <section id="orders" aria-labelledby="orders-title" class="space-y-3 rounded-xl border border-divider bg-surface p-5">
                <h2 id="orders-title" class="text-lg font-bold">{{ __('Orders') }}</h2>
                <p class="text-secondary">{{ __('Paid-order cohort: 1 June 2026 (Asia/Jakarta), IDR. Transactions are synthetic.') }}</p>
                @forelse ($data['orders'] as $order)
                    <details class="rounded-lg border border-divider p-3 open:bg-canvas">
                        <summary class="min-h-10 cursor-pointer py-2 font-semibold">{{ $order->order_number }} · {{ $order->payments->pluck('invoice_number')->implode(', ') }} · {{ __('Refund') }} {{ $money($order->refund) }}</summary>
                        <dl class="mt-3 grid grid-cols-[1fr_auto] gap-x-4 gap-y-1 text-sm tabular-nums">
                            @foreach ([__('Goods subtotal') => $order->gross, __('Discount') => $order->discount, __('Tax') => $order->tax, __('Shipping') => $order->shipping_amount, __('Total due') => $order->gross - $order->discount + $order->tax + $order->shipping_amount, __('Refund') => $order->refund] as $label => $amount)
                                <dt>{{ $label }}</dt><dd class="text-end">{{ $money($amount) }}</dd>
                            @endforeach
                        </dl>
                        <ul class="mt-2 space-y-1 text-sm text-secondary">
                            @foreach ($order->items as $item)
                                <li>{{ $item->sku }} · {{ $item->quantity }} × {{ $money($item->unit_price) }}</li>
                            @endforeach
                        </ul>
                    </details>
                @empty
                    <p class="rounded-lg bg-canvas p-4 text-secondary">{{ __('The demo store has no orders for this cohort.') }}</p>
                @endforelse
            </section>
            <section id="inventory" aria-labelledby="inventory-title" class="space-y-3 rounded-xl border border-divider bg-surface p-5">
                <h2 id="inventory-title" class="text-lg font-bold">{{ __('Inventory') }}</h2>
                <ul class="divide-y divide-divider">
                    @forelse ($data['products'] as $product)
                        <li class="flex flex-wrap items-baseline justify-between gap-x-5 gap-y-1 py-3"><span><strong>{{ $product->sku }}</strong> · {{ $product->name }}</span><span class="text-secondary tabular-nums">{{ $product->opening_stock }} → {{ $product->stock }}</span></li>
                    @empty
                        <li class="text-secondary">{{ __('No demo inventory is available.') }}</li>
                    @endforelse
                </ul>
            </section>
        @endif
    </div>
</x-yatu.app-shell>
