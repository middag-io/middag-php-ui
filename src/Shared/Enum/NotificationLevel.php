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
 * Severity level of a user-facing notification (flash / toast).
 *
 * The most severe level is `danger`, the word the action intents and the
 * tones use for the same meaning; there is no `error` level.
 *
 * @api
 */
enum NotificationLevel: string
{
    use ProvidesJsonSchema;

    case Success = 'success';

    case Info = 'info';

    case Warning = 'warning';

    case Danger = 'danger';
}
