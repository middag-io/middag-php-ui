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
 * - Every string value of an `enum` or a `const` is snake_case.
 *
 * @internal
 */
#[CoversNothing]
final class VocabularyNamingTest extends TestCase
{
    /** Semantic colour words that mark an enum as a colour vocabulary. */
    private const array COLOUR_WORDS = ['danger', 'destructive', 'success', 'neutral'];

    /** `$defs` whose own enum may carry a semantic colour word. */
    private const array COLOUR_VOCABULARY_DEFS = ['Tone', 'StatusStripTone', 'ActionIntent', 'NotificationLevel', 'DeltaDirection'];

    /** `$defs` allowed to declare each property name, per property name. */
    private const array PROPERTY_OWNERS = [
        'appearance' => ['SharedTheme'],
        'color' => ['ChartSeries'],
    ];

    private const string SNAKE_CASE = '/^[a-z0-9]+(_[a-z0-9]+)*$/';

    /**
     * Wire values that still await their snake_case rename, per `$def`. Remove
     * an entry in the change that renames the value.
     */
    private const array PENDING_SNAKE_CASE = [
        'EmptyStateVariant' => ['first-use', 'no-results'],
    ];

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

        foreach ($this->enums() as [$def, $path, $values]) {
            foreach ($values as $value) {
                if (in_array($value, self::PENDING_SNAKE_CASE[$def] ?? [], true)) {
                    continue;
                }

                if (is_string($value) && preg_match(self::SNAKE_CASE, $value) !== 1) {
                    $violations[] = sprintf('%s%s: "%s" is not snake_case', $def, $path, $value);
                }
            }
        }

        self::assertSame([], $violations, implode("\n", $violations));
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
