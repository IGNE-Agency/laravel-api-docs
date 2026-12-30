<?php

declare(strict_types=1);

namespace Igne\ApiDocs\Patterns;

use ReflectionMethod;

/**
 * Reads the patterns a validation rule declares. There is no class to extend and no interface to
 * implement: a rule tells its patterns with one public method.
 *
 *     public function patterns(): array
 *
 * Each entry has a `code` and a `pattern`, as public properties of an object or as keys of an
 * array. The rule fails an input under the code of each pattern the value does not match.
 */
final class DeclaredPatterns
{
    /**
     * @return list<array{code: string, pattern: string}>  empty when the rule declares none
     */
    public static function of(mixed $rule): array
    {
        if (! is_object($rule) || ! method_exists($rule, 'patterns')) {
            return [];
        }

        $method = new ReflectionMethod($rule, 'patterns');

        if (! $method->isPublic() || $method->isStatic() || $method->getNumberOfRequiredParameters() > 0) {
            return [];
        }

        $declared = $rule->patterns();
        $patterns = [];

        foreach (is_iterable($declared) ? $declared : [] as $entry) {
            $entry = is_object($entry) ? get_object_vars($entry) : $entry;

            if (is_array($entry) && is_string($entry['code'] ?? null) && is_string($entry['pattern'] ?? null)) {
                $patterns[] = ['code' => $entry['code'], 'pattern' => $entry['pattern']];
            }
        }

        return $patterns;
    }
}
