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

use Middag\Ui\Block\Contract\LayoutElementInterface;
use Middag\Ui\Form\Contract\FieldInterface;

/**
 * Inline field group (e.g. side-by-side fields within a section).
 *
 * Immutable: `fields()` returns a new instance with the given children rather
 * than mutating in place.
 *
 * Construct via the {@see Group::of()} factory (the constructor is private).
 *
 * @api
 */
final readonly class Group implements LayoutElementInterface
{
    /**
     * @param array<int, FieldInterface|LayoutElementInterface> $children
     */
    private function __construct(
        private string $id,
        private array $children = [],
    ) {}

    public static function of(string $id): self
    {
        return new self($id);
    }

    public function fields(FieldInterface|LayoutElementInterface ...$items): self
    {
        // A variadic collected from named arguments is keyed by argument name.
        // The children of a group are positional, so the keys are dropped.
        return new self($this->id, array_values($items));
    }

    public function id(): string
    {
        return $this->id;
    }

    /** @return array<int, FieldInterface|LayoutElementInterface> */
    public function children(): array
    {
        return $this->children;
    }
}
