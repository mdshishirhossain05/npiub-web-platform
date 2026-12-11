<?php

use App\Models\User;
use App\Notifications\ResetPasswordNow;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Auth\Notifications\ResetPassword;
use Filament\Auth\Pages\PasswordReset\RequestPasswordReset;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('builds the reset email to run on the sync connection, not the queue', function () {
    $n = app(ResetPassword::class, ['token' => 'abc']);

    expect($n)->toBeInstanceOf(ResetPasswordNow::class)
        ->and($n->connection)->toBe('sync');
});

it('sends the reset link from the panel when a member of staff asks for one', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $user = User::create(['name' => 'Staff', 'email' => 'staff@example.test', 'password' => Hash::make('x'), 'is_active' => true]);
    $user->assignRole('super_admin');
    Notification::fake();

    filament()->setCurrentPanel(filament()->getPanel('admin'));
    Livewire::test(RequestPasswordReset::class)->fillForm(['email' => 'staff@example.test'])->call('request');

    Notification::assertSentTo($user, ResetPasswordNow::class, fn ($n) => $n->connection === 'sync');
});
