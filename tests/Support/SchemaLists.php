<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Tests\Support;

use Closure;
use JsonSerializable;
use LogicException;
use Middag\Ui\Block\BlockDescriptor;
use Middag\Ui\Schema\SchemaRegistry;

/**
 * The lists that the schema has, and samples of data written from the schema
 * itself, so that a test does not depend on somebody remembering a list.
 *
 * A list is named by the `$def` that has it and by its place there, such as
 * `DenseTableBlockData.rows` or `FormGroupNode.children`.
 *
 * @internal
 */
final class SchemaLists
{
    /** One text for each pattern of the schema: the first one that matches is used. */
    private const array TEXTS = ['a', '2026-01-02', '2026-01-02T10:00', 'http://a.example'];

    /** @var null|array<string, array<string, mixed>> */
    private static ?array $defs = null;

    /** @return array<string, string> each type of block that has a typed payload, and its `$def` */
    public static function payloads(): array
    {
        $payloads = [];

        foreach (BlockDescriptor::jsonSchema()['allOf'] as $rule) {
            $ref = $rule['then']['properties']['data']['$ref'] ?? null;

            if (is_string($ref)) {
                $payloads[$rule['if']['properties']['type']['const']] = self::nameOf($ref);
            }
        }

        return $payloads;
    }

    /** @return list<string> every list of a `$def` and of the ones it refers to */
    public static function reachableFrom(string $def): array
    {
        $lists = [];
        $next = [$def];
        $done = [];

        while (($name = array_shift($next)) !== null) {
            if (isset($done[$name])) {
                continue;
            }

            $done[$name] = true;
            array_push($lists, ...self::listsIn(self::defs()[$name], $name, $next));
        }

        return array_values(array_unique($lists));
    }

    /** @return array<string, list<string>> the lists that each object of the library writes by itself, under its `$def` */
    public static function ofEachObject(): array
    {
        $objects = [];
        $refs = [];

        foreach (SchemaRegistry::types() as $def => $class) {
            $lists = is_subclass_of($class, JsonSerializable::class) ? self::listsIn(self::defs()[$def], $def, $refs) : [];

            if ($lists !== []) {
                $objects[$def] = array_values(array_unique($lists));
            }
        }

        return $objects;
    }

    /** @return list<mixed> values that together have an entry of each kind in every list */
    public static function samplesOf(string $def): array
    {
        return self::samples(['$ref' => '#/$defs/' . $def], []);
    }

    /** @return list<string> the lists of the schema that have an entry in the value */
    public static function filledIn(string $def, mixed $value): array
    {
        $filled = [];
        self::walk(['$ref' => '#/$defs/' . $def], $value, static fn (array $list): array => $list, $def, $filled);

        return array_values(array_unique($filled));
    }

    /**
     * The value with each list given by `$as`, the inner ones first.
     *
     * @param Closure(list<mixed>, string): iterable<mixed> $as takes the entries and the name of the list
     */
    public static function give(string $def, mixed $value, Closure $as): mixed
    {
        $filled = [];

        return self::walk(['$ref' => '#/$defs/' . $def], $value, $as, $def, $filled);
    }

    /**
     * @param array<string, mixed> $schema
     * @param list<string>         $refs   takes the `$defs` that the schema refers to
     *
     * @return list<string>
     */
    private static function listsIn(array $schema, string $place, array &$refs): array
    {
        $lists = self::isList($schema) ? [$place] : [];

        if (isset($schema['$ref'])) {
            $refs[] = self::nameOf($schema['$ref']);
        }

        foreach ([...$schema['anyOf'] ?? [], ...$schema['oneOf'] ?? [], ...$schema['allOf'] ?? []] as $part) {
            array_push($lists, ...self::listsIn($part, $place, $refs));
        }

        foreach ($schema['properties'] ?? [] as $name => $property) {
            // `true` is the schema of a value that may be anything.
            array_push($lists, ...self::listsIn($property === true ? [] : $property, $place . '.' . $name, $refs));
        }

        foreach (['items' => '[]', 'additionalProperties' => '.*'] as $word => $mark) {
            if (is_array($schema[$word] ?? null)) {
                array_push($lists, ...self::listsIn($schema[$word], $place . $mark, $refs));
            }
        }

        return $lists;
    }

    /**
     * @param array<string, mixed> $schema
     * @param list<string>         $open   the `$defs` that the sample is inside of
     *
     * @return list<mixed> none when the schema only leads back to one of them
     */
    private static function samples(array $schema, array $open): array
    {
        if (isset($schema['$ref'])) {
            $name = self::nameOf($schema['$ref']);
            unset($schema['$ref'], $schema['description']);

            // A form node holds others, so it is entered twice; inside a block that is
            // inside another, once, or the sample has the same nodes many times.
            $times = $name === 'FormSchemaNode' && !in_array('BlockDescriptor', $open, true) ? 2 : 1;

            if (count(array_keys($open, $name, true)) >= $times) {
                return [];
            }

            $samples = self::samples(self::defs()[$name], [...$open, $name]);

            return $schema === [] ? $samples : self::together($samples, self::samples(['type' => 'object'] + $schema, $open));
        }

        if (array_key_exists('const', $schema)) {
            return [$schema['const']];
        }

        if (isset($schema['enum'])) {
            return [$schema['enum'][0]];
        }

        $one = [...$schema['anyOf'] ?? [], ...$schema['oneOf'] ?? []];

        if ($one !== []) {
            return array_merge(...array_map(static fn (array $part): array => self::samples($part, $open), $one));
        }

        if (isset($schema['allOf'])) {
            return array_reduce($schema['allOf'], static fn (array $all, array $part): array => self::together($all, self::samples($part, $open)), []);
        }

        return match (((array) ($schema['type'] ?? []))[0] ?? null) {
            'object' => self::objects($schema, $open),
            'array' => self::isList($schema) ? [self::twoOrMore(self::samples($schema['items'], $open))] : [],
            'string' => [self::text($schema['pattern'] ?? null)],
            'integer', 'number' => [1],
            'boolean' => [true],
            'null' => [],
            default => throw new LogicException('No sample for the schema ' . json_encode($schema)),
        };
    }

    /**
     * As many objects as it takes to use every sample of every member.
     *
     * @param array<string, mixed> $schema
     * @param list<string>         $open
     *
     * @return list<array<string, mixed>>
     */
    private static function objects(array $schema, array $open): array
    {
        $members = [];

        foreach ($schema['properties'] ?? [] as $name => $property) {
            $samples = self::samples($property, $open);

            if ($samples !== []) {
                $members[$name] = $samples;
            } elseif (in_array($name, $schema['required'] ?? [], true)) {
                return [];
            }
        }

        $rest = $schema['additionalProperties'] ?? false;
        $loose = [];

        foreach (is_array($rest) ? self::samples($rest, $open) : [] as $index => $sample) {
            $loose['x' . $index] = $sample;
        }

        if ($members === []) {
            return [$loose === [] ? ['a' => '1'] : $loose];
        }

        $objects = [];

        for ($index = 0; $index < max(array_map(count(...), $members)); ++$index) {
            $objects[] = array_map(static fn (array $samples): mixed => $samples[$index % count($samples)], $members) + $loose;
        }

        return $objects;
    }

    /**
     * @param list<mixed> $left
     * @param list<mixed> $right
     *
     * @return list<mixed>
     */
    private static function together(array $left, array $right): array
    {
        if ($left === [] || $right === []) {
            return $left === [] ? $right : $left;
        }

        $both = [];

        for ($index = 0; $index < max(count($left), count($right)); ++$index) {
            $both[] = array_replace($left[$index % count($left)], $right[$index % count($right)]);
        }

        return $both;
    }

    /**
     * @param list<mixed> $entries
     *
     * @return list<mixed>
     */
    private static function twoOrMore(array $entries): array
    {
        return count($entries) === 1 ? [$entries[0], $entries[0]] : $entries;
    }

    private static function text(?string $pattern): string
    {
        foreach (self::TEXTS as $text) {
            if ($pattern === null || preg_match('~' . str_replace('~', '\~', $pattern) . '~', $text) === 1) {
                return $text;
            }
        }

        throw new LogicException('No sample for the pattern ' . $pattern);
    }

    /**
     * @param array<string, mixed>                          $schema
     * @param Closure(list<mixed>, string): iterable<mixed> $as     takes the entries and the name of the list
     * @param list<string>                                  $filled takes the lists that have an entry
     */
    private static function walk(array $schema, mixed $value, Closure $as, string $place, array &$filled): mixed
    {
        if (!is_array($value) || $value === []) {
            return $value;
        }

        foreach (self::shapesOf($schema, $value, $place) as [$shape, $here]) {
            if (self::isList($shape)) {
                $filled[] = $here;
                $read = [];

                foreach ($value as $entry) {
                    $read[] = self::walk($shape['items'], $entry, $as, $here . '[]', $filled);
                }

                return $as($read, $here);
            }

            foreach ($value as $name => $member) {
                $inner = $shape['properties'][$name] ?? null;
                $rest = $shape['additionalProperties'] ?? null;

                if (is_array($inner)) {
                    $value[$name] = self::walk($inner, $member, $as, $here . '.' . $name, $filled);
                } elseif (is_array($rest)) {
                    $value[$name] = self::walk($rest, $member, $as, $here . '.*', $filled);
                }
            }
        }

        return $value;
    }

    /**
     * The shapes that describe this value, each with its place: all the parts of
     * an `allOf`, and the one of an `anyOf` or a `oneOf` that the value is.
     *
     * @param array<string, mixed>    $schema
     * @param array<array-key, mixed> $value
     *
     * @return list<array{array<string, mixed>, string}> none when the value is of another shape
     */
    private static function shapesOf(array $schema, array $value, string $place): array
    {
        $shapes = [];

        if (isset($schema['$ref'])) {
            $name = self::nameOf($schema['$ref']);
            array_push($shapes, ...self::shapesOf(self::defs()[$name], $value, $name));
            unset($schema['$ref']);
        }

        foreach ($schema['allOf'] ?? [] as $part) {
            array_push($shapes, ...self::shapesOf($part, $value, $place));
        }

        foreach ([...$schema['anyOf'] ?? [], ...$schema['oneOf'] ?? []] as $part) {
            $found = self::shapesOf($part, $value, $place);

            if ($found !== []) {
                array_push($shapes, ...$found);

                break;
            }
        }

        if (array_is_list($value) ? self::isList($schema) : self::isObjectOf($schema, $value)) {
            $shapes[] = [$schema, $place];
        }

        return $shapes;
    }

    /**
     * @param array<string, mixed>    $schema
     * @param array<array-key, mixed> $value
     */
    private static function isObjectOf(array $schema, array $value): bool
    {
        if (!isset($schema['properties']) && !is_array($schema['additionalProperties'] ?? null)) {
            return false;
        }

        foreach ($schema['properties'] ?? [] as $name => $property) {
            $property = $property === true ? [] : $property;
            $fixed = array_key_exists('const', $property) ? [$property['const']] : $property['enum'] ?? null;

            if ($fixed !== null && array_key_exists($name, $value) && !in_array($value[$name], $fixed, true)) {
                return false;
            }
        }

        return array_diff($schema['required'] ?? [], array_keys($value)) === [];
    }

    /**
     * Whether a shape is a list; an array with no entry is how PHP writes an empty map.
     *
     * @param array<string, mixed> $schema
     */
    private static function isList(array $schema): bool
    {
        return in_array('array', (array) ($schema['type'] ?? []), true) && ($schema['maxItems'] ?? null) !== 0;
    }

    /**
     * The `$defs` of the schema, with a block written as one shape for each type:
     * the schema says the type of the data with an `if` and a `then`.
     *
     * @return array<string, array<string, mixed>>
     */
    private static function defs(): array
    {
        if (self::$defs !== null) {
            return self::$defs;
        }

        $defs = SchemaRegistry::defs();
        $block = $defs['BlockDescriptor'];
        unset($block['allOf']);
        $defs['BlockDescriptor'] = ['oneOf' => []];

        foreach (self::payloads() as $type => $def) {
            $defs['BlockDescriptor']['oneOf'][] = array_replace_recursive($block, ['properties' => ['type' => ['const' => $type], 'key' => ['pattern' => '^[a-z][a-z0-9_]*$']]]);
            $last = array_key_last($defs['BlockDescriptor']['oneOf']);
            $defs['BlockDescriptor']['oneOf'][$last]['properties']['data'] = ['$ref' => '#/$defs/' . $def];
        }

        return self::$defs = $defs;
    }

    private static function nameOf(string $ref): string
    {
        return substr($ref, strlen('#/$defs/'));
    }
}
