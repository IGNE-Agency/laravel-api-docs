<?php

declare(strict_types=1);

namespace Igne\ApiDocs\Validation;

use Dedoc\Scramble\Contracts\AllRulesSchemasTransformer;
use Dedoc\Scramble\Support\OperationExtensions\RulesEvaluator\RuleType;
use Dedoc\Scramble\Support\RuleTransforming\NormalizedRule;
use Dedoc\Scramble\Support\RuleTransforming\RuleTransformerContext;
use Dedoc\Scramble\Support\RuleTransforming\SchemaBag;
use Dedoc\Scramble\Support\Type\ObjectType;
use Igne\ApiDocs\Passwords\PasswordRequirements;
use Igne\ApiDocs\Patterns\PatternRule;
use Illuminate\Validation\Rules\Password;

/**
 * Records the validation rules of the request Scramble is documenting. No schema is changed.
 *
 * Scramble reads the rules of an operation before it runs the operation transformers, so the rules
 * wait in a static property until the transformer that documents the validation error takes them.
 * The input of a rule is not kept: the validation error does not name the inputs of a request.
 *
 * @phpstan-type Rules list<array{0: string, 1: list<mixed>, 2?: true}> the name of a rule, its class or a code; its parameters; true when the validator keeps the name as it is
 */
final class RequestRules implements AllRulesSchemasTransformer
{
    /**
     * @var Rules
     */
    private static array $rules = [];

    public function shouldHandle(NormalizedRule $rule): bool
    {
        return true;
    }

    public function transformAll(SchemaBag $schemaBag, NormalizedRule $rule, RuleTransformerContext $context): void
    {
        $value = $rule->getRule();

        // A rule of patterns fails as one rule per pattern, each named by its code.
        if ($value instanceof PatternRule) {
            foreach ($value->patterns() as $pattern) {
                self::$rules[] = [$pattern->code, [], true];
            }

            return;
        }

        // A rule Scramble could only read from the source is a RuleType around the type of its object.
        $identity = match (true) {
            is_string($value) => $value,
            $value instanceof RuleType => $value->type instanceof ObjectType ? $value->type->name : null,
            default => $value::class,
        };

        if ($identity !== null) {
            self::$rules[] = [$identity, array_values($rule->getParameters())];
        }

        // The checks of a password a client makes itself, by the codes `x-rules` lists them under.
        if (config('api-docs.passwords') === true && $rule->instanceOf(Password::class)) {
            foreach (PasswordRequirements::codes($rule) as $code) {
                self::$rules[] = [$code, [], true];
            }
        }
    }

    /**
     * The rules of the operation being documented, which are then forgotten.
     *
     * @return Rules
     */
    public static function take(): array
    {
        [$rules, self::$rules] = [self::$rules, []];

        return $rules;
    }
}
