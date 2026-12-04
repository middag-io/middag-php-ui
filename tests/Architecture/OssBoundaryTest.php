<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Tests\Architecture;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * UI-001: the package has no transport and no rendering. It imports nothing
 * but its own namespace and the PHP core classes, so no transport, host or
 * rendering library can be reached from `src/`, and no public method named
 * `render...` returns a string of markup.
 *
 * @internal
 */
#[CoversNothing]
final class OssBoundaryTest extends TestCase
{
    #[Test]
    public function srcImportsOnlyItsOwnNamespaceAndPhpCoreClasses(): void
    {
        $offenders = [];

        foreach ($this->sources() as $path => $code) {
            preg_match_all('/^use ([^;]+);/m', $code, $matches);

            foreach ($matches[1] as $import) {
                if (!str_starts_with($import, 'Middag\Ui\\') && str_contains($import, '\\')) {
                    $offenders[] = $path . ' imports ' . $import;
                }
            }
        }

        self::assertSame([], $offenders, 'src/ must import only Middag\Ui\ and PHP core classes (no transport, host or renderer).');
    }

    #[Test]
    public function noPublicRenderMethodReturnsAString(): void
    {
        $offenders = [];

        foreach ($this->sources() as $path => $code) {
            if (1 === preg_match('/function\s+render\w*\s*\([^)]*\)\s*:\s*\??string\b/i', $code)) {
                $offenders[] = $path;
            }
        }

        self::assertSame([], $offenders, 'no ui contract produces markup: a renderer returns RendererOutput, not a string.');
    }

    #[Test]
    public function theScanSeesTheSource(): void
    {
        self::assertGreaterThan(100, count($this->sources()));
    }

    /**
     * @return array<string, string> file path (relative to src/) => code
     */
    private function sources(): array
    {
        $src = dirname(__DIR__, 2) . '/src';
        $sources = [];
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($src, RecursiveDirectoryIterator::SKIP_DOTS));

        /** @var SplFileInfo $file */
        foreach ($files as $file) {
            if ('php' === $file->getExtension()) {
                $sources[substr($file->getPathname(), strlen($src) + 1)] = (string) file_get_contents($file->getPathname());
            }
        }

        return $sources;
    }
}
