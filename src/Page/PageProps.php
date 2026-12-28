<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Page;

/**
 * The props of a page response: the `contract` plus the page-level settings
 * that travel next to it, as {@see PageBuilder::toProps()} returns them.
 *
 * - `contract` — the {@see PageContract}.
 * - `overlay` — render the page in a full-screen overlay. Rendered by the
 *   open-source client.
 * - `editablePanel` — the side panel that loads and submits a form. The
 *   open-source client's `BasicShell` mounts it from this prop when the page
 *   carries one. An `ActionTarget` of kind `panel` that carries its own
 *   `endpoint` replaces it for that opening, so a page whose panel actions all
 *   carry their URLs needs no `editablePanel` at all (UI-006).
 * - `help` and `inspector` — the open layer that carries the page help and the
 *   inspector side panel to a client that renders them; the open-source client
 *   passes them through to a commercial client. Both are also inside the
 *   contract.
 *
 * The root is open, so a host can merge its own props (such as the shared
 * props) into the same object; the typed slots stay strict.
 *
 * A schema-only value shape (no instances): it types the props for schema
 * consumers. {@see PageBuilder::toProps()} keeps returning a plain array.
 *
 * @api
 */
final class PageProps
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
            'description' => 'The props of a page response: the contract plus the page-level settings that travel next to it. overlay is rendered by the open-source client, whose BasicShell also mounts editablePanel from this prop; an ActionTarget of kind panel that carries its own endpoint replaces it for that opening. help and inspector are the open layer that carries data to a commercial client. The root is open so a host can merge its own props.',
            'required' => ['contract'],
            'properties' => [
                'contract' => ['$ref' => '#/$defs/PageContract'],
                'overlay' => ['type' => 'boolean'],
                'help' => [
                    'type' => 'object',
                    'required' => ['title', 'body'],
                    'properties' => [
                        'title' => ['$ref' => '#/$defs/Label'],
                        'body' => ['$ref' => '#/$defs/Label'],
                        'learnMore' => ['type' => ['string', 'null']],
                    ],
                    'additionalProperties' => false,
                ],
                'inspector' => ['$ref' => '#/$defs/InspectorDescriptor'],
                'editablePanel' => ['$ref' => '#/$defs/EditablePanelDescriptor'],
            ],
            'additionalProperties' => true,
        ];
    }
}
