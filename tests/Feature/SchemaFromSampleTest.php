<?php

declare(strict_types=1);

use Igne\ApiDocs\Errors\SchemaFromSample;

it('keeps one flat anyOf when a merged schema is merged again, as each route adds its sample', function () {
    $text = ['type' => 'string'];
    $null = ['type' => 'null'];

    $schema = SchemaFromSample::merge([$text, $null]);
    foreach (range(1, 3) as $route) {
        $schema = SchemaFromSample::merge([$schema, $null]);
        $schema = SchemaFromSample::merge([$schema, $text]);
    }

    expect($schema)->toBe(['anyOf' => [$text, $null]]);
});

it('merges the members of one type inside an anyOf', function () {
    $schema = SchemaFromSample::merge([
        SchemaFromSample::merge([['type' => 'string', 'const' => 'not_found'], ['type' => 'null']]),
        ['type' => 'string', 'const' => 'gone'],
    ]);

    expect($schema)->toBe(['anyOf' => [['type' => 'string', 'enum' => ['not_found', 'gone']], ['type' => 'null']]]);
});
