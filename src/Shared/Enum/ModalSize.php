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
 * How wide a modal opened by an ActionTarget asks to be.
 *
 * A request, not a measurement: the contract carries no pixels, because what a
 * size means is the renderer's to decide. The catalog exists because the first
 * real content modal — a reference guide whose body is mostly tables — does not
 * fit a confirmation-sized dialog, and the alternative was the consumer
 * shipping CSS to widen someone else's component.
 *
 * @api
 */
enum ModalSize: string
{
    use ProvidesJsonSchema;

    case Small = 'sm';

    case Medium = 'md';

    case Large = 'lg';

    case Full = 'full';
}
