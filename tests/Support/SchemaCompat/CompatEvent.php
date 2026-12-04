<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Tests\Support\SchemaCompat;

/**
 * How strict the gate is for a GitHub event: stale exceptions fail on a pull
 * request and only warn on the events that run without a pull request to fix.
 * An unknown or absent event is strict.
 *
 * @internal
 */
final class CompatEvent
{
    private const array LENIENT = ['push', 'schedule', 'workflow_dispatch'];

    public static function isLenient(?string $event): bool
    {
        return $event !== null && in_array($event, self::LENIENT, true);
    }
}
