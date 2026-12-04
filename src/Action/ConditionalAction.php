<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Action;

use Middag\Ui\Form\FormCondition;

/**
 * A row-level action: the canonical {@see Action} plus per-row conditions,
 * evaluated by the client against each row of a table or card grid.
 *
 * `visibleWhen`, `disabledWhen` and `loadingWhen` take a
 * {@see FormCondition}; `disabledReasonField` names the row
 * field that holds the tooltip shown while the action is disabled; `variant`
 * draws it as an icon or a button.
 *
 * A schema-only value shape (no instances). A plain serialized {@see Action}
 * is a valid ConditionalAction.
 *
 * @api
 */
final class ConditionalAction
{
    private function __construct() {}

    /**
     * @api
     *
     * @return array<string, mixed>
     */
    public static function jsonSchema(): array
    {
        $schema = Action::jsonSchema();
        $schema['properties'] = [
            ...$schema['properties'],
            'variant' => ['$ref' => '#/$defs/ConditionalActionVariant'],
            'visibleWhen' => ['$ref' => '#/$defs/FormCondition'],
            'disabledWhen' => ['$ref' => '#/$defs/FormCondition'],
            'loadingWhen' => ['$ref' => '#/$defs/FormCondition'],
            'disabledReasonField' => ['type' => 'string'],
        ];

        return $schema;
    }
}
