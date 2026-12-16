<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Form;

use DateTimeImmutable;
use DateTimeZone;

/**
 * Parses a wire date written in the format of a native input.
 *
 * One round-trip through {@see DateTimeImmutable::createFromFormat()} in UTC:
 * UTC has no DST gap, so every wall-clock time exists, and re-formatting the
 * parsed value rejects an overflowed date such as `2026-02-30`, which PHP
 * would otherwise roll over into March. The year 0000 is refused, because a
 * native input drops a bound outside 0001-9999.
 *
 * Shared by {@see DateHintGuard} (the `min`/`max` hints of a `date` or
 * `datetime` field, which throws on a bad hint) and {@see DateRangeValue} (the
 * two calendar days of a `date_range` value). The rule lives here once; what
 * each caller does with a value it cannot parse is the caller's own.
 *
 * @internal
 */
final class CalendarDate
{
    /** The format of a `date` field and of both ends of a `date_range` value. */
    public const string DATE = 'Y-m-d';

    /** The formats of a `datetime` field, in the order they are tried. */
    public const array DATE_TIME = ['Y-m-d\TH:i:s', 'Y-m-d\TH:i'];

    private function __construct() {}

    /**
     * The value parsed in the first format it matches exactly, or `null` when
     * it matches none (including a non-string and an impossible date).
     *
     * @param list<string> $formats
     */
    public static function parse(mixed $value, array $formats = [self::DATE]): ?DateTimeImmutable
    {
        if (!\is_string($value)) {
            return null;
        }

        foreach ($formats as $format) {
            $parsed = DateTimeImmutable::createFromFormat('!' . $format, $value, new DateTimeZone('UTC'));

            if ($parsed instanceof DateTimeImmutable && $parsed->format($format) === $value && !str_starts_with($value, '0000')) {
                return $parsed;
            }
        }

        return null;
    }
}
