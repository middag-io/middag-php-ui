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

use ArrayIterator;
use ArrayObject;
use Closure;
use Countable;
use Generator;
use InvalidArgumentException;
use IteratorAggregate;
use JsonSerializable;
use Middag\Ui\Action\Action;
use Middag\Ui\Action\ActionTarget;
use Middag\Ui\Block\BlockBuilder;
use Middag\Ui\Block\BlockDescriptor;
use Middag\Ui\Block\ChartSeries;
use Middag\Ui\Form\FormStep;
use Middag\Ui\Page\Tab;
use Middag\Ui\Shared\Enum\ChartType;
use Middag\Ui\Shared\Enum\FilterType;
use Middag\Ui\Shared\Enum\Tone;
use Middag\Ui\Shared\RequiredMembers;
use Middag\Ui\Shared\ValueObject\Translatable;
use Middag\Ui\Table\CrudBuilder;
use Middag\Ui\Table\TableBuilder;
use Middag\Ui\Table\TableDisplayOptions;
use Middag\Ui\Tests\Support\ValidatesAgainstSchema;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;
use Traversable;

/**
 * What a builder writes passes the schema: a value that cannot be drawn is
 * refused when the block is built, and an empty number is a dash.
 *
 * @internal
 */
#[CoversClass(BlockBuilder::class)]
#[CoversClass(RequiredMembers::class)]
#[CoversClass(TableBuilder::class)]
#[CoversClass(CrudBuilder::class)]
final class BuilderSchemaTest extends TestCase
{
    use ValidatesAgainstSchema;

    #[Test]
    #[DataProvider('blocks')]
    public function aBlockPassesTheSchemaOfItsType(string $factory, BlockDescriptor $block): void
    {
        $def = str_replace(' ', '', ucwords(str_replace('_', ' ', $block->type))) . 'BlockData';

        self::assertSame($factory, lcfirst(substr($def, 0, -9)));
        self::assertValidAgainst($def, $block->jsonSerialize()['data']);
        self::assertValidAgainst('BlockDescriptor', $block);
    }

    /** @return iterable<string, array{string, BlockDescriptor}> the factory and a block with every argument it takes */
    public static function blocks(): iterable
    {
        yield 'denseTable' => ['denseTable', BlockBuilder::denseTable('t', [['key' => 'name', 'label' => 'Name']], [['name' => 'A']])];

        yield 'formPanel' => ['formPanel', BlockBuilder::formPanel('f', '/save', 'PUT', [], ['a' => 1], [new FormStep('one', 'One')])];

        yield 'detailPanel' => ['detailPanel', BlockBuilder::detailPanel('d', [['id' => 'main', 'title' => 'Main', 'fields' => [['key' => 'a', 'label' => 'A', 'value' => 1]]]])];

        yield 'metricCard' => ['metricCard', BlockBuilder::metricCard('m', 1.5, 'Orders', '+2', 'box', '/orders', 'positive', 'Today')];

        yield 'metricCard, minimal' => ['metricCard', BlockBuilder::metricCard('m', 0, 'Orders')];

        yield 'metricCard, no value' => ['metricCard', BlockBuilder::metricCard('m', null, 'Orders')];

        yield 'emptyState' => ['emptyState', BlockBuilder::emptyState('e', 'no_results', 'None', 'New', 'box', '/new', ['label' => 'Help', 'href' => '/help'], 'Nothing')];

        yield 'emptyState, minimal' => ['emptyState', BlockBuilder::emptyState('e')];

        yield 'statusStrip' => ['statusStrip', BlockBuilder::statusStrip('s', [['key' => 'a', 'label' => 'A', 'value' => '1', 'tone' => 'info']], Tone::Success, 80)];

        yield 'activityTimeline' => ['activityTimeline', BlockBuilder::activityTimeline('a', [['label' => 'Today', 'entries' => []]], true, '/more', 5)];

        yield 'markdownPanel' => ['markdownPanel', BlockBuilder::markdownPanel('md', '# Hi', 300)];

        yield 'cardGrid' => ['cardGrid', BlockBuilder::cardGrid('c', [['key' => 'name', 'label' => 'Name']], [['id' => 1, 'name' => 'A']])];

        yield 'actionGrid' => ['actionGrid', BlockBuilder::actionGrid('ag', [[...(new Action('sync', 'Sync', ActionTarget::request('/sync')))->jsonSerialize(), 'title' => 'Sync', 'description' => 'Bring the orders']])];

        yield 'linkList' => ['linkList', BlockBuilder::linkList('l', [['label' => 'A', 'href' => '/a']])];

        yield 'chart' => ['chart', BlockBuilder::chart('ch', ChartType::Line, [new ChartSeries('n', 'N')], 'x', [['x' => 'Jan', 'n' => 1]])];

        yield 'tabs' => ['tabs', BlockBuilder::tabs('tb', [new Tab('one', 'One')], 'one')];
    }

    #[Test]
    public function everyFactoryIsInTheList(): void
    {
        $factories = array_map(static fn (ReflectionMethod $method): string => $method->getName(), (new ReflectionClass(BlockBuilder::class))->getMethods(ReflectionMethod::IS_PUBLIC));

        self::assertEqualsCanonicalizing($factories, array_values(array_unique(array_column(iterator_to_array(self::blocks()), 0))));
    }

    #[Test]
    public function aSecondLinkKeepsOnlyItsTwoKeys(): void
    {
        $block = BlockBuilder::emptyState('e', ctaSecondary: ['label' => 'Help', 'href' => '/help', 'icon' => 'x']);

        self::assertSame(['label' => 'Help', 'href' => '/help'], $block->data['ctaSecondary']);
    }

    #[Test]
    public function anEmptyMetricIsADash(): void
    {
        self::assertSame('—', BlockBuilder::metricCard('m', null, 'Orders')->data['value']);
        self::assertSame('—', BlockBuilder::metricCard('m', '', 'Orders')->data['value']);
        self::assertSame(0, BlockBuilder::metricCard('m', 0, 'Orders')->data['value']);
        self::assertSame('0', BlockBuilder::metricCard('m', '0', 'Orders')->data['value']);
    }

    /** @param Closure(): BlockDescriptor $build */
    #[Test]
    #[DataProvider('whatCannotBeDrawn')]
    public function whatCannotBeDrawnIsRefusedWhenItIsBuilt(Closure $build, string $message): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        $build();
    }

    /** @return iterable<string, array{Closure(): BlockDescriptor, string}> */
    public static function whatCannotBeDrawn(): iterable
    {
        yield 'a boolean metric' => [static fn (): BlockDescriptor => BlockBuilder::metricCard('m', true, 'Orders'), 'bool given'];

        yield 'a list as a metric' => [static fn (): BlockDescriptor => BlockBuilder::metricCard('m', [1], 'Orders'), 'array given'];

        yield 'a metric that is not finite' => [static fn (): BlockDescriptor => BlockBuilder::metricCard('m', NAN, 'Orders'), 'not finite'];

        yield 'an unknown direction' => [static fn (): BlockDescriptor => BlockBuilder::metricCard('m', 1, 'Orders', '+1', deltaDirection: 'up'), 'positive, negative, neutral, "up" given'];

        yield 'an unknown variant' => [static fn (): BlockDescriptor => BlockBuilder::emptyState('e', 'warning'), '"warning" given'];

        yield 'a second link with no address' => [static fn (): BlockDescriptor => BlockBuilder::emptyState('e', ctaSecondary: ['label' => 'Help']), 'needs a label and an href'];

        yield 'a second link with a null address' => [static fn (): BlockDescriptor => BlockBuilder::emptyState('e', ctaSecondary: ['label' => 'Help', 'href' => null]), 'needs a label and an href'];

        yield 'a second link with an empty address' => [static fn (): BlockDescriptor => BlockBuilder::emptyState('e', ctaSecondary: ['label' => 'Help', 'href' => '']), 'needs a label and an href'];

        yield 'a second link with a null label' => [static fn (): BlockDescriptor => BlockBuilder::emptyState('e', ctaSecondary: ['label' => null, 'href' => '/help']), 'needs a label and an href'];

        yield 'a button with an empty label' => [static fn (): BlockDescriptor => BlockBuilder::emptyState('e', cta: ''), 'cta is empty'];

        yield 'a second link with an empty label' => [static fn (): BlockDescriptor => BlockBuilder::emptyState('e', ctaSecondary: ['label' => '', 'href' => '/help']), 'label is empty'];

        $field = ['key' => 'a', 'label' => 'A', 'value' => 1];
        $entry = ['id' => '1', 'actor' => 'Ada', 'action' => 'opened', 'icon' => 'x', 'tone' => 'info', 'timestamp' => 1];
        $item = ['key' => 'a', 'label' => 'A', 'value' => '1', 'tone' => 'info'];
        $card = ['id' => 'a', 'label' => 'A', 'target' => ['kind' => 'link', 'href' => '/a'], 'intent' => 'primary', 'title' => 'A', 'description' => 'B'];
        $without = static fn (array $entry, string $name): array => array_diff_key($entry, [$name => true]);

        foreach (['key', 'label'] as $name) {
            yield 'a table column with no ' . $name => [static fn (): BlockDescriptor => BlockBuilder::denseTable('t', [$without(['key' => 'a', 'label' => 'A'], $name)]), 'denseTable columns[0] needs "' . $name . '"'];

            yield 'a card column with no ' . $name => [static fn (): BlockDescriptor => BlockBuilder::cardGrid('t', [$without(['key' => 'a', 'label' => 'A'], $name)]), 'cardGrid columns[0] needs "' . $name . '"'];
        }

        yield 'columns in the extra data of a table' => [static fn (): BlockDescriptor => BlockBuilder::denseTable('t', [], [], ['columns' => ['name']]), 'denseTable columns[0] needs "key"'];

        foreach (['id', 'title', 'fields'] as $name) {
            yield 'a section with no ' . $name => [static fn (): BlockDescriptor => BlockBuilder::detailPanel('d', [$without(['id' => 'a', 'title' => 'A', 'fields' => []], $name)]), 'detailPanel sections[0] needs "' . $name . '"'];
        }

        foreach (array_keys($field) as $name) {
            yield 'a field with no ' . $name => [static fn (): BlockDescriptor => BlockBuilder::detailPanel('d', [['id' => 'a', 'title' => 'A', 'fields' => [$without($field, $name)]]]), 'detailPanel sections[0].fields[0] needs "' . $name . '"'];
        }

        yield 'a field with a list as value' => [static fn (): BlockDescriptor => BlockBuilder::detailPanel('d', [['id' => 'a', 'title' => 'A', 'fields' => [['value' => [1]] + $field]]]), 'needs "value", a text, a number, a boolean or null: array given'];

        foreach (array_keys($item) as $name) {
            yield 'a strip item with no ' . $name => [static fn (): BlockDescriptor => BlockBuilder::statusStrip('s', [$without($item, $name)]), 'statusStrip items[0] needs "' . $name . '"'];
        }

        yield 'a strip item with a number' => [static fn (): BlockDescriptor => BlockBuilder::statusStrip('s', [['value' => 1] + $item]), 'needs "value", a text or null: int given'];

        yield 'a strip item with a number as tone' => [static fn (): BlockDescriptor => BlockBuilder::statusStrip('s', [$item, ['tone' => 1] + $item]), 'statusStrip items[1] needs "tone", a text or null: int given'];

        yield 'a strip item with a null key' => [static fn (): BlockDescriptor => BlockBuilder::statusStrip('s', [['key' => null] + $item]), 'needs "key", a text: null given'];

        foreach (['yesterday', '', '1700000000 ', '1e3', '2026-12-28 10:00', null] as $moment) {
            yield 'an entry whose moment is ' . json_encode($moment) => [static fn (): BlockDescriptor => BlockBuilder::activityTimeline('a', [['label' => 'Today', 'entries' => [['timestamp' => $moment] + $entry]]]), 'needs "timestamp", a number'];
        }

        foreach (['label', 'entries'] as $name) {
            yield 'a group with no ' . $name => [static fn (): BlockDescriptor => BlockBuilder::activityTimeline('a', [$without(['label' => 'Today', 'entries' => []], $name)]), 'activityTimeline groups[0] needs "' . $name . '"'];
        }

        foreach (array_keys($entry) as $name) {
            yield 'an entry with no ' . $name => [static fn (): BlockDescriptor => BlockBuilder::activityTimeline('a', [['label' => 'Today', 'entries' => [$without($entry, $name)]]]), 'activityTimeline groups[0].entries[0] needs "' . $name . '"'];
        }

        foreach (['label', 'href'] as $name) {
            yield 'a link with no ' . $name => [static fn (): BlockDescriptor => BlockBuilder::linkList('l', [$without(['label' => 'A', 'href' => null], $name)]), 'linkList items[0] needs "' . $name . '"'];
        }

        foreach (array_keys($card) as $name) {
            yield 'an action card with no ' . $name => [static fn (): BlockDescriptor => BlockBuilder::actionGrid('g', [$without($card, $name)]), 'actionGrid items[0] needs "' . $name . '"'];
        }
    }

    #[Test]
    public function anEmptyTextOfARecordIsAcceptedAndPassesTheSchema(): void
    {
        $label = Translatable::of('title', 'plugin');
        $blocks = [
            BlockBuilder::denseTable('t', [['key' => 'a', 'label' => '']]),
            BlockBuilder::cardGrid('c', [(object) ['key' => 'a', 'label' => $label]]),
            BlockBuilder::detailPanel('d', [['id' => 'a', 'title' => $label, 'fields' => [['key' => 'a', 'label' => '', 'value' => ''], ['key' => 'b', 'label' => $label, 'value' => null]]]]),
            BlockBuilder::statusStrip('s', [['key' => 'a', 'label' => '', 'value' => '', 'tone' => Tone::Info]]),
            BlockBuilder::activityTimeline('a', [['label' => '', 'entries' => [['id' => '1', 'actor' => '', 'action' => '', 'icon' => '', 'tone' => 'info', 'timestamp' => 1.5]]]]),
            BlockBuilder::linkList('l', [['label' => '', 'href' => null], ['label' => $label, 'href' => '']]),
            BlockBuilder::actionGrid('g', [[...(new Action('a', 'A', ActionTarget::link('/a')))->jsonSerialize(), 'title' => '', 'description' => $label]]),
        ];

        foreach ($blocks as $block) {
            self::assertValidAgainst('BlockDescriptor', $block);
        }
    }

    #[Test]
    public function whatADatabaseGivesIsReadAndPassesTheSchema(): void
    {
        $blocks = [
            BlockBuilder::denseTable('t', [['key' => 'a', 'label' => null]]),
            BlockBuilder::cardGrid('c', [(object) ['key' => 'a', 'label' => null]]),
            BlockBuilder::detailPanel('d', [(object) ['id' => 'a', 'title' => null, 'fields' => [(object) ['key' => 'a', 'label' => null, 'value' => null]]]]),
            BlockBuilder::statusStrip('s', [['key' => 'a', 'label' => null, 'value' => null, 'tone' => null]]),
            BlockBuilder::activityTimeline('a', [['label' => null, 'entries' => [['id' => '1', 'actor' => null, 'action' => null, 'icon' => null, 'tone' => null, 'timestamp' => '1700000000'], ['id' => '2', 'actor' => 'Ada', 'action' => 'left', 'icon' => 'x', 'tone' => 'info', 'timestamp' => '1700000000.5']]]]),
            BlockBuilder::linkList('l', [['label' => null, 'href' => null]]),
            BlockBuilder::actionGrid('g', [[...(new Action('a', 'A', ActionTarget::link('/a')))->jsonSerialize(), 'title' => null, 'description' => null]]),
        ];

        foreach ($blocks as $block) {
            self::assertValidAgainst('BlockDescriptor', $block);
        }

        self::assertSame(['key' => 'a', 'label' => ''], $blocks[1]->data['columns'][0]);
        self::assertSame(['id' => 'a', 'title' => '', 'fields' => [['key' => 'a', 'label' => '', 'value' => null]]], $blocks[2]->data['sections'][0]);
        self::assertSame(['key' => 'a', 'label' => '', 'value' => '', 'tone' => 'neutral'], $blocks[3]->data['items'][0]);
        self::assertSame(['id' => '1', 'actor' => '', 'action' => '', 'icon' => '', 'tone' => 'neutral', 'timestamp' => 1_700_000_000], $blocks[4]->data['groups'][0]['entries'][0]);
        self::assertSame(1_700_000_000.5, $blocks[4]->data['groups'][0]['entries'][1]['timestamp']);
    }

    /**
     * The lists of a panel and of a timeline, the outer and the inner one, as a
     * collection gives them: with the keys of a filter in the middle.
     *
     * @param Closure(array<array-key, mixed>): iterable<mixed> $as
     */
    #[Test]
    #[DataProvider('waysToGiveAList')]
    public function aListLeavesAsAListHoweverItComes(Closure $as): void
    {
        $field = ['key' => 'k', 'label' => 'K', 'value' => 1];
        $entry = ['id' => '1', 'actor' => 'Ada', 'action' => 'left', 'icon' => 'x', 'tone' => 'info', 'timestamp' => 1];

        $panel = BlockBuilder::detailPanel('d', [], ['sections' => $as([3 => ['id' => 'a', 'title' => 'A', 'fields' => $as([5 => $field])]])]);
        $timeline = BlockBuilder::activityTimeline('a', [3 => ['label' => 'Today', 'entries' => $as([5 => $entry])]]);

        // The helper reads the JSON as the client does: an object stays an object.
        self::assertValidAgainst('BlockDescriptor', $panel);
        self::assertValidAgainst('DetailPanelBlockData', $panel->data);
        self::assertValidAgainst('ActivityTimelineBlockData', $timeline->data);
        self::assertSame([['id' => 'a', 'title' => 'A', 'fields' => [$field]]], $panel->data['sections']);
        self::assertSame([['label' => 'Today', 'entries' => [$entry]]], $timeline->data['groups']);
    }

    /** @return iterable<string, array{Closure(array<array-key, mixed>): iterable<mixed>}> */
    public static function waysToGiveAList(): iterable
    {
        yield 'an array with loose keys' => [static fn (array $list): array => $list];

        yield 'an ArrayObject' => [static fn (array $list): ArrayObject => new ArrayObject($list)];

        yield 'a collection that keeps its items to itself' => [static fn (array $list): IteratorAggregate => new class($list) implements IteratorAggregate {
            /** @param array<array-key, mixed> $items */
            public function __construct(private readonly array $items) {}

            public function getIterator(): Traversable
            {
                return new ArrayIterator($this->items);
            }
        }];

        yield 'a generator' => [static fn (array $list): Generator => (static fn (): Generator => yield from $list)()];
    }

    #[Test]
    public function aListMayComeAsWhatItIsOnTheWire(): void
    {
        $sections = new class implements JsonSerializable {
            /** @return array<int, array<string, mixed>> */
            public function jsonSerialize(): array
            {
                return [3 => ['id' => 'a', 'title' => 'A', 'fields' => []]];
            }
        };

        self::assertSame([['id' => 'a', 'title' => 'A', 'fields' => []]], BlockBuilder::detailPanel('d', [], ['sections' => $sections])->data['sections']);
    }

    /** What does not give its entries lost them, and the page said nothing. */
    #[Test]
    #[DataProvider('whatIsNotAList')]
    public function whatDoesNotGiveItsEntriesIsRefusedByItsPlace(mixed $value, string $given): void
    {
        $places = [
            'detailPanel sections: a list is needed, ' => static fn (): BlockDescriptor => BlockBuilder::detailPanel('d', [], ['sections' => $value]),
            'detailPanel sections[0] needs "fields", a list: ' => static fn (): BlockDescriptor => BlockBuilder::detailPanel('d', [['id' => 'a', 'title' => 'A', 'fields' => $value]]),
            'activityTimeline groups[0] needs "entries", a list: ' => static fn (): BlockDescriptor => BlockBuilder::activityTimeline('a', [['label' => 'Today', 'entries' => $value]]),
        ];

        foreach ($places as $place => $build) {
            try {
                $build();
                self::fail($place . $given . ' was accepted.');
            } catch (InvalidArgumentException $exception) {
                self::assertSame($place . $given . ' given.', $exception->getMessage());
            }
        }
    }

    /** @return iterable<string, array{mixed, string}> */
    public static function whatIsNotAList(): iterable
    {
        yield 'a text' => ['all', 'string'];

        yield 'null' => [null, 'null'];

        yield 'a closure' => [static fn (): array => [], 'Closure'];

        yield 'an object with members' => [(object) ['first' => 1], 'stdClass'];

        yield 'an object that keeps its items to itself' => [new class([1]) implements Countable {
            /** @param list<int> $items */
            public function __construct(private readonly array $items) {}

            public function count(): int
            {
                return count($this->items);
            }
        }, 'Countable@anonymous'];
    }

    /**
     * `Tone` is an open list: the client draws a tone that it does not know, and
     * an empty one, as neutral.
     */
    #[Test]
    public function aToneThatNobodyKnowsGoesAsItIs(): void
    {
        foreach (['purple', ''] as $tone) {
            $item = ['key' => 'a', 'label' => 'A', 'value' => '1', 'tone' => $tone];
            $entry = ['id' => '1', 'actor' => 'Ada', 'action' => 'left', 'icon' => 'x', 'tone' => $tone, 'timestamp' => 1];

            self::assertSame([$item], BlockBuilder::statusStrip('s', [$item])->data['items']);
            self::assertSame([$entry], BlockBuilder::activityTimeline('a', [['label' => 'Today', 'entries' => [$entry]]])->data['groups'][0]['entries']);
        }
    }

    #[Test]
    public function aTablePassesItsSchema(): void
    {
        $table = TableBuilder::make()
            ->column('name', 'Name', ['sortable' => true])
            ->filter('status', 'Status', FilterType::Select, [['value' => 'paid', 'label' => 'Paid']])
            ->rowAction(new Action('edit', 'Edit', ActionTarget::link('/orders/{id}/edit')))
            ->bulkAction(new Action('close', 'Close', ActionTarget::request('/orders/close')))
            ->options(new TableDisplayOptions(perPage: 25))
            ->build();

        self::assertValidAgainst('TableConfig', $table);
    }

    #[Test]
    #[DataProvider('crudActions')]
    public function theBlocksOfACrudPagePassTheSchema(string $action): void
    {
        $page = json_decode((string) json_encode(CrudBuilder::for('App\Entity\Invoice')->bulkActions(['delete'])->build($action, ['id' => 7])), true);
        self::assertValidAgainst('PageContract', $page);

        foreach ($page['layout']['regions'] as $blocks) {
            foreach ($blocks as $block) {
                self::assertValidAgainst(str_replace(' ', '', ucwords(str_replace('_', ' ', $block['type']))) . 'BlockData', $block['data']);
            }
        }
    }

    /** @return iterable<string, array{string}> */
    public static function crudActions(): iterable
    {
        foreach (['index', 'create', 'edit', 'show'] as $action) {
            yield $action => [$action];
        }
    }
}
