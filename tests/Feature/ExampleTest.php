<?php

use App\Models\User;

test('the home page leads visitors to the login page', function () {
    $this->get(route('home'))->assertRedirect(route('login'));
});

test('a logged-in user goes from the login page to the dashboard', function () {
    $this->actingAs(User::factory()->create())->get(route('login'))->assertRedirect(route('dashboard'));
});
