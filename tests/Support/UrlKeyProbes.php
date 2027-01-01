<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2027 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Tests\Support;

use Closure;
use Middag\Ui\Action\ActionResult;
use Middag\Ui\Action\ActionTarget;
use Middag\Ui\Block\BlockBuilder;
use Middag\Ui\Block\BlockDescriptor;
use Middag\Ui\EditablePanel\EditablePanelDescriptor;
use Middag\Ui\Form\FileValue;
use Middag\Ui\Form\FormFieldNode;
use Middag\Ui\Inspector\InspectorDescriptor;
use Middag\Ui\Navigation\Breadcrumb;
use Middag\Ui\Navigation\NavigationNode;
use Middag\Ui\Page\PageBuilder;
use Middag\Ui\Region\PollConfig;
use Middag\Ui\Shared\Enum\FormComponent;
use Middag\Ui\Shared\ValueObject\Identity;
use Middag\Ui\Shared\ValueObject\SharedAuth;

/**
 * For every URL key of the published schema, the way to put a URL into it
 * through the public surface. The architecture test sends an unsafe URL through
 * each probe and requires an `InvalidArgumentException`, or, for the keys of
 * {@see self::FROM_A_RECORD}, that the address is not on the wire. It fails when the
 * schema has a URL key that has no probe here.
 *
 * Keys are `Def.path.to.property`, as {@see UrlKeyScan::keys()} reports them.
 *
 * @internal
 */
final class UrlKeyProbes
{
    /**
     * The keys that a record fills: an unsafe address there leaves the wire,
     * and the block is built, because one record must not close the page.
     */
    public const array FROM_A_RECORD = [
        'ActivityTimelineEntry.actorHref',
        'ActivityTimelineEntry.markReadHref',
        'DetailPanelFieldDef.href',
        'LinkGroupItem.href',
        'LinkStatusItem.href',
    ];

    private function __construct() {}

    /**
     * @return array<string, Closure(string): mixed>
     */
    public static function all(): array
    {
        $entry = static fn (string $key): Closure => static fn (string $url): BlockDescriptor => BlockBuilder::activityTimeline('k', [['label' => 'Today', 'entries' => [['id' => '1', 'actor' => 'Ada', 'action' => 'opened', 'icon' => 'x', 'tone' => 'info', 'timestamp' => 1, $key => $url]]]]);

        return [
            'ActionResult.redirect' => static fn (string $url): ActionResult => new ActionResult(redirect: $url),
            'FormPanelBlockData.action' => static fn (string $url): BlockDescriptor => new BlockDescriptor('form_panel', 'k', ['action' => $url, 'method' => 'POST']),
            'PageContract.help.learnMore' => static fn (string $url): PageBuilder => PageBuilder::page('p')->help('T', 'B', $url),
            'PageProps.help.learnMore' => static fn (string $url): PageBuilder => PageBuilder::page('p')->help('T', 'B', $url),
            'ActionTarget.endpoint' => static fn (string $url): ActionTarget => ActionTarget::request($url),
            'ActionTarget.href' => static fn (string $url): ActionTarget => ActionTarget::link($url),
            // A panel target carries submitEndpoint only with its own endpoint
            // (UI-006), so the probe passes both.
            'ActionTarget.submitEndpoint' => static fn (string $url): ActionTarget => ActionTarget::panel(endpoint: '/tasks/new', submitEndpoint: $url),
            'ActivityTimelineBlockData.loadMoreHref' => static fn (string $url): BlockDescriptor => BlockBuilder::activityTimeline('k', [], true, $url),
            'ActivityTimelineEntry.actorHref' => $entry('actorHref'),
            'ActivityTimelineEntry.markReadHref' => $entry('markReadHref'),
            'Breadcrumb.href' => static fn (string $url): Breadcrumb => new Breadcrumb('Home', $url),
            'CardGridBlockData.editHref' => static fn (string $url): BlockDescriptor => BlockBuilder::cardGrid('k', [], [], null, ['editHref' => $url]),
            'DenseTableBlockData.rowHref' => static fn (string $url): BlockDescriptor => BlockBuilder::denseTable('k', [], [], ['rowHref' => $url]),
            'DenseTableColumnDef.href' => static fn (string $url): BlockDescriptor => BlockBuilder::denseTable('k', [['key' => 'a', 'label' => 'A', 'href' => $url]]),
            'DetailPanelFieldDef.href' => static fn (string $url): BlockDescriptor => BlockBuilder::detailPanel('k', [['id' => 's', 'title' => 'S', 'fields' => [['key' => 'a', 'label' => 'A', 'value' => 'v', 'href' => $url]]]]),
            'EditablePanelDescriptor.endpoint' => static fn (string $url): EditablePanelDescriptor => new EditablePanelDescriptor($url),
            'EditablePanelDescriptor.submitEndpoint' => static fn (string $url): EditablePanelDescriptor => new EditablePanelDescriptor('/e', $url),
            'EmptyStateBlockData.cta.href' => static fn (string $url): BlockDescriptor => BlockBuilder::emptyState('k', cta: 'Go', ctaHref: $url),
            'EmptyStateBlockData.ctaSecondary.href' => static fn (string $url): BlockDescriptor => BlockBuilder::emptyState('k', ctaSecondary: ['label' => 'More', 'href' => $url]),
            'EmptyStateBlockData.lottieUrl' => static fn (string $url): BlockDescriptor => new BlockDescriptor('empty_state', 'k', ['lottieUrl' => $url]),
            'EmptyStateDef.cta.href' => static fn (string $url): BlockDescriptor => BlockBuilder::cardGrid('k', [], [], null, ['emptyState' => ['cta' => ['label' => 'Go', 'href' => $url]]]),
            'FileValue.url' => static fn (string $url): FileValue => new FileValue($url),
            'FormFieldNode.props.autocompleteHref' => static fn (string $url): FormFieldNode => new FormFieldNode('owner', FormComponent::EntityPicker, ['label' => 'Owner', 'autocompleteHref' => $url]),
            'FormPanelBlockData.meta.cancelHref' => static fn (string $url): BlockDescriptor => BlockBuilder::formPanel('k', '/save', 'POST', [], [], null, ['meta' => ['validation' => 'both', 'cancelHref' => $url]]),
            'Identity.avatarUrl' => static fn (string $url): Identity => new Identity('1', 'Ana', null, $url),
            'InspectorDescriptor.endpoint' => static fn (string $url): InspectorDescriptor => new InspectorDescriptor($url),
            'LinkGroupItem.href' => static fn (string $url): BlockDescriptor => BlockBuilder::denseTable('k', [], [['links' => [['icon' => 'x', 'href' => $url, 'label' => 'L']]]]),
            'LinkStatusItem.href' => static fn (string $url): BlockDescriptor => BlockBuilder::denseTable('k', [], [['products' => [['label' => 'L', 'href' => $url]]]]),
            'LinkListItem.href' => static fn (string $url): BlockDescriptor => BlockBuilder::linkList('k', [['label' => 'L', 'href' => $url]]),
            'MetricCardBlockData.href' => static fn (string $url): BlockDescriptor => BlockBuilder::metricCard('k', 1, 'M', href: $url),
            'NavigationNode.href' => static fn (string $url): NavigationNode => new NavigationNode('n', 'N', null, $url),
            'PollConfig.endpoint' => static fn (string $url): PollConfig => new PollConfig($url, 1000),
            'SharedAuth.avatarUrl' => static fn (string $url): SharedAuth => new SharedAuth(new Identity('1', 'Ana', null, $url)),
            'SharedAuth.logoutUrl' => static fn (string $url): SharedAuth => new SharedAuth(new Identity('1', 'Ana'), [], $url),
            'StatusStripItem.href' => static fn (string $url): BlockDescriptor => BlockBuilder::statusStrip('k', [['key' => 'a', 'label' => 'A', 'value' => '1', 'tone' => 'info', 'href' => $url]]),
        ];
    }
}
