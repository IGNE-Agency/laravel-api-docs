# igne-agency/laravel-api-docs

The documentation rules of an IGNE API, as extensions for [Scramble](https://scramble.dedoc.co). Nobody writes documentation: the rules read the code of the application and of every package that registers routes, and produce the document.

Each rule applies to every route of the document, whoever registered it. A package registers and configures nothing.

## Requirements

- PHP 8.4
- Laravel 12 or 13
- dedoc/scramble 0.13.52 or a later 0.13 release

## Install

```bash
composer require igne-agency/laravel-api-docs
```

Every rule is on by default. To turn one off or to name things differently, publish the config:

```bash
php artisan vendor:publish --tag=api-docs-config
```

## The rules

| Config key | Folder in `src/` | What it adds to the document |
|---|---|---|
| `called_methods` | `CalledMethods` | The errors thrown by the methods an action calls, all the way down (controller, service, repository). The application's code is followed, and a package inside itself. A call to an action class (`$action($user)`) is followed too. |
| `bound_responses` | `Fortify` | The answer of a controller that answers through a response contract (`return app(LoginResponse::class)`, as Laravel Fortify does): the contract is followed to the class bound to it. |
| `packages` | `Packages` | A package with a controller on a route is read like the application, so its Resources keep the types of the values they take from other classes of the package. |
| `middleware` | `Middleware` | The errors the middleware of a route throws: a throttle, a check of the application or of a package, the CSRF 419, the model-binding 404. Kept per route. |
| `pagination` | `Pagination` | Named schemas for a paginated list (`PaginationLinks`, `PaginationMeta`, `Paginated<Resource>`). |
| `passwords` | `Passwords` | What Laravel's `Password` rule asks of an input, also when it comes from `Password::defaults()`: `minLength`, `maxLength`, and one `x-rules` entry (a `code` and a `pattern`) per required kind of character. |
| `patterns` | `Patterns` | The patterns of a validation rule that extends `PatternRule`: one `x-rules` entry (a `code` and a `pattern`) per pattern. See [A rule of coded patterns](#a-rule-of-coded-patterns). |
| `required_strings` | `RequiredStrings` | `minLength: 1` on a string input with the `required` rule, which Laravel fails on an empty string. A minimum the request states itself is kept; a `nullable` string is left alone. |
| `errors` | `Errors`, `Validation` | The error responses, as the application really answers them. `Validation` holds the part for the validation error. |

Each rule has a folder of its own, so the folder tells why a class is there. `Fortify` is named after the package it was written for; it reads any controller that answers through a contract of the container.

## Security

The package documents no security schemes: Scramble does. Its `security_strategy` in `config/scramble.php` applies a scheme to every route behind `auth` and marks the other routes public:

```php
'security_strategy' => [
    \Dedoc\Scramble\SecurityDocumentation\MiddlewareAuthSecurityStrategy::class,
    ['scheme' => \Dedoc\Scramble\Support\Generator\SecurityScheme::http('bearer')],
],
```

## Error responses: the application is asked

Nothing describes the shape of an error to this package. For each exception an operation can throw:

1. a real exception is built: a class of its own without arguments, the framework's exceptions as the framework throws them, a validation error as the worst case of the request, one input that failed every rule of it;
2. the application's own exception handler renders it, with debug off;
3. the answer is written down as a schema.

So an application that answers Laravel's `{ "message" }` is documented that way, and one that answers RFC 9457 Problem Details that way, with no setting to change and no link to whatever gives the errors their shape.

- A value that looks like an identifier (`two_factor_required`) is a fixed value, unless it is the value of a member listed in `errors.free_text`.
- An answer with one fixed value of its own is named after it (`TwoFactorRequiredError`); one without is named after its status.
- Several errors of one status are a `oneOf`, discriminated by the member that is fixed and different in each.
- A validation error is one schema for every operation, like any other error. It does not name the inputs of a request: what the answer holds for an input is `additionalProperties`.
- `ValidationRuleCode` lists the rules an input can fail, and is the type of the rule in the validation error. It holds the rules of the requests of the document, not every rule Laravel has, and the codes the inputs list under `x-rules`. Without a rule in the answer (Laravel's list of messages) it is not written.
- The description of an error is the first paragraph of the docblock of its exception class.
- `ApiError` is what every error has in common, written once: the members all of them have. Each error is written as `ApiError` and what it adds to it, its own `code` for example.
- `ApiErrorCode` lists the values that tell the errors apart, and is the type of that member in `ApiError`. Without such a member (Laravel's `{ "message" }`) it is not written.
- An exception that cannot be built without arguments keeps the response Scramble documents by itself.

## A rule of coded patterns

A `regex:` rule is documented as one `pattern`, and a client that checks it can only say "invalid". `Igne\ApiDocs\Patterns\PatternRule` is a base class for a rule made of several patterns, each with a code and a message of its own:

```php
use Igne\ApiDocs\Patterns\Pattern;
use Igne\ApiDocs\Patterns\PatternRule;

final class PhoneNumber extends PatternRule
{
    public function patterns(): array
    {
        return [
            new Pattern('phone_number.prefix', '^(\+31|0)', __('validation.phone_number.prefix')),
            new Pattern('phone_number.digits', '^\+?[0-9]+$', __('validation.phone_number.digits')),
        ];
    }
}
```

```php
'phone_number' => ['required', 'string', new PhoneNumber],
```

- A pattern is written without delimiters and flags, in the syntax PHP and JavaScript share, so the server and a client check the same expression. Both read it with the `u` flag, so `\p{L}` is a letter of any script on either side, and `$` is the very end of the value.
- Two things differ with the `u` flag, so a pattern stays away from them: JavaScript refuses an escape that is not needed (`\-`, `\_`) and a lone `{`, and `\d`, `\w` and `\b` know every script in PHP and only ASCII in JavaScript. Write `[0-9]` or `\p{N}`, whichever is meant.
- A value that is not UTF-8 matches no pattern.
- A pattern that does not match fails the input as a rule of its own, named by its code, as Laravel's `Password` rule fails `password.mixed`. `$validator->failed()` holds the codes, so the error answer of the application reports them like any other rule.
- The message of a pattern is the fallback. A request that has a message for the code (`'phone_number.phone_number.prefix' => '...'`) keeps it.
- In the document the input lists the patterns under `x-rules`, and `ValidationRuleCode` holds the same codes:

```json
"phone_number": {
    "type": "string",
    "x-rules": [
        { "code": "phone_number.prefix", "pattern": "^(\\+31|0)" },
        { "code": "phone_number.digits", "pattern": "^\\+?[0-9]+$" }
    ]
}
```

`x-rules` is an extension: a generator does not read it by itself, the client does. A client reads every `x-rules` pattern with the `u` flag, as Laravel's `Password` rule reads its own: the password patterns are the rule's, with its Unicode classes (`\p{L}`, `\p{N}`), so `É` is a letter and `€` a symbol for the client as well. The rule validates the same with `patterns` turned off.

## Rules for packages

A package that exposes routes is documented from its code, like the application. [Rules for a package that exposes API routes](docs/package-rules.md) lists what that asks of it. Nothing in such a package refers to this one. The one thing it may declare is where a group middleware applies:

```php
public static function throwsFor(Route $route): array
```

## Testing

`Igne\ApiDocs\Testing\AssertsDocumentedResponses` asserts that a real response is what the document says the operation answers: its status, its content type and a body that fits the documented schema.

```php
$this->assertDocumented($this->getJson('/api/articles/1'), 'get', '/articles/{article}');
```

The document is generated once per test class, not once per test.

## Limits

- Only a call whose target is known from the code is followed: a typed property or argument, a static call, `new`, `$this`. What runs behind an interface, the container, an event or a job declares its exceptions with `@throws`.
- A middleware that answers with a response instead of throwing is not seen.
- The error schemas are inferred from real answers. They carry no descriptions of the members of an error format, and which value is fixed is decided by its looks.

## Development

```bash
composer install
composer test
```

The tests run without any error package installed: one application answers Laravel's errors, another a format made up for the tests.

`tests/Packages` documents a real package that knows nothing of this one: [`igne-agency/laravel-auth`](https://github.com/IGNE-Agency/laravel-auth), installed for development only. A package is tested together with this one here, never in the package itself. The auth package needs Laravel 13, so on Laravel 12 it is left out and these tests define nothing.
