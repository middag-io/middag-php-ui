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

use Middag\Ui\Block\Contract\LayoutElementInterface;
use Middag\Ui\Form\FieldMessage;
use Middag\Ui\Form\FormState;

/**
 * Contract for forms. Implemented by form classes in the framework/adapter layers.
 *
 * Covers the full lifecycle: schema declaration → hydration → validation → submission.
 * The host resolver chain hydrates and validates the form before the controller executes.
 *
 * Submission rule: an optional empty field is sent as null or omitted, never
 * as an empty string in JSON. An implementation reads a missing key and `null` the same
 * way.
 *
 * @api
 */
interface FormInterface
{
    /** @return array<int, FieldInterface|LayoutElementInterface> */
    public function schema(): array;

    /** Hydrate form with input data (POST/JSON). Resolver chain calls this. */
    public function hydrate(array $input): void;

    /** Run validation (schema-derived + optional FormRequestInterface). */
    public function validate(): void;

    /** True when form was submitted (input not empty) AND validate() passed. */
    public function isSubmittedAndValid(): bool;

    /**
     * Validated, normalized data ready for the service layer.
     *
     * Returns only the keys declared by the schema (flattened across sections
     * and groups), never an extra key the payload carried.
     *
     * @return array<string, mixed>
     */
    public function validated(): array;

    /**
     * Per-field validation errors: a message, a structured message
     * ({@see FieldMessage}, or its serialized array) or a list of either.
     *
     * @return array<string, array{message: string, key: string, domain: string, params?: array<string, mixed>}|FieldMessage|list<array{message: string, key: string, domain: string, params?: array<string, mixed>}|FieldMessage|string>|string>
     */
    public function errors(): array;

    /** Underlying form state value object. */
    public function state(): FormState;
}
