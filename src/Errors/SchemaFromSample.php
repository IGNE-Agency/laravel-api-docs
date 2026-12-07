<?php

declare(strict_types=1);

namespace Igne\ApiDocs\Errors;

/**
 * Infers a schema from a real JSON answer. A string that looks like an identifier
 * (`two_factor_required`, `phone_number.prefix`) is a fixed value, unless its member has a
 * free-text name (`message`). No other value is copied, so the document does not change with the
 * machine, the moment or the language it is generated in.
 */
final readonly class SchemaFromSample
{
    /**
     * @param  list<string>  $freeText  the names of members that hold text for a person
     */
    public function __construct(private array $freeText) {}

    /**
     * @return array<string, mixed>
     */
    public function of(mixed $value, ?string $member = null): array
    {
        return match (true) {
            is_bool($value) => ['type' => 'boolean'],
            is_int($value) => ['type' => 'integer'],
            is_float($value) => ['type' => 'number'],
            is_string($value) => $this->string($value, $member),
            $value === [] => ['type' => 'array'],
            is_array($value) && array_is_list($value) => [
                'type' => 'array',
                'items' => self::merge(array_map(fn (mixed $item): array => $this->of($item), $value)),
            ],
            is_array($value) => $this->object($value),
            default => ['type' => 'null'],
        };
    }

    /**
     * One schema that holds for all of them: fixed values become an enum, a member some lack is no
     * longer required.
     *
     * @param  list<array<string, mixed>>  $schemas
     * @return array<string, mixed>
     */
    public static function merge(array $schemas): array
    {
        // In the order they were met, each once, per type. A merged anyOf is merged again by its members.
        $groups = [];
        foreach (self::members($schemas) as $schema) {
            $type = isset($schema['type']) ? (string) json_encode($schema['type']) : (string) json_encode($schema);
            $groups[$type][(string) json_encode($schema)] ??= $schema;
        }

        $merged = array_merge(...array_map(static fn (array $group): array => self::mergeOfOneType(array_values($group)), array_values($groups)));

        return count($merged) <= 1 ? $merged[0] ?? [] : ['anyOf' => $merged];
    }

    /**
     * @param  list<array<string, mixed>>  $schemas
     * @return list<array<string, mixed>>
     */
    private static function members(array $schemas): array
    {
        $members = [];
        foreach ($schemas as $schema) {
            $members = [...$members, ...(array_keys($schema) === ['anyOf'] ? self::members($schema['anyOf']) : [$schema])];
        }

        return $members;
    }

    /**
     * @param  non-empty-list<array<string, mixed>>  $schemas
     * @return list<array<string, mixed>>
     */
    private static function mergeOfOneType(array $schemas): array
    {
        if (count($schemas) === 1) {
            return $schemas;
        }

        return match ($schemas[0]['type'] ?? null) {
            'object' => [self::mergeObjects($schemas)],
            'string' => [self::mergeStrings($schemas)],
            'array' => [self::mergeArrays($schemas)],
            default => $schemas,
        };
    }

    /**
     * @param  list<array<string, mixed>>  $schemas
     * @return array<string, mixed>
     */
    private static function mergeObjects(array $schemas): array
    {
        $properties = [];
        foreach ($schemas as $schema) {
            foreach ($schema['properties'] ?? [] as $name => $property) {
                $properties[$name][] = $property;
            }
        }

        $required = array_intersect(...array_map(static fn (array $schema): array => $schema['required'] ?? [], $schemas));
        $others = array_filter(array_map(static fn (array $schema): ?array => $schema['additionalProperties'] ?? null, $schemas));

        return array_filter([
            'type' => 'object',
            'properties' => array_map(self::merge(...), $properties),
            'required' => array_values($required),
            'additionalProperties' => $others === [] ? [] : self::merge(array_values($others)),
        ], static fn (mixed $member): bool => $member !== []);
    }

    /**
     * An enum of the fixed values, or a plain string as soon as one of them is free text.
     *
     * @param  list<array<string, mixed>>  $schemas
     * @return array<string, mixed>
     */
    private static function mergeStrings(array $schemas): array
    {
        $values = [];
        foreach ($schemas as $schema) {
            if (! isset($schema['const']) && ! isset($schema['enum'])) {
                $formats = array_unique(array_map(static fn (array $schema): ?string => $schema['format'] ?? null, $schemas));
                $format = count($formats) === 1 ? reset($formats) : null;

                return $format === null ? ['type' => 'string'] : ['type' => 'string', 'format' => $format];
            }

            $values = [...$values, ...($schema['enum'] ?? [$schema['const']])];
        }

        return ['type' => 'string', 'enum' => array_values(array_unique($values))];
    }

    /**
     * @param  list<array<string, mixed>>  $schemas
     * @return array<string, mixed>
     */
    private static function mergeArrays(array $schemas): array
    {
        $items = array_filter(array_map(static fn (array $schema): ?array => $schema['items'] ?? null, $schemas));

        return $items === [] ? ['type' => 'array'] : ['type' => 'array', 'items' => self::merge(array_values($items))];
    }

    /**
     * @return array<string, mixed>
     */
    private function string(string $value, ?string $member): array
    {
        return match (true) {
            $member !== null && in_array($member, $this->freeText, true) => ['type' => 'string'],
            preg_match('/^(?=.*[a-z])[a-z0-9]+(?:[._][a-z0-9]+)*$/', $value) === 1 => ['type' => 'string', 'const' => $value],
            preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $value) === 1 => ['type' => 'string', 'format' => 'uuid'],
            preg_match('~^[a-z][a-z0-9+.-]*:\S+$~i', $value) === 1 => ['type' => 'string', 'format' => 'uri'],
            default => ['type' => 'string'],
        };
    }

    /**
     * @param  array<array-key, mixed>  $value
     * @return array<string, mixed>
     */
    private function object(array $value): array
    {
        $properties = [];
        foreach ($value as $name => $member) {
            $properties[(string) $name] = $this->of($member, (string) $name);
        }

        return ['type' => 'object', 'properties' => $properties, 'required' => array_map(strval(...), array_keys($properties))];
    }
}
