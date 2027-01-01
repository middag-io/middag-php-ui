<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2027 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Tests\Shared\ValueObject;

use InvalidArgumentException;
use Middag\Ui\Shared\ValueObject\AllowedLinks;
use Middag\Ui\Tests\Support\ValidatesAgainstSchema;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(AllowedLinks::class)]
final class AllowedLinksTest extends TestCase
{
    use ValidatesAgainstSchema;

    #[Test]
    public function itCarriesTheSchemesAndTheOrigins(): void
    {
        $links = new AllowedLinks(['mailto', 'tel'], ['http://legacy.example.org:8080']);

        self::assertFalse($links->isEmpty());
        self::assertSame(['schemes' => ['mailto', 'tel'], 'origins' => ['http://legacy.example.org:8080']], $links->jsonSerialize());
        self::assertValidAgainst('AllowedLinks', $links->jsonSerialize());
    }

    #[Test]
    public function anEmptyListIsLeftOut(): void
    {
        self::assertTrue((new AllowedLinks())->isEmpty());
        self::assertSame(['schemes' => ['tel']], (new AllowedLinks(['tel']))->jsonSerialize());
        self::assertSame(['origins' => ['http://intranet']], (new AllowedLinks(origins: ['http://intranet']))->jsonSerialize());
    }

    #[Test]
    public function anOriginIsComparableAsText(): void
    {
        $links = new AllowedLinks(['tel', 'tel'], ['HTTP://Legacy.Example.org:80', 'http://legacy.example.org', 'http://[2001:db8::1]:8080']);

        self::assertSame(['tel'], $links->schemes);
        self::assertSame(['http://legacy.example.org', 'http://[2001:db8::1]:8080'], $links->origins);
        self::assertValidAgainst('AllowedLinks', $links->jsonSerialize());
    }

    #[Test]
    #[DataProvider('whatIsNotAnOrigin')]
    public function whatIsNotAnOriginIsRefused(string $origin): void
    {
        self::assertInvalidAgainst('AllowedLinks', ['origins' => [$origin]]);

        $this->expectException(InvalidArgumentException::class);

        new AllowedLinks(origins: [$origin]);
    }

    /** @return iterable<string, array{string}> */
    public static function whatIsNotAnOrigin(): iterable
    {
        yield 'https needs no permission' => ['https://lms.example.org'];

        yield 'with a path' => ['http://legacy.example.org/app'];

        yield 'with a final slash' => ['http://legacy.example.org/'];

        yield 'with a user name' => ['http://lms.example.org@evil.example'];

        yield 'any host' => ['http://*'];

        yield 'a wildcard' => ['http://*.example.org'];

        yield 'only the host' => ['legacy.example.org'];

        yield 'protocol-relative' => ['//legacy.example.org'];

        yield 'another scheme' => ['ftp://legacy.example.org'];

        yield 'a port that starts with zero' => ['http://legacy.example.org:080'];

        yield 'empty' => [''];
    }

    #[Test]
    public function aPortThatDoesNotExistIsRefused(): void
    {
        self::assertSame(['http://legacy.example.org:65535'], (new AllowedLinks(origins: ['http://legacy.example.org:65535']))->origins);

        $this->expectException(InvalidArgumentException::class);

        new AllowedLinks(origins: ['http://legacy.example.org:65536']);
    }

    #[Test]
    public function aLineBreakAtTheEndIsRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new AllowedLinks(origins: ["http://legacy.example.org\n"]);
    }

    #[Test]
    #[DataProvider('otherSchemes')]
    public function anotherSchemeIsRefused(string $scheme): void
    {
        self::assertInvalidAgainst('AllowedLinks', ['schemes' => [$scheme]]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($scheme);

        new AllowedLinks([$scheme]);
    }

    /** @return iterable<string, array{string}> */
    public static function otherSchemes(): iterable
    {
        yield 'code' => ['javascript'];

        yield 'plain http, which needs a site' => ['http'];

        yield 'chat' => ['irc'];

        yield 'with the colon' => ['mailto:'];

        yield 'in uppercase' => ['MAILTO'];
    }
}
