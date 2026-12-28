<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Region;

use InvalidArgumentException;
use LogicException;
use Middag\Ui\Action\Action;
use Middag\Ui\Block\BlockBuilder;
use Middag\Ui\Block\BlockDescriptor;
use Middag\Ui\Block\ChartSeries;
use Middag\Ui\Block\Contract\BlockDescriptorInterface;
use Middag\Ui\Form\Contract\FormSchemaNodeInterface;
use Middag\Ui\Form\FormStep;
use Middag\Ui\Page\Tab;
use Middag\Ui\Region\Contract\RegionBuilderInterface;
use Middag\Ui\Shared\Enum\ChartType;
use Middag\Ui\Shared\Enum\Tone;
use Middag\Ui\Shared\ValueObject\Translatable;

/**
 * Fluent builder for composing blocks within a layout region.
 *
 * Provides shorthand methods for common block types. Used via callback
 * in PageBuilder::region().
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
class RegionBuilder implements RegionBuilderInterface
{
    /** @var BlockDescriptorInterface[] */
    private array $blocks = [];

    /**
     * Add a metric card block. An empty `$value` (`null` or `''`) is drawn as
     * a dash.
     *
     * @throws InvalidArgumentException when $href uses a javascript:, data: or vbscript: scheme, or an argument
     *                                  is not one the card can show (see {@see BlockBuilder::metricCard})
     */
    public function metricCard(string $key, mixed $value, string|Translatable $label, ?string $delta = null, ?string $icon = null, ?string $href = null, ?string $deltaDirection = null, string|Translatable|null $title = null): static
    {
        $this->blocks[] = BlockBuilder::metricCard($key, $value, $label, $delta, $icon, $href, $deltaDirection, $title);

        return $this;
    }

    /**
     * Add a status strip block.
     *
     * `$tone` is the optional accent of the whole strip, a `Tone` value.
     *
     * @param array<int, mixed> $items
     */
    public function statusStrip(string $key, array $items, ?Tone $tone = null, float|int|null $score = null, string|Translatable|null $title = null): static
    {
        $this->blocks[] = BlockBuilder::statusStrip($key, $items, $tone, $score, $title);

        return $this;
    }

    /**
     * Add a dense table block.
     *
     * @param array<string, mixed> $data Extra data merged into the block payload
     * @param array<string, mixed> $meta Block-level meta (e.g. `clientSide` to
     *                                   filter/sort/paginate in the browser)
     */
    public function denseTable(string $key, array $columns, array $rows = [], array $data = [], array $meta = [], string|Translatable|null $title = null): static
    {
        $this->blocks[] = BlockBuilder::denseTable($key, $columns, $rows, $data, $meta, $title);

        return $this;
    }

    /**
     * Add a detail panel block.
     *
     * @param array<string, mixed> $data Extra data merged into the block payload
     */
    public function detailPanel(string $key, array $sections, array $data = [], string|Translatable|null $title = null): static
    {
        $this->blocks[] = BlockBuilder::detailPanel($key, $sections, $data, $title);

        return $this;
    }

    /**
     * Add an activity timeline block.
     *
     * @throws InvalidArgumentException when $loadMoreHref uses a javascript:, data: or vbscript: scheme
     */
    public function activityTimeline(string $key, array $groups, bool $hasMore = false, ?string $loadMoreHref = null, ?int $limit = null, string|Translatable|null $title = null): static
    {
        $this->blocks[] = BlockBuilder::activityTimeline($key, $groups, $hasMore, $loadMoreHref, $limit, $title);

        return $this;
    }

    /**
     * Add an empty state block. `$cta` is the button label and `$ctaHref` where
     * it leads (see {@see BlockBuilder::emptyState}). `$ctaHref` without `$cta`
     * is dropped: the wire button needs a label. `$ctaSecondary` is a second
     * link, `['label' => .., 'href' => ..]`. `$title` is the block heading;
     * without it the client shows its default heading for the variant.
     *
     * @param null|array{label: string|Translatable, href: string} $ctaSecondary
     *
     * @throws InvalidArgumentException when $ctaHref or the href of $ctaSecondary uses a javascript:, data: or vbscript: scheme,
     *                                  or an argument is not one the block can show (see {@see BlockBuilder::emptyState})
     */
    public function emptyState(string $key, string $variant = 'first_use', string|Translatable|null $description = null, string|Translatable|null $cta = null, ?string $icon = null, ?string $ctaHref = null, ?array $ctaSecondary = null, string|Translatable|null $title = null): static
    {
        $this->blocks[] = BlockBuilder::emptyState($key, $variant, $description, $cta, $icon, $ctaHref, $ctaSecondary, $title);

        return $this;
    }

    /**
     * Add a form panel block.
     *
     * @param list<FormSchemaNodeInterface> $schema Form schema nodes (value objects; see {@see BlockBuilder::formPanel})
     * @param array<string, mixed>          $values
     * @param null|array<int, FormStep>     $steps  Wizard steps, outside the support promise: emitted as `steps` and `multiStep`, but not rendered by the first-party client
     * @param array<string, mixed>          $data   Extra data merged into the block payload
     */
    public function formPanel(string $key, string $action, string $method = 'POST', array $schema = [], array $values = [], ?array $steps = null, array $data = [], string|Translatable|null $title = null): static
    {
        $this->blocks[] = BlockBuilder::formPanel($key, $action, $method, $schema, $values, $steps, $data, $title);

        return $this;
    }

    /**
     * Add a markdown panel block.
     */
    public function markdownPanel(string $key, string $content, ?int $maxHeight = null, string|Translatable|null $title = null): static
    {
        $this->blocks[] = BlockBuilder::markdownPanel($key, $content, $maxHeight, $title);

        return $this;
    }

    /**
     * Add a card grid block.
     *
     * @param array<string, mixed> $data Extra data merged into the block payload
     */
    public function cardGrid(string $key, array $columns, array $rows = [], ?string $variant = null, array $data = [], string|Translatable|null $title = null): static
    {
        $this->blocks[] = BlockBuilder::cardGrid($key, $columns, $rows, $variant, $data, $title);

        return $this;
    }

    /**
     * Add an action grid block.
     *
     * Each item is an action card: the fields of {@see Action::jsonSerialize()}
     * (`id`, `label`, `target`, `intent`, and the optional `icon`,
     * `confirmation`, `capability`) plus the card's `title` and `description`.
     *
     * @param array<int, array<string, mixed>>           $items
     * @param null|array{success: bool, message: string} $flash
     */
    public function actionGrid(string $key, array $items, ?array $flash = null, string|Translatable|null $title = null): static
    {
        $this->blocks[] = BlockBuilder::actionGrid($key, $items, $flash, $title);

        return $this;
    }

    /**
     * Add a link list block.
     *
     * @param array<int, array{label: string|Translatable, href: null|string, icon?: string, description?: string|Translatable, external?: bool}> $items
     *
     * @throws InvalidArgumentException when the href of an item uses a javascript:, data: or vbscript: scheme
     */
    public function linkList(string $key, array $items, string|Translatable|null $title = null): static
    {
        $this->blocks[] = BlockBuilder::linkList($key, $items, $title);

        return $this;
    }

    /**
     * Add a chart block.
     *
     * @param ChartSeries[]                    $series  one entry per plotted series
     * @param array<int, array<string, mixed>> $data    chart rows; each row has the
     *                                                  categoryKey field plus one field per series key
     * @param array<string, mixed>             $options extra display options (showLegend, showGrid, …)
     */
    public function chart(string $key, ChartType $type, array $series, string $categoryKey, array $data, array $options = [], string|Translatable|null $title = null): static
    {
        $this->blocks[] = BlockBuilder::chart($key, $type, $series, $categoryKey, $data, $options, $title);

        return $this;
    }

    /**
     * Add a tabs container block.
     *
     * @param Tab[] $tabs
     */
    public function tabs(string $key, array $tabs, ?string $defaultTab = null, string|Translatable|null $title = null): static
    {
        $this->blocks[] = BlockBuilder::tabs($key, $tabs, $defaultTab, $title);

        return $this;
    }

    /**
     * Add a generic block of any type.
     *
     * Use this for custom or less common block types not covered
     * by the dedicated shorthand methods.
     *
     * @param array<string, mixed> $data Block payload
     */
    public function block(string $type, string $key, array $data = []): static
    {
        $this->blocks[] = new BlockDescriptor(
            type: $type,
            key: $key,
            data: $data,
        );

        return $this;
    }

    /**
     * Attach a poll config to the most recently added block.
     *
     * The block is replaced by a copy that carries the config, so the client
     * refreshes it from `$poll->endpoint` on the given interval.
     *
     * @throws LogicException when no block was added yet, or the last block is
     *                        not a {@see BlockDescriptor}
     */
    public function poll(PollConfig $poll): static
    {
        $index = array_key_last($this->blocks);

        if ($index === null) {
            throw new LogicException('RegionBuilder::poll() needs a block: add one before calling it.');
        }

        $block = $this->blocks[$index];

        if (!$block instanceof BlockDescriptor) {
            throw new LogicException(sprintf('RegionBuilder::poll() cannot attach a poll config to %s.', $block::class));
        }

        $this->blocks[$index] = new BlockDescriptor(
            type: $block->type,
            key: $block->key,
            data: $block->data,
            variant: $block->variant,
            title: $block->title,
            subtitle: $block->subtitle,
            actions: $block->actions,
            meta: $block->meta,
            poll: $poll,
            deferred: $block->deferred,
            remember: $block->remember,
        );

        return $this;
    }

    /**
     * Return all collected block descriptors.
     *
     * @return BlockDescriptorInterface[]
     */
    public function all(): array
    {
        return $this->blocks;
    }
}
