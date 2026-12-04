<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Condition;

use Middag\Ui\Shared\Enum\ConditionOperator;

/**
 * Conditional rule attached to a field (visibleWhen, requiredWhen, etc.).
 *
 * @api
 */
final readonly class Condition
{
    public const string KIND_VISIBLE_WHEN = 'visibleWhen';

    public const string KIND_HIDDEN_WHEN = 'hiddenWhen';

    public const string KIND_REQUIRED_WHEN = 'requiredWhen';

    public const string KIND_DISABLED_WHEN = 'disabledWhen';

    public function __construct(
        public string $field,
        public ConditionOperator $operator,
        public mixed $value,
        public string $kind = self::KIND_VISIBLE_WHEN,
    ) {}
}
