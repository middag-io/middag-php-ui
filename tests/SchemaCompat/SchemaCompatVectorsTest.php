<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Tests\SchemaCompat;

use Middag\Ui\Tests\Support\SchemaCompat\SchemaBreak;
use Middag\Ui\Tests\Support\SchemaCompat\SchemaComparer;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Runs the shared conformance vectors (tests/Fixtures/SchemaCompat/vectors)
 * through the comparer. The vectors are plain JSON so that other
 * implementations of the compat rules can run the same set.
 *
 * @internal
 */
#[CoversNothing]
final class SchemaCompatVectorsTest extends TestCase
{
    private const string VECTORS = __DIR__ . '/../Fixtures/SchemaCompat/vectors';

    #[Test]
    #[DataProvider('vectors')]
    public function comparerGivesTheExpectedVerdict(string $directory): void
    {
        $base = $this->read($directory . '/base.json');
        $next = $this->read($directory . '/next.json');
        $expected = $this->read($directory . '/expected.json');

        $diff = (new SchemaComparer())->diff($base, $next);

        if ($diff['breaks'] !== []) {
            $verdict = 'break';
            $kinds = $diff['breaks'];
        } elseif ($diff['additions'] !== []) {
            $verdict = 'addition';
            $kinds = $diff['additions'];
        } else {
            $verdict = 'none';
            $kinds = [];
        }

        $kinds = array_values(array_unique(array_map(static fn (SchemaBreak $found): string => $found->kind, $kinds)));
        sort($kinds);

        self::assertSame($expected['verdict'], $verdict, basename($directory) . ': verdict');
        self::assertSame($expected['kinds'], $kinds, basename($directory) . ': kinds');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function vectors(): iterable
    {
        $directories = glob(self::VECTORS . '/*', GLOB_ONLYDIR);
        self::assertNotFalse($directories);
        self::assertNotSame([], $directories, 'no vector found');
        sort($directories);

        foreach ($directories as $directory) {
            yield $directory => [$directory];
        }
    }

    #[Test]
    public function everyRuleOfTheGateHasAVector(): void
    {
        $names = array_map(basename(...), array_keys(iterator_to_array(self::vectors())));

        foreach ([
            'control-enum-new-value', 'open-enum-new-value', 'enum-without-annotation-new-value',
            'enum-value-removed', 'def-removed', 'property-removed', 'newly-required', 'type-changed',
            'type-added', 'additional-properties-tightened', 'property-names-added',
            'policy-control-to-open', 'policy-open-to-control', 'description-change',
            'new-optional-property', 'new-def', 'type-widened', 'allof-if-then-new-value',
            'allof-if-then-existing-value', 'oneof-alternative-overlapping', 'oneof-alternative-disjoint',
            'anyof-alternative-added',
        ] as $rule) {
            self::assertContains($rule, $names, 'missing vector ' . $rule);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function read(string $file): array
    {
        $decoded = json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded, $file);

        return $decoded;
    }
}
