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
 * A builder with a URL parameter that nothing checks: the architecture test
 * for the URL scheme guard must report it.
 *
 * @internal
 */
final class UnguardedUrlBuilder
{
    /** @var list<string> */
    private array $links = [];

    public function link(string $href): static
    {
        $this->links[] = $href;

        return $this;
    }

    /** @return list<string> */
    public function links(): array
    {
        return $this->links;
    }
}
