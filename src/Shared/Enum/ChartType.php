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
 * Chart block render types (line/bar/area), an open vocabulary: adding a value is a
 * MINOR change (see API-STABILITY.md).
 *
 * Kept intentionally minimal so the wire contract stays small and stable;
 * hosts/adapters may extend the rendered chart vocabulary downstream.
 *
 * @api
 */
enum ChartType: string
{
    use ProvidesJsonSchema;

    case Line = 'line';

    case Bar = 'bar';

    case Area = 'area';
}
