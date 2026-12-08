<?php

namespace App\Support;

use App\Models\MenuItem;
use App\Models\SiteSetting;

final class AtlasChrome
{
    public static function data(): array
    {
        $defaults = [
            'footer_explore' => [['label' => 'About NPIUB', 'url' => '/about'], ['label' => 'Academics', 'url' => '/academics'], ['label' => 'Admissions', 'url' => '/admissions'], ['label' => 'Research', 'url' => '/research'], ['label' => 'Notices', 'url' => '/notices']],
            'footer_offices' => [['label' => 'Vice-Chancellor', 'url' => '/office-vice-chancellor'], ['label' => 'Registrar', 'url' => '/office-registrar'], ['label' => 'Controller of Exams', 'url' => '/office-controller'], ['label' => 'Admission Office', 'url' => '/office-admission']],
        ];

        return ['crest' => Crest::at(150), 'groups' => MenuItem::tree('primary'), 'utilities' => MenuItem::tree('topbar'), 'directory' => PublicPageIndex::entries(), 'approval' => SiteSetting::get('site', 'topbar_text', 'UGC & Govt. Approved'),
            'footerLinks' => collect($defaults)->map(fn ($default, $key) => collect(json_decode((string) SiteSetting::get('site', $key), true) ?: $default)->filter(fn ($l) => filled($l['label'] ?? null) && filled($l['url'] ?? null))->values()->all())->all(),
            'footerAbout' => SiteSetting::get('site', 'footer_about', 'A private university committed to quality education, research and ethical graduates.'),
            'contact' => collect(['address', 'phone', 'phone_alt', 'email'])->mapWithKeys(fn ($key) => [$key => SiteSetting::get('contact', $key)])->merge(['phone_url' => Dial::tel(SiteSetting::get('contact', 'phone')), 'phone_alt_url' => Dial::tel(SiteSetting::get('contact', 'phone_alt')), 'email_url' => Dial::mailto(SiteSetting::get('contact', 'email'))])->all(),
            'credit' => ['developer' => config('branding.developer_name'), 'developerUrl' => config('branding.developer_url'), 'studio' => config('branding.studio_name'), 'studioUrl' => config('branding.studio_url')],
            'year' => now()->year, 'homeUrl' => config('atlas.enabled') ? url('/') : url('/campus-design')];
    }
}
