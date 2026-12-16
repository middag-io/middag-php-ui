<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Tests\Shared\Enum;

use Middag\Ui\Shared\Enum\NotificationLevel;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversNothing]
final class NotificationLevelTest extends TestCase
{
    #[Test]
    public function allExpectedCasesExist(): void
    {
        $values = array_column(NotificationLevel::cases(), 'value');

        self::assertSame(['success', 'info', 'warning', 'danger'], $values);
    }

    #[Test]
    public function canBeCreatedFromString(): void
    {
        self::assertSame(NotificationLevel::Danger, NotificationLevel::from('danger'));
        self::assertNull(NotificationLevel::tryFrom('nope'));
    }

    #[Test]
    public function theDangerLevelReplacesError(): void
    {
        self::assertNull(NotificationLevel::tryFrom('error'));
    }
}
