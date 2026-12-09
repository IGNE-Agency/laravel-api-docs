<?php

declare(strict_types=1);

beforeEach(function () {
    $this->document = $this->document();
});

it('leaves the security of the document to the application that documents its own', function () {
    $scheme = ['type' => 'http', 'description' => 'A token of the application.', 'scheme' => 'bearer'];

    expect($this->document['components']['securitySchemes'])->toBe(['http' => $scheme])
        ->and($this->document['security'])->toBe([['http' => []]])
        ->and($this->document['paths']['/fixtures/articles/{article}']['put'])->not->toHaveKey('security');
});
