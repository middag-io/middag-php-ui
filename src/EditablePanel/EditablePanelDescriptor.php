<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\EditablePanel;

use InvalidArgumentException;
use Middag\Ui\EditablePanel\Contract\EditablePanelDescriptorInterface;
use Middag\Ui\Schema\EnumPolicy;
use Middag\Ui\Shared\Enum\HttpMethod;
use Middag\Ui\Shared\UrlSchemeGuard;

/**
 * Editable-panel side-drawer descriptor: the GET `endpoint` (with `{id}`
 * placeholder) that returns the form to edit, the save endpoint + method, and
 * the panel width. Delivered as a page-level shared prop (like the inspector).
 *
 * It is the source of the panel's URLs for an `ActionTarget::panel()` that
 * carries none of its own; the record is the target's `entity`, then the
 * identity of the surface that drew the action. A target that carries its own
 * `endpoint` replaces this descriptor for that opening, which then takes only
 * the `width` from here — and the target's `size`, when present, prevails over
 * that width either way (UI-006).
 *
 * @api
 */
final readonly class EditablePanelDescriptor implements EditablePanelDescriptorInterface
{
    /**
     * @param HttpMethod $submitMethod Save method: post, put or patch
     * @param int        $width        Exact drawer width in pixels, not a size
     *                                 request. When the `ActionTarget` of kind
     *                                 `panel` that opens the drawer carries a
     *                                 `size`, that size prevails over this width
     *
     * @throws InvalidArgumentException when `$submitMethod` is GET or DELETE, or when `$endpoint` or
     *                                  `$submitEndpoint` uses a javascript:, data: or vbscript: scheme
     */
    public function __construct(
        public string $endpoint,
        public ?string $submitEndpoint = null,
        public HttpMethod $submitMethod = HttpMethod::Post,
        public int $width = 440,
    ) {
        UrlSchemeGuard::assertSafe($endpoint, 'EditablePanelDescriptor endpoint');
        UrlSchemeGuard::assertSafe($submitEndpoint, 'EditablePanelDescriptor submitEndpoint');

        if ($submitMethod === HttpMethod::Get || $submitMethod === HttpMethod::Delete) {
            throw new InvalidArgumentException(sprintf('An editable panel saves with POST, PUT or PATCH, %s given.', strtoupper($submitMethod->value)));
        }
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        $payload = [
            'endpoint' => $this->endpoint,
            'submitMethod' => $this->submitMethod->value,
            'width' => $this->width,
        ];

        if ($this->submitEndpoint !== null) {
            $payload['submitEndpoint'] = $this->submitEndpoint;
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
        return [
            'type' => 'object',
            'required' => ['endpoint', 'submitMethod', 'width'],
            'properties' => [
                'endpoint' => ['type' => 'string'],
                'submitEndpoint' => ['type' => 'string'],
                'submitMethod' => ['enum' => ['post', 'put', 'patch']] + EnumPolicy::inline('EditablePanelDescriptor.submitMethod'),
                'width' => ['type' => 'integer'],
            ],
            'additionalProperties' => false,
        ];
    }
}
