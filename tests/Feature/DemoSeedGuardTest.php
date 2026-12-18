<?php

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;

it('rejects demo seeding before opening a database connection', function (string $environment, bool $enabled, array $database, array $options, string $message) {
    $this->app->instance('env', $environment);
    config(['yatu.demo_seed_enabled' => $enabled, ...$database]);
    DB::shouldReceive('connection')->never();

    $this->artisan('yatu:demo:seed', $options)
        ->expectsOutput($message)
        ->assertFailed();
})->with([
    'production even with the flag enabled' => ['production', true, [], ['--owner' => '1'], 'Demo seeding is only available in local and testing.'],
    'flag disabled' => ['testing', false, [], ['--owner' => '1'], 'Demo seeding is disabled.'],
    'no explicit owner' => ['testing', true, [], [], 'Provide an existing numeric user ID with --owner=.'],
    'non-integer owner' => ['testing', true, [], ['--owner' => '1e2'], 'Provide an existing numeric user ID with --owner=.'],
    'owner outside PostgreSQL bigint' => ['testing', true, [], ['--owner' => '9223372036854775808'], 'Provide an existing numeric user ID with --owner=.'],
    'dev database in testing' => ['testing', true, ['database.connections.pgsql.database' => 'yatu_db'], ['--owner' => '1'], 'Demo seeding requires the PostgreSQL database yatu_test.'],
    'test database in local' => ['local', true, [], ['--owner' => '1'], 'Demo seeding requires the PostgreSQL database yatu_db.'],
    'alternate connection' => ['testing', true, ['database.default' => 'sqlite'], ['--owner' => '1'], 'Demo seeding requires the PostgreSQL database yatu_test.'],
    'database URL override' => ['testing', true, ['database.connections.pgsql.url' => 'pgsql://localhost/other'], ['--owner' => '1'], 'Demo seeding requires the PostgreSQL database yatu_test.'],
]);

it('rejects a mismatched physical database before looking up the owner', function () {
    config(['yatu.demo_seed_enabled' => true]);
    $connection = Mockery::mock(Connection::class);
    DB::shouldReceive('connection')->once()->with('pgsql')->andReturn($connection);
    $connection->shouldReceive('getDriverName')->andReturn('pgsql');
    $connection->shouldReceive('getDatabaseName')->andReturn('yatu_test');
    $connection->shouldReceive('transaction')->once()->andReturnUsing(fn (Closure $run) => $run());
    $connection->shouldReceive('selectOne')->once()->with('select current_database() as name', [], false)
        ->andReturn((object) ['name' => 'yatu_db']);
    $connection->shouldReceive('table')->never();

    $this->artisan('yatu:demo:seed', ['--owner' => '1'])
        ->expectsOutput('Demo seeding requires the PostgreSQL database yatu_test.')
        ->assertFailed();
});
