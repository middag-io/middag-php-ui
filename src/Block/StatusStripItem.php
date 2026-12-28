<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Block;

/**
 * One item of a `status_strip` block.
 *
 * A schema-only value shape (no instances): it types block data for schema
 * consumers. {@see BlockBuilder} keeps taking plain arrays.
 *
 * @api
 */
final class StatusStripItem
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
            'required' => ['key', 'label', 'value', 'tone'],
            'properties' => [
                'key' => ['type' => 'string'],
                'label' => ['$ref' => '#/$defs/Label'],
                'value' => ['type' => 'string'],
                'tone' => ['$ref' => '#/$defs/Tone'],
                'tooltip' => ['$ref' => '#/$defs/Label'],
                'href' => ['type' => 'string'],
            ],
            'additionalProperties' => false,
        ];
    }
}
