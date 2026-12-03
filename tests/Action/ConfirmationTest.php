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

use Middag\Ui\Action\Confirmation;
use Middag\Ui\Shared\Enum\ActionIntent;
use Middag\Ui\Shared\ValueObject\Translatable;
use Middag\Ui\Tests\Support\ValidatesAgainstSchema;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * @internal
 */
#[CoversClass(Confirmation::class)]
final class ConfirmationTest extends TestCase
{
    use ValidatesAgainstSchema;

    #[Test]
    public function testIsReadonlyClass(): void
    {
        self::assertTrue((new ReflectionClass(Confirmation::class))->isReadOnly());
    }

    #[Test]
    public function testSerializesMinimal(): void
    {
        $payload = (new Confirmation(title: 'Delete?', message: 'Sure?'))->jsonSerialize();

        self::assertSame([
            'title' => 'Delete?',
            'message' => 'Sure?',
        ], $payload);
    }

    #[Test]
    public function testSerializesAllFields(): void
    {
        $payload = (new Confirmation(
            title: Translatable::of('del_title', 'local_x'),
            message: 'Sure?',
            confirmLabel: 'Yes',
            cancelLabel: Translatable::of('cancel', 'local_x'),
            intent: ActionIntent::Danger,
        ))->jsonSerialize();

        self::assertSame(['key' => 'del_title', 'domain' => 'local_x'], $payload['title']);
        self::assertSame('Yes', $payload['confirmLabel']);
        self::assertSame(['key' => 'cancel', 'domain' => 'local_x'], $payload['cancelLabel']);
        self::assertSame('danger', $payload['intent']);
    }

    #[Test]
    public function testSchemaAcceptsAMinimalConfirmation(): void
    {
        $this->assertValidAgainst('Confirmation', new Confirmation(title: 'Delete?', message: 'Sure?'));
    }

    #[Test]
    public function testSchemaAcceptsAFullDangerConfirmation(): void
    {
        $this->assertValidAgainst('Confirmation', new Confirmation(
            title: Translatable::of('del_title', 'local_x'),
            message: 'Sure?',
            confirmLabel: 'Yes',
            cancelLabel: Translatable::of('cancel', 'local_x'),
            intent: ActionIntent::Danger,
        ));
    }

    #[Test]
    public function testSchemaRejectsAConfirmationMissingMessage(): void
    {
        $this->assertInvalidAgainst('Confirmation', ['title' => 'Delete?', 'intent' => 'danger']);
    }

    #[Test]
    public function testSchemaAcceptsAConfirmationWithoutIntent(): void
    {
        $this->assertValidAgainst('Confirmation', ['title' => 'Delete?', 'message' => 'Sure?']);
    }

    #[Test]
    public function testSchemaRejectsAnIntentOutsideTheVocabulary(): void
    {
        $this->assertInvalidAgainst('Confirmation', ['title' => 'Delete?', 'message' => 'Sure?', 'intent' => 'default']);
    }

    #[Test]
    public function testSchemaRejectsTheRemovedVariantKey(): void
    {
        $this->assertInvalidAgainst('Confirmation', ['title' => 'Delete?', 'message' => 'Sure?', 'variant' => 'danger']);
    }

    #[Test]
    public function testSchemaRejectsAnUnknownProperty(): void
    {
        $this->assertInvalidAgainst('Confirmation', [
            'title' => 'Delete?',
            'message' => 'Sure?',
            'extra' => true,
        ]);
    }
}
