<?php

use App\Models\User;
use Database\Seeders\YatuRolesSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;

uses(DatabaseTransactions::class);

beforeEach(function () {
    $this->withoutVite()->seed(YatuRolesSeeder::class);
});

it('lists Deep Learning only for an eligible account and denies direct access when disabled', function () {
    $viewer = User::factory()->create()->assignRole('Viewer');
    $limited = User::factory()->create()->givePermissionTo('dashboards.ecommerce.view');
    $preview = route('dashboards.show', ['slug' => 'deep-learning', 'preview' => 1]);

    $this->get($preview)->assertRedirect(route('login'));
    $this->actingAs($limited)->get(route('dashboard.templates.index'))->assertOk()->assertDontSee('Deep Learning');
    $this->get($preview)->assertNotFound();
    $this->actingAs($viewer)->get(route('dashboard.templates.index'))->assertOk()
        ->assertSeeText('Deep Learning Dashboard')->assertSee('images/previews/deep-learning.svg');
    $this->get($preview)->assertOk();

    config(['dashboards.templates.deep-learning.enabled' => false]);
    $this->get(route('dashboard.templates.index'))->assertOk()->assertDontSee('Deep Learning');
    $this->get($preview)->assertNotFound();
    $this->post(route('dashboard.templates.apply', 'deep-learning'), ['expected_default' => 'gallery'])->assertNotFound();
});

it('compares the seeded runs within the selected epoch range without turning missing values into zero', function () {
    config(['yatu.demo_seed_enabled' => true]);
    $viewer = User::factory()->create()->assignRole('Viewer');
    foreach (range(1, 2) as $attempt) {
        $this->artisan('yatu:demo:seed', ['--owner' => (string) $viewer->id])->assertSuccessful();
    }
    $this->assertDatabaseCount('demo_learning_datasets', 1);
    $this->assertDatabaseCount('demo_learning_runs', 2);
    $this->assertDatabaseCount('demo_learning_epochs', 5);

    $this->actingAs($viewer)->get(route('dashboards.show', ['slug' => 'deep-learning', 'preview' => 1, 'epoch_from' => 2, 'epoch_to' => 3]))
        ->assertOk()->assertSeeText('Read-only preview')->assertSeeText('bentuk-v1')->assertSeeText('DL-A')->assertSeeText('DL-B')
        ->assertSeeText('Train and validation loss')->assertSeeText('Learning rate')->assertSeeText('Not recorded')
        ->assertDontSee('A-1')->assertViewHas('data', function (array $data): bool {
            $a = $data['runs']->get('DL-A')->epochs;
            $b = $data['runs']->get('DL-B')->epochs;

            return $a->keys()->all() === [2, 3] && $b->keys()->all() === [2]
                && (float) $a[2]->validation_loss === 0.60 && (float) $b[2]->validation_loss === 0.55
                && $a[3]->train_loss !== null && (float) $a[3]->train_loss === 0.0 && $a[3]->validation_loss === null;
        });

    $this->getJson(route('dashboards.show', ['slug' => 'deep-learning', 'epoch_from' => 3, 'epoch_to' => 1]))
        ->assertUnprocessable()->assertJsonValidationErrors('epoch_to');
    $this->getJson(route('dashboards.show', ['slug' => 'deep-learning', 'epoch_from' => 0, 'epoch_to' => 4]))
        ->assertUnprocessable()->assertJsonValidationErrors(['epoch_from', 'epoch_to']);
    $this->from(route('dashboard.templates.index'))->get(route('dashboards.show', [
        'slug' => 'deep-learning', 'preview' => 1, 'epoch_from' => 3, 'epoch_to' => 2,
    ]))->assertRedirectContains('/dashboards/deep-learning?preview=1')
        ->assertRedirectContains('#runs')->assertSessionHasErrors('epoch_to');

    $runId = DB::table('demo_learning_runs')->where('run_key', 'DL-A')->soleValue('id');
    $epoch = DB::table('demo_learning_epochs')->where(['run_id' => $runId, 'epoch' => 1]);
    $epoch->update(['train_loss' => '0.0001', 'learning_rate' => '0.000001']);
    $this->get(route('dashboards.show', 'deep-learning'))->assertOk()->assertSeeText('0.0001')->assertSeeText('0.000001');
    expect(fn () => DB::transaction(fn () => $epoch->update(['train_loss' => 'NaN'])))->toThrow(QueryException::class);
});

it('opens the exact run and epoch checkpoint and keeps the start page unchanged', function () {
    config(['yatu.demo_seed_enabled' => true]);
    $admin = User::factory()->create()->assignRole('Admin');
    $this->artisan('yatu:demo:seed', ['--owner' => (string) $admin->id])->assertSuccessful();
    $this->actingAs($admin)->post(route('dashboard.templates.apply', 'rag-llm'), ['expected_default' => 'gallery'])->assertRedirect();
    $preview = ['slug' => 'deep-learning', 'preview' => 1, 'epoch_from' => 2, 'epoch_to' => 3, 'checkpoint_epoch' => 2];

    $this->get(route('dashboards.show', [...$preview, 'checkpoint_run' => 'DL-A']))
        ->assertOk()->assertSeeText('Checkpoint A-2')->assertSeeText('0.80')
        ->assertViewHas('data', fn (array $data) => $data['checkpoint']['run'] === 'DL-A' && $data['checkpoint']['code'] === 'A-2');
    $this->get(route('dashboards.show', [...$preview, 'checkpoint_run' => 'DL-B']))
        ->assertOk()->assertSeeText('Checkpoint B-2')->assertDontSeeText('Checkpoint A-2');
    $this->get(route('dashboards.show', [...$preview, 'checkpoint_run' => 'DL-B', 'checkpoint_epoch' => 3]))->assertNotFound();
    $this->get(route('dashboards.show', [...$preview, 'checkpoint_run' => 'DL-A', 'checkpoint_epoch' => 1]))->assertNotFound();
    $this->get(route('admin.overview'))->assertRedirect(route('dashboards.show', 'rag-llm'));
    expect(DB::table('audit_logs')->where('actor_id', $admin->id)->where('action', 'dashboard.default_changed')->count())->toBe(1);
});

it('shows an honest empty state if the Deep Learning fixture has not been loaded', function () {
    DB::table('demo_learning_datasets')->where('demo_batch', 'yatu-demo-v1')->delete();

    $this->actingAs(User::factory()->create()->assignRole('Viewer'))->get(route('dashboards.show', 'deep-learning'))
        ->assertOk()->assertSeeText('No synthetic training data has been loaded.')->assertDontSeeText('DL-A');
});
