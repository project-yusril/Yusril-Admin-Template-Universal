<?php

namespace App\Modules\Dashboards;

use App\Models\User;
use Illuminate\Validation\ValidationException;
use JsonException;
use stdClass;

final class CustomDashboard
{
    public const MAX_JSON = 8192;

    public static function data(User $user): array
    {
        $catalog = CustomWidgetCatalog::available($user);
        $snapshot = CustomLayoutStore::read($user->id) ?? ['revision' => 0, 'layout' => self::defaults($catalog)];
        $snapshot['layout']['widgets'] = array_values(array_filter(
            $snapshot['layout']['widgets'], fn (array $widget) => isset($catalog[$widget['type']]),
        ));

        return [...$snapshot, 'catalog' => $catalog];
    }

    public static function defaults(array $catalog): array
    {
        $widgets = [];
        foreach (array_keys($catalog) as $type) {
            $widgets[] = ['instance' => str_replace('.', '-', $type), 'type' => $type, 'w' => 4];
        }

        return ['schemaVersion' => 1, 'widgets' => $widgets];
    }

    public static function decode(string $input): array
    {
        if (strlen($input) > self::MAX_JSON) {
            throw ValidationException::withMessages(['layout' => __('Layout JSON is too large.')]);
        }

        try {
            $root = json_decode($input, false, 12, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw ValidationException::withMessages(['layout' => __('Enter valid layout JSON.')]);
        }

        if (! $root instanceof stdClass || array_diff(array_keys((array) $root), ['schemaVersion', 'widgets'])
            || ($root->schemaVersion ?? null) !== 1 || ! is_array($root->widgets ?? null) || count($root->widgets) > 12) {
            throw ValidationException::withMessages(['layout' => __('Use schema version 1 and a list of up to 12 widgets.')]);
        }

        $widgets = $seen = [];
        foreach ($root->widgets as $index => $widget) {
            $instance = $widget->instance ?? null;
            $type = $widget->type ?? null;
            $width = $widget->w ?? null;
            if (! $widget instanceof stdClass || array_diff(array_keys((array) $widget), ['instance', 'type', 'w', 'x', 'y', 'h', 'options'])
                || ! is_string($instance) || ! preg_match('/\A[a-zA-Z0-9_-]{1,40}\z/', $instance) || isset($seen[$instance])
                || ! is_string($type) || ! isset(CustomWidgetCatalog::TYPES[$type]) || ! is_int($width) || $width < 1 || $width > 12
                || (property_exists($widget, 'x') && $widget->x !== 0) || (property_exists($widget, 'y') && $widget->y !== 0)
                || (property_exists($widget, 'h') && $widget->h !== 1)
                || (property_exists($widget, 'options') && (! $widget->options instanceof stdClass || (array) $widget->options !== []))) {
                throw ValidationException::withMessages(['layout' => __('Widget :number has an invalid type, instance, width, position or options.', ['number' => $index + 1])]);
            }

            $seen[$instance] = true;
            $widgets[] = ['instance' => $instance, 'type' => $type, 'w' => $width];
        }

        return ['schemaVersion' => 1, 'widgets' => $widgets];
    }
}
