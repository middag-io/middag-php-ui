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
 * Exceptions fail closed: an entry keyed to a tag other than the current base
 * does not apply and fails the gate (`otherTags()`), so a stale acceptance is
 * removed when a newer tag is published instead of lingering unseen.
 *
 * @internal
 */
final readonly class CompatExceptions
{
    /**
     * @param array<string, string> $reasons   reason by break id, for one base tag
     * @param list<string>          $otherTags tags other than the base that still list exceptions
     */
    private function __construct(private array $reasons, private array $otherTags = []) {}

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

        $otherTags = [];
        foreach ($decoded as $tag => $others) {
            $tag = (string) $tag;
            if ($tag === $baseTag) {
                continue;
            }

            if (!is_array($others) || !array_is_list($others)) {
                throw new InvalidArgumentException(sprintf('Exceptions of "%s" must be a list of {"break", "reason"} objects.', $tag));
            }

            if ($others !== []) {
                $otherTags[] = $tag;
            }
        }

        return new self($reasons, $otherTags);
    }

    /**
     * @return list<string> the tags, other than the base, that still list exceptions
     */
    public function otherTags(): array
    {
        return $this->otherTags;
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
