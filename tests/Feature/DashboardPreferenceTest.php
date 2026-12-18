<?php

use App\Models\User;
use Database\Seeders\YatuRolesSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;

uses(DatabaseTransactions::class);

it('applies a dashboard exactly once, retains it on login, and never changes another account', function () {
    $this->withoutVite()->seed(YatuRolesSeeder::class);
    $first = User::factory()->create()->assignRole('Admin');
    $second = User::factory()->create()->assignRole('Viewer');
    $apply = route('dashboard.templates.apply', 'rag-llm');
    $destination = route('dashboards.show', 'rag-llm');

    $this->actingAs($first)->post($apply, ['expected_default' => 'gallery'])->assertRedirect($destination);
    $this->post($apply, ['expected_default' => 'gallery'])->assertRedirect($destination);
    $this->assertDatabaseHas('user_preferences', ['user_id' => $first->id, 'default_dashboard' => 'rag-llm']);
    expect(DB::table('audit_logs')->where('actor_id', $first->id)->where('action', 'dashboard.default_changed')->count())->toBe(1);
    $this->assertDatabaseMissing('user_preferences', ['user_id' => $second->id]);

    $this->post(route('logout'))->assertRedirect();
    $this->post(route('login.store'), ['email' => $first->email, 'password' => 'password'])->assertRedirect(route('admin.overview'));
    $this->get(route('admin.overview'))->assertRedirect($destination);
    $this->post(route('logout'))->assertRedirect();
    $this->post(route('login.store'), ['email' => $second->email, 'password' => 'password'])->assertRedirect(route('admin.overview'));
    $this->get(route('admin.overview'))->assertRedirect(route('dashboard.templates.index'));
});

it('rejects stale confirmations and recovers from a disabled start page', function () {
    $this->withoutVite()->seed(YatuRolesSeeder::class);
    $user = User::factory()->create()->assignRole('Viewer');
    $rag = route('dashboard.templates.apply', 'rag-llm');
    $commerce = route('dashboard.templates.apply', 'ecommerce');

    $this->actingAs($user)->post($rag, ['expected_default' => 'gallery'])->assertRedirect(route('dashboards.show', 'rag-llm'));
    $this->post($commerce, ['expected_default' => 'gallery'])->assertRedirectContains('/dashboard/templates')->assertSessionHas('error');
    $this->assertDatabaseHas('user_preferences', ['user_id' => $user->id, 'default_dashboard' => 'rag-llm']);

    config(['dashboards.templates.rag-llm.enabled' => false]);
    $this->get(route('admin.overview'))->assertOk()->assertViewIs('admin.overview');
    $this->post($commerce, ['expected_default' => 'gallery'])->assertRedirect(route('dashboards.show', 'ecommerce'));
    $this->assertDatabaseHas('user_preferences', ['user_id' => $user->id, 'default_dashboard' => 'ecommerce']);
});
