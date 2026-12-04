<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Tests;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Documentation guard: a guarantee in API-STABILITY.md names its test, so
 * every `tests/...` path the document cites must exist, and the relative links
 * and anchors of the repository documents must resolve.
 *
 * @internal
 */
#[CoversNothing]
final class DocumentationReferencesTest extends TestCase
{
    private const array DOCUMENTS = [
        'README.md',
        'API-STABILITY.md',
        'AGENTS.md',
        'CONTRIBUTING.md',
        'SECURITY.md',
        'UPGRADING.md',
        'docs/index.md',
        'docs/decisions/UI-001-zero-dependency-contracts-package.md',
        'docs/decisions/UI-002-page-contract-composition-model.md',
        'docs/decisions/UI-003-first-party-client-stack.md',
    ];

    #[Test]
    public function everyTestPathCitedInApiStabilityExists(): void
    {
        $cited = $this->citedTestPaths('API-STABILITY.md');
        self::assertGreaterThan(15, count($cited), 'the scan found too few cited tests: it is broken');

        $missing = array_values(array_filter($cited, static fn (string $path): bool => !is_file(self::root() . '/' . $path)));

        self::assertSame([], $missing, 'API-STABILITY.md cites a test file that does not exist');
    }

    #[Test]
    public function aCitedTestPathThatDoesNotExistIsReported(): void
    {
        $paths = $this->testPathsIn('see `tests/Architecture/NoSuchTest.php` and `tests/ReadmeEnumCasesTest.php`');

        self::assertSame(['tests/Architecture/NoSuchTest.php', 'tests/ReadmeEnumCasesTest.php'], $paths);
        self::assertFalse(is_file(self::root() . '/' . $paths[0]));
        self::assertTrue(is_file(self::root() . '/' . $paths[1]));
    }

    #[Test]
    #[DataProvider('documents')]
    public function relativeLinksAndAnchorsResolve(string $document): void
    {
        $broken = [];
        $text = $this->read($document);

        preg_match_all('/\]\(([^)\s]+)\)/', $text, $matches);

        foreach ($matches[1] as $target) {
            if (1 === preg_match('#^(https?:|mailto:)#', $target)) {
                continue;
            }

            [$path, $anchor] = array_pad(explode('#', $target, 2), 2, null);
            $file = '' === $path ? $document : $this->resolve($document, $path);

            if (!file_exists(self::root() . '/' . $file)) {
                $broken[] = $target . ' (no such file)';

                continue;
            }

            if (null !== $anchor && !in_array($anchor, $this->anchors($file), true)) {
                $broken[] = $target . ' (no such heading)';
            }
        }

        self::assertSame([], $broken, $document . ' has links that do not resolve');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function documents(): iterable
    {
        foreach (self::DOCUMENTS as $document) {
            yield $document => [$document];
        }
    }

    #[Test]
    public function theDocsIndexPointsToTheHubAndEveryDecision(): void
    {
        $index = $this->read('docs/index.md');

        self::assertStringContainsString('https://docs.middag.dev/', $index);

        foreach (['UI-001', 'UI-002', 'UI-003'] as $id) {
            self::assertSame(1, count(glob(self::root() . '/docs/decisions/' . $id . '-*.md') ?: []), $id . ' record is missing');
            self::assertStringContainsString('decisions/' . $id . '-', $index, $id . ' is not linked from docs/index.md');
        }
    }

    private static function root(): string
    {
        return dirname(__DIR__);
    }

    private function read(string $path): string
    {
        $text = file_get_contents(self::root() . '/' . $path);
        self::assertIsString($text, $path . ' must be readable');

        return $text;
    }

    /**
     * @return list<string>
     */
    private function citedTestPaths(string $document): array
    {
        return $this->testPathsIn($this->read($document));
    }

    /**
     * @return list<string>
     */
    private function testPathsIn(string $text): array
    {
        preg_match_all('#`(tests/[A-Za-z0-9_/.-]+\.php)`#', $text, $matches);

        return array_values(array_unique($matches[1]));
    }

    private function resolve(string $fromDocument, string $relative): string
    {
        $parts = explode('/', dirname($fromDocument) . '/' . $relative);
        $resolved = [];

        foreach ($parts as $part) {
            if ('' === $part || '.' === $part) {
                continue;
            }

            if ('..' === $part) {
                array_pop($resolved);

                continue;
            }

            $resolved[] = $part;
        }

        return implode('/', $resolved);
    }

    /**
     * @return list<string> the GitHub anchors of the headings of a Markdown file
     */
    private function anchors(string $file): array
    {
        $anchors = [];
        $inFence = false;

        foreach (explode("\n", $this->read($file)) as $line) {
            if (str_starts_with($line, '```')) {
                $inFence = !$inFence;

                continue;
            }

            if ($inFence || 1 !== preg_match('/^#{1,6}\s+(.+?)\s*$/', $line, $heading)) {
                continue;
            }

            $slug = strtolower(str_replace(['`', '*'], '', $heading[1]));
            $slug = (string) preg_replace('/[^\p{L}\p{N}\s-]/u', '', $slug);
            $anchors[] = str_replace(' ', '-', $slug);
        }

        return $anchors;
    }
}
