<?php

use App\Models\User;
use App\Models\UserConsent;

test('user can have consents', function () {
    $user = User::factory()->create();
    $consent = UserConsent::factory()->create(['user_id' => $user->id]);

    expect($user->consents)->toHaveCount(1);
    expect($user->consents->first()->id)->toBe($consent->id);
});

test('consent belongs to user', function () {
    $user = User::factory()->create();
    $consent = UserConsent::factory()->create(['user_id' => $user->id]);

    expect($consent->user->id)->toBe($user->id);
});

test('consent has correct fillable fields', function () {
    $consent = UserConsent::factory()->create([
        'consent_type' => 'data_processing',
        'granted' => true,
        'ip_address' => '127.0.0.1',
    ]);

    expect($consent->consent_type)->toBe('data_processing')
        ->and($consent->granted)->toBeTrue()
        ->and($consent->ip_address)->toBe('127.0.0.1');
});
