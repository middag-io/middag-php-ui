<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2027 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Tests\Architecture;

use Middag\Ui\Tests\Fixtures\OssBoundary\RenderReturnsString;
use Middag\Ui\Tests\Support\OssBoundaryScanner;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * UI-001: the package has no transport and no rendering. `src/` reaches
 * nothing but its own namespace and the PHP core (imports and inline names
 * alike), never touches HTTP, the network, output or the request superglobals,
 * and has no method named `render...` that returns a string of markup.
 *
 * The scan reads tokens, not text. Each rule is proved on a negative fixture
 * under `tests/Fixtures/OssBoundary/` that `src/` never loads.
 *
 * @internal
 */
#[CoversNothing]
final class OssBoundaryTest extends TestCase
{
    #[Test]
    public function srcHasNoNameOutsideItsOwnNamespaceAndPhpCore(): void
    {
        self::assertSame([], $this->srcFindings(['import', 'inline-name']), 'src/ must reach only Middag\Ui\ and PHP core classes, functions and constants (no transport, host or renderer).');
    }

    #[Test]
    public function srcHasNoTransportOutputOrSuperglobals(): void
    {
        self::assertSame([], $this->srcFindings(['transport', 'output', 'exit', 'inline-html', 'superglobal']), 'src/ builds data: it sends nothing, prints nothing and reads no request state.');
    }

    #[Test]
    public function noClassInSrcHasARenderMethodReturningAString(): void
    {
        $offenders = [];

        foreach ($this->sources() as $code) {
            foreach (OssBoundaryScanner::declaredClasses($code) as $class) {
                $offenders = [...$offenders, ...OssBoundaryScanner::renderMethodsReturningString($class)];
            }
        }

        self::assertSame([], $offenders, 'no ui contract produces markup: a renderer returns RendererOutput, not a string.');
    }

    #[Test]
    public function theScanSeesTheSource(): void
    {
        self::assertGreaterThan(100, count($this->sources()));

        $classes = 0;

        foreach ($this->sources() as $code) {
            $classes += count(OssBoundaryScanner::declaredClasses($code));
        }

        self::assertGreaterThan(100, $classes);
    }

    /**
     * @param list<string> $expected
     */
    #[Test]
    #[DataProvider('violatingFixtures')]
    public function eachRuleFailsOnItsNegativeFixture(string $fixture, array $expected): void
    {
        $actual = OssBoundaryScanner::scan($this->fixture($fixture));
        sort($expected);

        self::assertSame($expected, $actual);
    }

    /**
     * @return iterable<string, array{string, list<string>}>
     */
    public static function violatingFixtures(): iterable
    {
        yield 'inline fully qualified names' => ['InlineFullyQualifiedNames.php', [
            'inline-name: ' . NullLogger::class,
            'inline-name: Symfony\Component\HttpFoundation\Response',
            'inline-name: Vendor\Thing',
            'inline-name: core\output\renderer',
            'inline-name: wpdb',
        ]];

        yield 'vendor imports' => ['ImportsVendorClass.php', [
            'import: ' . LoggerInterface::class,
            'import: Symfony\Component\HttpFoundation\{...}',
        ]];

        yield 'unqualified global names' => ['UnqualifiedGlobalNames.php', [
            'inline-name: has_capability()',
            'inline-name: moodle_base',
            'inline-name: moodle_page',
            'inline-name: moodle_url',
        ]];

        yield 'transport calls' => ['TransportCalls.php', [
            'transport: curl_exec()',
            'transport: curl_init()',
            'transport: file_get_contents() with a url',
            'transport: fsockopen()',
            'transport: header()',
            'transport: header_remove()',
            'transport: headers_sent()',
            'transport: http_response_code()',
            'transport: ob_get_clean()',
            'transport: ob_start()',
            'transport: printf()',
            'transport: setcookie()',
            'transport: setrawcookie()',
            'transport: stream_socket_client()',
        ]];

        yield 'output statements and exit' => ['OutputStatements.php', [
            'exit: die',
            'exit: exit',
            'output: echo',
            'output: print',
        ]];

        yield 'superglobals' => ['Superglobals.php', [
            'superglobal: $GLOBALS',
            'superglobal: $_COOKIE',
            'superglobal: $_ENV',
            'superglobal: $_FILES',
            'superglobal: $_GET',
            'superglobal: $_POST',
            'superglobal: $_REQUEST',
            'superglobal: $_SERVER',
            'superglobal: $_SESSION',
        ]];

        yield 'markup outside the php tags' => ['InlineHtml.php', [
            'inline-html: markup outside php tags',
        ]];
    }

    #[Test]
    public function aFileThatKeepsToThePackageAndPhpCorePasses(): void
    {
        self::assertSame([], OssBoundaryScanner::scan($this->fixture('CleanPackageCode.php')));
    }

    #[Test]
    public function aRenderMethodReturningAStringIsFoundByReflection(): void
    {
        $base = RenderReturnsString::class;

        self::assertSame(
            [$base . '::render', $base . '::renderEither', $base . '::renderMaybe'],
            $this->sorted(OssBoundaryScanner::renderMethodsReturningString($base)),
        );
        self::assertContains($base, OssBoundaryScanner::declaredClasses($this->fixture('RenderReturnsString.php')));
    }

    /**
     * @param list<string> $rules rule prefixes to keep
     *
     * @return list<string>
     */
    private function srcFindings(array $rules): array
    {
        $found = [];

        foreach ($this->sources() as $path => $code) {
            foreach (OssBoundaryScanner::scan($code) as $finding) {
                if (in_array(strstr($finding, ':', true), $rules, true)) {
                    $found[] = $path . ' ' . $finding;
                }
            }
        }

        return $found;
    }

    private function fixture(string $name): string
    {
        return (string) file_get_contents(__DIR__ . '/../Fixtures/OssBoundary/' . $name);
    }

    /**
     * @param list<string> $values
     *
     * @return list<string>
     */
    private function sorted(array $values): array
    {
        sort($values);

        return $values;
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
