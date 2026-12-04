<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Tests\Support;

use PhpToken;
use ReflectionClass;
use ReflectionFunction;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionUnionType;

/**
 * Token-level reader of the OSS boundary: the package has no transport, no
 * rendering and no dependency outside its own namespace and the PHP core.
 *
 * Every finding is a short `rule: detail` line, so a test can assert the exact
 * set a file produces.
 *
 * @internal
 */
final class OssBoundaryScanner
{
    private const string OWN_NAMESPACE = 'Middag\Ui\\';

    /** Functions that talk to the HTTP layer, the network or the output buffer. */
    private const array TRANSPORT_FUNCTIONS = [
        'header', 'header_remove', 'headers_sent', 'headers_list', 'setcookie', 'setrawcookie',
        'http_response_code', 'fsockopen', 'pfsockopen', 'stream_socket_client', 'stream_socket_server',
        'printf', 'vprintf', 'readfile', 'fpassthru',
    ];

    /** Function name prefixes that are transport as a family. */
    private const array TRANSPORT_PREFIXES = ['curl_', 'ob_'];

    /** Functions that read a resource by name; a URL argument makes them a network call. */
    private const array URL_READERS = ['file_get_contents', 'file', 'fopen', 'readfile', 'copy'];

    private const array SUPERGLOBALS = [
        '$_GET', '$_POST', '$_REQUEST', '$_COOKIE', '$_SERVER', '$_FILES', '$_SESSION', '$_ENV', '$GLOBALS',
    ];

    /**
     * @return list<string> sorted, de-duplicated findings for one PHP source
     */
    public static function scan(string $code): array
    {
        $tokens = array_values(array_filter(
            PhpToken::tokenize($code),
            static fn (PhpToken $t): bool => !$t->isIgnorable() || $t->is(T_INLINE_HTML),
        ));
        $namespace = self::namespaceOf($tokens);
        $imports = [];
        $findings = [];
        $inUse = false;
        $inNamespace = false;
        $groupPrefix = '';
        $lastImport = '';
        $kind = 'class';
        $count = count($tokens);

        for ($i = 0; $i < $count; ++$i) {
            $token = $tokens[$i];
            $prev = $tokens[$i - 1] ?? null;
            $next = $tokens[$i + 1] ?? null;

            if ($token->is(T_NAMESPACE)) {
                $inNamespace = true;

                continue;
            }

            if ($inNamespace) {
                $inNamespace = !$token->is([';', '{']);

                continue;
            }

            // `use` imports at file level (a closure `use (` and a trait `use` inside a class body are not imports).
            if ($token->is(T_USE) && null !== $next && !$next->is('(') && self::atFileLevel($tokens, $i)) {
                $inUse = true;
                $kind = $next->is(T_FUNCTION) ? 'function' : ($next->is(T_CONST) ? 'const' : 'class');

                continue;
            }

            if ($inUse) {
                if ($token->is(';')) {
                    $inUse = false;
                    $groupPrefix = '';
                    $lastImport = '';

                    continue;
                }

                // `use Prefix\{A, B as C}`: the prefix is followed by a namespace separator.
                if ($token->is([T_NAME_QUALIFIED, T_STRING]) && null !== $next && $next->is(T_NS_SEPARATOR)) {
                    $groupPrefix = ltrim($token->text, '\\') . '\\';

                    if (!self::allowedImport($groupPrefix . 'X', $kind)) {
                        $findings[] = 'import: ' . $groupPrefix . '{...}';
                    }

                    continue;
                }

                if ($token->is(T_STRING) && ($prev?->is(T_AS) ?? false)) {
                    $imports[$token->text] = $lastImport;

                    continue;
                }

                if ($token->is([T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED, T_STRING])) {
                    $full = $groupPrefix . ltrim($token->text, '\\');
                    $lastImport = $full;

                    if ('' === $groupPrefix && !self::allowedImport($full, $kind)) {
                        $findings[] = 'import: ' . $full;
                    }

                    $imports[substr($full, (int) strrpos('\\' . $full, '\\'))] = $full;
                }

                continue;
            }

            // Fully qualified names anywhere in code.
            if ($token->is(T_NAME_FULLY_QUALIFIED)) {
                $full = ltrim($token->text, '\\');

                if (!self::allowedGlobalOrOwn($full, null !== $next && $next->is('('))) {
                    $findings[] = 'inline-name: ' . $full;
                }

                $findings = [...$findings, ...self::transportFindings($full, $tokens, $i)];

                continue;
            }

            if ($token->is(T_NAME_QUALIFIED)) {
                // Resolved against the namespace or an imported alias: both are checked elsewhere.
                continue;
            }

            if ($token->is(T_STRING)) {
                $name = $token->text;
                $isCall = null !== $next && $next->is('(') && !($prev?->is([T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION, T_NEW, T_ATTRIBUTE]) ?? false);
                $classContext = ($prev?->is([T_NEW, T_INSTANCEOF, T_EXTENDS, T_IMPLEMENTS]) ?? false)
                    || ($next?->is(T_DOUBLE_COLON) ?? false);

                if ($classContext && !in_array(strtolower($name), ['self', 'static', 'parent'], true)) {
                    $resolved = $imports[$name] ?? ('' === $namespace ? $name : $namespace . '\\' . $name);

                    if (!self::allowedGlobalOrOwn($resolved, false)) {
                        $findings[] = 'inline-name: ' . $resolved;
                    }
                }

                if ($isCall) {
                    $findings = [...$findings, ...self::transportFindings($name, $tokens, $i)];

                    $isInternalFunction = self::isInternalFunction($name);
                    $isAllowedClass = isset($imports[$name]) || class_exists($name) && (new ReflectionClass($name))->isInternal();

                    if (!$isInternalFunction && !$isAllowedClass && !function_exists($namespace . '\\' . $name)) {
                        $findings[] = 'inline-name: ' . $name . '()';
                    }
                }

                continue;
            }

            if ($token->is(T_ECHO) || $token->is(T_OPEN_TAG_WITH_ECHO)) {
                $findings[] = 'output: echo';
            } elseif ($token->is(T_PRINT)) {
                $findings[] = 'output: print';
            } elseif ($token->is(T_EXIT)) {
                $findings[] = 'exit: ' . strtolower($token->text);
            } elseif ($token->is(T_INLINE_HTML) && '' !== trim($token->text)) {
                $findings[] = 'inline-html: markup outside php tags';
            } elseif ($token->is(T_VARIABLE) && in_array($token->text, self::SUPERGLOBALS, true)) {
                $findings[] = 'superglobal: ' . $token->text;
            }
        }

        $findings = array_values(array_unique($findings));
        sort($findings);

        return $findings;
    }

    /**
     * Declared names of every class-like in a PHP source, fully qualified.
     *
     * @return list<class-string>
     */
    public static function declaredClasses(string $code): array
    {
        $tokens = array_values(array_filter(PhpToken::tokenize($code), static fn (PhpToken $t): bool => !$t->isIgnorable()));
        $namespace = self::namespaceOf($tokens);
        $classes = [];

        foreach ($tokens as $i => $token) {
            if (!$token->is([T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM])) {
                continue;
            }

            $prev = $tokens[$i - 1] ?? null;
            $next = $tokens[$i + 1] ?? null;

            // `Foo::class` and `new class` do not declare a name.
            if (($prev?->is([T_DOUBLE_COLON, T_NEW]) ?? false) || null === $next || !$next->is(T_STRING)) {
                continue;
            }

            /** @var class-string $name */
            $name = ('' === $namespace ? '' : $namespace . '\\') . $next->text;
            $classes[] = $name;
        }

        return $classes;
    }

    /**
     * Methods named `render*` whose declared return type includes `string`.
     *
     * @param class-string $class
     *
     * @return list<string>
     */
    public static function renderMethodsReturningString(string $class): array
    {
        $found = [];

        foreach ((new ReflectionClass($class))->getMethods() as $method) {
            if (!str_starts_with(strtolower($method->getName()), 'render') || $method->getDeclaringClass()->getName() !== $class) {
                continue;
            }

            if (self::returnsString($method)) {
                $found[] = $class . '::' . $method->getName();
            }
        }

        return $found;
    }

    private static function returnsString(ReflectionMethod $method): bool
    {
        $type = $method->getReturnType();
        $types = $type instanceof ReflectionUnionType ? $type->getTypes() : [$type];

        foreach ($types as $part) {
            if ($part instanceof ReflectionNamedType && 'string' === $part->getName()) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param list<PhpToken> $tokens
     *
     * @return list<string>
     */
    private static function transportFindings(string $name, array $tokens, int $index): array
    {
        $next = $tokens[$index + 1] ?? null;

        if (null === $next || !$next->is('(')) {
            return [];
        }

        $function = strtolower(ltrim(strrchr('\\' . $name, '\\'), '\\'));
        $findings = [];

        if (in_array($function, self::TRANSPORT_FUNCTIONS, true)) {
            $findings[] = 'transport: ' . $function . '()';
        }

        foreach (self::TRANSPORT_PREFIXES as $prefix) {
            if (str_starts_with($function, $prefix)) {
                $findings[] = 'transport: ' . $function . '()';
            }
        }

        if (in_array($function, self::URL_READERS, true)) {
            $argument = $tokens[$index + 2] ?? null;

            if (null !== $argument && $argument->is(T_CONSTANT_ENCAPSED_STRING) && 1 === preg_match('~^[\'"][a-z][a-z0-9+.-]*://~i', $argument->text)) {
                $findings[] = 'transport: ' . $function . '() with a url';
            }
        }

        return $findings;
    }

    /**
     * @param list<PhpToken> $tokens
     */
    private static function namespaceOf(array $tokens): string
    {
        foreach ($tokens as $i => $token) {
            if ($token->is(T_NAMESPACE) && isset($tokens[$i + 1]) && $tokens[$i + 1]->is([T_NAME_QUALIFIED, T_STRING])) {
                return $tokens[$i + 1]->text;
            }
        }

        return '';
    }

    /**
     * @param list<PhpToken> $tokens
     */
    private static function atFileLevel(array $tokens, int $index): bool
    {
        $depth = 0;

        for ($i = 0; $i < $index; ++$i) {
            if ($tokens[$i]->is(['{', T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES])) {
                ++$depth;
            } elseif ($tokens[$i]->is('}')) {
                --$depth;
            }
        }

        // A braced `namespace X { ... }` puts imports at depth 1; this package uses the statement form.
        return 0 === $depth;
    }

    private static function allowedImport(string $full, string $kind): bool
    {
        if (str_starts_with($full, self::OWN_NAMESPACE)) {
            return true;
        }

        if (str_contains($full, '\\')) {
            return false;
        }

        return match ($kind) {
            'function' => self::isInternalFunction($full),
            'const' => defined($full),
            default => self::isInternalClass($full),
        };
    }

    /**
     * A resolved name is fine when it is in the package namespace, or a single
     * global segment naming a PHP core class, function or constant.
     */
    private static function allowedGlobalOrOwn(string $full, bool $isCall): bool
    {
        if (str_starts_with($full, self::OWN_NAMESPACE)) {
            return true;
        }

        if (str_contains($full, '\\')) {
            return false;
        }

        return self::isInternalClass($full)
            || ($isCall && self::isInternalFunction($full))
            || (!$isCall && defined($full));
    }

    private static function isInternalClass(string $name): bool
    {
        return (class_exists($name) || interface_exists($name) || enum_exists($name)) && (new ReflectionClass($name))->isInternal();
    }

    private static function isInternalFunction(string $name): bool
    {
        return function_exists($name) && (new ReflectionFunction($name))->isInternal();
    }
}
