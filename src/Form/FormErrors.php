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

use InvalidArgumentException;
use JsonSerializable;
use Middag\Ui\Shared\WireLists;
use stdClass;

/**
 * Validation errors for a form submission, keyed by field name.
 *
 * Each value is a {@see FieldError}: one message, a list of messages or
 * structured messages, or one structured message ({@see FieldMessage}). A
 * structured message may also be given as its serialized array (for example
 * when the map is rebuilt from the session); it is rebuilt as a FieldMessage on
 * serialization, so an empty `params` is dropped and a list `params` is
 * rejected, exactly as for a FieldMessage instance.
 * Two reserved key conventions the client honors:
 *  - The form-level key `_` ({@see self::FORM_LEVEL_KEY}) carries errors that
 *    belong to the whole form rather than a single field; the client renders
 *    these as a form-level alert instead of routing them to an input.
 *  - Dotted keys (e.g. `address.zip`) target nested fields.
 *
 * The map always serializes as a JSON object: an empty set is `{}`, never
 * `[]`, and sequential numeric field names (`0`, `1`) stay object keys.
 *
 * @api
 */
final readonly class FormErrors implements JsonSerializable
{
    /** Reserved key for errors that apply to the whole form, not one field. */
    public const string FORM_LEVEL_KEY = '_';

    /**
     * @param array<string, array{message: string, key: string, domain: string, params?: array<string, mixed>}|FieldMessage|list<array{message: string, key: string, domain: string, params?: array<string, mixed>}|FieldMessage|string>|string> $errors field name → message(s)
     */
    public function __construct(
        public array $errors = [],
    ) {}

    /**
     * Every structured message ({@see FieldMessage} or its array form), alone
     * or inside a list, becomes its normalized array form. The result is always
     * an object, so numeric field names do not collapse into a JSON list.
     *
     * @return stdClass
     *
     * @throws InvalidArgumentException when a structured message array lacks message/key/domain or carries list params
     */
    public function jsonSerialize(): stdClass
    {
        $errors = [];

        foreach ($this->errors as $name => $value) {
            $errors[$name] = $this->normalize($value, sprintf('Form errors "%s"', $name));
        }

        return (object) $errors;
    }

    /**
     * @api
     *
     * @return array<string, mixed>
     */
    public static function jsonSchema(): array
    {
        return [
            'type' => 'object',
            'description' => 'Validation errors keyed by field name. Each value is a message, a structured message (FieldMessage) or a list of either. The reserved key "_" carries form-level errors; dotted keys target nested fields.',
            'additionalProperties' => ['$ref' => '#/$defs/FieldError'],
        ];
    }

    private function normalize(mixed $value, string $field): mixed
    {
        // A structured message has names; a list has numbers, in order or not.
        if (is_array($value) && array_filter(array_keys($value), is_string(...)) === []) {
            return array_map(fn (mixed $message): mixed => $this->normalizeMessage($message, $field), WireLists::entries($value, $field));
        }

        return $this->normalizeMessage($value, $field);
    }

    /** One message: a string passes through; a structured message is rebuilt as a FieldMessage. */
    private function normalizeMessage(mixed $value, string $field): mixed
    {
        if ($value instanceof FieldMessage) {
            return $value->jsonSerialize();
        }

        if (is_array($value)) {
            return $this->fieldMessageFromArray($value, $field)->jsonSerialize();
        }

        return $value;
    }

    /** @param array<array-key, mixed> $value */
    private function fieldMessageFromArray(array $value, string $field): FieldMessage
    {
        $message = $value['message'] ?? null;
        $key = $value['key'] ?? null;
        $domain = $value['domain'] ?? null;
        $params = $value['params'] ?? [];

        if (!is_string($message) || !is_string($key) || !is_string($domain) || !is_array($params)) {
            throw new InvalidArgumentException($field . ': a structured field message needs string message, key and domain, and array params.');
        }

        return new FieldMessage($message, $key, $domain, $params);
    }
}
