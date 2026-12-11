<?php

namespace App\Http\Controllers;

use App\Filament\Pages\WebsiteLaunch;
use App\Models\SiteSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LaunchController extends Controller
{
    /** Polled by the waiting screen: has the site been inaugurated yet? */
    public function status(): JsonResponse
    {
        return response()->json(['on' => WebsiteLaunch::isOn()])->header('Cache-Control', 'no-store');
    }

    /** The private ceremony link: marks this browser as the ceremony computer. */
    public function device(Request $request, string $key): RedirectResponse
    {
        abort_unless(WebsiteLaunch::keyMatches($key), 404);

        return redirect('/')->withCookie(cookie(WebsiteLaunch::DEVICE_COOKIE, $key, 60 * 12, null, null, null, true, false, 'lax'));
    }

    /** Called by the countdown when it ends: the ceremony computer opens the site for everyone. */
    public function complete(Request $request): JsonResponse
    {
        if (! WebsiteLaunch::isOn() || ! WebsiteLaunch::mayInaugurate($request)) {
            return response()->json(['closed' => false]);
        }

        SiteSetting::updateOrCreate(['group' => 'launch', 'key' => 'ceremony'], ['value' => '0']);
        SiteSetting::where('group', 'launch')->where('key', 'device_key_hash')->delete();
        activity()->causedBy($request->user())->log('Website inaugurated: launch ceremony completed');

        return response()->json(['closed' => true]);
    }
}
