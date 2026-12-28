<?php

declare(strict_types=1);

use Igne\ApiDocs\Patterns\Pattern;
use Igne\ApiDocs\Patterns\PatternRule;
use Igne\ApiDocs\Tests\Fixtures\Slug;
use Illuminate\Support\Facades\Validator;

it('passes a value that matches every pattern', function () {
    expect(Validator::make(['slug' => 'my-article-2'], ['slug' => [new Slug]])->passes())->toBeTrue();
});

it('fails each pattern the value does not match as a rule of its own, named by its code and with its message', function () {
    $validator = Validator::make(['slug' => '2 Articles'], ['slug' => [new Slug]]);

    expect($validator->fails())->toBeTrue()
        ->and($validator->failed())->toBe(['slug' => ['slug.characters' => [], 'slug.start' => []]])
        ->and($validator->errors()->get('slug'))->toBe([
            'The slug may only have lowercase letters, digits and dashes.',
            'The slug must start with a letter.',
        ]);
});

it('fails only the pattern that does not match', function () {
    $validator = Validator::make(['slug' => '2-articles'], ['slug' => [new Slug]]);

    expect($validator->fails())->toBeTrue()
        ->and($validator->failed())->toBe(['slug' => ['slug.start' => []]]);
});

it('leaves the message to the request when it has one for the code', function () {
    $validator = Validator::make(['slug' => '2-articles'], ['slug' => [new Slug]], ['slug.slug.start' => 'Begin with a letter.']);

    expect($validator->errors()->get('slug'))->toBe(['Begin with a letter.']);
});

function patternRuleOf(string $code, string $pattern): PatternRule
{
    return new class($code, $pattern) extends PatternRule
    {
        public function __construct(private readonly string $code, private readonly string $pattern) {}

        public function patterns(): array
        {
            return [new Pattern($this->code, $this->pattern, 'Not as asked.')];
        }
    };
}

it('reads a pattern with the u flag, so a letter of any script is a letter', function (string $name) {
    $rule = patternRuleOf('letters_only', '^\p{L}+$');

    expect(Validator::make(['name' => $name], ['name' => [$rule]])->passes())->toBeTrue();
})->with(['abc', 'É', 'Ωmega', 'Пароль']);

it('still fails what a pattern with a Unicode class does not match', function () {
    $validator = Validator::make(['name' => 'É1'], ['name' => [patternRuleOf('letters_only', '^\p{L}+$')]]);

    expect($validator->fails())->toBeTrue()
        ->and($validator->failed())->toBe(['name' => ['letters_only' => []]]);
});

it('reads $ as the very end of the value, as a client does', function () {
    $validator = Validator::make(['name' => "abc\n"], ['name' => [patternRuleOf('letters_only', '^\p{L}+$')]]);

    expect($validator->fails())->toBeTrue()
        ->and($validator->failed())->toBe(['name' => ['letters_only' => []]]);
});

it('fails text that is not UTF-8 under the code of the pattern', function () {
    $validator = Validator::make(['name' => "\xC3\x28"], ['name' => [patternRuleOf('letters_only', '^\p{L}+$')]]);

    expect($validator->fails())->toBeTrue()
        ->and($validator->failed())->toBe(['name' => ['letters_only' => []]]);
});

it('fails a value too long to match under the code of the pattern', function () {
    $validator = Validator::make(
        ['name' => str_repeat('1', 5000).'a'],
        ['name' => [patternRuleOf('digits_only', '^([0-9]+)+$')]],
    );

    expect($validator->fails())->toBeTrue()
        ->and($validator->failed())->toBe(['name' => ['digits_only' => []]]);
});

it('blames a pattern that is no regular expression', function () {
    $rule = patternRuleOf('broken', '(');

    expect(fn () => Validator::make(['name' => 'abc'], ['name' => [$rule]])->passes())
        ->toThrow(LogicException::class, 'The pattern of [broken] is not a valid regular expression: (');
});
