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
    'featured grid' => ['featured', 'grid', ['ecommerce', 'rag-llm']],
    'ascending list' => ['name-asc', 'list', ['ecommerce', 'rag-llm']],
    'descending list' => ['name-desc', 'list', ['rag-llm', 'ecommerce']],
]);

it('restores an allowed selection, confirmation and included pages without saving a default', function () {
    $admin = User::factory()->create()->assignRole('Admin');

    $this->actingAs($admin)->get(route('dashboard.templates.index', [
        'category' => 'ai-data',
        'selected' => 'rag-llm',
        'confirm' => 1,
        'pages' => 1,
    ]))->assertOk()
        ->assertViewHas('templates', fn (Collection $templates) => $templates->pluck('slug')->all() === ['rag-llm'])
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
        ->assertViewHas('templates', fn (Collection $templates) => $templates->pluck('slug')->all() === ['ecommerce'])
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

    $this->actingAs($viewer)->get(route('dashboards.show', ['slug' => 'ecommerce', 'preview' => 1]))
        ->assertOk()
        ->assertSeeText('Demo Data')
        ->assertSeeText('ORD-1')
        ->assertSeeText('INV-ORD-1')
        ->assertSeeText('Rp49.500')
        ->assertSeeText('A-01')
        ->assertSeeText('B-01');
});
