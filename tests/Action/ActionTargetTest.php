<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Tests\Action;

use InvalidArgumentException;
use Middag\Ui\Action\ActionTarget;
use Middag\Ui\Block\BlockDescriptor;
use Middag\Ui\Page\Contract\PageBuilderInterface;
use Middag\Ui\Page\PageBuilder;
use Middag\Ui\Shared\Enum\ActionTargetKind;
use Middag\Ui\Shared\Enum\HttpMethod;
use Middag\Ui\Shared\Enum\Size;
use Middag\Ui\Tests\Support\ProvidesUrlSchemeCases;
use Middag\Ui\Tests\Support\ValidatesAgainstSchema;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;

/**
 * @internal
 */
#[CoversClass(ActionTarget::class)]
final class ActionTargetTest extends TestCase
{
    use ProvidesUrlSchemeCases;

    use ValidatesAgainstSchema;

    #[Test]
    public function testIsReadonlyClass(): void
    {
        self::assertTrue((new ReflectionClass(ActionTarget::class))->isReadOnly());
    }

    #[Test]
    public function testLinkMinimal(): void
    {
        $target = ActionTarget::link('/users/1');

        self::assertSame(ActionTargetKind::Link, $target->kind);
        self::assertSame(['kind' => 'link', 'href' => '/users/1'], $target->jsonSerialize());
    }

    #[Test]
    public function testLinkExternal(): void
    {
        $payload = ActionTarget::link('https://x', external: true)->jsonSerialize();

        self::assertSame(['kind' => 'link', 'href' => 'https://x', 'external' => true], $payload);
    }

    #[Test]
    public function testRequestDefaultsToPost(): void
    {
        $target = ActionTarget::request('/users/1');

        self::assertSame(HttpMethod::Post, $target->method);
        self::assertSame(['kind' => 'request', 'endpoint' => '/users/1', 'method' => 'post'], $target->jsonSerialize());
    }

    #[Test]
    public function testPanelCarriesOnlyKind(): void
    {
        $target = ActionTarget::panel();

        self::assertSame(ActionTargetKind::Panel, $target->kind);
        self::assertSame(['kind' => 'panel'], $target->jsonSerialize());
    }

    #[Test]
    public function testPanelCarriesItsSizeWhenGiven(): void
    {
        $target = ActionTarget::panel(Size::ExtraLarge);

        self::assertSame(['kind' => 'panel', 'size' => 'xl'], $target->jsonSerialize());
        self::assertValidAgainst('ActionTarget', $target);
        self::assertValidAgainst('ActionTarget', ActionTarget::panel());
    }

    #[Test]
    public function testPanelCarriesTheRecordItOpens(): void
    {
        $withString = ActionTarget::panel(entityType: 'task', entityId: 'abc');
        $withInt = ActionTarget::panel(entityType: 'task', entityId: 42);

        self::assertSame(['kind' => 'panel', 'entity' => ['type' => 'task', 'id' => 'abc']], $withString->jsonSerialize());
        self::assertSame(['kind' => 'panel', 'entity' => ['type' => 'task', 'id' => 42]], $withInt->jsonSerialize());
        self::assertValidAgainst('ActionTarget', $withString);
        self::assertValidAgainst('ActionTarget', $withInt);
    }

    /**
     * The two halves of a record are one key on the wire, so neither travels
     * alone: a type without an id would serialize an `entity` the schema
     * rejects, and an id without a type would name nothing.
     */
    #[Test]
    public function testPanelRejectsHalfOfARecord(): void
    {
        $this->expectException(InvalidArgumentException::class);

        ActionTarget::panel(entityType: 'task');
    }

    #[Test]
    public function testPanelRejectsAnIdWithoutAType(): void
    {
        $this->expectException(InvalidArgumentException::class);

        ActionTarget::panel(entityId: 42);
    }

    #[Test]
    public function testPanelRejectsAnEmptyEntityType(): void
    {
        $this->expectException(InvalidArgumentException::class);

        ActionTarget::panel(entityType: '  ', entityId: 42);
    }

    #[Test]
    public function testPanelCarriesItsOwnUrls(): void
    {
        $endpointOnly = ActionTarget::panel(endpoint: '/tasks/new');
        $allThree = ActionTarget::panel(
            endpoint: '/tasks/new',
            submitEndpoint: '/tasks',
            submitMethod: HttpMethod::Post,
        );

        self::assertSame(['kind' => 'panel', 'endpoint' => '/tasks/new'], $endpointOnly->jsonSerialize());
        self::assertSame([
            'kind' => 'panel',
            'endpoint' => '/tasks/new',
            'submitEndpoint' => '/tasks',
            'submitMethod' => 'post',
        ], $allThree->jsonSerialize());
        self::assertValidAgainst('ActionTarget', $endpointOnly);
        self::assertValidAgainst('ActionTarget', $allThree);
    }

    /**
     * The schema cannot say it — the ui-contracts codegen reads only the
     * if/then form — so the value object is where the dependency lives.
     */
    #[Test]
    public function testPanelRejectsASubmitEndpointWithoutAnEndpoint(): void
    {
        $this->expectException(InvalidArgumentException::class);

        ActionTarget::panel(submitEndpoint: '/tasks');
    }

    #[Test]
    public function testPanelRejectsASubmitMethodWithoutAnEndpoint(): void
    {
        $this->expectException(InvalidArgumentException::class);

        ActionTarget::panel(submitMethod: HttpMethod::Patch);
    }

    #[Test]
    #[DataProvider('readAndDeleteMethods')]
    public function testPanelRejectsASubmitMethodThatDoesNotSave(HttpMethod $method): void
    {
        $this->expectException(InvalidArgumentException::class);

        ActionTarget::panel(endpoint: '/tasks/new', submitMethod: $method);
    }

    /** @return iterable<string, array{HttpMethod}> */
    public static function readAndDeleteMethods(): iterable
    {
        yield 'get' => [HttpMethod::Get];

        yield 'delete' => [HttpMethod::Delete];
    }

    #[Test]
    #[DataProvider('unsafeUrls')]
    public function testPanelRejectsAnUnsafeEndpoint(string $url): void
    {
        $this->expectException(InvalidArgumentException::class);

        ActionTarget::panel(endpoint: $url);
    }

    #[Test]
    #[DataProvider('unsafeUrls')]
    public function testPanelRejectsAnUnsafeSubmitEndpoint(string $url): void
    {
        $this->expectException(InvalidArgumentException::class);

        ActionTarget::panel(endpoint: '/tasks/new', submitEndpoint: $url);
    }

    #[Test]
    public function testPanelCarriesEverythingAtOnce(): void
    {
        $target = ActionTarget::panel(
            Size::Large,
            entityType: 'task',
            entityId: 7,
            endpoint: '/tasks/7/edit',
            submitEndpoint: '/tasks/7',
            submitMethod: HttpMethod::Patch,
        );

        self::assertSame([
            'kind' => 'panel',
            'size' => 'lg',
            'entity' => ['type' => 'task', 'id' => 7],
            'endpoint' => '/tasks/7/edit',
            'submitEndpoint' => '/tasks/7',
            'submitMethod' => 'patch',
        ], $target->jsonSerialize());
        self::assertValidAgainst('ActionTarget', $target);
    }

    #[Test]
    public function testSchemaRejectsAStrayKeyInsideAPanelRecord(): void
    {
        $this->assertInvalidAgainst('ActionTarget', [
            'kind' => 'panel',
            'entity' => ['type' => 'task', 'id' => 7, 'label' => 'Task 7'],
        ]);
    }

    #[Test]
    public function testSchemaRejectsAPanelRecordMissingItsId(): void
    {
        $this->assertInvalidAgainst('ActionTarget', ['kind' => 'panel', 'entity' => ['type' => 'task']]);
    }

    /**
     * `$defs/EntityRef` names a row field in its `id`; here `id` is the id
     * value. A boolean is neither, and the branch has to say so.
     */
    #[Test]
    public function testSchemaRejectsAPanelRecordIdThatIsNeitherStringNorNumber(): void
    {
        $this->assertInvalidAgainst('ActionTarget', ['kind' => 'panel', 'entity' => ['type' => 'task', 'id' => true]]);
    }

    #[Test]
    public function testSchemaRejectsASubmitMethodThatDoesNotSave(): void
    {
        $this->assertInvalidAgainst('ActionTarget', [
            'kind' => 'panel',
            'endpoint' => '/tasks/new',
            'submitMethod' => 'get',
        ]);
    }

    #[Test]
    public function testModalCarriesItsBlocks(): void
    {
        $block = new BlockDescriptor(type: 'markdown_panel', key: 'guide', data: ['content' => '# Guide']);

        $target = ActionTarget::modal([$block]);

        self::assertSame(ActionTargetKind::Modal, $target->kind);
        self::assertSame(['kind' => 'modal', 'blocks' => [$block]], $target->jsonSerialize());
    }

    #[Test]
    public function testModalOmitsTitleAndSizeWhenNotGiven(): void
    {
        // The renderer picks a heading and a width of its own; an absent field
        // means "you decide", which is not the same as an empty one.
        $payload = ActionTarget::modal([])->jsonSerialize();

        self::assertArrayNotHasKey('title', $payload);
        self::assertArrayNotHasKey('size', $payload);
    }

    #[Test]
    public function testModalCarriesTitleAndSize(): void
    {
        $payload = ActionTarget::modal([], 'Quick guide', Size::Large)->jsonSerialize();

        self::assertSame('Quick guide', $payload['title']);
        self::assertSame('lg', $payload['size']);
    }

    #[Test]
    public function testModalTakesTheExtraSmallAndExtraLargeSteps(): void
    {
        $block = new BlockDescriptor(type: 'markdown_panel', key: 'guide', data: ['content' => '# Guide']);

        self::assertSame('xs', ActionTarget::modal([], null, Size::ExtraSmall)->jsonSerialize()['size']);
        self::assertSame('xl', ActionTarget::modal([], null, Size::ExtraLarge)->jsonSerialize()['size']);
        self::assertValidAgainst('ActionTarget', ActionTarget::modal([$block], null, Size::ExtraSmall));
        self::assertValidAgainst('ActionTarget', ActionTarget::modal([$block], null, Size::ExtraLarge));
    }

    #[Test]
    public function testModalMatchesTheSchema(): void
    {
        $block = new BlockDescriptor(type: 'markdown_panel', key: 'guide', data: ['content' => '# Guide']);

        self::assertValidAgainst('ActionTarget', ActionTarget::modal([$block]));
        self::assertValidAgainst('ActionTarget', ActionTarget::modal([$block], 'Quick guide', Size::Large));
    }

    #[Test]
    public function testModalRejectsAStrayField(): void
    {
        // The branch is closed like every other one: a key the kind does not
        // declare is a contract error, not something a renderer has to guess at.
        self::assertInvalidAgainst('ActionTarget', ['kind' => 'modal', 'blocks' => [], 'href' => '/x']);
    }

    #[Test]
    public function testRequestWithMethod(): void
    {
        $payload = ActionTarget::request('/users/1', HttpMethod::Delete)->jsonSerialize();

        self::assertSame('delete', $payload['method']);
    }

    #[Test]
    public function testSchemaAcceptsEachSerializedBranch(): void
    {
        $this->assertValidAgainst('ActionTarget', ActionTarget::link('/users/1'));
        $this->assertValidAgainst('ActionTarget', ActionTarget::link('https://x', external: true));
        $this->assertValidAgainst('ActionTarget', ActionTarget::request('/users/1', HttpMethod::Delete));
    }

    #[Test]
    public function testSchemaRejectsAnUnknownKind(): void
    {
        $this->assertInvalidAgainst('ActionTarget', ['kind' => 'popup', 'href' => '/x']);
    }

    /**
     * The host resolves a named route to a URL while it builds the page, so the
     * wire carries the URL and never the route name.
     */
    #[Test]
    public function testSchemaRejectsARouteKind(): void
    {
        $this->assertInvalidAgainst('ActionTarget', ['kind' => 'route', 'route' => 'users.edit']);
        $this->assertInvalidAgainst('ActionTarget', ['kind' => 'route', 'route' => 'users.edit', 'params' => ['id' => 7]]);
    }

    #[Test]
    public function testSchemaRejectsALinkMissingItsHref(): void
    {
        $this->assertInvalidAgainst('ActionTarget', ['kind' => 'link']);
    }

    #[Test]
    public function testSchemaRejectsAnAdditionalPropertyOnALinkBranch(): void
    {
        $this->assertInvalidAgainst('ActionTarget', ['kind' => 'link', 'href' => '/x', 'route' => 'y']);
    }

    #[Test]
    public function testSchemaRejectsExternalFalseSinceOnlyTrueIsEmitted(): void
    {
        $this->assertInvalidAgainst('ActionTarget', ['kind' => 'link', 'href' => '/x', 'external' => false]);
    }

    #[Test]
    public function panelSizePrecedenceOverThePageWidthIsDocumentedOnEveryEntryPoint(): void
    {
        $panel = (string) (new ReflectionMethod(ActionTarget::class, 'panel'))->getDocComment();
        self::assertStringContainsString('prevails over the page `editablePanel` width', $panel);
        self::assertStringContainsString('without it the drawer uses that width', $panel);

        foreach ([PageBuilder::class, PageBuilderInterface::class] as $class) {
            $doc = (string) (new ReflectionMethod($class, 'editablePanel'))->getDocComment();
            self::assertStringContainsString('`ActionTarget::panel()` size, when present, prevails over it', $doc, $class);
        }
    }

    #[Test]
    #[DataProvider('unsafeUrls')]
    public function testRejectsALinkTargetWithAnUnsafeScheme(string $url): void
    {
        $this->expectException(InvalidArgumentException::class);

        ActionTarget::link($url);
    }

    #[Test]
    #[DataProvider('safeUrls')]
    public function testAcceptsALinkTargetWithASafeUrl(string $url): void
    {
        self::assertSame($url, ActionTarget::link($url)->jsonSerialize()['href']);
    }
}
