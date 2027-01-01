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

use InvalidArgumentException;
use Middag\Ui\Action\ActionTarget;
use Middag\Ui\Schema\SchemaRegistry;
use Middag\Ui\Shared\UrlSchemeGuard;
use Middag\Ui\Tests\Fixtures\UrlGuard\GuardedUrlField;
use Middag\Ui\Tests\Fixtures\UrlGuard\UnguardedUrlBuilder;
use Middag\Ui\Tests\Fixtures\UrlGuard\UnguardedUrlField;
use Middag\Ui\Tests\Support\UrlKeyProbes;
use Middag\Ui\Tests\Support\UrlKeyScan;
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
 * matches `/href|url|endpoint|learnMore/i`, calls each one with an unsafe URL and
 * requires an {@see InvalidArgumentException}.
 *
 * Parameters are not the only way a URL reaches the wire: loose arrays and
 * property bags carry them too. So a second check reads the published schema,
 * takes every URL key of every `$def` (`href`, `url`, `endpoint`, `...Href`,
 * `...Url`, `...Endpoint`, `format: uri`), and requires a probe for each one in
 * {@see UrlKeyProbes}, which puts a `javascript:` value through the public
 * surface. A schema URL key without a probe fails, and so does a probe for a
 * key the schema no longer has.
 *
 * A new URL parameter or key without a guard fails here, and the fixture
 * classes and a synthetic `$defs` prove that the checks report one.
 *
 * Interfaces and abstract methods are not probed: the class that implements
 * them is. The guard itself is not probed either.
 *
 * @internal
 */
final class UrlSchemeGuardTest extends TestCase
{
    private const string URL_NAME = '/href|url|endpoint|learnMore/i';

    /** The unsafe values every probe sends. */
    private const array UNSAFE = ['javascript:alert(1)', ' JaVaScRiPt:x', 'data:text/html,x', 'vbscript:x'];

    /** Parameters the scan probed in `src/`, so a broken scan cannot pass as an empty one. */
    private const int MINIMUM_PROBED = 14;

    /**
     * Parameters a named constructor refuses on their own, because the wire
     * contract ties them to a companion parameter: `ActionTarget::panel()`
     * carries a `submitEndpoint` only together with its own `endpoint`
     * (UI-006). The scan fills every parameter but the probed one with its
     * default, so it cannot supply the companion and the call is refused
     * whatever URL it passes.
     *
     * Each one names the schema key whose {@see UrlKeyProbes} entry calls the
     * same constructor with the companion and does put an unsafe URL through
     * it, so the guarantee is proved there rather than dropped. A parameter
     * listed here without that probe fails below.
     */
    private const array PROBED_THROUGH_A_COMPANION = [
        ActionTarget::class . '::panel($submitEndpoint)' => 'ActionTarget.submitEndpoint',
    ];

    #[Test]
    public function everyUrlParameterInSrcRejectsAnUnsafeScheme(): void
    {
        $probed = [];
        $unguarded = [];

        $throughACompanion = [];

        foreach ($this->classesInSrc() as $class) {
            foreach ($this->probe($class) as $result) {
                $probed[] = $result['name'];

                if (isset(self::PROBED_THROUGH_A_COMPANION[$result['name']])) {
                    $throughACompanion[] = $result['name'];

                    continue;
                }

                if ($result['problem'] !== null) {
                    $unguarded[] = $result['name'] . ': ' . $result['problem'];
                }
            }
        }

        self::assertGreaterThanOrEqual(self::MINIMUM_PROBED, count($probed), 'the scan probed too few URL parameters: it is broken (' . implode(', ', $probed) . ')');
        self::assertSame([], $unguarded, "a URL parameter must go through Middag\\Ui\\Shared\\UrlSchemeGuard:\n" . implode("\n", $unguarded));

        // The exception cannot outlive the parameter it names, and each one
        // must still be proved by the schema-key probe it points at.
        self::assertSame(
            array_keys(self::PROBED_THROUGH_A_COMPANION),
            $throughACompanion,
            'a parameter listed in PROBED_THROUGH_A_COMPANION is no longer found by the scan: drop it from the list',
        );
        self::assertSame(
            [],
            array_values(array_diff(array_values(self::PROBED_THROUGH_A_COMPANION), array_keys(UrlKeyProbes::all()))),
            'a parameter probed through a companion names a schema key with no probe in tests/Support/UrlKeyProbes.php',
        );
    }

    #[Test]
    public function everyUrlKeyOfTheSchemaHasAGuardedProbe(): void
    {
        $probes = UrlKeyProbes::all();
        $keys = UrlKeyScan::keys(SchemaRegistry::defs());

        self::assertGreaterThanOrEqual(25, count($keys), 'the schema scan found too few URL keys: it is broken');
        self::assertSame([], UrlKeyScan::missing(SchemaRegistry::defs(), array_keys($probes)), 'a URL key of the schema has no probe in tests/Support/UrlKeyProbes.php');
        self::assertSame([], array_values(array_diff(array_keys($probes), $keys)), 'a probe names a key the schema no longer has');

        $unguarded = [];
        foreach ($probes as $key => $probe) {
            $probe('/path');
            $probe('https://x');

            foreach (self::UNSAFE as $url) {
                try {
                    $built = $probe($url);
                } catch (InvalidArgumentException) {
                    if (in_array($key, UrlKeyProbes::FROM_A_RECORD, true)) {
                        $unguarded[] = sprintf('%s closes the page for the record with "%s"', $key, $url);
                    }

                    continue;
                }

                if (in_array($key, UrlKeyProbes::FROM_A_RECORD, true) && !str_contains((string) json_encode($built, JSON_UNESCAPED_SLASHES), trim($url))) {
                    continue;
                }

                $unguarded[] = sprintf('%s accepted "%s"', $key, $url);
            }
        }

        self::assertSame([], $unguarded, "a URL key of the schema must refuse an unsafe scheme:\n" . implode("\n", $unguarded));
    }

    #[Test]
    public function aNewSchemaUrlKeyWithoutAProbeIsReported(): void
    {
        $defs = SchemaRegistry::defs();
        $defs['Synthetic'] = ['type' => 'object', 'properties' => [
            'fooHref' => ['type' => 'string'],
            'docs' => ['type' => 'string', 'format' => 'uri'],
            'nested' => ['type' => 'object', 'properties' => ['barUrl' => ['type' => 'string']]],
            'label' => ['type' => 'string'],
        ]];

        self::assertSame(
            ['Synthetic.docs', 'Synthetic.fooHref', 'Synthetic.nested.barUrl'],
            UrlKeyScan::missing($defs, array_keys(UrlKeyProbes::all())),
        );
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
