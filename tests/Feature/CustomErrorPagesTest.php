<?php

use App\Models\User;

test('not found responses use a custom page without debug details', function () {
    config(['app.debug' => false]);

    $this->get('/missing-slice-twelve-page')
        ->assertNotFound()
        ->assertSee('Page not found')
        ->assertDontSee('Whoops');
});

test('forbidden responses use a custom page without debug details', function () {
    config(['app.debug' => false]);
    $teacher = User::factory()->teacher()->create();

    $this->actingAs($teacher)
        ->get(route('admin.masterlist.index'))
        ->assertForbidden()
        ->assertSee('Access denied')
        ->assertDontSee('Whoops');
});
