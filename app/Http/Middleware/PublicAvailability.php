<?php

namespace App\Http\Middleware;

use App\Models\SiteSetting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PublicAvailability
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->is('admin', 'admin/*', 'livewire/*') &&
            (string) SiteSetting::get('availability', 'offline', '0') === '1') {
            return response()->view('errors.review-maintenance', [], 503, [
                'Retry-After' => '600',
                'Cache-Control' => 'no-store',
            ]);
        }

        return $next($request);
    }
}
