<?php

declare(strict_types=1);

use Igne\ApiDocs\Tests\Fixtures\Slug;
use Illuminate\Support\Facades\Validator;

it('passes a value that matches every pattern', function () {
    expect(Validator::make(['slug' => 'my-article-2'], ['slug' => [new Slug]])->passes())->toBeTrue();
});

it('fails each pattern the value does not match as a rule of its own, named by its code and with its message', function () {
    $validator = Validator::make(['slug' => '2 Articles'], ['slug' => [new Slug]]);

    expect($validator->fails())->toBeTrue()
        ->and($validator->failed())->toBe(['slug' => ['slug.characters' => [], 'slug.start' => []]])
        ->and($validator->errors()->get('slug'))->toBe([
            'The slug may only have lowercase letters, digits and dashes.',
            'The slug must start with a letter.',
        ]);
});

it('fails only the pattern that does not match', function () {
    $validator = Validator::make(['slug' => '2-articles'], ['slug' => [new Slug]]);

    expect($validator->fails())->toBeTrue()
        ->and($validator->failed())->toBe(['slug' => ['slug.start' => []]]);
});

it('leaves the message to the request when it has one for the code', function () {
    $validator = Validator::make(['slug' => '2-articles'], ['slug' => [new Slug]], ['slug.slug.start' => 'Begin with a letter.']);

    expect($validator->errors()->get('slug'))->toBe(['Begin with a letter.']);
});
