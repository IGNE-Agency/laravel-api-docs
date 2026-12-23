<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

function headersOf(array $operation): array
{
    return array_column(array_filter($operation['parameters'] ?? [], static fn (array $parameter): bool => $parameter['in'] === 'header'), 'name');
}

beforeEach(function () {
    $this->document = $this->document();
});

it('documents the errors a middleware declares for a route on that route only', function () {
    expect($this->document['paths']['/fixtures/lounge']['get']['responses'])->toHaveKey('423')
        ->and(array_keys($this->document['paths']['/fixtures/lobby']['get']['responses']))->toBe([204]);
});

it('documents the 404 of the route model binding only on a route that has a parameter to bind', function () {
    expect($this->document['paths']['/fixtures/pings/{ping}']['get']['responses'])->toHaveKey('404')
        ->and($this->document['paths']['/fixtures/pings']['get']['responses'])->not->toHaveKey('404');
});

it('documents the 419, and no XSRF header, on an operation that changes state on a route with the CSRF check', function () {
    $operation = $this->document['paths']['/fixtures/profile']['put'];

    expect($operation['responses'])->toHaveKey('419')
        ->and(headersOf($operation))->toBe([]);
});

it('documents no 419 on an operation that only reads, on an excepted path or on a route without the check', function (string $path, string $method) {
    expect($this->document['paths'][$path][$method]['responses'])->not->toHaveKey('419');
})->with([
    'reads' => ['/fixtures/profile', 'get'],
    'excepted' => ['/fixtures/webhook', 'post'],
    'no check' => ['/fixtures/articles', 'post'],
]);

it('leaves the security schemes to Scramble', function () {
    expect($this->document['components'])->not->toHaveKey('securitySchemes')
        ->and($this->document['paths']['/fixtures/articles/{article}']['put'])->not->toHaveKey('security');
});

it('follows a response contract to the class that is bound to it, and documents what that answers a JSON client', function () {
    $responses = $this->document['paths']['/fixtures/articles/{article}/publish']['post']['responses'];

    // The empty 202 of the bound class; no 200 for the contract that only throws for a JSON client.
    expect($responses)->toHaveKey('202')
        ->and($responses['202'])->not->toHaveKey('content')
        ->and($responses)->not->toHaveKey('200');
});

it('follows a call to an object that is called itself, as an action class is', function () {
    expect($this->document['paths']['/fixtures/articles/{article}/publish']['post']['responses'])->toHaveKey('423');
});

it('documents the password defaults of the application: the lengths, and each required kind of character as a rule of its own', function () {
    expect($this->document['components']['schemas']['UpdatePasswordRequest']['properties']['password'])->toEqual([
        'type' => 'string',
        'minLength' => 10,
        'maxLength' => 64,
        'x-rules' => [
            ['code' => 'password.letters', 'pattern' => '\\p{L}'],
            ['code' => 'password.mixed', 'pattern' => '(\\p{Ll}+.*\\p{Lu})|(\\p{Lu}+.*\\p{Ll})'],
            ['code' => 'password.numbers', 'pattern' => '\\p{N}'],
            ['code' => 'password.symbols', 'pattern' => '\\p{Z}|\\p{S}|\\p{P}'],
        ],
    ]);
});

it('documents password patterns that, read with the u flag, judge a password as the rule does', function (string $password) {
    $patterns = array_column($this->document['components']['schemas']['UpdatePasswordRequest']['properties']['password']['x-rules'], 'pattern', 'code');

    // Per code: the rule that asks only that requirement.
    $rules = [
        'password.letters' => Password::min(1)->letters(),
        'password.mixed' => Password::min(1)->mixedCase(),
        'password.numbers' => Password::min(1)->numbers(),
        'password.symbols' => Password::min(1)->symbols(),
    ];

    foreach ($rules as $code => $rule) {
        expect(preg_match('/'.$patterns[$code].'/u', $password) === 1)
            ->toBe(Validator::make(['password' => $password], ['password' => $rule])->passes(), $code);
    }
})->with([
    'accented letters' => ['ÉÉÉÉééé1!'],
    'Greek letters and an Arabic digit' => ['Ωmegaω٣'],
    'a currency sign as the symbol' => ['Abc1€'],
    'a space as the symbol' => ['Abc 1'],
    'lower case only' => ['abcdef'],
    'digits only' => ['123456'],
    'symbols only' => ['!@#$%'],
]);

it('documents of a password rule written out in the request only what it asks', function () {
    $properties = $this->document['components']['schemas']['UpdatePasswordRequest']['properties'];

    expect($properties['pin'])->toEqual([
        'type' => 'string',
        'minLength' => 6,
        'x-rules' => [['code' => 'password.numbers', 'pattern' => '\\p{N}']],
    ])->and($properties['passphrase'])->toEqual(['type' => 'string', 'minLength' => 20]);
});

it('requires the input of a required password rule, and no other', function () {
    expect($this->document['components']['schemas']['UpdatePasswordRequest']['required'])
        ->toContain('recovery_password')
        ->not->toContain('pin');
});

it('documents the patterns of a pattern rule on its input, each with its code', function () {
    expect($this->document['components']['schemas']['StoreArticleRequest']['properties']['slug'])->toEqual([
        'type' => 'string',
        'x-rules' => [
            ['code' => 'slug.characters', 'pattern' => '^[a-z0-9-]+$'],
            ['code' => 'slug.start', 'pattern' => '^[a-z]'],
        ],
    ]);
});

it('documents that a required string cannot be empty, and leaves any other string alone', function () {
    $article = $this->document['components']['schemas']['StoreArticleRequest']['properties'];
    $password = $this->document['components']['schemas']['UpdatePasswordRequest']['properties'];

    expect($article['title'])->toEqual(['type' => 'string', 'minLength' => 1, 'maxLength' => 120])
        ->and($article['slug'])->not->toHaveKey('minLength')
        ->and(array_column($password, 'minLength'))->not->toContain(1);
});

it('lists the code of every x-rules check of the document once, in one schema', function () {
    $schema = $this->document['components']['schemas']['PatternRuleCode'];

    // `password.numbers` is a check of two inputs.
    expect($schema['type'])->toBe('string')
        ->and($schema['enum'])->toBe(['password.letters', 'password.mixed', 'password.numbers', 'password.symbols', 'slug.characters', 'slug.start']);
});

it('writes the same document every time', function () {
    expect($this->document())->toBe($this->document);
});
