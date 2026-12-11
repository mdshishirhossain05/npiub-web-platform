<?php

use App\Filament\Pages\WebsiteLaunch;
use App\Models\SiteSetting;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

/**
 * The owner's inauguration switch: a full-screen invitation over the home
 * page with one button and a ten-second countdown, closed for everyone once
 * the owner's browser finishes it.
 */
uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    config(['atlas.enabled' => true]);
});

function launchUser(bool $owner): User
{
    $user = User::create([
        'name' => $owner ? 'Owner' : 'Editor',
        'email' => ($owner ? 'owner' : 'editor').'@example.test',
        'password' => Hash::make('secret'),
        'is_active' => true,
    ]);
    $user->forceFill(['is_owner' => $owner])->save();
    $user->assignRole('super_admin');

    return $user;
}

function ceremony(bool $on): void
{
    SiteSetting::updateOrCreate(['group' => 'launch', 'key' => 'ceremony'], ['value' => $on ? '1' : '0']);
}

it('lets only the owner reach the launch switch', function () {
    $this->actingAs(launchUser(false));
    expect(WebsiteLaunch::canAccess())->toBeFalse();

    $this->actingAs(launchUser(true));
    expect(WebsiteLaunch::canAccess())->toBeTrue();
});

it('shows the Inaugurate button only to the owner while the ceremony is on', function () {
    $this->get('/')->assertOk()->assertDontSee('id="launch-ceremony"', false);

    ceremony(true);
    $this->actingAs(launchUser(true))->get('/')->assertOk()
        ->assertSee('id="launch-ceremony"', false)
        ->assertSee('Inaugurate')
        ->assertSee(route('launch.complete'), false);

    ceremony(false);
    $this->get('/')->assertOk()->assertDontSee('id="launch-ceremony"', false);
});

it('keeps every other visitor on a waiting screen until the inauguration, without a button', function () {
    ceremony(true);

    foreach (['/', '/faculty', '/contact'] as $path) {
        $this->get($path)->assertStatus(503)
            ->assertSee('The new website opens shortly')
            ->assertDontSee('data-launch-start', false)
            ->assertHeader('Cache-Control', 'no-store, private');
    }
    $this->get('/admin/login')->assertOk();
    $this->getJson(route('launch.status'))->assertOk()->assertJson(['on' => true]);

    $this->actingAs(launchUser(false))->get('/')->assertStatus(503);

    ceremony(false);
    auth()->logout();
    $this->getJson(route('launch.status'))->assertJson(['on' => false]);
    $this->get('/')->assertOk()->assertDontSee('The new website opens shortly');
});

it('closes the ceremony for everyone only when the owner finishes it', function () {
    ceremony(true);

    $this->postJson(route('launch.complete'))->assertOk()->assertJson(['closed' => false]);
    expect(WebsiteLaunch::isOn())->toBeTrue();

    $this->actingAs(launchUser(false))->postJson(route('launch.complete'))->assertJson(['closed' => false]);
    expect(WebsiteLaunch::isOn())->toBeTrue();

    $this->actingAs(launchUser(true))->postJson(route('launch.complete'))->assertJson(['closed' => true]);
    expect(WebsiteLaunch::isOn())->toBeFalse();
});
