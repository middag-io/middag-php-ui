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
 * The `data` of an `empty_state` block: a variant, icon or animation,
 * description and up to two calls to action.
 *
 * A schema-only value shape (no instances): it types block data for schema
 * consumers. {@see BlockBuilder} keeps taking plain arrays.
 *
 * @api
 */
final class EmptyStateBlockData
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
            'properties' => [
                'variant' => ['$ref' => '#/$defs/EmptyStateVariant'],
                'icon' => ['type' => 'string'],
                'lottieUrl' => ['type' => 'string'],
                'description' => ['$ref' => '#/$defs/Label'],
                'cta' => [
                    'type' => 'object',
                    'required' => ['label'],
                    'properties' => [
                        'label' => ['$ref' => '#/$defs/Label'],
                        'href' => ['type' => 'string'],
                        'method' => [
                            'enum' => ['get', 'post'],
                            ...EnumPolicy::inline('EmptyStateBlockData cta.method'),
                        ],
                    ],
                    'additionalProperties' => false,
                ],
                'ctaSecondary' => [
                    'type' => 'object',
                    'required' => ['label', 'href'],
                    'properties' => [
                        'label' => ['$ref' => '#/$defs/Label'],
                        'href' => ['type' => 'string'],
                    ],
                    'additionalProperties' => false,
                ],
            ],
            'additionalProperties' => false,
        ];
    }
}
