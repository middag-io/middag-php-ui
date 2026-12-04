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

use InvalidArgumentException;
use Middag\Ui\Shared\UrlSchemeGuard;

/**
 * A value object whose URL field goes through the guard: the architecture
 * test for the URL scheme guard must not report it.
 *
 * @internal
 */
final readonly class GuardedUrlField
{
    /**
     * @throws InvalidArgumentException when $docsUrl uses an unsafe scheme
     */
    public function __construct(public string $docsUrl)
    {
        UrlSchemeGuard::assertSafe($docsUrl, 'GuardedUrlField docsUrl');
    }
}
