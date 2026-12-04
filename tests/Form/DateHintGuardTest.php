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
    }

    #[Test]
    #[DataProvider('invalidWireHints')]
    public function testSchemaRefusesMalformedHints(array $props): void
    {
        foreach (['date', 'datetime'] as $component) {
            self::assertInvalidAgainst('FormFieldNode', ['kind' => 'field', 'key' => 'when', 'component' => $component, 'props' => $props]);
        }
    }

    /** @return iterable<string, array{array<string, mixed>}> */
    public static function invalidWireHints(): iterable
    {
        yield 'numeric min' => [['min' => 20260101]];

        yield 'free-text max' => [['max' => 'tomorrow']];

        yield 'step zero' => [['step' => 0]];

        yield 'negative step' => [['step' => -1]];

        yield 'step as string' => [['step' => '1']];
    }

    #[Test]
    public function testOtherComponentsAreUntouched(): void
    {
        // The guard only reads date|datetime: a text field may carry any min/max/step it likes.
        $text = new FormFieldNode('code', FormComponent::Text, ['min' => 'anything', 'step' => 0]);
        $time = new FormFieldNode('at', FormComponent::Time, ['min' => '25:99']);
        $int = new FormFieldNode('age', FormComponent::Int, ['min' => 18, 'max' => 3, 'step' => 0]);

        self::assertSame('anything', $text->props['min']);
        self::assertSame('25:99', $time->props['min']);
        self::assertSame(18, $int->props['min']);
    }
}
