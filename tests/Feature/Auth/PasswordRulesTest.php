<?php

use Illuminate\Contracts\Validation\UncompromisedVerifier;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

test('on the server a password needs 8 characters with letters and numbers', function (string $password, bool $passes) {
    $this->app['env'] = 'production';

    // The leak check calls an outside service: here nothing is leaked.
    $this->mock(UncompromisedVerifier::class)->shouldReceive('verify')->andReturnTrue();

    expect(Validator::make(['password' => $password], ['password' => Password::defaults()])->passes())->toBe($passes);
})->with([
    'letters and numbers' => ['teacher2027', true],
    'eight characters' => ['teach123', true],
    'too short' => ['teach12', false],
    'no numbers' => ['teacheronly', false],
    'no letters' => ['1234567890', false],
]);
