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

use Middag\Ui\Region\Fragment;
use PhpToken;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use ReflectionMethod;
use SplFileInfo;

/**
 * API-STABILITY.md promises that every type in src/ carries exactly one of
 * `@api` or `@internal`, and that the types it names as `@internal` (such as
 * `Schema/` and `Shared/Concerns/ProvidesJsonSchema`) are `@internal`. A type with both tags, with neither, or an excluded type
 * tagged `@api` fails here. It also promises that `jsonSchema()` is part of the
 * `@api` surface, so the method itself carries `@api` on every `@api` type
 * that has one. Parameter names of `@api` methods are part of the contract,
 * and they are camelCase: none carries an underscore.
 *
 * @internal
 */
#[CoversNothing]
final class ApiStabilityTagTest extends TestCase
{
    /**
     * Types that API-STABILITY.md declares `@internal`, as path prefixes under src/.
     */
    private const array INTERNAL_PREFIXES = [
        'Schema/',
        'Shared/Concerns/ProvidesJsonSchema.php',
        'Shared/Concerns/AssertsStringList.php',
        'Page/Contract/PageMetaInterface.php',
        'Block/Contract/LayoutDescriptorInterface.php',
        'Form/FormStep.php',
        'Region/Fragment.php',
        'Region/RegionUpdate.php',
        'Action/ActionResult.php',
        'Shared/Enum/FragmentKind.php',
        'Shared/Enum/RegionUpdateMode.php',
    ];

    #[Test]
    public function everyTypeInSrcCarriesExactlyOneStabilityTag(): void
    {
        $types = $this->typesInSrc();
        self::assertNotEmpty($types, 'no type found in src/: the scan is broken');

        $violations = [];
        foreach ($types as $type) {
            $api = 1 === preg_match('/@api\b/', $type['doc']);
            $internal = 1 === preg_match('/@internal\b/', $type['doc']);

            if ($api === $internal) {
                $violations[] = $type['name'] . ($api ? ' has both @api and @internal' : ' has neither @api nor @internal');
            }
        }

        self::assertSame([], $violations, 'every type in src/ must carry exactly one of @api / @internal');
    }

    #[Test]
    public function typesDeclaredInternalInApiStabilityAreNotTaggedApi(): void
    {
        $leaks = [];
        foreach ($this->typesInSrc() as $type) {
            foreach (self::INTERNAL_PREFIXES as $prefix) {
                if (str_starts_with($type['path'], $prefix) && 1 === preg_match('/@api\b/', $type['doc'])) {
                    $leaks[] = $type['name'];
                }
            }
        }

        self::assertSame([], $leaks, 'declared @internal in API-STABILITY.md but tagged @api');
    }

    #[Test]
    public function everyTypeInTheProvisionalTableExistsAndCarriesTheProvisionalMark(): void
    {
        $listed = $this->provisionalTypes();
        self::assertCount(6, $listed, 'the Provisional wire shapes table must list the six provisional types');

        $violations = [];
        foreach ($listed as $name) {
            $doc = $this->docOfType($name);
            if (null === $doc) {
                $violations[] = $name . ' is listed but does not exist';

                continue;
            }

            if (1 !== preg_match('/@internal\b/', $doc) || 1 === preg_match('/@api\b/', $doc)) {
                $violations[] = $name . ' must carry @internal and not @api';
            }

            if (1 !== preg_match('/outside the support promise/i', $doc)) {
                $violations[] = $name . ' must say in its docblock that it is outside the support promise';
            }
        }

        self::assertSame([], $violations);
    }

    #[Test]
    public function aListedTypeThatDoesNotExistFailsTheProvisionalCheck(): void
    {
        self::assertNull($this->docOfType('Middag\Ui\Region\NoSuchProvisionalShape'));
        self::assertNotNull($this->docOfType(Fragment::class));
    }

    #[Test]
    public function provisionalTypesAreAlsoInTheInternalPrefixList(): void
    {
        foreach ($this->provisionalTypes() as $name) {
            $path = str_replace('\\', '/', substr($name, strlen('Middag\Ui\\'))) . '.php';
            self::assertContains($path, self::INTERNAL_PREFIXES, $name);
        }
    }

    #[Test]
    public function jsonSchemaIsTaggedApiOnEveryApiTypeThatHasIt(): void
    {
        $checked = 0;
        $violations = [];

        foreach ($this->typesInSrc() as $type) {
            if (1 !== preg_match('/@api\b/', $type['doc']) || !class_exists($type['name']) && !enum_exists($type['name'])) {
                continue;
            }

            $class = new ReflectionClass($type['name']);
            if (!$class->hasMethod('jsonSchema')) {
                continue;
            }

            ++$checked;
            $doc = $class->getMethod('jsonSchema')->getDocComment();
            if (false === $doc || 1 !== preg_match('/@api\b/', $doc)) {
                $violations[] = $type['name'];
            }
        }

        self::assertGreaterThan(50, $checked, 'the scan found too few jsonSchema() methods: it is broken');
        self::assertSame([], $violations, 'jsonSchema() of an @api type must carry a method-level @api tag');
    }

    #[Test]
    public function parameterNamesOfApiMethodsHaveNoUnderscore(): void
    {
        $checked = 0;
        $violations = [];

        foreach ($this->typesInSrc() as $type) {
            if (1 !== preg_match('/@api\b/', $type['doc'])) {
                continue;
            }

            $class = new ReflectionClass($type['name']);
            foreach ($class->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                if ($method->getDeclaringClass()->getName() !== $class->getName()) {
                    continue;
                }

                foreach ($method->getParameters() as $parameter) {
                    ++$checked;
                    if (str_contains($parameter->getName(), '_')) {
                        $violations[] = sprintf('%s::%s($%s)', $class->getName(), $method->getName(), $parameter->getName());
                    }
                }
            }
        }

        self::assertGreaterThan(100, $checked, 'the scan found too few parameters: it is broken');
        self::assertSame([], $violations, 'parameter names of @api methods are part of the contract and use camelCase');
    }

    /**
     * The PHP types of the "Provisional wire shapes" table of API-STABILITY.md,
     * as fully qualified names.
     *
     * @return list<class-string|string>
     */
    private function provisionalTypes(): array
    {
        $doc = file_get_contents(dirname(__DIR__, 2) . '/API-STABILITY.md');
        self::assertIsString($doc);

        $start = strpos($doc, '### Provisional wire shapes');
        self::assertNotFalse($start, 'the Provisional wire shapes section is missing from API-STABILITY.md');

        $types = [];
        $inTable = false;
        foreach (explode("\n", substr($doc, $start + 1)) as $line) {
            if (str_starts_with($line, '###')) {
                break;
            }

            if (!str_starts_with($line, '|')) {
                if ($inTable) {
                    break;
                }

                continue;
            }

            $inTable = true;
            $cells = explode(' | ', trim($line, "| \t"));
            if (1 === preg_match('/^`([A-Za-z\\\]+)`$/', trim($cells[1] ?? ''), $match) && str_contains($match[1], '\\')) {
                $types[] = 'Middag\Ui\\' . $match[1];
            }
        }

        return $types;
    }

    /**
     * The docblock of a class-like type, '' when it has none, null when the type does not exist.
     */
    private function docOfType(string $name): ?string
    {
        if (!class_exists($name) && !enum_exists($name) && !interface_exists($name)) {
            return null;
        }

        return (new ReflectionClass($name))->getDocComment() ?: '';
    }

    /**
     * @return list<array{name: string, path: string, doc: string}>
     */
    private function typesInSrc(): array
    {
        $src = dirname(__DIR__, 2) . '/src';
        $types = [];
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($src, RecursiveDirectoryIterator::SKIP_DOTS));

        /** @var SplFileInfo $file */
        foreach ($files as $file) {
            if ('php' !== $file->getExtension()) {
                continue;
            }

            $code = (string) file_get_contents($file->getPathname());
            if (1 !== preg_match('/^namespace ([^;]+);/m', $code, $namespace)) {
                continue;
            }

            foreach ($this->declarationsIn($code) as $declaration) {
                $types[] = [
                    'name' => $namespace[1] . '\\' . $declaration['name'],
                    'path' => substr($file->getPathname(), strlen($src) + 1),
                    'doc' => $declaration['doc'],
                ];
            }
        }

        return $types;
    }

    /**
     * Finds every class-like declaration with the PHP tokenizer, so a type
     * without a docblock is still found (its doc is then the empty string).
     *
     * @return list<array{name: string, doc: string}>
     */
    private function declarationsIn(string $code): array
    {
        $tokens = array_values(array_filter(
            PhpToken::tokenize($code),
            static fn (PhpToken $token): bool => !$token->is([T_WHITESPACE, T_COMMENT]),
        ));
        $declarations = [];

        foreach ($tokens as $index => $token) {
            if (!$token->is([T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM])) {
                continue;
            }

            $previous = $tokens[$index - 1] ?? null;
            $next = $tokens[$index + 1] ?? null;
            // Skip Foo::class, new class {...} and anonymous classes.
            if ($previous?->is([T_DOUBLE_COLON, T_NEW]) || !$next?->is(T_STRING)) {
                continue;
            }

            $declarations[] = ['name' => $next->text, 'doc' => $this->docBefore($tokens, $index)];
        }

        return $declarations;
    }

    /**
     * Returns the docblock directly before a declaration, skipping modifiers
     * and attributes, or '' when there is none.
     *
     * @param list<PhpToken> $tokens
     */
    private function docBefore(array $tokens, int $declaration): string
    {
        $cursor = $declaration - 1;
        while ($cursor >= 0) {
            $token = $tokens[$cursor];
            if ($token->is([T_FINAL, T_ABSTRACT, T_READONLY])) {
                --$cursor;

                continue;
            }

            if ($token->is(']')) {
                $depth = 0;
                for (; $cursor >= 0; --$cursor) {
                    if ($tokens[$cursor]->is('[')) {
                        ++$depth;
                    } elseif ($tokens[$cursor]->is(']')) {
                        --$depth;
                    } elseif ($tokens[$cursor]->is(T_ATTRIBUTE)) {
                        // T_ATTRIBUTE "#[" opens one bracket that no "[" token matched.
                        ++$depth;
                    }

                    if (0 === $depth) {
                        break;
                    }
                }
                --$cursor;

                continue;
            }

            return $token->is(T_DOC_COMMENT) ? $token->text : '';
        }

        return '';
    }
}
