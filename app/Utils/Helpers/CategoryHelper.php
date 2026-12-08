<?php

namespace App\Utils\Helpers;

use App\Utils\Enums\ExpenseCategory;

class CategoryHelper
{
    /**
     * One palette per category: Tailwind background classes [light, dark]
     * for dots and badges, and the hex colour used by the charts.
     */
    private const PALETTE = [
        'food' => ['bg' => ['bg-green-400', 'bg-green-500'], 'hex' => '#4ade80'],
        'transport' => ['bg' => ['bg-blue-400', 'bg-blue-500'], 'hex' => '#60a5fa'],
        'clothing' => ['bg' => ['bg-orange-400', 'bg-orange-500'], 'hex' => '#fb923c'],
        'utilities' => ['bg' => ['bg-yellow-400', 'bg-yellow-500'], 'hex' => '#facc15'],
        'knowledge' => ['bg' => ['bg-red-400', 'bg-red-500'], 'hex' => '#f87171'],
        'lifestyle' => ['bg' => ['bg-purple-400', 'bg-purple-500'], 'hex' => '#a78bfa'],
        'other' => ['bg' => ['bg-gray-400', 'bg-gray-500'], 'hex' => '#9ca3af'],
    ];

    public static function getCategoryColor(ExpenseCategory $category): array
    {
        return self::PALETTE[$category->value]['bg'] ?? ['bg-gray-300', 'bg-gray-400'];
    }

    /** Chart colours in ExpenseCategory order, matching the chart series order. */
    public static function chartColors(): array
    {
        return array_map(
            fn (string $category) => self::PALETTE[$category]['hex'] ?? '#9ca3af',
            ExpenseCategory::values()
        );
    }
}
