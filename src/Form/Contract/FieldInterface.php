<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Form\Contract;

use Middag\Ui\Form\FieldDefinition;

/**
 * Contract for fields. middag-io/ui ships no implementation: the field classes
 * of the framework and adapter layers implement it.
 *
 * The fluent DSL builder must be able to produce an immutable FieldDefinition
 * consumed by renderer adapters.
 *
 * @api
 */
interface FieldInterface
{
    /** Final immutable representation consumed by renderers. */
    public function toDefinition(): FieldDefinition;

    public function name(): string;
}
