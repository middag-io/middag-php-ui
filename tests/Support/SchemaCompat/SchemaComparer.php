<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Tests\Support\SchemaCompat;

/**
 * Compares a schema with the same schema of an base tag and lists the
 * changes that can break a reader or a writer of the base wire.
 *
 * Breaking: an enum value removed, a new value in a `control` enum (an enum
 * without an `x-enum-policy` annotation counts as control), a `$def`, a
 * property or a file removed, a property newly required, a type changed,
 * narrowed or widened, `additionalProperties` tightened, `propertyNames` added, a new or
 * stricter size, pattern or format constraint, and an alternative of
 * `anyOf`/`oneOf` that no longer has a match, a wider type, a new `anyOf`
 * alternative, a new `oneOf` alternative that may overlap another, and a new
 * `allOf` entry other than an `if`/`then` bound to a new discriminator value.
 *
 * An `x-enum-policy` change is judged by direction: `control` to `open` loosens
 * the contract (an addition), `open` to `control` (or dropping the annotation,
 * which reads as `control`) tightens it and is a break.
 *
 * Compatible: a new `$def`, a new optional property, a new value in an `open`
 * enum, a provably disjoint new `oneOf` alternative, a looser constraint and any change to a description, a
 * title, a default, an example or an `x-*` annotation other than the enum
 * policy. A keyword the comparison does not model fails when it changes, so a
 * new kind of constraint is never ignored by accident.
 *
 * When the type of a node changes the node is reported once and its other
 * keywords are not compared: the shape was replaced.
 *
 * `compare()` returns the breaks; `diff()` returns the breaks and the additions
 * (a new `$def`, a new optional property, a new value in an open enum, a policy
 * loosened), which the shared conformance vectors assert too.
 *
 * @internal
 */
final class SchemaComparer
{
    public const string POLICY_KEYWORD = 'x-enum-policy';

    /** Keywords that carry no validation. */
    private const array IGNORED = [
        '$schema', '$id', '$comment', 'title', 'description', 'default', 'examples',
        'deprecated', 'readOnly', 'writeOnly',
    ];

    /** Keywords the comparison models, in addition to the ignored ones. */
    private const array MODELLED = [
        '$ref', '$defs', 'type', 'const', 'enum', 'properties', 'required', 'additionalProperties',
        'propertyNames', 'items', 'anyOf', 'oneOf', 'allOf', 'if', 'then',
        'minimum', 'exclusiveMinimum', 'minLength', 'minItems', 'minProperties',
        'maximum', 'exclusiveMaximum', 'maxLength', 'maxItems', 'maxProperties',
        'pattern', 'format', 'uniqueItems', 'multipleOf', self::POLICY_KEYWORD,
    ];

    private const array LOWER_BOUNDS = ['minimum', 'exclusiveMinimum', 'minLength', 'minItems', 'minProperties'];

    private const array UPPER_BOUNDS = ['maximum', 'exclusiveMaximum', 'maxLength', 'maxItems', 'maxProperties'];

    /**
     * Additions found by the comparison in progress, as SchemaBreak records of an addition kind.
     *
     * @var list<SchemaBreak>
     */
    private array $additions = [];

    /**
     * @param array<string, mixed> $base the schema of the base tag
     * @param array<string, mixed> $head the schema of the working tree
     *
     * @return list<SchemaBreak>
     */
    public function compare(array $base, array $head): array
    {
        return $this->diff($base, $head)['breaks'];
    }

    /**
     * @param array<string, mixed> $base the schema of the base tag
     * @param array<string, mixed> $head the schema of the working tree
     *
     * @return array{breaks: list<SchemaBreak>, additions: list<SchemaBreak>}
     */
    public function diff(array $base, array $head): array
    {
        $breaks = [];
        $this->additions = [];
        $this->node($base, $head, '#', $breaks);

        return ['breaks' => $breaks, 'additions' => $this->additions];
    }

    /**
     * @param array<array-key, mixed> $base
     * @param array<array-key, mixed> $head
     * @param list<SchemaBreak>       $breaks
     */
    private function node(array $base, array $head, string $pointer, array &$breaks): void
    {
        if (($base['$ref'] ?? null) !== ($head['$ref'] ?? null)) {
            $breaks[] = new SchemaBreak('ref-changed', $pointer, sprintf('$ref %s -> %s', $this->show($base['$ref'] ?? null), $this->show($head['$ref'] ?? null)));

            return;
        }

        if (!$this->type($base, $head, $pointer, $breaks)) {
            return;
        }

        $this->constAndEnum($base, $head, $pointer, $breaks);
        $this->objectKeywords($base, $head, $pointer, $breaks);
        $this->arrayKeywords($base, $head, $pointer, $breaks);
        $this->defs($base, $head, $pointer, $breaks);
        $this->constraints($base, $head, $pointer, $breaks);
        $this->conditionals($base, $head, $pointer, $breaks);
        $this->unmodelled($base, $head, $pointer, $breaks);
    }

    /**
     * @param array<array-key, mixed> $base
     * @param array<array-key, mixed> $head
     * @param list<SchemaBreak>       $breaks
     *
     * @return bool false when the type changed and the node was reported
     */
    private function type(array $base, array $head, string $pointer, array &$breaks): bool
    {
        $baseTypes = $this->types($base);
        $headTypes = $this->types($head);

        if ($baseTypes === null && $headTypes !== null) {
            $breaks[] = new SchemaBreak('type-changed', $pointer, sprintf('type added (%s) where the base tag accepted any type', implode('|', $headTypes)));

            return false;
        }

        if ($baseTypes !== null && $headTypes !== null) {
            $dropped = array_values(array_diff($baseTypes, $headTypes));
            if ($dropped !== []) {
                $breaks[] = new SchemaBreak('type-changed', $pointer, sprintf('type %s -> %s', implode('|', $baseTypes), implode('|', $headTypes)));

                return false;
            }

            // A wider type lets the producer emit a value a reader built on the base type never handles.
            $added = array_values(array_diff($headTypes, $baseTypes));
            if ($added !== []) {
                $breaks[] = new SchemaBreak('type-widened', $pointer, sprintf('type %s -> %s', implode('|', $baseTypes), implode('|', $headTypes)));
            }
        }

        return true;
    }

    /**
     * @param array<array-key, mixed> $schema
     *
     * @return null|list<string>
     */
    private function types(array $schema): ?array
    {
        if (!isset($schema['type'])) {
            return null;
        }

        $types = array_map(strval(...), (array) $schema['type']);
        sort($types);

        return $types;
    }

    /**
     * @param array<array-key, mixed> $base
     * @param array<array-key, mixed> $head
     * @param list<SchemaBreak>       $breaks
     */
    private function constAndEnum(array $base, array $head, string $pointer, array &$breaks): void
    {
        $hasBaseConst = array_key_exists('const', $base);
        $hasHeadConst = array_key_exists('const', $head);

        if ($hasBaseConst && (!$hasHeadConst || $this->canonical($base['const']) !== $this->canonical($head['const'])) && !$this->enumContains($head, $base['const'])) {
            $breaks[] = new SchemaBreak('const-changed', $pointer, sprintf('const %s -> %s', $this->show($base['const']), $hasHeadConst ? $this->show($head['const']) : '(removed)'));
        }

        if (!$hasBaseConst && $hasHeadConst && !isset($base['enum'])) {
            $breaks[] = new SchemaBreak('const-changed', $pointer, sprintf('const %s added where the base tag accepted other values', $this->show($head['const'])));
        }

        $baseEnum = $this->enumValues($base);
        $headEnum = $this->enumValues($head);

        if ($baseEnum === null && $headEnum !== null && !$hasBaseConst) {
            $breaks[] = new SchemaBreak('enum-added', $pointer, 'enum added where the base tag accepted other values');
        }

        // A const that replaced an enum narrows it to that one value.
        if ($baseEnum !== null && $headEnum === null && $hasHeadConst) {
            foreach ($baseEnum as $key => $value) {
                if ($this->canonical($value) !== $this->canonical($head['const'])) {
                    $breaks[] = new SchemaBreak('enum-value-removed', $pointer . '/enum/' . $this->escape((string) $key), 'enum value ' . $this->show($value) . ' removed (the enum became a const)');
                }
            }
        }

        if ($baseEnum === null || $headEnum === null) {
            return;
        }

        foreach (array_diff_key($baseEnum, $headEnum) as $key => $value) {
            $breaks[] = new SchemaBreak('enum-value-removed', $pointer . '/enum/' . $this->escape((string) $key), 'enum value ' . $this->show($value) . ' removed');
        }

        // A missing annotation reads as `control` (fail closed).
        $baseOpen = ($base[self::POLICY_KEYWORD] ?? null) === 'open';
        $headOpen = ($head[self::POLICY_KEYWORD] ?? null) === 'open';

        if ($baseOpen && !$headOpen) {
            $breaks[] = new SchemaBreak('enum-policy-tightened', $pointer, 'x-enum-policy open -> control');
        } elseif (!$baseOpen && $headOpen) {
            $this->additions[] = new SchemaBreak('enum-policy-loosened', $pointer, 'x-enum-policy control -> open');
        }

        foreach (array_diff_key($headEnum, $baseEnum) as $key => $value) {
            $pointerOfValue = $pointer . '/enum/' . $this->escape((string) $key);
            if ($headOpen) {
                $this->additions[] = new SchemaBreak('enum-value-added', $pointerOfValue, 'new value ' . $this->show($value) . ' in an open enum');
            } else {
                $breaks[] = new SchemaBreak('enum-value-added', $pointerOfValue, 'new value ' . $this->show($value) . ' in a control enum');
            }
        }
    }

    /**
     * @param array<array-key, mixed> $schema
     *
     * @return null|array<string, mixed> enum values keyed by their canonical JSON
     */
    private function enumValues(array $schema): ?array
    {
        if (!isset($schema['enum']) || !is_array($schema['enum'])) {
            return null;
        }

        $values = [];
        foreach ($schema['enum'] as $value) {
            $values[$this->canonical($value)] = $value;
        }

        return $values;
    }

    /**
     * @param array<array-key, mixed> $schema
     */
    private function enumContains(array $schema, mixed $value): bool
    {
        $values = $this->enumValues($schema);

        return $values !== null && array_key_exists($this->canonical($value), $values);
    }

    /**
     * @param array<array-key, mixed> $base
     * @param array<array-key, mixed> $head
     * @param list<SchemaBreak>       $breaks
     */
    private function objectKeywords(array $base, array $head, string $pointer, array &$breaks): void
    {
        $baseProperties = $this->map($base['properties'] ?? null);
        $headProperties = $this->map($head['properties'] ?? null);

        foreach ($baseProperties as $name => $schema) {
            $path = $pointer . '/properties/' . $this->escape((string) $name);
            if (!array_key_exists($name, $headProperties)) {
                $breaks[] = new SchemaBreak('property-removed', $path, 'property removed');

                continue;
            }

            $this->child($schema, $headProperties[$name], $path, $breaks);
        }

        $headRequired = $this->strings($head['required'] ?? null);
        foreach (array_diff_key($headProperties, $baseProperties) as $name => $schema) {
            if (!in_array((string) $name, $headRequired, true)) {
                $this->additions[] = new SchemaBreak('property-added', $pointer . '/properties/' . $this->escape((string) $name), 'optional property added');
            }
        }

        $baseRequired = $this->strings($base['required'] ?? null);
        foreach (array_diff($headRequired, $baseRequired) as $name) {
            $breaks[] = new SchemaBreak('newly-required', $pointer . '/required/' . $this->escape($name), 'property is now required');
        }

        $this->additionalProperties($base, $head, $pointer, $breaks);

        if (isset($head['propertyNames'])) {
            if (!isset($base['propertyNames'])) {
                $breaks[] = new SchemaBreak('property-names-added', $pointer . '/propertyNames', 'propertyNames constrains keys that the base tag accepted');
            } elseif ($this->canonical($base['propertyNames']) !== $this->canonical($head['propertyNames'])) {
                $breaks[] = new SchemaBreak('property-names-changed', $pointer . '/propertyNames', 'propertyNames changed');
            }
        }
    }

    /**
     * @param array<array-key, mixed> $base
     * @param array<array-key, mixed> $head
     * @param list<SchemaBreak>       $breaks
     */
    private function additionalProperties(array $base, array $head, string $pointer, array &$breaks): void
    {
        $path = $pointer . '/additionalProperties';
        $baseValue = array_key_exists('additionalProperties', $base) ? $base['additionalProperties'] : true;
        $headValue = array_key_exists('additionalProperties', $head) ? $head['additionalProperties'] : true;

        if ($baseValue === false) {
            return;
        }

        if (is_array($baseValue) && is_array($headValue)) {
            $this->node($baseValue, $headValue, $path, $breaks);

            return;
        }

        if ($headValue !== true) {
            $breaks[] = new SchemaBreak('additional-properties-tightened', $path, sprintf('additionalProperties %s -> %s', $this->show($baseValue), is_array($headValue) ? 'a schema' : $this->show($headValue)));
        }
    }

    /**
     * @param array<array-key, mixed> $base
     * @param array<array-key, mixed> $head
     * @param list<SchemaBreak>       $breaks
     */
    private function arrayKeywords(array $base, array $head, string $pointer, array &$breaks): void
    {
        if (isset($head['items']) && is_array($head['items'])) {
            if (isset($base['items']) && is_array($base['items'])) {
                $this->node($base['items'], $head['items'], $pointer . '/items', $breaks);
            } else {
                $breaks[] = new SchemaBreak('items-added', $pointer . '/items', 'items constrains elements that the base tag accepted');
            }
        }

        foreach (['anyOf', 'oneOf'] as $keyword) {
            $this->alternatives($keyword, $base, $head, $pointer, $breaks);
        }

        $this->allOf($base, $head, $pointer, $breaks);
    }

    /**
     * Every alternative of the base tag still needs a compatible one:
     * the one at the same index first, then any other (a reordered list).
     *
     * @param array<array-key, mixed> $base
     * @param array<array-key, mixed> $head
     * @param list<SchemaBreak>       $breaks
     */
    private function alternatives(string $keyword, array $base, array $head, string $pointer, array &$breaks): void
    {
        $baseList = $this->list($base[$keyword] ?? null);
        $headList = $this->list($head[$keyword] ?? null);

        if ($baseList === [] && $headList !== []) {
            $breaks[] = new SchemaBreak($keyword . '-added', $pointer . '/' . $keyword, $keyword . ' constrains values that the base tag accepted');

            return;
        }

        if ($baseList !== [] && $headList === []) {
            $breaks[] = new SchemaBreak($keyword . '-removed', $pointer . '/' . $keyword, $keyword . ' removed');

            return;
        }

        $matched = $this->matchList($keyword, $baseList, $headList, $pointer, $breaks);

        foreach ($headList as $index => $schema) {
            if (in_array($index, $matched, true)) {
                continue;
            }

            $path = $pointer . '/' . $keyword . '/' . $index;

            if ($keyword === 'anyOf') {
                // A new alternative widens what the producer may emit, like a wider type.
                $breaks[] = new SchemaBreak('anyOf-alternative-added', $path, 'anyOf alternative added');

                continue;
            }

            // oneOf: a value matching two alternatives no longer validates, so the new one must be provably disjoint.
            $overlap = false;
            foreach ($headList as $other => $otherSchema) {
                if ($other !== $index && !$this->disjoint($schema, $otherSchema)) {
                    $overlap = true;

                    break;
                }
            }

            if ($overlap) {
                $breaks[] = new SchemaBreak('oneOf-alternative-overlap', $path, 'oneOf alternative added that may overlap an existing one');
            } else {
                $this->additions[] = new SchemaBreak('oneOf-alternative-added', $path, 'oneOf alternative added, disjoint from the others');
            }
        }
    }

    /**
     * Whether no value can match both schemas, as far as it is provable here:
     * disjoint types, or distinct const/enum values on a property both require.
     *
     * @param array<array-key, mixed> $first
     * @param array<array-key, mixed> $second
     */
    private function disjoint(array $first, array $second): bool
    {
        $firstTypes = $this->types($first);
        $secondTypes = $this->types($second);
        if ($firstTypes !== null && $secondTypes !== null) {
            $expand = static fn (array $types): array => in_array('integer', $types, true) ? [...$types, 'number'] : $types;
            if (array_intersect($expand($firstTypes), $expand($secondTypes)) === []) {
                return true;
            }
        }

        $firstProperties = $this->map($first['properties'] ?? null);
        $secondProperties = $this->map($second['properties'] ?? null);
        $shared = array_intersect($this->strings($first['required'] ?? null), $this->strings($second['required'] ?? null));

        foreach ($shared as $name) {
            $firstValues = is_array($firstProperties[$name] ?? null) ? $this->valueSet($firstProperties[$name]) : null;
            $secondValues = is_array($secondProperties[$name] ?? null) ? $this->valueSet($secondProperties[$name]) : null;
            if ($firstValues !== null && $secondValues !== null && array_intersect_key($firstValues, $secondValues) === []) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<array-key, mixed> $schema
     *
     * @return null|array<string, mixed> the values a const or an enum allows, keyed by canonical JSON
     */
    private function valueSet(array $schema): ?array
    {
        if (array_key_exists('const', $schema)) {
            return [$this->canonical($schema['const']) => $schema['const']];
        }

        return $this->enumValues($schema);
    }

    /**
     * @param array<array-key, mixed> $base
     * @param array<array-key, mixed> $head
     * @param list<SchemaBreak>       $breaks
     */
    private function allOf(array $base, array $head, string $pointer, array &$breaks): void
    {
        $baseList = $this->list($base['allOf'] ?? null);
        $headList = $this->list($head['allOf'] ?? null);

        $matched = $this->matchList('allOf', $baseList, $headList, $pointer, $breaks);
        $baseProperties = $this->map($base['properties'] ?? null);

        foreach ($headList as $index => $schema) {
            if (in_array($index, $matched, true)) {
                continue;
            }

            // An `if`/`then` entry is accepted only when it binds the payload of a discriminator value that is new in this diff.
            if (isset($schema['if'], $schema['then']) && $this->bindsNewValue($schema['if'], $baseProperties)) {
                continue;
            }

            $breaks[] = new SchemaBreak('allOf-tightened', $pointer . '/allOf/' . $index, 'allOf constraint added');
        }
    }

    /**
     * Whether an `if` condition only tests const/enum values of properties that did not allow
     * those values in the base: the property is new, or its base const/enum lacks the value.
     * A base property without a const or an enum accepted every value, so none is new.
     *
     * @param array<array-key, mixed> $properties the `properties` of the base node
     */
    private function bindsNewValue(mixed $condition, array $properties): bool
    {
        if (!is_array($condition) || !is_array($condition['properties'] ?? null) || $condition['properties'] === []) {
            return false;
        }

        foreach ($condition['properties'] as $name => $schema) {
            $values = is_array($schema) ? $this->valueSet($schema) : null;
            if ($values === null) {
                return false;
            }

            if (!array_key_exists($name, $properties)) {
                continue;
            }

            $existing = is_array($properties[$name]) ? $this->valueSet($properties[$name]) : null;
            if ($existing === null || array_intersect_key($values, $existing) !== []) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param list<array<array-key, mixed>> $baseList
     * @param list<array<array-key, mixed>> $headList
     * @param list<SchemaBreak>             $breaks
     *
     * @return list<int> indexes of the head entries that a base entry matched
     */
    private function matchList(string $keyword, array $baseList, array $headList, string $pointer, array &$breaks): array
    {
        $matched = [];

        foreach ($baseList as $index => $schema) {
            $path = $pointer . '/' . $keyword . '/' . $index;
            $same = null;
            $candidates = array_unique([$index, ...array_keys($headList)]);

            foreach ($candidates as $candidate) {
                if (!isset($headList[$candidate]) || in_array($candidate, $matched, true)) {
                    continue;
                }

                $scratch = [];
                $kept = $this->additions;
                $this->node($schema, $headList[$candidate], $path, $scratch);
                if ($scratch === []) {
                    $same = $candidate;

                    break;
                }

                $this->additions = $kept;
            }

            if ($same !== null) {
                $matched[] = $same;

                continue;
            }

            if (isset($headList[$index])) {
                $matched[] = $index;
                $this->node($schema, $headList[$index], $path, $breaks);

                continue;
            }

            $breaks[] = new SchemaBreak($keyword . '-removed', $path, 'entry removed');
        }

        return $matched;
    }

    /**
     * @param array<array-key, mixed> $base
     * @param array<array-key, mixed> $head
     * @param list<SchemaBreak>       $breaks
     */
    private function defs(array $base, array $head, string $pointer, array &$breaks): void
    {
        $baseDefs = $this->map($base['$defs'] ?? null);
        $headDefs = $this->map($head['$defs'] ?? null);

        foreach ($baseDefs as $name => $schema) {
            $path = $pointer . '/$defs/' . $this->escape((string) $name);
            if (!array_key_exists($name, $headDefs)) {
                $breaks[] = new SchemaBreak('def-removed', $path, '$def removed');

                continue;
            }

            $this->child($schema, $headDefs[$name], $path, $breaks);
        }

        foreach (array_diff_key($headDefs, $baseDefs) as $name => $schema) {
            $this->additions[] = new SchemaBreak('def-added', $pointer . '/$defs/' . $this->escape((string) $name), '$def added');
        }
    }

    /**
     * @param array<array-key, mixed> $base
     * @param array<array-key, mixed> $head
     * @param list<SchemaBreak>       $breaks
     */
    private function constraints(array $base, array $head, string $pointer, array &$breaks): void
    {
        foreach (self::LOWER_BOUNDS as $keyword) {
            if (isset($head[$keyword]) && (!isset($base[$keyword]) || $head[$keyword] > $base[$keyword])) {
                $breaks[] = new SchemaBreak('constraint-tightened', $pointer . '/' . $keyword, sprintf('%s %s -> %s', $keyword, $this->show($base[$keyword] ?? null), $this->show($head[$keyword])));
            }
        }

        foreach (self::UPPER_BOUNDS as $keyword) {
            if (isset($head[$keyword]) && (!isset($base[$keyword]) || $head[$keyword] < $base[$keyword])) {
                $breaks[] = new SchemaBreak('constraint-tightened', $pointer . '/' . $keyword, sprintf('%s %s -> %s', $keyword, $this->show($base[$keyword] ?? null), $this->show($head[$keyword])));
            }
        }

        foreach (['pattern', 'format', 'multipleOf'] as $keyword) {
            if (isset($head[$keyword]) && ($base[$keyword] ?? null) !== $head[$keyword]) {
                $breaks[] = new SchemaBreak('constraint-tightened', $pointer . '/' . $keyword, sprintf('%s %s -> %s', $keyword, $this->show($base[$keyword] ?? null), $this->show($head[$keyword])));
            }
        }

        if (($head['uniqueItems'] ?? false) === true && ($base['uniqueItems'] ?? false) !== true) {
            $breaks[] = new SchemaBreak('constraint-tightened', $pointer . '/uniqueItems', 'uniqueItems added');
        }
    }

    /**
     * `if` must stay as it was; `then` is compared as a schema.
     *
     * @param array<array-key, mixed> $base
     * @param array<array-key, mixed> $head
     * @param list<SchemaBreak>       $breaks
     */
    private function conditionals(array $base, array $head, string $pointer, array &$breaks): void
    {
        if (isset($base['if']) && $this->canonical($base['if']) !== $this->canonical($head['if'] ?? null)) {
            $breaks[] = new SchemaBreak('keyword-changed', $pointer . '/if', 'if condition changed');
        }

        if (isset($base['then'], $head['then']) && is_array($base['then']) && is_array($head['then'])) {
            $this->node($base['then'], $head['then'], $pointer . '/then', $breaks);
        }

        if (isset($base['then']) && !isset($head['then'])) {
            $breaks[] = new SchemaBreak('keyword-changed', $pointer . '/then', 'then removed');
        }
    }

    /**
     * @param array<array-key, mixed> $base
     * @param array<array-key, mixed> $head
     * @param list<SchemaBreak>       $breaks
     */
    private function unmodelled(array $base, array $head, string $pointer, array &$breaks): void
    {
        $keywords = array_unique([...array_keys($base), ...array_keys($head)]);

        foreach ($keywords as $keyword) {
            $keyword = (string) $keyword;
            if (in_array($keyword, self::IGNORED, true) || in_array($keyword, self::MODELLED, true) || str_starts_with($keyword, 'x-')) {
                continue;
            }

            if ($this->canonical($base[$keyword] ?? null) !== $this->canonical($head[$keyword] ?? null)) {
                $breaks[] = new SchemaBreak('keyword-changed', $pointer . '/' . $this->escape($keyword), sprintf('keyword %s changed and the comparison does not model it', $keyword));
            }
        }
    }

    /**
     * @param list<SchemaBreak> $breaks
     */
    private function child(mixed $base, mixed $head, string $pointer, array &$breaks): void
    {
        if (is_array($base) && is_array($head)) {
            $this->node($base, $head, $pointer, $breaks);

            return;
        }

        if ($base === true && $head !== true) {
            $breaks[] = new SchemaBreak('constraint-tightened', $pointer, 'a schema that accepted any value now constrains it');
        }
    }

    /**
     * @return array<array-key, mixed>
     */
    private function map(mixed $value): array
    {
        return is_array($value) ? $value : [];
    }

    /**
     * @return list<array<array-key, mixed>>
     */
    private function list(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        return array_values(array_filter($value, is_array(...)));
    }

    /**
     * @return list<string>
     */
    private function strings(mixed $value): array
    {
        return is_array($value) ? array_values(array_map(strval(...), $value)) : [];
    }

    private function canonical(mixed $value): string
    {
        return json_encode($this->sorted($value), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    private function sorted(mixed $value): mixed
    {
        if (!is_array($value)) {
            return $value;
        }

        $value = array_map($this->sorted(...), $value);
        if (!array_is_list($value)) {
            ksort($value);
        }

        return $value;
    }

    private function show(mixed $value): string
    {
        return $value === null ? '(none)' : json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    private function escape(string $segment): string
    {
        return str_replace(['~', '/'], ['~0', '~1'], $segment);
    }
}
