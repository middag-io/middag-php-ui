<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2027 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Region;

use InvalidArgumentException;
use JsonSerializable;
use Middag\Ui\Shared\UrlSchemeGuard;

/**
 * Polling / live-refresh configuration for a block or inspector.
 *
 * Covers near-real-time refresh. SSE / websocket transport is out of MVP
 * scope.
 *
 * @api
 */
final readonly class PollConfig implements JsonSerializable
{
    /**
     * @param int      $intervalMs  time between two requests, 0 = the client does not ask
     * @param null|int $stopAfterMs time after which the client stops asking; null or 0 = never
     *
     * @throws InvalidArgumentException when $endpoint uses a javascript:, data: or vbscript: scheme, or
     *                                  $intervalMs or $stopAfterMs is negative
     */
    public function __construct(
        public string $endpoint,
        public int $intervalMs,
        public ?int $stopAfterMs = null,
        public bool $pauseWhenHidden = true,
    ) {
        UrlSchemeGuard::assertSafe($endpoint, 'PollConfig endpoint');

        if ($intervalMs < 0) {
            throw new InvalidArgumentException(sprintf('PollConfig intervalMs is not negative, %d given.', $intervalMs));
        }

        if ($stopAfterMs !== null && $stopAfterMs < 0) {
            throw new InvalidArgumentException(sprintf('PollConfig stopAfterMs is not negative, %d given.', $stopAfterMs));
        }
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        $payload = [
            'endpoint' => $this->endpoint,
            'intervalMs' => $this->intervalMs,
            'pauseWhenHidden' => $this->pauseWhenHidden,
        ];

        if ($this->stopAfterMs !== null) {
            $payload['stopAfterMs'] = $this->stopAfterMs;
        }

        return $payload;
    }

    /**
     * @api
     *
     * @return array<string, mixed>
     */
    public static function jsonSchema(): array
    {
        return ['type' => 'object', 'required' => ['endpoint', 'intervalMs', 'pauseWhenHidden'],
            'properties' => ['endpoint' => ['type' => 'string'], 'intervalMs' => ['type' => 'integer', 'minimum' => 0], 'pauseWhenHidden' => ['type' => 'boolean'], 'stopAfterMs' => ['type' => 'integer', 'minimum' => 0]],
            'additionalProperties' => false];
    }
}
