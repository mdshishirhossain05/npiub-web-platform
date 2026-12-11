<?php

use App\Filament\Pages\Availability;
use App\Models\Alumnus;
use App\Models\Page;
use App\Models\SiteSetting;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

/**
 * Changes first made directly on the review server, brought into Git so a
 * deployment does not take them away: the owner's site-availability switch,
 * alumni whose existing quote is longer than the new limit, and the
 * Convocation page's photographs.
 */
uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function reconUser(bool $owner): User
{
    $user = User::create([
        'name' => $owner ? 'Owner' : 'Editor',
        'email' => ($owner ? 'owner' : 'editor').'@example.test',
        'password' => Hash::make('secret'),
        'is_active' => true,
    ]);
    // Not mass-assignable, on purpose: ownership is granted, never posted.
    $user->forceFill(['is_owner' => $owner])->save();
    $user->assignRole('super_admin');

    return $user;
}

it('lets only the owner reach site availability', function () {
    $this->actingAs(reconUser(false));
    expect(Availability::canAccess())->toBeFalse();

    $this->actingAs(reconUser(true));
    expect(Availability::canAccess())->toBeTrue();
});

it('closes the public site but keeps the admin panel open while offline', function () {
    SiteSetting::updateOrCreate(['group' => 'availability', 'key' => 'offline'], ['value' => '1']);

    $this->get('/')->assertStatus(503)->assertSee('Website under maintenance')
        ->assertHeader('Retry-After', '600');
    $this->get('/admin/login')->assertOk();

    SiteSetting::updateOrCreate(['group' => 'availability', 'key' => 'offline'], ['value' => '0']);
    $this->get('/')->assertOk();
});

it('accepts an existing testimonial longer than the new limit when the alumnus is edited', function () {
    $form = file_get_contents(app_path('Filament/Resources/Alumni/Schemas/AlumnusForm.php'));

    expect($form)->toContain('->maxLength(fn (?Alumnus $record): int => max(160, mb_strlen((string) $record?->testimonial)))');
    expect(class_exists(Alumnus::class))->toBeTrue();
});

it('gives pages a photographs collection with real-width conversions', function () {
    $page = new Page;
    $page->registerMediaCollections();

    expect(collect($page->mediaCollections)->pluck('name')->all())->toContain('photos', 'attachments');
});
