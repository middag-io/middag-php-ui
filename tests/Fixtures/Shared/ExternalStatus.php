<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Tests\Fixtures\Shared;

use Middag\Ui\Shared\Concerns\ProvidesJsonSchema;

/**
 * A string-backed enum declared outside the package, the way a consumer
 * declares one, to hold the `ProvidesJsonSchema` promise to that consumer.
 *
 * @internal
 */
enum ExternalStatus: string
{
    use ProvidesJsonSchema;

    case Open = 'open';

    case Closed = 'closed';
}
