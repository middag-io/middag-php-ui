<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2027 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Tests\Block;

use InvalidArgumentException;
use Middag\Ui\Action\Action;
use Middag\Ui\Action\ActionTarget;
use Middag\Ui\Block\BlockBuilder;
use Middag\Ui\Block\BlockDescriptor;
use Middag\Ui\Block\ChartSeries;
use Middag\Ui\Form\FormFieldNode;
use Middag\Ui\Form\FormStep;
use Middag\Ui\Page\Tab;
use Middag\Ui\Shared\Enum\ActionIntent;
use Middag\Ui\Shared\Enum\ChartType;
use Middag\Ui\Shared\Enum\FormComponent;
use Middag\Ui\Shared\Enum\HttpMethod;
use Middag\Ui\Shared\ValueObject\Translatable;
use Middag\Ui\Tests\Support\ProvidesUrlSchemeCases;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use TypeError;

/**
 * @internal
 */
#[CoversClass(BlockBuilder::class)]
final class BlockBuilderTest extends TestCase
{
    use ProvidesUrlSchemeCases;

    #[Test]
    public function testDenseTable(): void
    {
        $block = BlockBuilder::denseTable('t', [['key' => 'name', 'label' => 'Name']], [['name' => 'John']]);

        self::assertInstanceOf(BlockDescriptor::class, $block);

        $payload = $block->jsonSerialize();

        self::assertSame('dense_table', $payload['type']);
        self::assertSame('t', $payload['key']);
        self::assertSame([['key' => 'name', 'label' => 'Name']], $payload['data']['columns']);
        self::assertSame([['name' => 'John']], $payload['data']['rows']);
    }

    #[Test]
    public function testChartMinimal(): void
    {
        $payload = BlockBuilder::chart(
            'c',
            ChartType::Line,
            [new ChartSeries('a', 'A')],
            'month',
            [['month' => 'Jan', 'a' => 1.0], ['month' => 'Feb', 'a' => 2.0]],
        )->jsonSerialize();

        self::assertSame('chart', $payload['type']);
        self::assertSame('line', $payload['data']['chartType']);
        self::assertSame('month', $payload['data']['categoryKey']);
        // Series VOs are serialized to a pure array tree.
        self::assertSame([['key' => 'a', 'label' => 'A']], $payload['data']['series']);
        self::assertSame([['month' => 'Jan', 'a' => 1.0], ['month' => 'Feb', 'a' => 2.0]], $payload['data']['data']);
        self::assertArrayNotHasKey('options', $payload['data']);
    }

    #[Test]
    public function testChartWithOptions(): void
    {
        $payload = BlockBuilder::chart(
            'c',
            ChartType::Bar,
            [new ChartSeries('a', 'A', 'var(--chart-1)')],
            'month',
            [['month' => 'Jan', 'a' => 1.0]],
            ['stacked' => true],
        )->jsonSerialize();

        self::assertSame('bar', $payload['data']['chartType']);
        self::assertSame([['key' => 'a', 'label' => 'A', 'color' => 'var(--chart-1)']], $payload['data']['series']);
        self::assertSame(['stacked' => true], $payload['data']['options']);
    }

    #[Test]
    public function testTabs(): void
    {
        $payload = BlockBuilder::tabs('tb', [new Tab('a', 'A')])->jsonSerialize();

        self::assertSame('tabs', $payload['type']);
        self::assertSame([['id' => 'a', 'label' => 'A', 'blocks' => []]], $payload['data']['tabs']);
    }

    #[Test]
    public function testTabsSerializeNestedBlocksAndTranslatableLabelPurely(): void
    {
        $tab = new Tab('a', Translatable::of('tab_a', 'forms'), [BlockBuilder::markdownPanel('m', '# Hi')]);
        $payload = BlockBuilder::tabs('tb', [$tab])->jsonSerialize();

        $serialized = $payload['data']['tabs'][0];

        // Pure array tree: Translatable label and nested block become arrays.
        self::assertSame(['key' => 'tab_a', 'domain' => 'forms'], $serialized['label']);
        self::assertIsArray($serialized['blocks'][0]);
        self::assertSame('markdown_panel', $serialized['blocks'][0]['type']);
    }

    #[Test]
    public function testTabsOmitsDefaultTabWhenNull(): void
    {
        $block = BlockBuilder::tabs('t', [new Tab('a', 'A'), new Tab('b', 'B')]);

        self::assertSame('tabs', $block->type);
        self::assertArrayNotHasKey('defaultTab', $block->data);
    }

    #[Test]
    public function testTabsIncludesDefaultTabWhenSet(): void
    {
        $block = BlockBuilder::tabs('t', [new Tab('a', 'A')], 'a');

        self::assertSame('a', $block->data['defaultTab']);
    }

    #[Test]
    public function testFormPanelSerializesSchemaNodes(): void
    {
        $node = new FormFieldNode('a', FormComponent::Text, ['label' => 'A']);
        $payload = BlockBuilder::formPanel('f', '/submit', 'POST', [$node])->jsonSerialize();

        self::assertEquals([$node->jsonSerialize()], $payload['data']['schema']);
    }

    #[Test]
    public function testFormPanelRejectsLooseArrayNodes(): void
    {
        $this->expectException(TypeError::class);

        BlockBuilder::formPanel('f', '/submit', 'POST', [['name' => 'a']]);
    }

    #[Test]
    public function testFormPanelWithSteps(): void
    {
        $steps = [new FormStep(id: 's1', label: 'Step 1', fields: ['name'])];
        $payload = BlockBuilder::formPanel('f', '/submit', 'POST', [], [], $steps)->jsonSerialize();

        self::assertTrue($payload['data']['multiStep']);
        self::assertSame($steps, $payload['data']['steps']);
    }

    #[Test]
    public function testFormPanel(): void
    {
        $block = BlockBuilder::formPanel('f', '/submit', 'POST', [], []);

        self::assertInstanceOf(BlockDescriptor::class, $block);

        $payload = $block->jsonSerialize();

        self::assertSame('form_panel', $payload['type']);
        self::assertSame('f', $payload['key']);
        self::assertSame('/submit', $payload['data']['action']);
        // formPanel() lowercases the method for the wire: @middag-io/react's
        // FormPanelBlock matches `data.method === "post"/"put"` (lowercase).
        self::assertSame('post', $payload['data']['method']);
        self::assertArrayHasKey('schema', $payload['data']);
        self::assertArrayHasKey('values', $payload['data']);
    }

    #[Test]
    #[DataProvider('formPanelMethodProvider')]
    public function testFormPanelAcceptsPostPutAndPatchInAnyCase(string $given, string $wire): void
    {
        self::assertSame($wire, BlockBuilder::formPanel('f', '/submit', $given)->jsonSerialize()['data']['method']);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function formPanelMethodProvider(): array
    {
        return ['POST' => ['POST', 'post'], 'put' => ['put', 'put'], 'Patch' => ['Patch', 'patch']];
    }

    #[Test]
    #[DataProvider('formPanelBadMethodProvider')]
    public function testFormPanelRejectsOtherMethods(string $method): void
    {
        $this->expectException(InvalidArgumentException::class);

        BlockBuilder::formPanel('f', '/submit', $method);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function formPanelBadMethodProvider(): array
    {
        return ['GET' => ['GET'], 'delete' => ['delete'], 'empty' => ['']];
    }

    #[Test]
    public function testDetailPanel(): void
    {
        $block = BlockBuilder::detailPanel('d', [['id' => 'info', 'title' => 'Info', 'fields' => []]]);

        self::assertInstanceOf(BlockDescriptor::class, $block);

        $payload = $block->jsonSerialize();

        self::assertSame('detail_panel', $payload['type']);
        self::assertSame('d', $payload['key']);
        self::assertSame([['id' => 'info', 'title' => 'Info', 'fields' => []]], $payload['data']['sections']);
    }

    #[Test]
    public function testMetricCard(): void
    {
        $block = BlockBuilder::metricCard('m', 42, 'Users', '+5%');

        self::assertInstanceOf(BlockDescriptor::class, $block);

        $payload = $block->jsonSerialize();

        self::assertSame('metric_card', $payload['type']);
        self::assertSame('m', $payload['key']);
        self::assertSame(42, $payload['data']['value']);
        self::assertSame('Users', $payload['data']['label']);
        self::assertSame('+5%', $payload['data']['delta']);
        self::assertArrayNotHasKey('icon', $payload['data']);
        self::assertArrayNotHasKey('href', $payload['data']);
    }

    #[Test]
    public function testEmptyState(): void
    {
        $block = BlockBuilder::emptyState('e');

        self::assertInstanceOf(BlockDescriptor::class, $block);

        $payload = $block->jsonSerialize();

        self::assertSame('empty_state', $payload['type']);
        self::assertSame('e', $payload['key']);
        self::assertSame('first_use', $payload['data']['variant']);
        self::assertArrayNotHasKey('cta', $payload['data']);
        self::assertArrayNotHasKey('title', $payload);
    }

    #[Test]
    public function testEmptyStateCarriesTheTitleOnTheBlock(): void
    {
        $payload = BlockBuilder::emptyState('e', title: 'No segments yet')->jsonSerialize();

        self::assertSame('No segments yet', $payload['title']);
        self::assertArrayNotHasKey('title', $payload['data']);

        $translated = BlockBuilder::emptyState('e', title: Translatable::of('segments_empty', 'app'))->jsonSerialize();

        self::assertSame(['key' => 'segments_empty', 'domain' => 'app'], array_intersect_key((array) json_decode((string) json_encode($translated['title']), true), ['key' => 1, 'domain' => 1]));
    }

    #[Test]
    public function testEmptyStateCtaIsAnObjectWithLabelAndHref(): void
    {
        $payload = BlockBuilder::emptyState('e', cta: 'Create item', ctaHref: '/items/create')->jsonSerialize();

        self::assertSame(['label' => 'Create item', 'href' => '/items/create'], $payload['data']['cta']);
    }

    #[Test]
    public function testEmptyStateCtaWithoutHrefKeepsOnlyTheLabel(): void
    {
        $payload = BlockBuilder::emptyState('e', cta: 'Create item')->jsonSerialize();

        self::assertSame(['label' => 'Create item'], $payload['data']['cta']);
    }

    #[Test]
    public function testStatusStrip(): void
    {
        $block = BlockBuilder::statusStrip('s', [['key' => 'active', 'label' => 'Active', 'value' => '3', 'tone' => 'success']]);

        self::assertInstanceOf(BlockDescriptor::class, $block);

        $payload = $block->jsonSerialize();

        self::assertSame('status_strip', $payload['type']);
        self::assertSame('s', $payload['key']);
        self::assertSame([['key' => 'active', 'label' => 'Active', 'value' => '3', 'tone' => 'success']], $payload['data']['items']);
    }

    #[Test]
    public function testActivityTimeline(): void
    {
        $block = BlockBuilder::activityTimeline('a', [], hasMore: true, loadMoreHref: '/more');

        self::assertInstanceOf(BlockDescriptor::class, $block);

        $payload = $block->jsonSerialize();

        self::assertSame('activity_timeline', $payload['type']);
        self::assertSame('a', $payload['key']);
        self::assertArrayHasKey('groups', $payload['data']);
        // Wire keys are camelCase, consistent with the rest of the contract.
        self::assertTrue($payload['data']['hasMore']);
        self::assertSame('/more', $payload['data']['loadMoreHref']);
    }

    #[Test]
    public function testActivityTimelinePreservesEntryMarkReadAffordance(): void
    {
        // The optional per-entry mark-read pair (markReadHref/read) is loose
        // passthrough — the builder must not drop or rename it (E2.4).
        $groups = [[
            'label' => 'Today',
            'entries' => [[
                'id' => 'n1',
                'actor' => 'System',
                'action' => 'Sync completed',
                'icon' => 'plug',
                'tone' => 'success',
                'timestamp' => 1714646400,
                'markReadHref' => '/notifications/n1/read',
                'read' => false,
            ]],
        ]];

        $payload = BlockBuilder::activityTimeline('a', $groups)->jsonSerialize();
        $entry = $payload['data']['groups'][0]['entries'][0];

        self::assertSame('/notifications/n1/read', $entry['markReadHref']);
        self::assertFalse($entry['read']);
    }

    #[Test]
    public function testMarkdownPanel(): void
    {
        $block = BlockBuilder::markdownPanel('md', '# Hello', 400);

        self::assertInstanceOf(BlockDescriptor::class, $block);

        $payload = $block->jsonSerialize();

        self::assertSame('markdown_panel', $payload['type']);
        self::assertSame('md', $payload['key']);
        self::assertSame('# Hello', $payload['data']['content']);
        self::assertSame(400, $payload['data']['maxHeight']);
    }

    #[Test]
    public function testMarkdownPanelEscapesNothing(): void
    {
        $html = '<script>alert(1)</script> <b>x</b> & "q"';

        self::assertSame($html, BlockBuilder::markdownPanel('md', $html)->jsonSerialize()['data']['content']);
    }

    #[Test]
    public function testCardGrid(): void
    {
        $block = BlockBuilder::cardGrid('cg', [], []);

        self::assertInstanceOf(BlockDescriptor::class, $block);

        $payload = $block->jsonSerialize();

        self::assertSame('card_grid', $payload['type']);
        self::assertSame('cg', $payload['key']);
        self::assertArrayHasKey('columns', $payload['data']);
        self::assertArrayHasKey('rows', $payload['data']);
    }

    #[Test]
    public function testActionGrid(): void
    {
        $block = BlockBuilder::actionGrid('ag', []);

        self::assertInstanceOf(BlockDescriptor::class, $block);

        $payload = $block->jsonSerialize();

        self::assertSame('action_grid', $payload['type']);
        self::assertSame('ag', $payload['key']);
        self::assertArrayHasKey('items', $payload['data']);
    }

    #[Test]
    public function testActionGridItemIsAnActionPlusTitleAndDescription(): void
    {
        $action = new Action(id: 'reindex', label: 'Run', target: ActionTarget::request('/tools/reindex', HttpMethod::Post), intent: ActionIntent::Primary);
        $item = array_merge($action->jsonSerialize(), ['title' => 'Reindex', 'description' => 'Rebuild the search index.']);

        $payload = BlockBuilder::actionGrid('ag', [$item])->jsonSerialize();

        self::assertSame($item, $payload['data']['items'][0]);
        self::assertSame('reindex', $payload['data']['items'][0]['id']);
        self::assertSame('Run', $payload['data']['items'][0]['label']);
        self::assertArrayHasKey('target', $payload['data']['items'][0]);
    }

    #[Test]
    public function testLinkList(): void
    {
        $block = BlockBuilder::linkList('ll', [['label' => 'Link', 'href' => '/']]);

        self::assertInstanceOf(BlockDescriptor::class, $block);

        $payload = $block->jsonSerialize();

        self::assertSame('link_list', $payload['type']);
        self::assertSame('ll', $payload['key']);
        self::assertSame([['label' => 'Link', 'href' => '/']], $payload['data']['items']);
    }

    #[Test]
    #[DataProvider('unsafeUrls')]
    public function testRejectsAMetricCardHrefWithAnUnsafeScheme(string $url): void
    {
        $this->expectException(InvalidArgumentException::class);

        BlockBuilder::metricCard('m', 1, 'M', href: $url);
    }

    #[Test]
    #[DataProvider('safeUrls')]
    public function testAcceptsAMetricCardHrefWithASafeUrl(string $url): void
    {
        self::assertSame($url, BlockBuilder::metricCard('m', 1, 'M', href: $url)->jsonSerialize()['data']['href']);
    }

    #[Test]
    #[DataProvider('unsafeUrls')]
    public function testRejectsAnEmptyStateCtaHrefWithAnUnsafeScheme(string $url): void
    {
        $this->expectException(InvalidArgumentException::class);

        BlockBuilder::emptyState('e', cta: 'Go', ctaHref: $url);
    }

    #[Test]
    #[DataProvider('safeUrls')]
    public function testAcceptsAnEmptyStateCtaHrefWithASafeUrl(string $url): void
    {
        self::assertSame($url, BlockBuilder::emptyState('e', cta: 'Go', ctaHref: $url)->jsonSerialize()['data']['cta']['href']);
    }

    #[Test]
    #[DataProvider('unsafeUrls')]
    public function testRejectsAnEmptyStateSecondaryHrefWithAnUnsafeScheme(string $url): void
    {
        $this->expectException(InvalidArgumentException::class);

        BlockBuilder::emptyState('e', ctaSecondary: ['label' => 'More', 'href' => $url]);
    }

    #[Test]
    #[DataProvider('safeUrls')]
    public function testAcceptsAnEmptyStateSecondaryHrefWithASafeUrl(string $url): void
    {
        self::assertSame($url, BlockBuilder::emptyState('e', ctaSecondary: ['label' => 'More', 'href' => $url])->jsonSerialize()['data']['ctaSecondary']['href']);
    }

    #[Test]
    #[DataProvider('unsafeUrls')]
    public function testRejectsAnActivityTimelineLoadMoreHrefWithAnUnsafeScheme(string $url): void
    {
        $this->expectException(InvalidArgumentException::class);

        BlockBuilder::activityTimeline('t', [], loadMoreHref: $url);
    }

    #[Test]
    #[DataProvider('safeUrls')]
    public function testAcceptsAnActivityTimelineLoadMoreHrefWithASafeUrl(string $url): void
    {
        self::assertSame($url, BlockBuilder::activityTimeline('t', [], loadMoreHref: $url)->jsonSerialize()['data']['loadMoreHref']);
    }

    #[Test]
    #[DataProvider('unsafeUrls')]
    public function testRejectsALinkListItemHrefWithAnUnsafeScheme(string $url): void
    {
        $this->expectException(InvalidArgumentException::class);

        BlockBuilder::linkList('l', [['label' => 'Ok', 'href' => '/ok'], ['label' => 'Bad', 'href' => $url]]);
    }

    #[Test]
    #[DataProvider('safeUrls')]
    public function testAcceptsALinkListItemHrefWithASafeUrl(string $url): void
    {
        self::assertSame($url, BlockBuilder::linkList('l', [['label' => 'Ok', 'href' => $url]])->jsonSerialize()['data']['items'][0]['href']);
    }
}
