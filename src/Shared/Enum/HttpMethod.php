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
 * HTTP method for a request-target action.
 *
 * @api
 */
enum HttpMethod: string
{
    use ProvidesJsonSchema;

    case Get = 'get';

    case Post = 'post';

    case Put = 'put';

    case Patch = 'patch';

    case Delete = 'delete';

    case Options = 'options';
}
