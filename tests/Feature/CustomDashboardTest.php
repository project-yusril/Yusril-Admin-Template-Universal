<?php

use App\Models\User;
use App\Modules\Demo\DemoSeeder;
use Database\Seeders\YatuRolesSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;

uses(DatabaseTransactions::class);

beforeEach(function () {
    $this->withoutVite()->seed(YatuRolesSeeder::class);
});

function customDashboardWrite(int $revision, array $widgets, string $action = 'save'): array
{
    return [
        'expected_revision' => $revision,
        'action' => $action,
        'layout' => json_encode(['schemaVersion' => 1, 'widgets' => $widgets], JSON_THROW_ON_ERROR),
    ];
}

it('requires authentication and an enabled, permitted custom dashboard', function () {
    $preview = route('dashboards.show', ['slug' => 'custom', 'preview' => 1]);
    $write = route('dashboards.custom.layout');
    $payload = customDashboardWrite(0, []);

    $this->get($preview)->assertRedirect(route('login'));
    $this->postJson($write, $payload)->assertUnauthorized();

    $limited = User::factory()->create()->givePermissionTo('dashboards.rag-llm.view');
    $viewer = User::factory()->create()->assignRole('Viewer');
    $this->actingAs($limited)->get($preview)->assertNotFound();
    $this->postJson($write, $payload)->assertNotFound();
    $this->get(route('dashboard.templates.index'))->assertOk()->assertDontSeeText('Custom Dashboard');

    $this->actingAs($viewer)->get($preview)->assertOk();
    $this->get(route('dashboard.templates.index'))->assertOk()->assertSee('images/previews/custom.svg');
    config(['dashboards.templates.custom.enabled' => false]);
    $this->get($preview)->assertNotFound();
    $this->postJson($write, $payload)->assertNotFound();

    $templates = config('dashboards.templates');
    unset($templates['custom']);
    config(['dashboards.templates' => $templates]);
    $this->get($preview)->assertNotFound();
    $this->postJson($write, $payload)->assertNotFound();

    foreach ([$limited, $viewer] as $user) {
        $this->assertDatabaseMissing('custom_dashboard_layouts', ['user_id' => $user->id]);
    }
});

it('previews an unsaved layout without writing a layout or preference', function () {
    $user = User::factory()->create()->givePermissionTo(['dashboards.custom.view', 'dashboards.rag-llm.view']);
    $preview = route('dashboards.show', ['slug' => 'custom', 'preview' => 1] + customDashboardWrite(0, []));

    $data = $this->actingAs($user)->get($preview)->assertOk()->assertViewHas('preview', true)->viewData('data');

    expect($data['revision'])->toBe(0)
        ->and($data['layout']['schemaVersion'])->toBe(1)
        ->and(array_is_list($data['layout']['widgets']))->toBeTrue()
        ->and(array_keys($data['catalog']))->toBe(['rag.documents']);
    $this->assertDatabaseMissing('custom_dashboard_layouts', ['user_id' => $user->id]);
    $this->assertDatabaseMissing('user_preferences', ['user_id' => $user->id]);
});

it('reads only this account’s RAG count and does not query denied widget sources', function () {
    config(['yatu.demo_seed_enabled' => true]);
    $owner = User::factory()->create()->givePermissionTo(['dashboards.custom.view', 'dashboards.rag-llm.view']);
    $other = User::factory()->create();
    $this->artisan('yatu:demo:seed', ['--owner' => (string) $owner->id])->assertSuccessful();
    $this->artisan('yatu:demo:seed', ['--owner' => (string) $other->id])->assertSuccessful();

    $connection = DB::connection();
    $connection->flushQueryLog();
    $connection->enableQueryLog();
    try {
        $data = $this->actingAs($owner)->get(route('dashboards.show', 'custom'))->assertOk()->viewData('data');
        $queries = collect($connection->getQueryLog())->pluck('query');
    } finally {
        $connection->disableQueryLog();
        $connection->flushQueryLog();
    }

    expect($data['catalog']['rag.documents']['value'])->toBe(1)
        ->and($queries->contains(fn ($query) => str_contains($query, 'demo_orders') || str_contains($query, 'demo_academic_classes')))->toBeFalse();
    expect(DB::table('demo_documents')->where('demo_batch', DemoSeeder::BATCH)->whereIn('owner_id', [$owner->id, $other->id])->count())->toBe(2);
});

it('uses only the authenticated owner and rejects stale revisions for both missing and existing layouts', function () {
    $owner = User::factory()->create()->assignRole('Viewer');
    $other = User::factory()->create()->assignRole('Viewer');
    $write = route('dashboards.custom.layout');
    $preview = route('dashboards.show', ['slug' => 'custom', 'preview' => 1, 'user_id' => $other->id]);
    $ownerWidgets = [['instance' => 'owner-rag', 'type' => 'rag.documents', 'w' => 4]];
    $otherWidgets = [['instance' => 'other-sales', 'type' => 'commerce.revenue', 'w' => 8]];
    $rows = DB::table('custom_dashboard_layouts');
    $otherRow = $rows->clone()->where('user_id', $other->id);
    $ownerRow = $rows->clone()->where('user_id', $owner->id);

    $this->actingAs($other)->postJson($write, customDashboardWrite(0, $otherWidgets))->assertOk();
    $otherBefore = (array) $otherRow->sole();
    $this->actingAs($owner)->postJson($write, customDashboardWrite(1, $ownerWidgets) + ['user_id' => $other->id])->assertConflict();
    expect($ownerRow->exists())->toBeFalse();

    $this->postJson($write, customDashboardWrite(0, $ownerWidgets) + ['user_id' => $other->id])
        ->assertOk()->assertJsonPath('revision', 1);
    $firstSaved = (array) $ownerRow->sole();
    $this->postJson($write, customDashboardWrite(0, $otherWidgets))->assertConflict();
    expect((array) $ownerRow->sole())->toBe($firstSaved);

    $ownerWidgets[0]['w'] = 6;
    $response = $this->postJson($write, customDashboardWrite(1, $ownerWidgets))->assertOk()->assertJsonPath('revision', 2);
    $layout = ['schemaVersion' => 1, 'widgets' => $ownerWidgets];
    expect($response->json('layout'))->toEqual($layout);
    $ownerBefore = (array) $ownerRow->sole();
    $this->postJson($write, customDashboardWrite(1, $otherWidgets))->assertConflict();
    $data = $this->get($preview)->assertOk()->viewData('data');

    expect($data['revision'])->toBe(2)
        ->and($data['layout'])->toEqual($layout)
        ->and((array) $ownerRow->sole())->toBe($ownerBefore)
        ->and((array) $otherRow->sole())->toBe($otherBefore)
        ->and(json_decode($ownerBefore['widgets'], true, 512, JSON_THROW_ON_ERROR))->toEqual($ownerWidgets);
    $this->assertDatabaseHas('custom_dashboard_layouts', ['user_id' => $owner->id, 'revision' => 2, 'schema_version' => 1]);
});

it('rejects malformed and unsupported layouts without changing the stored row', function () {
    $owner = User::factory()->create()->assignRole('Viewer');
    $write = route('dashboards.custom.layout');
    $widget = ['instance' => 'rag-1', 'type' => 'rag.documents', 'w' => 6];
    $this->actingAs($owner)->postJson($write, customDashboardWrite(0, [$widget]))->assertOk();
    $row = DB::table('custom_dashboard_layouts')->where('user_id', $owner->id);
    $before = (array) $row->sole();
    $layout = ['schemaVersion' => 1, 'widgets' => [$widget]];

    $invalid = [
        'malformed JSON' => '{',
        'non-object layout' => '[]',
        'widget is scalar' => customDashboardWrite(1, ['invalid'])['layout'],
        'unencoded layout' => $layout,
        'unsupported schema' => json_encode([...$layout, 'schemaVersion' => 99], JSON_THROW_ON_ERROR),
        'unknown layout field' => json_encode([...$layout, 'extra' => true], JSON_THROW_ON_ERROR),
        'object instead of widget list' => json_encode([...$layout, 'widgets' => (object) [$widget]], JSON_THROW_ON_ERROR),
        'duplicate instance' => customDashboardWrite(1, [$widget, $widget])['layout'],
        'too many widgets' => customDashboardWrite(1, array_map(fn ($i) => [...$widget, 'instance' => "rag-$i"], range(1, 13)))['layout'],
    ];
    foreach ([
        'unknown type' => ['type' => 'unknown.widget'], 'invalid instance' => ['instance' => 'bad.id'],
        'long instance' => ['instance' => str_repeat('a', 41)], 'zero width' => ['w' => 0], 'wide widget' => ['w' => 13],
        'string width' => ['w' => '6'],
        'x position' => ['x' => 1], 'y position' => ['y' => 1], 'height' => ['h' => 2],
        'array options' => ['options' => []], 'nonempty options' => ['options' => ['sort' => 'asc']], 'unknown field' => ['extra' => true],
    ] as $case => $override) {
        $invalid[$case] = customDashboardWrite(1, [[...$widget, ...$override]])['layout'];
    }

    foreach ($invalid as $case => $value) {
        $response = $this->postJson($write, ['expected_revision' => 1, 'action' => 'import', 'layout' => $value]);
        expect($response->status())->toBe(422, $case)
            ->and((array) $row->sole())->toBe($before, $case);
    }
});

it('hides revoked widgets from the layout and catalog and denies saving them', function () {
    $owner = User::factory()->create()->givePermissionTo(['dashboards.custom.view', 'dashboards.ecommerce.view', 'dashboards.academic.view']);
    $write = route('dashboards.custom.layout');
    $preview = route('dashboards.show', ['slug' => 'custom', 'preview' => 1]);
    $allowed = ['instance' => 'sales', 'type' => 'commerce.revenue', 'w' => 6];
    $revoked = ['instance' => 'classes', 'type' => 'academic.classes', 'w' => 6];

    $this->actingAs($owner)->postJson($write, customDashboardWrite(0, [$allowed, $revoked]))->assertOk();
    $row = DB::table('custom_dashboard_layouts')->where('user_id', $owner->id);
    $before = (array) $row->sole();
    $owner->revokePermissionTo('dashboards.academic.view');

    $data = $this->actingAs($owner->fresh())->get($preview)->assertOk()->viewData('data');
    expect($data['revision'])->toBe(1)
        ->and($data['layout']['widgets'])->toEqual([$allowed])
        ->and(array_keys($data['catalog']))->toBe(['commerce.revenue']);
    $this->postJson($write, customDashboardWrite(1, [$allowed, $revoked]))->assertForbidden();
    expect((array) $row->sole())->toBe($before);
});

it('imports ordered widgets and resets only the layout after explicit confirmation', function () {
    $owner = User::factory()->create()->assignRole('Viewer');
    $other = User::factory()->create()->assignRole('Viewer');
    $write = route('dashboards.custom.layout');
    $preview = route('dashboards.show', ['slug' => 'custom', 'preview' => 1]);
    $preference = DB::table('user_preferences')->where('user_id', $owner->id);
    $preference->insert(['user_id' => $owner->id, 'default_dashboard' => 'ecommerce']);
    $preferenceBefore = (array) $preference->sole();
    $otherRow = DB::table('custom_dashboard_layouts')->where('user_id', $other->id);
    $ownerRow = DB::table('custom_dashboard_layouts')->where('user_id', $owner->id);
    $this->actingAs($other)->postJson($write, customDashboardWrite(0, [['instance' => 'other', 'type' => 'rag.documents', 'w' => 2]]))->assertOk();
    $otherBefore = (array) $otherRow->sole();
    $default = $this->actingAs($owner)->get($preview)->assertOk()->viewData('data')['layout'];
    $widgets = [
        ['instance' => 'A_'.str_repeat('a', 38), 'type' => 'academic.classes', 'w' => 12],
        ['instance' => 'sales-1', 'type' => 'commerce.revenue', 'w' => 1],
    ];

    $import = [[...$widgets[0], 'x' => 0, 'y' => 0, 'h' => 1, 'options' => (object) []], $widgets[1]];
    $response = $this->postJson($write, customDashboardWrite(0, $import, 'import'))->assertOk()->assertJsonPath('revision', 1);
    expect($response->json('layout'))->toEqual(['schemaVersion' => 1, 'widgets' => $widgets])
        ->and((array) $preference->sole())->toBe($preferenceBefore)
        ->and((array) $otherRow->sole())->toBe($otherBefore);

    $imported = (array) $ownerRow->sole();
    $reset = ['expected_revision' => 1, 'action' => 'reset'];
    $this->postJson($write, $reset)->assertUnprocessable();
    expect((array) $ownerRow->sole())->toBe($imported);

    $this->post($write, $reset + ['confirm_reset' => '1', 'user_id' => $other->id])->assertStatus(302);
    $data = $this->get($preview)->assertOk()->viewData('data');
    expect($data['revision'])->toBe(2)
        ->and($data['layout'])->toEqual($default)
        ->and((array) $preference->sole())->toBe($preferenceBefore)
        ->and((array) $otherRow->sole())->toBe($otherBefore);
});
