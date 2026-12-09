<?php

declare(strict_types=1);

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

it('documents the XSRF header and the 419 on an operation that changes state on a route with the CSRF check', function () {
    $operation = $this->document['paths']['/fixtures/profile']['put'];

    expect(headersOf($operation))->toBe(['X-XSRF-TOKEN'])
        ->and($operation['responses'])->toHaveKey('419');
});

it('documents neither on an operation that only reads, on an excepted path or on a route without the check', function (string $path, string $method) {
    $operation = $this->document['paths'][$path][$method];

    expect(headersOf($operation))->toBe([])
        ->and($operation['responses'])->not->toHaveKey('419');
})->with([
    'reads' => ['/fixtures/profile', 'get'],
    'excepted' => ['/fixtures/webhook', 'post'],
    'no check' => ['/fixtures/articles', 'post'],
]);

it('documents how a client authenticates on a route behind auth, and nothing on a public route', function () {
    expect($this->document['paths']['/fixtures/articles/{article}']['put']['security'])->toBe([['session' => []]])
        ->and($this->document['components']['securitySchemes'])->toHaveKey('session')
        ->and($this->document['paths']['/fixtures/articles']['get'])->not->toHaveKey('security');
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
            ['code' => 'password.letters', 'pattern' => '[A-Za-z]'],
            ['code' => 'password.mixed', 'pattern' => '(?=.*[a-z])(?=.*[A-Z])'],
            ['code' => 'password.numbers', 'pattern' => '[0-9]'],
            ['code' => 'password.symbols', 'pattern' => '[^A-Za-z0-9]'],
        ],
    ]);
});

it('documents of a password rule written out in the request only what it asks', function () {
    $properties = $this->document['components']['schemas']['UpdatePasswordRequest']['properties'];

    expect($properties['pin'])->toEqual([
        'type' => 'string',
        'minLength' => 6,
        'x-rules' => [['code' => 'password.numbers', 'pattern' => '[0-9]']],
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

it('writes the same document every time', function () {
    expect($this->document())->toBe($this->document);
});
