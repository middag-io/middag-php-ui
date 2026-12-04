<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Tests\Fixtures\UrlGuard;

/**
 * A value object with a URL field that nothing checks: the architecture test
 * for the URL scheme guard must report it.
 *
 * @internal
 */
final readonly class UnguardedUrlField
{
    public function __construct(public string $docsUrl) {}
}
