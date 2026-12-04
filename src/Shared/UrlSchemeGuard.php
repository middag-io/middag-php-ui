<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Shared;

use InvalidArgumentException;

/**
 * The one guard every URL field of the contract goes through.
 *
 * A URL that starts with `javascript:`, `data:` or `vbscript:` runs code or
 * embeds content in the client, so it is refused. The check ignores case,
 * whitespace and control characters, because a browser strips them before it
 * reads the scheme (` JaVaScRiPt:x` and `java\tscript:x` are the same scheme).
 * Anything else passes: a path, a relative URL, `https:`, `mailto:` and any
 * other scheme; the guard names what is unsafe, it does not allow-list.
 *
 * @internal
 */
final class UrlSchemeGuard
{
    /** Schemes that run code or embed content in the client. */
    private const array UNSAFE_SCHEMES = ['javascript:', 'data:', 'vbscript:'];

    private function __construct() {}

    /**
     * @param null|string $url   the value to check; null is accepted (the field is absent)
     * @param string      $field names the field in the exception message, e.g. `Breadcrumb href`
     *
     * @throws InvalidArgumentException when the URL uses an unsafe scheme
     */
    public static function assertSafe(?string $url, string $field): void
    {
        if ($url === null) {
            return;
        }

        $normalized = strtolower((string) preg_replace('/[\x00-\x20\x7F]+/', '', $url));

        foreach (self::UNSAFE_SCHEMES as $scheme) {
            if (str_starts_with($normalized, $scheme)) {
                throw new InvalidArgumentException(sprintf('%s must not use the %s scheme.', $field, rtrim($scheme, ':')));
            }
        }
    }
}
