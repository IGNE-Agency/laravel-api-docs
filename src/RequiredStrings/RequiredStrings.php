<?php

declare(strict_types=1);

namespace Igne\ApiDocs\RequiredStrings;

use Dedoc\Scramble\Contracts\AllRulesSchemasTransformer;
use Dedoc\Scramble\Support\Generator\Types\StringType;
use Dedoc\Scramble\Support\RuleTransforming\NormalizedRule;
use Dedoc\Scramble\Support\RuleTransforming\RuleTransformerContext;
use Dedoc\Scramble\Support\RuleTransforming\SchemaBag;

/**
 * Documents that a required string cannot be empty: `minLength: 1`.
 *
 * Laravel's `required` rule fails on an empty string, so the document only says what the validator
 * already does. A string that may be empty cannot be `required` (it is `nullable` or `present`) and
 * is left alone, as is a conditional rule such as `required_if`.
 *
 * It runs once every input has its schema, so the order of the rules does not matter and an input
 * that is a string through another rule (`email`, a rule object) is covered too. A minimum the
 * request states itself (`min`, the `Password` rule) is kept, and a list of allowed values needs
 * none.
 */
final class RequiredStrings implements AllRulesSchemasTransformer
{
    public function shouldHandle(NormalizedRule $rule): bool
    {
        return $rule->is('required');
    }

    public function transformAll(SchemaBag $schemaBag, NormalizedRule $rule, RuleTransformerContext $context): void
    {
        $schema = $schemaBag->get($context->field);

        if (! $schema instanceof StringType || $schema->min !== null || $schema->enum !== []) {
            return;
        }

        $schema->setMin(1);
    }
}
