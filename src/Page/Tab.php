<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Page;

use InvalidArgumentException;
use JsonSerializable;
use Middag\Ui\Block\Contract\BlockDescriptorInterface;
use Middag\Ui\Shared\ValueObject\Label;
use Middag\Ui\Shared\ValueObject\Translatable;
use Middag\Ui\Shared\WireLists;

/**
 * A single tab within a tabs container block.
 *
 * Carries the tab identity, its label (i18n intent or literal), and the
 * blocks rendered when the tab is active.
 *
 * @api
 */
final readonly class Tab implements JsonSerializable
{
    /**
     * @param BlockDescriptorInterface[] $blocks
     *
     * @throws InvalidArgumentException when the label is empty
     */
    public function __construct(
        public string $id,
        public string|Translatable $label,
        public array $blocks = [],
        public ?bool $disabled = null,
    ) {
        Label::assertFilled($this->label, 'Tab label');
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        $out = [
            'id' => $this->id,
            'label' => Label::serialize($this->label),
            'blocks' => array_map(
                static fn (BlockDescriptorInterface $block): array => $block->jsonSerialize(),
                WireLists::entries($this->blocks, 'Tab blocks'),
            ),
        ];
        if ($this->disabled !== null) {
            $out['disabled'] = $this->disabled;
        }

        return $out;
    }

    /**
     * @api
     *
     * @return array<string, mixed>
     */
    public static function jsonSchema(): array
    {
        return ['type' => 'object', 'required' => ['id', 'label', 'blocks'],
            'properties' => [
                'id' => ['type' => 'string'],
                'label' => ['$ref' => '#/$defs/Label'],
                'blocks' => ['type' => 'array', 'items' => ['$ref' => '#/$defs/BlockDescriptor']],
                'disabled' => ['type' => 'boolean'],
            ],
            'additionalProperties' => false];
    }
}
