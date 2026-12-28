<?php

declare(strict_types=1);

use Igne\ApiDocs\Testing\AssertsDocumentedResponses;

uses(AssertsDocumentedResponses::class);

// No package and no code gives the errors of this application a shape: they are Laravel's, and so is the document.

beforeEach(function () {
    $this->document = $this->document();
    $this->schemas = $this->document['components']['schemas'];
});

it('documents an error as Laravel answers it: a message, one schema per status', function () {
    $response = $this->document['paths']['/fixtures/articles/{article}']['put']['responses'];

    expect($response['423']['content'])->toBe(['application/json' => ['schema' => ['$ref' => '#/components/schemas/LockedError']]])
        // The message is all an error of Laravel has, so the error is the base under its own name.
        ->and($this->schemas['LockedError']['allOf'])->toBe([['$ref' => '#/components/schemas/ApiError']])
        ->and($response['401']['content']['application/json']['schema'])->toBe(['$ref' => '#/components/schemas/UnauthorizedError']);
});

it('documents a status the code aborts with as Laravel answers it', function () {
    $responses = $this->document['paths']['/fixtures/articles/{article}']['delete']['responses'];

    expect(array_keys($responses))->toBe([204, 409])
        ->and($responses['409']['content'])->toBe(['application/json' => ['schema' => ['$ref' => '#/components/schemas/ConflictError']]])
        ->and($this->schemas['ConflictError']['allOf'])->toBe([['$ref' => '#/components/schemas/ApiError']]);
});

it('documents the validation error as one schema for every request, as Laravel answers it', function () {
    $schema = $this->schemas['UnprocessableContentError'];
    $shared = ['application/json' => ['schema' => ['$ref' => '#/components/schemas/UnprocessableContentError']]];

    expect($this->document['paths']['/fixtures/articles/validated']['post']['responses']['422']['content'])->toBe($shared)
        ->and($this->document['paths']['/fixtures/password']['put']['responses']['422']['content'])->toBe($shared)
        ->and($schema['allOf'][0])->toBe(['$ref' => '#/components/schemas/ApiError'])
        ->and($schema['allOf'][1]['required'])->toBe(['errors'])
        // The inputs of a request are not named: what is answered for one holds for an input of any name.
        ->and($schema['allOf'][1]['properties'])->toBe(['errors' => ['type' => 'object', 'additionalProperties' => ['type' => 'array', 'items' => ['type' => 'string']]]])
        ->and(array_filter(array_keys($this->schemas), static fn (string $name): bool => str_ends_with($name, 'ValidationError')))->toBe([]);
});

it('documents what every error has in common once, as the base each error extends', function () {
    expect($this->schemas['ApiError'])->toMatchArray(['type' => 'object', 'properties' => ['message' => ['type' => 'string']], 'required' => ['message']])
        // Laravel answers no code: there are none to tell the errors apart, and none for the rule an input failed.
        ->and($this->schemas)->not->toHaveKey('ApiErrorCode')->not->toHaveKey('ValidationRuleCode');
});

it('matches what the application really answers', function () {
    $this->putJson('/api/fixtures/articles/1')->assertStatus(401)->assertExactJson(['message' => 'Unauthenticated.']);
    $this->postJson('/api/fixtures/articles/validated', [])->assertStatus(422)->assertJsonStructure(['message', 'errors' => ['title']]);

    // And the answers fit the document, read through the base an error extends.
    $this->assertDocumented($this->putJson('/api/fixtures/articles/1'), 'PUT', '/fixtures/articles/{article}');
    $this->assertDocumented($this->postJson('/api/fixtures/articles/validated', []), 'POST', '/fixtures/articles/validated');
});
