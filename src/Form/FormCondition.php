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

use Middag\Ui\Schema\EnumPolicy;
use Middag\Ui\Shared\Enum\ConditionOperator;

/**
 * A reactive condition on a form field: visibility/state driven by another
 * field's value (`visibleWhen`, `hiddenWhen`, `disabledWhen`, `requiredWhen`).
 *
 * A schema-only value shape (no instances) — it is referenced from
 * {@see FieldPropsBase}. `operator` takes every value of the
 * {@see ConditionOperator} catalogue (`equals`, `not_equals`, `in`, `not_in`,
 * `gt`, `gte`, `lt`, `lte`, `truthy`, `falsy`, `exists`, `empty`, `matches`),
 * so a server-side condition keeps its operator on the client. The enum is
 * inline: `ConditionOperator` has no `$def` in the published schema.
 *
 * `value` is always a string or a list of strings on the wire, so a server
 * value of another type is sent as a string. Its meaning depends on the
 * operator:
 *
 * - `equals`, `not_equals`: the string the field value is compared with.
 * - `in`, `not_in`: the list of strings the field value is looked up in.
 * - `gt`, `gte`, `lt`, `lte`: a numeric string (`"5"`, `"2.5"`); the client
 *   compares both sides as numbers.
 * - `truthy`, `falsy`, `exists`, `empty`: no operand; the client ignores
 *   `value`, and the server sends `""` because the key is required. As on
 *   the PHP server, a field value is falsy when PHP casts it to `false`
 *   (`null`, `false`, `0`, `0.0`, `'0'`, `''` or `[]`) and truthy otherwise,
 *   and it is empty when it is `null`, `''` or `[]`.
 * - `matches`: an ECMAScript-compatible regular expression pattern, without
 *   delimiters or flags, tested against the field value.
 *
 * @api
 */
final class FormCondition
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
            'required' => ['field', 'operator', 'value'],
            'properties' => [
                'field' => ['type' => 'string'],
                'operator' => ['enum' => array_column(ConditionOperator::cases(), 'value')] + EnumPolicy::inline('FormCondition.operator'),
                'value' => [
                    'oneOf' => [
                        ['type' => 'string'],
                        ['type' => 'array', 'items' => ['type' => 'string']],
                    ],
                ],
            ],
            'additionalProperties' => false,
        ];
    }
}
