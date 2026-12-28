<?php

declare(strict_types=1);

namespace Igne\ApiDocs\Patterns;

/**
 * One check of a {@see PatternRule}: the value must match the pattern, or the input fails under
 * the code with the message.
 *
 * The pattern is written without delimiters and without flags, in the syntax PHP and JavaScript
 * share (`^(\+31|0)`), so the server and a client check the same expression. Both read it with the
 * `u` flag: `\p{L}` is a letter of any script on either side.
 *
 * Two things differ with that flag, so a pattern stays away from them:
 * - JavaScript refuses an escape that is not needed (`\-`, `\_`) and a lone `{`.
 * - `\d`, `\w` and `\b` know every script in PHP and only ASCII in JavaScript: write `[0-9]` or
 *   `\p{N}`, `[A-Za-z0-9_]` or `\p{L}`, whichever is meant.
 */
final readonly class Pattern
{
    /**
     * @param  string  $code  in snake_case, with a dot between its parts (`phone_number.prefix`)
     * @param  string  $message  for a person; `:attribute` is replaced as in any validation message
     */
    public function __construct(
        public string $code,
        public string $pattern,
        public string $message,
    ) {}
}
