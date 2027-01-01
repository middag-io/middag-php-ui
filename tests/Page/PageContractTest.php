<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2027 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Tests\Page;

use InvalidArgumentException;
use Middag\Ui\Block\BlockDescriptor;
use Middag\Ui\Block\LayoutDescriptor;
use Middag\Ui\Envelope\Contract\ContractEnvelopeInterface;
use Middag\Ui\Page\PageContract;
use Middag\Ui\Page\PageMeta;
use Middag\Ui\Shared\Enum\NotificationLevel;
use Middag\Ui\Shared\ValueObject\AllowedLinks;
use Middag\Ui\Shared\ValueObject\Notification;
use Middag\Ui\Tests\Support\ProvidesUrlSchemeCases;
use Middag\Ui\Tests\Support\ValidatesAgainstSchema;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionParameter;

/**
 * @internal
 */
#[CoversClass(PageContract::class)]
final class PageContractTest extends TestCase
{
    use ProvidesUrlSchemeCases;

    use ValidatesAgainstSchema;

    #[Test]
    public function testSerializesCompleteContract(): void
    {
        $block = new BlockDescriptor(
            type: 'dense_table',
            key: 'users',
            data: ['columns' => [], 'rows' => []],
        );

        $layout = new LayoutDescriptor(
            template: 'stack',
            regions: ['main' => [$block]],
        );

        $page = new PageMeta(key: 'users.index', title: 'Users');

        $contract = new PageContract(
            shell: 'product',
            page: $page,
            layout: $layout,
        );

        $payload = $contract->jsonSerialize();

        self::assertSame('2', $payload['version']);
        self::assertSame('product', $payload['shell']);
        self::assertSame('users.index', $payload['page']['key']);
        self::assertSame('Users', $payload['page']['title']);
        self::assertSame('stack', $payload['layout']['template']);
        self::assertArrayHasKey('main', $payload['layout']['regions']);
    }

    #[Test]
    public function testNeverEmitsAResourcesSlot(): void
    {
        $layout = new LayoutDescriptor(template: 'stack', regions: ['main' => []]);
        $page = new PageMeta(key: 'home', title: 'Home');

        $contract = new PageContract(
            shell: 'product',
            page: $page,
            layout: $layout,
        );

        $payload = $contract->jsonSerialize();

        self::assertArrayNotHasKey('resources', $payload);
    }

    #[Test]
    public function testConstructorParametersAreInWireOrder(): void
    {
        $ctor = (new ReflectionClass(PageContract::class))->getConstructor();
        self::assertNotNull($ctor);

        $names = array_map(static fn (ReflectionParameter $p): string => $p->getName(), $ctor->getParameters());

        self::assertSame(['shell', 'page', 'layout', 'notifications', 'entities', 'help', 'inspector', 'allowedLinks'], $names);
    }

    #[Test]
    public function testCarriesTheAllowedLinksOnlyWhenThereAreAny(): void
    {
        $page = new PageMeta(key: 'home', title: 'Home');
        $layout = new LayoutDescriptor(template: 'stack', regions: []);

        $payload = (new PageContract('product', $page, $layout, allowedLinks: new AllowedLinks(['tel'])))->jsonSerialize();

        self::assertSame(['schemes' => ['tel']], $payload['allowedLinks']);
        self::assertArrayNotHasKey('allowedLinks', (new PageContract('product', $page, $layout, allowedLinks: new AllowedLinks()))->jsonSerialize());
    }

    #[Test]
    public function testOmitsNotificationsWhenEmpty(): void
    {
        $contract = new PageContract(
            shell: 'product',
            page: new PageMeta(key: 'home', title: 'Home'),
            layout: new LayoutDescriptor(template: 'stack', regions: ['main' => []]),
        );

        self::assertArrayNotHasKey('notifications', $contract->jsonSerialize());
    }

    #[Test]
    public function testIncludesNotificationsWhenSet(): void
    {
        $contract = new PageContract(
            shell: 'product',
            page: new PageMeta(key: 'home', title: 'Home'),
            layout: new LayoutDescriptor(template: 'stack', regions: ['main' => []]),
            notifications: [new Notification(NotificationLevel::Success, 'Saved')],
        );

        $payload = $contract->jsonSerialize();

        self::assertCount(1, $payload['notifications']);
        self::assertSame('success', $payload['notifications'][0]['level']);
    }

    #[Test]
    public function testVersionConstant(): void
    {
        self::assertSame('2', PageContract::VERSION);
    }

    #[Test]
    public function testSharesEnvelopeVersionWithInterface(): void
    {
        self::assertSame(ContractEnvelopeInterface::VERSION, PageContract::VERSION);

        $contract = new PageContract(
            shell: 'product',
            page: new PageMeta(key: 'home', title: 'Home'),
            layout: new LayoutDescriptor(template: 'stack', regions: ['main' => []]),
        );

        self::assertInstanceOf(ContractEnvelopeInterface::class, $contract);
    }

    #[Test]
    public function testSchemaAcceptsAMinimalContract(): void
    {
        $contract = new PageContract(
            shell: 'product',
            page: new PageMeta(key: 'users.index', title: 'Users'),
            layout: new LayoutDescriptor(
                template: 'stack',
                regions: ['main' => [new BlockDescriptor(type: 'dense_table', key: 'users', data: ['columns' => [], 'rows' => []])]],
            ),
        );

        $this->assertValidAgainst('PageContract', $contract);
    }

    #[Test]
    public function testSchemaAcceptsAContractWithNotificationsAndEntities(): void
    {
        $contract = new PageContract(
            shell: 'product',
            page: new PageMeta(key: 'home', title: 'Home'),
            layout: new LayoutDescriptor(template: 'stack', regions: ['main' => []]),
            notifications: [new Notification(NotificationLevel::Success, 'Saved')],
            entities: ['user' => '/users/{id}'],
        );

        $this->assertValidAgainst('PageContract', $contract);
    }

    #[Test]
    public function testSchemaRejectsAContractMissingItsLayout(): void
    {
        $payload = $this->minimalContract()->jsonSerialize();
        unset($payload['layout']);

        $this->assertInvalidAgainst('PageContract', $payload);
    }

    #[Test]
    public function testSchemaRejectsAWrongVersionConstant(): void
    {
        $payload = $this->minimalContract()->jsonSerialize();
        $payload['version'] = '1';

        $this->assertInvalidAgainst('PageContract', $payload);
    }

    #[Test]
    public function testSchemaRejectsAnUnknownTopLevelProperty(): void
    {
        $payload = $this->minimalContract()->jsonSerialize();
        $payload['extra'] = true;

        $this->assertInvalidAgainst('PageContract', $payload);
    }

    #[Test]
    public function testSchemaRejectsTheRemovedResourcesSlot(): void
    {
        $payload = $this->minimalContract()->jsonSerialize();
        $payload['resources'] = ['featureFlags' => (object) []];

        $this->assertInvalidAgainst('PageContract', $payload);
    }

    #[Test]
    #[DataProvider('unsafeUrls')]
    public function testRejectsAnEntityPatternWithAnUnsafeScheme(string $url): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->contractWith(['user' => '/users/{id}', 'link' => $url]);
    }

    #[Test]
    #[DataProvider('safeUrls')]
    public function testAcceptsAnEntityPatternWithASafeUrl(string $url): void
    {
        self::assertSame($url, $this->contractWith(['link' => $url])->jsonSerialize()['entities']['link']);
    }

    #[Test]
    #[DataProvider('unsafeUrls')]
    public function testRejectsAHelpLearnMoreLinkWithAnUnsafeScheme(string $url): void
    {
        $this->expectException(InvalidArgumentException::class);

        new PageContract(
            shell: 'product',
            page: new PageMeta(key: 'k', title: 'T'),
            layout: new LayoutDescriptor(template: 'stack', regions: ['main' => []]),
            help: ['title' => 'T', 'body' => 'B', 'learnMore' => $url],
        );
    }

    #[Test]
    public function testRejectsEntitiesWithoutStringKeys(): void
    {
        /** @var array<string, string> $list a list the caller took for a map */
        $list = ['/users/{id}'];

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('PageContract entities must be a map with string keys');

        $this->contractWith($list);
    }

    private function minimalContract(): PageContract
    {
        return new PageContract(
            shell: 'product',
            page: new PageMeta(key: 'home', title: 'Home'),
            layout: new LayoutDescriptor(template: 'stack', regions: ['main' => []]),
        );
    }

    /**
     * @param array<string, string> $entities
     */
    private function contractWith(array $entities): PageContract
    {
        return new PageContract(
            shell: 'product',
            page: new PageMeta(key: 'k', title: 'T'),
            layout: new LayoutDescriptor(template: 'stack', regions: ['main' => []]),
            entities: $entities,
        );
    }
}
