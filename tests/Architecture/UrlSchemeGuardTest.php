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

use InvalidArgumentException;
use Middag\Ui\Shared\UrlSchemeGuard;
use Middag\Ui\Tests\Fixtures\UrlGuard\GuardedUrlField;
use Middag\Ui\Tests\Fixtures\UrlGuard\UnguardedUrlBuilder;
use Middag\Ui\Tests\Fixtures\UrlGuard\UnguardedUrlField;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use ReflectionEnum;
use ReflectionFunctionAbstract;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionParameter;
use ReflectionType;
use ReflectionUnionType;
use Throwable;

/**
 * Every URL field of the contract refuses `javascript:`, `data:` and
 * `vbscript:`. The scan reflects over each concrete class in `src/`, takes the
 * parameters of the public constructor and of the public methods whose name
 * matches `/href|url/i`, calls each one with an unsafe URL and requires an
 * {@see InvalidArgumentException}. A new URL parameter without a guard fails
 * here, and the fixture classes prove that the scan reports one.
 *
 * Interfaces and abstract methods are not probed: the class that implements
 * them is. The guard itself is not probed either.
 *
 * @internal
 */
#[CoversNothing]
final class UrlSchemeGuardTest extends TestCase
{
    private const string URL_NAME = '/href|url/i';

    /** The unsafe values every probe sends. */
    private const array UNSAFE = ['javascript:alert(1)', ' JaVaScRiPt:x', 'data:text/html,x', 'vbscript:x'];

    /** Parameters the scan probed in `src/`, so a broken scan cannot pass as an empty one. */
    private const int MINIMUM_PROBED = 14;

    #[Test]
    public function everyUrlParameterInSrcRejectsAnUnsafeScheme(): void
    {
        $probed = [];
        $unguarded = [];

        foreach ($this->classesInSrc() as $class) {
            foreach ($this->probe($class) as $result) {
                $probed[] = $result['name'];
                if ($result['problem'] !== null) {
                    $unguarded[] = $result['name'] . ': ' . $result['problem'];
                }
            }
        }

        self::assertGreaterThanOrEqual(self::MINIMUM_PROBED, count($probed), 'the scan probed too few URL parameters: it is broken (' . implode(', ', $probed) . ')');
        self::assertSame([], $unguarded, "a URL parameter must go through Middag\\Ui\\Shared\\UrlSchemeGuard:\n" . implode("\n", $unguarded));
    }

    #[Test]
    public function aNewUnguardedUrlFieldIsReported(): void
    {
        foreach ([UnguardedUrlField::class => 'docsUrl', UnguardedUrlBuilder::class => 'href'] as $class => $parameter) {
            $problems = array_filter(
                $this->probe($class),
                static fn (array $result): bool => $result['problem'] !== null,
            );

            self::assertCount(1, $problems, $class . ' must be reported');
            self::assertStringContainsString('$' . $parameter, array_values($problems)[0]['name']);
        }
    }

    #[Test]
    public function aGuardedUrlFieldIsNotReported(): void
    {
        $results = $this->probe(GuardedUrlField::class);

        self::assertCount(1, $results);
        self::assertNull($results[0]['problem']);
    }

    /**
     * @param class-string $class
     *
     * @return list<array{name: string, problem: null|string}>
     */
    private function probe(string $class): array
    {
        $reflection = new ReflectionClass($class);
        $results = [];

        $constructor = $reflection->getConstructor();
        if ($constructor instanceof ReflectionMethod && $constructor->isPublic()) {
            foreach ($this->urlParameters($constructor) as $parameter) {
                $results[] = $this->probeParameter($class, $constructor, $parameter, null);
            }
        }

        foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if ($method->isConstructor() || $method->isAbstract() || $method->getDeclaringClass()->getName() !== $class) {
                continue;
            }

            foreach ($this->urlParameters($method) as $parameter) {
                $results[] = $this->probeParameter($class, $method, $parameter, $method->isStatic() ? null : $this->instanceOf($reflection));
            }
        }

        return $results;
    }

    /**
     * @param class-string $class
     *
     * @return array{name: string, problem: null|string}
     */
    private function probeParameter(string $class, ReflectionMethod $method, ReflectionParameter $parameter, ?object $instance): array
    {
        $name = sprintf('%s::%s($%s)', $class, $method->getName(), $parameter->getName());

        if (!$method->isStatic() && !$method->isConstructor() && $instance === null) {
            return ['name' => $name, 'problem' => 'no instance could be built to probe the method'];
        }

        try {
            $this->invoke($class, $method, $parameter, '/path', $instance);
        } catch (Throwable $throwable) {
            return ['name' => $name, 'problem' => 'a safe URL was refused: ' . $throwable->getMessage()];
        }

        foreach (self::UNSAFE as $url) {
            try {
                $this->invoke($class, $method, $parameter, $url, $instance);
            } catch (InvalidArgumentException) {
                continue;
            } catch (Throwable $e) {
                return ['name' => $name, 'problem' => sprintf('"%s" raised %s, not InvalidArgumentException', $url, $e::class)];
            }

            return ['name' => $name, 'problem' => sprintf('"%s" was accepted', $url)];
        }

        return ['name' => $name, 'problem' => null];
    }

    /**
     * @param class-string $class
     */
    private function invoke(string $class, ReflectionMethod $method, ReflectionParameter $target, string $url, ?object $instance): void
    {
        $arguments = [];
        foreach ($method->getParameters() as $parameter) {
            $arguments[$parameter->getName()] = $parameter->getPosition() === $target->getPosition()
                ? $url
                : $this->valueFor($parameter);
        }

        if ($method->isConstructor()) {
            (new ReflectionClass($class))->newInstanceArgs($arguments);

            return;
        }

        $method->invokeArgs($instance, $arguments);
    }

    /**
     * An object to call an instance method on: a public constructor, or else a
     * public static factory that returns the class and takes no URL.
     *
     * @param ReflectionClass<object> $class
     */
    private function instanceOf(ReflectionClass $class): ?object
    {
        $constructor = $class->getConstructor();
        if (!$constructor instanceof ReflectionMethod || $constructor->isPublic()) {
            return $class->newInstanceArgs($this->valuesFor($constructor));
        }

        foreach ($class->getMethods(ReflectionMethod::IS_PUBLIC | ReflectionMethod::IS_STATIC) as $factory) {
            $returns = $factory->getReturnType();
            if (!$factory->isStatic() || !$returns instanceof ReflectionNamedType || !in_array($returns->getName(), ['static', 'self', $class->getName()], true)) {
                continue;
            }

            if ($this->urlParameters($factory) !== []) {
                continue;
            }

            $instance = $factory->invokeArgs(null, $this->valuesFor($factory));
            if (is_object($instance)) {
                return $instance;
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function valuesFor(?ReflectionFunctionAbstract $function): array
    {
        $values = [];
        foreach ($function?->getParameters() ?? [] as $parameter) {
            $values[$parameter->getName()] = $this->valueFor($parameter);
        }

        return $values;
    }

    /**
     * The URL-looking parameters of a function that can carry a string.
     *
     * @return list<ReflectionParameter>
     */
    private function urlParameters(ReflectionFunctionAbstract $function): array
    {
        return array_values(array_filter(
            $function->getParameters(),
            fn (ReflectionParameter $parameter): bool => preg_match(self::URL_NAME, $parameter->getName()) === 1 && $this->acceptsString($parameter),
        ));
    }

    private function acceptsString(ReflectionParameter $parameter): bool
    {
        $type = $parameter->getType();
        if (!$type instanceof ReflectionType) {
            return true;
        }

        $names = $type instanceof ReflectionUnionType
            ? array_map(static fn (ReflectionNamedType $t): string => $t->getName(), array_filter($type->getTypes(), static fn (mixed $t): bool => $t instanceof ReflectionNamedType))
            : ($type instanceof ReflectionNamedType ? [$type->getName()] : []);

        return array_intersect($names, ['string', 'mixed']) !== [];
    }

    /** A value for a parameter that is not the one under probe: its default, else a minimal one of its type. */
    private function valueFor(ReflectionParameter $parameter): mixed
    {
        if ($parameter->isDefaultValueAvailable()) {
            return $parameter->getDefaultValue();
        }

        $type = $parameter->getType();
        $candidates = $type instanceof ReflectionUnionType ? $type->getTypes() : ($type instanceof ReflectionType ? [$type] : []);

        $named = array_values(array_filter($candidates, static fn (mixed $t): bool => $t instanceof ReflectionNamedType));
        $names = array_map(static fn (ReflectionNamedType $t): string => $t->getName(), $named);

        foreach (['string' => 'x', 'array' => [], 'int' => 1, 'float' => 1.0, 'bool' => false, 'mixed' => 'x'] as $builtin => $value) {
            if (in_array($builtin, $names, true)) {
                return $value;
            }
        }

        if (!$type instanceof ReflectionType) {
            return 'x';
        }

        foreach ($names as $name) {
            if (enum_exists($name)) {
                return (new ReflectionEnum($name))->getCases()[0]->getValue();
            }

            if (class_exists($name)) {
                $object = new ReflectionClass($name);

                return $object->newInstanceArgs($this->valuesFor($object->getConstructor()));
            }
        }

        self::fail('cannot synthesize a value for $' . $parameter->getName() . ': extend the scan');
    }

    /**
     * @return list<class-string>
     */
    private function classesInSrc(): array
    {
        $root = dirname(__DIR__, 2) . '/src';
        $classes = [];

        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS));
        foreach ($files as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $relative = substr($file->getPathname(), strlen($root) + 1, -4);
            $name = 'Middag\Ui\\' . str_replace('/', '\\', $relative);

            if (!class_exists($name) || $name === UrlSchemeGuard::class) {
                continue;
            }

            $reflection = new ReflectionClass($name);
            if ($reflection->isAbstract() || $reflection->isEnum() || $reflection->isInterface() || $reflection->isTrait()) {
                continue;
            }

            $classes[] = $name;
        }

        sort($classes);

        return $classes;
    }
}
