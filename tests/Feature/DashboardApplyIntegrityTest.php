<?php

use App\Models\User;
use Database\Seeders\YatuRolesSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

uses(DatabaseTransactions::class);

it('rolls back the default when PostgreSQL rejects the audit write', function () {
    $this->seed(YatuRolesSeeder::class);
    $user = User::factory()->create()->assignRole('Viewer');

    DB::statement("alter table audit_logs add constraint test_audit_available check (action <> 'dashboard.default_changed') not valid");
    try {
        $this->actingAs($user)->post(route('dashboard.templates.apply', 'rag-llm'), ['expected_default' => 'gallery'])
            ->assertRedirectContains('/dashboard/templates')
            ->assertSessionHas('error');
        $this->assertDatabaseMissing('user_preferences', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('audit_logs', ['actor_id' => $user->id, 'action' => 'dashboard.default_changed']);
    } finally {
        DB::statement('alter table audit_logs drop constraint test_audit_available');
    }
});

it('rechecks permissions when the confirmation is submitted', function () {
    $this->withoutVite()->seed(YatuRolesSeeder::class);
    $user = User::factory()->create()->assignRole('Viewer');
    $this->actingAs($user)->get(route('dashboard.templates.index', ['selected' => 'rag-llm', 'confirm' => 1]))->assertOk();

    Role::findByName('Viewer', 'web')->revokePermissionTo('dashboards.rag-llm.view');

    $this->actingAs($user->fresh())->post(route('dashboard.templates.apply', 'rag-llm'), ['expected_default' => 'gallery'])
        ->assertNotFound();
    $this->assertDatabaseMissing('user_preferences', ['user_id' => $user->id]);
});
