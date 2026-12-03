<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Tests\Shared\Enum;

use Middag\Ui\Form\FormCondition;
use Middag\Ui\Schema\SchemaRegistry;
use Middag\Ui\Shared\Enum\ConditionOperator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(ConditionOperator::class)]
final class ConditionOperatorTest extends TestCase
{
    #[Test]
    public function allExpectedCasesExist(): void
    {
        $values = array_column(ConditionOperator::cases(), 'value');

        // Equality
        $this->assertContains('equals', $values);
        $this->assertContains('not_equals', $values);

        // Set membership
        $this->assertContains('in', $values);
        $this->assertContains('not_in', $values);

        // Numeric comparison
        $this->assertContains('gt', $values);
        $this->assertContains('gte', $values);
        $this->assertContains('lt', $values);
        $this->assertContains('lte', $values);

        // Boolean / presence
        $this->assertContains('truthy', $values);
        $this->assertContains('falsy', $values);
        $this->assertContains('exists', $values);
        $this->assertContains('empty', $values);

        // Pattern
        $this->assertContains('matches', $values);
    }

    #[Test]
    public function totalOperatorCount(): void
    {
        $this->assertCount(13, ConditionOperator::cases());
    }

    #[Test]
    public function enumValuesMatchExpectedStrings(): void
    {
        $this->assertSame('equals', ConditionOperator::Eq->value);
        $this->assertSame('not_equals', ConditionOperator::Neq->value);
        $this->assertSame('in', ConditionOperator::In->value);
        $this->assertSame('not_in', ConditionOperator::NotIn->value);
        $this->assertSame('gt', ConditionOperator::Gt->value);
        $this->assertSame('gte', ConditionOperator::Gte->value);
        $this->assertSame('lt', ConditionOperator::Lt->value);
        $this->assertSame('lte', ConditionOperator::Lte->value);
        $this->assertSame('truthy', ConditionOperator::Truthy->value);
        $this->assertSame('falsy', ConditionOperator::Falsy->value);
        $this->assertSame('exists', ConditionOperator::Exists->value);
        $this->assertSame('empty', ConditionOperator::Empty->value);
        $this->assertSame('matches', ConditionOperator::Matches->value);
    }

    #[Test]
    public function everyCaseIsAFormConditionOperator(): void
    {
        $this->assertSame(
            array_column(ConditionOperator::cases(), 'value'),
            FormCondition::jsonSchema()['properties']['operator']['enum'],
        );
    }

    #[Test]
    public function hasNoDefInThePublishedSchema(): void
    {
        $this->assertNotContains(ConditionOperator::class, SchemaRegistry::types());
        $this->assertArrayNotHasKey('ConditionOperator', SchemaRegistry::defs());
    }

    #[Test]
    public function canBeCreatedFromString(): void
    {
        $this->assertSame(ConditionOperator::Eq, ConditionOperator::from('equals'));
        $this->assertSame(ConditionOperator::Matches, ConditionOperator::from('matches'));
    }

    #[Test]
    public function tryFromReturnsNullForUnknown(): void
    {
        $this->assertNull(ConditionOperator::tryFrom('unknown'));
        $this->assertNull(ConditionOperator::tryFrom(''));
    }
}
