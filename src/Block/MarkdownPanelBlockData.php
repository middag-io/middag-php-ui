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
 * The `data` of a `markdown_panel` block: markdown `content` and an optional
 * `maxHeight` in pixels.
 *
 * A schema-only value shape (no instances): it types block data for schema
 * consumers. {@see BlockBuilder} keeps taking plain arrays.
 *
 * @api
 */
final class MarkdownPanelBlockData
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
            'required' => ['content'],
            'properties' => [
                'content' => ['type' => 'string', 'description' => 'Markdown. The client draws the formatting and leaves out raw HTML; a link or an image inside follows PageContract.allowedLinks.'],
                'maxHeight' => ['type' => 'number'],
            ],
            'additionalProperties' => false,
        ];
    }
}
