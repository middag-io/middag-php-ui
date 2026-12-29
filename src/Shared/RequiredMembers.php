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
use Middag\Ui\Shared\Enum\Tone;
use Traversable;

/**
 * Reads the entries of a list when the block is built, and refuses the one that
 * the schema does not accept because a member is missing or is of another kind.
 * The client checks the whole page before it draws it, so one such entry takes
 * the page down, far from the line that wrote it.
 *
 * What a database gives does not take the page down. In a text that is shown,
 * null is an empty text; a tone that is null is neutral, and one that nobody
 * knows goes as it is, since {@see Tone} is an open list and the client draws it
 * neutral; a number written as text becomes the number.
 *
 * @internal
 */
final class RequiredMembers
{
    /** How each kind of member is named in the message. */
    private const array KINDS = [
        'name' => 'a text',
        'text' => 'a text or null',
        'label' => 'a text, a Translatable or null',
        'number' => 'a number',
        'value' => 'a text, a number, a boolean or null',
        'address' => 'a text or null',
        'tone' => 'a text or null',
        'map' => 'an object',
        'list' => 'a list',
    ];

    private function __construct() {}

    /**
     * The same list, with what came from a database as the schema wants it. An
     * entry that needs no change is returned as it was given.
     *
     * @template TEntries
     *
     * @param TEntries              $entries the list, as arrays or as the objects of this library
     * @param array<string, string> $members each member that an entry needs, with its kind
     * @param string                $field   names the list in the message, e.g. `statusStrip items`
     *
     * @return array<array-key, mixed>|TEntries
     *
     * @throws InvalidArgumentException when an entry has not one of the members, or has another kind of value in it
     */
    public static function read(mixed $entries, array $members, string $field): mixed
    {
        $list = RecordAddresses::members($entries);

        foreach ($list ?? [] as $index => $given) {
            $entry = RecordAddresses::members($given) ?? [];
            $changed = [];

            foreach ($members as $name => $kind) {
                $sent = $entry[$name] ?? null;
                $value = self::fromTheDatabase($kind, $sent);

                if (!array_key_exists($name, $entry) || !self::isOfKind($kind, RecordAddresses::onTheWire($value))) {
                    throw new InvalidArgumentException(sprintf(
                        '%s[%s] needs "%s", %s: %s.',
                        $field,
                        $index,
                        $name,
                        self::KINDS[$kind],
                        array_key_exists($name, $entry) ? get_debug_type($sent) . ' given' : 'it is missing',
                    ));
                }

                if ($value !== $sent) {
                    $changed[$name] = $value;
                }
            }

            if ($changed !== []) {
                $list[$index] = array_replace($entry, $changed);
            }
        }

        return $list ?? $entries;
    }

    private static function fromTheDatabase(string $kind, mixed $value): mixed
    {
        if ($value === null) {
            return match ($kind) {
                'text', 'label' => '',
                'tone' => Tone::Neutral->value,
                default => null,
            };
        }

        if ($kind === 'number' && is_string($value) && preg_match('/^-?\d+(\.\d+)?$/D', $value) === 1) {
            return str_contains($value, '.') ? (float) $value : (int) $value;
        }

        return $value;
    }

    private static function isOfKind(string $kind, mixed $value): bool
    {
        return match ($kind) {
            'name', 'text', 'tone' => is_string($value),
            // A Translatable is already the object it is on the wire.
            'label' => is_string($value) || (is_array($value) && is_string($value['key'] ?? null) && is_string($value['domain'] ?? null)),
            'number' => is_int($value) || is_float($value),
            'value' => $value === null || is_scalar($value),
            'address' => $value === null || is_string($value),
            'list' => is_array($value) || $value instanceof Traversable,
            default => RecordAddresses::members($value) !== null,
        };
    }
}
