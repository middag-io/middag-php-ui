<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2027 MIDDAG (https://middag.io)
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
 * value of another type is sent as a string: a number as it is written, `true` as
 * `"true"`, `false` as `"false"` and `null` as `""`. The server and the client read
 * a condition by the same rules. The value of the field is the one the screen
 * keeps, before any conversion: a text as it was typed, with the spaces around
 * it; an empty text for a text that is empty; no entries for an empty list;
 * `false` for a box that is not marked; and nothing (`null`) for an empty number.
 * A field that holds a list is one text for `equals`, `not_equals`, `in` and
 * `not_in`: its entries joined by commas. With `a` and `b` marked it is `a,b`, so
 * `in` with `["a"]` does not hold: these operators do not say whether one entry is
 * marked. `empty` says whether none is.
 * What `value` means depends on the operator:
 *
 * - `equals`, `not_equals`: the string the field value is compared with, as text.
 *   A box is `"true"` or `"false"`, never `"1"`. `""` is the same as an empty
 *   text, and not as an empty number, which is what `empty` is for.
 * - `in`, `not_in`: the list of strings the field value is looked up in, as text.
 * - `gt`, `gte`, `lt`, `lte`: a numeric string (`"5"`, `"2.5"`); both sides are
 *   compared as numbers. When one of them is not a number, such as a date or an
 *   empty field, the condition does not hold.
 * - `truthy`, `falsy`, `exists`, `empty`: no operand; the client ignores
 *   `value`, and the server sends `""` because the key is required. As on
 *   the PHP server, a field value is falsy when PHP casts it to `false`
 *   (`null`, `false`, `0`, `0.0`, `'0'`, `''` or `[]`) and truthy otherwise,
 *   and it is empty when it is `null`, `''` or `[]`.
 * - `matches`: an ECMAScript regular expression pattern, without delimiters or
 *   flags, read as the `v` flag reads it and looked for anywhere in the field
 *   value, which has to be a text. An emoji is one character, and `\p{L}` is a
 *   letter of any alphabet. What that flag refuses is not a pattern: an escape
 *   that a character does not need (`a\-b`) and, inside a class, a punctuator
 *   with no escape (`[(]`) or a hyphen at the edge (`[a-]`). What the PHP
 *   server cannot answer as a browser does is left out: the operations between
 *   sets (`&&` and `--` inside a class), `\q{}`, a property of strings such as
 *   `\p{RGI_Emoji}`, and a flag inside the pattern (`(?i:a)`).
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
