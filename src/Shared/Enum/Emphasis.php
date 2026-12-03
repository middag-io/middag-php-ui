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
 * How much a badge stands out, such as the badge of a navigation node.
 *
 * `subtle` is a quiet count; `strong` asks for attention, such as an alert.
 *
 * An open enum: the client renderer falls back to `subtle` for a value it
 * does not know, so a new value ships in a MINOR. The colour of the badge
 * comes from the theme, never from a free string on the wire.
 *
 * @api
 */
enum Emphasis: string
{
    use ProvidesJsonSchema;

    case Subtle = 'subtle';

    case Strong = 'strong';
}
