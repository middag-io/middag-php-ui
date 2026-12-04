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
use JsonSerializable;
use stdClass;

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

    /** A key that names a URL on the wire: `href`, `url`, `endpoint` and any `...Href`, `...Url`, `...Endpoint`. */
    private const string URL_KEY = '/(href|url|endpoint)$|^(redirect|learnMore)$/i';

    private function __construct() {}

    /**
     * Whether a map key names a URL on the wire.
     */
    public static function isUrlKey(string $key): bool
    {
        return preg_match(self::URL_KEY, $key) === 1;
    }

    /**
     * Check every URL field of loose data, however deep it sits.
     *
     * Walks arrays, `stdClass` and {@see JsonSerializable} values; a string
     * under a URL key (see {@see self::isUrlKey()}) goes through
     * {@see self::assertSafe()}. Other values are not read.
     *
     * @param string $field names the data in the exception message, e.g. `dense_table block data`
     *
     * @throws InvalidArgumentException when a URL field uses an unsafe scheme
     */
    public static function assertTree(mixed $data, string $field): void
    {
        if ($data instanceof JsonSerializable) {
            $data = $data->jsonSerialize();
        }

        if ($data instanceof stdClass) {
            $data = get_object_vars($data);
        }

        if (!is_array($data)) {
            return;
        }

        foreach ($data as $key => $value) {
            $path = $field . (is_int($key) ? '[' . $key . ']' : '.' . $key);

            if (is_string($key) && is_string($value) && self::isUrlKey($key)) {
                self::assertSafe($value, $path);

                continue;
            }

            self::assertTree($value, $path);
        }
    }

    /**
     * Check that a map has only string keys.
     *
     * A list such as `['/users/{id}']` has integer keys and would serialize
     * as a JSON array where the contract declares an object.
     *
     * @param array<array-key, mixed> $map
     * @param string                  $field names the map in the exception message
     *
     * @throws InvalidArgumentException when a key is not a string
     */
    public static function assertStringKeys(array $map, string $field): void
    {
        foreach (array_keys($map) as $key) {
            if (!is_string($key)) {
                throw new InvalidArgumentException(sprintf('%s must be a map with string keys; found the key %d.', $field, $key));
            }
        }
    }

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
