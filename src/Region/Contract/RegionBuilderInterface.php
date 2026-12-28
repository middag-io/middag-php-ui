<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Region\Contract;

use InvalidArgumentException;
use LogicException;
use Middag\Ui\Action\Action;
use Middag\Ui\Block\ChartSeries;
use Middag\Ui\Block\Contract\BlockDescriptorInterface;
use Middag\Ui\Form\Contract\FormSchemaNodeInterface;
use Middag\Ui\Form\FormStep;
use Middag\Ui\Page\Tab;
use Middag\Ui\Region\PollConfig;
use Middag\Ui\Shared\Enum\ChartType;
use Middag\Ui\Shared\Enum\Tone;
use Middag\Ui\Shared\ValueObject\Translatable;

/**
 * Fluent region builder: one method per block type.
 *
 * Every block method takes the optional heading `$title` as its last
 * parameter (`string|Translatable|null`); the same name and position in
 * BlockBuilder, RegionBuilder and RegionBuilderInterface. Without it the
 * block has no `title` key.
 *
 * Call surface: see API-STABILITY.md, Builders are a call surface.
 *
 * @api
 */
interface RegionBuilderInterface
{
    /**
     * Add a metric card block. An empty `$value` (`null` or `''`) is drawn as
     * a dash.
     *
     * @throws InvalidArgumentException when $href uses a javascript:, data: or vbscript: scheme, or an argument
     *                                  is not one the card can show (see {@see BlockBuilder::metricCard})
     */
    public function metricCard(string $key, mixed $value, string|Translatable $label, ?string $delta = null, ?string $icon = null, ?string $href = null, ?string $deltaDirection = null, string|Translatable|null $title = null): static;

    /**
     * @param array<int, mixed> $items
     */
    public function statusStrip(string $key, array $items, ?Tone $tone = null, float|int|null $score = null, string|Translatable|null $title = null): static;

    /**
     * @param array<string, mixed> $data Extra data merged into the block payload
     * @param array<string, mixed> $meta Block-level meta (e.g. `clientSide` to
     *                                   filter/sort/paginate in the browser)
     */
    public function denseTable(string $key, array $columns, array $rows = [], array $data = [], array $meta = [], string|Translatable|null $title = null): static;

    /**
     * @param array<string, mixed> $data Extra data merged into the block payload
     */
    public function detailPanel(string $key, array $sections, array $data = [], string|Translatable|null $title = null): static;

    /**
     * Add an activity timeline block.
     *
     * @throws InvalidArgumentException when $loadMoreHref uses a javascript:, data: or vbscript: scheme
     */
    public function activityTimeline(string $key, array $groups, bool $hasMore = false, ?string $loadMoreHref = null, ?int $limit = null, string|Translatable|null $title = null): static;

    /**
     * Add an empty state block. `$cta` is the button label and `$ctaHref`
     * where it leads. `$ctaHref` without `$cta` is dropped: the wire button
     * needs a label. `$ctaSecondary` is a second link, `['label' => .., 'href' => ..]`.
     * `$title` is the block heading; without it the client shows its default
     * heading for the variant.
     *
     * @param null|array{label: string|Translatable, href: string} $ctaSecondary
     *
     * @throws InvalidArgumentException when $ctaHref or the href of $ctaSecondary uses a javascript:, data: or vbscript: scheme,
     *                                  or an argument is not one the block can show (see {@see BlockBuilder::emptyState})
     */
    public function emptyState(string $key, string $variant = 'first_use', string|Translatable|null $description = null, string|Translatable|null $cta = null, ?string $icon = null, ?string $ctaHref = null, ?array $ctaSecondary = null, string|Translatable|null $title = null): static;

    /**
     * @param list<FormSchemaNodeInterface> $schema Form schema nodes (value objects; see {@see BlockBuilder::formPanel})
     * @param array<string, mixed>          $values
     * @param null|array<int, FormStep>     $steps  Wizard steps, outside the support promise: emitted as `steps` and `multiStep`, but not rendered by the first-party client
     * @param array<string, mixed>          $data   Extra data merged into the block payload
     */
    public function formPanel(string $key, string $action, string $method = 'POST', array $schema = [], array $values = [], ?array $steps = null, array $data = [], string|Translatable|null $title = null): static;

    public function markdownPanel(string $key, string $content, ?int $maxHeight = null, string|Translatable|null $title = null): static;

    /**
     * @param array<string, mixed> $data Extra data merged into the block payload
     */
    public function cardGrid(string $key, array $columns, array $rows = [], ?string $variant = null, array $data = [], string|Translatable|null $title = null): static;

    /**
     * Each item is an action card: the fields of {@see Action::jsonSerialize()}
     * (`id`, `label`, `target`, `intent`, and the optional `icon`,
     * `confirmation`, `capability`) plus the card's `title` and `description`.
     *
     * @param array<int, array<string, mixed>>           $items
     * @param null|array{success: bool, message: string} $flash
     */
    public function actionGrid(string $key, array $items, ?array $flash = null, string|Translatable|null $title = null): static;

    /**
     * @param array<int, array{label: string|Translatable, href: null|string, icon?: string, description?: string|Translatable, external?: bool}> $items
     *
     * @throws InvalidArgumentException when the href of an item uses a javascript:, data: or vbscript: scheme
     */
    public function linkList(string $key, array $items, string|Translatable|null $title = null): static;

    /**
     * @param ChartSeries[]                    $series  one entry per plotted series
     * @param array<int, array<string, mixed>> $data    chart rows; each row has the
     *                                                  categoryKey field plus one field per series key
     * @param array<string, mixed>             $options extra display options (showLegend, showGrid, …)
     */
    public function chart(string $key, ChartType $type, array $series, string $categoryKey, array $data, array $options = [], string|Translatable|null $title = null): static;

    /**
     * @param Tab[] $tabs
     */
    public function tabs(string $key, array $tabs, ?string $defaultTab = null, string|Translatable|null $title = null): static;

    /**
     * @param array<string, mixed> $data Block payload
     */
    public function block(string $type, string $key, array $data = []): static;

    /**
     * Attach a poll config to the most recently added block.
     *
     * @throws LogicException when no block was added yet, or the last block is not a block descriptor
     */
    public function poll(PollConfig $poll): static;

    /**
     * @return BlockDescriptorInterface[]
     */
    public function all(): array;
}
