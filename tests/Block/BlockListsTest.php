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
use Generator;
use InvalidArgumentException;
use IteratorAggregate;
use Middag\Ui\Action\Action;
use Middag\Ui\Action\ActionTarget;
use Middag\Ui\Block\BlockBuilder;
use Middag\Ui\Block\BlockDescriptor;
use Middag\Ui\Block\ChartSeries;
use Middag\Ui\Form\FieldMessage;
use Middag\Ui\Form\FormErrors;
use Middag\Ui\Form\FormFieldNode;
use Middag\Ui\Form\FormStep;
use Middag\Ui\Page\Tab;
use Middag\Ui\Region\RegionBuilder;
use Middag\Ui\Schema\SchemaRegistry;
use Middag\Ui\Shared\BlockLists;
use Middag\Ui\Shared\Enum\ChartType;
use Middag\Ui\Shared\Enum\FilterType;
use Middag\Ui\Shared\Enum\FormComponent;
use Middag\Ui\Shared\RequiredMembers;
use Middag\Ui\Table\CrudBuilder;
use Middag\Ui\Table\FilterDefinition;
use Middag\Ui\Tests\Support\ValidatesAgainstSchema;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Traversable;

/**
 * Every list of every block leaves as a list, however it comes. The lists are
 * read from the schema: a new one, or a new block, fails here until it has a
 * sample below and is read by {@see BlockLists}.
 *
 * @internal
 */
#[CoversClass(BlockLists::class)]
#[CoversClass(BlockBuilder::class)]
#[CoversClass(BlockDescriptor::class)]
#[CoversClass(RequiredMembers::class)]
final class BlockListsTest extends TestCase
{
    use ValidatesAgainstSchema;

    /** What is built, and has its lists read, by an object of its own. */
    private const array OBJECTS = ['Action', 'ActionTarget', 'ConditionalAction', 'BlockDescriptor', 'FormSchemaNode', 'Translatable'];

    #[Test]
    #[DataProvider('waysToGiveAList')]
    public function everyListOfEveryBlockLeavesAsAList(Closure $as): void
    {
        $samples = self::samples();

        foreach (self::payloads() as $type => $def) {
            $schema = SchemaRegistry::defs()[$def];
            $lists = self::listsOf($schema);

            if ($lists === []) {
                continue;
            }

            $sample = $samples[$type] ?? [];
            $seen = [];
            $given = self::give($schema, $sample, $as, '', $seen);

            self::assertSame([], array_values(array_diff($lists, $seen)), sprintf('The sample of "%s" needs an entry in each of these lists.', $type));

            $block = new BlockDescriptor($type, 'sample', $given, meta: ['clientSide' => true]);

            // The helper reads the JSON as the client does: an object stays an object.
            self::assertValidAgainst('BlockDescriptor', $block);
            self::assertSame(json_encode($sample), json_encode($block->data), $type);
        }
    }

    #[Test]
    public function everyFactoryThatTakesAListReadsIt(): void
    {
        $blocks = [];

        foreach (self::factories() as $block) {
            self::assertValidAgainst('BlockDescriptor', $block);
            $blocks[] = $block->type;
        }

        $withLists = array_keys(array_filter(self::payloads(), static fn (string $def): bool => self::listsOf(SchemaRegistry::defs()[$def]) !== []));
        sort($blocks);
        sort($withLists);

        self::assertSame($withLists, $blocks);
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
            'dense_table filters.applied.status: a list is needed, int given.' => ['dense_table', ['filters' => ['applied' => ['status' => 1]]]],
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

        yield 'an array with names as keys' => [static fn (array $list): array => array_combine(array_map(static fn (int $index): string => 'k' . $index, array_keys($list)), $list)];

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
     * Whether a shape is a list; an array with no entry is how PHP writes an empty map.
     *
     * @param array<string, mixed> $schema
     */
    public static function acceptsAList(array $schema): bool
    {
        return in_array('array', (array) ($schema['type'] ?? []), true) && ($schema['maxItems'] ?? null) !== 0;
    }

    /** @return iterable<BlockDescriptor> each factory, with loose keys in every list that is an argument */
    private static function factories(): iterable
    {
        $action = (new Action('a', 'A', ActionTarget::link('/a')))->jsonSerialize();
        $field = new FormFieldNode('a', FormComponent::Text, ['label' => 'A']);

        yield BlockBuilder::denseTable('t', [3 => ['key' => 'a', 'label' => 'A']], [3 => ['a' => '1']]);

        yield BlockBuilder::formPanel('f', '/a', schema: [3 => $field], steps: [3 => new FormStep('s', 'S', [3 => 'a'])]);

        yield BlockBuilder::statusStrip('s', [3 => ['key' => 'a', 'label' => 'A', 'value' => '1', 'tone' => 'info']]);

        yield BlockBuilder::detailPanel('d', [3 => ['id' => 'a', 'title' => 'A', 'fields' => [3 => ['key' => 'a', 'label' => 'A', 'value' => 1]]]]);

        yield BlockBuilder::activityTimeline('a', [3 => ['label' => 'Today', 'entries' => [3 => ['id' => '1', 'actor' => 'Ada', 'action' => 'left', 'icon' => 'x', 'tone' => 'info', 'timestamp' => 1]]]]);

        yield BlockBuilder::cardGrid('c', [3 => ['key' => 'a', 'label' => 'A']], [3 => ['a' => '1']]);

        yield BlockBuilder::linkList('l', [3 => ['label' => 'A', 'href' => '/a']]);

        yield BlockBuilder::chart('c', ChartType::Bar, [3 => new ChartSeries('n', 'N')], 'month', [3 => ['month' => 'Jan', 'n' => 1]]);

        yield BlockBuilder::tabs('t', [3 => new Tab('a', 'A', [3 => BlockBuilder::markdownPanel('m', 'Hi')])]);

        yield BlockBuilder::actionGrid('g', [3 => [...$action, 'title' => 'A', 'description' => 'B']]);
    }

    /** @return array<string, array<string, mixed>> the data of each type that has a list, with two entries in every one */
    private static function samples(): array
    {
        $action = static fn (string $id): array => (new Action($id, 'Open', ActionTarget::link('/a')))->jsonSerialize();
        $columns = [['key' => 'a', 'label' => 'A'], ['key' => 'b', 'label' => 'B']];
        $rows = [['a' => '1'], ['a' => '2']];
        $actions = [$action('open'), $action('close')];
        $fields = [['key' => 'a', 'label' => 'A', 'value' => 1], ['key' => 'b', 'label' => 'B', 'value' => null]];
        $entry = ['id' => '1', 'actor' => 'Ada', 'action' => 'left', 'icon' => 'x', 'tone' => 'info', 'timestamp' => 1];
        $option = ['value' => 'open', 'label' => 'Open'];
        $filter = ['key' => 'status', 'label' => 'Status', 'type' => 'multiselect', 'options' => [$option, ['value' => 'done'] + $option]];
        $node = static fn (string $key): array => (new FormFieldNode($key, FormComponent::Text, ['label' => 'A']))->jsonSerialize();
        $block = static fn (string $key): array => BlockBuilder::markdownPanel($key, 'Hi')->jsonSerialize();

        return [
            'dense_table' => [
                'columns' => $columns,
                'rows' => $rows,
                'filters' => ['available' => [$filter, ['key' => 'kind'] + $filter], 'applied' => ['status' => ['open', 'done'], 'kind' => 'open']],
                'rowActions' => $actions,
                'bulkActions' => $actions,
            ],
            'form_panel' => [
                'action' => '/a',
                'method' => 'post',
                'schema' => [$node('a'), $node('b')],
                'values' => ['a' => '1'],
                'errors' => ['a' => ['Too short', 'No number'], 'b' => 'Too long', '_' => (new FieldMessage('Try again', 'retry', 'forms'))->jsonSerialize()],
                'meta' => ['validation' => 'both'],
                'steps' => [['id' => 's', 'label' => 'S', 'fields' => ['a', 'b']], ['id' => 't', 'label' => 'T', 'fields' => ['a']]],
            ],
            'status_strip' => ['items' => [['key' => 'a', 'label' => 'A', 'value' => '1', 'tone' => 'info'], ['key' => 'b', 'label' => 'B', 'value' => '2', 'tone' => 'info']]],
            'detail_panel' => ['sections' => [['id' => 'a', 'title' => 'A', 'fields' => $fields, 'actions' => $actions], ['id' => 'b', 'title' => 'B', 'fields' => $fields]]],
            'activity_timeline' => ['groups' => [['label' => 'Today', 'entries' => [$entry, ['id' => '2'] + $entry]], ['label' => 'Before', 'entries' => [$entry]]]],
            'card_grid' => ['columns' => $columns, 'rows' => $rows, 'rowActions' => $actions],
            'link_list' => ['items' => [['label' => 'A', 'href' => '/a'], ['label' => 'B', 'href' => null]]],
            'chart' => [
                'chartType' => 'bar',
                'categoryKey' => 'month',
                'series' => [(new ChartSeries('n', 'N'))->jsonSerialize(), (new ChartSeries('m', 'M'))->jsonSerialize()],
                'data' => [['month' => 'Jan', 'n' => 1], ['month' => 'Feb', 'n' => 2]],
            ],
            'tabs' => ['tabs' => [['id' => 'a', 'label' => 'A', 'blocks' => [$block('m'), $block('n')]], ['id' => 'b', 'label' => 'B', 'blocks' => [$block('o')]]]],
            'action_grid' => ['items' => [[...$action('a'), 'title' => 'A', 'description' => 'B'], [...$action('b'), 'title' => 'B', 'description' => 'C']]],
        ];
    }

    /** @return array<string, string> each type that has a typed payload, and its `$def` */
    private static function payloads(): array
    {
        $payloads = [];

        foreach (BlockDescriptor::jsonSchema()['allOf'] as $rule) {
            $ref = $rule['then']['properties']['data']['$ref'] ?? null;

            if (is_string($ref)) {
                $payloads[$rule['if']['properties']['type']['const']] = self::nameOf($ref);
            }
        }

        self::assertNotSame([], $payloads);

        return $payloads;
    }

    /**
     * The paths of the lists that a schema has.
     *
     * @param array<string, mixed> $schema
     *
     * @return list<string>
     */
    private static function listsOf(array $schema, string $path = ''): array
    {
        $lists = [];

        foreach (self::branches($schema) as $branch) {
            if (self::acceptsAList($branch)) {
                $lists[] = $path;
                array_push($lists, ...self::listsOf($branch['items'] ?? [], $path . '[]'));
            }

            foreach ($branch['properties'] ?? [] as $name => $property) {
                array_push($lists, ...self::listsOf($property, ltrim($path . '.' . $name, '.')));
            }

            if (is_array($branch['additionalProperties'] ?? null)) {
                array_push($lists, ...self::listsOf($branch['additionalProperties'], $path . '.*'));
            }
        }

        return array_values(array_unique($lists));
    }

    /**
     * The value with each list that the schema has in it given by `$as`, the inner
     * ones first.
     *
     * @param array<string, mixed>                  $schema
     * @param Closure(list<mixed>): iterable<mixed> $as
     * @param list<string>                          $seen   the paths of the lists that had an entry
     */
    private static function give(array $schema, mixed $value, Closure $as, string $path, array &$seen): mixed
    {
        if (!is_array($value) || $value === []) {
            return $value;
        }

        foreach (self::branches($schema) as $branch) {
            if (array_is_list($value)) {
                if (self::acceptsAList($branch)) {
                    $seen[] = $path;

                    return $as(array_map(static function (mixed $entry) use ($branch, $as, $path, &$seen): mixed {
                        return self::give($branch['items'] ?? [], $entry, $as, $path . '[]', $seen);
                    }, $value));
                }

                continue;
            }

            foreach ($value as $name => $member) {
                $property = $branch['properties'][$name] ?? null;
                $rest = $branch['additionalProperties'] ?? null;

                if (is_array($property)) {
                    $value[$name] = self::give($property, $member, $as, ltrim($path . '.' . $name, '.'), $seen);
                } elseif (is_array($rest)) {
                    $value[$name] = self::give($rest, $member, $as, $path . '.*', $seen);
                }
            }
        }

        return $value;
    }

    /**
     * The shapes that a schema accepts, with its references followed. An object of
     * the library has none here.
     *
     * @param array<string, mixed> $schema
     *
     * @return list<array<string, mixed>>
     */
    private static function branches(array $schema): array
    {
        if (isset($schema['$ref'])) {
            $name = self::nameOf($schema['$ref']);

            return in_array($name, self::OBJECTS, true) ? [] : self::branches(SchemaRegistry::defs()[$name]);
        }

        $branches = [$schema];

        foreach (['anyOf', 'oneOf', 'allOf'] as $word) {
            foreach ($schema[$word] ?? [] as $one) {
                array_push($branches, ...self::branches($one));
            }
        }

        return $branches;
    }

    private static function nameOf(string $ref): string
    {
        return substr($ref, strlen('#/$defs/'));
    }
}
