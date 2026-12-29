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
use InvalidArgumentException;
use JsonSerializable;
use Middag\Ui\Action\Action;
use Middag\Ui\Action\ActionTarget;
use Middag\Ui\Block\BlockBuilder;
use Middag\Ui\Block\BlockDescriptor;
use Middag\Ui\EditablePanel\EditablePanelDescriptor;
use Middag\Ui\Form\FormFieldNode;
use Middag\Ui\Inspector\InspectorDescriptor;
use Middag\Ui\Page\PageBuilder;
use Middag\Ui\Page\Tab;
use Middag\Ui\Region\PollConfig;
use Middag\Ui\Region\RegionBuilder;
use Middag\Ui\Shared\Enum\FormComponent;
use Middag\Ui\Shared\RecordAddresses;
use Middag\Ui\Shared\UrlSchemeGuard;
use Middag\Ui\Tests\Support\ProvidesUrlSchemeCases;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Every URL field that reaches the wire through loose block data, a builder or
 * a value object refuses `javascript:`, `data:` and `vbscript:`, and accepts a
 * path, `https:` and `mailto:`. Each block shorthand is probed through
 * {@see BlockBuilder} and through {@see RegionBuilder}.
 *
 * @internal
 */
#[CoversClass(UrlSchemeGuard::class)]
#[CoversClass(RecordAddresses::class)]
#[CoversClass(BlockBuilder::class)]
#[CoversClass(BlockDescriptor::class)]
#[CoversClass(RegionBuilder::class)]
#[CoversClass(ActionTarget::class)]
#[CoversClass(PollConfig::class)]
#[CoversClass(InspectorDescriptor::class)]
#[CoversClass(EditablePanelDescriptor::class)]
#[CoversClass(FormFieldNode::class)]
#[CoversClass(PageBuilder::class)]
final class BlockDataUrlGuardTest extends TestCase
{
    use ProvidesUrlSchemeCases;

    /**
     * @param Closure(string): mixed $build
     */
    #[Test]
    #[DataProvider('blockPaths')]
    #[DataProvider('valueObjectPaths')]
    public function testRejectsAnUnsafeUrlEverywhereItCanReachTheWire(Closure $build): void
    {
        foreach (self::unsafeUrls() as [$url]) {
            try {
                $build($url);
            } catch (InvalidArgumentException) {
                continue;
            }

            self::fail(sprintf('"%s" was accepted', addcslashes($url, "\x00..\x1F")));
        }

        $this->expectNotToPerformAssertions();
    }

    /**
     * @param Closure(string): mixed $build
     */
    #[Test]
    #[DataProvider('blockPaths')]
    #[DataProvider('valueObjectPaths')]
    #[DataProvider('addressesFromARecord')]
    public function testAcceptsASafeUrlEverywhereItCanReachTheWire(Closure $build): void
    {
        foreach (self::safeUrls() as [$url]) {
            self::assertNotNull($build($url));
        }
    }

    /**
     * The address comes from the data, under a name the author chose.
     *
     * @return iterable<string, array{Closure(string): mixed}>
     */
    public static function addressesFromARecord(): iterable
    {
        $column = [['key' => 'name', 'label' => 'Name']];
        $row = static fn (string $url): array => [['name' => 'A', 'site' => 'https://example.org'], ['name' => 'B', 'site' => $url]];

        yield 'the href of a column' => [static fn (string $url): mixed => BlockBuilder::denseTable('t', [['key' => 'name', 'label' => 'Name', 'variant' => 'link', 'href' => '{site}']], $row($url))];

        yield 'the link of a row' => [static fn (string $url): mixed => BlockBuilder::denseTable('t', $column, $row($url), ['rowHref' => ' {site}'])];

        yield 'an action of a row' => [static fn (string $url): mixed => BlockBuilder::denseTable('t', $column, $row($url), ['rowActions' => [new Action('open', 'Open', ActionTarget::link('{site}'))]])];

        yield 'the edit link of a card' => [static fn (string $url): mixed => BlockBuilder::cardGrid('c', $column, $row($url), data: ['editHref' => '{site}'])];

        yield 'a cell that is a list' => [static fn (string $url): mixed => BlockBuilder::denseTable('t', $column, [['site' => [$url]]], ['rowHref' => '{site}'])];

        yield 'a row that is an object' => [static fn (string $url): mixed => BlockBuilder::denseTable('t', $column, [(object) ['site' => $url]], ['rowHref' => '{site}'])];

        yield 'a scheme cut in two columns' => [static fn (string $url): mixed => BlockBuilder::denseTable('t', $column, [['a' => substr($url, 0, 3), 'b' => substr($url, 3)]], ['rowHref' => '{a}{b}'])];

        yield 'a detail field of the kind link' => [static fn (string $url): mixed => BlockBuilder::detailPanel('d', [['id' => 's', 'title' => 'S', 'fields' => [['key' => 'site', 'label' => 'Site', 'kind' => 'link', 'value' => $url]]]])];

        yield 'cardGrid href in a card row' => [static fn (string $url): mixed => BlockBuilder::cardGrid('c', [], [['title' => 'T', 'editHref' => $url]])];

        yield 'denseTable endpoint in a table row' => [static fn (string $url): mixed => BlockBuilder::denseTable('d', [], [['id' => 1, 'toggleEndpoint' => $url]])];

        yield 'link_group href in a table row' => [static fn (string $url): mixed => BlockBuilder::denseTable('d', [], [['links' => [['icon' => 'x', 'href' => $url, 'label' => 'L']]]])];

        $groups = static fn (string $key, string $url): array => [['label' => 'Today', 'entries' => [['id' => '1', 'actor' => 'Ada', 'action' => 'opened', 'icon' => 'x', 'tone' => 'info', 'timestamp' => 1, $key => $url]]]];

        foreach (['BlockBuilder', 'RegionBuilder'] as $via) {
            $region = static fn (): RegionBuilder => new RegionBuilder();

            yield $via . ' activityTimeline actorHref' => [static fn (string $url): mixed => $via === 'BlockBuilder'
                ? BlockBuilder::activityTimeline('t', $groups('actorHref', $url))
                : $region()->activityTimeline('t', $groups('actorHref', $url))];

            yield $via . ' activityTimeline markReadHref' => [static fn (string $url): mixed => $via === 'BlockBuilder'
                ? BlockBuilder::activityTimeline('t', $groups('markReadHref', $url))
                : $region()->activityTimeline('t', $groups('markReadHref', $url))];

            yield $via . ' detailPanel field href' => [static fn (string $url): mixed => $via === 'BlockBuilder'
                ? BlockBuilder::detailPanel('p', [['id' => 's', 'title' => 'S', 'fields' => [['key' => 'a', 'label' => 'A', 'value' => 'v', 'href' => $url]]]])
                : $region()->detailPanel('p', [['id' => 's', 'title' => 'S', 'fields' => [['key' => 'a', 'label' => 'A', 'value' => 'v', 'href' => $url]]]])];
        }
    }

    /**
     * Each case builds one block with the URL in one field, through the static
     * builder or through the region builder.
     *
     * @return iterable<string, array{Closure(string): mixed}>
     */
    public static function blockPaths(): iterable
    {
        $groups = static fn (string $key, string $url): array => [['label' => 'Today', 'entries' => [['id' => '1', 'actor' => 'Ada', 'action' => 'opened', 'icon' => 'x', 'tone' => 'info', 'timestamp' => 1, $key => $url]]]];

        foreach (['BlockBuilder', 'RegionBuilder'] as $via) {
            $region = static fn (): RegionBuilder => new RegionBuilder();

            yield $via . ' statusStrip item href' => [static fn (string $url): mixed => $via === 'BlockBuilder'
                ? BlockBuilder::statusStrip('s', [['key' => 'a', 'label' => 'A', 'value' => '1', 'tone' => 'info', 'href' => $url]])
                : $region()->statusStrip('s', [['key' => 'a', 'label' => 'A', 'value' => '1', 'tone' => 'info', 'href' => $url]])];

            yield $via . ' cardGrid editHref' => [static fn (string $url): mixed => $via === 'BlockBuilder'
                ? BlockBuilder::cardGrid('c', [], [], null, ['editHref' => $url])
                : $region()->cardGrid('c', [], [], null, ['editHref' => $url])];

            yield $via . ' denseTable column href' => [static fn (string $url): mixed => $via === 'BlockBuilder'
                ? BlockBuilder::denseTable('d', [['key' => 'a', 'label' => 'A', 'value' => '1', 'tone' => 'info', 'href' => $url]])
                : $region()->denseTable('d', [['key' => 'a', 'label' => 'A', 'value' => '1', 'tone' => 'info', 'href' => $url]])];

            yield $via . ' denseTable rowHref' => [static fn (string $url): mixed => $via === 'BlockBuilder'
                ? BlockBuilder::denseTable('d', [], [], ['rowHref' => $url])
                : $region()->denseTable('d', [], [], ['rowHref' => $url])];

            yield $via . ' denseTable meta' => [static fn (string $url): mixed => $via === 'BlockBuilder'
                ? BlockBuilder::denseTable('d', [], [], [], ['refreshUrl' => $url])
                : $region()->denseTable('d', [], [], [], ['refreshUrl' => $url])];

            yield $via . ' formPanel action' => [static fn (string $url): mixed => $via === 'BlockBuilder'
                ? BlockBuilder::formPanel('f', $url)
                : $region()->formPanel('f', $url)];

            yield $via . ' formPanel cancelHref' => [static fn (string $url): mixed => $via === 'BlockBuilder'
                ? BlockBuilder::formPanel('f', '/save', 'POST', [], [], null, ['meta' => ['cancelHref' => $url]])
                : $region()->formPanel('f', '/save', 'POST', [], [], null, ['meta' => ['cancelHref' => $url]])];

            yield $via . ' formPanel field autocompleteHref' => [static fn (string $url): mixed => $via === 'BlockBuilder'
                ? BlockBuilder::formPanel('f', '/save', 'POST', [new FormFieldNode('o', FormComponent::EntityPicker, ['label' => 'Owner', 'autocompleteHref' => $url])])
                : $region()->formPanel('f', '/save', 'POST', [new FormFieldNode('o', FormComponent::EntityPicker, ['label' => 'Owner', 'autocompleteHref' => $url])])];
        }

        yield 'RegionBuilder block lottieUrl' => [static fn (string $url): mixed => (new RegionBuilder())->block('empty_state', 'e', ['lottieUrl' => $url])];

        yield 'BlockDescriptor empty_state lottieUrl' => [static fn (string $url): mixed => new BlockDescriptor('empty_state', 'e', ['lottieUrl' => $url])];

        yield 'a nested object under a URL key path' => [static fn (string $url): mixed => new BlockDescriptor('custom', 'x', ['a' => (object) ['b' => ['endpoint' => $url]]])];
    }

    /**
     * @return iterable<string, array{Closure(string): mixed}>
     */
    public static function valueObjectPaths(): iterable
    {
        yield 'ActionTarget::request endpoint' => [static fn (string $url): mixed => ActionTarget::request($url)];

        yield 'PollConfig endpoint' => [static fn (string $url): mixed => new PollConfig($url, 1000)];

        yield 'InspectorDescriptor endpoint' => [static fn (string $url): mixed => new InspectorDescriptor($url)];

        yield 'EditablePanelDescriptor endpoint' => [static fn (string $url): mixed => new EditablePanelDescriptor($url)];

        yield 'EditablePanelDescriptor submitEndpoint' => [static fn (string $url): mixed => new EditablePanelDescriptor('/e', $url)];

        yield 'FormFieldNode autocompleteHref' => [static fn (string $url): mixed => new FormFieldNode('o', FormComponent::EntityPicker, ['label' => 'Owner', 'autocompleteHref' => $url])];

        yield 'PageBuilder inspector endpoint' => [static fn (string $url): mixed => PageBuilder::page('p')->inspector($url)];

        yield 'PageBuilder editablePanel endpoint' => [static fn (string $url): mixed => PageBuilder::page('p')->editablePanel($url)];

        yield 'PageBuilder editablePanel submitEndpoint' => [static fn (string $url): mixed => PageBuilder::page('p')->editablePanel('/e', $url)];

        yield 'PageBuilder help learnMore' => [static fn (string $url): mixed => PageBuilder::page('p')->help('T', 'B', $url)];
    }

    /**
     * @param Closure(string): mixed $build
     */
    #[Test]
    #[DataProvider('addressesFromARecord')]
    public function testARecordWithAnUnsafeAddressKeepsThePageAndLosesTheLink(Closure $build): void
    {
        foreach (self::unsafeUrls() as [$url]) {
            $built = $build($url);
            $addresses = self::addressesAClientOpens(json_decode((string) json_encode($built instanceof RegionBuilder ? $built->all() : $built), true));

            self::assertSame([], array_values(array_filter($addresses, UrlSchemeGuard::isUnsafe(...))), sprintf('"%s" is still an address', addcslashes($url, "\x00..\x1F")));
        }
    }

    /**
     * @param array<string, mixed> $data
     * @param list<string>         $opens
     */
    #[Test]
    #[DataProvider('tablesWithABadRow')]
    public function testOnlyTheBadRowLosesItsLinkAndEveryRowKeepsItsText(array $data, array $opens): void
    {
        $sites = ['https://a.example', 'javascript:alert(1)', 'https://c.example'];
        $rows = array_map(static fn (int $id, string $site): array => ['id' => $id, 'site' => $site, 'siteUrl' => $site], [1, 2, 3], $sites);
        $columns = $data['columns'] ?? [['key' => 'site', 'label' => 'Site'], ['key' => 'siteUrl', 'label' => 'Address']];
        $table = BlockBuilder::denseTable('t', $columns, $rows, $data);
        $pattern = $data['rowHref'] ?? null ? $table->data['rowHref'] : $table->data['columns'][0]['href'];

        self::assertSame($opens, array_map(static fn (array $row): string => self::fill($pattern, $row), $table->data['rows']));
        self::assertSame($sites, array_column($table->data['rows'], $columns[0]['key']));
    }

    /** @return iterable<string, array{array<string, mixed>, list<string>}> the data of the table, and what each row opens */
    public static function tablesWithABadRow(): iterable
    {
        yield 'column' => [['columns' => [['key' => 'site', 'label' => 'Site', 'variant' => 'link', 'href' => '{site}']]], ['https://a.example', '', 'https://c.example']];

        yield 'column with a path after it' => [['columns' => [['key' => 'site', 'label' => 'Site', 'variant' => 'link', 'href' => '{site}/{id}']]], ['https://a.example/1', '', 'https://c.example/3']];

        yield 'row' => [['rowHref' => '{site}'], ['https://a.example', '', 'https://c.example']];

        yield 'key named like an address, shown by a column' => [['columns' => [['key' => 'siteUrl', 'label' => 'Site', 'variant' => 'link', 'href' => '{siteUrl}']]], ['https://a.example', '', 'https://c.example']];
    }

    #[Test]
    public function testATableWithNoUnsafeAddressIsKeptAsGiven(): void
    {
        $data = ['columns' => [['key' => 'site', 'label' => 'Site', 'href' => '{site}']], 'rows' => [(object) ['site' => 'https://a.example'], ['site' => null]], 'rowHref' => '{site}'];

        self::assertSame($data, (new BlockDescriptor('dense_table', 't', $data))->data);
    }

    #[Test]
    public function testAnAddressTheAuthorWritesIsStillRefusedInATableWithRows(): void
    {
        $this->expectException(InvalidArgumentException::class);

        BlockBuilder::denseTable('t', [['key' => 'id', 'label' => 'Id', 'href' => 'javascript:open({id})']], [['id' => 1]]);
    }

    #[Test]
    public function testADetailFieldKeepsItsTextWithoutTheLink(): void
    {
        $field = static fn (array $field): array => BlockBuilder::detailPanel('d', [['id' => 's', 'title' => 'S', 'fields' => [['key' => 'site', 'label' => 'Site', ...$field]]]])->data['sections'][0]['fields'][0];

        self::assertSame(['key' => 'site', 'label' => 'Site', 'kind' => 'text', 'value' => 'javascript:x'], $field(['kind' => 'link', 'value' => 'javascript:x']));
        self::assertSame(['key' => 'site', 'label' => 'Site', 'kind' => 'text', 'value' => 'Site'], $field(['kind' => 'link', 'value' => 'Site', 'href' => 'data:text/html,x']));
        self::assertSame(['key' => 'site', 'label' => 'Site', 'kind' => 'link', 'value' => 'https://a.example'], $field(['kind' => 'link', 'value' => 'https://a.example']));

        // With no address of its own, a client may open the value.
        foreach (['', ' ', null] as $none) {
            self::assertSame(['key' => 'site', 'label' => 'Site', 'kind' => 'text', 'value' => 'javascript:x'], $field(['kind' => 'link', 'value' => 'javascript:x', 'href' => $none]));
        }

        // With one, the value is only the text, and "Data: " begins many texts in Portuguese.
        $event = ['kind' => 'link', 'value' => 'Data: 3 de maio', 'href' => '/events/1'];
        self::assertSame(['key' => 'site', 'label' => 'Site', ...$event], $field($event));
    }

    #[Test]
    public function testTheCellThatTheLibraryAddsDoesNotTakeTheNameOfACellOfTheRecord(): void
    {
        $rows = [['id' => 1, 'site' => 'javascript:x', 'rowAddress1' => 'kept']];
        $table = BlockBuilder::denseTable('t', [['key' => 'id', 'label' => 'Id', 'href' => '{site}']], $rows);

        self::assertSame('{rowAddress2}', $table->data['columns'][0]['href']);
        self::assertSame('kept', $table->data['rows'][0]['rowAddress1']);
        self::assertSame('', $table->data['rows'][0]['rowAddress2']);
    }

    #[Test]
    public function testAFormShowsWhatAPersonTypedSoItCanBeCorrected(): void
    {
        $form = BlockBuilder::formPanel('f', '/save', values: ['url' => 'javascript:x']);

        self::assertSame('javascript:x', $form->data['values']['url']);
    }

    #[Test]
    public function testATableInsideTabsFollowsTheSameRule(): void
    {
        $table = BlockBuilder::denseTable('t', [['key' => 'url', 'label' => 'Site', 'href' => '{url}']], [['url' => 'javascript:x']]);
        $page = PageBuilder::page('p')->region('content', [BlockBuilder::tabs('v', [new Tab('a', 'A', [$table])])])->build();

        self::assertSame([], array_values(array_filter(self::addressesAClientOpens(json_decode((string) json_encode($page), true)), UrlSchemeGuard::isUnsafe(...))));
    }

    #[Test]
    public function testAValueThatIsNotAnAddressIsNotRead(): void
    {
        $text = 'javascript: the good parts';

        self::assertNotNull(BlockBuilder::denseTable('t', [['key' => 'title', 'label' => 'Title', 'href' => '/books/{title}']], [['title' => $text]]));
        self::assertNotNull(BlockBuilder::denseTable('t', [['key' => 'title', 'label' => 'Title']], [['title' => $text, 'site' => null]], ['rowHref' => '{site}']));
        self::assertNotNull(BlockBuilder::denseTable('t', [['key' => 'value', 'label' => 'Value']], [['kind' => 'link', 'value' => 'Data: 3 de maio']]));
        self::assertNotNull(BlockBuilder::denseTable('t', [['key' => 'title', 'label' => 'Title']], [['title' => $text, 'id' => 7]], ['rowHref' => '{id}{title}']));
        self::assertNotNull(BlockBuilder::denseTable('t', [['key' => 'title', 'label' => 'Title']], [['title' => ['text' => $text]]], ['rowHref' => '{title}']));
        self::assertNotNull(BlockBuilder::detailPanel('d', [['id' => 's', 'title' => 'S', 'fields' => [
            ['key' => 'title', 'label' => 'Title', 'value' => $text],
            ['key' => 'book', 'label' => 'Book', 'kind' => 'link', 'href' => '/books/1', 'value' => $text],
        ]]]));
    }

    #[Test]
    public function testTheDescriptorGuardNamesTheOffendingPath(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('dense_table block data.columns[0].href must not use the javascript scheme.');

        BlockBuilder::denseTable('d', [['key' => 'a', 'label' => 'A', 'href' => ' JaVaScRiPt:x']]);
    }

    #[Test]
    public function testAHelpWithoutALinkIsStillAccepted(): void
    {
        self::assertSame('T', PageBuilder::page('p')->help('T', 'B')->toProps()['help']['title']);
    }

    #[Test]
    public function testAnUnsafeHelpLinkFailsInHelpNotAtBuild(): void
    {
        $builder = PageBuilder::page('p');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('PageBuilder help learnMore');

        $builder->help('T', 'B', 'javascript:alert(1)');
    }

    #[Test]
    public function testAFieldWithRowsThatIsNotATableIsLeftAlone(): void
    {
        $field = ['kind' => 'field', 'key' => 'a', 'component' => 'textarea', 'props' => ['label' => 'A', 'rows' => 6]];

        self::assertSame(6, (new BlockDescriptor('form_panel', 'f', ['action' => '/s', 'schema' => [$field]]))->data['schema'][0]['props']['rows']);
        self::assertSame(5, (new BlockDescriptor('custom', 'c', ['rows' => 5]))->data['rows']);
    }

    #[Test]
    public function testARowKeepsItsNumericKeys(): void
    {
        $table = BlockBuilder::denseTable('t', [['key' => '12', 'label' => 'City'], ['key' => '15', 'label' => 'Site', 'href' => '{15}']], [
            ['12' => 'Recife', '15' => 'https://a.example'],
            ['12' => 'Olinda', '15' => 'javascript:x'],
        ]);

        self::assertSame(['12' => 'Recife', '15' => 'https://a.example', 'rowAddress1' => 'https://a.example'], $table->data['rows'][0]);
        self::assertSame(['12' => 'Olinda', '15' => 'javascript:x', 'rowAddress1' => ''], $table->data['rows'][1]);
    }

    #[Test]
    public function testATableInsideTheModalOfARowKeepsItsOwnPattern(): void
    {
        $column = [['key' => 'name', 'label' => 'Name']];
        $inner = BlockBuilder::denseTable('inner', $column, [['name' => 'A', 'site' => 'https://good.example']], ['rowHref' => '{site}'], ['clientSide' => true]);
        $table = BlockBuilder::denseTable('outer', $column, [['name' => 'B', 'site' => 'javascript:x']], [
            'rowHref' => '{site}',
            'rowActions' => [new Action('open', 'Open', ActionTarget::modal([$inner]))],
        ]);
        $wire = json_decode((string) json_encode($table), true)['data'];

        self::assertSame('{rowAddress1}', $wire['rowHref']);
        self::assertStringContainsString('"rowHref":"{site}"', (string) json_encode($wire['rowActions']));
    }

    /** @param Closure(): mixed $build */
    #[Test]
    #[DataProvider('addressesOfTheAuthorUnderANameOfARecord')]
    public function testTheNameOfAKeyDoesNotMakeItARecord(Closure $build): void
    {
        $this->expectException(InvalidArgumentException::class);

        $build();
    }

    /** @return iterable<string, array{Closure(): mixed}> */
    public static function addressesOfTheAuthorUnderANameOfARecord(): iterable
    {
        $bad = [['href' => 'javascript:x']];

        yield 'rows in the meta' => [static fn (): mixed => new BlockDescriptor('custom', 'x', [], meta: ['rows' => $bad])];

        yield 'rows in the props of a field' => [static fn (): mixed => new FormFieldNode('a', FormComponent::Text, ['label' => 'A', 'rows' => $bad])];

        yield 'rows of a custom block' => [static fn (): mixed => new BlockDescriptor('custom', 'x', ['t' => (object) ['rows' => $bad]])];

        yield 'fields of another block' => [static fn (): mixed => new BlockDescriptor('action_grid', 'x', ['fields' => $bad])];

        yield 'rows that are not records' => [static fn (): mixed => new BlockDescriptor('card_grid', 'x', ['columns' => [], 'rows' => ['href' => 'javascript:x']])];

        yield 'an address inside a value of a form' => [static fn (): mixed => BlockBuilder::formPanel('f', '/s', values: ['file' => ['url' => 'javascript:x']])];

        yield 'entries of a custom block' => [static fn (): mixed => new BlockDescriptor('custom', 'x', ['entries' => $bad])];
    }

    #[Test]
    public function testARecordGivenAsAnObjectFollowsTheSameRule(): void
    {
        $row = static fn (string $name, string $site): object => new readonly class($name, $site) {
            public function __construct(public string $name, public string $site) {}
        };
        $text = new class implements JsonSerializable {
            public function jsonSerialize(): string
            {
                return 'javascript:x';
            }
        };
        $table = BlockBuilder::denseTable('t', [['key' => 'name', 'label' => 'Name']], [
            $row('A', 'https://a.example'),
            $row('B', 'javascript:x'),
            new ArrayObject(['name' => 'C', 'site' => 'https://c.example']),
            new ArrayIterator(['name' => 'E', 'site' => 'https://e.example']),
            ['name' => 'D', 'site' => $text, 'links' => [['icon' => 'x', 'label' => 'L', 'href' => $text]]],
        ], ['rowHref' => '{site}']);

        self::assertSame(['A', 'B', 'C', 'E', 'D'], array_column($table->data['rows'], 'name'));
        self::assertSame(['https://a.example', '', 'https://c.example', 'https://e.example', ''], array_column($table->data['rows'], 'rowAddress1'));
        self::assertNull($table->data['rows'][4]['links'][0]['href']);

        $panel = BlockBuilder::detailPanel('d', [(object) ['id' => 's', 'title' => 'S', 'fields' => [(object) ['key' => 'a', 'label' => 'A', 'kind' => 'link', 'value' => $text]]]]);
        self::assertSame('text', $panel->data['sections'][0]['fields'][0]['kind']);

        $entry = ['id' => '1', 'actor' => 'Ada', 'action' => 'opened', 'icon' => 'x', 'tone' => 'info', 'timestamp' => 1];
        $timeline = BlockBuilder::activityTimeline('a', [(object) ['label' => 'Today', 'entries' => [(object) [...$entry, 'actorHref' => 'javascript:x']]]]);
        self::assertSame($entry, $timeline->data['groups'][0]['entries'][0]);
    }

    #[Test]
    public function testATableWhoseTextIsAnAddressMayGoInsideAnotherBlock(): void
    {
        $table = BlockBuilder::denseTable('t', [['key' => 'siteUrl', 'label' => 'Site']], [['siteUrl' => 'javascript:x']]);

        self::assertNotNull(BlockBuilder::tabs('v', [new Tab('a', 'A', [$table])]));
        self::assertNotNull(new BlockDescriptor('custom', 'c', ['inside' => $table->jsonSerialize()]));
    }

    /**
     * Every address of a payload as a client opens it: the patterns filled by
     * each row, the addresses inside a cell, and the value of a link field.
     *
     * @param array<array-key, mixed> $node
     * @param list<array<mixed>>      $rows
     *
     * @return list<string>
     */
    private static function addressesAClientOpens(array $node, array $rows = []): array
    {
        $rows = $node['rows'] ?? $rows;
        $shown = array_column($node['columns'] ?? [], 'key');
        $found = ($node['kind'] ?? null) === 'link' && trim($node['href'] ?? '') === '' && is_string($node['value'] ?? null) ? [$node['value']] : [];

        foreach ($node as $key => $value) {
            if ($key === 'rows') {
                foreach ($value as $row) {
                    $found = [...$found, ...self::addressesAClientOpens(array_diff_key($row, array_flip($shown)))];
                    $found = [...$found, ...self::addressesAClientOpens(array_filter($row, is_array(...)))];
                }
            } elseif (is_array($value)) {
                $found = [...$found, ...self::addressesAClientOpens($value, $rows)];
            } elseif (is_string($key) && is_string($value) && UrlSchemeGuard::isUrlKey($key)) {
                $found = [...$found, $value, ...array_map(static fn (array $row): string => self::fill($value, $row), $rows)];
            }
        }

        return $found;
    }

    /** @param array<string, mixed> $row */
    private static function fill(string $pattern, array $row): string
    {
        return (string) preg_replace_callback('/\{(\w+)\}/', static fn (array $match): string => implode(',', (array) ($row[$match[1]] ?? '')), $pattern);
    }
}
