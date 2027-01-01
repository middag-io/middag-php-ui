<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2027 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Tests\Form;

use DateTimeInterface;
use Middag\Ui\Form\CalendarDate;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(CalendarDate::class)]
final class CalendarDateTest extends TestCase
{
    /**
     * @param list<string> $formats
     */
    #[Test]
    #[DataProvider('values')]
    public function onlyADateThatExistsAndHasTheFormatIsRead(mixed $value, array $formats, ?string $read): void
    {
        self::assertSame($read, CalendarDate::parse($value, $formats)?->format(DateTimeInterface::ATOM));
    }

    /** @return iterable<string, array{mixed, list<string>, ?string}> */
    public static function values(): iterable
    {
        $day = [CalendarDate::DATE];

        yield 'a day' => ['2026-12-28', $day, '2026-12-28T00:00:00+00:00'];

        yield 'a leap day' => ['2028-02-29', $day, '2028-02-29T00:00:00+00:00'];

        yield 'a day that does not exist' => ['2026-02-29', $day, null];

        yield 'a month with one digit' => ['2026-2-03', $day, null];

        yield 'the year zero' => ['0000-01-01', $day, null];

        yield 'a day and more' => ['2026-12-28T10:00', $day, null];

        yield 'an empty text' => ['', $day, null];

        yield 'nothing' => [null, $day, null];

        yield 'a number' => [20261228, $day, null];

        yield 'a time with seconds' => ['2026-12-28T10:20:30', CalendarDate::DATE_TIME, '2026-12-28T10:20:30+00:00'];

        yield 'a time with no seconds' => ['2026-12-28T10:20', CalendarDate::DATE_TIME, '2026-12-28T10:20:00+00:00'];

        yield 'an hour that does not exist' => ['2026-12-28T25:00', CalendarDate::DATE_TIME, null];
    }
}
