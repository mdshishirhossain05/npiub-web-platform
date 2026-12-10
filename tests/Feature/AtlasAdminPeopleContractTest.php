<?php

use App\Filament\Resources\AcademicCouncil\AcademicCouncilResource;
use App\Filament\Resources\Advisers\AdviserResource;
use App\Filament\Resources\FacultyMembers\FacultyMemberResource;
use App\Filament\Resources\Officers\OfficerResource;
use App\Filament\Resources\Offices\OfficeResource;
use App\Filament\Resources\Syndicate\SyndicateResource;
use App\Filament\Resources\Trustees\TrusteeResource;
use App\Filament\Resources\Officers\Pages\EditOfficer;
use App\Models\Page;
use App\Models\Person;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole('super_admin');
    $this->actingAs($admin);
});

it('keeps all seven people resources and their full profile forms accessible', function (string $resource) {
    $this->get($resource::getUrl('index'))->assertOk();
    $this->get($resource::getUrl('create'))->assertOk()
        ->assertSee('Academic qualifications')
        ->assertSee('WhatsApp number')
        ->assertSee('CV (PDF)')
        ->assertSee('Publication status');
})->with([
    TrusteeResource::class,
    AcademicCouncilResource::class,
    SyndicateResource::class,
    AdviserResource::class,
    OfficeResource::class,
    OfficerResource::class,
    FacultyMemberResource::class,
]);

it('edits a linked office seat without changing its primary profile', function () {
    config(['atlas.enabled' => true]);
    $primary = Person::create(['name' => 'Test primary person', 'slug' => 'admin-contract-primary', 'type' => Person::TYPE_FACULTY, 'position' => 'Professor', 'is_active' => true]);
    $office = Page::create(['title' => 'Test office', 'slug' => 'admin-contract-office', 'menu_group' => Page::GROUP_OFFICES, 'is_published' => true]);
    $seat = Person::create(['name' => 'Test primary person', 'slug' => 'admin-contract-seat', 'type' => Person::TYPE_OFFICER, 'position' => 'Officer', 'same_person_id' => $primary->id, 'is_active' => true]);
    Livewire::test(EditOfficer::class, ['record' => $seat->getRouteKey()])
        ->assertFormFieldExists('office_page_id')
        ->assertFormFieldExists('is_active')
        ->set('data.office_page_id', $office->id)
        ->set('data.whatsapp', '01700000000')
        ->set('data.is_active', false)
        ->call('save')
        ->assertHasNoErrors();
    expect($seat->fresh()->office_page_id)->toBe($office->id)
        ->and($seat->fresh()->is_active)->toBeFalse()
        ->and($seat->fresh()->whatsapp)->toBe('01700000000')
        ->and($primary->fresh()->is_active)->toBeTrue()
        ->and($primary->fresh()->whatsapp)->toBeNull();
    $this->get('/officers/admin-contract-seat')->assertNotFound();
});
