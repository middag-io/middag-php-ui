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
 * Cell value of an `annotated` column: primary text with an optional prefix
 * badge, muted sublabel and tone.
 *
 * A schema-only value shape (no instances): it types block data for schema
 * consumers. {@see BlockBuilder} keeps taking plain arrays.
 *
 * @api
 */
final class AnnotatedValue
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
            'required' => ['text'],
            'properties' => [
                'text' => ['type' => 'string'],
                'badge' => [
                    'type' => 'object',
                    'required' => ['label', 'tone'],
                    'properties' => [
                        'label' => ['$ref' => '#/$defs/Label'],
                        'tone' => ['$ref' => '#/$defs/Tone'],
                    ],
                    'additionalProperties' => false,
                ],
                'sublabel' => ['type' => 'string'],
                'tone' => ['$ref' => '#/$defs/Tone'],
            ],
            'additionalProperties' => false,
        ];
    }
}
