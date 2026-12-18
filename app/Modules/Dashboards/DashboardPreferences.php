<?php

namespace App\Modules\Dashboards;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class DashboardPreferences
{
    public function defaultFor(User $user): string
    {
        return DB::table('user_preferences')->where('user_id', $user->id)->value('default_dashboard') ?? 'gallery';
    }

    public function apply(User $user, string $slug, string $expected): bool
    {
        return DB::transaction(function () use ($user, $slug, $expected): bool {
            $owner = User::query()->lockForUpdate()->findOrFail($user->id);
            $available = app(TemplateRegistry::class)->available($owner);
            abort_unless($available->has($slug), 404);

            $current = $this->defaultFor($owner);
            if ($current === $slug) {
                return true;
            }

            // A default the user can no longer access is represented as the gallery on the form.
            if (($available->has($current) ? $current : 'gallery') !== $expected) {
                return false;
            }

            $now = now();
            DB::table('user_preferences')->upsert([
                'user_id' => $owner->id,
                'default_dashboard' => $slug,
                'created_at' => $now,
                'updated_at' => $now,
            ], ['user_id'], ['default_dashboard', 'updated_at']);

            DB::table('audit_logs')->insert([
                'actor_id' => $owner->id,
                'action' => 'dashboard.default_changed',
                'subject_type' => 'user',
                'subject_id' => $owner->id,
                'request_id' => Str::uuid()->toString(),
                'changes' => json_encode(['from' => $current, 'to' => $slug], JSON_THROW_ON_ERROR),
            ]);

            return true;
        });
    }
}
