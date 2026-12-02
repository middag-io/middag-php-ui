<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      Michael Meneses <michael@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Shared\Enum;

use Middag\Ui\Shared\Concerns\ProvidesJsonSchema;

/**
 * Presentation variant of a `card_grid` block (`data.variant`).
 *
 * The library names only the `default` card. `data.variant` is open: it takes
 * this value or any other string, which a client may render as its own card
 * variant and otherwise renders as the default card. A new value ships in a
 * MINOR.
 *
 * @api
 */
enum CardGridVariant: string
{
    use ProvidesJsonSchema;

    case Default = 'default';
}
