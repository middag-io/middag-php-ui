<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Action;

use InvalidArgumentException;
use JsonSerializable;
use Middag\Ui\Block\Contract\BlockDescriptorInterface;
use Middag\Ui\Shared\Enum\ActionTargetKind;
use Middag\Ui\Shared\Enum\HttpMethod;
use Middag\Ui\Shared\Enum\Size;
use Middag\Ui\Shared\UrlSchemeGuard;
use Middag\Ui\Shared\ValueObject\Label;
use Middag\Ui\Shared\ValueObject\Translatable;

/**
 * Where an {@see Action} goes when activated, discriminated by `kind`.
 *
 * - `link`    — a URL (`href`), optionally external.
 * - `route`   — a host-named route (`route` + `params`) resolved client-side.
 * - `request` — an HTTP mutation (`endpoint` + `method`).
 * - `panel`   — open the editable side panel for the acting row (carries no
 *               fields of its own; data resolves from the page `editablePanel`).
 * - `modal`   — open a modal whose body is blocks. The other kinds name a
 *               destination; this one carries the content itself, so the host
 *               does not have to spend a page on something the reader only
 *               glances at. The blocks are the same descriptors a region takes,
 *               so whatever a page can render, a modal can.
 *
 * Build via the named constructors; the wire payload only carries the fields
 * relevant to the chosen kind.
 *
 * @api
 */
final readonly class ActionTarget implements JsonSerializable
{
    /**
     * @param array<string, mixed>           $params
     * @param list<BlockDescriptorInterface> $blocks
     */
    private function __construct(
        public ActionTargetKind $kind,
        public ?string $href = null,
        public bool $external = false,
        public ?string $route = null,
        public array $params = [],
        public ?string $endpoint = null,
        public ?HttpMethod $method = null,
        public array $blocks = [],
        public string|Translatable|null $title = null,
        public ?Size $size = null,
    ) {}

    /**
     * @param string $href the destination URL; a javascript:, data: or vbscript: URL is rejected
     *
     * @throws InvalidArgumentException when $href uses a javascript:, data: or vbscript: scheme
     */
    public static function link(string $href, bool $external = false): self
    {
        UrlSchemeGuard::assertSafe($href, 'ActionTarget href');

        return new self(kind: ActionTargetKind::Link, href: $href, external: $external);
    }

    /**
     * @param array<string, mixed> $params
     */
    public static function route(string $name, array $params = []): self
    {
        return new self(kind: ActionTargetKind::Route, route: $name, params: $params);
    }

    /**
     * @throws InvalidArgumentException when $endpoint uses a javascript:, data: or vbscript: scheme
     */
    public static function request(string $endpoint, HttpMethod $method = HttpMethod::Post): self
    {
        UrlSchemeGuard::assertSafe($endpoint, 'ActionTarget endpoint');

        return new self(kind: ActionTargetKind::Request, endpoint: $endpoint, method: $method);
    }

    /**
     * Open the editable side panel for the acting row. The panel's data source
     * is the page-level `editablePanel` config, keyed by the row id.
     *
     * `$size`, when present, prevails over the page `editablePanel` width for
     * this action; without it the drawer uses that width.
     *
     * @param null|Size $size a size request the renderer may round to its nearest step
     */
    public static function panel(?Size $size = null): self
    {
        return new self(kind: ActionTargetKind::Panel, size: $size);
    }

    /**
     * Open a modal rendered from blocks.
     *
     * Content, not a destination: the reader stays where they were. A body
     * that earns a URL of its own — one people link to, bookmark or come back
     * to — is a page, and {@see self::link()} is the target for it.
     *
     * @param list<BlockDescriptorInterface> $blocks body of the modal, in order
     * @param null|string|Translatable       $title  heading; the renderer picks one when omitted
     * @param null|Size                      $size   a size request the renderer may round to its nearest step
     */
    public static function modal(array $blocks, string|Translatable|null $title = null, ?Size $size = null): self
    {
        return new self(kind: ActionTargetKind::Modal, blocks: $blocks, title: $title, size: $size);
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return match ($this->kind) {
            ActionTargetKind::Link => array_merge(
                ['kind' => 'link', 'href' => $this->href],
                $this->external ? ['external' => true] : [],
            ),
            ActionTargetKind::Route => array_merge(
                ['kind' => 'route', 'route' => $this->route],
                $this->params !== [] ? ['params' => $this->params] : [],
            ),
            ActionTargetKind::Request => [
                'kind' => 'request',
                'endpoint' => $this->endpoint,
                // `method` is always set for the REQUEST kind: the request() named
                // constructor is the only producer and always passes a non-null
                // HttpMethod (defaulting to POST). Hence `->`, not `?->`.
                'method' => $this->method->value,
            ],
            ActionTargetKind::Panel => array_merge(
                ['kind' => 'panel'],
                $this->size instanceof Size ? ['size' => $this->size->value] : [],
            ),
            ActionTargetKind::Modal => array_merge(
                ['kind' => 'modal', 'blocks' => $this->blocks],
                $this->title !== null ? ['title' => Label::serializeNullable($this->title)] : [],
                $this->size instanceof Size ? ['size' => $this->size->value] : [],
            ),
        };
    }

    /**
     * Discriminated union on `kind` — exactly mirrors the per-branch key sets
     * emitted by {@see self::jsonSerialize()}. Each branch is closed; only the
     * fields relevant to its kind appear.
     *
     * @return array<string, mixed>
     *
     * @api
     */
    public static function jsonSchema(): array
    {
        return [
            'oneOf' => [
                // link: {kind:'link', href} (+ external:true only when external).
                [
                    'type' => 'object',
                    'required' => ['kind', 'href'],
                    'properties' => [
                        'kind' => ['const' => 'link'],
                        'href' => ['type' => 'string'],
                        'external' => ['const' => true],
                    ],
                    'additionalProperties' => false,
                ],
                // route: {kind:'route', route} (+ params map, omit-empty).
                [
                    'type' => 'object',
                    'required' => ['kind', 'route'],
                    'properties' => [
                        'kind' => ['const' => 'route'],
                        'route' => ['type' => 'string'],
                        'params' => ['type' => 'object', 'additionalProperties' => true],
                    ],
                    'additionalProperties' => false,
                ],
                // request: {kind:'request', endpoint, method}.
                [
                    'type' => 'object',
                    'required' => ['kind', 'endpoint', 'method'],
                    'properties' => [
                        'kind' => ['const' => 'request'],
                        'endpoint' => ['type' => 'string'],
                        'method' => ['$ref' => '#/$defs/HttpMethod'],
                    ],
                    'additionalProperties' => false,
                ],
                // panel: {kind:'panel'} (+ size, omit-empty).
                [
                    'type' => 'object',
                    'required' => ['kind'],
                    'properties' => [
                        'kind' => ['const' => 'panel'],
                        'size' => ['$ref' => '#/$defs/Size'],
                    ],
                    'additionalProperties' => false,
                ],
                // modal: {kind:'modal', blocks} (+ title/size, omit-empty).
                [
                    'type' => 'object',
                    'required' => ['kind', 'blocks'],
                    'properties' => [
                        'kind' => ['const' => 'modal'],
                        'blocks' => ['type' => 'array', 'items' => ['$ref' => '#/$defs/BlockDescriptor']],
                        'title' => ['$ref' => '#/$defs/Label'],
                        'size' => ['$ref' => '#/$defs/Size'],
                    ],
                    'additionalProperties' => false,
                ],
            ],
        ];
    }
}
