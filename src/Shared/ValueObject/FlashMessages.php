<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Shared\ValueObject;

use JsonSerializable;
use stdClass;

/**
 * One-shot flash messages for the next render: a map from level (`success`,
 * `error`, `info`, `warning`) to a non-empty list of message strings.
 *
 * The shape is the one a session flash bag hands out for all levels: a list of
 * strings per level, so `fromArray()` takes such an array as it is. A level
 * never carries a bare string on the wire.
 *
 * Only the levels that carry text are emitted. Items that are not strings and
 * items that are empty or whitespace-only are discarded, and a level left with
 * no item is omitted. Keys outside {@see self::KEYS} are discarded, not
 * rejected. An empty set serializes to `{}`. The text is data: it is neither
 * interpreted nor escaped here, and the client escapes it on render.
 *
 * @api
 */
final readonly class FlashMessages implements JsonSerializable
{
    /** The only keys the wire accepts. */
    public const array KEYS = ['success', 'error', 'info', 'warning'];

    /** @var list<string> */
    public array $success;

    /** @var list<string> */
    public array $error;

    /** @var list<string> */
    public array $info;

    /** @var list<string> */
    public array $warning;

    /**
     * @param array<array-key, mixed> $success messages of the level; only the non-blank strings are kept
     * @param array<array-key, mixed> $error   messages of the level; only the non-blank strings are kept
     * @param array<array-key, mixed> $info    messages of the level; only the non-blank strings are kept
     * @param array<array-key, mixed> $warning messages of the level; only the non-blank strings are kept
     */
    public function __construct(
        array $success = [],
        array $error = [],
        array $info = [],
        array $warning = [],
    ) {
        $this->success = $this->normalize($success);
        $this->error = $this->normalize($error);
        $this->info = $this->normalize($info);
        $this->warning = $this->normalize($warning);
    }

    /**
     * Build from a raw flash map, for example the array a session flash bag
     * returns for all levels (`array<string, list<string>>`). A `danger` level
     * is read as `error`, after the messages of `error` itself: it is the word
     * of a notification for the same thing. The other keys outside
     * {@see self::KEYS} are discarded, and so is a level that is not an array.
     * A level that is an array is reindexed in order (`array_values`), so its
     * keys are dropped, and only its non-blank string items are kept; none of
     * this is rejected.
     *
     * @param array<array-key, mixed> $raw
     */
    public static function fromArray(array $raw): self
    {
        $values = [];
        foreach (self::KEYS as $key) {
            $level = $raw[$key] ?? null;
            $values[$key] = is_array($level) ? $level : [];
        }

        if (is_array($raw['danger'] ?? null)) {
            $values['error'] = [...array_values($values['error']), ...array_values($raw['danger'])];
        }

        return new self(
            success: $values['success'],
            error: $values['error'],
            info: $values['info'],
            warning: $values['warning'],
        );
    }

    /** @return array<string, list<string>>|stdClass */
    public function jsonSerialize(): array|stdClass
    {
        $payload = array_filter([
            'success' => $this->success,
            'error' => $this->error,
            'info' => $this->info,
            'warning' => $this->warning,
        ], static fn (array $messages): bool => $messages !== []);

        return $payload === [] ? new stdClass() : $payload;
    }

    /**
     * @api
     *
     * @return array<string, mixed>
     */
    public static function jsonSchema(): array
    {
        $level = ['type' => 'array', 'items' => ['type' => 'string'], 'minItems' => 1];

        return ['type' => 'object',
            'properties' => [
                'success' => $level,
                'error' => $level,
                'info' => $level,
                'warning' => $level,
            ],
            'additionalProperties' => false];
    }

    /**
     * @param array<array-key, mixed> $messages
     *
     * @return list<string>
     */
    private function normalize(array $messages): array
    {
        return array_values(array_filter(
            $messages,
            static fn (mixed $message): bool => is_string($message) && trim($message) !== '',
        ));
    }
}
