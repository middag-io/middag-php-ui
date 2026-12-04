<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Tests\Support;

/**
 * Lists the URL keys of a set of schema `$defs`: every property whose name is
 * `href`, `url`, `endpoint` or ends in `Href`, `Url` or `Endpoint`, and every
 * property declared `format: uri`.
 *
 * @internal
 */
final class UrlKeyScan
{
    /** URL keys whose name says nothing about a URL. */
    private const array EXTRA_KEYS = ['FormPanelBlockData.action'];

    private function __construct() {}

    /**
     * @param array<string, mixed> $defs
     *
     * @return list<string> `Def.path.to.property`, sorted and without duplicates
     */
    public static function keys(array $defs): array
    {
        $found = [];
        foreach ($defs as $name => $schema) {
            self::walk($schema, (string) $name, $found);
        }

        $found = array_values(array_unique($found));
        sort($found);

        return $found;
    }

    /**
     * @param array<string, mixed> $defs
     * @param list<string>         $covered keys that have a probe
     *
     * @return list<string> the URL keys of `$defs` that `$covered` does not name
     */
    public static function missing(array $defs, array $covered): array
    {
        return array_values(array_diff(self::keys($defs), $covered));
    }

    /**
     * @param list<string> $found
     */
    private static function walk(mixed $node, string $path, array &$found): void
    {
        if (!is_array($node)) {
            return;
        }

        foreach ($node as $key => $value) {
            if ($key === 'properties' && is_array($value)) {
                foreach ($value as $property => $schema) {
                    $property = (string) $property;
                    $isUri = is_array($schema) && ($schema['format'] ?? null) === 'uri';
                    $named = preg_match('/^(href|url|endpoint|redirect|learnMore)$|(Href|Url|Endpoint)$/i', $property) === 1;
                    if ($isUri || $named || in_array($path . '.' . $property, self::EXTRA_KEYS, true)) {
                        $found[] = $path . '.' . $property;
                    }

                    self::walk($schema, $path . '.' . $property, $found);
                }

                continue;
            }

            self::walk($value, $path, $found);
        }
    }
}
