<?php

declare(strict_types=1);

namespace Igne\ApiDocs\Patterns;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\ValidatorAwareRule;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;
use LogicException;

/**
 * A validation rule made of patterns, to use where a request would say `regex:`. Each pattern has
 * a code and a message of its own, so an input that fails tells which check it failed, and the
 * document lists the checks for a client ({@see PatternRequirements}).
 *
 * A pattern that does not match fails the input as a rule of its own, named by its code, the way
 * Laravel's `Password` rule fails `password.mixed`. So `$validator->failed()` holds the codes, and
 * whatever gives the errors of the application their shape reports them like any other rule.
 */
abstract class PatternRule implements ValidationRule, ValidatorAwareRule
{
    /**
     * A delimiter no pattern is written with, so a pattern needs no escaping to be used.
     */
    private const string DELIMITER = "\x01";

    private Validator $validator;

    /**
     * @return list<Pattern>
     */
    abstract public function patterns(): array;

    public function setValidator(Validator $validator): static
    {
        $this->validator = $validator;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        foreach ($this->patterns() as $pattern) {
            if ($this->matches($pattern, $value)) {
                continue;
            }

            // The message of the pattern is the fallback: one the request has for the code comes first.
            $line = Str::snake($pattern->code);

            if (! isset($this->validator->customMessages[$line])) {
                $this->validator->setCustomMessages([$line => $pattern->message]);
            }

            $this->validator->addFailure($attribute, $pattern->code);
        }
    }

    /**
     * As Laravel's `regex` rule: only a string or a number can match.
     *
     * The pattern is read as a client reads it: with the `u` flag, and with `$` as the very end
     * of the value (`D`), where PHP alone would let one line break follow.
     */
    private function matches(Pattern $pattern, mixed $value): bool
    {
        if (! is_string($value) && ! is_numeric($value)) {
            return false;
        }

        $matches = @preg_match(self::DELIMITER.$pattern->pattern.self::DELIMITER.'uD', (string) $value);

        // A pattern that does not compile is the fault of the rule. Any other failure comes from
        // the value (text that is not UTF-8, too long to match), and such a value does not match.
        if ($matches === false && preg_last_error() === PREG_INTERNAL_ERROR) {
            throw new LogicException("The pattern of [{$pattern->code}] is not a valid regular expression: {$pattern->pattern}");
        }

        return $matches === 1;
    }
}
