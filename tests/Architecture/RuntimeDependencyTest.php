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
 * Architecture guard (UI-001): the package requires only PHP at runtime, so
 * consumers inherit no transitive dependency. Any `require` entry other than
 * `php` fails this test; tooling belongs in `require-dev`.
 *
 * @internal
 */
#[CoversNothing]
final class RuntimeDependencyTest extends TestCase
{
    private const string COMPOSER_JSON = __DIR__ . '/../../composer.json';

    #[Test]
    public function composerRequireHoldsOnlyPhp(): void
    {
        $contents = file_get_contents(self::COMPOSER_JSON);
        $this->assertIsString($contents, 'composer.json must be readable.');

        $manifest = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        $this->assertIsArray($manifest);

        $require = $manifest['require'] ?? [];
        $this->assertIsArray($require);

        $this->assertSame(
            ['php'],
            array_keys($require),
            'middag-io/ui must require only PHP at runtime (UI-001); move tooling to require-dev.'
        );
    }

    #[Test]
    public function srcNamesNoSymfonyClass(): void
    {
        $offenders = [];
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__, 2) . '/src', RecursiveDirectoryIterator::SKIP_DOTS));

        /** @var SplFileInfo $file */
        foreach ($files as $file) {
            if ('php' === $file->getExtension() && str_contains((string) file_get_contents($file->getPathname()), 'Symfony\\')) {
                $offenders[] = $file->getPathname();
            }
        }

        $this->assertSame([], $offenders, 'middag-io/ui uses no Symfony component (API-STABILITY.md, Relation to Symfony).');
    }
}
