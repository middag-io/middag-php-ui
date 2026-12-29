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
 * Makes each list in the data of a block leave as a list.
 *
 * PHP writes an array with loose keys, as one that was filtered has, as an
 * object, and a collection that keeps its items to itself as an empty one. The
 * client checks the whole page against the schema and draws none of it when a
 * list is an object. Every block passes here when it is built.
 *
 * @internal
 */
final class BlockLists
{
    /**
     * Each list that the schema has in the data of a block, the outer ones first.
     * `a[].b` is the `b` of each entry of `a`, and `a.*` is each member of `a`,
     * which may also be one entry alone: a text, or a message of a form. `tests/Block/BlockListsTest.php` reads the schema
     * and fails when a list is not here.
     */
    private const array PATHS = [
        'dense_table' => ['columns', 'rows', 'rowActions', 'bulkActions', 'filters.available', 'filters.available[].options', 'filters.applied.*'],
        'form_panel' => ['schema', 'errors.*', 'steps', 'steps[].fields'],
        'status_strip' => ['items'],
        'detail_panel' => ['sections', 'sections[].fields', 'sections[].actions'],
        'activity_timeline' => ['groups', 'groups[].entries'],
        'card_grid' => ['columns', 'rows', 'rowActions'],
        'link_list' => ['items'],
        'chart' => ['series', 'data'],
        'tabs' => ['tabs', 'tabs[].blocks'],
        'action_grid' => ['items'],
    ];

    private function __construct() {}

    /**
     * @param array<array-key, mixed> $data the data of a block of that type
     *
     * @return array<array-key, mixed>
     *
     * @throws InvalidArgumentException when there is something else in the place of a list
     */
    public static function read(string $type, array $data): array
    {
        foreach (self::PATHS[$type] ?? [] as $path) {
            $data = RecordAddresses::members(self::readAt($data, explode('.', $path), $type . ' ')) ?? [];
        }

        return $data;
    }

    /**
     * The entries of a list, however it comes: an array, whatever its keys are, or
     * an object that gives its entries, such as an `ArrayObject`, a collection, a
     * generator or a `JsonSerializable` that writes a list.
     *
     * @return list<mixed>
     *
     * @throws InvalidArgumentException when the value does not give its entries, which the page would lose with no notice,
     *                                  or when one is an unsafe address under a key named like one
     */
    public static function entries(mixed $value, string $field): array
    {
        $entries = RecordAddresses::onTheWire($value);

        if (!is_iterable($entries)) {
            throw new InvalidArgumentException(sprintf('%s: a list is needed, %s given.', $field, get_debug_type($value)));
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

    /**
     * What came, with the list of that path read; the very same when there was
     * nothing to change.
     *
     * @param list<string> $path
     */
    private static function readAt(mixed $holder, array $path, string $field): mixed
    {
        $members = RecordAddresses::members($holder);
        $step = array_shift($path);

        if ($members === null || $step === null) {
            return $holder;
        }

        $name = str_replace('[]', '', $step);
        $read = $members;

        foreach ($name === '*' ? array_keys($members) : [$name] as $key) {
            if (!array_key_exists($key, $members)) {
                continue;
            }

            $value = $members[$key];
            $read[$key] = match (true) {
                $name === '*' && self::isOneEntry($value) => $value,
                $path === [] => self::entries($value, $field . $key),
                $name === $step => self::readAt($value, $path, $field . $key . '.'),
                default => self::readEach(self::entries($value, $field . $key), $path, $field . $key),
            };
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

    /**
     * @param list<mixed>  $entries
     * @param list<string> $path
     *
     * @return list<mixed>
     */
    private static function readEach(array $entries, array $path, string $field): array
    {
        foreach ($entries as $index => $entry) {
            $entries[$index] = self::readAt($entry, $path, sprintf('%s[%d].', $field, $index));
        }

        return $entries;
    }
}
