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

use Middag\Ui\Shared\ValueObject\FlashMessages;
use Middag\Ui\Tests\Support\ValidatesAgainstSchema;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use stdClass;

/**
 * @internal
 */
#[CoversClass(FlashMessages::class)]
final class FlashMessagesTest extends TestCase
{
    use ValidatesAgainstSchema;

    #[Test]
    public function testIsReadonlyClass(): void
    {
        self::assertTrue((new ReflectionClass(FlashMessages::class))->isReadOnly());
    }

    #[Test]
    public function testEmptyEmitsAnObjectNotAnArray(): void
    {
        self::assertSame('{}', json_encode(new FlashMessages()));
        $this->assertValidAgainst('FlashMessages', new FlashMessages());
    }

    #[Test]
    public function testEmitsAListPerLevelAndOnlyTheLevelsThatHaveText(): void
    {
        $flash = new FlashMessages(success: ['Saved'], warning: ['Careful', 'Really']);

        self::assertSame('{"success":["Saved"],"warning":["Careful","Really"]}', json_encode($flash));
        $this->assertValidAgainst('FlashMessages', $flash);
    }

    #[Test]
    public function testFromArrayKeepsListsPerLevelWithoutLoss(): void
    {
        $flash = FlashMessages::fromArray(['success' => ['a', 'b'], 'error' => ['x']]);

        self::assertSame(['success' => ['a', 'b'], 'error' => ['x']], $flash->jsonSerialize());
    }

    #[Test]
    public function testFlashBagAllShapeCrossesFromArrayWithoutLoss(): void
    {
        // The literal mirrors what Symfony's FlashBag::all() returns
        // (vendor/symfony/http-foundation/Session/Flash/FlashBag.php, FlashBag::all(),
        // array<string, list<string>>): the shape is written here, no dependency is pulled.
        $flashBagAll = [
            'success' => ['Saved', 'Sent'],
            'error' => ['Nope'],
            'info' => ['Heads up'],
            'warning' => ['Careful'],
        ];

        $flash = FlashMessages::fromArray($flashBagAll);

        self::assertSame($flashBagAll, $flash->jsonSerialize());
        $this->assertValidAgainst('FlashMessages', $flash);
    }

    #[Test]
    public function testFromArrayDiscardsUnknownKeys(): void
    {
        $flash = FlashMessages::fromArray([
            'success' => ['Saved'],
            'toast' => ['dropped'],
            'webhooks_secret_reveal' => ['dropped'],
            'warning' => ['Careful'],
        ]);

        self::assertSame('{"success":["Saved"],"warning":["Careful"]}', json_encode($flash));
    }

    #[Test]
    public function testABareStringLevelIsNotEmitted(): void
    {
        $flash = FlashMessages::fromArray(['success' => 'x', 'error' => ['kept']]);

        self::assertSame('{"error":["kept"]}', json_encode($flash));
        self::assertSame('{}', json_encode(FlashMessages::fromArray(['success' => 'x'])));
    }

    #[Test]
    public function testNonStringItemsAreDroppedWithoutAnArrayCast(): void
    {
        $flash = FlashMessages::fromArray([
            'success' => ['Saved', 42, null, ['nested'], new stdClass(), true, 'Sent'],
            'error' => [['nested'], 7],
        ]);

        self::assertSame('{"success":["Saved","Sent"]}', json_encode($flash));
        self::assertStringNotContainsString('Array', json_encode($flash));
    }

    #[Test]
    public function testBlankOnlyListsAreDropped(): void
    {
        $flash = FlashMessages::fromArray([
            'success' => ['', '   '],
            'error' => ["  \t\n "],
            'info' => ['Heads up', ' '],
            'warning' => [],
        ]);

        self::assertSame('{"info":["Heads up"]}', json_encode($flash));
    }

    #[Test]
    public function testConstructorNormalizesAndReindexesLists(): void
    {
        $flash = new FlashMessages(success: [3 => 'a', 9 => '', 12 => 'b'], error: ['   ']);

        self::assertSame(['a', 'b'], $flash->success);
        self::assertSame([], $flash->error);
        self::assertSame('{}', json_encode(new FlashMessages(success: [''], warning: [" \n"])));
    }

    #[Test]
    public function testTextIsDataKeptVerbatim(): void
    {
        $raw = ' <b>Saved</b> & "done" ';

        self::assertSame([$raw], (new FlashMessages(success: [$raw]))->success);
        self::assertSame('{"success":[" <b>Saved<\/b> & \"done\" "]}', json_encode(new FlashMessages(success: [$raw])));
    }

    #[Test]
    public function testFromArrayOfNothingUsableIsAnEmptyObject(): void
    {
        self::assertSame('{}', json_encode(FlashMessages::fromArray(['x' => ['y'], 'error' => null])));
    }

    #[Test]
    public function testSchemaDescribesAListPerLevel(): void
    {
        $schema = FlashMessages::jsonSchema();

        foreach (FlashMessages::KEYS as $key) {
            self::assertSame(['type' => 'array', 'items' => ['type' => 'string'], 'minItems' => 1], $schema['properties'][$key]);
        }

        self::assertFalse($schema['additionalProperties']);
    }

    #[Test]
    public function testSchemaRejectsABareStringAnEmptyListToastsAndNonStringItems(): void
    {
        $this->assertValidAgainst('FlashMessages', ['success' => ['texto']]);
        $this->assertInvalidAgainst('FlashMessages', ['success' => 'texto']);
        $this->assertInvalidAgainst('FlashMessages', ['success' => []]);
        $this->assertInvalidAgainst('FlashMessages', ['success' => [1]]);
        $this->assertInvalidAgainst('FlashMessages', ['success' => 1]);
        $this->assertInvalidAgainst('FlashMessages', ['toast' => ['severity' => 'info']]);
    }

    #[Test]
    public function aDangerLevelIsReadAsError(): void
    {
        self::assertSame(['error' => ['first', 'second']], FlashMessages::fromArray(['danger' => ['second', ''], 'error' => ['first']])->jsonSerialize());
        self::assertSame(['error' => ['only']], FlashMessages::fromArray(['danger' => ['only']])->jsonSerialize());
        self::assertSame('{}', json_encode(FlashMessages::fromArray(['danger' => 'not a list'])));
    }
}
