<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2027 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Schema;

use InvalidArgumentException;

/**
 * Evolution policy of every enum on the wire: the single source of the
 * `x-enum-policy` annotation of the published schema.
 *
 * - `open`: an open vocabulary. A client falls back to a safe default for a
 *   value it does not know, so adding a value is a MINOR change.
 * - `control`: a closed control enum or discriminator. A client matches it
 *   exhaustively, so adding a value is a MAJOR change.
 *
 * Enums that have a `$def` are listed in {@see self::DEFS} by schema name;
 * enums written inline in the schema are listed in {@see self::INLINE} by the
 * place they appear. The "Enum evolution on the wire" section of
 * API-STABILITY.md states the same policy in prose, and an architecture test
 * fails when the two disagree.
 *
 * @internal
 */
final class EnumPolicy
{
    public const string KEYWORD = 'x-enum-policy';

    public const string OPEN = 'open';

    public const string CONTROL = 'control';

    /**
     * Policy of each enum `$def`, keyed by schema name.
     *
     * @var array<string, 'control'|'open'>
     */
    public const array DEFS = [
        'ActionIntent' => self::OPEN,
        'NotificationLevel' => self::OPEN,
        'ThemeMode' => self::OPEN,
        'ValueFormat' => self::OPEN,
        'ColumnVariant' => self::OPEN,
        'FilterType' => self::OPEN,
        'ChartType' => self::OPEN,
        'CardGridVariant' => self::OPEN,
        'DeltaDirection' => self::OPEN,
        'Tone' => self::OPEN,
        'Emphasis' => self::OPEN,
        'EmptyStateVariant' => self::OPEN,
        'TimestampFormat' => self::OPEN,
        'ConditionalActionVariant' => self::OPEN,
        'Size' => self::OPEN,
        'FieldType' => self::OPEN,
        'FormComponent' => self::OPEN,
        'HttpMethod' => self::CONTROL,
        'ActionTargetKind' => self::CONTROL,
        'FragmentKind' => self::CONTROL,
        'RegionUpdateMode' => self::CONTROL,
        'RenderTarget' => self::CONTROL,
    ];

    /**
     * Policy of each inline enum, keyed by where it appears.
     *
     * @var array<string, 'control'|'open'>
     */
    public const array INLINE = [
        'FormCondition.operator' => self::CONTROL,
        'FormPanelBlockData.method' => self::CONTROL,
        'EditablePanelDescriptor.submitMethod' => self::CONTROL,
        'EmptyStateBlockData cta.method' => self::CONTROL,
        'DenseTableSort.direction' => self::CONTROL,
        'BlockDescriptor.key dense_table' => self::CONTROL,
        'FormFieldNode.props.documentScope' => self::CONTROL,
        'FormGroupNode.columns' => self::CONTROL,
        'DetailPanelBlockData.columns' => self::CONTROL,
        'FormFieldNode.component' => self::OPEN,
        'FormFieldNode.props.pattern' => self::CONTROL,
        'DenseTableFilterDef.type' => self::OPEN,
        'CardGridColumnDef.kind' => self::OPEN,
        'DetailPanelFieldDef.kind' => self::OPEN,
        'DateRangeValue.period' => self::CONTROL,
        'DateRangeValue.operator' => self::CONTROL,
        'ActionTarget.panel.submitMethod' => self::CONTROL,
        'AllowedLinks.schemes' => self::OPEN,
    ];

    private function __construct() {}

    /**
     * The policy of an enum `$def`.
     *
     * @throws InvalidArgumentException when the `$def` has no declared policy
     */
    public static function forDef(string $name): string
    {
        return self::DEFS[$name] ?? throw new InvalidArgumentException(sprintf('Enum $def "%s" has no declared evolution policy.', $name));
    }

    /**
     * The policy of an inline enum, as the `x-enum-policy` entry to merge into
     * the schema node that carries the `enum`.
     *
     * @return array<string, 'control'|'open'>
     *
     * @throws InvalidArgumentException when the place has no declared policy
     */
    public static function inline(string $place): array
    {
        return [self::KEYWORD => self::INLINE[$place] ?? throw new InvalidArgumentException(sprintf('Inline enum "%s" has no declared evolution policy.', $place))];
    }
}
