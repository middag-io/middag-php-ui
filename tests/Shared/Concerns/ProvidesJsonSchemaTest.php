<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Tests\Shared\Concerns;

use Middag\Ui\Shared\Concerns\ProvidesJsonSchema;
use Middag\Ui\Shared\Enum\ThemeMode;
use Middag\Ui\Tests\Fixtures\Shared\ExternalStatus;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * @internal
 */
#[CoversTrait(ProvidesJsonSchema::class)]
final class ProvidesJsonSchemaTest extends TestCase
{
    #[Test]
    public function testDerivesAStringEnumSchemaFromTheBackingCases(): void
    {
        $expected = [
            'type' => 'string',
            'enum' => array_map(static fn (ThemeMode $case): string => $case->value, ThemeMode::cases()),
        ];

        self::assertSame($expected, ThemeMode::jsonSchema());
    }

    /**
     * The trait is `@api`: an enum of another package that uses it gets the
     * published shape, its case values in declaration order.
     */
    #[Test]
    public function testAnEnumOutsideThePackageGetsTheSameSchemaShape(): void
    {
        self::assertSame(['type' => 'string', 'enum' => ['open', 'closed']], ExternalStatus::jsonSchema());
    }

    /**
     * API-STABILITY.md lists the trait as public surface, so its own docblock
     * says `@api`: consumers gate on that tag.
     */
    #[Test]
    public function testTheTraitIsTaggedAsPublicApi(): void
    {
        $doc = (string) (new ReflectionClass(ProvidesJsonSchema::class))->getDocComment();

        self::assertMatchesRegularExpression('/@api\b/', $doc);
        self::assertDoesNotMatchRegularExpression('/@internal\b/', $doc);
    }
}
