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

use InvalidArgumentException;
use JsonSerializable;
use Middag\Ui\Shared\ValueObject\Label;
use Middag\Ui\Shared\ValueObject\Translatable;
use Middag\Ui\Shared\WireLists;

/**
 * A single step in a multi-step (wizard) form.
 *
 * `fields` carries field names referencing schema entries; the renderer
 * resolves each name to its field. Only names (strings) are accepted: a
 * field definition is a boundary object that does not serialize to the wire,
 * so it must not be embedded here.
 *
 * Outside the support promise: the first-party client does not render
 * multi-step forms, so this type and the `steps` it fills may change or be
 * removed in any release.
 *
 * @internal
 */
final readonly class FormStep implements JsonSerializable
{
    /**
     * @param array<int, string> $fields Field names referencing schema entries
     *
     * @throws InvalidArgumentException when the label is empty
     */
    public function __construct(
        public string $id,
        public string|Translatable $label,
        public array $fields = [],
        public string|Translatable|null $help = null,
    ) {
        Label::assertFilled($this->label, 'FormStep label');
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        $payload = [
            'id' => $this->id,
            'label' => Label::serialize($this->label),
            'fields' => WireLists::entries($this->fields, 'Form step fields'),
        ];

        if ($this->help !== null) {
            $payload['help'] = Label::serializeNullable($this->help);
        }

        return $payload;
    }

    /** @return array<string, mixed> */
    public static function jsonSchema(): array
    {
        return [
            'type' => 'object',
            'description' => 'One step of a multi-step form panel. Outside the promise: the first-party client does not render steps, and the shape may change in any release.',
            'required' => ['id', 'label', 'fields'],
            'properties' => [
                'id' => ['type' => 'string'],
                'label' => ['$ref' => '#/$defs/Label'],
                'fields' => ['type' => 'array', 'items' => ['type' => 'string']],
                'help' => ['$ref' => '#/$defs/Label'],
            ],
            'additionalProperties' => false,
        ];
    }
}
