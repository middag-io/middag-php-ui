<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2027 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Shared\ValueObject;

use InvalidArgumentException;

/**
 * Stateless helper to serialize a UI label that may be either an i18n intent
 * (Translatable) or a raw literal string.
 *
 * A Translatable serializes to its `{key, domain, params?}` payload; a string
 * passes through unchanged. The client distinguishes by type at render time.
 *
 * @api
 */
final readonly class Label
{
    /**
     * @return array<string, mixed>|string
     */
    public static function serialize(string|Translatable $label): array|string
    {
        return $label instanceof Translatable ? $label->jsonSerialize() : $label;
    }

    /**
     * @return null|array<string, mixed>|string
     */
    public static function serializeNullable(string|Translatable|null $label): array|string|null
    {
        return $label === null ? null : self::serialize($label);
    }

    /**
     * Refuse a label with no text, in the objects whose label is written by
     * the author of the page. A label that may come from a record or from what
     * a customer configured (a breadcrumb, a menu entry, a section of a form)
     * is not checked, here or in the schema: a client checks the whole page
     * against the schema before it draws it, so one empty name in a record
     * would take the page down.
     *
     * @internal
     *
     * @throws InvalidArgumentException when $label is an empty or a blank string
     */
    public static function assertFilled(string|Translatable $label, string $field): void
    {
        if (is_string($label) && trim($label) === '') {
            throw new InvalidArgumentException(sprintf('%s is empty. A label has a text: leave out what has none.', $field));
        }
    }

    /**
     * JSON Schema for a label on the wire: a literal string OR a Translatable.
     *
     * Mirrors {@see self::serialize()} exactly: a string passes through, a
     * Translatable becomes its `{key, domain, params?}` object. Authored as a
     * shared `$def` referenced by every VO that carries a label.
     *
     * @return array<string, mixed>
     *
     * @api
     */
    public static function jsonSchema(): array
    {
        return [
            'oneOf' => [
                ['type' => 'string'],
                ['$ref' => '#/$defs/Translatable'],
            ],
        ];
    }
}
