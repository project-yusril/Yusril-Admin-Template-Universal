<?php

namespace App\Console\Commands;

use App\Models\User;
use Database\Seeders\YatuRolesSeeder;
use Illuminate\Console\Command;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CreateYatuAdmin extends Command
{
    protected $signature = 'yatu:admin:create';

    protected $description = 'Interactively create and audit a new YATU administrator';

    public function handle(YatuRolesSeeder $roles): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('This command requires an interactive terminal.');

            return self::FAILURE;
        }

        $name = trim((string) $this->ask('Name'));
        $email = Str::lower(trim((string) $this->ask('Email')));
        $identity = Validator::make(compact('name', 'email'), [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:254'],
        ]);

        if ($identity->fails()) {
            $this->error($identity->errors()->first());

            return self::FAILURE;
        }

        if (User::query()->whereRaw('lower(email) = ?', [$email])->exists()) {
            $this->error('An account with that email already exists. No role was changed.');

            return self::FAILURE;
        }

        $password = $this->secret('Password (minimum 12 characters)', false);
        $confirmation = $this->secret('Confirm password', false);

        if (! is_string($password) || mb_strlen($password) < 12 || strlen($password) > 72
            || str_contains($password, "\0") || ! is_string($confirmation) || ! hash_equals($password, $confirmation)) {
            $this->error('Passwords must match and contain at least 12 characters and at most 72 bytes.');

            return self::FAILURE;
        }

        try {
            $admin = DB::transaction(function () use ($name, $email, $password, $roles): User {
                $roles->run();
                $admin = User::query()->create(compact('name', 'email', 'password'));
                $admin->assignRole('Admin');

                DB::table('audit_logs')->insert([
                    'actor_id' => null,
                    'action' => 'user.admin_created',
                    'subject_type' => 'user',
                    'subject_id' => $admin->getKey(),
                    'request_id' => Str::uuid()->toString(),
                    'changes' => json_encode(['role' => 'Admin', 'source' => 'console'], JSON_THROW_ON_ERROR),
                ]);

                return $admin;
            });
        } catch (UniqueConstraintViolationException) {
            $this->error('Provisioning conflicted with another operation. No account was created.');

            return self::FAILURE;
        }

        $this->info('Administrator created. User ID: '.$admin->getKey());

        return self::SUCCESS;
    }
}
