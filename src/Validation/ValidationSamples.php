<?php

declare(strict_types=1);

namespace Igne\ApiDocs\Validation;

use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\ValidationRuleParser;
use Illuminate\Validation\Validator;

/**
 * Builds the validation error of a request as its worst case, to ask the application what it
 * answers: one input has failed every rule of the request, so the answer shows every rule a client
 * can get back. The inputs of the request are not named.
 *
 * @phpstan-import-type Rules from RequestRules
 */
final class ValidationSamples
{
    /**
     * The input the worst case is built on.
     */
    public const string ANY_INPUT = 'input';

    private const string LOCALE = 'en';

    /**
     * The errors whose answers are merged: one where the input failed every rule, one where it has
     * a message added without a rule (`ValidationException::withMessages()`, an `after()` hook),
     * and one per `Password` rule of the request, failed as Laravel reports it.
     *
     * @param  Rules  $rules
     * @param  list<Password>  $passwords
     * @return list<ValidationException>
     */
    public static function of(array $rules, array $passwords = []): array
    {
        $everyRuleFailed = self::validator();
        $messageByHand = self::validator();
        $failed = [];

        foreach ($rules as $recorded) {
            [$rule, $parameters] = $recorded;

            // The validator keeps the class of a rule object and a code as they are.
            $keepsItsName = isset($recorded[2]) || str_contains($rule, '\\');
            $name = $keepsItsName ? $rule : ValidationRuleParser::parse($rule)[0];

            // A rule without a message never fails by itself: `nullable`, `sometimes`, `bail`.
            if (isset($failed[$name]) || (! $keepsItsName && ! self::hasMessage($name))) {
                continue;
            }

            $everyRuleFailed->fail(self::ANY_INPUT, $name, array_map(strval(...), array_values(array_filter($parameters, is_scalar(...)))));
            $failed[$name] = true;
        }

        $messageByHand->errors()->add(self::ANY_INPUT, 'The '.self::ANY_INPUT.' field is invalid.');

        return array_values(array_filter(
            [new ValidationException($everyRuleFailed), new ValidationException($messageByHand), ...array_map(FailedPassword::of(...), $passwords)],
            static fn (ValidationException $exception): bool => $exception->validator->errors()->isNotEmpty(),
        ));
    }

    /**
     * A validator whose failures are set by hand instead of found by validating.
     */
    private static function validator(): Validator
    {
        return new class(app('translator'), [], []) extends Validator
        {
            /**
             * The message is unique per rule: the validator keeps a message of an input only once,
             * and an answer tells the rules of an input apart by their messages.
             *
             * @param  list<string>  $parameters
             */
            public function fail(string $attribute, string $rule, array $parameters): void
            {
                // First the message: reading the errors of a new validator resets its failed rules.
                $this->errors()->add($attribute, "The {$attribute} field failed the {$rule} rule.");
                $this->failedRules[$attribute][$rule] = $parameters;
            }
        };
    }

    /**
     * Only a rule with a message can fail. English first: the framework ships it complete, a
     * translation may lag behind.
     */
    public static function hasMessage(string $rule): bool
    {
        $line = 'validation.'.Str::snake($rule);

        return Lang::has($line, self::LOCALE) || Lang::has($line);
    }
}
