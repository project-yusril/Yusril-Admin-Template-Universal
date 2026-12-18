<?php

use App\Models\User;
use Database\Seeders\YatuRolesSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

uses(DatabaseTransactions::class);

it('redirects guests to login and does not expose registration', function () {
    $this->withoutVite();

    $this->get(route('admin.overview'))->assertRedirect(route('login'));
    $this->get(route('admin.access'))->assertRedirect(route('login'));
    $this->get(route('login'))->assertOk();
    $this->get('/register')->assertNotFound();
    $this->post('/register')->assertNotFound();
});

it('rotates the session on login and invalidates access on logout', function () {
    $user = User::factory()->create();
    $this->withoutVite()->get(route('login'))->assertOk();
    $sessionId = session()->getId();

    $this->post(route('login.store'), ['email' => Str::upper($user->email), 'password' => 'password'])
        ->assertRedirect(route('admin.overview'));
    expect(session()->getId())->not->toBe($sessionId);
    $this->assertAuthenticatedAs($user);
    $loggedInSessionId = session()->getId();

    $this->post(route('logout'))->assertRedirect(route('home'));
    expect(session()->getId())->not->toBe($loggedInSessionId);
    $this->assertGuest();
    $this->get(route('admin.overview'))->assertRedirect(route('login'));
});

it('denies a Viewer direct access to the administrator-only page', function () {
    $this->withoutVite()->seed(YatuRolesSeeder::class);
    $viewer = User::factory()->create()->assignRole('Viewer');
    $admin = User::factory()->create()->assignRole('Admin');

    $this->actingAs($viewer)->get(route('admin.overview'))->assertRedirect(route('dashboard.templates.index'));
    $this->get(route('admin.access'))->assertForbidden();
    $this->actingAs($admin)->get(route('admin.access'))->assertOk()->assertSee('Administrator access');
});

it('limits failed sign-ins per canonical account and IP', function () {
    config(['yatu.login_rate_limit' => 2]);
    $user = User::factory()->create();
    $endpoint = route('login.store');

    $this->postJson($endpoint, ['email' => $user->email, 'password' => 'wrong-password'])->assertUnprocessable();
    $this->postJson($endpoint, ['email' => Str::upper($user->email), 'password' => 'wrong-password'])->assertUnprocessable();
    $this->postJson($endpoint, ['email' => $user->email, 'password' => 'password'])->assertTooManyRequests();
    $this->assertGuest();
});

it('returns validation errors for malformed login input', function () {
    $this->postJson(route('login.store'), ['email' => ['invalid'], 'password' => 'wrong-password'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');
});

it('creates a new administrator and records only safe audit data', function () {
    $password = 'Test-only-'.Str::random(20);

    $this->artisan('yatu:admin:create')
        ->expectsQuestion('Name', 'YATU Test Administrator')
        ->expectsQuestion('Email', 'ADMIN.FIXTURE@example.test')
        ->expectsQuestion('Password (minimum 12 characters)', $password)
        ->expectsQuestion('Confirm password', $password)
        ->assertSuccessful();

    $admin = User::query()->where('email', 'admin.fixture@example.test')->firstOrFail();
    expect($admin->hasRole('Admin'))->toBeTrue()
        ->and($admin->can('users.all-users.view'))->toBeTrue()
        ->and(Hash::check($password, $admin->password))->toBeTrue();

    $audit = DB::table('audit_logs')->where('subject_id', $admin->id)->sole();
    expect($audit->action)->toBe('user.admin_created')
        ->and(json_decode($audit->changes, true))->toEqual(['role' => 'Admin', 'source' => 'console']);
});

it('does not promote an existing account through the administrator command', function () {
    $this->seed(YatuRolesSeeder::class);
    $viewer = User::factory()->create()->assignRole('Viewer');

    $this->artisan('yatu:admin:create')
        ->expectsQuestion('Name', 'Replacement')
        ->expectsQuestion('Email', Str::upper($viewer->email))
        ->assertFailed();

    expect($viewer->fresh()->getRoleNames()->all())->toBe(['Viewer']);
    $this->assertDatabaseMissing('audit_logs', ['subject_id' => $viewer->id]);
});
