<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2027 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Block;

/**
 * One entry of a `link_status` cell value: a text, the page it opens and the
 * state it is in.
 *
 * An entry with no `href` (absent or `null`) is drawn as text, so one list may
 * mix entries that have a page with entries that do not have one yet. `status`
 * is the pill next to the text, in the shape of {@see RichStatusValue}; an
 * entry without it has no pill.
 *
 * It is not {@see LinkGroupItem}, whose links are icons with no visible text.
 *
 * A schema-only value shape (no instances): it types block data for schema
 * consumers. {@see BlockBuilder} keeps taking plain arrays.
 *
 * @api
 */
final class LinkStatusItem
{
    private function __construct() {}

    /**
     * @api
     *
     * @return array<string, mixed>
     */
    public static function jsonSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['label'],
            'properties' => [
                'label' => ['$ref' => '#/$defs/Label'],
                'href' => [
                    'type' => ['string', 'null'],
                ],
                'status' => ['$ref' => '#/$defs/RichStatusValue'],
            ],
            'additionalProperties' => false,
        ];
    }
}
