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
 * Semantic colour of a status item, the accent of a status strip, a cell
 * value, a timeline entry, a `statusMap` value or a navigation node.
 *
 * An open enum: the client renderer falls back to `neutral` for a value it
 * does not know, so a new value ships in a MINOR. A colour outside this
 * vocabulary comes from the theme, never from a free string on the wire.
 *
 * @api
 */
enum Tone: string
{
    use ProvidesJsonSchema;

    case Neutral = 'neutral';

    case Info = 'info';

    case Success = 'success';

    case Warning = 'warning';

    case Danger = 'danger';
}
