<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Tests\SchemaCompat;

use InvalidArgumentException;
use Middag\Ui\Tests\Support\SchemaCompat\CompatEvent;
use Middag\Ui\Tests\Support\SchemaCompat\CompatExceptions;
use Middag\Ui\Tests\Support\SchemaCompat\CompatResult;
use Middag\Ui\Tests\Support\SchemaCompat\GitSchemaSource;
use Middag\Ui\Tests\Support\SchemaCompat\SchemaBreak;
use Middag\Ui\Tests\Support\SchemaCompat\SchemaComparer;
use Middag\Ui\Tests\Support\SchemaCompat\SchemaCompatChecker;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The schema compatibility gate: what it fails on, what it accepts, and how
 * the exceptions keyed by the base tag behave. Fixture schemas are small
 * literals; the gate itself runs against the real tag in CI.
 *
 * @internal
 */
#[CoversNothing]
final class SchemaCompatTest extends TestCase
{
    #[Test]
    public function newValueInAControlEnumFails(): void
    {
        $ids = $this->ids(
            $this->withEnum(['a', 'b'], 'control'),
            $this->withEnum(['a', 'b', 'c'], 'control'),
        );

        self::assertSame(['enum-value-added #/$defs/Thing/properties/kind/enum/"c"'], $ids);
    }

    #[Test]
    public function newValueInAnEnumWithoutAnnotationFailsAsControl(): void
    {
        $ids = $this->ids($this->withEnum(['a'], null), $this->withEnum(['a', 'b'], null));

        self::assertSame(['enum-value-added #/$defs/Thing/properties/kind/enum/"b"'], $ids);
    }

    #[Test]
    public function newValueInAnOpenEnumPasses(): void
    {
        self::assertSame([], $this->ids($this->withEnum(['a'], 'open'), $this->withEnum(['a', 'b'], 'open')));
    }

    #[Test]
    public function removedEnumValueFailsEvenInAnOpenEnum(): void
    {
        $ids = $this->ids($this->withEnum(['a', 'b'], 'open'), $this->withEnum(['a'], 'open'));

        self::assertSame(['enum-value-removed #/$defs/Thing/properties/kind/enum/"b"'], $ids);
    }

    #[Test]
    public function enumPolicyLoosenedFromControlToOpenIsAnAddition(): void
    {
        $base = $this->withEnum(['a'], 'control');
        $head = $this->withEnum(['a'], 'open');
        $diff = (new SchemaComparer())->diff($base, $head);

        self::assertSame([], $this->ids($base, $head));
        self::assertSame(['enum-policy-loosened #/$defs/Thing/properties/kind'], array_map(static fn (SchemaBreak $found): string => $found->id(), $diff['additions']));
    }

    #[Test]
    public function enumPolicyTightenedFromOpenToControlFails(): void
    {
        $ids = $this->ids($this->withEnum(['a'], 'open'), $this->withEnum(['a'], 'control'));

        self::assertSame(['enum-policy-tightened #/$defs/Thing/properties/kind'], $ids);
    }

    #[Test]
    public function enumPolicyAnnotationDroppedFailsAsTightened(): void
    {
        $ids = $this->ids($this->withEnum(['a'], 'open'), $this->withEnum(['a'], null));

        self::assertSame(['enum-policy-tightened #/$defs/Thing/properties/kind'], $ids);
    }

    #[Test]
    public function enumNarrowedToAConstFails(): void
    {
        $ids = $this->ids($this->withEnum(['a', 'b'], 'open'), $this->thing(['kind' => ['type' => 'string', 'const' => 'a']]));

        self::assertSame(['enum-value-removed #/$defs/Thing/properties/kind/enum/"b"'], $ids);
    }

    #[Test]
    public function removedPropertyFails(): void
    {
        $head = $this->thing(['id' => ['type' => 'string']]);
        $base = $this->thing(['id' => ['type' => 'string'], 'label' => ['type' => 'string']]);

        self::assertSame(['property-removed #/$defs/Thing/properties/label'], $this->ids($base, $head));
    }

    #[Test]
    public function removedDefFails(): void
    {
        $base = $this->bundle(['Thing' => ['type' => 'object'], 'Other' => ['type' => 'object']]);
        $head = $this->bundle(['Thing' => ['type' => 'object']]);

        self::assertSame(['def-removed #/$defs/Other'], $this->ids($base, $head));
    }

    #[Test]
    public function newlyRequiredPropertyFails(): void
    {
        $properties = ['id' => ['type' => 'string'], 'label' => ['type' => 'string']];
        $base = $this->thing($properties, ['id']);
        $head = $this->thing($properties, ['id', 'label']);

        self::assertSame(['newly-required #/$defs/Thing/required/label'], $this->ids($base, $head));
    }

    #[Test]
    public function typeChangeAndNarrowingFail(): void
    {
        $changed = $this->ids(
            $this->thing(['n' => ['type' => 'string']]),
            $this->thing(['n' => ['type' => 'array', 'items' => ['type' => 'string'], 'minItems' => 1]]),
        );
        $narrowed = $this->ids(
            $this->thing(['n' => ['type' => ['string', 'null']]]),
            $this->thing(['n' => ['type' => 'string']]),
        );

        self::assertSame(['type-changed #/$defs/Thing/properties/n'], $changed);
        self::assertSame(['type-changed #/$defs/Thing/properties/n'], $narrowed);
    }

    #[Test]
    public function additionalPropertiesTightenedFails(): void
    {
        $base = $this->bundle(['Thing' => ['type' => 'object', 'additionalProperties' => true]]);
        $head = $this->bundle(['Thing' => ['type' => 'object', 'additionalProperties' => false]]);

        self::assertSame(['additional-properties-tightened #/$defs/Thing/additionalProperties'], $this->ids($base, $head));
    }

    #[Test]
    public function propertyNamesAddedFails(): void
    {
        $base = $this->bundle(['Thing' => ['type' => 'object']]);
        $head = $this->bundle(['Thing' => ['type' => 'object', 'propertyNames' => ['pattern' => '^[a-z]+$']]]);

        self::assertSame(['property-names-added #/$defs/Thing/propertyNames'], $this->ids($base, $head));
    }

    #[Test]
    public function additionsAndDescriptionChangesPass(): void
    {
        $base = $this->bundle([
            'Thing' => [
                'type' => 'object',
                'description' => 'Before.',
                'required' => ['id'],
                'properties' => ['id' => ['type' => 'string']],
                'additionalProperties' => false,
            ],
        ]);
        $head = $this->bundle([
            'Thing' => [
                'type' => 'object',
                'description' => 'After.',
                'required' => ['id'],
                'properties' => ['id' => ['type' => 'string', 'description' => 'New text.'], 'extra' => ['type' => 'integer']],
                'additionalProperties' => false,
            ],
            'Brand new' => ['type' => 'object'],
        ]);

        self::assertSame([], $this->ids($base, $head));
    }

    #[Test]
    public function anAlternativeThatLosesItsMatchFails(): void
    {
        $base = $this->bundle(['Thing' => ['oneOf' => [['$ref' => '#/$defs/A'], ['$ref' => '#/$defs/B']]]]);
        $reordered = $this->bundle(['Thing' => ['oneOf' => [['$ref' => '#/$defs/B'], ['$ref' => '#/$defs/A'], ['$ref' => '#/$defs/C']]]]);
        $dropped = $this->bundle(['Thing' => ['oneOf' => [['$ref' => '#/$defs/A']]]]);

        self::assertSame([], $this->ids($base, $this->bundle(['Thing' => ['oneOf' => [['$ref' => '#/$defs/B'], ['$ref' => '#/$defs/A']]]])));
        self::assertSame(['oneOf-alternative-overlap #/$defs/Thing/oneOf/2'], $this->ids($base, $reordered));
        self::assertSame(['oneOf-removed #/$defs/Thing/oneOf/1'], $this->ids($base, $dropped));
    }

    #[Test]
    public function exceptionKeyedToTheBaseTagAcceptsTheBreak(): void
    {
        $result = $this->check(
            'v2.0.0-rc.6',
            $this->thing(['old' => ['type' => 'string']]),
            $this->thing([]),
            ['v2.0.0-rc.6' => [['break' => 'property-removed #/$defs/Thing/properties/old', 'reason' => 'Renamed.']]],
        );

        self::assertTrue($result->passed());
        self::assertSame([], $result->unaccepted);
        self::assertSame(['property-removed #/$defs/Thing/properties/old'], array_keys($result->accepted));
        self::assertStringContainsString('result: PASS', $result->report());
    }

    #[Test]
    public function exceptionKeyedToAnotherTagFails(): void
    {
        $result = $this->check(
            'v2.0.0-rc.7',
            $this->thing(['old' => ['type' => 'string']]),
            $this->thing([]),
            ['v2.0.0-rc.6' => [['break' => 'property-removed #/$defs/Thing/properties/old', 'reason' => 'Renamed.']]],
        );

        self::assertFalse($result->passed());
        self::assertSame(['property-removed #/$defs/Thing/properties/old'], array_keys($result->unaccepted));
        self::assertSame(['v2.0.0-rc.6'], $result->otherTags);
        self::assertStringContainsString('exceptions keyed to v2.0.0-rc.6, but the base is v2.0.0-rc.7; remove them', $result->report());
    }

    #[Test]
    public function exceptionKeyedToAnotherTagFailsEvenWhenNoBreakRemains(): void
    {
        $result = $this->check(
            'v2.0.0-rc.7',
            $this->thing(['id' => ['type' => 'string']]),
            $this->thing(['id' => ['type' => 'string']]),
            ['v2.0.0-rc.6' => [['break' => 'property-removed #/$defs/Thing/properties/old', 'reason' => 'Renamed.']]],
        );

        self::assertFalse($result->passed());
        self::assertSame(['v2.0.0-rc.6'], $result->otherTags);
    }

    #[Test]
    public function emptyListKeyedToAnotherTagIsHarmless(): void
    {
        $result = $this->check('v2.0.0-rc.7', $this->thing([]), $this->thing([]), ['v2.0.0-rc.6' => []]);

        self::assertTrue($result->passed());
    }

    #[Test]
    public function unusedExceptionFails(): void
    {
        $result = $this->check(
            'v2.0.0-rc.6',
            $this->thing(['id' => ['type' => 'string']]),
            $this->thing(['id' => ['type' => 'string']]),
            ['v2.0.0-rc.6' => [['break' => 'property-removed #/$defs/Thing/properties/gone', 'reason' => 'Stale.']]],
        );

        self::assertFalse($result->passed());
        self::assertSame(['property-removed #/$defs/Thing/properties/gone'], $result->stale);
        self::assertStringContainsString('result: FAIL', $result->report());
    }

    #[Test]
    #[DataProvider('strictEvents')]
    public function staleExceptionsFailOnAStrictEvent(?string $event): void
    {
        $lenient = CompatEvent::isLenient($event);
        $otherTag = $this->check(
            'v2.0.0-rc.7',
            $this->thing(['id' => ['type' => 'string']]),
            $this->thing(['id' => ['type' => 'string']]),
            ['v2.0.0-rc.6' => [['break' => 'property-removed #/$defs/Thing/properties/old', 'reason' => 'Renamed.']]],
        );
        $unused = $this->check(
            'v2.0.0-rc.6',
            $this->thing(['id' => ['type' => 'string']]),
            $this->thing(['id' => ['type' => 'string']]),
            ['v2.0.0-rc.6' => [['break' => 'property-removed #/$defs/Thing/properties/gone', 'reason' => 'Stale.']]],
        );

        self::assertFalse($lenient);
        self::assertFalse($otherTag->passed($lenient));
        self::assertFalse($unused->passed($lenient));
        self::assertStringNotContainsString('::warning::', $otherTag->report($lenient));
        self::assertStringContainsString('result: FAIL', $unused->report($lenient));
    }

    /**
     * @return array<string, array{0: ?string}>
     */
    public static function strictEvents(): array
    {
        return ['pull_request' => ['pull_request'], 'absent' => [null], 'unknown' => ['merge_group']];
    }

    #[Test]
    #[DataProvider('lenientEvents')]
    public function staleExceptionsOnlyWarnOnPushScheduleAndManualRuns(string $event): void
    {
        $lenient = CompatEvent::isLenient($event);
        $otherTag = $this->check(
            'v2.0.0-rc.7',
            $this->thing(['id' => ['type' => 'string']]),
            $this->thing(['id' => ['type' => 'string']]),
            ['v2.0.0-rc.6' => [['break' => 'property-removed #/$defs/Thing/properties/old', 'reason' => 'Renamed.']]],
        );
        $unused = $this->check(
            'v2.0.0-rc.6',
            $this->thing(['id' => ['type' => 'string']]),
            $this->thing(['id' => ['type' => 'string']]),
            ['v2.0.0-rc.6' => [['break' => 'property-removed #/$defs/Thing/properties/gone', 'reason' => 'Stale.']]],
        );

        self::assertTrue($lenient);
        self::assertTrue($otherTag->passed($lenient));
        self::assertTrue($unused->passed($lenient));
        self::assertStringContainsString('::warning::schema-compat: [stale] exceptions keyed to v2.0.0-rc.6, but the base is v2.0.0-rc.7', $otherTag->report($lenient));
        self::assertStringContainsString('::warning::schema-compat: [stale] property-removed #/$defs/Thing/properties/gone', $unused->report($lenient));
        self::assertStringContainsString('result: PASS', $unused->report($lenient));
    }

    #[Test]
    #[DataProvider('lenientEvents')]
    public function aRealBreakFailsOnEveryEvent(string $event): void
    {
        $result = $this->check(
            'v2.0.0-rc.7',
            $this->thing(['old' => ['type' => 'string']]),
            $this->thing([]),
            ['v2.0.0-rc.6' => [['break' => 'property-removed #/$defs/Thing/properties/old', 'reason' => 'Renamed.']]],
        );

        self::assertFalse($result->passed(CompatEvent::isLenient($event)));
        self::assertStringContainsString('result: FAIL', $result->report(CompatEvent::isLenient($event)));
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function lenientEvents(): array
    {
        return ['push' => ['push'], 'schedule' => ['schedule'], 'workflow_dispatch' => ['workflow_dispatch']];
    }

    #[Test]
    public function exceptionWithoutAReasonIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        CompatExceptions::forTag(['v2.0.0-rc.6' => [['break' => 'property-removed #/$defs/Thing/properties/old', 'reason' => ' ']]], 'v2.0.0-rc.6');
    }

    #[Test]
    public function removedSchemaFileFails(): void
    {
        $result = (new SchemaCompatChecker())->check('v2.0.0-rc.6', ['a.json' => $this->bundle([]), 'b.json' => $this->bundle([])], ['a.json' => $this->bundle([])], CompatExceptions::none());

        self::assertSame(['file-removed #'], array_keys($result->unaccepted));
    }

    /**
     * @param list<string> $tags
     */
    #[Test]
    #[DataProvider('tagOrders')]
    public function latestTagIsTheHighestSemanticVersion(array $tags, string $expected): void
    {
        self::assertSame($expected, GitSchemaSource::latest($tags));
    }

    /**
     * @return iterable<string, array{list<string>, string}>
     */
    public static function tagOrders(): iterable
    {
        yield 'release above its pre-releases' => [['v2.0.0-rc.7', 'v2.0.0', 'v2.0.0-rc.10'], 'v2.0.0'];

        yield 'numeric pre-release identifiers' => [['v2.0.0-rc.9', 'v2.0.0-rc.10', 'v2.0.0-rc.2'], 'v2.0.0-rc.10'];

        yield 'minor above patch' => [['v2.0.9', 'v2.1.0', 'v1.9.9'], 'v2.1.0'];

        yield 'non version tags are skipped' => [['latest', 'v2.0.0-rc.1', 'docs-1'], 'v2.0.0-rc.1'];
    }

    #[Test]
    public function noVersionTagGivesNoBase(): void
    {
        self::assertNull(GitSchemaSource::latest(['latest']));
    }

    /**
     * @param null|list<mixed> $values
     *
     * @return array<string, mixed>
     */
    private function withEnum(?array $values, ?string $policy): array
    {
        $enum = ['type' => 'string', 'enum' => $values];
        if ($policy !== null) {
            $enum['x-enum-policy'] = $policy;
        }

        return $this->thing(['kind' => $enum]);
    }

    /**
     * @param array<string, mixed> $properties
     * @param list<string>         $required
     *
     * @return array<string, mixed>
     */
    private function thing(array $properties, array $required = []): array
    {
        $thing = ['type' => 'object', 'properties' => $properties, 'additionalProperties' => false];
        if ($required !== []) {
            $thing['required'] = $required;
        }

        return $this->bundle(['Thing' => $thing]);
    }

    /**
     * @param array<string, mixed> $defs
     *
     * @return array<string, mixed>
     */
    private function bundle(array $defs): array
    {
        return ['$schema' => 'https://json-schema.org/draft/2020-12/schema', '$defs' => $defs];
    }

    /**
     * @param array<string, mixed> $base
     * @param array<string, mixed> $head
     *
     * @return list<string>
     */
    private function ids(array $base, array $head): array
    {
        return array_map(static fn (SchemaBreak $break): string => $break->id(), (new SchemaComparer())->compare($base, $head));
    }

    /**
     * @param array<string, mixed> $base
     * @param array<string, mixed> $head
     * @param array<string, mixed> $exceptions
     */
    private function check(string $tag, array $base, array $head, array $exceptions): CompatResult
    {
        return (new SchemaCompatChecker())->check($tag, ['s.json' => $base], ['s.json' => $head], CompatExceptions::forTag($exceptions, $tag));
    }
}
