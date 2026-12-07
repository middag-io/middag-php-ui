<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Example\PurityFixture;

use ExampleVendor\Unlisted\Client;

/**
 * CI fixture: requires and imports a package outside the allowlist of the
 * ui, which depends on no package at runtime. The purity gate reports both.
 *
 * @internal
 */
final readonly class Leak
{
    public function __construct(
        public Client $client,
    ) {}
}
