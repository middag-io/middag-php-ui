<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Navigation\Contract;

use InvalidArgumentException;
use Middag\Ui\Shared\ValueObject\Translatable;

/** @api */
interface BreadcrumbListBuilderInterface
{
    /**
     * Add a breadcrumb with a link.
     *
     * @throws InvalidArgumentException when $href uses a javascript:, data: or vbscript: scheme
     */
    public function item(string|Translatable $label, ?string $href = null): static;

    public function current(string|Translatable $label): static;

    /** @return BreadcrumbInterface[] */
    public function all(): array;
}
