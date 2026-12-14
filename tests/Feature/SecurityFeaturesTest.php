<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('stores newly registered passwords as hashes', function () {
    $password = 'StrongPass123';

    $this->post(route('register'), [
        'name' => 'Test Customer',
        'email' => 'security-test@example.com',
        'phone' => '081234567890',
        'address' => 'Jl. Pengujian No. 1',
        'password' => $password,
        'password_confirmation' => $password,
    ])->assertRedirect(route('home'));

    $user = User::where('email', 'security-test@example.com')->firstOrFail();

    expect($user->password)->not->toBe($password);
    expect(Hash::check($password, $user->password))->toBeTrue();
});

it('requires an enrolled user to complete two-factor authentication before accessing account routes', function () {
    $user = User::create([
        'name' => '2FA Customer',
        'email' => 'two-factor-test@example.com',
        'password' => Hash::make('StrongPass123'),
        'role' => 'customer',
    ]);

    $user->forceFill([
        'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
        'two_factor_recovery_codes' => [Hash::make('ABCDE-12345')],
        'two_factor_confirmed_at' => now(),
    ])->save();

    $this->actingAs($user)
        ->get(route('my-orders'))
        ->assertRedirect(route('two-factor.challenge'));

    $this->post(route('two-factor.verify'), [
        'recovery_code' => 'ABCDE-12345',
    ])->assertRedirect(route('my-orders'));

    expect($user->fresh()->two_factor_recovery_codes)->toBe([]);
});

it('requires administrators to enroll in two-factor authentication before accessing protected pages', function () {
    $admin = User::create([
        'name' => 'Test Administrator',
        'email' => 'admin-security-test@example.com',
        'password' => Hash::make('StrongPass123'),
        'role' => 'admin',
    ]);

    $this->actingAs($admin)
        ->get(route('home'))
        ->assertRedirect(route('two-factor.settings'));
});
