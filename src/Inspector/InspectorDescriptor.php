<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Inspector;

use InvalidArgumentException;
use Middag\Ui\Inspector\Contract\InspectorDescriptorInterface;
use Middag\Ui\Region\PollConfig;
use Middag\Ui\Shared\UrlSchemeGuard;

/**
 * Inspector side-panel descriptor: endpoint (with {id} placeholder), width,
 * and optional poll config.
 *
 * @api
 */
final readonly class InspectorDescriptor implements InspectorDescriptorInterface
{
    /**
     * @param int $width Exact panel width in pixels, not a size request
     *
     * @throws InvalidArgumentException when $endpoint uses a javascript:, data: or vbscript: scheme
     */
    public function __construct(
        public string $endpoint,
        public int $width = 440,
        public ?PollConfig $poll = null,
    ) {
        UrlSchemeGuard::assertSafe($endpoint, 'InspectorDescriptor endpoint');
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        $payload = [
            'endpoint' => $this->endpoint,
            'width' => $this->width,
        ];

        if ($this->poll instanceof PollConfig) {
            $payload['poll'] = $this->poll->jsonSerialize();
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
        return ['type' => 'object', 'required' => ['endpoint', 'width'],
            'properties' => ['endpoint' => ['type' => 'string'], 'width' => ['type' => 'integer'], 'poll' => ['$ref' => '#/$defs/PollConfig']],
            'additionalProperties' => false];
    }
}
