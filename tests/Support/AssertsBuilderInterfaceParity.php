<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      Michael Meneses <michael@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Tests\Support;

use ReflectionClass;
use ReflectionMethod;
use ReflectionParameter;

/**
 * Shared checks for a builder class and its interface: callers use positional
 * and named arguments against either, so both must agree on parameter names,
 * order, types, optionality and defaults.
 */
trait AssertsBuilderInterfaceParity
{
    /**
     * Every public non-static method of the class (minus the allowlist, name
     * => reason) is on the interface, and each interface method matches.
     *
     * @param class-string         $class
     * @param class-string         $interface
     * @param array<string,string> $allowlist
     */
    private function assertBuilderParity(string $class, string $interface, array $allowlist = []): void
    {
        $builder = new ReflectionClass($class);
        $contract = new ReflectionClass($interface);

        foreach ($builder->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            $name = $method->getName();
            if ($method->isStatic() || $method->isConstructor() || $method->getDeclaringClass()->getName() !== $class) {
                continue;
            }

            if (isset($allowlist[$name])) {
                self::assertNotSame('', $allowlist[$name], sprintf('%s() needs a reason in the allowlist.', $name));

                continue;
            }

            self::assertTrue($contract->hasMethod($name), sprintf('%s::%s() is not on %s.', $builder->getShortName(), $name, $contract->getShortName()));
        }

        foreach ($contract->getMethods() as $method) {
            $name = $method->getName();
            self::assertTrue($builder->hasMethod($name), sprintf('%s lacks interface method %s().', $builder->getShortName(), $name));
            self::assertSame(
                $this->parityShape($method),
                $this->parityShape($builder->getMethod($name)),
                sprintf('%s::%s() must match %s::%s().', $builder->getShortName(), $name, $contract->getShortName(), $name),
            );
        }
    }

    /** @return list<array{name: string, type: string, optional: bool, variadic: bool, default: mixed}> */
    private function parityShape(ReflectionMethod $method): array
    {
        return array_map(
            static fn (ReflectionParameter $p): array => [
                'name' => $p->getName(),
                'type' => (string) $p->getType(),
                'optional' => $p->isOptional(),
                'variadic' => $p->isVariadic(),
                'default' => $p->isDefaultValueAvailable() ? $p->getDefaultValue() : null,
            ],
            $method->getParameters(),
        );
    }
}
