<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Tests\Shared\ValueObject;

use InvalidArgumentException;
use Middag\Ui\Shared\ValueObject\Identity;
use Middag\Ui\Tests\Support\ProvidesUrlSchemeCases;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * @internal
 */
#[CoversClass(Identity::class)]
final class IdentityTest extends TestCase
{
    use ProvidesUrlSchemeCases;

    #[Test]
    public function testIsReadonlyClass(): void
    {
        self::assertTrue((new ReflectionClass(Identity::class))->isReadOnly());
    }

    #[Test]
    public function testSerializesMinimal(): void
    {
        $payload = (new Identity(id: '42', name: 'Ada'))->jsonSerialize();

        self::assertSame(['id' => '42', 'name' => 'Ada'], $payload);
        self::assertArrayNotHasKey('email', $payload);
        self::assertArrayNotHasKey('roles', $payload);
    }

    #[Test]
    public function testSerializesAllFields(): void
    {
        $payload = (new Identity(
            id: '42',
            name: 'Ada',
            email: 'ada@example.com',
            avatarUrl: 'https://x/a.png',
            roles: ['admin'],
        ))->jsonSerialize();

        self::assertSame('ada@example.com', $payload['email']);
        self::assertSame('https://x/a.png', $payload['avatarUrl']);
        self::assertSame(['admin'], $payload['roles']);
    }

    #[Test]
    public function testJsonSchemaDeclaresTheRequiredWireFields(): void
    {
        $schema = Identity::jsonSchema();

        self::assertSame('object', $schema['type']);
        self::assertSame(['id', 'name'], $schema['required']);
        self::assertFalse($schema['additionalProperties']);
    }

    #[Test]
    public function testRejectsNonStringRoles(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new ReflectionClass(Identity::class))->newInstanceArgs(['id' => '1', 'name' => 'Ada', 'roles' => [1]]);
    }

    #[Test]
    public function testRejectsANonListRoleMap(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new ReflectionClass(Identity::class))->newInstanceArgs(['id' => '1', 'name' => 'Ada', 'roles' => ['admin' => 'x']]);
    }

    #[Test]
    #[DataProvider('unsafeUrls')]
    public function testRejectsAnAvatarUrlWithAnUnsafeScheme(string $url): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Identity(id: '1', name: 'Ada', avatarUrl: $url);
    }

    #[Test]
    #[DataProvider('safeUrls')]
    public function testAcceptsAnAvatarUrlWithASafeUrl(string $url): void
    {
        self::assertSame($url, (new Identity(id: '1', name: 'Ada', avatarUrl: $url))->jsonSerialize()['avatarUrl']);
    }
}
