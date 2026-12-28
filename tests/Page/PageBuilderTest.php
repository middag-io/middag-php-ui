<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Tests\Page;

use InvalidArgumentException;
use Middag\Ui\Action\Action;
use Middag\Ui\Action\ActionTarget;
use Middag\Ui\Block\BlockBuilder;
use Middag\Ui\Page\PageBuilder;
use Middag\Ui\Page\PageContract;
use Middag\Ui\Shared\Enum\ActionIntent;
use Middag\Ui\Shared\Enum\HttpMethod;
use Middag\Ui\Shared\ValueObject\AllowedLinks;
use Middag\Ui\Table\CrudBuilder;
use Middag\Ui\Tests\Support\ValidatesAgainstSchema;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(PageBuilder::class)]
final class PageBuilderTest extends TestCase
{
    use ValidatesAgainstSchema;

    #[Test]
    public function testPageFactory(): void
    {
        $contract = PageBuilder::page('test')->build();

        self::assertInstanceOf(PageContract::class, $contract);
        self::assertSame('test', $contract->page->key);
    }

    #[Test]
    public function testNotifyShortcutsAttachNotifications(): void
    {
        $contract = PageBuilder::page('test')
            ->notifySuccess('Saved')
            ->notifyInfo('Heads up')
            ->notifyWarning('Careful')
            ->notifyError('Failed', 'Oops')
            ->build();

        $payload = $contract->jsonSerialize();

        self::assertCount(4, $payload['notifications']);
        self::assertSame('success', $payload['notifications'][0]['level']);
        self::assertSame('info', $payload['notifications'][1]['level']);
        self::assertSame('warning', $payload['notifications'][2]['level']);
        self::assertSame('danger', $payload['notifications'][3]['level']);
        self::assertSame('Oops', $payload['notifications'][3]['title']);
    }

    #[Test]
    public function testCrudFactory(): void
    {
        $crud = PageBuilder::crud('App\Entity\User');

        self::assertInstanceOf(CrudBuilder::class, $crud);
    }

    #[Test]
    public function testActionFactory(): void
    {
        $action = PageBuilder::action('a', 'Label', ActionTarget::link('/href'), ActionIntent::Primary);

        self::assertInstanceOf(Action::class, $action);
        self::assertSame('a', $action->id);
        self::assertSame('Label', $action->label);
        self::assertSame(ActionIntent::Primary, $action->intent);
        self::assertSame('/href', $action->target->href);
    }

    #[Test]
    public function testTitleAndSubtitle(): void
    {
        $contract = PageBuilder::page('test')
            ->title('T')
            ->subtitle('S')
            ->build();

        self::assertSame('T', $contract->page->title);
        self::assertSame('S', $contract->page->subtitle);
    }

    #[Test]
    public function testShellDefault(): void
    {
        $contract = PageBuilder::page('test')->build();

        self::assertSame('product', $contract->shell);
    }

    #[Test]
    public function testShellOverride(): void
    {
        $contract = PageBuilder::page('test')
            ->shell('immersive')
            ->build();

        self::assertSame('immersive', $contract->shell);
    }

    #[Test]
    public function testLayout(): void
    {
        $contract = PageBuilder::page('test')
            ->layout('dashboard')
            ->build();

        self::assertSame('dashboard', $contract->layout->template);
    }

    #[Test]
    public function testRegionWithArray(): void
    {
        $contract = PageBuilder::page('test')
            ->region('content', [BlockBuilder::emptyState('e')])
            ->build();

        $blocks = $contract->layout->regions['content'] ?? [];

        self::assertCount(1, $blocks);
        self::assertSame('empty_state', $blocks[0]->jsonSerialize()['type']);
    }

    #[Test]
    public function testRegionWithClosure(): void
    {
        $contract = PageBuilder::page('test')
            ->region('content', fn ($r) => $r->metricCard('m', 1, 'A'))
            ->build();

        $blocks = $contract->layout->regions['content'] ?? [];

        self::assertCount(1, $blocks);
        self::assertSame('metric_card', $blocks[0]->jsonSerialize()['type']);
    }

    #[Test]
    public function testBreadcrumbs(): void
    {
        $contract = PageBuilder::page('test')
            ->breadcrumbs(fn ($bc) => $bc->item('Home', '/')->current('Here'))
            ->build();

        self::assertCount(2, $contract->page->breadcrumbs);
    }

    #[Test]
    public function testActions(): void
    {
        $action = PageBuilder::action('a', 'Label', ActionTarget::link('/href'), ActionIntent::Primary);

        $contract = PageBuilder::page('test')
            ->actions([$action])
            ->build();

        self::assertCount(1, $contract->page->actions);
        self::assertSame('a', $contract->page->actions[0]->id);
    }

    #[Test]
    public function testBuildReturnsPageContract(): void
    {
        $contract = PageBuilder::page('test')->build();

        self::assertInstanceOf(PageContract::class, $contract);
    }

    #[Test]
    public function testToPropsMinimal(): void
    {
        $props = PageBuilder::page('test')->toProps();

        self::assertArrayHasKey('contract', $props);
        self::assertInstanceOf(PageContract::class, $props['contract']);
        self::assertArrayNotHasKey('overlay', $props);
        self::assertArrayNotHasKey('help', $props);
        self::assertArrayNotHasKey('inspector', $props);
    }

    #[Test]
    public function testToPropsWithOverlay(): void
    {
        $props = PageBuilder::page('test')
            ->overlay()
            ->toProps();

        self::assertArrayHasKey('overlay', $props);
        self::assertTrue($props['overlay']);
    }

    #[Test]
    public function testToPropsWithHelp(): void
    {
        $props = PageBuilder::page('test')
            ->help('T', 'B', 'url')
            ->toProps();

        self::assertArrayHasKey('help', $props);
        self::assertSame('T', $props['help']['title']);
        self::assertSame('B', $props['help']['body']);
        self::assertSame('url', $props['help']['learnMore']);
    }

    #[Test]
    public function testToPropsWithInspector(): void
    {
        $props = PageBuilder::page('test')
            ->inspector('/api/{id}', 500)
            ->toProps();

        self::assertArrayHasKey('inspector', $props);
        self::assertSame('/api/{id}', $props['inspector']->endpoint);
        self::assertSame(500, $props['inspector']->width);
    }

    #[Test]
    public function testToPropsWithEditablePanel(): void
    {
        $props = PageBuilder::page('test')
            ->editablePanel('/api/panel/{id}', '/forms/{id}', HttpMethod::Put, 520)
            ->toProps();

        self::assertArrayHasKey('editablePanel', $props);
        self::assertSame('/api/panel/{id}', $props['editablePanel']->endpoint);
        self::assertSame('/forms/{id}', $props['editablePanel']->submitEndpoint);
        self::assertSame(HttpMethod::Put, $props['editablePanel']->submitMethod);
        self::assertSame(520, $props['editablePanel']->width);
    }

    #[Test]
    public function testMetaIsFluentAndBuildable(): void
    {
        $page = PageBuilder::page('wizard');

        $result = $page->meta(['multiStep' => true, 'steps' => 3]);

        self::assertSame($page, $result);
        self::assertInstanceOf(PageContract::class, $page->build());
    }

    #[Test]
    public function testEntitiesEmitTheRouteMap(): void
    {
        $map = ['user' => '/users/{id}', 'course' => '/courses/{id}'];
        $page = PageBuilder::page('home');

        self::assertSame($page, $page->entities($map));
        self::assertSame($map, $page->build()->jsonSerialize()['entities']);
        self::assertSame($map, $page->build()->entities);
    }

    #[Test]
    public function testEntitiesAreOmittedWhenNotSet(): void
    {
        self::assertArrayNotHasKey('entities', PageBuilder::page('home')->build()->jsonSerialize());
        self::assertArrayNotHasKey('entities', PageBuilder::page('home')->entities([])->build()->jsonSerialize());
    }

    #[Test]
    public function testEntitiesReplaceThePreviousMapAndTravelInToProps(): void
    {
        $page = PageBuilder::page('home')->entities(['user' => '/old/{id}'])->entities(['user' => '/users/{id}']);

        self::assertSame(['user' => '/users/{id}'], $page->toProps()['contract']->entities);
    }

    #[Test]
    public function testEntitiesRejectAnUnsafeScheme(): void
    {
        $this->expectException(InvalidArgumentException::class);

        PageBuilder::page('home')->entities(['user' => 'javascript:alert(1)']);
    }

    #[Test]
    public function testEntitiesRejectAMapWithoutStringKeys(): void
    {
        /** @var array<string, string> $list a list the caller took for a map */
        $list = ['/users/{id}'];

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('entities must be a map with string keys');

        PageBuilder::page('home')->entities($list);
    }

    #[Test]
    public function testAllowedLinksTravelWithThePage(): void
    {
        $page = PageBuilder::page('people');

        self::assertSame($page, $page->allowedLinks(new AllowedLinks(['mailto'], ['http://legacy.example.org'])));

        $payload = json_decode((string) json_encode($page->build()), true);

        self::assertSame(['schemes' => ['mailto'], 'origins' => ['http://legacy.example.org']], $payload['allowedLinks']);
        self::assertValidAgainst('PageContract', $payload);
    }

    #[Test]
    public function testAPageThatAllowsNothingElseHasNoAllowedLinks(): void
    {
        self::assertArrayNotHasKey('allowedLinks', PageBuilder::page('home')->build()->jsonSerialize());
        self::assertArrayNotHasKey('allowedLinks', PageBuilder::page('home')->allowedLinks(new AllowedLinks())->build()->jsonSerialize());
    }
}
