<?php

declare(strict_types=1);

use Igne\ApiDocs\Testing\AssertsDocumentedResponses;
use Igne\ApiDocs\Tests\Fixtures\CodedErrorsServiceProvider;

uses(AssertsDocumentedResponses::class);

// The application answers its errors in a format this package has never heard of. Nothing describes it: the
// package asks the application, and documents what comes back.

beforeEach(function () {
    $this->document = $this->document();
    $this->schemas = $this->document['components']['schemas'];
});

it('documents an error in the format of the application, named after the fixed value that tells it apart', function () {
    $response = $this->document['paths']['/fixtures/articles/{article}']['put']['responses']['423'];

    expect($response['content'])->toBe([CodedErrorsServiceProvider::CONTENT_TYPE => ['schema' => ['$ref' => '#/components/schemas/ArticleLockedError']]])
        // The error is the base and what it adds: its own code, and the message only some errors have.
        ->and($this->schemas['ArticleLockedError']['allOf'])->toBe([
            ['$ref' => '#/components/schemas/ApiError'],
            [
                'type' => 'object',
                'properties' => ['code' => ['type' => 'string', 'const' => 'article_locked'], 'message' => ['type' => 'string']],
                'required' => ['message'],
            ],
        ])
        // The description of the error is the docblock of its exception class.
        ->and($this->schemas['ArticleLockedError']['description'])->toBe('The article is being edited by someone else. Try again once they are done.');
});

it('reads the description of an error from a docblock of one line too', function () {
    expect($this->schemas['ArticleHasCommentsError']['description'])->toBe('The article still has comments. Delete them first.');
});

it('tells the errors of one status apart by the member that is fixed and different in each', function () {
    $schema = $this->document['paths']['/fixtures/articles']['post']['responses']['403']['content'][CodedErrorsServiceProvider::CONTENT_TYPE]['schema'] ?? null;

    expect($this->schemas['ApiErrorCode']['enum'])->toContain('article_locked', 'unauthorized', 'not_found', 'unprocessable_content')
        // What every error has in common is the base, and its code is one of the codes.
        ->and($this->schemas['ApiError'])->toMatchArray([
            'type' => 'object',
            'properties' => ['code' => ['$ref' => '#/components/schemas/ApiErrorCode']],
            'required' => ['code'],
        ])
        ->and($schema)->toBe(['$ref' => '#/components/schemas/ForbiddenError']);
});

it('documents the validation error as one schema for every request, in the format of the application', function () {
    $schema = $this->schemas['UnprocessableContentError']['allOf'][1];
    $shared = [CodedErrorsServiceProvider::CONTENT_TYPE => ['schema' => ['$ref' => '#/components/schemas/UnprocessableContentError']]];

    expect($this->document['paths']['/fixtures/articles/validated']['post']['responses']['422']['content'])->toBe($shared)
        ->and($this->document['paths']['/fixtures/password']['put']['responses']['422']['content'])->toBe($shared)
        ->and($schema['properties']['code'])->toBe(['type' => 'string', 'const' => 'unprocessable_content'])
        // The inputs of a request are not named, and the rule an input failed is one of the rules of the API.
        ->and($schema['properties']['fields'])->toBe([
            'type' => 'object',
            'additionalProperties' => ['type' => 'array', 'items' => ['$ref' => '#/components/schemas/ValidationRuleCode']],
        ])
        ->and(array_filter(array_keys($this->schemas), static fn (string $name): bool => str_ends_with($name, 'ValidationError')))->toBe([]);
});

it('lists the rules an input can fail: the ones of the requests, not every rule Laravel has', function () {
    expect($this->schemas['ValidationRuleCode']['enum'])->toBe([
        'between', 'confirmed', 'integer', 'max',
        // The Password rule fails as itself; its kinds of character are the checks `x-rules` gives a client.
        'password', 'password.letters', 'password.mixed', 'password.numbers', 'password.symbols',
        'required',
        // A pattern rule fails under the code of each pattern, not under its class.
        'slug.characters', 'slug.start',
        'string',
    ]);
});

it('holds every code an input lists under x-rules', function () {
    $listed = [];
    $collect = function (array $node) use (&$collect, &$listed): void {
        foreach ($node as $member => $value) {
            if ($member === 'x-rules') {
                $listed = [...$listed, ...array_column($value, 'code')];
            } elseif (is_array($value)) {
                $collect($value);
            }
        }
    };
    $collect($this->document);

    expect(array_values(array_unique($listed)))
        ->toEqualCanonicalizing(['password.letters', 'password.mixed', 'password.numbers', 'password.symbols', 'slug.characters', 'slug.start'])
        ->each->toBeIn($this->schemas['ValidationRuleCode']['enum']);
});

it('matches what the application really answers', function () {
    $this->putJson('/api/fixtures/articles/1')
        ->assertStatus(401)
        ->assertHeader('Content-Type', CodedErrorsServiceProvider::CONTENT_TYPE)
        ->assertExactJson(['code' => 'unauthorized']);

    // And the answers fit the document, read through the base an error extends.
    $this->assertDocumented($this->putJson('/api/fixtures/articles/1'), 'PUT', '/fixtures/articles/{article}');
    $this->assertDocumented($this->postJson('/api/fixtures/articles/validated', []), 'POST', '/fixtures/articles/validated');

    $this->assertDocumented(
        $this->postJson('/api/fixtures/articles/validated', ['title' => 'A title', 'slug' => '1 Slug'])
            ->assertStatus(422)
            ->assertExactJson(['code' => 'unprocessable_content', 'fields' => ['slug' => ['slug.characters', 'slug.start']]]),
        'POST',
        '/fixtures/articles/validated',
    );
});
