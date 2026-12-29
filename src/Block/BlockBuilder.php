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

use BackedEnum;
use InvalidArgumentException;
use Middag\Ui\Action\Action;
use Middag\Ui\Form\Contract\FormSchemaNodeInterface;
use Middag\Ui\Form\FormStep;
use Middag\Ui\Page\Tab;
use Middag\Ui\Shared\Enum\CardGridVariant;
use Middag\Ui\Shared\Enum\ChartType;
use Middag\Ui\Shared\Enum\DeltaDirection;
use Middag\Ui\Shared\Enum\EmptyStateVariant;
use Middag\Ui\Shared\Enum\Tone;
use Middag\Ui\Shared\RecordAddresses;
use Middag\Ui\Shared\RequiredMembers;
use Middag\Ui\Shared\UrlSchemeGuard;
use Middag\Ui\Shared\ValueObject\AllowedLinks;
use Middag\Ui\Shared\ValueObject\Label;
use Middag\Ui\Shared\ValueObject\Translatable;
use Traversable;

/**
 * Static factory for creating BlockDescriptor instances.
 *
 * Provides named constructors for each standard block type,
 * avoiding the need to remember block type strings and data shapes.
 *
 * Every block method takes the optional heading `$title` as its last
 * parameter (`string|Translatable|null`); the same name and position in
 * BlockBuilder, RegionBuilder and RegionBuilderInterface. Without it the
 * block has no `title` key.
 *
 * An entry of a list (a column, a section, a field, an item, a group) that
 * misses a member the schema requires, or has another kind of value in it, is
 * refused with an `InvalidArgumentException` that says its place. A text that is
 * shown may be empty or null, and a tone may be any text.
 *
 * Call surface: see API-STABILITY.md, Builders are a call surface.
 *
 * @api
 */
class BlockBuilder
{
    /** What a metric card shows when it has no value. */
    public const string NO_VALUE = '—';

    /**
     * @param array<string, mixed> $data Extra data merged into the block payload
     * @param array<string, mixed> $meta Block-level meta the React DenseTableBlock
     *                                   reads off `block.meta` (NOT `data`): e.g.
     *                                   `clientSide` (filter/sort/paginate in the
     *                                   browser on the supplied rows),
     *                                   `partialReloadKey`, `rowKey`, `loading`.
     *
     * An address in a row that uses a javascript:, data: or vbscript: scheme leaves the wire: the
     * text of the row stays, and the other rows keep their links.
     *
     * @throws InvalidArgumentException when a URL field outside the rows (the `href` of a column, `rowHref`,
     *                                  any key ending in `Href`, `Url` or `Endpoint`) uses one of these schemes
     */
    public static function denseTable(string $key, array $columns, array $rows = [], array $data = [], array $meta = [], string|Translatable|null $title = null): BlockDescriptor
    {
        $data = array_merge(['columns' => $columns, 'rows' => $rows], $data);
        $data['columns'] = RequiredMembers::read($data['columns'], ['key' => 'name', 'label' => 'label'], 'denseTable columns');

        return new BlockDescriptor(
            type: 'dense_table',
            key: $key,
            data: $data,
            title: $title,
            meta: $meta,
        );
    }

    /**
     * @param list<FormSchemaNodeInterface> $schema Form schema nodes: each element is a {@see FormSchemaNodeInterface}
     *                                              value object, serialized here via jsonSerialize. Loose arrays are rejected.
     * @param array<string, mixed>          $values
     * @param null|array<int, FormStep>     $steps  Wizard steps, outside the support promise: emitted as `steps` and `multiStep`, but not rendered by the first-party client
     * @param array<string, mixed>          $data   Extra data merged into the block payload
     *
     * @throws InvalidArgumentException when `$method` is not POST, PUT or PATCH (case-insensitive)
     * @throws InvalidArgumentException when a schema element is not a FormSchemaNodeInterface
     * @throws InvalidArgumentException when `$action`, or a URL field of `$data` or of the schema, uses a javascript:, data: or vbscript: scheme
     */
    public static function formPanel(string $key, string $action, string $method = 'POST', array $schema = [], array $values = [], ?array $steps = null, array $data = [], string|Translatable|null $title = null): BlockDescriptor
    {
        UrlSchemeGuard::assertSafe($action, 'formPanel action');

        $method = strtolower($method);

        if (!in_array($method, ['post', 'put', 'patch'], true)) {
            throw new InvalidArgumentException(sprintf('A form panel submits with POST, PUT or PATCH, "%s" given.', $method));
        }

        return new BlockDescriptor(
            type: 'form_panel',
            key: $key,
            data: array_merge(
                [
                    'action' => $action,
                    // FormMethod on the wire is lowercase (post|put|patch); the
                    // @middag-io/react FormPanelBlock matches `data.method === "put"`
                    // exactly, so an uppercase "PUT" silently falls back to POST.
                    'method' => $method,
                    'schema' => array_map(
                        static fn (FormSchemaNodeInterface $node): array => $node->jsonSerialize(),
                        $schema,
                    ),
                    'values' => $values,
                    // The @middag-io/react FormPanelBlock requires `errors` and
                    // `meta` (it reads `data.meta.validation` and iterates
                    // `data.errors`). Default them so a minimal form_panel payload
                    // renders; callers override via $data (server validation errors,
                    // validation mode, submit/cancel labels).
                    'errors' => (object) [],
                    'meta' => ['validation' => 'both'],
                ],
                $steps !== null ? ['steps' => $steps, 'multiStep' => true] : [],
                $data,
            ),
            title: $title,
        );
    }

    /**
     * @param array<int, array<string, mixed>> $sections
     * @param array<string, mixed>             $data     extra data merged into the block payload
     *
     * A field whose address (its `href`, or the value of the kind `link`) uses a javascript:, data: or
     * vbscript: scheme keeps its text and loses the address
     *
     * @throws InvalidArgumentException when any other URL field uses one of these schemes
     */
    public static function detailPanel(string $key, array $sections, array $data = [], string|Translatable|null $title = null): BlockDescriptor
    {
        $data = array_merge(['sections' => $sections], $data);
        $data['sections'] = self::readNested(
            $data['sections'],
            ['id' => 'name', 'title' => 'label', 'fields' => 'list'],
            'fields',
            ['key' => 'name', 'label' => 'label', 'value' => 'value'],
            'detailPanel sections',
        );

        return new BlockDescriptor(
            type: 'detail_panel',
            key: $key,
            data: $data,
            title: $title,
        );
    }

    /**
     * Build a metric-card block.
     *
     * `$deltaDirection` tells the client how to colour `$delta`: `positive`,
     * `negative` or `neutral`.
     *
     * `$value` is a number or a string. An empty one (`null` or `''`) is drawn
     * as a dash, {@see self::NO_VALUE}: the metric has no number yet.
     *
     * @throws InvalidArgumentException when $href uses a javascript:, data: or vbscript: scheme,
     *                                  $value is not a finite number, a string or null, or $deltaDirection is not a DeltaDirection
     */
    public static function metricCard(string $key, mixed $value, string|Translatable $label, ?string $delta = null, ?string $icon = null, ?string $href = null, ?string $deltaDirection = null, string|Translatable|null $title = null): BlockDescriptor
    {
        UrlSchemeGuard::assertSafe($href, 'metricCard href');

        if ($value !== null && !is_string($value) && !is_int($value) && (!is_float($value) || !is_finite($value))) {
            throw new InvalidArgumentException(sprintf('The value of the metric card "%s" is a finite number, a string or null, %s given.', $key, is_float($value) ? 'a number that is not finite' : get_debug_type($value)));
        }

        self::assertCase(DeltaDirection::class, $deltaDirection, 'metricCard deltaDirection');

        return new BlockDescriptor(
            type: 'metric_card',
            key: $key,
            data: array_filter(['value' => $value === null || $value === '' ? self::NO_VALUE : $value, 'label' => $label, 'delta' => $delta, 'deltaDirection' => $deltaDirection, 'icon' => $icon, 'href' => $href], static fn (float|int|string|Translatable|null $v): bool => $v !== null),
            title: $title,
        );
    }

    /**
     * Build an empty-state block.
     *
     * `$cta` is the label of the call-to-action button and `$ctaHref` where it
     * leads. On the wire the button is an object, `{label, href?}`: the client
     * reads `cta.label`, so a bare string would render a button with no text.
     *
     * `$ctaSecondary` adds a second, secondary link next to the button:
     * `['label' => string|Translatable, 'href' => string]`.
     *
     * `$title` is the heading of the block (`BlockDescriptor::$title`). Without
     * it the client shows its own default heading for the variant.
     *
     * @param null|array{label: string|Translatable, href: string} $ctaSecondary
     *
     * @throws InvalidArgumentException when $ctaHref or the href of $ctaSecondary uses a javascript:, data: or vbscript: scheme,
     *                                  $variant is not an EmptyStateVariant, $cta is empty, or $ctaSecondary has no label or no href
     */
    public static function emptyState(string $key, string $variant = 'first_use', string|Translatable|null $description = null, string|Translatable|null $cta = null, ?string $icon = null, ?string $ctaHref = null, ?array $ctaSecondary = null, string|Translatable|null $title = null): BlockDescriptor
    {
        UrlSchemeGuard::assertSafe($ctaHref, 'emptyState ctaHref');
        UrlSchemeGuard::assertSafe($ctaSecondary['href'] ?? null, 'emptyState ctaSecondary href');
        self::assertCase(EmptyStateVariant::class, $variant, 'emptyState variant');

        if ($cta !== null) {
            Label::assertFilled($cta, 'emptyState cta');
        }

        if ($ctaSecondary !== null) {
            $ctaSecondary = self::secondLink($ctaSecondary);
        }

        $button = $cta === null ? null : array_filter(['label' => $cta, 'href' => $ctaHref], static fn (string|Translatable|null $v): bool => $v !== null);

        return new BlockDescriptor(
            type: 'empty_state',
            key: $key,
            data: array_filter(['variant' => $variant, 'description' => $description, 'cta' => $button, 'ctaSecondary' => $ctaSecondary, 'icon' => $icon], static fn (array|string|Translatable|null $v): bool => $v !== null),
            title: $title,
        );
    }

    /**
     * Build a status-strip block.
     *
     * `$tone` is the optional accent of the whole strip. `$score` is the
     * optional overall score the strip shows next to its items.
     *
     * @throws InvalidArgumentException when the `href` of an item uses a javascript:, data: or vbscript: scheme
     */
    public static function statusStrip(string $key, array $items, ?Tone $tone = null, float|int|null $score = null, string|Translatable|null $title = null): BlockDescriptor
    {
        $items = RequiredMembers::read($items, ['key' => 'name', 'label' => 'label', 'value' => 'text', 'tone' => 'tone'], 'statusStrip items');

        return new BlockDescriptor(
            type: 'status_strip',
            key: $key,
            data: array_filter(['items' => $items, 'tone' => $tone?->value, 'score' => $score], static fn (array|float|int|string|null $v): bool => $v !== null),
            title: $title,
        );
    }

    /**
     * Build an activity-timeline block.
     *
     * `$groups` is a list of `['label' => string|Translatable, 'entries' => Entry[]]`. Each
     * entry is a loose array (not modelled by a VO — FREE block-data stays loose
     * on the wire) with the shape:
     *   `id, actor, action, icon, tone, timestamp` (required) and the optional
     *   `actorHref, detail`. To surface a per-entry read/acknowledge affordance
     *   (the client renders a "mark as read" action), add the optional pair:
     *   `markReadHref` (string — the endpoint the client POSTs to) and `read`
     *   (bool — current acknowledged state). Both are additive and passthrough;
     *   entries without them render unchanged.
     *
     * `$limit` is carried on the wire and nothing more: the library does not
     * enforce it, and the first-party client does not read it (it renders every
     * entry it receives). Cap the entries on the server.
     *
     * An entry whose `actorHref` or `markReadHref` uses a javascript:, data: or vbscript: scheme loses
     * that address and stays.
     *
     * @throws InvalidArgumentException when $loadMoreHref uses one of these schemes
     */
    public static function activityTimeline(string $key, array $groups, bool $hasMore = false, ?string $loadMoreHref = null, ?int $limit = null, string|Translatable|null $title = null): BlockDescriptor
    {
        UrlSchemeGuard::assertSafe($loadMoreHref, 'activityTimeline loadMoreHref');
        $groups = self::readNested(
            $groups,
            ['label' => 'label', 'entries' => 'list'],
            'entries',
            ['id' => 'name', 'actor' => 'text', 'action' => 'text', 'icon' => 'text', 'tone' => 'tone', 'timestamp' => 'number'],
            'activityTimeline groups',
        );

        return new BlockDescriptor(
            type: 'activity_timeline',
            key: $key,
            data: array_filter(['groups' => $groups, 'hasMore' => $hasMore, 'loadMoreHref' => $loadMoreHref, 'limit' => $limit], static fn (array|bool|int|string|null $v): bool => $v !== null),
            title: $title,
        );
    }

    /**
     * Build a Markdown panel block.
     *
     * `$content` is Markdown, and the block type is what says that it carries
     * formatted text. The client draws the formatting, leaves out raw HTML, and
     * follows the rule of any other address of the page for a link or an image
     * ({@see AllowedLinks}). This builder is a transport-agnostic serializer: it
     * keeps the text as given, and neither escapes nor sanitizes it. A client
     * that turns the text into markup by itself has to sanitize the result.
     */
    public static function markdownPanel(string $key, string $content, ?int $maxHeight = null, string|Translatable|null $title = null): BlockDescriptor
    {
        return new BlockDescriptor(
            type: 'markdown_panel',
            key: $key,
            data: array_filter(['content' => $content, 'maxHeight' => $maxHeight], static fn (int|string|null $v): bool => $v !== null),
            title: $title,
        );
    }

    /**
     * @param null|string          $variant A {@see CardGridVariant} value or any other
     *                                      string; a client renders an unknown variant as the default card
     * @param array<string, mixed> $data    extra data merged into the block payload
     *
     * An address in a row that uses a javascript:, data: or vbscript: scheme leaves the wire: the
     * card stays, and the other cards keep their links
     *
     * @throws InvalidArgumentException when a URL field outside the rows (such as `editHref`) uses one of these schemes
     */
    public static function cardGrid(string $key, array $columns, array $rows = [], ?string $variant = null, array $data = [], string|Translatable|null $title = null): BlockDescriptor
    {
        $data = array_merge(['columns' => $columns, 'rows' => $rows], $variant !== null ? ['variant' => $variant] : [], $data);
        $data['columns'] = RequiredMembers::read($data['columns'], ['key' => 'name', 'label' => 'label'], 'cardGrid columns');

        return new BlockDescriptor(
            type: 'card_grid',
            key: $key,
            data: $data,
            title: $title,
        );
    }

    /**
     * Each item is an action card: the fields of {@see Action::jsonSerialize()}
     * (`id`, `label`, `target`, `intent`, and the optional `icon`,
     * `confirmation`, `capability`) plus the card's `title` and `description`.
     *
     * @param array<int, array<string, mixed>>           $items
     * @param null|array{success: bool, message: string} $flash
     */
    public static function actionGrid(string $key, array $items, ?array $flash = null, string|Translatable|null $title = null): BlockDescriptor
    {
        $items = RequiredMembers::read($items, ['id' => 'name', 'label' => 'label', 'target' => 'map', 'intent' => 'name', 'title' => 'label', 'description' => 'label'], 'actionGrid items');

        return new BlockDescriptor(
            type: 'action_grid',
            key: $key,
            data: array_filter(['items' => $items, 'flash' => $flash], static fn (?array $v): bool => $v !== null),
            title: $title,
        );
    }

    /**
     * @param array<int, array{label: string|Translatable, href: null|string, icon?: string, description?: string|Translatable, external?: bool}> $items
     *
     * @throws InvalidArgumentException when the href of an item uses a javascript:, data: or vbscript: scheme
     */
    public static function linkList(string $key, array $items, string|Translatable|null $title = null): BlockDescriptor
    {
        $items = RequiredMembers::read($items, ['label' => 'label', 'href' => 'address'], 'linkList items');

        foreach ($items as $item) {
            UrlSchemeGuard::assertSafe($item['href'] ?? null, 'linkList item href');
        }

        return new BlockDescriptor(type: 'link_list', key: $key, data: ['items' => $items], title: $title);
    }

    /**
     * @param ChartSeries[]                    $series  one entry per plotted series
     * @param array<int, array<string, mixed>> $data    chart rows; each row has the
     *                                                  categoryKey field plus one field per series key
     * @param array<string, mixed>             $options extra display options (showLegend, showGrid, …)
     */
    public static function chart(string $key, ChartType $type, array $series, string $categoryKey, array $data, array $options = [], string|Translatable|null $title = null): BlockDescriptor
    {
        return new BlockDescriptor(
            type: 'chart',
            key: $key,
            data: array_merge(
                [
                    'chartType' => $type->value,
                    'categoryKey' => $categoryKey,
                    'series' => array_map(
                        static fn (ChartSeries $serie): array => $serie->jsonSerialize(),
                        $series,
                    ),
                    'data' => $data,
                ],
                $options !== [] ? ['options' => $options] : [],
            ),
            title: $title,
        );
    }

    /**
     * @param Tab[] $tabs
     */
    public static function tabs(string $key, array $tabs, ?string $defaultTab = null, string|Translatable|null $title = null): BlockDescriptor
    {
        return new BlockDescriptor(
            type: 'tabs',
            key: $key,
            data: array_merge(
                [
                    'tabs' => array_map(
                        static fn (Tab $tab): array => $tab->jsonSerialize(),
                        $tabs,
                    ),
                ],
                $defaultTab !== null ? ['defaultTab' => $defaultTab] : [],
            ),
            title: $title,
        );
    }

    /**
     * Refuse a word the vocabulary does not have: the client would draw its
     * default for it, and the mistake would never show.
     *
     * @param class-string<BackedEnum> $enum
     */
    private static function assertCase(string $enum, ?string $value, string $field): void
    {
        if ($value !== null && !$enum::tryFrom($value) instanceof $enum) {
            throw new InvalidArgumentException(sprintf('%s is one of %s, "%s" given.', $field, implode(', ', array_column($enum::cases(), 'value')), $value));
        }
    }

    /**
     * @param array<array-key, mixed> $link
     *
     * @return array{label: string|Translatable, href: string}
     */
    private static function secondLink(array $link): array
    {
        $label = $link['label'] ?? null;
        $href = $link['href'] ?? null;

        if ((!is_string($label) && !$label instanceof Translatable) || !is_string($href) || $href === '') {
            throw new InvalidArgumentException('emptyState ctaSecondary needs a label and an href.');
        }

        Label::assertFilled($label, 'emptyState ctaSecondary label');

        return ['label' => $label, 'href' => $href];
    }

    /**
     * A list whose entries hold a list of their own, both read. Each of the two
     * may come as an object that gives its entries, such as an `ArrayObject`, a
     * collection or a generator, and leaves as a list, whatever its keys are.
     *
     * @param array<string, string> $members
     * @param array<string, string> $innerMembers
     *
     * @return list<mixed>
     *
     * @throws InvalidArgumentException
     */
    private static function readNested(mixed $entries, array $members, string $inner, array $innerMembers, string $field): array
    {
        $entries = RequiredMembers::read(self::asList($entries, $field), $members, $field);

        foreach ($entries as $index => $given) {
            $entry = RecordAddresses::members($given) ?? [];
            $innerField = sprintf('%s[%s].%s', $field, $index, $inner);
            $read = RequiredMembers::read(self::asList($entry[$inner], $innerField), $innerMembers, $innerField);

            if ($read !== $entry[$inner]) {
                $entries[$index] = array_replace($entry, [$inner => $read]);
            }
        }

        return array_values($entries);
    }

    /**
     * @return list<mixed>
     *
     * @throws InvalidArgumentException when the value does not give its entries: the page would lose them with no notice
     */
    private static function asList(mixed $value, string $field): array
    {
        $entries = RecordAddresses::onTheWire($value);

        return match (true) {
            is_array($entries) => array_values($entries),
            $entries instanceof Traversable => iterator_to_array($entries, false),
            default => throw new InvalidArgumentException(sprintf('%s: a list is needed, %s given.', $field, get_debug_type($value))),
        };
    }
}
