<?php

declare(strict_types=1);

namespace Igne\ApiDocs\Validation;

use Illuminate\Support\Facades\Lang;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\ValidationRuleParser;
use Illuminate\Validation\Validator;

/**
 * Builds the validation error as its worst case, to ask the application what it answers: one input
 * has failed every rule, so the answer shows all a client can get back. The same error stands for
 * every request; which inputs and rules a request has is not read.
 */
final class ValidationSamples
{
    /**
     * The input the worst case is built on.
     */
    public const string ANY_INPUT = 'input';

    private const string LOCALE = 'en';

    /**
     * Two errors whose answers are merged: one where the input failed every rule Laravel has a
     * message for, and one where it has a message added without a rule
     * (`ValidationException::withMessages()`, an `after()` hook).
     *
     * @return list<ValidationException>
     */
    public static function ofAnyRequest(): array
    {
        $everyRuleFailed = self::validator();
        $messageByHand = self::validator();

        // English: the framework ships it complete, a translation may lag behind.
        $lines = Lang::get('validation', [], self::LOCALE);

        foreach (is_array($lines) ? $lines : [] as $rule => $line) {
            // The group also holds the names of attributes and the messages of single inputs.
            if (is_string($rule) && ! in_array($rule, ['attributes', 'custom', 'values'], true)) {
                $everyRuleFailed->fail(self::ANY_INPUT, ValidationRuleParser::parse($rule)[0]);
            }
        }

        $messageByHand->errors()->add(self::ANY_INPUT, 'The '.self::ANY_INPUT.' field is invalid.');

        return array_values(array_filter(
            [new ValidationException($everyRuleFailed), new ValidationException($messageByHand)],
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
             */
            public function fail(string $attribute, string $rule): void
            {
                // First the message: reading the errors of a new validator resets its failed rules.
                $this->errors()->add($attribute, "The {$attribute} field failed the {$rule} rule.");
                $this->failedRules[$attribute][$rule] = [];
            }
        };
    }
}
