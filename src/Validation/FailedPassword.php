<?php

declare(strict_types=1);

namespace Igne\ApiDocs\Validation;

use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\ValidationRuleParser;
use Illuminate\Validation\Validator;

/**
 * Builds the validation error of Laravel's `Password` rule as Laravel reports it, to ask the
 * application what it answers: the input failed everything the rule asks.
 *
 * The rule checks its requirements on a validator of its own and hands back only their messages.
 * So the validator of the request holds the rule, knows one failed rule (its class) and has the
 * message of every requirement. Whether the answer names the requirements (`password.mixed`) or
 * only the rule (`password`) is up to the application, and nothing this package decides.
 *
 * The rule is never run: no password is checked or looked up.
 */
final class FailedPassword
{
    /**
     * Per requirement the rule can ask ({@see Password::appliedRules()}): the name Laravel fails
     * it under, in the order the rule reports them.
     */
    private const array REQUIREMENTS = [
        'mixedCase' => 'password.mixed',
        'letters' => 'password.letters',
        'symbols' => 'password.symbols',
        'numbers' => 'password.numbers',
        'uncompromised' => 'password.uncompromised',
    ];

    public static function of(Password $rule): ValidationException
    {
        $validator = new class(app('translator'), [], []) extends Validator
        {
            /**
             * @param  list<array{0: string, 1: list<mixed>}>  $failures  the name and the parameters of a rule
             */
            public function failAs(string $attribute, Password $rule, array $failures, bool $alsoWithoutName): void
            {
                foreach ($failures as [$name, $parameters]) {
                    $this->addFailure($attribute, $name, $parameters);
                }

                if ($alsoWithoutName) {
                    $this->errors()->add($attribute, "The {$attribute} field failed a rule added to the password rule.");
                }

                // What is left of the names: the rule on the input, and its class as the one rule that failed.
                $this->rules[$attribute] = [$rule];
                $this->failedRules[$attribute] = [$rule::class => []];
            }
        };

        $own = iterator_to_array($rule, false);
        $named = array_values(array_filter($own, is_string(...)));

        $validator->failAs(ValidationSamples::ANY_INPUT, $rule, self::failures($rule, $named), count($named) < count($own));

        return new ValidationException($validator);
    }

    /**
     * The rules the `Password` rule gives its own validator (`string`, `min:8`, a rule added by
     * name with `Password::rules()`), then the requirements it asks.
     *
     * @param  list<string>  $named
     * @return list<array{0: string, 1: list<mixed>}>
     */
    private static function failures(Password $rule, array $named): array
    {
        $failures = [];

        foreach ($named as $own) {
            [$name, $parameters] = ValidationRuleParser::parse($own);

            // A rule without a message never fails by itself: `sometimes`.
            if (ValidationSamples::hasMessage($name)) {
                $failures[] = [$name, $parameters];
            }
        }

        $asked = $rule->appliedRules();

        foreach (self::REQUIREMENTS as $requirement => $name) {
            if ($asked[$requirement] === true) {
                $failures[] = [$name, []];
            }
        }

        return $failures;
    }
}
