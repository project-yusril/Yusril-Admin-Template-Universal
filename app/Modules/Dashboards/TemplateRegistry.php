<?php

namespace App\Modules\Dashboards;

use App\Models\User;
use Illuminate\Support\Collection;

final class TemplateRegistry
{
    public const RAG_UPLOAD_PERMISSION = 'dashboards.rag-llm.upload';

    public static function permission(string $slug): string
    {
        return "dashboards.{$slug}.view";
    }

    public function available(User $user): Collection
    {
        return collect(config('dashboards.templates'))
            ->filter(fn (array $template, string $slug) => $template['enabled'] && $user->can(self::permission($slug)))
            ->map(fn (array $template, string $slug) => [
                ...$template,
                'slug' => $slug,
                'category_label' => __(config('dashboards.categories.'.$template['category'])),
            ]);
    }
}
