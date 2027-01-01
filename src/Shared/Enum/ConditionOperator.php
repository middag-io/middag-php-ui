<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2027 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Shared\Enum;

use Middag\Ui\Form\FormCondition;
use Middag\Ui\Shared\Concerns\ProvidesJsonSchema;

/**
 * Catalog of condition operators for form field visibility rules.
 *
 * Used to declare reactive conditions between form fields. Every value of
 * this catalogue is a valid {@see FormCondition} `operator` on the wire. The
 * enum has no `$def` of its own in the published schema: `FormCondition`
 * carries its values as an inline enum.
 *
 * @api
 */
enum ConditionOperator: string
{
    use ProvidesJsonSchema;

    // ── Equality ──────────────────────────────
    case Eq = 'equals';

    case Neq = 'not_equals';

    // ── Set membership ────────────────────────
    case In = 'in';

    case NotIn = 'not_in';

    // ── Numeric comparison ────────────────────
    case Gt = 'gt';

    case Gte = 'gte';

    case Lt = 'lt';

    case Lte = 'lte';

    // ── Boolean / presence ────────────────────
    /**
     * The field value is not falsy (see {@see self::Falsy}).
     */
    case Truthy = 'truthy';

    /**
     * PHP casts the field value to `false`: `null`, `false`, `0`, `0.0`,
     * `'0'`, `''` or `[]`.
     */
    case Falsy = 'falsy';

    case Exists = 'exists';

    /**
     * The field value is `null`, `''` or `[]`.
     */
    case Empty = 'empty';

    // ── Pattern ───────────────────────────────
    /**
     * The value is an ECMAScript regular expression pattern, without
     * delimiters or flags, read as the `v` flag reads it (see
     * {@see FormCondition}).
     */
    case Matches = 'matches';
}
