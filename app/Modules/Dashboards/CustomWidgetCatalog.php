<?php

namespace App\Modules\Dashboards;

use App\Models\User;
use App\Modules\Demo\DashboardPreview;
use App\Modules\Demo\DemoSeeder;
use Illuminate\Support\Facades\DB;

final class CustomWidgetCatalog
{
    public const TYPES = [
        'rag.documents' => 'rag-llm',
        'commerce.revenue' => 'ecommerce',
        'academic.classes' => 'academic',
    ];

    /** @return array<string, array{label: string, value: int|string, description: string}> */
    public static function available(User $user): array
    {
        $sources = app(TemplateRegistry::class)->available($user);
        $widgets = [];

        foreach (self::TYPES as $type => $slug) {
            if (! $sources->has($slug)) {
                continue;
            }

            $widgets[$type] = match ($type) {
                'rag.documents' => [
                    'label' => __('Documents'),
                    'value' => DB::table('demo_documents')
                        ->where('owner_id', $user->id)
                        ->where('demo_batch', DemoSeeder::BATCH)
                        ->count(),
                    'description' => __('Demo documents in your account.'),
                ],
                'commerce.revenue' => [
                    'label' => __('Net goods revenue'),
                    'value' => 'Rp'.number_format(DashboardPreview::forSlug('ecommerce', $user->id)['netGoods'], 0, ',', '.'),
                    'description' => __('Demo goods revenue after discounts and goods refunds.'),
                ],
                'academic.classes' => [
                    'label' => __('Scheduled classes'),
                    'value' => DB::table('demo_academic_classes')
                        ->where('demo_batch', DemoSeeder::BATCH)
                        ->where('semester', '2026-Ganjil')
                        ->where('program', 'ti')
                        ->count(),
                    'description' => __('Demo classes for :program in :semester.', [
                        'program' => __('Informatics Engineering'),
                        'semester' => '2026-Ganjil',
                    ]),
                ],
            };
        }

        return $widgets;
    }
}
