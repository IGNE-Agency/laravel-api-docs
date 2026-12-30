<?php

declare(strict_types=1);

namespace Igne\ApiDocs\Tests\Fixtures;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\ValidatorAwareRule;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;

/**
 * A rule of patterns as plain Laravel: it extends nothing and implements nothing of this package,
 * or of any other. It tells its patterns with `patterns()` and fails the input under the code of
 * each pattern the value does not match.
 */
final class Slug implements ValidationRule, ValidatorAwareRule
{
    private Validator $validator;

    /**
     * @return list<array{code: string, pattern: string, message: string}>
     */
    public function patterns(): array
    {
        return [
            ['code' => 'slug.characters', 'pattern' => '^[a-z0-9-]+$', 'message' => 'The :attribute may only have lowercase letters, digits and dashes.'],
            ['code' => 'slug.start', 'pattern' => '^[a-z]', 'message' => 'The :attribute must start with a letter.'],
        ];
    }

    public function setValidator(Validator $validator): static
    {
        $this->validator = $validator;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        foreach ($this->patterns() as $pattern) {
            if (is_string($value) && preg_match('/'.$pattern['pattern'].'/u', $value) === 1) {
                continue;
            }

            $this->validator->setCustomMessages([Str::snake($pattern['code']) => $pattern['message']]);
            $this->validator->addFailure($attribute, $pattern['code']);
        }
    }
}
