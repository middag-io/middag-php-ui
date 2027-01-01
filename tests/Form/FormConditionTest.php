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

use Middag\Ui\Form\FormCondition;
use Middag\Ui\Shared\Enum\ConditionOperator;
use Middag\Ui\Tests\Support\ValidatesAgainstSchema;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * @internal
 */
#[CoversClass(FormCondition::class)]
final class FormConditionTest extends TestCase
{
    use ValidatesAgainstSchema;

    #[Test]
    public function testIsSchemaOnlyWithPrivateConstructor(): void
    {
        $ctor = (new ReflectionClass(FormCondition::class))->getConstructor();

        self::assertNotNull($ctor);
        self::assertTrue($ctor->isPrivate());

        // Invoke the (empty) private constructor via reflection purely to prove
        // it is inert; instances are never used at runtime — this is a
        // schema-only value shape.
        $instance = (new ReflectionClass(FormCondition::class))->newInstanceWithoutConstructor();
        $ctor->invoke($instance);
        self::assertInstanceOf(FormCondition::class, $instance);
    }

    #[Test]
    public function testAcceptsAnEqualsConditionWithAStringValue(): void
    {
        $this->assertValidAgainst('FormCondition', ['field' => 'type', 'operator' => 'equals', 'value' => 'b']);
    }

    #[Test]
    public function testAcceptsAnInConditionWithAListValue(): void
    {
        $this->assertValidAgainst('FormCondition', ['field' => 'tags', 'operator' => 'in', 'value' => ['a', 'b']]);
    }

    #[Test]
    public function testAcceptsEveryConditionOperatorValue(): void
    {
        foreach (ConditionOperator::cases() as $operator) {
            $this->assertValidAgainst('FormCondition', ['field' => 'x', 'operator' => $operator->value, 'value' => 'y']);
        }
    }

    #[Test]
    public function testAcceptsTheDocumentedValueOfEachOperatorFamily(): void
    {
        // Comparison: a numeric string.
        foreach (['gt', 'gte', 'lt', 'lte'] as $operator) {
            $this->assertValidAgainst('FormCondition', ['field' => 'age', 'operator' => $operator, 'value' => '5']);
        }

        // Presence / boolean: no operand, `value` is sent as "".
        foreach (['truthy', 'falsy', 'exists', 'empty'] as $operator) {
            $this->assertValidAgainst('FormCondition', ['field' => 'x', 'operator' => $operator, 'value' => '']);
        }

        // Pattern: an ECMAScript regular expression pattern, as the `v` flag reads it, without delimiters or flags.
        $this->assertValidAgainst('FormCondition', ['field' => 'code', 'operator' => 'matches', 'value' => '^[A-Z]{3}$']);
    }

    #[Test]
    public function testRejectsANonStringValue(): void
    {
        // A number is sent as a numeric string, never as a JSON number.
        $this->assertInvalidAgainst('FormCondition', ['field' => 'age', 'operator' => 'gt', 'value' => 5]);
        // A presence operator still sends `value` ("").
        $this->assertInvalidAgainst('FormCondition', ['field' => 'x', 'operator' => 'truthy']);
    }

    #[Test]
    public function testDocblockStatesTheValueOfEachOperatorFamily(): void
    {
        $doc = (string) (new ReflectionClass(FormCondition::class))->getDocComment();

        self::assertStringContainsString('`gt`, `gte`, `lt`, `lte`: a numeric string', $doc);
        self::assertStringContainsString('`truthy`, `falsy`, `exists`, `empty`: no operand', $doc);
        self::assertStringContainsString('`matches`: an ECMAScript regular expression pattern, without delimiters or', $doc);
        self::assertStringContainsString('read as the `v` flag reads it', $doc);
        self::assertStringContainsString('falsy when PHP casts it to `false`', $doc);
        self::assertStringContainsString('`0`, `0.0`,', $doc);
        self::assertStringNotContainsString('unchanged', $doc);
    }

    #[Test]
    public function testRejectsAnOperatorOutsideTheConditionOperatorCatalogue(): void
    {
        // `contains` is not a ConditionOperator value.
        $this->assertInvalidAgainst('FormCondition', ['field' => 'x', 'operator' => 'contains', 'value' => 'y']);
    }

    #[Test]
    public function testRejectsAConditionMissingTheRequiredField(): void
    {
        $this->assertInvalidAgainst('FormCondition', ['operator' => 'equals', 'value' => 'b']);
    }

    #[Test]
    public function testRejectsAnAdditionalProperty(): void
    {
        $this->assertInvalidAgainst('FormCondition', ['field' => 'x', 'operator' => 'equals', 'value' => 'b', 'extra' => 1]);
    }
}
