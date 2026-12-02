<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      Michael Meneses <michael@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Page\Contract;

use Middag\Ui\Page\AbstractPage;

/**
 * Marker for page classes.
 *
 * The interface declares no methods. Implement it by extending
 * {@see AbstractPage}. How a host finds, registers or
 * routes page classes is up to the host; this library does not discover
 * pages.
 *
 * @api
 */
interface PageInterface {}
