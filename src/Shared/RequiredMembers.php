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

/**
 * Refuses, when the block is built, the entry of a list that the schema does
 * not accept because a member is missing or is of another kind. The client
 * checks the whole page before it draws it, so one such entry takes the page
 * down, far from the line that wrote it.
 *
 * A text may be empty: it may come from a record.
 *
 * @internal
 */
final class RequiredMembers
{
    /** How each kind of member is named in the message. */
    private const array KINDS = [
        'text' => 'a text',
        'label' => 'a text or a Translatable',
        'number' => 'a number',
        'value' => 'a text, a number, a boolean or null',
        'address' => 'a text or null',
        'tone' => 'a tone',
        'map' => 'an object',
        'list' => 'a list',
    ];

    private function __construct() {}

    /**
     * @param mixed                 $entries the list, as arrays or as the objects of this library
     * @param array<string, string> $members each member that an entry needs, with its kind
     * @param string                $field   names the list in the message, e.g. `statusStrip items`
     *
     * @throws InvalidArgumentException when an entry has not one of the members, or has another kind of value in it
     */
    public static function assert(mixed $entries, array $members, string $field): void
    {
        foreach (RecordAddresses::members($entries) ?? [] as $index => $entry) {
            $entry = RecordAddresses::members($entry) ?? [];

            foreach ($members as $name => $kind) {
                $value = RecordAddresses::onTheWire($entry[$name] ?? null);

                if (array_key_exists($name, $entry) && self::isOfKind($kind, $value)) {
                    continue;
                }

                throw new InvalidArgumentException(sprintf(
                    '%s[%s] needs "%s", %s: %s.',
                    $field,
                    $index,
                    $name,
                    $kind === 'tone' ? 'one of ' . implode(', ', array_column(Tone::cases(), 'value')) : self::KINDS[$kind],
                    match (true) {
                        !array_key_exists($name, $entry) => 'it is missing',
                        $kind === 'tone' && is_string($value) => sprintf('"%s" given', $value),
                        default => get_debug_type($value) . ' given',
                    },
                ));
            }
        }
    }

    private static function isOfKind(string $kind, mixed $value): bool
    {
        return match ($kind) {
            'text' => is_string($value),
            // A Translatable is already the object it is on the wire.
            'label' => is_string($value) || (is_array($value) && is_string($value['key'] ?? null) && is_string($value['domain'] ?? null)),
            'number' => is_int($value) || is_float($value),
            'value' => $value === null || is_scalar($value),
            'address' => $value === null || is_string($value),
            'tone' => is_string($value) && Tone::tryFrom($value) instanceof Tone,
            default => RecordAddresses::members($value) !== null,
        };
    }
}
