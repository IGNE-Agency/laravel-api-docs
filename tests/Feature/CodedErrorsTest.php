<?php

declare(strict_types=1);

use Igne\ApiDocs\Tests\Fixtures\CodedErrorsServiceProvider;

// The application answers its errors in a format this package has never heard of. Nothing describes it: the
// package asks the application, and documents what comes back.

beforeEach(function () {
    $this->document = $this->document();
    $this->schemas = $this->document['components']['schemas'];
});

it('documents an error in the format of the application, named after the fixed value that tells it apart', function () {
    $response = $this->document['paths']['/fixtures/articles/{article}']['put']['responses']['423'];

    expect($response['content'])->toBe([CodedErrorsServiceProvider::CONTENT_TYPE => ['schema' => ['$ref' => '#/components/schemas/ArticleLockedError']]])
        ->and($this->schemas['ArticleLockedError']['properties'])->toBe([
            'code' => ['type' => 'string', 'const' => 'article_locked'],
            'message' => ['type' => 'string'],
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
        ->and($this->schemas['ApiError']['discriminator']['propertyName'])->toBe('code')
        ->and($schema)->toBe(['$ref' => '#/components/schemas/ForbiddenError']);
});

it('documents the validation error as one schema for every request, in the format of the application', function () {
    $schema = $this->schemas['UnprocessableContentError'];
    $shared = [CodedErrorsServiceProvider::CONTENT_TYPE => ['schema' => ['$ref' => '#/components/schemas/UnprocessableContentError']]];

    expect($this->document['paths']['/fixtures/articles/validated']['post']['responses']['422']['content'])->toBe($shared)
        ->and($this->document['paths']['/fixtures/password']['put']['responses']['422']['content'])->toBe($shared)
        ->and($schema['properties']['code'])->toBe(['type' => 'string', 'const' => 'unprocessable_content'])
        // The inputs of a request are not named, and the rules are the ones Laravel has, not the ones of a request.
        ->and($schema['properties']['fields'])->not->toHaveKey('properties')
        ->and($schema['properties']['fields']['additionalProperties']['items']['enum'])->toContain('required', 'string', 'max', 'between')
        ->and(array_filter(array_keys($this->schemas), static fn (string $name): bool => str_ends_with($name, 'ValidationError')))->toBe([]);
});

it('matches what the application really answers', function () {
    $this->putJson('/api/fixtures/articles/1')
        ->assertStatus(401)
        ->assertHeader('Content-Type', CodedErrorsServiceProvider::CONTENT_TYPE)
        ->assertExactJson(['code' => 'unauthorized']);
});
