<?php

declare(strict_types=1);

use Igne\ApiDocs\Validation\FailedPassword;
use Igne\ApiDocs\Validation\ValidationSamples;
use Illuminate\Contracts\Validation\UncompromisedVerifier;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

const INPUT = ValidationSamples::ANY_INPUT;

it('reports every requirement the Password rule asks, in the words Laravel gives each', function () {
    $rule = Password::min(10)->max(64)->letters()->mixedCase()->numbers()->symbols();

    // A control character is a string with no letter, no number and no symbol, and it is too short.
    $real = Validator::make([INPUT => "\x7f"], [INPUT => [$rule]]);
    $real->fails();

    $sample = FailedPassword::of($rule)->validator;

    expect($sample->failed())->toBe($real->failed())->toBe([INPUT => [Password::class => []]])
        ->and($sample->getRules())->toBe([INPUT => [$rule]])
        ->and($sample->errors()->get(INPUT))->toEqualCanonicalizing([
            __('validation.string', ['attribute' => INPUT]),
            __('validation.max.string', ['attribute' => INPUT, 'max' => 64]),
            ...$real->errors()->get(INPUT),
        ]);
});

it('reports a leaked password without looking one up', function () {
    $this->app->bind(UncompromisedVerifier::class, fn () => throw new LogicException('No password is looked up to document one.'));

    $messages = FailedPassword::of(Password::min(8)->uncompromised())->validator->errors()->get(INPUT);

    expect($messages)->toBe([
        __('validation.string', ['attribute' => INPUT]),
        __('validation.min.string', ['attribute' => INPUT, 'min' => 8]),
        __('validation.password.uncompromised', ['attribute' => INPUT]),
    ]);
});

it('reports a rule added to the Password rule: by its own message when it has a name, and one message for those without', function () {
    $rule = Password::min(8)->rules(['starts_with:1', 'sometimes', static fn () => null]);

    expect(FailedPassword::of($rule)->validator->errors()->get(INPUT))->toBe([
        __('validation.string', ['attribute' => INPUT]),
        __('validation.min.string', ['attribute' => INPUT, 'min' => 8]),
        __('validation.starts_with', ['attribute' => INPUT, 'values' => '1']),
        'The '.INPUT.' field failed a rule added to the password rule.',
    ]);
});
