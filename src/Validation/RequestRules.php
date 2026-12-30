<?php

declare(strict_types=1);

namespace Igne\ApiDocs\Validation;

use Dedoc\Scramble\Contracts\AllRulesSchemasTransformer;
use Dedoc\Scramble\Support\OperationExtensions\RulesEvaluator\RuleType;
use Dedoc\Scramble\Support\RuleTransforming\NormalizedRule;
use Dedoc\Scramble\Support\RuleTransforming\RuleTransformerContext;
use Dedoc\Scramble\Support\RuleTransforming\SchemaBag;
use Dedoc\Scramble\Support\Type\ObjectType;
use Igne\ApiDocs\Patterns\DeclaredPatterns;
use Illuminate\Validation\Rules\Password;

/**
 * Records the validation rules of the request Scramble is documenting. No schema is changed.
 *
 * Scramble reads the rules of an operation before it runs the operation transformers, so the rules
 * wait in a static property until the transformer that documents the validation error takes them.
 * The input of a rule is not kept: the validation error does not name the inputs of a request.
 *
 * Laravel's `Password` rule is kept as the rule itself: it reports what it failed on in a way of
 * its own, so the application is asked about it separately ({@see FailedPassword}).
 *
 * @phpstan-type Rules list<array{0: string, 1: list<mixed>, 2?: true}> the name of a rule, its class or a code; its parameters; true when the validator keeps the name as it is
 */
final class RequestRules implements AllRulesSchemasTransformer
{
    /**
     * @var Rules
     */
    private static array $rules = [];

    /**
     * @var list<Password>
     */
    private static array $passwords = [];

    public function shouldHandle(NormalizedRule $rule): bool
    {
        return true;
    }

    public function transformAll(SchemaBag $schemaBag, NormalizedRule $rule, RuleTransformerContext $context): void
    {
        $value = $rule->getRule();

        // A rule of patterns fails as one rule per pattern, each named by its code.
        if (($patterns = DeclaredPatterns::of($value)) !== []) {
            foreach ($patterns as $pattern) {
                self::$rules[] = [$pattern['code'], [], true];
            }

            return;
        }

        // The Password rule reports its requirements in a way of its own: the application is asked about it by itself.
        if ($value instanceof Password) {
            self::$passwords[] = $value;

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
    }

    /**
     * The rules of the operation being documented and its `Password` rules, which are then forgotten.
     *
     * @return array{0: Rules, 1: list<Password>}
     */
    public static function take(): array
    {
        $taken = [self::$rules, self::$passwords];
        self::$rules = self::$passwords = [];

        return $taken;
    }
}
