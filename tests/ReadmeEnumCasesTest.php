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
use ReflectionEnum;

/**
 * Documentation guard: every `Enum::Case` reference inside a README code block
 * must resolve to a real case of a real enum under the Middag\Ui namespace.
 *
 * @internal
 */
#[CoversNothing]
final class ReadmeEnumCasesTest extends TestCase
{
    /**
     * Classes whose `Class::CONSTANT` references in the README are not enum
     * cases. Every other `Name::Case` must resolve to an enum under src/.
     *
     * @var list<string>
     */
    private const array NON_ENUM_CLASSES = [];

    #[Test]
    public function readmeReferencesAtLeastOneEnumCase(): void
    {
        $this->assertNotSame([], iterator_to_array(self::referenceProvider()));
    }

    #[Test]
    #[DataProvider('referenceProvider')]
    public function readmeEnumCaseExists(string $enumClass, string $case): void
    {
        $this->assertTrue(enum_exists($enumClass), $enumClass . ' is not an enum.');
        $this->assertTrue(
            (new ReflectionEnum($enumClass))->hasCase($case),
            sprintf('README references %s::%s, which is not a case.', $enumClass, $case)
        );
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function referenceProvider(): iterable
    {
        $readme = file_get_contents(__DIR__ . '/../README.md');
        self::assertIsString($readme);

        preg_match_all('/```php\R(.*?)```/s', $readme, $blocks);

        $enums = [];
        foreach (glob(__DIR__ . '/../src/{,*/,*/*/}*.php', GLOB_BRACE) ?: [] as $file) {
            $code = (string) file_get_contents($file);
            if (preg_match('/^namespace\s+([^;]+);/m', $code, $ns) === 1
                && preg_match('/^enum\s+(\w+)/m', $code, $name) === 1) {
                $enums[$name[1]] = $ns[1] . '\\' . $name[1];
            }
        }

        $seen = [];
        foreach ($blocks[1] as $block) {
            preg_match_all('/\b([A-Z]\w*)::([A-Z]\w*)\b(?!\s*\()/', $block, $m, PREG_SET_ORDER);
            foreach ($m as [, $short, $case]) {
                if (\in_array($short, self::NON_ENUM_CLASSES, true) || isset($seen[$short . '::' . $case])) {
                    continue;
                }
                $seen[$short . '::' . $case] = true;

                // An unresolved name is yielded as is, so a typo fails the test.
                yield $short . '::' . $case => [$enums[$short] ?? $short, $case];
            }
        }
    }
}
