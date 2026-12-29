<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Block;

use InvalidArgumentException;
use Middag\Ui\Action\Contract\ActionInterface;
use Middag\Ui\Block\Contract\BlockDescriptorInterface;
use Middag\Ui\Region\PollConfig;
use Middag\Ui\Schema\EnumPolicy;
use Middag\Ui\Shared\RecordAddresses;
use Middag\Ui\Shared\UrlSchemeGuard;
use Middag\Ui\Shared\ValueObject\Label;
use Middag\Ui\Shared\ValueObject\Translatable;
use Middag\Ui\Shared\WireLists;

/**
 * A typed UI block: a `type` discriminator plus its `data` payload and
 * optional title, actions, meta, poll config, deferral, and remember flags.
 *
 * `deferred` is a hint that the block's data is not part of the first
 * response: the client renders the block in a loading state and fetches its
 * data right after the page mounts. Additive and omitted when false, so it
 * does not change the wire shape of other blocks.
 *
 * `remember` is a hint that the client keeps the block's local UI state (for
 * example a selected tab or an expanded row) across back and forward
 * navigation instead of resetting it. Additive and omitted when false, so it
 * does not change the wire shape of blocks that opt out.
 *
 * Both are renderer-neutral hints: a client that does not support one renders
 * the block as usual. The lazy-loading keys the first-party client reads from
 * `meta` (`lazyProp`, `whenVisible`, `buffer`) are listed in API-STABILITY.md.
 *
 * @api
 */
final readonly class BlockDescriptor implements BlockDescriptorInterface
{
    /**
     * The key of a server-mode `dense_table`: it names the table's query
     * parameters (`<key>[page]`, `<key>[filter][<field>]`, ...), so it is a
     * plain lowercase name (UI-004).
     *
     * @api
     */
    public const string TABLE_KEY_PATTERN = '/^[a-z][a-z0-9_]*$/';

    /**
     * Top-level query parameters a host reads, which a server-mode
     * `dense_table` key may not take (UI-004): the public query vars and the
     * admin screen parameter of a content-management host, the route
     * parameter of an admin entry and a record id. Adding a value is a
     * breaking change of the contract.
     *
     * @api
     */
    public const array RESERVED_TABLE_KEYS = ['p', 'page', 'paged', 's', 'search', 'order', 'orderby', 'route', 'id'];

    /**
     * The field of a `dense_table` filter, the last segment of
     * `<key>[filter][<field>]` (UI-004).
     *
     * @api
     */
    public const string FILTER_FIELD_PATTERN = '/^[A-Za-z0-9_]+$/';

    /**
     * The block types that have a typed payload, and the `$def` that validates
     * the `data` of each. A `type` not listed here (a custom or third-party
     * block) keeps an open `data` object.
     */
    private const array PAYLOAD_DEFS = [
        'dense_table' => 'DenseTableBlockData',
        'form_panel' => 'FormPanelBlockData',
        'metric_card' => 'MetricCardBlockData',
        'empty_state' => 'EmptyStateBlockData',
        'status_strip' => 'StatusStripBlockData',
        'detail_panel' => 'DetailPanelBlockData',
        'activity_timeline' => 'ActivityTimelineBlockData',
        'markdown_panel' => 'MarkdownPanelBlockData',
        'card_grid' => 'CardGridBlockData',
        'link_list' => 'LinkListBlockData',
        'chart' => 'ChartBlockData',
        'tabs' => 'TabsBlockData',
        'action_grid' => 'ActionGridBlockData',
    ];

    /** @var array<string, mixed> the payload, without the unsafe addresses that came from a record */
    public array $data;

    /**
     * @param array<string, mixed>   $data
     * @param array<ActionInterface> $actions
     * @param array<string, mixed>   $meta
     *
     * @throws InvalidArgumentException when a URL field of `$data` or `$meta` (a key
     *                                  `href`, `url`, `endpoint` or ending in `Href`,
     *                                  `Url`, `Endpoint`), at any depth, uses a
     *                                  javascript:, data: or vbscript: scheme, unless it
     *                                  comes from a record: then the text stays and the
     *                                  address goes ({@see RecordAddresses}); when there
     *                                  is something else in the place of a list of the
     *                                  data ({@see WireLists}); when a
     *                                  server-mode `dense_table` has a key that is not
     *                                  a plain lowercase name or is a reserved host
     *                                  parameter, or a filter field that is not
     *                                  `[A-Za-z0-9_]+` (UI-004)
     */
    public function __construct(
        public string $type,
        public string $key,
        array $data,
        public ?string $variant = null,
        public string|Translatable|null $title = null,
        public string|Translatable|null $subtitle = null,
        public array $actions = [],
        public array $meta = [],
        public ?PollConfig $poll = null,
        public bool $deferred = false,
        public bool $remember = false,
    ) {
        /** @var array<string, mixed> $data the keys are the ones that came in */
        $data = RecordAddresses::clean($type, WireLists::read($type, $data, $type));
        UrlSchemeGuard::assertTree(RecordAddresses::authored($type, $data), $type . ' block data');
        UrlSchemeGuard::assertTree($meta, $type . ' block meta');

        // The form panel posts to `action`, a URL whose key the tree walk does not match.
        if ($type === 'form_panel' && is_string($data['action'] ?? null)) {
            UrlSchemeGuard::assertSafe($data['action'], 'form_panel block data.action');
        }

        if ($type === 'dense_table') {
            $this->assertTableKey($key, $meta);
            $this->assertFilterFields($data);
        }

        $this->data = $data;
    }

    /**
     * Whether this block is a `dense_table` that asks the server for its rows:
     * any `dense_table` whose `meta.clientSide` is not `true` (UI-004).
     *
     * @api
     */
    public function isServerModeTable(): bool
    {
        return $this->type === 'dense_table' && ($this->meta['clientSide'] ?? null) !== true;
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        $payload = [
            'type' => $this->type,
            'key' => $this->key,
            'data' => $this->data,
        ];

        if ($this->variant !== null) {
            $payload['variant'] = $this->variant;
        }

        if ($this->title !== null) {
            $payload['title'] = Label::serializeNullable($this->title);
        }

        if ($this->subtitle !== null) {
            $payload['subtitle'] = Label::serializeNullable($this->subtitle);
        }

        if ($this->actions !== []) {
            $payload['actions'] = array_map(
                static fn (ActionInterface $action): array => $action->jsonSerialize(),
                WireLists::entries($this->actions, 'Block actions'),
            );
        }

        if ($this->meta !== []) {
            $payload['meta'] = $this->meta;
        }

        if ($this->poll instanceof PollConfig) {
            $payload['poll'] = $this->poll->jsonSerialize();
        }

        if ($this->deferred) {
            $payload['deferred'] = true;
        }

        if ($this->remember) {
            $payload['remember'] = true;
        }

        return $payload;
    }

    /**
     * `data` is validated by the payload `$def` that matches the sibling
     * `type`; an unlisted `type` falls back to an open object (or an empty list,
     * the way PHP encodes an empty map).
     *
     * @return array<string, mixed>
     *
     * @api
     */
    public static function jsonSchema(): array
    {
        $typed = [];
        foreach (self::PAYLOAD_DEFS as $type => $def) {
            $typed[] = [
                'if' => ['properties' => ['type' => ['const' => $type]], 'required' => ['type']],
                'then' => ['properties' => ['data' => ['$ref' => '#/$defs/' . $def]]],
            ];
        }

        return ['type' => 'object', 'required' => ['type', 'key', 'data'],
            'properties' => ['type' => ['type' => 'string'], 'key' => ['type' => 'string'], 'data' => ['oneOf' => [['type' => 'object', 'additionalProperties' => true], ['type' => 'array', 'maxItems' => 0]]], 'variant' => ['type' => 'string'], 'title' => ['$ref' => '#/$defs/Label'], 'subtitle' => ['$ref' => '#/$defs/Label'], 'actions' => ['type' => 'array', 'items' => ['$ref' => '#/$defs/Action']], 'meta' => ['type' => 'object', 'additionalProperties' => true], 'poll' => ['$ref' => '#/$defs/PollConfig'], 'deferred' => ['type' => 'boolean'], 'remember' => ['type' => 'boolean']],
            'allOf' => [...$typed, [
                // A server-mode dense_table (meta.clientSide is not true): the
                // key names the table's query parameters (UI-004).
                'if' => [
                    'properties' => ['type' => ['const' => 'dense_table']],
                    'required' => ['type'],
                    'not' => ['properties' => ['meta' => ['properties' => ['clientSide' => ['const' => true]], 'required' => ['clientSide']]], 'required' => ['meta']],
                ],
                'then' => ['properties' => ['key' => ['pattern' => '^[a-z][a-z0-9_]*$', 'not' => ['enum' => self::RESERVED_TABLE_KEYS, ...EnumPolicy::inline('BlockDescriptor.key dense_table')]]]],
            ]],
            'additionalProperties' => false];
    }

    /**
     * @param array<string, mixed> $meta
     */
    private function assertTableKey(string $key, array $meta): void
    {
        if (($meta['clientSide'] ?? null) === true) {
            return;
        }

        if (preg_match(self::TABLE_KEY_PATTERN, $key) !== 1) {
            throw new InvalidArgumentException(sprintf('The key "%s" of a server-mode dense_table names its query parameters and must match %s (UI-004).', $key, self::TABLE_KEY_PATTERN));
        }

        if (in_array($key, self::RESERVED_TABLE_KEYS, true)) {
            throw new InvalidArgumentException(sprintf('The key "%s" of a server-mode dense_table is a query parameter a host reads; choose another (UI-004).', $key));
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    private function assertFilterFields(array $data): void
    {
        $available = is_array($data['filters'] ?? null) && is_array($data['filters']['available'] ?? null) ? $data['filters']['available'] : [];

        foreach ($available as $filter) {
            $field = is_array($filter) ? ($filter['key'] ?? null) : null;

            if (is_string($field) && preg_match(self::FILTER_FIELD_PATTERN, $field) !== 1) {
                throw new InvalidArgumentException(sprintf('The filter "%s" of a dense_table names the parameter <key>[filter][<field>] and must match %s (UI-004).', $field, self::FILTER_FIELD_PATTERN));
            }
        }
    }
}
