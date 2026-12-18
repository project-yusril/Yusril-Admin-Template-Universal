@php
    $dataset = $data['dataset'];
    $checkpoint = $data['checkpoint'];
    $previewRoute = static fn (array $query = []) => route('dashboards.show', ['slug' => 'deep-learning', ...$context, ...$query]);
    $rangeQuery = ['run' => $data['selectedRun'], 'epoch_from' => $data['first'], 'epoch_to' => $data['last']];
    $checkpointUrl = static fn ($run, $epoch) => $previewRoute([...$rangeQuery, 'checkpoint_run' => $run, 'checkpoint_epoch' => $epoch]).'#checkpoint';
    $formatMetric = static function ($value, $minimum = 2, $precision = 4) {
        if ($value === null) {
            return __('Not recorded');
        }

        [$whole, $fraction] = explode('.', number_format($value, $precision, '.', ''));

        return $whole.'.'.str_pad(rtrim($fraction, '0'), $minimum, '0');
    };
@endphp

<section id="runs" aria-labelledby="runs-title" class="space-y-4 rounded-xl border border-divider bg-surface p-5 sm:p-7">
    <h2 id="runs-title" class="text-xl font-bold">{{ __('Runs') }}</h2>
    <p class="text-secondary">{{ __('Synthetic experiment records only. No training jobs or GPU telemetry are collected.') }}</p>
    @if (! $dataset || $data['runKeys']->isEmpty())
        <p class="rounded-lg bg-canvas p-4 text-secondary">{{ __('No synthetic training data has been loaded.') }}</p>
    @else
        <dl class="grid gap-2 rounded-lg border border-divider bg-canvas p-4 sm:grid-cols-2">
            <div><dt class="text-sm text-secondary">{{ __('Dataset version') }}</dt><dd class="font-semibold">{{ $dataset->dataset_key }}-v{{ $dataset->version }}</dd></div>
            <div><dt class="text-sm text-secondary">{{ __('Fixed validation split') }}</dt><dd class="font-semibold">{{ $dataset->validation_split }}</dd></div>
        </dl>
        <form method="GET" action="{{ $previewRoute() }}#runs" class="yatu-preview-filter flex flex-wrap items-end gap-3">
            @include('admin.previews.context')
            <label class="min-w-0 grow basis-36 text-sm font-semibold">
                {{ __('Run') }}
                <select name="run" class="mt-1 rounded-lg border border-divider bg-surface px-3 font-normal">
                    <option value="">{{ __('Compare both runs') }}</option>
                    @foreach ($data['runKeys'] as $runKey)
                        <option value="{{ $runKey }}" @selected($data['selectedRun'] === $runKey)>{{ $runKey }}</option>
                    @endforeach
                </select>
            </label>
            @foreach (['epoch_from' => [__('First epoch'), $data['first']], 'epoch_to' => [__('Last epoch'), $data['last']]] as $name => [$label, $selected])
                <label class="min-w-0 grow basis-24 text-sm font-semibold">
                    {{ $label }}
                    <select name="{{ $name }}" class="mt-1 rounded-lg border border-divider bg-surface px-3 font-normal">
                        @for ($epoch = 1; $epoch <= \App\Modules\Demo\DeepLearningPreview::LAST_EPOCH; $epoch++)
                            <option value="{{ $epoch }}" @selected($selected === $epoch)>{{ $epoch }}</option>
                        @endfor
                    </select>
                </label>
            @endforeach
            <x-yatu.button type="submit">{{ __('Apply epoch range') }}</x-yatu.button>
        </form>
        @if ($errors->hasAny(['run', 'epoch_from', 'epoch_to', 'checkpoint_run', 'checkpoint_epoch']))
            <p role="alert" class="rounded-lg bg-canvas p-4 text-content">{{ $errors->first() }}</p>
        @endif
        <h3 class="text-lg font-bold">{{ __('Train and validation loss') }}</h3>
        <p class="text-sm text-secondary">{{ __('Runs share a loss scale; learning rate has its own scale. Missing measurements leave gaps; zero remains a point. Use the table links to open checkpoints with the keyboard.') }}</p>
        <ul aria-label="{{ __('Loss chart legend') }}" class="flex flex-wrap gap-x-5 gap-y-2 text-sm font-semibold">
            <li class="yatu-loss-key yatu-loss-train">{{ __('Train loss') }}</li>
            <li class="yatu-loss-key yatu-loss-validation">{{ __('Validation loss') }}</li>
        </ul>
        <div class="grid gap-4 xl:grid-cols-2">
            @forelse ($data['runs'] as $runKey => $run)
                <article class="min-w-0 space-y-3 rounded-lg border border-divider p-3 sm:p-4" aria-labelledby="run-{{ $runKey }}">
                    <h4 id="run-{{ $runKey }}" class="font-bold">{{ $runKey }} <span class="ml-2 rounded-full bg-canvas px-2 py-1 text-xs font-semibold text-secondary">{{ __(ucfirst($run->status)) }}</span></h4>
                    @include('admin.previews.epoch-chart', ['isRate' => false])
                    <p class="text-xs font-semibold text-secondary">{{ __('Learning rate') }}</p>
                    @include('admin.previews.epoch-chart', ['isRate' => true])
                    <table class="w-full text-start text-xs tabular-nums [overflow-wrap:normal] sm:text-sm">
                        <caption class="sr-only">{{ __('Epoch measurements for :run', ['run' => $runKey]) }}</caption>
                        <thead class="text-secondary">
                            <tr class="border-b border-divider align-bottom">
                                <th scope="col" class="py-2 pr-2 text-start">{{ __('Epoch') }}</th>
                                <th scope="col" class="pr-2 text-start">{{ __('Train loss') }}</th>
                                <th scope="col" class="pr-2 text-start"><span class="sr-only sm:not-sr-only">{{ __('Validation loss') }}</span><span aria-hidden="true" class="sm:hidden">{{ __('Val. loss') }}</span></th>
                                <th scope="col" class="text-start"><span class="sr-only sm:not-sr-only">{{ __('Learning rate') }}</span><span aria-hidden="true" class="sm:hidden">{{ __('Learn. rate') }}</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-divider">
                            @foreach ($data['epochRange'] as $epoch)
                                @php($point = $run->epochs->get($epoch))
                                <tr>
                                    <th scope="row" class="pr-2 text-start">
                                        @if ($point?->checkpoint_code !== null)
                                            <a class="inline-flex min-h-11 items-center gap-1 text-primary-hover underline underline-offset-4" href="{{ $checkpointUrl($runKey, $epoch) }}" aria-label="{{ __('Open checkpoint :checkpoint for :run, epoch :epoch', ['checkpoint' => $point->checkpoint_code, 'run' => $runKey, 'epoch' => $epoch]) }}">{{ $epoch }} <span class="text-xs">{{ $point->checkpoint_code }}</span></a>
                                        @else
                                            <span class="inline-flex min-h-11 items-center">{{ $epoch }}</span>
                                        @endif
                                    </th>
                                    <td class="pr-2">{{ $formatMetric($point?->train_loss) }}</td>
                                    <td class="pr-2">{{ $formatMetric($point?->validation_loss) }}</td>
                                    <td>{{ $formatMetric($point?->learning_rate, 3, 6) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    @if ($run->status === 'failed')
                        <p class="text-sm text-secondary">{{ __('Simulated interruption before epoch 3 was recorded.') }}</p>
                    @endif
                </article>
            @empty
                <p class="text-secondary">{{ __('The selected run is not available.') }}</p>
            @endforelse
        </div>
        <section id="checkpoint" aria-labelledby="checkpoint-title" tabindex="-1" class="space-y-2 rounded-lg border border-divider bg-canvas p-4">
            <h3 id="checkpoint-title" class="font-bold">{{ $checkpoint ? __('Checkpoint :code', ['code' => $checkpoint['code']]) : __('Checkpoint details') }}</h3>
            @if ($checkpoint)
                <p>{{ $dataset->dataset_key }}-v{{ $dataset->version }} · {{ $checkpoint['run'] }} · {{ __('Epoch') }} {{ $checkpoint['epoch']->epoch }}</p>
                <p>{{ __('Synthetic validation F1') }}: <strong>{{ $formatMetric($checkpoint['f1']) }}</strong></p>
                @if ($checkpoint['epoch']->true_positives !== null)
                    <p class="text-sm text-secondary">TP {{ $checkpoint['epoch']->true_positives }} · FP {{ $checkpoint['epoch']->false_positives }} · FN {{ $checkpoint['epoch']->false_negatives }} · {{ $dataset->validation_split }}</p>
                @endif
                <a class="inline-flex min-h-11 items-center font-semibold text-primary-hover underline underline-offset-4" href="{{ $previewRoute($rangeQuery) }}#runs">{{ __('Back to run comparison') }}</a>
            @else
                <p class="text-secondary">{{ __('Select a recorded checkpoint from a chart or its accompanying table.') }}</p>
            @endif
        </section>
    @endif
</section>
