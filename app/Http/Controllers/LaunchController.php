<?php

namespace App\Http\Controllers;

use App\Filament\Pages\WebsiteLaunch;
use App\Models\SiteSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LaunchController extends Controller
{
    /** Polled by the waiting screen: has the site been inaugurated yet? */
    public function status(): JsonResponse
    {
        return response()->json(['on' => WebsiteLaunch::isOn()])->header('Cache-Control', 'no-store');
    }

    /** Called by the countdown when it ends: the owner's browser closes the ceremony for everyone. */
    public function complete(Request $request): JsonResponse
    {
        if (! $request->user()?->is_owner) {
            return response()->json(['closed' => false]);
        }

        SiteSetting::updateOrCreate(['group' => 'launch', 'key' => 'ceremony'], ['value' => '0']);
        activity()->causedBy($request->user())->log('Website inaugurated: launch ceremony completed');

        return response()->json(['closed' => true]);
    }
}
