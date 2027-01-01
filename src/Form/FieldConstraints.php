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

use JsonSerializable;

/**
 * Typed client-side validation constraints for a form field.
 *
 * These are HTML5-style hints for the client (`required`, `min`, `max`,
 * `minLength`, `maxLength`, `pattern`, `step`). They do not map the constraints
 * of any server-side validator, and the ui validates nothing: the server
 * validates the submission on its own terms.
 *
 * `pattern` is an ECMAScript regular expression without delimiters or flags,
 * read as the `v` flag reads it: the grammar of the `matches` operator of a
 * {@see FormCondition}, with the same parts left out. It has to match the whole
 * value of the field, while a condition looks for it anywhere.
 *
 * @api
 */
final readonly class FieldConstraints implements JsonSerializable
{
    public function __construct(
        public bool $required = false,
        public ?int $min = null,
        public ?int $max = null,
        public ?int $minLength = null,
        public ?int $maxLength = null,
        /** ECMAScript regular expression without delimiters or flags, as the `v` flag reads it. */
        public ?string $pattern = null,
        public ?string $step = null,
    ) {}

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        $payload = [];

        if ($this->required) {
            $payload['required'] = true;
        }

        if ($this->min !== null) {
            $payload['min'] = $this->min;
        }

        if ($this->max !== null) {
            $payload['max'] = $this->max;
        }

        if ($this->minLength !== null) {
            $payload['minLength'] = $this->minLength;
        }

        if ($this->maxLength !== null) {
            $payload['maxLength'] = $this->maxLength;
        }

        if ($this->pattern !== null) {
            $payload['pattern'] = $this->pattern;
        }

        if ($this->step !== null) {
            $payload['step'] = $this->step;
        }

        return $payload;
    }

    /**
     * @api
     *
     * @return array<string, mixed>
     */
    public static function jsonSchema(): array
    {
        return [
            'description' => 'HTML5-style client hints for a field: required, min, max, minLength, maxLength, pattern and step. They are not a mapping of server-side validator constraints, and the ui validates nothing.',
            'oneOf' => [
                [
                    'type' => 'object',
                    'properties' => [
                        'required' => ['const' => true],
                        'min' => ['type' => 'integer'],
                        'max' => ['type' => 'integer'],
                        'minLength' => ['type' => 'integer'],
                        'maxLength' => ['type' => 'integer'],
                        'pattern' => ['type' => 'string', 'description' => 'An ECMAScript regular expression pattern without delimiters or flags, read as the `v` flag reads it (the same grammar as the `matches` condition operator); the client tests it against the whole field value. The operations between sets (`&&` and `--` inside a class) are not part of it.'],
                        'step' => ['type' => 'string'],
                    ],
                    'additionalProperties' => false,
                ],
                // All-default constraints serialize to an empty PHP array → JSON [].
                ['type' => 'array', 'maxItems' => 0],
            ],
        ];
    }
}
