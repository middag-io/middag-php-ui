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

use Middag\Ui\Schema\SchemaRegistry;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Architecture guard for the wire vocabulary: one semantic colour vocabulary,
 * one key for it, one spelling for wire values.
 *
 * - A semantic colour (`danger`, `destructive`, `success`, `neutral`) only
 *   appears in an enum of a `$def` that owns that vocabulary; every other place
 *   takes a `$ref` to `Tone` instead of an inline enum.
 * - The semantic colour key is `tone`: no property is called `appearance`
 *   (except the theme mode of `SharedTheme`) or `color` (except the free CSS
 *   colour of a `ChartSeries`).
 * - Every string value of an `enum` or a `const` is snake_case, except the
 *   values the first-party client already speaks in another spelling, listed
 *   in {@see self::NON_SNAKE_CASE_VALUES} and in API-STABILITY.md.
 * - Every key of an object on the wire is camelCase: no `properties` map declares
 *   a snake_case key (`csrfToken`, not `csrf_token`).
 * - A `width` is an exact width in pixels, only on the page-level drawers
 *   (`EditablePanelDescriptor`, `InspectorDescriptor`); a dimension request
 *   is a `size` with `$ref` `Size`, except the byte count of a `FileValue`.
 *
 * @internal
 */
#[CoversNothing]
final class VocabularyNamingTest extends TestCase
{
    /** Semantic colour words that mark an enum as a colour vocabulary. */
    private const array COLOUR_WORDS = ['danger', 'destructive', 'success', 'neutral'];

    /** `$defs` whose own enum may carry a semantic colour word. */
    private const array COLOUR_VOCABULARY_DEFS = ['Tone', 'ActionIntent', 'NotificationLevel', 'DeltaDirection'];

    /** `$defs` allowed to declare each property name, per property name. */
    private const array PROPERTY_OWNERS = [
        'appearance' => ['SharedTheme'],
        'color' => ['ChartSeries'],
    ];

    /** `$defs` whose `width` is an exact width in pixels (an integer). */
    private const array PIXEL_WIDTH_DEFS = ['EditablePanelDescriptor', 'InspectorDescriptor'];

    /** `$def` paths whose `size` is a byte count (an integer), not a `Size`. */
    private const array BYTE_COUNT_SIZE_PATHS = ['FileValue/oneOf/1'];

    /**
     * Wire values that are not snake_case because the first-party client
     * already speaks them that way, keyed by the `$def` path of their enum.
     * The ui declares what the client says; renaming one is a MAJOR change in
     * both, so the exception is documented in API-STABILITY.md rather than
     * fixed here.
     *
     * @var array<string, list<string>>
     */
    private const array NON_SNAKE_CASE_VALUES = [
        'DateRangeValue/oneOf/0/properties/period' => ['half-year'],
    ];

    private const string CAMEL_CASE = '/^[a-z][a-zA-Z0-9]*$/';

    private const string SNAKE_CASE = '/^[a-z0-9]+(_[a-z0-9]+)*$/';

    #[Test]
    public function semanticColoursOnlyLiveInTheirVocabularyDefs(): void
    {
        $violations = [];

        foreach ($this->enums() as [$def, $path, $values]) {
            if (in_array($def, self::COLOUR_VOCABULARY_DEFS, true) && $path === '') {
                continue;
            }

            $colours = array_values(array_intersect(self::COLOUR_WORDS, array_filter($values, is_string(...))));
            if ($colours !== []) {
                $violations[] = sprintf('%s%s: inline enum with %s; use {"$ref": "#/$defs/Tone"}', $def, $path, implode(', ', $colours));
            }
        }

        self::assertSame([], $violations, implode("\n", $violations));
    }

    #[Test]
    public function semanticColourKeyIsTone(): void
    {
        $violations = [];

        foreach ($this->propertyNames() as [$def, $path, $name]) {
            $owners = self::PROPERTY_OWNERS[$name] ?? null;
            if ($owners !== null && !in_array($def, $owners, true)) {
                $violations[] = sprintf('%s%s: property "%s"; the semantic colour key is "tone"', $def, $path, $name);
            }
        }

        self::assertSame([], $violations, implode("\n", $violations));
    }

    #[Test]
    public function stringEnumAndConstValuesAreSnakeCase(): void
    {
        $violations = [];

        $excepted = [];

        foreach ($this->enums() as [$def, $path, $values]) {
            $allowed = self::NON_SNAKE_CASE_VALUES[$def . $path] ?? [];

            foreach ($values as $value) {
                if (!is_string($value) || preg_match(self::SNAKE_CASE, $value) === 1) {
                    continue;
                }

                if (in_array($value, $allowed, true)) {
                    $excepted[$def . $path][] = $value;

                    continue;
                }

                $violations[] = sprintf('%s%s: "%s" is not snake_case', $def, $path, $value);
            }
        }

        self::assertSame([], $violations, implode("\n", $violations));
        self::assertSame(self::NON_SNAKE_CASE_VALUES, $excepted, 'a non-snake_case exception no longer exists: drop it from the allowlist and API-STABILITY.md');
    }

    #[Test]
    public function objectKeysAreCamelCase(): void
    {
        $violations = [];

        foreach ($this->propertyNames() as [$def, $path, $name]) {
            if (preg_match(self::CAMEL_CASE, $name) !== 1) {
                $violations[] = sprintf('%s%s: key "%s" is not camelCase', $def, $path, $name);
            }
        }

        self::assertSame([], $violations, implode("\n", $violations));
    }

    #[Test]
    public function widthIsAnExactPixelWidthOnlyOnThePageDrawers(): void
    {
        $owners = [];
        foreach ($this->propertyNames() as [$def, $path, $name]) {
            if ($name === 'width') {
                $owners[] = $def . $path;
            }
        }

        sort($owners);

        self::assertSame(self::PIXEL_WIDTH_DEFS, $owners, 'a dimension request is a "size" with {"$ref": "#/$defs/Size"}');

        $defs = SchemaRegistry::defs();
        foreach (self::PIXEL_WIDTH_DEFS as $def) {
            self::assertSame(['type' => 'integer'], $defs[$def]['properties']['width'], $def . '.width');
        }
    }

    #[Test]
    public function sizeIsASizeRequestExceptTheFileByteCount(): void
    {
        $defs = SchemaRegistry::defs();
        $violations = [];
        $byteCounts = [];

        foreach ($this->propertyNames() as [$def, $path, $name]) {
            if ($name !== 'size') {
                continue;
            }

            $schema = $this->at($defs[$def], $path)['properties']['size'] ?? null;
            if (in_array($def . $path, self::BYTE_COUNT_SIZE_PATHS, true)) {
                $byteCounts[] = $def . $path;
                self::assertSame(['type' => 'integer'], $schema, $def . $path . '.size is a byte count');

                continue;
            }

            if ($schema !== ['$ref' => '#/$defs/Size']) {
                $violations[] = sprintf('%s%s: property "size" must be {"$ref": "#/$defs/Size"}', $def, $path);
            }
        }

        self::assertSame([], $violations, implode("\n", $violations));
        self::assertSame(self::BYTE_COUNT_SIZE_PATHS, $byteCounts, 'a byte-count exception no longer exists: drop it from the allowlist and API-STABILITY.md');
    }

    /**
     * The node at a JSON pointer (as built by {@see collect()}) inside a `$def`.
     *
     * @param array<mixed> $schema
     *
     * @return array<mixed>
     */
    private function at(array $schema, string $path): array
    {
        $node = $schema;
        foreach (array_filter(explode('/', $path), static fn (string $s): bool => $s !== '') as $segment) {
            self::assertIsArray($node[$segment] ?? null, 'bad pointer ' . $path);
            $node = $node[$segment];
        }

        return $node;
    }

    /**
     * Every `enum` (and every `const`, as a one-value enum) of the registered
     * `$defs`, with the `$def` name and the JSON pointer inside it.
     *
     * @return list<array{string, string, list<mixed>}>
     */
    private function enums(): array
    {
        $found = [];
        $names = [];
        foreach (SchemaRegistry::defs() as $def => $schema) {
            $this->collect($schema, $def, '', $found, $names);
        }

        self::assertNotSame([], $found, 'no enum found in the schema: the scan is broken');

        return $found;
    }

    /**
     * Every property name declared under a `properties` map of the registered
     * `$defs`, with the `$def` name and the JSON pointer of the map.
     *
     * @return list<array{string, string, string}>
     */
    private function propertyNames(): array
    {
        $names = [];
        foreach (SchemaRegistry::defs() as $def => $schema) {
            $enums = [];
            $this->collect($schema, $def, '', $enums, $names);
        }

        self::assertNotSame([], $names, 'no property found in the schema: the scan is broken');

        return $names;
    }

    /**
     * @param array<mixed>                             $node
     * @param list<array{string, string, list<mixed>}> $enums
     * @param list<array{string, string, string}>      $names
     */
    private function collect(array $node, string $def, string $path, array &$enums, array &$names): void
    {
        foreach ($node as $key => $child) {
            if ($key === 'enum' && is_array($child) && array_is_list($child)) {
                $enums[] = [$def, $path, $child];

                continue;
            }

            if ($key === 'const' && !is_array($child)) {
                $enums[] = [$def, $path, [$child]];

                continue;
            }

            if ($key === 'properties' && is_array($child)) {
                foreach ($child as $name => $property) {
                    $names[] = [$def, $path, (string) $name];
                    if (is_array($property)) {
                        $this->collect($property, $def, $path . '/properties/' . $name, $enums, $names);
                    }
                }

                continue;
            }

            if (is_array($child)) {
                $this->collect($child, $def, $path . '/' . $key, $enums, $names);
            }
        }
    }
}
