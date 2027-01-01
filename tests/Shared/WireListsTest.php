<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2027 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Tests\Shared;

use ArrayIterator;
use ArrayObject;
use Closure;
use Generator;
use InvalidArgumentException;
use IteratorAggregate;
use Middag\Ui\Action\Action;
use Middag\Ui\Action\ActionResult;
use Middag\Ui\Action\ActionTarget;
use Middag\Ui\Block\BlockBuilder;
use Middag\Ui\Block\BlockDescriptor;
use Middag\Ui\Block\ChartSeries;
use Middag\Ui\Block\LayoutDescriptor;
use Middag\Ui\Form\FieldMessage;
use Middag\Ui\Form\FormErrors;
use Middag\Ui\Form\FormFieldNode;
use Middag\Ui\Form\FormGroupNode;
use Middag\Ui\Form\FormSectionNode;
use Middag\Ui\Form\FormStep;
use Middag\Ui\Navigation\Breadcrumb;
use Middag\Ui\Navigation\NavigationNode;
use Middag\Ui\Navigation\NavigationTree;
use Middag\Ui\Page\PageBuilder;
use Middag\Ui\Page\PageContract;
use Middag\Ui\Page\PageMeta;
use Middag\Ui\Page\Tab;
use Middag\Ui\Region\Fragment;
use Middag\Ui\Region\RegionBuilder;
use Middag\Ui\Region\RegionUpdate;
use Middag\Ui\Shared\Enum\ChartType;
use Middag\Ui\Shared\Enum\FilterType;
use Middag\Ui\Shared\Enum\FormComponent;
use Middag\Ui\Shared\Enum\NotificationLevel;
use Middag\Ui\Shared\Enum\RegionUpdateMode;
use Middag\Ui\Shared\RequiredMembers;
use Middag\Ui\Shared\ValueObject\AllowedLinks;
use Middag\Ui\Shared\ValueObject\FlashMessages;
use Middag\Ui\Shared\ValueObject\Identity;
use Middag\Ui\Shared\ValueObject\Notification;
use Middag\Ui\Shared\ValueObject\SharedAuth;
use Middag\Ui\Shared\WireLists;
use Middag\Ui\Table\Column;
use Middag\Ui\Table\CrudBuilder;
use Middag\Ui\Table\FilterDefinition;
use Middag\Ui\Table\TableConfig;
use Middag\Ui\Tests\Support\SchemaLists;
use Middag\Ui\Tests\Support\ValidatesAgainstSchema;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Traversable;

/**
 * Every list of a page, and of what travels outside one, leaves as a list,
 * however it comes. The lists, and the
 * samples that have them, are taken from the schema ({@see SchemaLists}): a new
 * list, or a new block, fails here until it is read.
 *
 * @internal
 */
#[CoversClass(WireLists::class)]
#[CoversClass(ActionResult::class)]
#[CoversClass(ActionTarget::class)]
#[CoversClass(BlockBuilder::class)]
#[CoversClass(BlockDescriptor::class)]
#[CoversClass(FilterDefinition::class)]
#[CoversClass(FormErrors::class)]
#[CoversClass(FormFieldNode::class)]
#[CoversClass(FormGroupNode::class)]
#[CoversClass(FormSectionNode::class)]
#[CoversClass(FormStep::class)]
#[CoversClass(Fragment::class)]
#[CoversClass(LayoutDescriptor::class)]
#[CoversClass(NavigationNode::class)]
#[CoversClass(PageContract::class)]
#[CoversClass(PageMeta::class)]
#[CoversClass(RequiredMembers::class)]
#[CoversClass(RegionUpdate::class)]
#[CoversClass(Tab::class)]
#[CoversClass(TableConfig::class)]
final class WireListsTest extends TestCase
{
    use ValidatesAgainstSchema;

    /** The lists that take no name as a key, since the list would lose what the name says. */
    private const array NO_NAMES = ['DenseTableBlockData.filters.applied.*', 'DenseTableFilterDef.options', 'FieldError', 'FormCondition.value', 'OptionFieldProps.options'];

    #[Test]
    public function theSamplesOfTheSchemaPassItAndHaveEveryListOfABlock(): void
    {
        $seen = [];
        $expected = [];

        foreach (SchemaLists::payloads() as $type => $def) {
            array_push($expected, ...SchemaLists::reachableFrom($def));

            foreach (SchemaLists::samplesOf($def) as $data) {
                self::assertValidAgainst('BlockDescriptor', ['type' => $type, 'key' => 'k', 'data' => $data]);
                array_push($seen, ...SchemaLists::filledIn($def, $data));
            }
        }

        self::assertSame([], array_values(array_diff(array_unique($expected), $seen)));
    }

    /**
     * The data as arrays, with the actions, the form nodes and the blocks that it
     * carries as arrays too.
     *
     * @param Closure(list<mixed>): iterable<mixed> $as
     */
    #[Test]
    #[DataProvider('waysToGiveAList')]
    public function everyListInTheDataOfABlockLeavesAsAList(Closure $as): void
    {
        foreach (SchemaLists::payloads() as $type => $def) {
            foreach (SchemaLists::samplesOf($def) as $data) {
                $block = new BlockDescriptor($type, 'k', SchemaLists::give($def, $data, $as), meta: ['clientSide' => true]);

                $wire = json_encode($block->data);

                if ($wire !== json_encode($data)) {
                    $left = SchemaLists::filledIn($def, json_decode((string) $wire, true));

                    self::assertSame([], array_values(array_diff(SchemaLists::filledIn($def, $data), $left)), sprintf('Lists of "%s" that did not leave as lists.', $type));
                    self::fail(sprintf('The data of "%s" did not leave as it came.', $type));
                }

                self::addToAssertionCount(1);
            }
        }
    }

    /** The page as its objects write it, with loose keys in each list that one of them takes. */
    #[Test]
    public function everyListOfAPageLeavesAsAList(): void
    {
        $props = ['contract' => self::page()];

        self::assertValidAgainst('PageProps', $props);

        $filled = SchemaLists::filledIn('PageProps', json_decode((string) json_encode($props), true));

        self::assertSame([], array_values(array_diff(SchemaLists::reachableFrom('PageProps'), $filled)), 'The page of this test needs an entry in each of these lists.');
    }

    /**
     * Each one by itself, in a page or not. The schema says which ones have a list:
     * a new one fails here until it is in one of the two groups below.
     */
    #[Test]
    public function eachObjectWritesItsOwnListsAsLists(): void
    {
        $link = new Action('a', 'A', ActionTarget::link('/a'));
        $field = new FormFieldNode('a', FormComponent::Text, ['label' => 'A']);
        $text = BlockBuilder::markdownPanel('m', 'Hi');
        $notice = new Notification(NotificationLevel::Info, 'Saved');
        $filter = new FilterDefinition('status', 'Status', FilterType::Select, [3 => ['value' => 'open', 'label' => 'Open']]);
        $page = self::page();

        $objects = [
            'ActionResult' => [new ActionResult(notifications: [3 => $notice], refreshBlocks: [3 => 'orders'], errors: ['a' => [3 => 'Too short']], fragments: [3 => Fragment::block($text)])],
            'ActionTarget' => [ActionTarget::modal([3 => $text])],
            'AllowedLinks' => [new AllowedLinks([3 => 'mailto'], [3 => 'http://legacy.example.org'])],
            'BlockDescriptor' => [new BlockDescriptor('markdown_panel', 'm', ['content' => 'Hi'], actions: [3 => $link])],
            'FilterDefinition' => [$filter],
            'FlashMessages' => [new FlashMessages([3 => 'a'], [3 => 'b'], [3 => 'c'], [3 => 'd'])],
            'FormErrors' => [new FormErrors(['a' => [3 => 'Too short']])],
            'FormFieldNode' => [new FormFieldNode('d', FormComponent::Duration, ['label' => 'D', 'units' => [3 => 60]])],
            'FormGroupNode' => [new FormGroupNode('g', [3 => $field])],
            'FormSectionNode' => [new FormSectionNode('s', 'S', [3 => $field])],
            'FormStep' => [new FormStep('s', 'S', [3 => 'a'])],
            'Fragment' => [Fragment::notifications([3 => $notice])],
            'LayoutDescriptor' => [new LayoutDescriptor('stack', ['content' => [3 => $text]])],
            'NavigationNode' => [new NavigationNode('a', 'A', children: [3 => new NavigationNode('b', 'B')])],
            'PageContract' => [$page],
            'PageMeta' => [$page->page],
            'RegionUpdate' => [new RegionUpdate('content', blocks: [3 => $text]), new RegionUpdate('content', RegionUpdateMode::Remove, keys: [3 => 'orders'])],
            'Tab' => [new Tab('t', 'T', [3 => $text])],
            'TableConfig' => [new TableConfig([3 => new Column('a', 'A')], [3 => $filter], [3 => $link], [3 => $link])],
        ];

        // These never took loose keys: they are refused when the object is built.
        $refused = [
            'Identity' => static fn (): Identity => new Identity('1', 'Ada', roles: [3 => 'admin']),
            'NavigationTree' => static fn (): NavigationTree => new NavigationTree([3 => new NavigationNode('a', 'A')]),
            'SharedAuth' => static fn (): SharedAuth => new SharedAuth(new Identity('1', 'Ada'), [3 => 'orders.view']),
        ];

        foreach (SchemaLists::ofEachObject() as $def => $lists) {
            if (isset($refused[$def])) {
                try {
                    $refused[$def]();
                    self::fail(sprintf('"%s" took a list with loose keys.', $def));
                } catch (InvalidArgumentException $exception) {
                    self::assertStringContainsString('must be a list', $exception->getMessage());
                }

                continue;
            }

            self::assertArrayHasKey($def, $objects, 'An object with a list needs an example here.');
            $filled = [];

            foreach ($objects[$def] as $object) {
                self::assertValidAgainst($def, $object);
                array_push($filled, ...SchemaLists::filledIn($def, json_decode((string) json_encode($object), true)));
            }

            self::assertSame([], array_values(array_diff($lists, $filled)), sprintf('The example of "%s" needs an entry in each of these lists.', $def));
        }

        self::assertValidAgainst('FormErrors', $objects['FormErrors'][0]);
    }

    #[Test]
    public function thePageBuilderReadsItsListsToo(): void
    {
        $page = PageBuilder::page('p')
            ->actions([3 => new Action('a', 'A', ActionTarget::link('/a'))])
            ->region('content', [3 => BlockBuilder::markdownPanel('m', 'Hi')])
            ->build();

        self::assertValidAgainst('PageContract', $page);
        self::assertSame(['a'], array_column($page->jsonSerialize()['page']['actions'], 'id'));
        self::assertSame(['m'], array_column($page->jsonSerialize()['layout']['regions']['content'], 'key'));
    }

    /** @param Closure(list<mixed>): iterable<mixed> $as */
    #[Test]
    #[DataProvider('waysToGiveAList')]
    public function theListsOfAFieldLeaveAsLists(Closure $as): void
    {
        $options = [['value' => 'a', 'label' => 'A'], ['value' => 'b', 'label' => 'B']];
        $condition = ['field' => 'kind', 'operator' => 'in'];
        $select = new FormFieldNode('s', FormComponent::Select, ['label' => 'S', 'options' => $as($options, 'OptionFieldProps.options'), 'visibleWhen' => $condition + ['value' => $as(['x', 'y'], 'FormCondition.value')]]);
        $duration = new FormFieldNode('d', FormComponent::Duration, ['label' => 'D', 'units' => $as([60, 3600]), 'requiredWhen' => $condition + ['value' => 'x']]);

        self::assertValidAgainst('FormFieldNode', $select);
        self::assertValidAgainst('FormFieldNode', $duration);
        self::assertSame(['label' => 'S', 'options' => $options, 'visibleWhen' => $condition + ['value' => ['x', 'y']]], $select->props);
        self::assertSame(['label' => 'D', 'units' => [60, 3600], 'requiredWhen' => $condition + ['value' => 'x']], $duration->props);
    }

    #[Test]
    public function anUnsafeAddressInAnOptionOfAFieldIsStillFound(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('javascript');

        new FormFieldNode('s', FormComponent::Select, ['label' => 'S', 'options' => (static fn (): Generator => yield ['value' => 'a', 'label' => 'A', 'href' => 'javascript:x'])()]);
    }

    #[Test]
    #[DataProvider('waysToGiveAList')]
    public function theExtraDataOfATableIsReadToo(Closure $as): void
    {
        $columns = [['key' => 'a', 'label' => 'A']];
        $rows = [['a' => '1'], ['a' => '2']];

        foreach (['denseTable', 'cardGrid'] as $factory) {
            $block = BlockBuilder::$factory('t', [], data: ['columns' => $as($columns), 'rows' => $as($rows)]);

            self::assertSame(['columns' => $columns, 'rows' => $rows], $block->data);
        }
    }

    #[Test]
    public function whatIsNotAListIsRefusedByItsPlace(): void
    {
        $wrong = [
            'dense_table rows: a list is needed, string given.' => ['dense_table', ['rows' => 'all']],
            'dense_table filters.applied.status: a text or a list is needed, int given.' => ['dense_table', ['filters' => ['applied' => ['status' => 1]]]],
            'form_panel schema[0].props.visibleWhen.value: a text or a list is needed, bool given.' => ['form_panel', ['schema' => [['kind' => 'field', 'props' => ['visibleWhen' => ['value' => true]]]]]],
            'card_grid rowActions: a list is needed, stdClass given.' => ['card_grid', ['rowActions' => (object) ['a' => 1]]],
            'chart data: a list is needed, null given.' => ['chart', ['data' => null]],
            'tabs tabs[1].blocks: a list is needed, Closure given.' => ['tabs', ['tabs' => [['blocks' => []], ['blocks' => static fn (): array => []]]]],
        ];

        foreach ($wrong as $message => [$type, $data]) {
            try {
                new BlockDescriptor($type, 'sample', $data);
                self::fail($message);
            } catch (InvalidArgumentException $exception) {
                self::assertSame($message, $exception->getMessage());
            }
        }
    }

    /** In every place of the schema where the list is, with the other lists as they should be. */
    #[Test]
    public function aNameAsAKeyIsRefusedWhereItSaysSomething(): void
    {
        $refused = [];

        foreach (SchemaLists::payloads() as $type => $def) {
            foreach (SchemaLists::samplesOf($def) as $data) {
                foreach (array_intersect(self::NO_NAMES, SchemaLists::filledIn($def, $data)) as $list) {
                    $given = SchemaLists::give($def, $data, static fn (array $entries, string $place): array => $place === $list ? self::named($entries) : $entries);

                    try {
                        new BlockDescriptor($type, 'k', $given);
                        self::fail(sprintf('A name was accepted as a key in "%s".', $list));
                    } catch (InvalidArgumentException $exception) {
                        self::assertStringEndsWith('is needed, not a map with the key "k0".', $exception->getMessage());
                        $refused[] = $list;
                    }
                }
            }
        }

        self::assertSame([], array_values(array_diff(self::NO_NAMES, $refused)));
    }

    /** @param Closure(): mixed $build */
    #[Test]
    #[DataProvider('mapsInThePlaceOfAList')]
    public function aMapInThePlaceOfAListIsRefusedByItsName(Closure $build, string $message): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        json_encode($build());
    }

    /** @return iterable<string, array{Closure(): mixed, string}> */
    public static function mapsInThePlaceOfAList(): iterable
    {
        $form = static fn (array $errors): Closure => static fn (): BlockDescriptor => BlockBuilder::formPanel('f', '/a', data: ['errors' => $errors]);
        $field = static fn (array $props): Closure => static fn (): FormFieldNode => new FormFieldNode('c', FormComponent::Select, ['label' => 'C'] + $props);
        $when = static fn (mixed $value): array => ['field' => 'a', 'operator' => 'in', 'value' => $value];
        $row = static fn (string $name, mixed $value): Closure => static fn (): BlockDescriptor => BlockBuilder::denseTable('t', [], data: ['rowActions' => [[$name => $when($value)]]]);

        yield 'errors of a nested field' => [$form(['address' => ['zip' => ['Too short']]]), 'form_panel errors.address: a text, a message or a list is needed, not a map with the key "zip".'];

        yield 'an error with no message' => [$form(['zip' => ['key' => 'short', 'domain' => 'forms']]), 'form_panel errors.zip: a text, a message or a list is needed, not a map with the key "key".'];

        yield 'a nested field named message' => [$form(['note' => ['message' => ['Too short']]]), 'form_panel errors.note: a text, a message or a list is needed, not a map with the key "message".'];

        yield 'errors of a nested field, in FormErrors' => [static fn (): FormErrors => new FormErrors(['address' => ['zip' => ['Too short']]]), 'Form errors "address": a structured field message needs'];

        yield 'the ends of a period by name' => [static fn (): BlockDescriptor => BlockBuilder::denseTable('t', [], data: ['filters' => ['applied' => ['due' => ['to' => '2026-02-01', 'from' => '2026-01-01']]]]), 'dense_table filters.applied.due: a text or a list is needed, not a map with the key "to".'];

        yield 'options by value' => [$field(['options' => ['br' => 'Brazil']]), 'Form field "c" options: a list is needed, not a map with the key "br".'];

        yield 'options by value, in a collection' => [$field(['options' => new ArrayObject(['br' => 'Brazil'])]), 'Form field "c" options: a list is needed, not a map with the key "br".'];

        yield 'options of a filter by value' => [static fn (): FilterDefinition => new FilterDefinition('country', 'Country', FilterType::Select, ['br' => ['value' => 'br', 'label' => 'Brazil']]), 'Filter "country" options: a list is needed, not a map with the key "br".'];

        foreach (['visibleWhen', 'hiddenWhen', 'disabledWhen', 'requiredWhen'] as $name) {
            yield 'a map in ' . $name . ' of a field' => [$field([$name => $when(['a' => 'x'])]), 'Form field "c" ' . $name . '.value: a text or a list is needed, not a map with the key "a".'];

            yield 'numbers in ' . $name . ' of a field' => [$field([$name => $when(['x', 2])]), 'Form field "c" ' . $name . '.value[1]: a text is needed, int given.'];
        }

        foreach (['visibleWhen', 'disabledWhen', 'loadingWhen'] as $name) {
            yield 'numbers in ' . $name . ' of a row action' => [$row($name, [1, 2]), 'dense_table rowActions[0].' . $name . '.value[0]: a text is needed, int given.'];

            yield 'null in ' . $name . ' of a row action' => [$row($name, null), 'dense_table rowActions[0].' . $name . '.value: a text or a list is needed, null given.'];
        }
    }

    #[Test]
    public function anUnsafeAddressInACollectionIsStillFound(): void
    {
        $columns = (static fn (): Generator => yield ['key' => 'a', 'label' => 'A', 'href' => 'javascript:x'])();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('javascript');

        new BlockDescriptor('dense_table', 'sample', ['columns' => $columns, 'rows' => []]);
    }

    /** @param Closure(list<mixed>): iterable<mixed> $as */
    #[Test]
    #[DataProvider('waysToGiveAList')]
    public function aCrudPageAndARegionReadTheirListsToo(Closure $as): void
    {
        $rows = [['name' => 'A'], ['name' => 'B']];
        $crud = CrudBuilder::for('App\Entity\Invoice')
            ->filters([new FilterDefinition('status', 'Status', FilterType::Select, [['value' => 'open', 'label' => 'Open']])])
            ->build('index', ['rows' => $as($rows)]);
        $region = (new RegionBuilder())->block('link_list', 'l', ['items' => $as([['label' => 'A', 'href' => '/a']])])->all();

        self::assertValidAgainst('PageContract', $crud);
        self::assertSame($rows, $crud->layout->regions['content'][0]->jsonSerialize()['data']['rows']);
        self::assertValidAgainst('BlockDescriptor', $region[0]);
        self::assertSame([['label' => 'A', 'href' => '/a']], $region[0]->jsonSerialize()['data']['items']);
    }

    /** @return iterable<string, array{Closure(list<mixed>): iterable<mixed>}> */
    public static function waysToGiveAList(): iterable
    {
        $loose = static fn (array $list): array => array_combine(array_map(static fn (int $index): int => 2 * $index + 3, array_keys($list)), $list);

        yield 'an array with loose keys' => [$loose];

        yield 'an array with names as keys, where a name may be one' => [static fn (array $list, string $place = ''): array => in_array($place, self::NO_NAMES, true) ? $loose($list) : self::named($list)];

        yield 'an ArrayObject' => [static fn (array $list): ArrayObject => new ArrayObject($loose($list))];

        yield 'a collection that keeps its items to itself' => [static fn (array $list): IteratorAggregate => new class($loose($list)) implements IteratorAggregate {
            /** @param array<array-key, mixed> $items */
            public function __construct(private readonly array $items) {}

            public function getIterator(): Traversable
            {
                return new ArrayIterator($this->items);
            }
        }];

        yield 'a generator' => [static fn (array $list): Generator => (static fn (): Generator => yield from $loose($list))()];
    }

    #[Test]
    public function theErrorsOfAFieldWhoseNameIsANumberStayUnderIt(): void
    {
        $message = new FieldMessage('Try again', 'retry', 'forms');

        foreach ([(object) ['0' => [3 => 'Too short'], '1' => $message], new FormErrors(['0' => ['Too short'], '1' => $message])] as $errors) {
            $wire = json_encode(BlockBuilder::formPanel('f', '/a', data: ['errors' => $errors])->data);

            self::assertStringContainsString('"errors":{"0":["Too short"],"1":{"message":"Try again"', (string) $wire);
        }
    }

    #[Test]
    public function aBlockOfAnotherTypeIsNotRead(): void
    {
        self::assertSame(['rows' => [3 => 'a']], (new BlockDescriptor('custom', 'x', ['rows' => [3 => 'a']]))->data);
    }

    /**
     * @param list<mixed> $list
     *
     * @return array<string, mixed>
     */
    private static function named(array $list): array
    {
        return array_combine(array_map(static fn (int $index): string => 'k' . $index, array_keys($list)), $list);
    }

    private static function page(): PageContract
    {
        $link = new Action('a', 'A', ActionTarget::link('/a'));
        $text = BlockBuilder::markdownPanel('m', 'Hi');
        $modal = new Action('open', 'Open', ActionTarget::modal([3 => $text]));
        $rowAction = ['visibleWhen' => ['field' => 'status', 'operator' => 'in', 'value' => [3 => 'open', 5 => 'done']]] + $link->jsonSerialize();
        $columns = [3 => ['key' => 'a', 'label' => 'A']];
        $rows = [3 => ['a' => '1']];
        $option = ['value' => 'open', 'label' => 'Open'];
        $select = new FormFieldNode('s', FormComponent::Select, ['label' => 'S', 'options' => [3 => $option]]);
        $duration = new FormFieldNode('d', FormComponent::Duration, ['label' => 'D', 'units' => [3 => 60]]);
        $filter = ['key' => 'status', 'label' => 'Status', 'type' => 'multiselect', 'options' => [3 => $option]];

        $blocks = [
            3 => BlockBuilder::denseTable('t', $columns, $rows, [
                'filters' => ['available' => [3 => $filter], 'applied' => ['status' => [3 => 'open']]],
                'rowActions' => [3 => $rowAction],
                'bulkActions' => [3 => $link],
            ]),
            5 => BlockBuilder::formPanel(
                'f',
                '/a',
                schema: [3 => new FormSectionNode('one', 'One', [3 => new FormGroupNode('g', [3 => $select, 5 => $duration])])],
                steps: [3 => new FormStep('s', 'S', [3 => 's'])],
                data: ['errors' => new FormErrors(['s' => [3 => 'Choose one']])],
            ),
            7 => BlockBuilder::statusStrip('s', [3 => ['key' => 'a', 'label' => 'A', 'value' => '1', 'tone' => 'info']]),
            9 => BlockBuilder::detailPanel('d', [3 => ['id' => 'a', 'title' => 'A', 'fields' => [3 => ['key' => 'a', 'label' => 'A', 'value' => 1]], 'actions' => [3 => $link]]]),
            11 => BlockBuilder::activityTimeline('h', [3 => ['label' => 'Today', 'entries' => [3 => ['id' => '1', 'actor' => 'Ada', 'action' => 'left', 'icon' => 'x', 'tone' => 'info', 'timestamp' => 1]]]]),
            13 => BlockBuilder::cardGrid('c', $columns, $rows, data: ['rowActions' => [3 => $link]]),
            15 => BlockBuilder::linkList('l', [3 => ['label' => 'A', 'href' => '/a']]),
            17 => BlockBuilder::chart('n', ChartType::Bar, [3 => new ChartSeries('n', 'N')], 'month', [3 => ['month' => 'Jan', 'n' => 1]]),
            19 => BlockBuilder::tabs('b', [3 => new Tab('a', 'A', [3 => $text])]),
            21 => BlockBuilder::actionGrid('g', [3 => [...$link->jsonSerialize(), 'title' => 'A', 'description' => 'B']]),
            23 => new BlockDescriptor('markdown_panel', 'k', ['content' => 'Hi'], actions: [3 => $link]),
        ];

        return new PageContract(
            shell: 'product',
            page: new PageMeta('p', 'P', breadcrumbs: [3 => new Breadcrumb('Home', '/')], actions: [3 => $modal]),
            layout: new LayoutDescriptor('stack', ['content' => $blocks]),
            notifications: [3 => new Notification(NotificationLevel::Info, 'Saved')],
            allowedLinks: new AllowedLinks([3 => 'mailto'], [3 => 'http://legacy.example.org']),
        );
    }
}
