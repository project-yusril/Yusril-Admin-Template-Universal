<?php

namespace App\Modules\Demo;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

final class DeepLearningPreview
{
    public const LAST_EPOCH = 3;

    public static function data(array $query): array
    {
        $range = ['integer', 'min:1', 'max:'.self::LAST_EPOCH];
        $filters = Validator::make(
            [...$query, 'epoch_from' => $query['epoch_from'] ?? 1, 'epoch_to' => $query['epoch_to'] ?? self::LAST_EPOCH],
            [
                'epoch_from' => $range,
                'epoch_to' => [...$range, 'gte:epoch_from'],
                'run' => ['nullable', 'string', Rule::in(['DL-A', 'DL-B'])],
                'checkpoint_run' => ['required_with:checkpoint_epoch', 'nullable', 'string', Rule::in(['DL-A', 'DL-B'])],
                'checkpoint_epoch' => ['required_with:checkpoint_run', 'nullable', ...$range],
            ],
        )->validate();

        $first = (int) $filters['epoch_from'];
        $last = (int) $filters['epoch_to'];
        $epochRange = range($first, $last);
        $selectedRun = $filters['run'] ?? null;
        $dataset = DB::table('demo_learning_datasets')->where([
            'demo_batch' => DemoSeeder::BATCH, 'dataset_key' => 'bentuk', 'version' => 1,
        ])->first();
        $runs = $dataset ? DB::table('demo_learning_runs')->where('dataset_id', $dataset->id)->orderBy('run_key')->get()->keyBy('run_key') : collect();
        $runKeys = $runs->keys();
        if ($selectedRun !== null) {
            $runs = $runs->only($selectedRun);
        }

        $epochs = DB::table('demo_learning_epochs')->whereIn('run_id', $runs->pluck('id'))
            ->whereBetween('epoch', [$first, $last])->orderBy('epoch')->get()->groupBy('run_id');
        foreach ($runs as $run) {
            $run->epochs = $epochs->get($run->id, collect())->keyBy('epoch');
        }
        $points = $epochs->flatten(1);
        $lossMax = max(1, (int) ceil($points->max(fn (object $epoch) => max($epoch->train_loss, $epoch->validation_loss)) ?? 0));
        $rateMax = max(0.01, (float) $points->max('learning_rate'));

        $checkpoint = null;
        if (isset($filters['checkpoint_run'], $filters['checkpoint_epoch'])) {
            $run = $runs->get($filters['checkpoint_run']);
            $epoch = $run?->epochs->get((int) $filters['checkpoint_epoch']);
            abort_unless($epoch?->checkpoint_code !== null, 404);

            $tp = $epoch->true_positives;
            $denominator = 2 * $tp + $epoch->false_positives + $epoch->false_negatives;
            $checkpoint = ['run' => $run->run_key, 'code' => $epoch->checkpoint_code, 'epoch' => $epoch, 'f1' => $denominator > 0 ? 2 * $tp / $denominator : null];
        }

        return compact('dataset', 'runs', 'runKeys', 'selectedRun', 'epochRange', 'first', 'last', 'lossMax', 'rateMax', 'checkpoint');
    }
}
