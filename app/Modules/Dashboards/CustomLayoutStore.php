<?php

namespace App\Modules\Dashboards;

use Illuminate\Support\Facades\DB;

final class CustomLayoutStore
{
    /** @return array{revision: int, layout: array{schemaVersion: int, widgets: array}}|null */
    public static function read(int $userId): ?array
    {
        $row = DB::table('custom_dashboard_layouts')
            ->where('user_id', $userId)
            ->first(['revision', 'schema_version', 'widgets']);

        if ($row === null) {
            return null;
        }

        return [
            'revision' => (int) $row->revision,
            'layout' => [
                'schemaVersion' => (int) $row->schema_version,
                'widgets' => json_decode($row->widgets, true, flags: JSON_THROW_ON_ERROR),
            ],
        ];
    }

    /**
     * @param  array{schemaVersion: int, widgets: array}  $layout
     * @return array{revision: int, layout: array{schemaVersion: int, widgets: array}}|null
     */
    public static function write(int $userId, int $expectedRevision, array $layout): ?array
    {
        if ($expectedRevision < 0) {
            return null;
        }

        $table = DB::table('custom_dashboard_layouts');
        $values = [
            'schema_version' => $layout['schemaVersion'],
            'widgets' => json_encode($layout['widgets'], JSON_THROW_ON_ERROR),
        ];

        $affected = $expectedRevision === 0
            ? $table->insertOrIgnore(['user_id' => $userId, 'revision' => 1] + $values)
            : $table->where('user_id', $userId)
                ->where('revision', $expectedRevision)
                ->increment('revision', 1, $values);

        return $affected === 1 ? [
            'revision' => $expectedRevision + 1,
            'layout' => [
                'schemaVersion' => $layout['schemaVersion'],
                'widgets' => $layout['widgets'],
            ],
        ] : null;
    }
}
