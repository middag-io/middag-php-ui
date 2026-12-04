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

use Closure;
use InvalidArgumentException;
use Middag\Ui\Action\ActionTarget;
use Middag\Ui\Block\BlockBuilder;
use Middag\Ui\Block\BlockDescriptor;
use Middag\Ui\EditablePanel\EditablePanelDescriptor;
use Middag\Ui\Form\FormFieldNode;
use Middag\Ui\Inspector\InspectorDescriptor;
use Middag\Ui\Page\PageBuilder;
use Middag\Ui\Region\PollConfig;
use Middag\Ui\Region\RegionBuilder;
use Middag\Ui\Shared\Enum\FormComponent;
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
    public function testAcceptsASafeUrlEverywhereItCanReachTheWire(Closure $build): void
    {
        foreach (self::safeUrls() as [$url]) {
            self::assertNotNull($build($url));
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
        $groups = static fn (string $key, string $url): array => [['label' => 'Today', 'entries' => [['id' => '1', $key => $url]]]];

        foreach (['BlockBuilder', 'RegionBuilder'] as $via) {
            $region = static fn (): RegionBuilder => new RegionBuilder();

            yield $via . ' activityTimeline actorHref' => [static fn (string $url): mixed => $via === 'BlockBuilder'
                ? BlockBuilder::activityTimeline('t', $groups('actorHref', $url))
                : $region()->activityTimeline('t', $groups('actorHref', $url))];

            yield $via . ' activityTimeline markReadHref' => [static fn (string $url): mixed => $via === 'BlockBuilder'
                ? BlockBuilder::activityTimeline('t', $groups('markReadHref', $url))
                : $region()->activityTimeline('t', $groups('markReadHref', $url))];

            yield $via . ' statusStrip item href' => [static fn (string $url): mixed => $via === 'BlockBuilder'
                ? BlockBuilder::statusStrip('s', [['key' => 'a', 'label' => 'A', 'href' => $url]])
                : $region()->statusStrip('s', [['key' => 'a', 'label' => 'A', 'href' => $url]])];

            yield $via . ' cardGrid editHref' => [static fn (string $url): mixed => $via === 'BlockBuilder'
                ? BlockBuilder::cardGrid('c', [], [], null, ['editHref' => $url])
                : $region()->cardGrid('c', [], [], null, ['editHref' => $url])];

            yield $via . ' denseTable column href' => [static fn (string $url): mixed => $via === 'BlockBuilder'
                ? BlockBuilder::denseTable('d', [['key' => 'a', 'label' => 'A', 'href' => $url]])
                : $region()->denseTable('d', [['key' => 'a', 'label' => 'A', 'href' => $url]])];

            yield $via . ' denseTable rowHref' => [static fn (string $url): mixed => $via === 'BlockBuilder'
                ? BlockBuilder::denseTable('d', [], [], ['rowHref' => $url])
                : $region()->denseTable('d', [], [], ['rowHref' => $url])];

            yield $via . ' denseTable meta' => [static fn (string $url): mixed => $via === 'BlockBuilder'
                ? BlockBuilder::denseTable('d', [], [], [], ['refreshUrl' => $url])
                : $region()->denseTable('d', [], [], [], ['refreshUrl' => $url])];

            yield $via . ' detailPanel field href' => [static fn (string $url): mixed => $via === 'BlockBuilder'
                ? BlockBuilder::detailPanel('p', [['title' => 'S', 'fields' => [['key' => 'a', 'label' => 'A', 'value' => 'v', 'href' => $url]]]])
                : $region()->detailPanel('p', [['title' => 'S', 'fields' => [['key' => 'a', 'label' => 'A', 'value' => 'v', 'href' => $url]]]])];

            yield $via . ' formPanel action' => [static fn (string $url): mixed => $via === 'BlockBuilder'
                ? BlockBuilder::formPanel('f', $url)
                : $region()->formPanel('f', $url)];

            yield $via . ' formPanel cancelHref' => [static fn (string $url): mixed => $via === 'BlockBuilder'
                ? BlockBuilder::formPanel('f', '/save', 'POST', [], [], null, ['meta' => ['cancelHref' => $url]])
                : $region()->formPanel('f', '/save', 'POST', [], [], null, ['meta' => ['cancelHref' => $url]])];

            yield $via . ' formPanel field autocompleteHref' => [static fn (string $url): mixed => $via === 'BlockBuilder'
                ? BlockBuilder::formPanel('f', '/save', 'POST', [new FormFieldNode('o', FormComponent::EntityPicker, ['autocompleteHref' => $url])])
                : $region()->formPanel('f', '/save', 'POST', [new FormFieldNode('o', FormComponent::EntityPicker, ['autocompleteHref' => $url])])];
        }

        yield 'RegionBuilder block lottieUrl' => [static fn (string $url): mixed => (new RegionBuilder())->block('empty_state', 'e', ['lottieUrl' => $url])];

        yield 'BlockDescriptor empty_state lottieUrl' => [static fn (string $url): mixed => new BlockDescriptor('empty_state', 'e', ['lottieUrl' => $url])];

        yield 'cardGrid href in a card row' => [static fn (string $url): mixed => BlockBuilder::cardGrid('c', [], [['title' => 'T', 'editHref' => $url]])];

        yield 'denseTable endpoint in a table row' => [static fn (string $url): mixed => BlockBuilder::denseTable('d', [], [['id' => 1, 'toggleEndpoint' => $url]])];

        yield 'link_group href in a table row' => [static fn (string $url): mixed => BlockBuilder::denseTable('d', [], [['links' => [['icon' => 'x', 'href' => $url, 'label' => 'L']]]])];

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

        yield 'FormFieldNode autocompleteHref' => [static fn (string $url): mixed => new FormFieldNode('o', FormComponent::EntityPicker, ['autocompleteHref' => $url])];

        yield 'PageBuilder inspector endpoint' => [static fn (string $url): mixed => PageBuilder::page('p')->inspector($url)];

        yield 'PageBuilder editablePanel endpoint' => [static fn (string $url): mixed => PageBuilder::page('p')->editablePanel($url)];

        yield 'PageBuilder editablePanel submitEndpoint' => [static fn (string $url): mixed => PageBuilder::page('p')->editablePanel('/e', $url)];

        yield 'PageBuilder help learnMore' => [static fn (string $url): mixed => PageBuilder::page('p')->help('T', 'B', $url)];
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
}
