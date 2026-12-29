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

use InvalidArgumentException;
use stdClass;

/**
 * Makes each list of a page leave as a list.
 *
 * PHP writes an array with loose keys, as one that was filtered has, as an
 * object, and a collection that keeps its items to itself as an empty one. The
 * client checks the whole page against the schema and draws none of it when a
 * list is an object.
 *
 * What comes as loose data (the data of a block, the props of a field) is read
 * when it is built, by {@see self::read()}. An object that holds a list of its own
 * writes it with {@see self::entries()}.
 *
 * @internal
 */
final class WireLists
{
    /**
     * Each list that the schema has in loose data: in the data of each type of
     * block, and in what such data may carry as an array.
     *
     * - `a.b` is the member `b` of `a`, and `a.*` is each member of `a`.
     * - `a[]` is a list whose entries are read too: `a[].b` is the `b` of each one,
     *   and `a[]@action` reads each one as an action.
     * - `a?` may be one entry alone, with no list: a text, or a message of a form.
     *
     * `tests/Shared/WireListsTest.php` takes the lists from the schema, and fails
     * when one is not here.
     */
    private const array LISTS = [
        // The data of a block, by its type.
        'dense_table' => ['columns', 'rows', 'rowActions[]@action', 'bulkActions[]@action', 'saveViewAction@action', 'filters.available[].options', 'filters.applied.*?'],
        'form_panel' => ['schema[]@node', 'errors.*?', 'steps[].fields'],
        'status_strip' => ['items'],
        'detail_panel' => ['sections[].fields', 'sections[].actions[]@action'],
        'activity_timeline' => ['groups[].entries'],
        'card_grid' => ['columns', 'rows', 'rowActions[]@action'],
        'link_list' => ['items'],
        'chart' => ['series', 'data'],
        'tabs' => ['tabs[].blocks[]@block'],
        'action_grid' => ['items[]@action'],
        // What the data may carry. No type of block starts with an `@`.
        '@block' => ['actions[]@action'],
        '@action' => ['target.blocks[]@block', 'visibleWhen.value?', 'disabledWhen.value?', 'loadingWhen.value?'],
        '@node' => ['children[]@node', 'props@field'],
        '@field' => ['options', 'units', 'visibleWhen.value?', 'hiddenWhen.value?', 'disabledWhen.value?', 'requiredWhen.value?'],
    ];

    private function __construct() {}

    /**
     * @param string                  $kind  a key of {@see self::LISTS}; any other is returned as it came
     * @param array<array-key, mixed> $data
     * @param string                  $field names the data in the message
     *
     * @return array<array-key, mixed>
     *
     * @throws InvalidArgumentException when there is something else in the place of a list
     */
    public static function read(string $kind, array $data, string $field): array
    {
        return RecordAddresses::members(self::readAs($kind, $data, $field . ' ')) ?? [];
    }

    /**
     * The entries of a list, however it comes: an array, whatever its keys are, or
     * an object that gives its entries, such as an `ArrayObject`, a collection, a
     * generator or a `JsonSerializable` that writes a list.
     *
     * @template TEntry
     *
     * @param iterable<TEntry>|mixed $value
     *
     * @return ($value is iterable<TEntry> ? list<TEntry> : list<mixed>)
     *
     * @throws InvalidArgumentException when the value does not give its entries, which the page would lose with no notice,
     *                                  or when one is an unsafe address under a key named like one
     */
    public static function entries(mixed $value, string $field, string $needed = 'a list'): array
    {
        $entries = RecordAddresses::onTheWire($value);

        if (!is_iterable($entries)) {
            throw new InvalidArgumentException(sprintf('%s: %s is needed, %s given.', $field, $needed, get_debug_type($value)));
        }

        $list = [];

        foreach ($entries as $key => $entry) {
            // The key leaves here, and it is what says that a text is an address.
            if (is_string($key) && is_string($entry) && UrlSchemeGuard::isUrlKey($key)) {
                UrlSchemeGuard::assertSafe($entry, $field . '.' . $key);
            }

            $list[] = $entry;
        }

        return $list;
    }

    /** What came, with each list of that kind read; the very same when there was nothing to change. */
    private static function readAs(string $kind, mixed $holder, string $field): mixed
    {
        foreach (self::LISTS[$kind] ?? [] as $path) {
            $holder = self::readAt($holder, explode('.', $path), $field);
        }

        if ($kind !== '@block') {
            return $holder;
        }

        $block = RecordAddresses::members($holder) ?? [];
        $data = $block['data'] ?? null;
        $read = is_string($block['type'] ?? null) ? self::readAs($block['type'], $data, $field . 'data.') : $data;

        return $read === $data ? $holder : array_replace($block, ['data' => $read]);
    }

    /** @param list<string> $path */
    private static function readAt(mixed $holder, array $path, string $field): mixed
    {
        $members = RecordAddresses::members($holder);
        $step = array_shift($path) ?? '';
        $kind = strstr($step, '@');
        $step = $kind === false ? $step : substr($step, 0, -strlen($kind));
        $name = rtrim($step, '[]?');
        $read = $members;

        foreach ($name === '*' ? array_keys($members ?? []) : [$name] as $key) {
            if ($members === null || !array_key_exists($key, $members)) {
                continue;
            }

            $value = $members[$key];
            $inside = static fn (mixed $entry, string $place): mixed => match (true) {
                $kind !== false => self::readAs($kind, $entry, $place . '.'),
                $path !== [] => self::readAt($entry, $path, $place . '.'),
                default => $entry,
            };

            if (str_ends_with($step, '?') && self::isOneEntry($value)) {
                continue;
            }

            if (!str_ends_with($step, '[]') && ($kind !== false || $path !== [])) {
                $read[$key] = $inside($value, $field . $key);

                continue;
            }

            $read[$key] = self::entries($value, $field . $key, str_ends_with($step, '?') ? 'a text or a list' : 'a list');

            foreach ($read[$key] as $index => $entry) {
                $read[$key][$index] = $inside($entry, sprintf('%s%s[%d]', $field, $key, $index));
            }
        }

        if ($read === $members) {
            return $holder;
        }

        // A map whose names are numbers is an object only while it is one here.
        return RecordAddresses::onTheWire($holder) instanceof stdClass ? (object) $read : $read;
    }

    private static function isOneEntry(mixed $value): bool
    {
        return is_string(RecordAddresses::onTheWire($value)) || isset(RecordAddresses::members($value)['message']);
    }
}
