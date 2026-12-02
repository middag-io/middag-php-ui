<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      Michael Meneses <michael@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Tests\Schema;

use Middag\Ui\Envelope\Contract\ContractEnvelopeInterface;
use Middag\Ui\Schema\SchemaRegistry;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Every published bundle has a `$id` under `/schemas/ui/<MAJOR>/`, so each
 * MAJOR of the wire contract lives at a URL of its own, and the committed
 * files in schema/ carry the same `$id` as the registry.
 *
 * @internal
 */
#[CoversClass(SchemaRegistry::class)]
final class SchemaIdTest extends TestCase
{
    private const string EXPECTED_BASE = 'https://ui-docs.middag.io/schemas/ui/2/';

    #[Test]
    public function idBaseCarriesTheMajorVersionInThePath(): void
    {
        self::assertSame(self::EXPECTED_BASE, SchemaRegistry::ID_BASE);
        self::assertStringEndsWith('/schemas/ui/' . ContractEnvelopeInterface::VERSION . '/', SchemaRegistry::ID_BASE);
    }

    #[Test]
    public function everyBundleIdIsTheBasePlusItsFileName(): void
    {
        $bundles = SchemaRegistry::bundles();
        self::assertNotEmpty($bundles);

        foreach ($bundles as $file => $bundle) {
            self::assertSame(self::EXPECTED_BASE . $file, $bundle['$id'] ?? null, $file);
        }
    }

    #[Test]
    public function everyCommittedSchemaFileCarriesTheVersionedId(): void
    {
        foreach (array_keys(SchemaRegistry::bundles()) as $file) {
            $path = dirname(__DIR__, 2) . '/schema/' . $file;
            self::assertFileExists($path);

            /** @var array<string, mixed> $schema */
            $schema = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
            self::assertSame(self::EXPECTED_BASE . $file, $schema['$id'] ?? null, $file);
        }
    }
}
