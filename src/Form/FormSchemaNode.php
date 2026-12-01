<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      Michael Meneses <michael@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Form;

use Middag\Ui\Block\FormPanelBlockData;

/**
 * The form schema tree node union: a field, section, group or header.
 *
 * A schema-only umbrella (no instances) — the recursion anchor referenced by
 * {@see FormSectionNode} and {@see FormGroupNode} children, and the single
 * `$def` @middag-io/react codegen turns into the `FormSchemaNode` discriminated
 * union. It is reachable from the PageContract and Fragment trees through the
 * `schema` of a `form_panel` block ({@see FormPanelBlockData}), so
 * the recursive cycle is part of the published roots.
 *
 * @api
 */
final class FormSchemaNode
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
            'oneOf' => [
                ['$ref' => '#/$defs/FormFieldNode'],
                ['$ref' => '#/$defs/FormSectionNode'],
                ['$ref' => '#/$defs/FormGroupNode'],
                ['$ref' => '#/$defs/FormHeaderNode'],
            ],
        ];
    }
}
