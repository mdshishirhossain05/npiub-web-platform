<?php

namespace App\Filament\Pages;

use App\Models\SiteSetting;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class Availability extends Page
{
    protected string $view = 'filament.pages.availability';

    protected static ?string $navigationLabel = 'Site availability';

    protected static ?string $title = 'Site availability';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->is_owner;
    }

    public function setOffline(bool $offline): void
    {
        abort_unless(static::canAccess(), 403);
        SiteSetting::updateOrCreate(
            ['group' => 'availability', 'key' => 'offline'],
            ['value' => $offline ? '1' : '0']
        );
        Notification::make()->success()->title($offline ? 'Maintenance mode enabled' : 'Website reopened')->send();
    }
}
