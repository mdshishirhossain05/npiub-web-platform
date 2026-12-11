<?php

namespace App\Filament\Pages;

use App\Models\SiteSetting;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * The website's inauguration, run by the owner.
 *
 * While it is on, every visitor sees a waiting screen. Only the owner, or the
 * one browser that opened the private ceremony link, sees the home page with
 * the Inaugurate button. Pressing it runs a ten-second countdown and then
 * opens the site for everyone.
 */
class WebsiteLaunch extends Page
{
    public const DEVICE_COOKIE = 'npiub_launch_device';

    protected string $view = 'filament.pages.website-launch';

    protected static ?string $navigationLabel = 'Website launch';

    protected static ?string $title = 'Website launch ceremony';

    /** Shown once, right after it is made; only its hash is stored. */
    public ?string $ceremonyLink = null;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->is_owner;
    }

    public static function isOn(): bool
    {
        return (string) SiteSetting::get('launch', 'ceremony', '0') === '1';
    }

    /** The browser that opened the ceremony link, or the signed-in owner. */
    public static function mayInaugurate(Request $request): bool
    {
        if ($request->user()?->is_owner) {
            return true;
        }

        return static::keyMatches((string) $request->cookie(self::DEVICE_COOKIE));
    }

    public static function keyMatches(string $key): bool
    {
        $stored = (string) SiteSetting::get('launch', 'device_key_hash', '');

        return $stored !== '' && $key !== '' && hash_equals($stored, hash('sha256', $key));
    }

    public function setCeremony(bool $on): void
    {
        abort_unless(static::canAccess(), 403);
        SiteSetting::updateOrCreate(['group' => 'launch', 'key' => 'ceremony'], ['value' => $on ? '1' : '0']);
        Notification::make()->success()
            ->title($on ? 'Launch ceremony is on: visitors now see the waiting screen' : 'Launch ceremony is off: the site is open')
            ->send();
    }

    public function makeCeremonyLink(): void
    {
        abort_unless(static::canAccess(), 403);
        $key = Str::random(48);
        SiteSetting::updateOrCreate(['group' => 'launch', 'key' => 'device_key_hash'], ['value' => hash('sha256', $key)]);
        $this->ceremonyLink = route('launch.device', ['key' => $key]);
        Notification::make()->success()->title('New ceremony link made. Any older link no longer works.')->send();
    }
}
