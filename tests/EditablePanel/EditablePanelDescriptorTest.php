<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      Michael Meneses <michael@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Tests\EditablePanel;

use InvalidArgumentException;
use Middag\Ui\EditablePanel\EditablePanelDescriptor;
use Middag\Ui\Shared\Enum\HttpMethod;
use Middag\Ui\Tests\Support\ValidatesAgainstSchema;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(EditablePanelDescriptor::class)]
final class EditablePanelDescriptorTest extends TestCase
{
    use ValidatesAgainstSchema;

    #[Test]
    public function testSerializesWithDefaults(): void
    {
        $panel = new EditablePanelDescriptor(endpoint: '/api/panel/{id}');

        self::assertSame(
            ['endpoint' => '/api/panel/{id}', 'submitMethod' => 'post', 'width' => 440],
            $panel->jsonSerialize(),
        );
    }

    #[Test]
    public function testSerializesSubmitEndpointAndMethodAndWidth(): void
    {
        $panel = new EditablePanelDescriptor(
            endpoint: '/api/panel/{id}',
            submitEndpoint: '/forms/{id}',
            submitMethod: HttpMethod::Put,
            width: 520,
        );

        self::assertSame(
            [
                'endpoint' => '/api/panel/{id}',
                'submitMethod' => 'put',
                'width' => 520,
                'submitEndpoint' => '/forms/{id}',
            ],
            $panel->jsonSerialize(),
        );
    }

    #[Test]
    #[DataProvider('writeMethodProvider')]
    public function testEveryWriteMethodRoundTrips(HttpMethod $method): void
    {
        $panel = new EditablePanelDescriptor(endpoint: '/api/panel/{id}', submitMethod: $method);

        self::assertSame($method->value, $panel->jsonSerialize()['submitMethod']);
        $this->assertValidAgainst('EditablePanelDescriptor', $panel);
    }

    /**
     * @return array<string, array{HttpMethod}>
     */
    public static function writeMethodProvider(): array
    {
        return ['post' => [HttpMethod::Post], 'put' => [HttpMethod::Put], 'patch' => [HttpMethod::Patch]];
    }

    #[Test]
    #[DataProvider('readMethodProvider')]
    public function testRejectsMethodsTheSchemaDoesNotAllow(HttpMethod $method): void
    {
        $this->expectException(InvalidArgumentException::class);

        new EditablePanelDescriptor(endpoint: '/api/panel/{id}', submitMethod: $method);
    }

    /**
     * @return array<string, array{HttpMethod}>
     */
    public static function readMethodProvider(): array
    {
        return ['get' => [HttpMethod::Get], 'delete' => [HttpMethod::Delete]];
    }

    #[Test]
    public function testSchemaAcceptsADefaultPanel(): void
    {
        $this->assertValidAgainst('EditablePanelDescriptor', new EditablePanelDescriptor(endpoint: '/api/panel/{id}'));
    }

    #[Test]
    public function testSchemaAcceptsAPanelWithSubmitEndpoint(): void
    {
        $this->assertValidAgainst('EditablePanelDescriptor', new EditablePanelDescriptor(
            endpoint: '/api/panel/{id}',
            submitEndpoint: '/forms/{id}',
            submitMethod: HttpMethod::Patch,
            width: 500,
        ));
    }

    #[Test]
    public function testSchemaRejectsAPanelMissingItsEndpoint(): void
    {
        $this->assertInvalidAgainst('EditablePanelDescriptor', ['submitMethod' => 'post', 'width' => 440]);
    }

    #[Test]
    public function testSchemaRejectsANonIntegerWidth(): void
    {
        $this->assertInvalidAgainst(
            'EditablePanelDescriptor',
            ['endpoint' => '/api/panel/{id}', 'submitMethod' => 'post', 'width' => '440'],
        );
    }

    #[Test]
    public function testSchemaRejectsAnUnknownProperty(): void
    {
        $this->assertInvalidAgainst(
            'EditablePanelDescriptor',
            ['endpoint' => '/api/panel/{id}', 'submitMethod' => 'post', 'width' => 440, 'height' => 200],
        );
    }
}
