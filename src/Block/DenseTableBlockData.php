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
 * The `data` of a `dense_table` block: `columns` and `rows`, plus the optional
 * pagination, sort, filters, row and bulk actions, empty state, saved-view
 * control and display `options`. `filters`, `filters.applied` and each row may
 * be an empty list, the JSON form of an empty PHP array.
 *
 * A schema-only value shape (no instances): it types block data for schema
 * consumers. {@see BlockBuilder} keeps taking plain arrays.
 *
 * @api
 */
final class DenseTableBlockData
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
            'required' => ['columns', 'rows'],
            'properties' => [
                'columns' => [
                    'type' => 'array',
                    'items' => ['$ref' => '#/$defs/DenseTableColumnDef'],
                ],
                'rows' => [
                    'type' => 'array',
                    'items' => [
                        'anyOf' => [
                            [
                                'type' => 'object',
                                'additionalProperties' => true,
                            ],
                            [
                                'type' => 'array',
                                'maxItems' => 0,
                            ],
                        ],
                    ],
                ],
                'pagination' => ['$ref' => '#/$defs/DenseTablePagination'],
                'sort' => ['$ref' => '#/$defs/DenseTableSort'],
                'filters' => [
                    'anyOf' => [
                        [
                            'type' => 'object',
                            'required' => ['available', 'applied'],
                            'properties' => [
                                'available' => [
                                    'type' => 'array',
                                    'items' => ['$ref' => '#/$defs/DenseTableFilterDef'],
                                ],
                                'applied' => [
                                    'description' => 'The applied value of each filter, keyed by filter key. A select filter applies one string; a multiselect applies a list of strings; a date_range applies a positional [from, to] pair of calendar days (YYYY-MM-DD), each end an empty string when the user left it open — position is what says which end it is, so an open end is never dropped from the list. Both ends empty removes the filter. A date_range filter value is not a DateRangeValue: that is the shape of a date_range form field.',
                                    'anyOf' => [
                                        [
                                            'type' => 'object',
                                            'additionalProperties' => [
                                                'anyOf' => [
                                                    ['type' => 'string'],
                                                    [
                                                        'type' => 'array',
                                                        'items' => ['type' => 'string'],
                                                    ],
                                                ],
                                            ],
                                        ],
                                        [
                                            'type' => 'array',
                                            'maxItems' => 0,
                                        ],
                                    ],
                                ],
                            ],
                            'additionalProperties' => false,
                        ],
                        [
                            'type' => 'array',
                            'maxItems' => 0,
                        ],
                    ],
                ],
                'rowHref' => ['type' => 'string'],
                'rowActions' => [
                    'type' => 'array',
                    'items' => ['$ref' => '#/$defs/ConditionalAction'],
                ],
                'bulkActions' => [
                    'type' => 'array',
                    'items' => ['$ref' => '#/$defs/Action'],
                ],
                'searchPlaceholder' => ['$ref' => '#/$defs/Label'],
                'emptyState' => ['$ref' => '#/$defs/EmptyStateDef'],
                'saveViewAction' => ['$ref' => '#/$defs/Action'],
                'saveViewActive' => ['type' => 'boolean'],
                'options' => ['$ref' => '#/$defs/TableDisplayOptions'],
            ],
            'additionalProperties' => false,
        ];
    }
}
