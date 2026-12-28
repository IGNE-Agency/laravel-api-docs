<?php

declare(strict_types=1);

namespace Igne\ApiDocs\Validation;

/**
 * Turns the schema of the worst-case validation answer into the schema of a real one: the worst
 * case names one made-up input, a real answer names the inputs of its request.
 */
final class ValidationSchema
{
    /**
     * Rewrites the object that has the input of the worst case as a member, wherever it sits in
     * the answer: what the answer holds for that input becomes `additionalProperties`, so it
     * holds for an input of any name, and no input is required.
     *
     * @param  array<string, mixed>  $schema
     * @return array<string, mixed>
     */
    public static function perInput(array $schema): array
    {
        $ofAnyInput = $schema['properties'][ValidationSamples::ANY_INPUT] ?? null;

        if ($ofAnyInput !== null) {
            unset($schema['properties'][ValidationSamples::ANY_INPUT], $schema['required']);

            return array_filter(
                [...$schema, 'additionalProperties' => $ofAnyInput],
                static fn (mixed $member): bool => $member !== [],
            );
        }

        foreach ($schema['properties'] ?? [] as $member => $property) {
            $schema['properties'][$member] = self::perInput($property);
        }

        return $schema;
    }
}
