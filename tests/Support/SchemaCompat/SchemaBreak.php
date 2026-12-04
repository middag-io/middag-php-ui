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
 * One incompatible change between two versions of a schema.
 *
 * `id()` is the stable text an exception names: the kind, a space and the
 * JSON Pointer of the node, for example
 * `property-removed #/$defs/SharedProps/properties/csrf_token`.
 *
 * @internal
 */
final readonly class SchemaBreak
{
    public function __construct(
        public string $kind,
        public string $pointer,
        public string $detail,
    ) {}

    public function id(): string
    {
        return $this->kind . ' ' . $this->pointer;
    }
}
