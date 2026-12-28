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

use Middag\Ui\Action\Action;
use Middag\Ui\Action\ActionTarget;
use Middag\Ui\Action\ConditionalAction;
use Middag\Ui\Block\BlockBuilder;
use Middag\Ui\Block\BlockDescriptor;
use Middag\Ui\Block\CardGridBlockData;
use Middag\Ui\Block\CardGridColumnDef;
use Middag\Ui\Block\ChartSeries;
use Middag\Ui\Block\EmptyStateDef;
use Middag\Ui\Block\FormPanelBlockData;
use Middag\Ui\Block\LinkStatusItem;
use Middag\Ui\Form\FormErrors;
use Middag\Ui\Form\FormFieldNode;
use Middag\Ui\Form\FormStep;
use Middag\Ui\Page\Tab;
use Middag\Ui\Schema\SchemaRegistry;
use Middag\Ui\Shared\Enum\CardGridVariant;
use Middag\Ui\Shared\Enum\ChartType;
use Middag\Ui\Shared\Enum\FormComponent;
use Middag\Ui\Shared\Enum\Tone;
use Middag\Ui\Tests\Support\ValidatesAgainstSchema;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionClassConstant;

/**
 * The schema-only block data shapes accept what the builders emit and reject
 * a payload that breaks their required keys or closed vocabularies.
 *
 * @internal
 */
#[CoversClass(CardGridBlockData::class)]
#[CoversClass(CardGridColumnDef::class)]
#[CoversClass(CardGridVariant::class)]
#[CoversClass(EmptyStateDef::class)]
#[CoversClass(ConditionalAction::class)]
#[CoversClass(FormPanelBlockData::class)]
#[CoversClass(LinkStatusItem::class)]
#[CoversClass(BlockDescriptor::class)]
final class BlockDataSchemaTest extends TestCase
{
    use ValidatesAgainstSchema;

    #[Test]
    public function cardGridAcceptsWhatTheBuilderEmits(): void
    {
        $block = BlockBuilder::cardGrid(
            'grid',
            [['key' => 'name', 'label' => 'Name'], ['key' => 'status', 'label' => 'Status', 'kind' => 'status']],
            [['id' => 1, 'name' => 'A', 'status' => 'active']],
            CardGridVariant::Default->value,
            [
                'emptyState' => ['icon' => 'box', 'title' => 'Nothing yet', 'cta' => ['label' => 'Create', 'href' => '/new']],
                'editHref' => '/items/{id}/edit',
                'rowActions' => [new Action('delete', 'Delete', ActionTarget::link('/items/{id}/delete'))],
            ],
        );

        self::assertValidAgainst('CardGridBlockData', $block->jsonSerialize()['data']);
    }

    #[Test]
    public function cardGridRejectsMissingColumnsAndUnknownKeys(): void
    {
        self::assertInvalidAgainst('CardGridBlockData', ['rows' => []]);
        self::assertInvalidAgainst('CardGridBlockData', ['columns' => [], 'rows' => [], 'unknown' => true]);
        self::assertInvalidAgainst('CardGridColumnDef', ['key' => 'a', 'label' => 'A', 'kind' => 'chart']);
        self::assertInvalidAgainst('CardGridColumnDef', ['key' => 'a']);
    }

    #[Test]
    public function cardGridVariantListsTheKnownValues(): void
    {
        self::assertSame(['type' => 'string', 'enum' => ['default']], CardGridVariant::jsonSchema());
    }

    #[Test]
    public function cardGridVariantTakesTheEnumValueOrAnyOtherString(): void
    {
        foreach (['default', 'store', 'connector', 'my-product-card'] as $variant) {
            self::assertValidAgainst('CardGridBlockData', ['columns' => [], 'rows' => [], 'variant' => $variant]);
        }

        self::assertInvalidAgainst('CardGridBlockData', ['columns' => [], 'rows' => [], 'variant' => 1]);
    }

    #[Test]
    public function emptyStateDefNeedsLabelAndHrefOnItsCta(): void
    {
        self::assertValidAgainst('EmptyStateDef', ['description' => 'Nothing here']);
        self::assertInvalidAgainst('EmptyStateDef', ['cta' => ['label' => 'Go']]);
    }

    #[Test]
    public function conditionalActionExtendsActionWithRowConditions(): void
    {
        $action = (new Action('archive', 'Archive', ActionTarget::link('/archive/{id}')))->jsonSerialize();

        self::assertValidAgainst('ConditionalAction', $action);
        self::assertValidAgainst('ConditionalAction', [
            ...$action,
            'variant' => 'icon',
            'visibleWhen' => ['field' => 'status', 'operator' => 'equals', 'value' => 'active'],
            'disabledWhen' => ['field' => 'locked', 'operator' => 'in', 'value' => ['1']],
            'loadingWhen' => ['field' => 'busy', 'operator' => 'equals', 'value' => '1'],
            'disabledReasonField' => 'locked_reason',
        ]);
        self::assertInvalidAgainst('ConditionalAction', [...$action, 'variant' => 'menu']);
        self::assertInvalidAgainst('ConditionalAction', [...$action, 'extra' => true]);
    }

    #[Test]
    public function formPanelAcceptsWhatTheBuilderEmits(): void
    {
        $nodes = [new FormFieldNode('name', FormComponent::Text, ['label' => 'Name'])];
        $steps = [new FormStep(id: 's1', label: 'Step 1', fields: ['name'])];

        foreach (['POST', 'put', 'Patch'] as $method) {
            self::assertValidAgainst('FormPanelBlockData', BlockBuilder::formPanel('f', '/save', $method, $nodes, ['name' => 'Ada'])->jsonSerialize()['data']);
        }

        self::assertValidAgainst('FormPanelBlockData', BlockBuilder::formPanel('f', '/save')->jsonSerialize()['data']);
        self::assertValidAgainst('FormPanelBlockData', BlockBuilder::formPanel(
            'f',
            '/save',
            'PUT',
            $nodes,
            ['name' => 'Ada'],
            $steps,
            ['errors' => new FormErrors(['name' => 'Too short']), 'meta' => ['validation' => 'server', 'multiStep' => true, 'cancelHref' => '/back']],
        )->jsonSerialize()['data']);
    }

    #[Test]
    public function formPanelAcceptsEmptyErrorsSerializedAsAList(): void
    {
        // PHP encodes an empty array as `[]`, so a producer that passes no
        // errors as a plain array sends a list, as it may for `values`.
        $data = BlockBuilder::formPanel('f', '/save')->jsonSerialize()['data'];

        self::assertValidAgainst('FormPanelBlockData', [...$data, 'errors' => []]);
        self::assertInvalidAgainst('FormPanelBlockData', [...$data, 'errors' => ['Too short']]);
    }

    #[Test]
    public function formPanelRejectsABrokenPayload(): void
    {
        $data = BlockBuilder::formPanel('f', '/save')->jsonSerialize()['data'];

        self::assertInvalidAgainst('FormPanelBlockData', [...$data, 'method' => 'get']);
        self::assertInvalidAgainst('FormPanelBlockData', [...$data, 'method' => 'PUT']);
        self::assertInvalidAgainst('FormPanelBlockData', [...$data, 'schema' => [['name' => 'a']]]);
        self::assertInvalidAgainst('FormPanelBlockData', [...$data, 'steps' => [['id' => 's']]]);
        self::assertInvalidAgainst('FormPanelBlockData', [...$data, 'unknown' => true]);
        self::assertInvalidAgainst('FormPanelBlockData', ['action' => '/save']);
    }

    #[Test]
    public function blockDescriptorValidatesDataByBlockType(): void
    {
        foreach ((new ReflectionClassConstant(BlockDescriptor::class, 'PAYLOAD_DEFS'))->getValue() as $type => $def) {
            self::assertArrayHasKey($def, SchemaRegistry::defs(), $type);
        }

        $metric = BlockBuilder::metricCard('m', 42, 'Open')->jsonSerialize();

        self::assertValidAgainst('BlockDescriptor', $metric);
        self::assertInvalidAgainst('BlockDescriptor', [...$metric, 'data' => ['value' => 42]]);
        self::assertInvalidAgainst('BlockDescriptor', [...$metric, 'data' => []]);
        self::assertInvalidAgainst('BlockDescriptor', [...$metric, 'type' => 'form_panel']);
        self::assertValidAgainst('BlockDescriptor', BlockBuilder::formPanel('f', '/save')->jsonSerialize());
        self::assertInvalidAgainst('BlockDescriptor', [...BlockBuilder::formPanel('f', '/save')->jsonSerialize(), 'data' => ['action' => '/save', 'method' => 'get']]);
    }

    #[Test]
    public function aBlockTypeWithoutATypedPayloadKeepsOpenData(): void
    {
        self::assertValidAgainst('BlockDescriptor', ['type' => 'vendor_widget', 'key' => 'w', 'data' => ['anything' => [1, 2]]]);
        self::assertValidAgainst('BlockDescriptor', ['type' => 'vendor_widget', 'key' => 'w', 'data' => []]);
        self::assertInvalidAgainst('BlockDescriptor', ['type' => 'vendor_widget', 'key' => 'w', 'data' => 'text']);
    }

    #[Test]
    public function metricCardCarriesDeltaDirection(): void
    {
        $data = BlockBuilder::metricCard('m', 42, 'Open', '+3', deltaDirection: 'positive')->jsonSerialize()['data'];

        self::assertSame('positive', $data['deltaDirection']);
        self::assertValidAgainst('MetricCardBlockData', $data);
        self::assertArrayNotHasKey('deltaDirection', BlockBuilder::metricCard('m', 1, 'A')->jsonSerialize()['data']);
        self::assertInvalidAgainst('MetricCardBlockData', ['value' => 1, 'label' => 'A', 'deltaDirection' => 'up']);
    }

    #[Test]
    public function emptyStateCarriesCtaSecondary(): void
    {
        $data = BlockBuilder::emptyState('e', 'no_results', 'Nothing found', 'Reset', ctaHref: '/reset', ctaSecondary: ['label' => 'Docs', 'href' => '/docs'])->jsonSerialize()['data'];

        self::assertSame(['label' => 'Docs', 'href' => '/docs'], $data['ctaSecondary']);
        self::assertValidAgainst('EmptyStateBlockData', $data);
        self::assertArrayNotHasKey('ctaSecondary', BlockBuilder::emptyState('e', description: 'x')->jsonSerialize()['data']);
        self::assertInvalidAgainst('EmptyStateBlockData', ['description' => 'x', 'ctaSecondary' => ['label' => 'Docs']]);
    }

    #[Test]
    public function statusStripCarriesScore(): void
    {
        $items = [['key' => 'sla', 'label' => 'SLA', 'value' => '98%', 'tone' => 'success']];
        $data = BlockBuilder::statusStrip('s', $items, Tone::Success, 87)->jsonSerialize()['data'];

        self::assertSame(['items' => $items, 'tone' => 'success', 'score' => 87], $data);
        self::assertValidAgainst('StatusStripBlockData', $data);
        self::assertSame(['items' => $items], BlockBuilder::statusStrip('s', $items)->jsonSerialize()['data']);
        self::assertInvalidAgainst('StatusStripBlockData', ['items' => [['key' => 'a', 'label' => 'A', 'value' => 'v', 'tone' => 'red']]]);
        self::assertInvalidAgainst('StatusStripBlockData', ['items' => [['key' => 'a', 'label' => 'A', 'value' => 'v', 'appearance' => 'success']]]);
    }

    #[Test]
    public function statusStripToneIsTheContainerAccentFromTone(): void
    {
        $defs = SchemaRegistry::defs();

        self::assertSame(['$ref' => '#/$defs/Tone'], $defs['StatusStripBlockData']['properties']['tone']);
        self::assertArrayNotHasKey('StatusStripTone', $defs);
        self::assertValidAgainst('StatusStripBlockData', BlockBuilder::statusStrip('s', [], Tone::Info)->jsonSerialize()['data']);
        self::assertInvalidAgainst('StatusStripBlockData', ['items' => [], 'tone' => 'positive']);
    }

    #[Test]
    public function activityTimelineCarriesLimit(): void
    {
        $entry = ['id' => '1', 'actor' => 'System', 'action' => 'created', 'icon' => 'plus', 'tone' => 'info', 'timestamp' => 1700000000];
        $data = BlockBuilder::activityTimeline('a', [['label' => 'Today', 'entries' => [$entry]]], limit: 5)->jsonSerialize()['data'];

        self::assertSame(5, $data['limit']);
        self::assertValidAgainst('ActivityTimelineBlockData', $data);
        self::assertArrayNotHasKey('limit', BlockBuilder::activityTimeline('a', [])->jsonSerialize()['data']);
        self::assertInvalidAgainst('ActivityTimelineEntry', [...$entry, 'tone' => 'pink']);
        self::assertInvalidAgainst('ActivityTimelineEntry', [...$entry, 'tone' => 'destructive']);
    }

    #[Test]
    public function builderOutputValidatesForTheOtherBlocks(): void
    {
        $action = (new Action('open', 'Open', ActionTarget::link('/open')))->jsonSerialize();

        self::assertValidAgainst('DenseTableBlockData', BlockBuilder::denseTable(
            't',
            [['key' => 'name', 'label' => 'Name', 'variant' => 'status', 'statusMap' => ['Ativo' => 'success', 'Inativo' => 'neutral']]],
            [['name' => 'A']],
            ['pagination' => ['page' => 1, 'perPage' => 10, 'total' => 1, 'lastPage' => 1], 'sort' => ['column' => null, 'direction' => null],
                'filters' => ['available' => [['key' => 's', 'label' => 'S', 'type' => 'select', 'options' => [['value' => 'a', 'label' => 'A']]]], 'applied' => ['s' => 'a']],
                'rowActions' => [$action], 'bulkActions' => [$action], 'saveViewAction' => $action],
        )->jsonSerialize()['data']);
        self::assertValidAgainst('DetailPanelBlockData', BlockBuilder::detailPanel('d', [
            ['id' => 'main', 'title' => 'Main', 'fields' => [['key' => 'id', 'label' => 'Id', 'value' => 7, 'entity' => ['type' => 'user', 'id' => 7]]], 'actions' => [$action]],
        ], ['columns' => 2])->jsonSerialize()['data']);
        self::assertValidAgainst('MarkdownPanelBlockData', BlockBuilder::markdownPanel('m', '# Hi', 300)->jsonSerialize()['data']);
        self::assertValidAgainst('LinkListBlockData', BlockBuilder::linkList('l', [['label' => 'A', 'href' => null, 'trailing' => '3', 'active' => true]])->jsonSerialize()['data']);
        self::assertValidAgainst('ChartBlockData', BlockBuilder::chart('c', ChartType::Bar, [new ChartSeries('v', 'V')], 'day', [['day' => 'Mon', 'v' => 1]], ['showLegend' => true])->jsonSerialize()['data']);
        self::assertValidAgainst('TabsBlockData', BlockBuilder::tabs('t', [new Tab('a', 'A', [])], 'a')->jsonSerialize()['data']);
        self::assertValidAgainst('ActionGridBlockData', BlockBuilder::actionGrid('g', [[...$action, 'title' => 'Open', 'description' => 'Open it']], ['success' => true, 'message' => 'Done'])->jsonSerialize()['data']);
    }

    #[Test]
    public function cellValueShapesAcceptTheirDocumentedForm(): void
    {
        self::assertValidAgainst('RichStatusValue', ['label' => 'Up', 'tone' => 'success', 'icon' => 'check']);
        self::assertValidAgainst('AnnotatedValue', ['text' => 'Main', 'badge' => ['label' => 'M', 'tone' => 'success'], 'sublabel' => 'x', 'tone' => 'info']);
        self::assertValidAgainst('ProgressValue', ['value' => 3, 'max' => 10, 'label' => '30%']);
        self::assertValidAgainst('ProgressValue', ['value' => 3, 'tone' => 'warning']);
        self::assertValidAgainst('LinkGroupItem', ['icon' => 'link', 'href' => null, 'label' => 'Site']);
        self::assertValidAgainst('LinkStatusItem', ['label' => 'Course A', 'href' => '/offers/7', 'status' => ['label' => 'Configured', 'tone' => 'success']]);
        self::assertValidAgainst('LinkStatusItem', ['label' => 'SKU-1', 'href' => null, 'status' => ['label' => 'Not synced', 'tone' => 'neutral']]);
        self::assertValidAgainst('LinkStatusItem', ['label' => 'SKU-2']);
        self::assertInvalidAgainst('LinkStatusItem', ['href' => '/offers/7']);
        self::assertInvalidAgainst('LinkStatusItem', ['label' => 'Course A', 'status' => 'Configured']);
        self::assertValidAgainst('EntityRef', ['type' => 'user', 'id' => 'userId']);
        self::assertInvalidAgainst('RichStatusValue', ['label' => 'Up']);
        self::assertInvalidAgainst('AnnotatedValue', ['text' => 'Main', 'badge' => ['label' => 'M', 'color' => '#000']]);
        self::assertInvalidAgainst('DenseTableSort', ['column' => 'a', 'direction' => 'up']);
        self::assertInvalidAgainst('ActionGridItem', ['id' => 'a', 'label' => 'A', 'target' => ['kind' => 'link', 'href' => '/a'], 'intent' => 'primary']);
    }

    #[Test]
    public function emptyStateValidatesWithOnlyTheBuilderDefaults(): void
    {
        $data = BlockBuilder::emptyState('e')->jsonSerialize()['data'];

        self::assertSame(['variant' => 'first_use'], $data);
        self::assertValidAgainst('EmptyStateBlockData', $data);
    }

    #[Test]
    public function emptyPhpMapsSerializedAsListsAreAccepted(): void
    {
        $columns = [['key' => 'a', 'label' => 'A', 'statusMap' => [], 'formatOptions' => [], 'options' => []]];

        self::assertValidAgainst('DenseTableBlockData', ['columns' => $columns, 'rows' => [[]], 'filters' => []]);
        self::assertValidAgainst('DenseTableBlockData', ['columns' => $columns, 'rows' => [], 'filters' => ['available' => [], 'applied' => []]]);
        self::assertValidAgainst('CardGridBlockData', ['columns' => [], 'rows' => [[]]]);
        self::assertValidAgainst('ChartBlockData', ['chartType' => 'line', 'categoryKey' => 'x', 'series' => [], 'data' => [[]]]);
        self::assertInvalidAgainst('DenseTableBlockData', ['columns' => [], 'rows' => [['a']]]);
        self::assertInvalidAgainst('DenseTableBlockData', ['columns' => [], 'rows' => [], 'filters' => [['key' => 'a']]]);
    }

    #[Test]
    public function openBlockEnumsAreTopLevelStringEnums(): void
    {
        $expected = [
            'DeltaDirection' => ['positive', 'negative', 'neutral'],
            'EmptyStateVariant' => ['first_use', 'no_results', 'error', 'permission'],
            'TimestampFormat' => ['relative', 'datetime', 'date', 'time', 'iso'],
            'Tone' => ['neutral', 'info', 'success', 'warning', 'danger'],
            'ConditionalActionVariant' => ['icon', 'button'],
            'CardGridVariant' => ['default'],
        ];
        $defs = SchemaRegistry::defs();

        foreach ($expected as $name => $values) {
            self::assertSame(['type' => 'string', 'enum' => $values, 'x-enum-policy' => 'open'], $defs[$name] ?? null, $name);
        }

        self::assertInvalidAgainst('MetricCardBlockData', ['value' => 1, 'label' => 'A', 'deltaDirection' => 'sideways']);
        self::assertInvalidAgainst('EmptyStateBlockData', ['cta' => ['label' => 'Go', 'method' => 'delete']]);
        self::assertInvalidAgainst('DenseTableColumnDef', ['key' => 'a', 'label' => 'A', 'statusMap' => ['failed' => 'destructive']]);
    }
}
