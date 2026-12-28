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
use JsonSerializable;
use Middag\Ui\Shared\Enum\ActionIntent;
use Middag\Ui\Shared\ValueObject\Label;
use Middag\Ui\Shared\ValueObject\Translatable;

/**
 * Confirmation modal payload for a destructive or guarded action.
 *
 * @api
 */
final readonly class Confirmation implements JsonSerializable
{
    /**
     * @param null|ActionIntent $intent Emphasis of the confirm control. Omitted for a neutral dialog.
     *
     * @throws InvalidArgumentException when the title is empty
     */
    public function __construct(
        public string|Translatable $title,
        public string|Translatable $message,
        public string|Translatable|null $confirmLabel = null,
        public string|Translatable|null $cancelLabel = null,
        public ?ActionIntent $intent = null,
    ) {
        Label::assertFilled($this->title, 'Confirmation title');
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        $payload = [
            'title' => Label::serialize($this->title),
            'message' => Label::serialize($this->message),
        ];

        if ($this->intent instanceof ActionIntent) {
            $payload['intent'] = $this->intent->value;
        }

        if ($this->confirmLabel !== null) {
            $payload['confirmLabel'] = Label::serializeNullable($this->confirmLabel);
        }

        if ($this->cancelLabel !== null) {
            $payload['cancelLabel'] = Label::serializeNullable($this->cancelLabel);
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
        return ['type' => 'object', 'required' => ['title', 'message'],
            'properties' => ['title' => ['$ref' => '#/$defs/Label'], 'message' => ['$ref' => '#/$defs/Label'], 'intent' => ['$ref' => '#/$defs/ActionIntent'], 'confirmLabel' => ['$ref' => '#/$defs/Label'], 'cancelLabel' => ['$ref' => '#/$defs/Label']],
            'additionalProperties' => false];
    }
}
