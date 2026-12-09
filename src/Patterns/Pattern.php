<?php

declare(strict_types=1);

namespace Igne\ApiDocs\Patterns;

/**
 * One check of a {@see PatternRule}: the value must match the pattern, or the input fails under
 * the code with the message.
 *
 * The pattern is written without delimiters and without flags, in the syntax PHP and JavaScript
 * share (`^(\+31|0)`), so the server and a client check the same expression. A client reads every
 * `x-rules` pattern with the `u` flag, so the pattern must be valid with it as well.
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
