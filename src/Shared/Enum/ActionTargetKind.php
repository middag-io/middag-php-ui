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
 * Discriminator for an ActionTarget value object.
 *
 * - `link`    — navigate to a URL (href).
 * - `route`   — navigate to a host-named route resolved client-side.
 * - `request` — trigger an HTTP request (mutation).
 * - `panel`   — open the editable side panel for the acting row (data resolves
 *               from the page-level `editablePanel` config, keyed by row id).
 * - `modal`   — open a modal carrying blocks of its own. The only target whose
 *               payload is content rather than a destination.
 *
 * @api
 */
enum ActionTargetKind: string
{
    use ProvidesJsonSchema;

    case Link = 'link';

    case Route = 'route';

    case Request = 'request';

    case Panel = 'panel';

    case Modal = 'modal';
}
