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
 * One row of a `link_list` block. `trailing` is short text pinned to the
 * right; `active` marks the current selection.
 *
 * A schema-only value shape (no instances): it types block data for schema
 * consumers. {@see BlockBuilder} keeps taking plain arrays.
 *
 * @api
 */
final class LinkListItem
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
            'required' => ['label', 'href'],
            'properties' => [
                'label' => ['$ref' => '#/$defs/Label'],
                'href' => [
                    'type' => ['string', 'null'],
                ],
                'icon' => ['type' => 'string'],
                'description' => ['$ref' => '#/$defs/Label'],
                'external' => ['type' => 'boolean'],
                'trailing' => ['type' => 'string'],
                'active' => ['type' => 'boolean'],
            ],
            'additionalProperties' => false,
        ];
    }
}
