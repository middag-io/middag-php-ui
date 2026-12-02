<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      Michael Meneses <michael@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Block\Contract;

use JsonSerializable;
use Middag\Ui\Block\LayoutDescriptor;

/**
 * Marker implemented by {@see LayoutDescriptor}.
 *
 * No signature of the library takes this type: `PageContract` takes the
 * concrete `LayoutDescriptor`. Type-hint `LayoutDescriptor` instead.
 *
 * @internal
 */
interface LayoutDescriptorInterface extends JsonSerializable {}
