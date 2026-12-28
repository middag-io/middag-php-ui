<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Shared;

use ArrayIterator;
use ArrayObject;
use BackedEnum;
use JsonSerializable;
use UnitEnum;

/**
 * Takes away the addresses that a record cannot have.
 *
 * An address that the author of the page writes is refused when the block is
 * built ({@see UrlSchemeGuard}). One that comes from a record was typed by a
 * person: refusing it would close the list for everyone because of one row. So
 * a `javascript:`, `data:` or `vbscript:` address in a record leaves the wire,
 * and its text stays:
 *
 * - in the `rows` of a `dense_table` or a `card_grid`: a pattern that a row
 *   fills with such an address is empty for that row; a nested `href` is null;
 *   a value under a key named like an address is empty, unless a column shows
 *   it, and then it stays as the text it is;
 * - in the `fields` of a `detail_panel`: the field loses its `href`, and a
 *   field of the kind `link` becomes text. The value of a link is its address
 *   when the `href` is missing or empty, and only its text otherwise;
 * - in the `entries` of an `activity_timeline`: the entry loses the address.
 *
 * Any other block, and data with no such address, is returned as it came.
 *
 * @internal
 */
final class RecordAddresses
{
    private function __construct() {}

    /**
     * @param array<array-key, mixed> $data the data of a block of that type
     *
     * @return array<array-key, mixed>
     */
    public static function clean(string $type, array $data): array
    {
        return match ($type) {
            'dense_table', 'card_grid' => self::cleanRows($data),
            'detail_panel' => self::cleanLists($data, 'sections', 'fields', self::cleanField(...)),
            'activity_timeline' => self::cleanLists($data, 'groups', 'entries', self::cleanEntry(...)),
            default => $data,
        };
    }

    /**
     * What the author of the page wrote in the data of a block that is already
     * clean: a row, and a text that a person typed in a form, is a value to
     * show, whatever its key is.
     *
     * @param array<array-key, mixed> $data
     *
     * @return array<array-key, mixed>
     */
    public static function authored(string $type, array $data): array
    {
        if (in_array($type, ['dense_table', 'card_grid'], true)) {
            $data['rows'] = array_filter(self::members($data['rows'] ?? null) ?? [], static fn (mixed $row): bool => self::members($row) === null);
        }

        if ($type === 'form_panel') {
            $data['values'] = array_filter(self::members($data['values'] ?? null) ?? [], static fn (mixed $value): bool => !is_string($value));
        }

        return $data;
    }

    /**
     * The members of a map or of a list, whether it is an array or an object
     * that `json_encode()` writes as one; null for anything else.
     *
     * @return null|array<array-key, mixed>
     */
    public static function members(mixed $value): ?array
    {
        $value = self::onTheWire($value);

        return match (true) {
            is_array($value) => $value,
            $value instanceof ArrayObject, $value instanceof ArrayIterator => $value->getArrayCopy(),
            is_object($value) && !$value instanceof UnitEnum => get_object_vars($value),
            default => null,
        };
    }

    /** What an object puts on the wire in its place. */
    public static function onTheWire(mixed $value): mixed
    {
        while ($value instanceof JsonSerializable) {
            $next = $value->jsonSerialize();

            if ($next === $value) {
                break;
            }

            $value = $next;
        }

        return $value instanceof BackedEnum ? $value->value : $value;
    }

    /**
     * @param array<array-key, mixed> $data
     *
     * @return array<array-key, mixed>
     */
    private static function cleanRows(array $data): array
    {
        $rows = self::members($data['rows'] ?? null);

        if ($rows === null) {
            return $data;
        }

        $rest = $data;
        unset($rest['rows']);

        $clean = $rows;
        $filled = self::fillPatterns($rest, $rows, $clean);
        $columns = array_map(static fn (mixed $column): mixed => (self::members($column) ?? [])['key'] ?? null, self::members($data['columns'] ?? null) ?? []);

        foreach ($clean as $index => $row) {
            $clean[$index] = self::cleanMembers($row, static fn (string $key, string $value): string => in_array($key, $columns, true) ? $value : '');
        }

        // Over the data as it came, so the keys keep their order.
        return $clean === $rows ? $data : array_replace($data, $filled, ['rows' => $clean]);
    }

    /**
     * Fill, row by row, each pattern that some row fills with an unsafe
     * address: the row carries the address, or none, and the pattern becomes
     * the name of that cell. The client fills it as it fills any other.
     *
     * @param array<array-key, mixed> $data
     * @param array<array-key, mixed> $rows  the rows as they came
     * @param array<array-key, mixed> $clean the rows that go out; each one that is changed becomes an array
     *
     * @return array<array-key, mixed>
     */
    private static function fillPatterns(array $data, array $rows, array &$clean): array
    {
        foreach ($data as $key => $value) {
            if (!is_string($value)) {
                $children = self::members($value);

                // The blocks of a modal have rows of their own.
                if ($children === null || $key === 'blocks' || isset($children['rows'])) {
                    continue;
                }

                $filled = self::fillPatterns($children, $rows, $clean);

                if ($filled !== $children) {
                    $data[$key] = $filled;
                }

                continue;
            }

            if (!is_string($key) || !UrlSchemeGuard::isUrlKey($key) || !str_contains($value, '{') || UrlSchemeGuard::isUnsafe($value)) {
                continue;
            }

            $addresses = array_map(static fn (array $cells): string => self::fill($value, $cells), array_filter(array_map(self::members(...), $rows), is_array(...)));

            if (array_filter($addresses, UrlSchemeGuard::isUnsafe(...)) === []) {
                continue;
            }

            $cell = self::freeCell($clean);

            foreach ($addresses as $index => $address) {
                $cells = self::members($clean[$index]) ?? [];
                $cells[$cell] = UrlSchemeGuard::isUnsafe($address) ? '' : $address;
                $clean[$index] = $cells;
            }

            $data[$key] = '{' . $cell . '}';
        }

        return $data;
    }

    /** @param array<array-key, mixed> $row */
    private static function fill(string $pattern, array $row): string
    {
        return (string) preg_replace_callback('/\{(\w+)\}/', static fn (array $match): string => self::asText($row[$match[1]] ?? null), $pattern);
    }

    /** A cell as a client writes it inside an address. */
    private static function asText(mixed $value): string
    {
        $value = self::onTheWire($value);

        return match (true) {
            $value === null => '',
            is_string($value) => $value,
            is_scalar($value) => (string) json_encode($value),
            is_array($value) && array_is_list($value) => implode(',', array_map(self::asText(...), $value)),
            default => '[object Object]',
        };
    }

    /** @param array<array-key, mixed> $rows */
    private static function freeCell(array $rows): string
    {
        $number = 1;

        while (array_filter($rows, static fn (mixed $row): bool => array_key_exists('rowAddress' . $number, self::members($row) ?? [])) !== []) {
            ++$number;
        }

        return 'rowAddress' . $number;
    }

    /**
     * A row or a cell, with each unsafe address under a key named like one
     * replaced: by what `$replace` returns at this level, and by null inside.
     *
     * @param callable(string, string): ?string $replace
     */
    private static function cleanMembers(mixed $value, callable $replace): mixed
    {
        $members = self::members($value);

        if ($members === null) {
            return $value;
        }

        $clean = $members;

        foreach ($members as $key => $member) {
            $text = self::onTheWire($member);

            if (!is_string($text)) {
                $clean[$key] = self::cleanMembers($member, static fn (): ?string => null);
            } elseif (is_string($key) && UrlSchemeGuard::isUrlKey($key) && UrlSchemeGuard::isUnsafe($text)) {
                $clean[$key] = $replace($key, $text);
            }
        }

        return $clean === $members ? $value : $clean;
    }

    /**
     * @param array<array-key, mixed> $data
     * @param callable(mixed): mixed  $clean
     *
     * @return array<array-key, mixed>
     */
    private static function cleanLists(array $data, string $groups, string $list, callable $clean): array
    {
        $before = self::members($data[$groups] ?? null) ?? [];
        $after = $before;

        foreach ($before as $index => $group) {
            $group = self::members($group) ?? [];
            $items = self::members($group[$list] ?? null) ?? [];
            $cleaned = array_map($clean, $items);

            if ($cleaned !== $items) {
                $after[$index] = array_replace($group, [$list => $cleaned]);
            }
        }

        return $after === $before ? $data : array_replace($data, [$groups => $after]);
    }

    private static function cleanField(mixed $value): mixed
    {
        $field = self::members($value) ?? [];
        $isLink = self::onTheWire($field['kind'] ?? null) === 'link';
        $href = self::onTheWire($field['href'] ?? null);
        $hasHref = is_string($href) && trim($href) !== '';
        // The value of a link is its address too, unless an `href` says another one.
        $address = $hasHref || !$isLink ? $href : self::onTheWire($field['value'] ?? null);

        if (!is_string($address) || !UrlSchemeGuard::isUnsafe($address)) {
            return $value;
        }

        unset($field['href']);

        if ($isLink) {
            $field['kind'] = 'text';
        }

        return $field;
    }

    private static function cleanEntry(mixed $value): mixed
    {
        $entry = self::members($value) ?? [];
        $clean = array_filter($entry, static function (mixed $member, int|string $key): bool {
            $text = self::onTheWire($member);

            return !is_string($text) || !is_string($key) || !UrlSchemeGuard::isUrlKey($key) || !UrlSchemeGuard::isUnsafe($text);
        }, ARRAY_FILTER_USE_BOTH);

        return $clean === $entry ? $value : $clean;
    }
}
