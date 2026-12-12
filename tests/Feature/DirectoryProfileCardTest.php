<?php

use App\Models\Person;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;

uses(RefreshDatabase::class);

it('renders one profile link, one arrow and contact actions only when present', function () {
    $with = Person::create(['name' => 'Ada Rahman', 'slug' => 'ada-rahman', 'type' => Person::TYPE_FACULTY, 'position' => 'Lecturer',
        'designation' => 'Lecturer', 'email' => 'ada@example.test', 'contact' => '01700000000', 'linkedin' => 'linkedin.com/in/ada', 'is_active' => true]);
    $without = Person::create(['name' => 'Bina Karim', 'slug' => 'bina-karim', 'type' => Person::TYPE_TRUSTEE, 'position' => 'Member', 'is_active' => true]);

    $html = Blade::render('<x-atlas.profile-card :person="$p" eyebrow="Computer Science" />', ['p' => $with]);

    expect(substr_count($html, 'class="profile-card__link"'))->toBe(1)
        ->and($html)->not->toContain('↗')
        ->and($html)->toContain('mailto:ada@example.test')
        ->and($html)->toContain('tel:')
        ->and($html)->toContain('href="https://linkedin.com/in/ada"')
        ->and($html)->toContain('profile-card__initials');

    $bare = Blade::render('<x-atlas.profile-card :person="$p" :eyebrow="$p->position" title="" data-member-search="Bina Member" />', ['p' => $without]);

    expect($bare)->not->toContain('profile-card__contact')
        ->and($bare)->toContain('data-member-search="Bina Member"')
        // The eyebrow is not repeated as the title line.
        ->and(substr_count($bare, 'Member<'))->toBe(1);
});

it('shows only name, designation and department, with contacts behind a three-dot menu', function () {
    $p = Person::create(['name' => 'Ada Rahman', 'slug' => 'ada-rahman', 'type' => Person::TYPE_FACULTY, 'position' => 'Lecturer',
        'designation' => 'Assistant Professor', 'specialization' => 'Machine learning', 'email' => 'ada@example.test', 'is_active' => true]);

    $html = Blade::render('<x-atlas.profile-card :person="$p" eyebrow="Computer Science" :meta="$p->specialization" quote="Teach well" />', ['p' => $p]);

    $name = strpos($html, 'Ada Rahman</a>');
    $title = strpos($html, 'Assistant Professor');
    $unit = strpos($html, 'Computer Science');
    $cta = strpos($html, 'View profile');

    expect($name)->toBeLessThan($title)
        ->and($title)->toBeLessThan($unit)
        ->and($unit)->toBeLessThan($cta)
        ->and($html)->toContain('<details class="profile-card__more">')
        ->and($html)->toContain('Contact options for Ada Rahman')
        ->and($html)->not->toContain('Machine learning')
        ->and($html)->not->toContain('Teach well');
});
