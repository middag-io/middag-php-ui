<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Form;

/**
 * Props for components that render a list of options (select, radio,
 * multiselect, native_select, entity_picker): {@see FieldPropsBase} plus an
 * optional `options` list. An option with `allowed: false` is what the record
 * holds and may not be chosen any more.
 *
 * A schema-only value shape (no instances) — composed via `allOf` so it stays
 * open for further intersection (see {@see FieldPropsBase} on the pitfall).
 * Mirrors @middag-io/react's `OptionFieldProps`.
 *
 * @api
 */
final class OptionFieldProps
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
            'allOf' => [
                ['$ref' => '#/$defs/FieldPropsBase'],
                [
                    'type' => 'object',
                    'properties' => [
                        'options' => [
                            'type' => 'array',
                            'items' => [
                                'type' => 'object',
                                'required' => ['value', 'label'],
                                'properties' => [
                                    'value' => ['type' => 'string'],
                                    'label' => ['$ref' => '#/$defs/Label'],
                                    'allowed' => ['type' => 'boolean', 'description' => 'False for the option that the record holds and that may not be chosen any more. The client shows it, marked, while it is the value of the field, and does not offer it again. Without this key the option may be chosen.'],
                                ],
                                'additionalProperties' => false,
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }
}
