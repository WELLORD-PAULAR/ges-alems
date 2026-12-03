<?php

use App\Models\Enrollment;
use App\Models\User;

test('guest cannot download an enrollment pdf', function () {
    $enrollment = Enrollment::factory()->create();

    $this->get(route('enrollments.pdf', $enrollment))
        ->assertRedirect(route('login'));
});

test('teacher can download an enrollment pdf', function () {
    $teacher = User::factory()->teacher()->create();
    $enrollment = Enrollment::factory()->create();

    $response = $this->actingAs($teacher)
        ->get(route('enrollments.pdf', $enrollment));

    $response->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    expect($response->headers->get('Content-Disposition'))
        ->toContain('attachment; filename="enrollment_')
        ->and($response->getContent())->toStartWith('%PDF-');
});

test('admin can download an enrollment pdf without optional detail records', function () {
    $admin = User::factory()->admin()->create();
    $enrollment = Enrollment::factory()->create([
        'lrn' => null,
        'learning_modality' => null,
    ]);

    $response = $this->actingAs($admin)
        ->get(route('enrollments.pdf', $enrollment));

    $response->assertOk();
    expect($response->getContent())->toStartWith('%PDF-');
});

