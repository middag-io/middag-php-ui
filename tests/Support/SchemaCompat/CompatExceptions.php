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

use InvalidArgumentException;

/**
 * The accepted breaks of one release candidate, keyed by the base tag they
 * were measured against.
 *
 * File shape: `{"<base tag>": [{"break": "<kind> <pointer>", "reason": "<one line>"}]}`.
 * Entries under another tag are ignored: once a newer tag is published the
 * old acceptance no longer applies.
 *
 * @internal
 */
final readonly class CompatExceptions
{
    /**
     * @param array<string, string> $reasons reason by break id, for one base tag
     */
    private function __construct(private array $reasons) {}

    public static function none(): self
    {
        return new self([]);
    }

    /**
     * @param array<array-key, mixed> $decoded the decoded exceptions file
     *
     * @throws InvalidArgumentException when an entry is malformed
     */
    public static function forTag(array $decoded, string $baseTag): self
    {
        $entries = $decoded[$baseTag] ?? [];
        if (!is_array($entries) || !array_is_list($entries)) {
            throw new InvalidArgumentException(sprintf('Exceptions of "%s" must be a list of {"break", "reason"} objects.', $baseTag));
        }

        $reasons = [];
        foreach ($entries as $entry) {
            $id = is_array($entry) ? ($entry['break'] ?? null) : null;
            $reason = is_array($entry) ? ($entry['reason'] ?? null) : null;

            if (!is_string($id) || trim($id) === '' || !is_string($reason) || trim($reason) === '') {
                throw new InvalidArgumentException(sprintf('Each exception of "%s" needs a non-empty "break" and "reason".', $baseTag));
            }

            if (isset($reasons[$id])) {
                throw new InvalidArgumentException(sprintf('Exception "%s" of "%s" is listed twice.', $id, $baseTag));
            }

            $reasons[$id] = $reason;
        }

        return new self($reasons);
    }

    public function reason(SchemaBreak $break): ?string
    {
        return $this->reasons[$break->id()] ?? null;
    }

    /**
     * @param list<SchemaBreak> $breaks
     *
     * @return list<string> the break ids that name no break
     */
    public function unused(array $breaks): array
    {
        $seen = array_flip(array_map(static fn (SchemaBreak $break): string => $break->id(), $breaks));

        return array_values(array_filter(array_keys($this->reasons), static fn (string $id): bool => !isset($seen[$id])));
    }
}
