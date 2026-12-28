<?php

declare(strict_types=1);

namespace Igne\ApiDocs\Passwords;

use Dedoc\Scramble\Contracts\RuleTransformer;
use Dedoc\Scramble\Support\Generator\Types\StringType;
use Dedoc\Scramble\Support\Generator\Types\Type;
use Dedoc\Scramble\Support\RuleTransforming\NormalizedRule;
use Dedoc\Scramble\Support\RuleTransforming\RuleTransformerContext;
use Illuminate\Validation\Rules\Password;

/**
 * Documents what Laravel's `Password` rule asks of an input, written out in the request or taken
 * from the application's `Password::defaults()`.
 *
 * The lengths become `minLength` and `maxLength`. Each kind of character the rule requires becomes
 * an entry of `x-rules`, so a client checks them one by one and names the one that failed; the
 * `code` is the key of Laravel's message for it (`validation.password.mixed`). No `pattern` is set
 * on the input: one expression for all requirements cannot tell which of them failed.
 *
 * The patterns are the ones the rule checks, with the same Unicode classes, and a client reads them
 * with the `u` flag as the rule does: `É` is a letter and `€` a symbol on both sides. What only the
 * server can check (`uncompromised()`, the rules added with `rules()`) is not documented.
 */
final class PasswordRequirements implements RuleTransformer
{
    /**
     * Per property of the rule: the requirement as a client checks it.
     *
     * @var array<string, array{code: string, pattern: string}>
     */
    private const array REQUIREMENTS = [
        'letters' => ['code' => 'password.letters', 'pattern' => '\\p{L}'],
        'mixedCase' => ['code' => 'password.mixed', 'pattern' => '(\\p{Ll}+.*\\p{Lu})|(\\p{Lu}+.*\\p{Ll})'],
        'numbers' => ['code' => 'password.numbers', 'pattern' => '\\p{N}'],
        'symbols' => ['code' => 'password.symbols', 'pattern' => '\\p{Z}|\\p{S}|\\p{P}'],
    ];

    public function shouldHandle(NormalizedRule $rule): bool
    {
        return $rule->instanceOf(Password::class);
    }

    public function toSchema(Type $previous, NormalizedRule $rule, RuleTransformerContext $context): Type
    {
        // The rule only passes a string, also where the request does not say `string` itself.
        $schema = $previous instanceof StringType ? $previous : (new StringType)->addProperties($previous);
        $properties = $rule->properties();

        if (($min = $properties->integer('min')) !== null) {
            $schema->setMin($min);
        }

        if (($max = $properties->integer('max')) !== null) {
            $schema->setMax($max);
        }

        // `Password::required()` is the rule and `required` in one.
        if ($properties->boolean('required') === true) {
            $schema->setAttribute('required', true);
        }

        $rules = self::requirements($rule);

        if ($rules !== []) {
            $schema->setExtensionProperty('rules', $rules);
        }

        return $schema;
    }

    /**
     * The codes of the kinds of character the rule requires, as `x-rules` lists them.
     *
     * @return list<string>
     */
    public static function codes(NormalizedRule $rule): array
    {
        return array_column(self::requirements($rule), 'code');
    }

    /**
     * @return list<array{code: string, pattern: string}>
     */
    private static function requirements(NormalizedRule $rule): array
    {
        $properties = $rule->properties();

        return array_values(array_filter(
            self::REQUIREMENTS,
            static fn (string $property): bool => $properties->boolean($property) === true,
            ARRAY_FILTER_USE_KEY,
        ));
    }
}
