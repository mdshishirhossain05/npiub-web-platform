<?php

namespace App\Filament\Widgets;

use App\Models\User;
use App\Support\MediaReviewSummary;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

final class MediaReviewStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->is_active && ($user->isOwner() || $user->isSuperAdmin());
    }

    protected function getStats(): array
    {
        abort_unless(static::canView(), 403);
        $summary = MediaReviewSummary::counts();

        return [
            Stat::make('Image records', $summary['images'])
                ->description('Recorded original size: '.number_format($summary['bytes'] / 1048576, 1).' MiB'),
            Stat::make('Prepared image manifests', $summary['prepared'])
                ->description('Metadata only; verify files before rollout'),
            Stat::make('Potential transfer savings', number_format($summary['potential_savings'] / 1024, 1).' KiB')
                ->description(config('lossless-media.delivery') ? 'Delivery flag enabled' : 'Delivery disabled — review only'),
        ];
    }
}
