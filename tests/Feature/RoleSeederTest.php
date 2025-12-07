<?php

use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

test('roles are created by seeder', function () {
    $this->artisan('db:seed', ['--class' => 'RoleSeeder']);

    expect(Role::where('name', 'Super Administrateur')->exists())->toBeTrue()
        ->and(Role::where('name', 'Administrateur Pédagogique')->exists())->toBeTrue()
        ->and(Role::where('name', 'Formateur')->exists())->toBeTrue()
        ->and(Role::where('name', 'Apprenant')->exists())->toBeTrue()
        ->and(Role::where('name', 'Auditeur')->exists())->toBeTrue();
});

test('permissions are created by seeder', function () {
    $this->artisan('db:seed', ['--class' => 'RoleSeeder']);

    expect(Permission::where('name', 'formations.*')->exists())->toBeTrue()
        ->and(Permission::where('name', 'users.manage')->exists())->toBeTrue()
        ->and(Permission::where('name', 'categories.*')->exists())->toBeTrue();
});

test('super admin has all permissions', function () {
    $this->artisan('db:seed', ['--class' => 'RoleSeeder']);

    $superAdmin = Role::where('name', 'Super Administrateur')->first();
    expect($superAdmin->permissions)->toHaveCount(Permission::count());
});

test('wildcard permissions work', function () {
    $this->artisan('db:seed', ['--class' => 'RoleSeeder']);

    $user = \App\Models\User::factory()->create();
    $user->assignRole('Formateur');

    expect($user->can('formations.view'))->toBeTrue()
        ->and($user->can('formations.create'))->toBeTrue()
        ->and($user->can('formations.edit'))->toBeTrue();
});
