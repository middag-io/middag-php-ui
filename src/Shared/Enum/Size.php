<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Shared\Enum;

use Middag\Ui\Shared\Concerns\ProvidesJsonSchema;

/**
 * A size a renderer may round to its nearest step; a request, not a measurement.
 *
 * The contract carries no pixels here, because what a size means is the
 * renderer's to decide: a renderer with fewer steps rounds to the nearest one
 * it has.
 *
 * @api
 */
enum Size: string
{
    use ProvidesJsonSchema;

    case ExtraSmall = 'xs';

    case Small = 'sm';

    case Medium = 'md';

    case Large = 'lg';

    case ExtraLarge = 'xl';

    case Full = 'full';
}
