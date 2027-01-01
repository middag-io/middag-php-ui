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

/**
 * Client-side validation rules for a form field, additive to the type-based
 * defaults the renderer derives from the component.
 *
 * A schema-only value shape (no instances) — referenced from
 * {@see FieldPropsBase} via the `validation` prop. Mirrors @middag-io/react's
 * `FormFieldValidation`.
 *
 * `pattern` is an ECMAScript regular expression without delimiters or flags,
 * read as the `v` flag reads it: the grammar of the `matches` operator of a
 * {@see FormCondition}, with the same parts left out. It has to match the whole
 * value of the field, while a condition looks for it anywhere. A pattern with
 * delimiters (`/^a$/i`) or flags is not part of the contract. These rules are hints for the client; the ui validates
 * nothing.
 *
 * @api
 */
final class FormFieldValidation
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
                'minLength' => ['type' => 'integer'],
                'maxLength' => ['type' => 'integer'],
                'pattern' => ['type' => 'string', 'description' => 'An ECMAScript regular expression pattern without delimiters or flags, read as the `v` flag reads it (the same grammar as the `matches` condition operator); the client tests it against the whole field value. The operations between sets (`&&` and `--` inside a class) are not part of it.'],
                'patternMessage' => ['$ref' => '#/$defs/Label'],
            ],
            'additionalProperties' => false,
        ];
    }
}
