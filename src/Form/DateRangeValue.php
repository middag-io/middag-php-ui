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
use InvalidArgumentException;
use JsonSerializable;
use Middag\Ui\Block\DenseTableFilterDef;
use Middag\Ui\Schema\EnumPolicy;

/**
 * The wire value of a `date_range` form field.
 *
 * The field is a period selector, not a pair of dates: `period` says which
 * calendar unit the user picked and `operator` how the range is read, and the
 * other keys carry the choice in the form that unit uses. `day` carries
 * `startDate` and `endDate`; `month`, `quarter` and `half-year` carry `year`
 * plus `month`, `quarter` or `halfYear` for a single unit, or `rangeStart` and
 * `rangeEnd` for a span; `year` carries `year`.
 *
 * Both ends are calendar days, `YYYY-MM-DD`, never an instant: the client
 * builds them from the local date components, because `toISOString()` would
 * turn midnight in a zone west of Greenwich into the previous or next UTC day,
 * and the host reads a value without an offset in its own time zone anyway.
 *
 * An absent part is an **omitted key**: neither `null` nor `""` is a value of
 * this shape. The client always emits `period` and `operator`; a host that
 * seeds `values` with the two dates alone may omit them, and the client reads
 * such a value by falling back to its own defaults — leniency of the reader,
 * not a promise of the contract.
 *
 * Not to be confused with `FormFieldNode` `props.operator`, which is the
 * field's preset (which operator the selector opens with). This `operator` is
 * what the user chose.
 *
 * `month`, `quarter` and `halfYear` are zero-based indexes into the labels of
 * their unit, as the client reads them, not ordinals: January is `0`, the
 * first quarter `0`, the first half `0`.
 *
 * The shape mirrors @middag-io/react's `DateRangePayload`
 * (`base/form/fields/date-range-value.ts`), the value the field submits. The
 * `date_range` **filter** of a `dense_table` is a different shape and is not
 * this type: it travels as a positional `[from, to]` pair of strings (see
 * {@see DenseTableFilterDef}).
 *
 * @api
 */
final readonly class DateRangeValue implements JsonSerializable
{
    /** The calendar unit the selector works in. */
    public const array PERIODS = ['day', 'month', 'quarter', 'half-year', 'year'];

    /** How the chosen unit is read as a range. */
    public const array OPERATORS = ['is', 'before', 'after', 'between'];

    /**
     * @param null|array{year: int, value: int} $rangeStart first unit of a span of months, quarters or half-years
     * @param null|array{year: int, value: int} $rangeEnd   last unit of that span
     *
     * @throws InvalidArgumentException when `period` or `operator` is not one of the values above,
     *                                  when a date is not a calendar day (`YYYY-MM-DD`, year 0001 to 9999),
     *                                  or when a range end is not `{year, value}` of integers
     */
    public function __construct(
        public ?string $period = null,
        public ?string $operator = null,
        public ?string $startDate = null,
        public ?string $endDate = null,
        public ?int $year = null,
        public ?int $month = null,
        public ?int $quarter = null,
        public ?int $halfYear = null,
        public ?array $rangeStart = null,
        public ?array $rangeEnd = null,
    ) {
        self::assertOneOf($period, self::PERIODS, 'period');
        self::assertOneOf($operator, self::OPERATORS, 'operator');
        self::assertCalendarDay($startDate, 'startDate');
        self::assertCalendarDay($endDate, 'endDate');
        self::assertRangeEnd($rangeStart, 'rangeStart');
        self::assertRangeEnd($rangeEnd, 'rangeEnd');
    }

    /**
     * Only the parts that have a value: an absent part is an omitted key, as
     * the client emits it.
     *
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        $payload = [];

        foreach ([
            'period' => $this->period,
            'operator' => $this->operator,
            'startDate' => $this->startDate,
            'endDate' => $this->endDate,
            'year' => $this->year,
            'month' => $this->month,
            'quarter' => $this->quarter,
            'halfYear' => $this->halfYear,
            'rangeStart' => $this->rangeStart,
            'rangeEnd' => $this->rangeEnd,
        ] as $key => $value) {
            if ($value !== null) {
                $payload[$key] = $value;
            }
        }

        return $payload;
    }

    /**
     * @api
     *
     * @return array<string, mixed>
     */
    public static function jsonSchema(): array
    {
        $calendarDay = [
            'type' => 'string',
            'format' => 'date',
            'pattern' => '^(?!0000)\d{4}-\d{2}-\d{2}$',
            'description' => 'A calendar day (YYYY-MM-DD), year 0001 to 9999; never an instant and never a date-time. An end the user left open is an omitted key, not null and not an empty string.',
        ];
        $rangeEnd = [
            'type' => 'object',
            'required' => ['year', 'value'],
            'properties' => [
                'year' => ['type' => 'integer'],
                'value' => ['type' => 'integer', 'description' => 'Zero-based index of the unit inside the year: January or the first quarter or the first half is 0.'],
            ],
            'additionalProperties' => false,
        ];
        $unitIndex = ['type' => 'integer', 'description' => 'Zero-based index inside the year, not an ordinal: January is 0, the first quarter 0, the first half 0.'];

        return ['oneOf' => [[
            'type' => 'object',
            'description' => 'The value of a date_range form field. Every key is optional: the client always emits period and operator, and a host may seed the value with the dates alone, which the client reads by falling back to its own defaults. An absent part is an omitted key, never null and never an empty string. The date_range filter of a dense_table is a different shape (a positional [from, to] pair), not this one.',
            'properties' => [
                'period' => ['enum' => self::PERIODS, 'description' => 'The calendar unit the selector works in. Not the field preset: that is FormFieldNode props.operator.'] + EnumPolicy::inline('DateRangeValue.period'),
                'operator' => ['enum' => self::OPERATORS, 'description' => 'How the chosen unit is read as a range, as the user set it. The field preset of the same name lives in FormFieldNode props.operator.'] + EnumPolicy::inline('DateRangeValue.operator'),
                'startDate' => $calendarDay,
                'endDate' => $calendarDay,
                'year' => ['type' => 'integer'],
                'month' => $unitIndex,
                'quarter' => $unitIndex,
                'halfYear' => $unitIndex,
                'rangeStart' => $rangeEnd,
                'rangeEnd' => $rangeEnd,
            ],
            'additionalProperties' => false,
        ], [
            // An empty value: PHP encodes an empty map as a JSON array, the same
            // allowance the form_panel `values` and the dense_table `filters` make.
            'type' => 'array',
            'maxItems' => 0,
            'description' => 'An empty value, the JSON form of an empty PHP map.',
        ]]];
    }

    /** @param list<string> $allowed */
    private static function assertOneOf(?string $value, array $allowed, string $name): void
    {
        if ($value !== null && !\in_array($value, $allowed, true)) {
            throw new InvalidArgumentException(\sprintf('DateRangeValue %s must be one of %s, got "%s".', $name, implode(', ', $allowed), $value));
        }
    }

    private static function assertCalendarDay(?string $value, string $name): void
    {
        if ($value !== null && !CalendarDate::parse($value) instanceof DateTimeImmutable) {
            throw new InvalidArgumentException(\sprintf('DateRangeValue %s must be a calendar day (YYYY-MM-DD), year 0001 to 9999, got "%s".', $name, $value));
        }
    }

    /** @param null|array<array-key, mixed> $value */
    private static function assertRangeEnd(?array $value, string $name): void
    {
        if ($value === null) {
            return;
        }

        $keys = array_keys($value);
        sort($keys);

        if ($keys !== ['value', 'year'] || !\is_int($value['year']) || !\is_int($value['value'])) {
            throw new InvalidArgumentException(\sprintf('DateRangeValue %s must be {year: int, value: int}.', $name));
        }
    }
}
