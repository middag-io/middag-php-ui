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

use Middag\Ui\Schema\EnumPolicy;

/**
 * One filter a `dense_table` block offers in its toolbar.
 *
 * A schema-only value shape (no instances): it types block data for schema
 * consumers. {@see BlockBuilder} keeps taking plain arrays.
 *
 * @api
 */
final class DenseTableFilterDef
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
            'required' => ['key', 'label', 'type'],
            'properties' => [
                // The last segment of <key>[filter][<field>] (UI-004).
                'key' => ['type' => 'string', 'pattern' => '^[A-Za-z0-9_]+$'],
                'label' => ['$ref' => '#/$defs/Label'],
                'type' => [
                    'enum' => ['select', 'multiselect', 'date_range'],
                    'description' => 'What the filter applies: select one string, multiselect a list of strings, date_range a positional [from, to] pair of calendar days (YYYY-MM-DD) with an empty string for an end left open. The applied values live in the block data under filters.applied.',
                    ...EnumPolicy::inline('DenseTableFilterDef.type'),
                ],
                'options' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'required' => ['value', 'label'],
                        'properties' => [
                            'value' => ['type' => 'string'],
                            'label' => ['$ref' => '#/$defs/Label'],
                        ],
                        'additionalProperties' => false,
                    ],
                ],
            ],
            'additionalProperties' => false,
        ];
    }
}
