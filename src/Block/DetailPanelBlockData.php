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

use Middag\Ui\Schema\EnumPolicy;

/**
 * The `data` of a `detail_panel` block: its `sections`, in one or two columns.
 *
 * A schema-only value shape (no instances): it types block data for schema
 * consumers. {@see BlockBuilder} keeps taking plain arrays.
 *
 * @api
 */
final class DetailPanelBlockData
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
            'required' => ['sections'],
            'properties' => [
                'sections' => [
                    'type' => 'array',
                    'items' => ['$ref' => '#/$defs/DetailPanelSectionDef'],
                ],
                'columns' => [
                    'enum' => [1, 2],
                    ...EnumPolicy::inline('DetailPanelBlockData.columns'),
                ],
            ],
            'additionalProperties' => false,
        ];
    }
}
