<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Tests\Form;

use InvalidArgumentException;
use Middag\Ui\Block\BlockBuilder;
use Middag\Ui\Form\DateRangeValue;
use Middag\Ui\Form\FormFieldNode;
use Middag\Ui\Shared\Enum\FormComponent;
use Middag\Ui\Tests\Support\ValidatesAgainstSchema;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * @internal
 */
#[CoversClass(DateRangeValue::class)]
final class DateRangeValueTest extends TestCase
{
    use ValidatesAgainstSchema;

    #[Test]
    public function testIsReadonlyClass(): void
    {
        self::assertTrue((new ReflectionClass(DateRangeValue::class))->isReadOnly());
    }

    #[Test]
    public function testSerializeOmitsEveryPartWithoutAValue(): void
    {
        $payload = (new DateRangeValue(period: 'day', operator: 'is', startDate: '2026-12-20'))->jsonSerialize();

        self::assertSame(['period' => 'day', 'operator' => 'is', 'startDate' => '2026-12-20'], $payload);
    }

    #[Test]
    public function testSerializeKeepsTheOrderOfTheWireShape(): void
    {
        $payload = (new DateRangeValue(
            period: 'month',
            operator: 'between',
            year: 2026,
            month: 0,
            rangeStart: ['year' => 2026, 'value' => 0],
            rangeEnd: ['year' => 2026, 'value' => 5],
        ))->jsonSerialize();

        self::assertSame(['period', 'operator', 'year', 'month', 'rangeStart', 'rangeEnd'], array_keys($payload));
    }

    #[Test]
    public function testTheDayRangeOfTheClientIsAccepted(): void
    {
        self::assertValidAgainst('DateRangeValue', new DateRangeValue(
            period: 'day',
            operator: 'between',
            startDate: '2026-12-11',
            endDate: '2026-12-31',
        ));
    }

    #[Test]
    public function testAUnitWithoutDatesIsAccepted(): void
    {
        self::assertValidAgainst('DateRangeValue', new DateRangeValue(period: 'year', operator: 'is', year: 2026));
    }

    #[Test]
    public function testAnOpenEndIsAnOmittedKey(): void
    {
        self::assertValidAgainst('DateRangeValue', ['period' => 'day', 'operator' => 'after', 'startDate' => '2026-03-01']);
    }

    #[Test]
    public function testAHostMaySeedTheDatesWithoutPeriodOrOperator(): void
    {
        // The client falls back to its own defaults (date-selector.tsx), so the
        // schema must not refuse what already renders.
        self::assertValidAgainst('DateRangeValue', ['startDate' => '2026-12-11', 'endDate' => '2026-12-15']);
    }

    #[Test]
    public function testAnEmptyValueIsAccepted(): void
    {
        self::assertValidAgainst('DateRangeValue', new DateRangeValue());
    }

    /**
     * @param array<string, mixed> $payload
     */
    #[Test]
    #[DataProvider('rejectedPayloads')]
    public function testTheSchemaRejects(array $payload): void
    {
        self::assertInvalidAgainst('DateRangeValue', $payload);
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function rejectedPayloads(): iterable
    {
        yield 'a date-time instead of a calendar day' => [['period' => 'day', 'startDate' => '2026-12-16T00:00:00Z']];

        yield 'a local date-time without a zone' => [['period' => 'day', 'startDate' => '2026-12-16T10:00']];

        yield 'a date that is not ISO' => [['period' => 'day', 'startDate' => '16/12/2026']];

        yield 'a date that does not exist' => [['period' => 'day', 'startDate' => '2026-02-30']];

        yield 'the year 0000' => [['period' => 'day', 'startDate' => '0000-01-01']];

        yield 'an end left open as an empty string' => [['period' => 'day', 'endDate' => '']];

        yield 'an end left open as null' => [['period' => 'day', 'endDate' => null]];

        yield 'a period outside the catalogue' => [['period' => 'week']];

        yield 'an operator outside the catalogue' => [['operator' => 'within']];

        yield 'a key the shape does not carry' => [['period' => 'day', 'from' => '2026-12-11']];

        yield 'a range end without its year' => [['period' => 'month', 'rangeStart' => ['value' => 0]]];

        yield 'a range end with a non-integer value' => [['period' => 'month', 'rangeStart' => ['year' => 2026, 'value' => '0']]];

        yield 'a year as a string' => [['period' => 'year', 'year' => '2026']];
    }

    #[Test]
    #[DataProvider('refusedDates')]
    public function testTheConstructorRefusesADateThatIsNotACalendarDay(string $date): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('startDate must be a calendar day');

        new DateRangeValue(startDate: $date);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function refusedDates(): iterable
    {
        yield 'a date-time' => ['2026-12-16T00:00:00Z'];

        yield 'a local date-time' => ['2026-12-16T10:00'];

        yield 'a date that is not ISO' => ['16/12/2026'];

        yield 'a date that does not exist' => ['2026-02-30'];

        yield 'the year 0000' => ['0000-01-01'];

        yield 'an empty string' => [''];
    }

    #[Test]
    public function testTheConstructorRefusesAPeriodOutsideTheCatalogue(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('period must be one of day, month, quarter, half-year, year');

        new DateRangeValue(period: 'week');
    }

    #[Test]
    public function testTheConstructorRefusesAnOperatorOutsideTheCatalogue(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('operator must be one of is, before, after, between');

        new DateRangeValue(operator: 'within');
    }

    #[Test]
    public function testTheConstructorRefusesARangeEndThatIsNotYearAndValue(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('rangeStart must be {year: int, value: int}');

        new DateRangeValue(rangeStart: ['year' => 2026]);
    }

    #[Test]
    public function testAFormPanelCarriesTheValueTheClientReceives(): void
    {
        // What the host emits: the field node plus the value under the field
        // key. The whole block must validate against the published schema, so
        // the shape this type produces is the one the wire takes.
        $block = BlockBuilder::formPanel(
            'reports',
            '/api/reports',
            'POST',
            [new FormFieldNode('period', FormComponent::DateRange, ['label' => 'Period', 'operator' => 'between'])],
            ['period' => new DateRangeValue(period: 'day', operator: 'between', startDate: '2026-12-11', endDate: '2026-12-31')],
        );

        self::assertValidAgainst('BlockDescriptor', $block);

        $values = $block->jsonSerialize()['data']['values'];

        self::assertSame(
            ['period' => 'day', 'operator' => 'between', 'startDate' => '2026-12-11', 'endDate' => '2026-12-31'],
            json_decode(json_encode($values['period']) ?: 'null', true),
        );
    }

    #[Test]
    public function testAFormPanelWithADatetimeInTheValueIsRefusedByTheSchema(): void
    {
        $block = BlockBuilder::formPanel(
            'reports',
            '/api/reports',
            'POST',
            [new FormFieldNode('period', FormComponent::DateRange, ['label' => 'Period'])],
            [],
        )->jsonSerialize();

        $block['data']['values'] = ['period' => ['period' => 'day', 'startDate' => '2026-12-11T00:00:00Z']];

        // The open `values` map cannot reject it on its own: the $def is what
        // says the shape, which is why the value is validated against it.
        self::assertInvalidAgainst('DateRangeValue', $block['data']['values']['period']);
    }

    #[Test]
    public function testARangeEndIsReadWhateverTheKeyOrder(): void
    {
        $value = new DateRangeValue(rangeEnd: ['value' => 3, 'year' => 2026]);

        self::assertSame(['rangeEnd' => ['value' => 3, 'year' => 2026]], $value->jsonSerialize());
    }
}
