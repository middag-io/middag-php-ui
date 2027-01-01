<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2027 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Action;

use InvalidArgumentException;
use JsonSerializable;
use Middag\Ui\Form\FieldMessage;
use Middag\Ui\Form\FormErrors;
use Middag\Ui\Region\Fragment;
use Middag\Ui\Shared\UrlSchemeGuard;
use Middag\Ui\Shared\ValueObject\Notification;
use Middag\Ui\Shared\WireLists;

/**
 * Server response to an action/mutation (POST/PUT/DELETE).
 *
 * The {@see PageContract} covers page load; this covers what the
 * server returns after a mutation: notifications to flash, an optional
 * redirect, per-field validation errors, and two ways to update the view.
 *
 * Pull vs push for view updates:
 * - `refreshBlocks` (pull) — block keys the client re-fetches itself.
 * - `fragments` (push) — ready pieces the server already built, so the client
 *   swaps them in without a round-trip. Use push when the server holds the
 *   fresh data anyway; use pull when re-fetching is cheaper or simpler.
 *
 * Provisional: no first-party client reads this shape yet, so it stays
 * outside the support promise until one does. The schema keeps publishing it,
 * marked as provisional (see "Provisional wire shapes" in API-STABILITY.md).
 *
 * @internal
 */
final readonly class ActionResult implements JsonSerializable
{
    /**
     * @param Notification[]                                                                                                                                                                                                                     $notifications
     * @param string[]                                                                                                                                                                                                                           $refreshBlocks Block keys to reload (pull)
     * @param array<string, array{message: string, key: string, domain: string, params?: array<string, mixed>}|FieldMessage|list<array{message: string, key: string, domain: string, params?: array<string, mixed>}|FieldMessage|string>|string> $errors        Validation errors keyed by field (see FormErrors); the reserved "_" key carries form-level errors
     * @param Fragment[]                                                                                                                                                                                                                         $fragments     Ready pieces to swap in (push)
     *
     * @throws InvalidArgumentException when $redirect uses a javascript:, data: or vbscript: scheme
     */
    public function __construct(
        public bool $success = true,
        public array $notifications = [],
        public ?string $redirect = null,
        public array $refreshBlocks = [],
        public array $errors = [],
        public array $fragments = [],
    ) {
        UrlSchemeGuard::assertSafe($redirect, 'ActionResult redirect');
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        $payload = [
            'success' => $this->success,
        ];

        if ($this->notifications !== []) {
            $payload['notifications'] = array_map(
                static fn (Notification $notification): array => $notification->jsonSerialize(),
                WireLists::entries($this->notifications, 'Action result notifications'),
            );
        }

        if ($this->redirect !== null) {
            $payload['redirect'] = $this->redirect;
        }

        if ($this->refreshBlocks !== []) {
            $payload['refreshBlocks'] = WireLists::entries($this->refreshBlocks, 'Action result refresh blocks');
        }

        if ($this->errors !== []) {
            $payload['errors'] = (new FormErrors($this->errors))->jsonSerialize();
        }

        if ($this->fragments !== []) {
            $payload['fragments'] = array_map(
                static fn (Fragment $fragment): array => $fragment->jsonSerialize(),
                WireLists::entries($this->fragments, 'Action result fragments'),
            );
        }

        return $payload;
    }

    /** @return array<string, mixed> */
    public static function jsonSchema(): array
    {
        return ['type' => 'object', 'description' => 'Provisional: outside the support promise until a first-party client reads it; may change or be removed in any release.', 'required' => ['success'],
            'properties' => ['success' => ['type' => 'boolean'],
                'notifications' => ['type' => 'array', 'items' => ['$ref' => '#/$defs/Notification']],
                'redirect' => ['type' => 'string'],
                'refreshBlocks' => ['type' => 'array', 'items' => ['type' => 'string']],
                'errors' => ['$ref' => '#/$defs/FormErrors'],
                'fragments' => ['type' => 'array', 'items' => ['$ref' => '#/$defs/Fragment']]],
            'additionalProperties' => false];
    }
}
