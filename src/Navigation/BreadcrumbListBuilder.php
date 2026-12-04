<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Navigation;

use InvalidArgumentException;
use Middag\Ui\Navigation\Contract\BreadcrumbInterface;
use Middag\Ui\Navigation\Contract\BreadcrumbListBuilderInterface;
use Middag\Ui\Shared\ValueObject\Translatable;

/**
 * Fluent builder for breadcrumb arrays.
 *
 * @api
 */
class BreadcrumbListBuilder implements BreadcrumbListBuilderInterface
{
    /** @var BreadcrumbInterface[] */
    private array $items = [];

    /**
     * Add a breadcrumb with a link.
     *
     * @throws InvalidArgumentException when $href uses a javascript:, data: or vbscript: scheme
     */
    public function item(string|Translatable $label, ?string $href = null): static
    {
        $this->items[] = new Breadcrumb($label, $href);

        return $this;
    }

    /**
     * Add the current (last) breadcrumb without a link.
     */
    public function current(string|Translatable $label): static
    {
        $this->items[] = new Breadcrumb($label);

        return $this;
    }

    /**
     * @return BreadcrumbInterface[]
     */
    public function all(): array
    {
        return $this->items;
    }
}
