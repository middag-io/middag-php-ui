<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Tests\Block;

use InvalidArgumentException;
use Middag\Ui\Block\BlockBuilder;
use Middag\Ui\Block\LinkListItem;
use Middag\Ui\Region\RegionBuilder;
use Middag\Ui\Tests\Support\ProvidesUrlSchemeCases;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * LinkListItem only declares the schema of a row; the href guard runs where a
 * row enters the library, in the block and region builders. Both entry points
 * are covered here against the item shape.
 *
 * @internal
 */
#[CoversClass(LinkListItem::class)]
final class LinkListItemTest extends TestCase
{
    use ProvidesUrlSchemeCases;

    #[Test]
    public function testSchemaRequiresLabelAndAHrefThatMayBeNull(): void
    {
        $schema = LinkListItem::jsonSchema();

        self::assertSame(['label', 'href'], $schema['required']);
        self::assertSame(['string', 'null'], $schema['properties']['href']['type']);
        self::assertFalse($schema['additionalProperties']);
    }

    #[Test]
    #[DataProvider('unsafeUrls')]
    public function testBlockBuilderRejectsAnItemHrefWithAnUnsafeScheme(string $url): void
    {
        $this->expectException(InvalidArgumentException::class);

        BlockBuilder::linkList('l', [['label' => 'Bad', 'href' => $url]]);
    }

    #[Test]
    #[DataProvider('unsafeUrls')]
    public function testRegionBuilderRejectsAnItemHrefWithAnUnsafeScheme(string $url): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new RegionBuilder())->linkList('l', [['label' => 'Bad', 'href' => $url]]);
    }

    #[Test]
    #[DataProvider('safeUrls')]
    public function testBothBuildersAcceptASafeItemHref(string $url): void
    {
        $items = [['label' => 'Ok', 'href' => $url]];

        self::assertSame($items, BlockBuilder::linkList('l', $items)->jsonSerialize()['data']['items']);
        self::assertSame($items, (new RegionBuilder())->linkList('l', $items)->all()[0]->jsonSerialize()['data']['items']);
    }

    #[Test]
    public function testAnItemWithoutAHrefIsAccepted(): void
    {
        $items = [['label' => 'Heading', 'href' => null]];

        self::assertSame($items, BlockBuilder::linkList('l', $items)->jsonSerialize()['data']['items']);
    }
}
