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

/**
 * Client-side validation rules for a form field, additive to the type-based
 * defaults the renderer derives from the component.
 *
 * A schema-only value shape (no instances) — referenced from
 * {@see FieldPropsBase} via the `validation` prop. Mirrors @middag-io/react's
 * `FormFieldValidation`.
 *
 * `pattern` is a regular expression without delimiters or flags, written in the
 * common ECMAScript/PCRE subset: the same rule as the `matches` operator of a
 * {@see FormCondition}. A pattern with delimiters (`/^a$/i`) or flags is not
 * part of the contract. These rules are hints for the client; the ui validates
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
                'pattern' => ['type' => 'string', 'description' => 'A regular expression pattern without delimiters or flags, in the common ECMAScript/PCRE subset (the same rule as the `matches` condition operator); the client tests it against the whole field value.'],
                'patternMessage' => ['$ref' => '#/$defs/Label'],
            ],
            'additionalProperties' => false,
        ];
    }
}
