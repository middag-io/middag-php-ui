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

use DateTimeImmutable;
use InvalidArgumentException;
use Middag\Ui\Form\CalendarDate;
use Middag\Ui\Form\DateHintGuard;
use Middag\Ui\Form\FormFieldNode;
use Middag\Ui\Shared\Enum\FormComponent;
use Middag\Ui\Tests\Support\ValidatesAgainstSchema;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(DateHintGuard::class)]
#[CoversClass(FormFieldNode::class)]
final class DateHintGuardTest extends TestCase
{
    use ValidatesAgainstSchema;

    #[Test]
    #[DataProvider('validHints')]
    public function testAcceptsHintsInTheFormatOfTheComponent(FormComponent $component, array $props): void
    {
        $node = new FormFieldNode('when', $component, $props);

        self::assertValidAgainst('FormFieldNode', $node);
    }

    /** @return iterable<string, array{FormComponent, array<string, mixed>}> */
    public static function validHints(): iterable
    {
        yield 'date bounds and step in days' => [FormComponent::Date, ['label' => 'Due', 'min' => '2026-01-01', 'max' => '2026-12-31', 'step' => 7]];

        yield 'date with min equal to max' => [FormComponent::Date, ['label' => 'When', 'min' => '2026-02-28', 'max' => '2026-02-28']];

        yield 'date with min only' => [FormComponent::Date, ['label' => 'When', 'min' => '2024-02-29']];

        yield 'datetime with minutes' => [FormComponent::DateTime, ['label' => 'When', 'min' => '2026-01-01T08:00', 'max' => '2026-01-01T18:30', 'step' => 900]];

        yield 'datetime with seconds' => [FormComponent::DateTime, ['label' => 'When', 'min' => '2026-01-01T08:00:00', 'max' => '2026-01-01T08:00:30', 'step' => 0.5]];

        yield 'datetime mixed formats, same instant' => [FormComponent::DateTime, ['label' => 'When', 'min' => '2026-03-01T10:00', 'max' => '2026-03-01T10:00:00']];

        yield 'datetime mixed formats, seconds first' => [FormComponent::DateTime, ['label' => 'When', 'min' => '2026-03-01T10:00:00', 'max' => '2026-03-01T10:00']];

        yield 'datetime in a common DST gap' => [FormComponent::DateTime, ['label' => 'When', 'min' => '2026-03-29T02:30', 'max' => '2026-11-01T01:30']];
    }

    #[Test]
    #[DataProvider('invalidHints')]
    public function testRefusesHintsOutOfTheFormatOfTheComponent(FormComponent $component, array $props, string $message): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        new FormFieldNode('when', $component, $props);
    }

    /** @return iterable<string, array{FormComponent, array<string, mixed>, string}> */
    public static function invalidHints(): iterable
    {
        yield 'date min with a time' => [FormComponent::Date, ['label' => 'When', 'min' => '2026-01-01T10:00'], 'props.min'];

        yield 'date max not ISO' => [FormComponent::Date, ['max' => '01/12/2026'], 'props.max'];

        yield 'date overflowed day' => [FormComponent::Date, ['label' => 'When', 'min' => '2026-02-30'], 'props.min'];

        yield 'date numeric min' => [FormComponent::Date, ['label' => 'When', 'min' => 20260101], 'props.min'];

        yield 'date min after max' => [FormComponent::Date, ['label' => 'When', 'min' => '2026-12-31', 'max' => '2026-01-01'], 'after'];

        yield 'date step zero' => [FormComponent::Date, ['step' => 0], 'props.step'];

        yield 'date fractional step' => [FormComponent::Date, ['step' => 1.5], 'props.step'];

        yield 'datetime min without time' => [FormComponent::DateTime, ['label' => 'When', 'min' => '2026-01-01'], 'props.min'];

        yield 'datetime max with zone' => [FormComponent::DateTime, ['max' => '2026-01-01T10:00:00Z'], 'props.max'];

        yield 'datetime min after max, mixed formats' => [FormComponent::DateTime, ['min' => '2026-03-01T10:00:01', 'max' => '2026-03-01T10:00'], 'after'];

        yield 'datetime step zero' => [FormComponent::DateTime, ['step' => 0], 'props.step'];

        yield 'datetime step as string' => [FormComponent::DateTime, ['step' => '60'], 'props.step'];

        yield 'datetime infinite step' => [FormComponent::DateTime, ['step' => INF], 'props.step'];

        yield 'datetime NAN step' => [FormComponent::DateTime, ['step' => NAN], 'props.step'];

        yield 'date year 0000' => [FormComponent::Date, ['min' => '0000-01-01'], 'props.min'];

        yield 'datetime year 0000' => [FormComponent::DateTime, ['max' => '0000-01-01T00:00'], 'props.max'];

        yield 'date trailing newline' => [FormComponent::Date, ['min' => "2026-01-01\n"], 'props.min'];

        yield 'datetime trailing newline' => [FormComponent::DateTime, ['min' => "2026-01-01T10:00\n"], 'props.min'];

        yield 'date month 13' => [FormComponent::Date, ['max' => '2026-13-01'], 'props.max'];

        yield 'date February 30' => [FormComponent::Date, ['max' => '2026-02-30'], 'props.max'];

        yield 'datetime hour 24' => [FormComponent::DateTime, ['min' => '2026-01-01T24:00'], 'props.min'];

        yield 'datetime minute 60' => [FormComponent::DateTime, ['min' => '2026-01-01T23:60'], 'props.min'];

        yield 'datetime second 60' => [FormComponent::DateTime, ['min' => '2026-01-01T23:59:60'], 'props.min'];

        yield 'date step 1.0' => [FormComponent::Date, ['step' => 1.0], 'props.step'];

        yield 'date step as string' => [FormComponent::Date, ['step' => '1'], 'props.step'];
    }

    /**
     * One table for the two: what the guard accepts passes the schema, and what it refuses does not.
     *
     * @param array<string, mixed> $hint
     */
    #[Test]
    #[DataProvider('hintsForTheGuardAndTheSchema')]
    public function theSchemaAcceptsAndRefusesWhatTheGuardDoes(FormComponent $component, array $hint, bool $accepted): void
    {
        // The label makes the payload valid but for the hint, so only the hint can fail it.
        $props = ['label' => 'When'] + $hint;
        $wire = ['kind' => 'field', 'key' => 'when', 'component' => $component->value, 'props' => $props];

        self::assertSame($accepted, self::guardAccepts($component, $props), 'the guard');

        if ($accepted) {
            self::assertValidAgainst('FormFieldNode', $wire);
        } else {
            self::assertInvalidAgainst('FormFieldNode', $wire);
        }
    }

    /** @return iterable<string, array{FormComponent, array<string, mixed>, bool}> */
    public static function hintsForTheGuardAndTheSchema(): iterable
    {
        $bounds = [
            // value, accepted by date, accepted by datetime
            ['2026-01-01', true, false],
            ['0001-01-01', true, false],
            ['9999-12-31', true, false],
            ['2024-02-29', true, false],
            ['2000-02-29', true, false],
            ['0004-02-29', true, false],
            ['2026-02-29', false, false],
            ['1900-02-29', false, false],
            ['0000-02-29', false, false],
            ['0000-01-01', false, false],
            ['2026-02-30', false, false],
            ['2026-04-31', false, false],
            ['2026-12-32', false, false],
            ['2026-13-01', false, false],
            ['2026-00-10', false, false],
            ['2026-01-00', false, false],
            ['2026-1-1', false, false],
            ['01/12/2026', false, false],
            ['tomorrow', false, false],
            ['', false, false],
            ["2026-01-01\n", false, false],
            [' 2026-01-01', false, false],
            ['12026-01-01', false, false],
            [20260101, false, false],
            [null, false, false],
            ['2026-01-01T10:00', false, true],
            ['2026-01-01T00:00:00', false, true],
            ['2026-01-01T23:59:59', false, true],
            ['2024-02-29T10:00', false, true],
            ['2026-02-29T10:00', false, false],
            ['0000-12-31T10:00', false, false],
            ['2026-01-01T24:00', false, false],
            ['2026-01-01T23:60', false, false],
            ['2026-01-01T23:59:60', false, false],
            ['2026-01-01T10', false, false],
            ['2026-01-01 10:00', false, false],
            ['2026-01-01t10:00', false, false],
            ['2026-01-01T10:00Z', false, false],
            ['2026-01-01T10:00:00Z', false, false],
            ['2026-01-01T10:00:00+03:00', false, false],
            ['2026-01-01T10:00:00.5', false, false],
            ["2026-01-01T10:00\n", false, false],
        ];

        foreach ($bounds as [$value, $date, $dateTime]) {
            foreach (['min', 'max'] as $name) {
                yield \sprintf('date %s %s', $name, json_encode($value)) => [FormComponent::Date, [$name => $value], $date];

                yield \sprintf('datetime %s %s', $name, json_encode($value)) => [FormComponent::DateTime, [$name => $value], $dateTime];
            }
        }

        $steps = [
            [1, true, true],
            [7, true, true],
            [0, false, false],
            [-1, false, false],
            [0.5, false, true],
            [1.5, false, true],
            ['1', false, false],
            [null, false, false],
            [true, false, false],
        ];

        foreach ($steps as [$value, $date, $dateTime]) {
            yield \sprintf('date step %s', json_encode($value)) => [FormComponent::Date, ['step' => $value], $date];

            yield \sprintf('datetime step %s', json_encode($value)) => [FormComponent::DateTime, ['step' => $value], $dateTime];
        }
    }

    /**
     * Every day of a set of years, and the days that do not exist beside them.
     */
    #[Test]
    public function theSchemaHasTheSameCalendarAsTheGuard(): void
    {
        $patterns = [];
        foreach (FormFieldNode::jsonSchema()['oneOf'] as $branch) {
            $component = $branch['properties']['component']['const'] ?? null;
            if (\in_array($component, ['date', 'datetime'], true)) {
                $patterns[$component] = '~' . $branch['properties']['props']['allOf'][1]['properties']['min']['pattern'] . '~u';
            }
        }

        // Leap by 4, not by 100, by 400, and the two ends of the range.
        foreach (['0000', '0001', '0004', '0100', '0400', '1900', '1996', '2000', '2023', '2024', '2100', '2400', '9996', '9999'] as $year) {
            for ($month = 0; $month <= 13; ++$month) {
                for ($day = 0; $day <= 32; ++$day) {
                    $date = \sprintf('%s-%02d-%02d', $year, $month, $day);
                    $exists = CalendarDate::parse($date) instanceof DateTimeImmutable;

                    self::assertSame($exists, preg_match($patterns['date'], $date) === 1, $date);
                    self::assertSame($exists, preg_match($patterns['datetime'], $date . 'T10:00') === 1, $date . 'T10:00');
                }
            }
        }
    }

    /**
     * JSON Schema has no way to compare two values, so this check is only in the guard.
     */
    #[Test]
    public function theSchemaCannotCompareTheTwoBounds(): void
    {
        $props = ['label' => 'When', 'min' => '2026-12-31', 'max' => '2026-01-01'];

        self::assertFalse(self::guardAccepts(FormComponent::Date, $props));
        self::assertValidAgainst('FormFieldNode', ['kind' => 'field', 'key' => 'when', 'component' => 'date', 'props' => $props]);
    }

    #[Test]
    public function testOtherComponentsAreUntouched(): void
    {
        // The guard only reads date|datetime: a text field may carry any min/max/step it likes.
        $text = new FormFieldNode('code', FormComponent::Text, ['label' => 'Code', 'min' => 'anything', 'step' => 0]);
        $time = new FormFieldNode('at', FormComponent::Time, ['label' => 'At', 'min' => '25:99']);
        $int = new FormFieldNode('age', FormComponent::Int, ['label' => 'Age', 'min' => 18, 'max' => 3, 'step' => 0]);

        self::assertSame('anything', $text->props['min']);
        self::assertSame('25:99', $time->props['min']);
        self::assertSame(18, $int->props['min']);
    }

    /** @param array<string, mixed> $props */
    private static function guardAccepts(FormComponent $component, array $props): bool
    {
        try {
            DateHintGuard::assert($component, $props, 'when');
        } catch (InvalidArgumentException) {
            return false;
        }

        return true;
    }
}
