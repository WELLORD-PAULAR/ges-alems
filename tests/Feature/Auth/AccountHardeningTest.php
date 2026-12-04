<?php

use App\Models\User;
use Laravel\Fortify\Features;

test('public registration is disabled', function () {
    expect(Features::enabled(Features::registration()))->toBeFalse();

    $this->get('/register')->assertNotFound();
    $this->post('/register')->assertNotFound();
});

test('unverified admins are sent to the verification prompt', function () {
    $admin = User::factory()->admin()->unverified()->create();

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertRedirect(route('verification.notice'));
});

test('unverified teachers are sent to the verification prompt', function () {
    $teacher = User::factory()->teacher()->unverified()->create();

    $this->actingAs($teacher)
        ->get(route('teacher.dashboard'))
        ->assertRedirect(route('verification.notice'));
});

test('unverified staff cannot open the verification module', function () {
    $teacher = User::factory()->teacher()->unverified()->create();

    $this->actingAs($teacher)
        ->get(route('verification.index'))
        ->assertRedirect(route('verification.notice'));
});

test('verified admins reach the admin dashboard', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk();
});

test('verified teachers reach the teacher dashboard', function () {
    $teacher = User::factory()->teacher()->create();

    $this->actingAs($teacher)
        ->get(route('teacher.dashboard'))
        ->assertOk();
});
