<?php

use App\Models\Guardian;
use App\Models\User;

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->actingAs($this->owner);
});

test('guardians are found by name', function () {
    Guardian::factory()->create(['organization_id' => $this->owner->organization_id, 'name' => 'Ali Hassan']);
    Guardian::factory()->create(['organization_id' => $this->owner->organization_id, 'name' => 'Mona Said']);

    $this->getJson(route('guardians.search', ['q' => 'hass']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Ali Hassan');
});

test('guardians are found by the phone typed locally', function () {
    Guardian::factory()->create(['organization_id' => $this->owner->organization_id, 'name' => 'Ali', 'phone' => '+201012345678']);
    Guardian::factory()->create(['organization_id' => $this->owner->organization_id, 'name' => 'Mona', 'phone' => '+201112345678']);

    $this->getJson(route('guardians.search', ['q' => '0101234']))
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.phone', '01012345678');
});

test('only guardians of the organization are returned', function () {
    Guardian::factory()->create(['name' => 'Ali Foreign']);

    $this->getJson(route('guardians.search', ['q' => 'Ali']))->assertJsonCount(0, 'data');
});

test('a term shorter than two characters returns nothing', function () {
    Guardian::factory()->create(['organization_id' => $this->owner->organization_id, 'name' => 'Ali']);

    $this->getJson(route('guardians.search', ['q' => 'A']))->assertJsonCount(0, 'data');
});

test('the result is limited to eight guardians', function () {
    Guardian::factory()->count(12)->create(['organization_id' => $this->owner->organization_id, 'name' => 'Same Name']);

    $this->getJson(route('guardians.search', ['q' => 'Same']))->assertJsonCount(8, 'data');
});

test('guests cannot search', function () {
    auth()->logout();

    $this->getJson(route('guardians.search', ['q' => 'Ali']))->assertUnauthorized();
});
