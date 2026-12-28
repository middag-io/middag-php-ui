<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Tests\Region;

use InvalidArgumentException;
use Middag\Ui\Region\PollConfig;
use Middag\Ui\Tests\Support\ValidatesAgainstSchema;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * @internal
 */
#[CoversClass(PollConfig::class)]
final class PollConfigTest extends TestCase
{
    use ValidatesAgainstSchema;

    #[Test]
    public function testAnIntervalThatNeverPassesIsRefused(): void
    {
        self::assertSame(1, (new PollConfig('/poll', 1, stopAfterMs: 0))->intervalMs);

        foreach ([[0, null], [-1, null], [1000, -1]] as [$interval, $stopAfter]) {
            self::assertInvalidAgainst('PollConfig', ['endpoint' => '/poll', 'intervalMs' => $interval, 'pauseWhenHidden' => true] + ($stopAfter === null ? [] : ['stopAfterMs' => $stopAfter]));

            try {
                new PollConfig('/poll', $interval, stopAfterMs: $stopAfter);
                self::fail('The interval was accepted.');
            } catch (InvalidArgumentException $exception) {
                self::assertStringContainsString($stopAfter === null ? 'intervalMs' : 'stopAfterMs', $exception->getMessage());
            }
        }
    }

    #[Test]
    public function testIsReadonlyClass(): void
    {
        self::assertTrue((new ReflectionClass(PollConfig::class))->isReadOnly());
    }

    #[Test]
    public function testSerializesMinimal(): void
    {
        $payload = (new PollConfig(endpoint: '/poll', intervalMs: 3000))->jsonSerialize();

        self::assertSame([
            'endpoint' => '/poll',
            'intervalMs' => 3000,
            'pauseWhenHidden' => true,
        ], $payload);
        self::assertArrayNotHasKey('stopAfterMs', $payload);
    }

    #[Test]
    public function testSerializesStopAfterWhenSet(): void
    {
        $payload = (new PollConfig(endpoint: '/poll', intervalMs: 3000, stopAfterMs: 60000, pauseWhenHidden: false))->jsonSerialize();

        self::assertFalse($payload['pauseWhenHidden']);
        self::assertSame(60000, $payload['stopAfterMs']);
    }

    #[Test]
    public function testSchemaAcceptsAMinimalConfig(): void
    {
        $this->assertValidAgainst('PollConfig', new PollConfig(endpoint: '/poll', intervalMs: 3000));
    }

    #[Test]
    public function testSchemaAcceptsAConfigWithStopAfter(): void
    {
        $this->assertValidAgainst('PollConfig', new PollConfig(endpoint: '/poll', intervalMs: 3000, stopAfterMs: 60000, pauseWhenHidden: false));
    }

    #[Test]
    public function testSchemaRejectsAConfigMissingItsEndpoint(): void
    {
        $this->assertInvalidAgainst('PollConfig', ['intervalMs' => 3000, 'pauseWhenHidden' => true]);
    }

    #[Test]
    public function testSchemaRejectsAnUnknownProperty(): void
    {
        $this->assertInvalidAgainst('PollConfig', ['endpoint' => '/poll', 'intervalMs' => 3000, 'pauseWhenHidden' => true, 'transport' => 'sse']);
    }

    #[Test]
    public function testSchemaRejectsANonIntegerInterval(): void
    {
        $this->assertInvalidAgainst('PollConfig', ['endpoint' => '/poll', 'intervalMs' => '3000', 'pauseWhenHidden' => true]);
    }
}
