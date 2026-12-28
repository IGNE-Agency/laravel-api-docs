<?php

declare(strict_types=1);

namespace Igne\ApiDocs\Validation;

use Closure;

/**
 * Turns the schema of the worst-case validation answer into the schema of a real one: the worst
 * case names one made-up input and the rules of one request, a real answer names the inputs of its
 * request and may hold a rule of any request.
 */
final class ValidationSchema
{
    /**
     * Rewrites the object that has the input of the worst case as a member, wherever it sits in
     * the answer: what the answer holds for that input becomes `additionalProperties`, so it
     * holds for an input of any name, and no input is required.
     *
     * The fixed values the answer holds for the input are the rules it failed. They are handed to
     * `$ruleCodes`, and what it returns stands in their place: the link to all of them.
     *
     * @param  array<string, mixed>  $schema
     * @param  Closure(list<string>): array<string, mixed>  $ruleCodes
     * @return array<string, mixed>
     */
    public static function perInput(array $schema, Closure $ruleCodes): array
    {
        $ofAnyInput = $schema['properties'][ValidationSamples::ANY_INPUT] ?? null;

        if ($ofAnyInput !== null) {
            unset($schema['properties'][ValidationSamples::ANY_INPUT], $schema['required']);

            return array_filter(
                [...$schema, 'additionalProperties' => self::withRuleCodes($ofAnyInput, $ruleCodes)],
                static fn (mixed $member): bool => $member !== [],
            );
        }

        foreach ($schema['properties'] ?? [] as $member => $property) {
            $schema['properties'][$member] = self::perInput($property, $ruleCodes);
        }

        return $schema;
    }

    /**
     * The rule an input failed is a fixed value of the error itself or of its first object, through
     * any list. A fixed value further in is the parameter of one rule (the `other` of `same`), and
     * no fixed value of the error of any rule.
     *
     * @param  array<string, mixed>  $schema
     * @param  Closure(list<string>): array<string, mixed>  $ruleCodes
     * @return array<string, mixed>
     */
    private static function withRuleCodes(array $schema, Closure $ruleCodes): array
    {
        if (($fixed = self::fixedValues($schema)) !== null) {
            return $ruleCodes($fixed);
        }

        if (isset($schema['items'])) {
            $schema['items'] = self::withRuleCodes($schema['items'], $ruleCodes);
        }

        foreach ($schema['properties'] ?? [] as $member => $property) {
            $fixed = self::fixedValues($property);
            $schema['properties'][$member] = $fixed !== null ? $ruleCodes($fixed) : self::withoutFixedValues($property);
        }

        return $schema;
    }

    /**
     * @param  array<string, mixed>  $schema
     * @return array<string, mixed>
     */
    private static function withoutFixedValues(array $schema): array
    {
        unset($schema['const'], $schema['enum']);

        foreach (['items', 'additionalProperties'] as $inner) {
            if (is_array($schema[$inner] ?? null)) {
                $schema[$inner] = self::withoutFixedValues($schema[$inner]);
            }
        }

        foreach ($schema['properties'] ?? [] as $member => $property) {
            $schema['properties'][$member] = self::withoutFixedValues($property);
        }

        return $schema;
    }

    /**
     * @param  array<string, mixed>  $schema
     * @return list<string>|null  null when the schema is no fixed string
     */
    private static function fixedValues(array $schema): ?array
    {
        return match (true) {
            ($schema['type'] ?? null) !== 'string' => null,
            isset($schema['enum']) => array_values($schema['enum']),
            isset($schema['const']) => [$schema['const']],
            default => null,
        };
    }
}
