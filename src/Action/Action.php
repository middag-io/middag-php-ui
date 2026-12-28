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

use InvalidArgumentException;
use Middag\Ui\Action\Contract\ActionInterface;
use Middag\Ui\Shared\Enum\ActionIntent;
use Middag\Ui\Shared\ValueObject\Label;
use Middag\Ui\Shared\ValueObject\Translatable;

/**
 * The single, canonical action value object.
 *
 * One labeled, intent-styled control with a target ({@see ActionTarget}).
 * Used everywhere an action appears — page header, row, bulk, block — so there
 * is exactly one action shape on the wire. "Bulk" / "row" is positional
 * context, not a distinct type.
 *
 * @api
 */
final readonly class Action implements ActionInterface
{
    /**
     * @param ?string $capability Opaque authorization token, mapped by the host
     *                            adapter (e.g. a host capability/permission identifier).
     *                            It is NOT a host API call — the framework treats
     *                            it as a transparent string and forwards it on the
     *                            wire; the adapter alone interprets/enforces it.
     *
     * @throws InvalidArgumentException when the label is empty
     */
    public function __construct(
        public string $id,
        public string|Translatable $label,
        public ActionTarget $target,
        public ActionIntent $intent = ActionIntent::Secondary,
        public ?string $icon = null,
        public ?Confirmation $confirmation = null,
        public ?string $capability = null,
        public bool $disabled = false,
        public bool $loading = false,
    ) {
        Label::assertFilled($this->label, 'Action label');
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        $payload = [
            'id' => $this->id,
            'label' => Label::serialize($this->label),
            'target' => $this->target->jsonSerialize(),
            'intent' => $this->intent->value,
        ];

        if ($this->icon !== null) {
            $payload['icon'] = $this->icon;
        }

        if ($this->confirmation instanceof Confirmation) {
            $payload['confirmation'] = $this->confirmation->jsonSerialize();
        }

        if ($this->capability !== null) {
            $payload['capability'] = $this->capability;
        }

        if ($this->disabled) {
            $payload['disabled'] = true;
        }

        if ($this->loading) {
            $payload['loading'] = true;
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
        return ['type' => 'object', 'required' => ['id', 'label', 'target', 'intent'],
            'properties' => ['id' => ['type' => 'string'], 'label' => ['$ref' => '#/$defs/Label'], 'target' => ['$ref' => '#/$defs/ActionTarget'], 'intent' => ['$ref' => '#/$defs/ActionIntent'], 'icon' => ['type' => 'string'], 'confirmation' => ['$ref' => '#/$defs/Confirmation'], 'capability' => ['type' => 'string'], 'disabled' => ['const' => true], 'loading' => ['const' => true]],
            'additionalProperties' => false];
    }
}
