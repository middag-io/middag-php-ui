<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      Michael Meneses <michael@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Page;

use LogicException;
use Middag\Ui\Page\Contract\PageContractInterface;
use Middag\Ui\Page\Contract\PageInterface;

/**
 * Base class for pages that produce a page contract.
 *
 * A subclass sets the SLUG constant, which slug() returns, and may override
 * build() to return its contract, usually composed with a PageBuilder. The
 * library does not read SLUG or call build() itself; how a host uses them is
 * up to the host.
 *
 * @api
 */
abstract class AbstractPage implements PageInterface
{
    /**
     * The page slug returned by slug(). Subclasses set it; the default is an
     * empty string.
     */
    public const SLUG = '';

    /**
     * Returns the page slug, defaulting to the SLUG constant via late static binding.
     */
    public function slug(): string
    {
        return static::SLUG;
    }

    /**
     * Build the page contract.
     *
     * Single-page implementations compose the contract through a PageBuilder:
     *
     *   return PageBuilder::page(static::SLUG)
     *       ->title(...)
     *       ->layout(...)
     *       ->region('content', [...])
     *       ->build();
     *
     * Multi-method pages (one method per route, dispatched by the controller)
     * do not use this entry point and inherit this default, which throws if
     * invoked. Override only when the page has a single canonical contract.
     */
    public function build(): PageContractInterface
    {
        throw new LogicException(sprintf(
            '%s does not implement build(); it is a multi-method page dispatched by named controller methods.',
            static::class,
        ));
    }
}
