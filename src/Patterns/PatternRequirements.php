<?php

declare(strict_types=1);

namespace Igne\ApiDocs\Patterns;

use Dedoc\Scramble\Contracts\RuleTransformer;
use Dedoc\Scramble\Support\Generator\Types\StringType;
use Dedoc\Scramble\Support\Generator\Types\Type;
use Dedoc\Scramble\Support\RuleTransforming\NormalizedRule;
use Dedoc\Scramble\Support\RuleTransforming\RuleTransformerContext;

/**
 * Documents the patterns of a {@see PatternRule} on its input: each becomes an entry of `x-rules`
 * with its `code` and its `pattern`, so a client checks them one by one and names the one that
 * failed. The code is the one the validation error answers for that check.
 *
 * No `pattern` is set on the input: one expression cannot tell which check failed. A rule Scramble
 * could only read from the source has no patterns to ask for and is left alone.
 */
final class PatternRequirements implements RuleTransformer
{
    public function shouldHandle(NormalizedRule $rule): bool
    {
        return $rule->getRule() instanceof PatternRule;
    }

    public function toSchema(Type $previous, NormalizedRule $rule, RuleTransformerContext $context): Type
    {
        $patterns = $rule->getRule();

        if (! $patterns instanceof PatternRule) {
            return $previous;
        }

        // Only a string can match a pattern, also where the request does not say `string` itself.
        $schema = $previous instanceof StringType ? $previous : (new StringType)->addProperties($previous);

        $schema->setExtensionProperty('rules', [
            ...(array) $previous->getExtensionProperty('rules'),
            ...array_map(
                static fn (Pattern $pattern): array => ['code' => $pattern->code, 'pattern' => $pattern->pattern],
                $patterns->patterns(),
            ),
        ]);

        return $schema;
    }
}
