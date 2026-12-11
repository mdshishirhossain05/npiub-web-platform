<?php

namespace App\Http\Middleware;

use App\Filament\Pages\WebsiteLaunch;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * While the inauguration is pending, only the owner sees the site (and the
 * Inaugurate button on the home page). Everyone else gets a waiting screen
 * that opens the site by itself the moment the owner's countdown ends, so
 * nobody can open the new website before the inauguration.
 */
class LaunchGate
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('admin', 'admin/*', 'livewire/*', 'launch/*', 'filament/*')
            || ! WebsiteLaunch::isOn()
            || WebsiteLaunch::mayInaugurate($request)) {
            return $next($request);
        }

        return response()->view('launch-waiting', [], 503, [
            'Retry-After' => '300',
            'Cache-Control' => 'no-store',
        ]);
    }
}
