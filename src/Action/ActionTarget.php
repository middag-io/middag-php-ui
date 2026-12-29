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
use Middag\Ui\Schema\EnumPolicy;
use Middag\Ui\Shared\Enum\ActionTargetKind;
use Middag\Ui\Shared\Enum\HttpMethod;
use Middag\Ui\Shared\Enum\Size;
use Middag\Ui\Shared\UrlSchemeGuard;
use Middag\Ui\Shared\ValueObject\Label;
use Middag\Ui\Shared\ValueObject\Translatable;
use Middag\Ui\Shared\WireLists;

/**
 * Where an {@see Action} goes when activated, discriminated by `kind`.
 *
 * - `link`    — a URL (`href`), optionally external.
 * - `request` — an HTTP mutation (`endpoint` + `method`).
 * - `panel`   — open the editable side panel. The record it opens is, in
 *               order, the target's own `entity`, then the identity of the
 *               surface that drew the action (a table row key, a card id),
 *               and otherwise none: a panel with no record is a fixed
 *               resource, such as a create form or a settings screen, whose
 *               URLs must not contain `{id}`. The panel's URLs come from the
 *               target when it carries an `endpoint`, and from the page
 *               `editablePanel` otherwise (UI-006).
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
     * @param list<BlockDescriptorInterface> $blocks
     */
    private function __construct(
        public ActionTargetKind $kind,
        public ?string $href = null,
        public bool $external = false,
        // The mutation URL of a `request` target, and the form URL of a
        // `panel` target that carries its own source. One property: the kind
        // decides which branch serializes it, so the two never meet on the wire.
        public ?string $endpoint = null,
        public ?HttpMethod $method = null,
        public array $blocks = [],
        public string|Translatable|null $title = null,
        public ?Size $size = null,
        public ?string $entityType = null,
        public int|string|null $entityId = null,
        public ?string $submitEndpoint = null,
        public ?HttpMethod $submitMethod = null,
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
     * @throws InvalidArgumentException when $endpoint uses a javascript:, data: or vbscript: scheme
     */
    public static function request(string $endpoint, HttpMethod $method = HttpMethod::Post): self
    {
        UrlSchemeGuard::assertSafe($endpoint, 'ActionTarget endpoint');

        return new self(kind: ActionTargetKind::Request, endpoint: $endpoint, method: $method);
    }

    /**
     * Open the editable side panel (UI-006).
     *
     * **Which record.** `$entityType` + `$entityId` name the record this panel
     * opens, on any surface. Left out, the client takes the record from the
     * surface that drew the action — the row key of a `dense_table` row, the
     * `id` of a `card_grid` card — and otherwise opens the panel with no
     * record. A row action that is about its own row leaves them out: row
     * actions are declared once per table and each row gives its own key.
     *
     * **A panel with no record is a fixed resource**, such as the form that
     * creates a record or a screen that is not about a record at all. Its
     * `endpoint` and `submitEndpoint` must not contain `{id}`; the client
     * refuses such a panel with a development diagnostic rather than send a
     * literal `{id}`. That check is the client's: the server resolves these
     * URLs and only it knows whether the surface supplies a record.
     *
     * **Where the URLs come from.** The source is all or nothing. With
     * `$endpoint`, this opening takes `endpoint`, `submitEndpoint` and
     * `submitMethod` from the target, and the page `editablePanel` gives only
     * its width. Without it, the page `editablePanel` is the source, as
     * before. Either way `$size`, when present,
     * prevails over the page `editablePanel` width for this action, and
     * without it the drawer uses that width.
     *
     * @param null|Size       $size           a size request the renderer may round to its nearest step
     * @param null|string     $entityType     entity type of the record, the vocabulary of the page `entities` map
     * @param null|int|string $entityId       id value of the record
     * @param null|string     $endpoint       GET URL of this panel's form, resolved by the server
     * @param null|string     $submitEndpoint save URL; defaults to `$endpoint`. Only with `$endpoint`
     * @param null|HttpMethod $submitMethod   save method; defaults to POST. Only with `$endpoint`
     *
     * @throws InvalidArgumentException when only one of `$entityType`/`$entityId` is given, when
     *                                  `$entityType` is empty, when `$submitEndpoint` or `$submitMethod`
     *                                  comes without `$endpoint`, when `$submitMethod` is GET or DELETE,
     *                                  or when a URL uses a javascript:, data: or vbscript: scheme
     */
    public static function panel(
        ?Size $size = null,
        ?string $entityType = null,
        int|string|null $entityId = null,
        ?string $endpoint = null,
        ?string $submitEndpoint = null,
        ?HttpMethod $submitMethod = null,
    ): self {
        if (($entityType === null) !== ($entityId === null)) {
            throw new InvalidArgumentException('A panel target names its record with both an entity type and an id, or with neither.');
        }

        if ($entityType !== null && trim($entityType) === '') {
            throw new InvalidArgumentException('The entity type of a panel target cannot be empty.');
        }

        if ($endpoint === null && ($submitEndpoint !== null || $submitMethod instanceof HttpMethod)) {
            throw new InvalidArgumentException('A panel target carries submitEndpoint or submitMethod only with its own endpoint.');
        }

        if ($submitMethod === HttpMethod::Get || $submitMethod === HttpMethod::Delete) {
            throw new InvalidArgumentException(sprintf('A panel saves with POST, PUT or PATCH, %s given.', strtoupper($submitMethod->value)));
        }

        UrlSchemeGuard::assertSafe($endpoint, 'ActionTarget panel endpoint');
        UrlSchemeGuard::assertSafe($submitEndpoint, 'ActionTarget panel submitEndpoint');

        return new self(
            kind: ActionTargetKind::Panel,
            endpoint: $endpoint,
            size: $size,
            entityType: $entityType,
            entityId: $entityId,
            submitEndpoint: $submitEndpoint,
            submitMethod: $submitMethod,
        );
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
            ActionTargetKind::Request => [
                'kind' => 'request',
                'endpoint' => $this->endpoint,
                // `method` is always set for the REQUEST kind: the request() named
                // constructor is the only producer and always passes a non-null
                // HttpMethod (defaulting to POST). The fallback restates that
                // default so the nullable property is narrowed instead of being
                // read through as if it could never be null.
                'method' => ($this->method ?? HttpMethod::Post)->value,
            ],
            ActionTargetKind::Panel => array_merge(
                ['kind' => 'panel'],
                $this->size instanceof Size ? ['size' => $this->size->value] : [],
                // `entityType` and `entityId` travel together or not at all:
                // panel() rejects one without the other, so testing one is enough.
                $this->entityType !== null ? ['entity' => ['type' => $this->entityType, 'id' => $this->entityId]] : [],
                $this->endpoint !== null ? ['endpoint' => $this->endpoint] : [],
                $this->submitEndpoint !== null ? ['submitEndpoint' => $this->submitEndpoint] : [],
                $this->submitMethod instanceof HttpMethod ? ['submitMethod' => $this->submitMethod->value] : [],
            ),
            ActionTargetKind::Modal => array_merge(
                ['kind' => 'modal', 'blocks' => WireLists::entries($this->blocks, 'Modal blocks')],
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
                // panel: {kind:'panel'} (+ size/entity/endpoint/submitEndpoint/submitMethod, omit-empty).
                [
                    'type' => 'object',
                    'required' => ['kind'],
                    'properties' => [
                        'kind' => ['const' => 'panel'],
                        'size' => ['$ref' => '#/$defs/Size'],
                        // Inline, and deliberately not `$defs/EntityRef`: there
                        // `id` names the row field that holds the id, here it is
                        // the id value itself, as in `DetailPanelFieldDef.entity`.
                        'entity' => [
                            'type' => 'object',
                            'description' => 'The record this panel opens. Absent: the record comes from the surface that draws the action (a table row, a card), or the panel opens with no record, as a fixed resource.',
                            'required' => ['type', 'id'],
                            'properties' => [
                                'type' => ['type' => 'string'],
                                'id' => ['type' => ['string', 'number']],
                            ],
                            'additionalProperties' => false,
                        ],
                        // The dependency of submitEndpoint and submitMethod on
                        // endpoint is not in the schema: the ui-contracts codegen
                        // reads only the if/then form the block discriminator
                        // uses, so panel() enforces it, as EditablePanelDescriptor
                        // already does for its own pair.
                        'endpoint' => ['type' => 'string', 'description' => "GET URL of the panel's form for this action, resolved by the server. When present, endpoint, submitEndpoint and submitMethod of this target replace the page editablePanel for this opening."],
                        'submitEndpoint' => ['type' => 'string', 'description' => 'Save URL. Defaults to endpoint. Only with endpoint.'],
                        'submitMethod' => ['enum' => ['post', 'put', 'patch'], 'description' => 'Save method. Defaults to post. Only with endpoint.'] + EnumPolicy::inline('ActionTarget.panel.submitMethod'),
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
