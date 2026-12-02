<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia;

it('renders the welcome page with shared guest props', function () {
    $response = $this->get(route('home'));

    $response
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('welcome')
            ->where('name', config('app.name'))
            ->where('auth.user', null)
        );
});

it('shares the authenticated user in Inertia props on the welcome page', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('home'));

    $response
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('welcome')
            ->where('auth.user.id', $user->id)
            ->where('auth.user.email', $user->email)
        );
});

it('returns 200 on the healthcheck endpoint', function () {
    $this->get('/up')->assertOk();
});
