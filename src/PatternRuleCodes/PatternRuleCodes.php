<?php

declare(strict_types=1);

namespace Igne\ApiDocs\PatternRuleCodes;

use Dedoc\Scramble\Contracts\DocumentTransformer;
use Dedoc\Scramble\OpenApiContext;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\Schema;
use Dedoc\Scramble\Support\Generator\Types\StringType;

/**
 * Lists the code of every `x-rules` check of the document in one schema, `PatternRuleCode`, so a
 * client has them as a type and notices a code that was added, renamed or removed.
 *
 * The codes are read from the finished document, not reported by the rules that write `x-rules`:
 * the schema lists what the inputs document, whoever wrote it there. A document without `x-rules`
 * gets no schema.
 */
final class PatternRuleCodes implements DocumentTransformer
{
    public const string SCHEMA = 'PatternRuleCode';

    private const string EXTENSION = 'x-rules';

    public function handle(OpenApi $document, OpenApiContext $context): void
    {
        $codes = array_values(array_unique(self::codesIn($document->toArray())));

        if ($codes === []) {
            return;
        }

        sort($codes);

        $document->components->addSchema(self::SCHEMA, Schema::fromType(
            (new StringType)->enum($codes)->setDescription('The code of a check an input documents under `x-rules`; a validation error answers it for the check that failed.'),
        ));
    }

    /**
     * The codes under every `x-rules` of a part of the document, however deep.
     *
     * @param  array<array-key, mixed>  $part
     * @return list<string>
     */
    private static function codesIn(array $part): array
    {
        $codes = [];

        foreach ($part as $member => $value) {
            if (! is_array($value)) {
                continue;
            }

            if ($member !== self::EXTENSION) {
                $codes = [...$codes, ...self::codesIn($value)];

                continue;
            }

            foreach ($value as $rule) {
                if (is_array($rule) && is_string($rule['code'] ?? null)) {
                    $codes[] = $rule['code'];
                }
            }
        }

        return $codes;
    }
}
