<?php

use App\Livewire\FoundationStatus;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

it('renders the foundation through Blade', function () {
    $this->withoutVite()->get(route('home'))
        ->assertOk()
        ->assertSee('Application foundation')
        ->assertSee('Check connection');
});

it('updates and resets the Livewire check on the server', function () {
    Livewire::test(FoundationStatus::class)
        ->assertSet('showDetails', false)
        ->call('toggle')
        ->assertSet('showDetails', true)
        ->assertSee('Livewire received a response from Laravel.')
        ->call('toggle')
        ->assertSet('showDetails', false);
});

it('connects to the isolated PostgreSQL target in UTC', function () {
    $result = DB::selectOne("select current_database() as db, current_user as role, current_setting('TimeZone') as timezone");

    expect($result->db)->toBe('yatu_test')
        ->and($result->role)->toBe('yatu_test_user')
        ->and($result->timezone)->toBe('UTC');
});
