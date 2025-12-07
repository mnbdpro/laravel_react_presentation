<?php

use App\Models\User;

test('user can have profile fields', function () {
    $user = User::factory()->create([
        'avatar' => 'avatar.jpg',
        'bio' => 'Test bio',
        'phone' => '+33123456789',
        'job_title' => 'Developer',
        'organization' => 'Test Corp',
    ]);

    expect($user->avatar)->toBe('avatar.jpg');
    expect($user->bio)->toBe('Test bio');
    expect($user->phone)->toBe('+33123456789');
    expect($user->job_title)->toBe('Developer');
    expect($user->organization)->toBe('Test Corp');
});

test('user profile fields are fillable', function () {
    $user = User::create([
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'avatar' => 'avatar.jpg',
        'bio' => 'Test bio',
        'phone' => '+33123456789',
        'job_title' => 'Developer',
        'organization' => 'Test Corp',
    ]);

    expect($user->avatar)->toBe('avatar.jpg');
    expect($user->bio)->toBe('Test bio');
});
