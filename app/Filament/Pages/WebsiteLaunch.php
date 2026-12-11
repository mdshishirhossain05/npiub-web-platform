<?php

namespace App\Filament\Pages;

use App\Models\SiteSetting;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

/**
 * The website's inauguration, run by the owner.
 *
 * While it is on, the home page opens behind a full-screen invitation with one
 * button. The person inaugurating the site presses it, a ten-second countdown
 * runs, and the site is revealed. If that browser is signed in as the owner,
 * the ceremony then switches itself off for everyone; otherwise the owner
 * switches it off here.
 */
class WebsiteLaunch extends Page
{
    protected string $view = 'filament.pages.website-launch';

    protected static ?string $navigationLabel = 'Website launch';

    protected static ?string $title = 'Website launch ceremony';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->is_owner;
    }

    public static function isOn(): bool
    {
        return (string) SiteSetting::get('launch', 'ceremony', '0') === '1';
    }

    public function setCeremony(bool $on): void
    {
        abort_unless(static::canAccess(), 403);
        SiteSetting::updateOrCreate(['group' => 'launch', 'key' => 'ceremony'], ['value' => $on ? '1' : '0']);
        Notification::make()->success()
            ->title($on ? 'Launch ceremony is on: the home page now opens with the inauguration button' : 'Launch ceremony is off')
            ->send();
    }
}
