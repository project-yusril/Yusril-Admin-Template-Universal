<?php

use App\Models\User;
use Database\Seeders\YatuRolesSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

uses(DatabaseTransactions::class);

beforeEach(function () {
    $this->withoutVite()->seed(YatuRolesSeeder::class);
});

it('requires sign-in to browse, preview, favorite or apply dashboard templates', function () {
    $target = ['slug' => 'rag-llm'];

    $this->get(route('dashboard.templates.index'))->assertRedirect(route('login'));
    $this->get(route('dashboards.show', $target + ['preview' => 1]))->assertRedirect(route('login'));
    $this->post(route('dashboard.templates.favorite', $target), ['favorite' => 1])->assertRedirect(route('login'));
    $this->post(route('dashboard.templates.apply', $target), ['expected_default' => 'gallery'])->assertRedirect(route('login'));
});

it('orders the available dashboard cards and restores the gallery view from the URL', function (string $sort, string $view, array $slugs) {
    $viewer = User::factory()->create()->assignRole('Viewer');

    $this->actingAs($viewer)->get(route('dashboard.templates.index', ['sort' => $sort, 'view' => $view]))
        ->assertOk()
        ->assertViewHas('templates', fn (Collection $templates) => $templates->pluck('slug')->all() === $slugs)
        ->assertViewHas('filters', fn (array $filters) => $filters['sort'] === $sort && $filters['view'] === $view);
})->with([
    'featured grid' => ['featured', 'grid', ['ecommerce', 'rag-llm', 'deep-learning', 'academic', 'custom']],
    'ascending list' => ['name-asc', 'list', ['academic', 'custom', 'deep-learning', 'ecommerce', 'rag-llm']],
    'descending list' => ['name-desc', 'list', ['rag-llm', 'ecommerce', 'deep-learning', 'custom', 'academic']],
]);

it('restores an allowed selection, confirmation and included pages without saving a default', function () {
    $admin = User::factory()->create()->assignRole('Admin');

    $this->actingAs($admin)->get(route('dashboard.templates.index', [
        'category' => 'ai-data',
        'selected' => 'rag-llm',
        'confirm' => 1,
        'pages' => 1,
    ]))->assertOk()
        ->assertViewHas('templates', fn (Collection $templates) => $templates->pluck('slug')->all() === ['rag-llm', 'deep-learning'])
        ->assertViewHas('selected', fn (?array $selected) => ($selected['slug'] ?? null) === 'rag-llm')
        ->assertViewHas('filters', fn (array $filters) => $filters['category'] === 'ai-data' && $filters['selected'] === 'rag-llm')
        ->assertViewHas('confirm', true)->assertViewHas('allPages', true);

    $this->get(route('dashboard.templates.index', ['category' => 'business', 'selected' => 'rag-llm']))
        ->assertOk()
        ->assertViewHas('templates', fn (Collection $templates) => $templates->pluck('slug')->all() === ['ecommerce'])
        ->assertViewHas('selected', fn (?array $selected) => $selected === null);

    $this->assertDatabaseMissing('user_preferences', ['user_id' => $admin->id]);
    $this->assertDatabaseMissing('audit_logs', ['actor_id' => $admin->id, 'action' => 'dashboard.default_changed']);
});

it('searches the available cards and returns an empty result without stale selection', function () {
    $viewer = User::factory()->create()->assignRole('Viewer');

    $this->actingAs($viewer)->get(route('dashboard.templates.index', ['q' => '  rAg  ']))
        ->assertOk()
        ->assertViewHas('templates', fn (Collection $templates) => $templates->pluck('slug')->all() === ['rag-llm']);

    $this->get(route('dashboard.templates.index', ['q' => 'no-matching-dashboard', 'selected' => 'rag-llm']))
        ->assertOk()
        ->assertViewHas('templates', fn (Collection $templates) => $templates->isEmpty())
        ->assertViewHas('selected', fn (?array $selected) => $selected === null);
});

it('does not list or resolve a selected dashboard without permission or when disabled', function (bool $disabled) {
    $viewer = User::factory()->create();

    if ($disabled) {
        $viewer->assignRole('Viewer');
        config(['dashboards.templates.rag-llm.enabled' => false]);
    } else {
        $viewer->givePermissionTo('dashboards.ecommerce.view');
    }

    $this->actingAs($viewer)->get(route('dashboard.templates.index', ['selected' => 'rag-llm', 'confirm' => 1, 'pages' => 1]))
        ->assertOk()
        ->assertViewHas('templates', fn (Collection $templates) => $templates->pluck('slug')->all() === ($disabled ? ['ecommerce', 'deep-learning', 'academic', 'custom'] : ['ecommerce']))
        ->assertViewHas('selected', fn (?array $selected) => $selected === null)
        ->assertViewHas('filters', fn (array $filters) => $filters['selected'] === 'none')
        ->assertViewHas('confirm', false)->assertViewHas('allPages', false)
        ->assertDontSee('RAG / LLM');

    $target = ['slug' => 'rag-llm'];
    $this->get(route('dashboards.show', $target + ['preview' => 1]))->assertNotFound();
    $this->post(route('dashboard.templates.favorite', $target), ['favorite' => 1])->assertNotFound();
    $this->post(route('dashboard.templates.apply', $target), ['expected_default' => 'gallery'])->assertNotFound();

    $this->assertDatabaseMissing('user_favorites', ['user_id' => $viewer->id]);
    $this->assertDatabaseMissing('user_preferences', ['user_id' => $viewer->id]);
    $this->assertDatabaseMissing('audit_logs', ['actor_id' => $viewer->id, 'action' => 'dashboard.default_changed']);
})->with([
    'without permission' => [false],
    'disabled in configuration' => [true],
]);

it('sets and removes favorites idempotently for the signed-in account only', function () {
    $admin = User::factory()->create()->assignRole('Admin');
    $viewer = User::factory()->create()->assignRole('Viewer');
    $favorite = route('dashboard.templates.favorite', ['slug' => 'rag-llm']);
    $favorites = route('dashboard.templates.index', ['favorites' => 1]);
    $adminFavorites = DB::table('user_favorites')->where('user_id', $admin->id);
    $viewerFavorites = DB::table('user_favorites')->where('user_id', $viewer->id);

    $this->actingAs($admin)->post($favorite, ['favorite' => 1])->assertRedirect();
    $this->post($favorite, ['favorite' => 1])->assertRedirect();
    expect($adminFavorites->pluck('resource_key')->all())->toBe(['rag-llm']);

    $this->actingAs($viewer)->get($favorites)->assertOk()
        ->assertViewHas('templates', fn (Collection $templates) => $templates->isEmpty());
    $this->post($favorite, ['favorite' => 1])->assertRedirect();
    expect($viewerFavorites->pluck('resource_key')->all())->toBe(['rag-llm']);

    $this->actingAs($admin)->post($favorite, ['favorite' => 0])->assertRedirect();
    $this->post($favorite, ['favorite' => 0])->assertRedirect();
    $this->get($favorites)->assertOk()
        ->assertViewHas('templates', fn (Collection $templates) => $templates->isEmpty());
    $this->actingAs($viewer)->get($favorites)->assertOk()
        ->assertViewHas('templates', fn (Collection $templates) => $templates->pluck('slug')->all() === ['rag-llm']);

    expect($adminFavorites->exists())->toBeFalse()
        ->and($viewerFavorites->pluck('resource_key')->all())->toBe(['rag-llm'])
        ->and(DB::table('user_preferences')->whereIn('user_id', [$admin->id, $viewer->id])->exists())->toBeFalse();
});

it('shows only the signed-in owner\'s RAG document metadata in a read-only preview', function () {
    config(['yatu.demo_seed_enabled' => true]);
    $admin = User::factory()->create()->assignRole('Admin');
    $viewer = User::factory()->create()->assignRole('Viewer');
    $preview = route('dashboards.show', ['slug' => 'rag-llm', 'preview' => 1]);

    $this->artisan('yatu:demo:seed', ['--owner' => (string) $admin->id])->assertSuccessful();
    $this->artisan('yatu:demo:seed', ['--owner' => (string) $viewer->id])->assertSuccessful();
    DB::table('demo_documents')->where('owner_id', $admin->id)->update(['filename' => 'admin-fixture.txt']);
    DB::table('demo_documents')->where('owner_id', $viewer->id)->update(['filename' => 'viewer-fixture.txt']);

    $this->actingAs($admin)->get($preview)->assertOk()->assertSeeText('Demo Data')
        ->assertSeeText('admin-fixture.txt')->assertDontSee('viewer-fixture.txt');
    $this->actingAs($viewer)->get($preview)->assertOk()->assertSeeText('Demo Data')
        ->assertSeeText('viewer-fixture.txt')->assertDontSee('admin-fixture.txt');

    expect(DB::table('user_preferences')->whereIn('user_id', [$admin->id, $viewer->id])->exists())->toBeFalse()
        ->and(DB::table('audit_logs')->whereIn('actor_id', [$admin->id, $viewer->id])->where('action', 'dashboard.default_changed')->exists())->toBeFalse();
});

it('renders the seeded e-commerce order, refund, invoice and stock preview', function () {
    config(['yatu.demo_seed_enabled' => true]);
    $viewer = User::factory()->create()->assignRole('Viewer');
    $this->artisan('yatu:demo:seed', ['--owner' => (string) $viewer->id])->assertSuccessful();
    $refund = (array) DB::table('demo_refunds')->where('idempotency_key', 'yatu-demo-v1:ORD-1:refund:B-01')->first();
    unset($refund['id']);
    DB::table('demo_refunds')->insert([...$refund, 'idempotency_key' => 'outside-cutoff', 'refunded_at' => '2026-06-01 17:00:00+00']);
    DB::table('demo_payments')->insert([
        'order_id' => $refund['order_id'], 'idempotency_key' => 'payment-outside-cutoff', 'invoice_number' => 'INV-LATER',
        'amount' => 10000, 'paid_at' => '2026-06-01 17:00:00+00',
    ]);

    $this->actingAs($viewer)->get(route('dashboards.show', ['slug' => 'ecommerce', 'preview' => 1]))
        ->assertOk()
        ->assertViewHas('data', fn (array $data) => $data['netGoods'] === 90000 && $data['netCash'] === 109000
            && $data['aov'] === 90000 && $data['returnedUnits'] === 1)
        ->assertSeeText('Demo Data')
        ->assertSeeText('Average order value (AOV)')->assertSeeText('Returned units')
        ->assertSeeText('Rp90.000')->assertSeeText('Rp109.000')
        ->assertSeeText('ORD-1')
        ->assertSeeText('INV-ORD-1')
        ->assertDontSeeText('INV-LATER')
        ->assertSeeText('Rp49.500')
        ->assertSeeText('A-01')
        ->assertSeeText('B-01');
});

it('shows a dash for AOV when the paid-order cohort is empty', function () {
    DB::table('demo_orders')->where('demo_batch', 'yatu-demo-v1')->update([
        'paid_at' => '2026-06-01 17:00:00+00',
    ]);

    $this->actingAs(User::factory()->create()->assignRole('Viewer'))
        ->get(route('dashboards.show', ['slug' => 'ecommerce', 'preview' => 1]))
        ->assertOk()
        ->assertViewHas('data', fn (array $data) => $data['aov'] === null && $data['returnedUnits'] === 0)
        ->assertSeeText('—')->assertSeeText('The demo store has no orders for this cohort.');
});

it('scopes filtered RAG counts and excerpts to the active owner without changing the saved start page', function () {
    config(['yatu.demo_seed_enabled' => true]);
    $admin = User::factory()->create()->assignRole('Admin');
    $viewer = User::factory()->create()->assignRole('Viewer');
    foreach ([$admin, $viewer] as $owner) {
        $this->artisan('yatu:demo:seed', ['--owner' => (string) $owner->id])->assertSuccessful();
    }

    $documents = DB::table('demo_documents');
    $adminDocument = (clone $documents)->where('owner_id', $admin->id)->sole();
    $viewerDocument = (clone $documents)->where('owner_id', $viewer->id)->sole();
    (clone $documents)->where('id', $adminDocument->id)->update(['filename' => 'Handbook_100%.txt']);
    (clone $documents)->where('id', $viewerDocument->id)->update(['filename' => 'Handbook-private.txt']);
    $failedDocument = $documents->insertGetId([
        ...collect($adminDocument)->except('id')->all(), 'filename' => 'Handbook-draft.txt', 'status' => 'failed', 'version' => 2,
    ]);
    $chunks = DB::table('demo_document_chunks');
    (clone $chunks)->where('document_id', $viewerDocument->id)->update(['body' => 'Viewer-only excerpt']);
    $chunks->insert(['document_id' => $failedDocument, 'version' => 2, 'ordinal' => 1, 'start_word' => 1, 'end_word' => 3, 'body' => 'Failed indexing excerpt']);

    $this->actingAs($admin)->post(route('dashboard.templates.apply', 'ecommerce'), ['expected_default' => 'gallery'])->assertRedirect();
    $gallery = ['q' => 'rag', 'view' => 'list', 'selected' => 'rag-llm'];
    $preview = ['slug' => 'rag-llm', 'preview' => 1, 'return' => $gallery];
    $this->get(route('dashboards.show', [...$preview, 'document_q' => ' hAnDbOoK ', 'document_status' => 'ready']))
        ->assertOk()->assertSeeText('Read-only preview')->assertSeeText('Handbook_100%.txt')->assertSeeText('Loket buka Senin')
        ->assertDontSee('Handbook-private.txt')->assertDontSee('Viewer-only excerpt')->assertDontSee('Handbook-draft.txt')
        ->assertViewHas('backUrl', fn (string $url) => str_contains($url, 'q=rag') && str_contains($url, 'view=list'))
        ->assertViewHas('data', fn (array $data) => $data['documents']->count() === 1 && $data['readyCount'] === 1 && $data['chunkCount'] === 3);
    $this->get(route('dashboards.show', [...$preview, 'document_q' => '_100%']))
        ->assertOk()->assertViewHas('data', fn (array $data) => $data['documents']->pluck('filename')->all() === ['Handbook_100%.txt']);
    $this->get(route('dashboards.show', [...$preview, 'document_status' => 'failed']))
        ->assertOk()->assertSeeText('Handbook-draft.txt')->assertDontSee('Failed indexing excerpt')
        ->assertViewHas('data', fn (array $data) => $data['documents']->count() === 1 && $data['readyCount'] === 0 && $data['chunkCount'] === 0);
    $this->get(route('dashboards.show', [...$preview, 'document_q' => 'private']))
        ->assertOk()->assertSeeText('No documents match these filters.')->assertDontSee('Viewer-only excerpt')
        ->assertViewHas('data', fn (array $data) => $data['documents']->isEmpty() && $data['readyCount'] === 0 && $data['chunkCount'] === 0);
    $this->get(route('admin.overview'))->assertRedirect(route('dashboards.show', 'ecommerce'));
    expect(DB::table('audit_logs')->where('actor_id', $admin->id)->where('action', 'dashboard.default_changed')->count())->toBe(1);

    $this->actingAs($viewer)->get(route('dashboards.show', [...$preview, 'document_q' => 'handbook']))
        ->assertOk()->assertSeeText('Handbook-private.txt')->assertSeeText('Viewer-only excerpt')
        ->assertDontSee('Handbook_100%.txt')->assertDontSee('Loket buka Senin')
        ->assertViewHas('data', fn (array $data) => $data['documents']->count() === 1 && $data['chunkCount'] === 3);
    $this->getJson(route('dashboards.show', [...$preview, 'document_status' => 'unknown', 'document_q' => ['handbook']]))
        ->assertUnprocessable()->assertJsonValidationErrors(['document_status', 'document_q']);
    $this->from(route('dashboard.templates.index'))->get(route('dashboards.show', [...$preview, 'document_status' => 'unknown']))
        ->assertRedirectContains('/dashboards/rag-llm?preview=1')
        ->assertRedirectContains('#documents')->assertSessionHasErrors('document_status');
});
