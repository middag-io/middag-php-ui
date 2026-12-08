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
use Middag\Ui\Block\BlockDescriptor;
use Middag\Ui\Page\PageBuilder;
use Middag\Ui\Page\Tab;
use Middag\Ui\Schema\SchemaRegistry;
use Middag\Ui\Table\CrudBuilder;
use Opis\JsonSchema\Validator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * UI-004: a server-mode dense_table (meta.clientSide is not true) names its
 * query parameters after its key, so the key is a plain lowercase name, not a
 * parameter a host reads, and unique on its page; a filter field is a plain
 * name. The schema and the PHP builders refuse the same keys.
 *
 * @internal
 */
#[CoversClass(BlockDescriptor::class)]
#[CoversClass(PageBuilder::class)]
#[CoversClass(CrudBuilder::class)]
final class DenseTableKeyTest extends TestCase
{
    #[Test]
    #[DataProvider('refusedKeys')]
    public function theBuilderRefusesTheKeyOfAServerModeTable(string $key): void
    {
        $this->expectException(InvalidArgumentException::class);

        new BlockDescriptor(type: 'dense_table', key: $key, data: $this->table());
    }

    #[Test]
    #[DataProvider('refusedKeys')]
    public function theSchemaRefusesTheKeyOfAServerModeTable(string $key): void
    {
        self::assertFalse($this->valid(['type' => 'dense_table', 'key' => $key, 'data' => $this->table()]));
    }

    #[Test]
    #[DataProvider('refusedKeys')]
    public function aClientSideTableKeepsAnyKey(string $key): void
    {
        $block = new BlockDescriptor(type: 'dense_table', key: $key, data: $this->table(), meta: ['clientSide' => true]);

        self::assertTrue($this->valid($block->jsonSerialize()));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function refusedKeys(): iterable
    {
        yield 'a dot' => ['tickets.table'];

        yield 'upper case' => ['Tickets'];

        yield 'a leading digit' => ['1tickets'];

        yield 'a leading underscore' => ['_tickets'];

        yield 'a hyphen' => ['help-desk'];

        yield 'a bracket' => ['t[x]'];

        yield 'empty' => [''];

        foreach (BlockDescriptor::RESERVED_TABLE_KEYS as $reserved) {
            yield 'reserved ' . $reserved => [$reserved];
        }
    }

    #[Test]
    public function aPlainKeyIsAcceptedByTheBuilderAndTheSchema(): void
    {
        foreach (['tickets', 'agent_roster', 't2'] as $key) {
            $block = new BlockDescriptor(type: 'dense_table', key: $key, data: $this->table());
            self::assertTrue($block->isServerModeTable());
            self::assertTrue($this->valid($block->jsonSerialize()), $key);
        }
    }

    #[Test]
    public function theSchemaRefusesAServerModeTableWithoutAKey(): void
    {
        self::assertFalse($this->valid(['type' => 'dense_table', 'data' => $this->table()]));
    }

    #[Test]
    public function anotherBlockTypeKeepsAnyKey(): void
    {
        $block = new BlockDescriptor(type: 'metric_card', key: 'stats.open', data: ['value' => 1, 'label' => 'Open']);

        self::assertTrue($this->valid($block->jsonSerialize()));
    }

    #[Test]
    public function aFilterFieldIsAPlainName(): void
    {
        $block = new BlockDescriptor(type: 'dense_table', key: 'tickets', data: $this->table('status_id'));
        self::assertTrue($this->valid($block->jsonSerialize()));

        self::assertFalse($this->valid(['type' => 'dense_table', 'key' => 'tickets', 'data' => $this->table('status.name')]));

        $this->expectException(InvalidArgumentException::class);
        new BlockDescriptor(type: 'dense_table', key: 'tickets', data: $this->table('status.name'));
    }

    #[Test]
    public function twoServerModeTablesOfAPageCannotShareAKey(): void
    {
        $page = PageBuilder::page('helpdesk.index')
            ->region('content', [new BlockDescriptor(type: 'dense_table', key: 'tickets', data: $this->table())])
            ->region('aside', [new BlockDescriptor(type: 'dense_table', key: 'tickets', data: $this->table())]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('share the key "tickets"');

        $page->build();
    }

    #[Test]
    public function tablesWithTheirOwnKeysOrClientSideBuild(): void
    {
        $contract = PageBuilder::page('helpdesk.index')
            ->region('content', [
                new BlockDescriptor(type: 'dense_table', key: 'tickets', data: $this->table()),
                new BlockDescriptor(type: 'dense_table', key: 'agents', data: $this->table()),
                new BlockDescriptor(type: 'dense_table', key: 'tickets', data: $this->table(), meta: ['clientSide' => true]),
            ])
            ->build();

        self::assertCount(3, $contract->layout->regions['content']);
    }

    #[Test]
    #[DataProvider('slugs')]
    public function theCrudTableKeyIsTheNormalisedSlug(string $slug, string $key): void
    {
        self::assertSame($key, CrudBuilder::tableKey($slug));
        self::assertMatchesRegularExpression(BlockDescriptor::TABLE_KEY_PATTERN, $key);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function slugs(): iterable
    {
        yield 'plain' => ['tickets', 'tickets'];

        yield 'hyphen and dot' => ['help-desk.v2', 'help_desk_v2'];

        yield 'upper case' => ['Agents', 'agents'];

        yield 'leading digit' => ['2fa', 't_2fa'];

        yield 'reserved' => ['page', 't_page'];
    }

    #[Test]
    public function aTableInsideTabsCannotShareTheKeyOfATableAtTheTop(): void
    {
        $page = PageBuilder::page('helpdesk.index')
            ->region('content', [
                new BlockDescriptor(type: 'dense_table', key: 'tickets', data: self::table()),
                BlockBuilder::tabs('views', [new Tab('open', 'Open', [new BlockDescriptor(type: 'dense_table', key: 'tickets', data: self::table())])]),
            ]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('share the key "tickets"');

        $page->build();
    }

    #[Test]
    public function twoTablesInTwoTabsCannotShareAKey(): void
    {
        $page = PageBuilder::page('helpdesk.index')
            ->region('content', [
                BlockBuilder::tabs('views', [
                    new Tab('open', 'Open', [new BlockDescriptor(type: 'dense_table', key: 'tickets', data: self::table())]),
                    new Tab('closed', 'Closed', [new BlockDescriptor(type: 'dense_table', key: 'tickets', data: self::table())]),
                ]),
            ]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('share the key "tickets"');

        $page->build();
    }

    #[Test]
    public function tablesInTabsWithTheirOwnKeysBuild(): void
    {
        $contract = PageBuilder::page('helpdesk.index')
            ->region('content', [
                new BlockDescriptor(type: 'dense_table', key: 'tickets', data: self::table()),
                BlockBuilder::tabs('views', [
                    new Tab('open', 'Open', [new BlockDescriptor(type: 'dense_table', key: 'open_tickets', data: self::table())]),
                    new Tab('closed', 'Closed', [new BlockDescriptor(type: 'dense_table', key: 'tickets', data: self::table(), meta: ['clientSide' => true])]),
                ]),
            ])
            ->build();

        self::assertCount(2, $contract->layout->regions['content']);
    }

    #[Test]
    public function aCrudPageNeedsASlug(): void
    {
        $this->expectException(InvalidArgumentException::class);

        CrudBuilder::for(self::class, '');
    }

    #[Test]
    public function aTableKeyNeedsASlug(): void
    {
        $this->expectException(InvalidArgumentException::class);

        CrudBuilder::tableKey('');
    }

    /**
     * @return array<string, mixed>
     */
    private function table(?string $filter = null): array
    {
        $data = ['columns' => [['key' => 'subject', 'label' => 'Subject']], 'rows' => []];

        if ($filter !== null) {
            $data['filters'] = ['available' => [['key' => $filter, 'label' => 'Status', 'type' => 'select']], 'applied' => []];
        }

        return $data;
    }

    /**
     * @param array<string, mixed> $block
     */
    private function valid(array $block): bool
    {
        $schema = json_decode(json_encode(['$ref' => '#/$defs/BlockDescriptor', '$defs' => SchemaRegistry::defs()]) ?: 'null');

        return (new Validator())->validate(json_decode(json_encode($block) ?: 'null'), $schema)->isValid();
    }
}
