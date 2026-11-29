<?php

namespace App\Http\Controllers;

use App\Models\Alumnus;
use App\Models\Department;
use App\Models\Event;
use App\Models\Faculty;
use App\Models\GalleryAlbum;
use App\Models\News;
use App\Models\Notice;
use App\Models\Page;
use App\Models\Person;
use App\Models\Program;
use App\Models\Research;
use App\Support\SectionPages;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class SitemapController extends Controller
{
    public function index(): Response
    {
        $xml = Cache::remember('sitemap.xml', now()->addHours(6), function () {
            $urls = [];
            $add = function (string $path, $lastmod = null, string $freq = 'weekly', string $priority = '0.6') use (&$urls) {
                $urls[$path] = [
                    'loc' => url($path),
                    'lastmod' => $lastmod ? Carbon::parse($lastmod)->toAtomString() : null,
                    'freq' => $freq,
                    'priority' => $priority,
                ];
            };

            // Static / index routes
            $add('/', null, 'daily', '1.0');
            foreach (['academics', 'faculty/deans', 'administration', 'academic-calendar', 'about', 'admissions', 'faculty', 'notices', 'news', 'events', 'research', 'alumni', 'galleries', 'downloads', 'contact', 'navigation/directory', 'tuition-fees', 'financial-aid', 'admission-undergraduate', 'admission-graduate'] as $p) {
                $add('/'.$p, null, 'weekly', '0.7');
            }

            // Section heading rows are skipped: their addresses are already
            // listed above, and the one that is not — the deans row, keyed
            // faculty-deans while its page lives at /faculty/deans — is not a
            // page at all. See SectionPages::isHeading().
            Page::where('is_published', true)->get(['slug', 'updated_at'])
                ->reject(fn ($m) => SectionPages::isHeading((string) $m->slug))
                ->each(fn ($m) => $add('/'.$m->slug, $m->updated_at, 'monthly', '0.5'));
            Faculty::where('is_active', true)->get(['slug', 'updated_at'])->each(fn ($m) => $add('/academics/'.$m->slug, $m->updated_at, 'monthly', '0.7'));
            Department::where('is_active', true)->get(['slug', 'updated_at'])->each(fn ($m) => $add('/departments/'.$m->slug, $m->updated_at, 'monthly', '0.8'));
            Program::where('is_active', true)->get(['slug', 'updated_at'])->each(fn ($m) => $add('/programmes/'.$m->slug, $m->updated_at, 'monthly', '0.8'));
            Alumnus::where('is_active', true)->get(['slug', 'updated_at'])->each(fn ($m) => $add('/alumni/'.$m->slug, $m->updated_at, 'monthly', '0.5'));
            Person::where('is_active', true)->with('samePerson')->get()->each(fn ($m) => $add('/'.ltrim(Str::after($m->profileUrl(), url('/')), '/'), $m->updated_at, 'monthly', '0.5'));
            Notice::where('status', 'published')->get(['slug', 'updated_at'])->each(fn ($m) => $add('/notices/'.$m->slug, $m->updated_at, 'weekly', '0.6'));
            News::where('status', 'published')->get(['slug', 'updated_at'])->each(fn ($m) => $add('/news/'.$m->slug, $m->updated_at, 'weekly', '0.6'));
            Event::where('status', 'published')->get(['slug', 'updated_at'])->each(fn ($m) => $add('/events/'.$m->slug, $m->updated_at, 'weekly', '0.5'));
            Research::where('status', 'published')->get(['slug', 'updated_at'])->each(fn ($m) => $add('/research/'.$m->slug, $m->updated_at, 'monthly', '0.5'));
            GalleryAlbum::where('is_active', true)->get(['slug', 'updated_at'])->each(fn ($m) => $add('/galleries/'.$m->slug, $m->updated_at, 'monthly', '0.4'));

            return view('sitemap', compact('urls'))->render();
        });

        return response($xml, 200, ['Content-Type' => 'application/xml']);
    }
}
