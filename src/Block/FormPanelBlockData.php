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
 * The `data` of a `form_panel` block, as {@see BlockBuilder::formPanel()} emits it.
 *
 * `method` is lowercase (`post`, `put` or `patch`). `schema` is the list of form
 * schema nodes, `values` the current field values (an empty set may serialize as
 * `[]`), `errors` the validation errors of the last submission (no errors may also
 * serialize as `[]`) and `steps` the
 * wizard steps when the form is multi-step. `meta` is open: it carries
 * `validation`, `multiStep` and `cancelHref` among other display options.
 *
 * Submission rule: an optional empty field is sent as `null` or omitted, never
 * as `''` in JSON.
 *
 * A schema-only value shape (no instances): it types block data for schema
 * consumers. {@see BlockBuilder} keeps taking plain arrays and value objects.
 *
 * @api
 */
final class FormPanelBlockData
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
            'description' => 'A form panel. Submission rule: an optional empty field is sent as null or omitted, never as an empty string in JSON.',
            'required' => ['action', 'method', 'schema', 'values', 'errors', 'meta'],
            'properties' => [
                'action' => ['type' => 'string'],
                'method' => ['type' => 'string', 'enum' => ['post', 'put', 'patch']] + EnumPolicy::inline('FormPanelBlockData.method'),
                'schema' => [
                    'type' => 'array',
                    'items' => ['$ref' => '#/$defs/FormSchemaNode'],
                ],
                'values' => [
                    'oneOf' => [
                        ['type' => 'object', 'additionalProperties' => true],
                        ['type' => 'array', 'maxItems' => 0],
                    ],
                ],
                'errors' => [
                    'oneOf' => [
                        ['$ref' => '#/$defs/FormErrors'],
                        ['type' => 'array', 'maxItems' => 0],
                    ],
                ],
                'meta' => [
                    'type' => 'object',
                    'properties' => [
                        'validation' => ['type' => 'string'],
                        'multiStep' => ['type' => 'boolean', 'description' => 'Outside the support promise: may change or be removed in any release. The first-party client does not render multi-step forms.'],
                        'cancelHref' => ['type' => 'string'],
                    ],
                    'additionalProperties' => true,
                ],
                'steps' => [
                    'type' => 'array',
                    'items' => ['$ref' => '#/$defs/FormStep'],
                    'description' => 'Wizard steps. Outside the support promise: may change or be removed in any release. The first-party client does not render multi-step forms.',
                ],
                'multiStep' => ['type' => 'boolean', 'description' => 'Outside the support promise: may change or be removed in any release. The first-party client does not render multi-step forms.'],
            ],
            'additionalProperties' => false,
        ];
    }
}
