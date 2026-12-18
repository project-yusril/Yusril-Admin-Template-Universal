<?php

namespace App\Console\Commands;

use App\Modules\Demo\DemoSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SeedYatuDemo extends Command
{
    protected $signature = 'yatu:demo:seed {--owner= : Existing user ID for private demo documents}';

    protected $description = 'Seed the deterministic YATU demo fixtures';

    public function handle(DemoSeeder $seeder): int
    {
        $database = match (app()->environment()) {
            'local' => 'yatu_db',
            'testing' => 'yatu_test',
            default => null,
        };

        if ($database === null) {
            $this->error('Demo seeding is only available in local and testing.');

            return self::FAILURE;
        }

        if (config('yatu.demo_seed_enabled', false) !== true) {
            $this->error('Demo seeding is disabled.');

            return self::FAILURE;
        }

        $owner = (string) $this->option('owner');
        $ownerId = filter_var($owner, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($ownerId === false || ! ctype_digit($owner)) {
            $this->error('Provide an existing numeric user ID with --owner=.');

            return self::FAILURE;
        }

        $wrongDatabase = "Demo seeding requires the PostgreSQL database {$database}.";

        if (config('database.default') !== 'pgsql'
            || config('database.connections.pgsql.driver') !== 'pgsql'
            || config('database.connections.pgsql.database') !== $database
            || filled(config('database.connections.pgsql.url'))) {
            $this->error($wrongDatabase);

            return self::FAILURE;
        }

        $connection = DB::connection('pgsql');

        if ($connection->getDriverName() !== 'pgsql' || $connection->getDatabaseName() !== $database) {
            $this->error($wrongDatabase);

            return self::FAILURE;
        }

        $error = $connection->transaction(function () use ($connection, $database, $ownerId, $seeder, $wrongDatabase): ?string {
            if ($connection->selectOne('select current_database() as name', [], false)->name !== $database) {
                return $wrongDatabase;
            }

            if ($connection->table('users')->where('id', $ownerId)->sharedLock()->first(['id']) === null) {
                return 'The owner account does not exist.';
            }

            $seeder->seed($connection, $ownerId);

            return null;
        });

        if ($error !== null) {
            $this->error($error);

            return self::FAILURE;
        }

        $this->info('YATU demo fixtures seeded.');

        return self::SUCCESS;
    }
}
