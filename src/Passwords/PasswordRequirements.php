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
 * The patterns stay within what JavaScript reads without flags, so they use ASCII classes where the
 * rule itself uses Unicode ones: the API remains the authority on a password. What only the server
 * can check (`uncompromised()`, the rules added with `rules()`) is not documented.
 */
final class PasswordRequirements implements RuleTransformer
{
    /**
     * Per property of the rule: the requirement as a client checks it.
     *
     * @var array<string, array{code: string, pattern: string}>
     */
    private const array REQUIREMENTS = [
        'letters' => ['code' => 'password.letters', 'pattern' => '[A-Za-z]'],
        'mixedCase' => ['code' => 'password.mixed', 'pattern' => '(?=.*[a-z])(?=.*[A-Z])'],
        'numbers' => ['code' => 'password.numbers', 'pattern' => '[0-9]'],
        'symbols' => ['code' => 'password.symbols', 'pattern' => '[^A-Za-z0-9]'],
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

        $rules = array_values(array_filter(
            self::REQUIREMENTS,
            static fn (string $property): bool => $properties->boolean($property) === true,
            ARRAY_FILTER_USE_KEY,
        ));

        if ($rules !== []) {
            $schema->setExtensionProperty('rules', $rules);
        }

        return $schema;
    }
}
