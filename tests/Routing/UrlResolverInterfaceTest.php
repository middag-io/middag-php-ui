<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Tests\Routing;

use Middag\Ui\Action\ActionTarget;
use Middag\Ui\Routing\Contract\UrlResolverInterface;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use ReflectionParameter;

/**
 * Pins the signature of UrlResolverInterface: it is an implementable contract,
 * and named arguments bind to the parameter names.
 *
 * @internal
 */
#[CoversNothing]
final class UrlResolverInterfaceTest extends TestCase
{
    #[Test]
    public function testUrlSignatureIsPinned(): void
    {
        $actual = array_map(
            static fn (ReflectionParameter $p): string => $p->getName() . ': ' . $p->getType()
                . ($p->isDefaultValueAvailable() ? ' = ' . json_encode($p->getDefaultValue()) : ''),
            (new ReflectionMethod(UrlResolverInterface::class, 'url'))->getParameters(),
        );

        self::assertSame(['route: string', 'params: array = []'], $actual);
        self::assertSame('string', (string) (new ReflectionMethod(UrlResolverInterface::class, 'url'))->getReturnType());
    }

    /**
     * The resolver is what an author calls before building the target: the wire
     * carries the URL, never the route name.
     */
    #[Test]
    public function testAResolvedRouteBuildsAPlainLinkTarget(): void
    {
        $urls = new class implements UrlResolverInterface {
            /** @var list<string> */
            public array $asked = [];

            public function url(string $route, array $params = []): string
            {
                $this->asked[] = $route;

                return '/local/middag/index.php/admin/connectors/' . $params['id'] . '/edit';
            }
        };

        $target = ActionTarget::link($urls->url('admin_connectors_edit_page', ['id' => 7]));

        self::assertSame(['admin_connectors_edit_page'], $urls->asked);

        self::assertSame(
            ['kind' => 'link', 'href' => '/local/middag/index.php/admin/connectors/7/edit'],
            $target->jsonSerialize(),
        );
    }
}
