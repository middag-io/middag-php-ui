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

use Middag\Ui\Schema\EnumPolicy;
use Middag\Ui\Schema\SchemaRegistry;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use UnitEnum;

/**
 * Every enum of the published schema carries an `x-enum-policy` annotation, and
 * the annotation agrees with the "Enum evolution on the wire" section of
 * API-STABILITY.md. The policy comes from one PHP map ({@see EnumPolicy});
 * this test reads the prose table and fails on any divergence.
 *
 * @internal
 */
#[CoversNothing]
final class EnumPolicyTest extends TestCase
{
    #[Test]
    public function everyEnumDefCarriesAValidPolicy(): void
    {
        $defs = SchemaRegistry::defs();
        $missing = [];
        $enumDefs = [];

        foreach ($defs as $name => $schema) {
            if (!isset($schema['enum'])) {
                continue;
            }

            $enumDefs[] = $name;
            $policy = $schema[EnumPolicy::KEYWORD] ?? null;

            if (!in_array($policy, [EnumPolicy::OPEN, EnumPolicy::CONTROL], true)) {
                $missing[] = $name;
            }
        }

        self::assertSame([], $missing, 'enum $defs without a valid x-enum-policy');
        self::assertNotSame([], $enumDefs);

        $sorted = $enumDefs;
        $declared = array_keys(EnumPolicy::DEFS);
        sort($sorted);
        sort($declared);
        self::assertSame($declared, $sorted, 'EnumPolicy::DEFS must list exactly the enum $defs');
    }

    #[Test]
    public function everyInlineEnumCarriesAValidPolicy(): void
    {
        $violations = [];
        $found = 0;

        foreach (SchemaRegistry::defs() as $name => $schema) {
            $this->walk($schema, $name, true, $violations, $found);
        }

        self::assertSame([], $violations, 'inline enums without a valid x-enum-policy');
        self::assertGreaterThanOrEqual(count(EnumPolicy::INLINE), $found, 'the walk must reach every inline enum');
    }

    #[Test]
    public function aMissingAnnotationIsDetected(): void
    {
        $violations = [];
        $found = 0;
        $this->walk(['type' => 'object', 'properties' => ['x' => ['enum' => ['a']]]], 'Fixture', true, $violations, $found);
        self::assertSame(1, $found);

        self::assertSame(['Fixture.properties.x'], $violations);
    }

    #[Test]
    public function annotationsAgreeWithTheApiStabilityTable(): void
    {
        $doc = $this->apiStability();
        $enumNames = $this->enumShortNames();

        $documented = [];

        foreach (['(a) Open vocabularies.**' => EnumPolicy::OPEN, '(b) Closed control enums and discriminators.**' => EnumPolicy::CONTROL] as $marker => $policy) {
            foreach ($this->bulletsAfter($doc, $marker) as $line) {
                foreach ($this->backticked($line) as $token) {
                    if (in_array($token, $enumNames, true)) {
                        $documented[$token] = $policy;
                    }
                }
            }
        }

        foreach ($this->tableRows($doc, '### PHP enums outside the wire policy') as $cells) {
            $short = substr((string) strrchr($this->backticked($cells[0])[0], '\\'), 1);
            $documented[$short] = match ($cells[1]) {
                'input catalogue' => EnumPolicy::OPEN,
                'control' => EnumPolicy::CONTROL,
                default => self::fail('unknown enum kind in API-STABILITY: ' . $cells[1]),
            };
        }

        foreach (EnumPolicy::DEFS as $name => $policy) {
            self::assertArrayHasKey($name, $documented, $name . ' is annotated but absent from API-STABILITY');
            self::assertSame($documented[$name], $policy, $name . ' diverges from API-STABILITY');
        }

        foreach ($documented as $name => $policy) {
            if (!array_key_exists($name, EnumPolicy::DEFS)) {
                self::assertArrayNotHasKey($name, SchemaRegistry::defs(), $name . ' has a $def but no annotation');
            }
        }
    }

    #[Test]
    public function inlineAnnotationsAgreeWithTheApiStabilityTable(): void
    {
        $documented = [];

        foreach ($this->tableRows($this->apiStability(), '(c) Inline enums of the schema.') as $cells) {
            $where = implode(' ', $this->backticked($cells[0]));
            $documented[$where] = match ($cells[2]) {
                '(a)' => EnumPolicy::OPEN,
                '(b)' => EnumPolicy::CONTROL,
                default => self::fail('unknown group in API-STABILITY: ' . $cells[2]),
            };
        }

        self::assertSame($documented, EnumPolicy::INLINE);
    }

    /**
     * @param array<array-key, mixed> $node
     * @param list<string>            $violations
     */
    private function walk(array $node, string $path, bool $isRoot, array &$violations, int &$found): void
    {
        if (array_key_exists('enum', $node) && !$isRoot) {
            ++$found;

            if (!in_array($node[EnumPolicy::KEYWORD] ?? null, [EnumPolicy::OPEN, EnumPolicy::CONTROL], true)) {
                $violations[] = $path;
            }
        }

        foreach ($node as $key => $child) {
            if (is_array($child)) {
                $this->walk($child, $path . '.' . $key, false, $violations, $found);
            }
        }
    }

    private function apiStability(): string
    {
        $doc = file_get_contents(dirname(__DIR__, 2) . '/API-STABILITY.md');
        self::assertIsString($doc);

        return $doc;
    }

    /** @return list<string> */
    private function enumShortNames(): array
    {
        $names = [];

        foreach (SchemaRegistry::types() as $name => $fqcn) {
            if (is_subclass_of($fqcn, UnitEnum::class)) {
                $names[] = $name;
            }
        }

        return [...$names, 'ConditionOperator'];
    }

    /** @return list<string> the bullet lines following the marker, up to the next blank line after the list */
    private function bulletsAfter(string $doc, string $marker): array
    {
        $start = strpos($doc, $marker);
        self::assertNotFalse($start, 'marker not found in API-STABILITY: ' . $marker);

        $lines = [];
        $inList = false;

        foreach (explode("\n", substr($doc, $start)) as $line) {
            if (str_starts_with($line, '- ')) {
                $inList = true;
                $lines[] = $line;
            } elseif ($inList && trim($line) === '') {
                break;
            }
        }

        self::assertNotSame([], $lines);

        return $lines;
    }

    /** @return list<list<string>> table rows after the marker, cells trimmed, header and separator skipped */
    private function tableRows(string $doc, string $marker): array
    {
        $start = strpos($doc, $marker);
        self::assertNotFalse($start, 'marker not found in API-STABILITY: ' . $marker);

        $rows = [];
        $seen = 0;

        foreach (explode("\n", substr($doc, $start)) as $line) {
            if (!str_starts_with($line, '|')) {
                if ($rows !== []) {
                    break;
                }

                continue;
            }

            if (++$seen <= 2) {
                continue;
            }

            $rows[] = array_map('trim', explode(' | ', trim($line, "| \t")));
        }

        self::assertNotSame([], $rows);

        return $rows;
    }

    /** @return list<string> */
    private function backticked(string $text): array
    {
        preg_match_all('/`([^`]+)`/', $text, $matches);

        return $matches[1];
    }
}
