<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2027 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Page;

use Closure;
use InvalidArgumentException;
use JsonSerializable;
use Middag\Ui\Action\Action;
use Middag\Ui\Action\ActionTarget;
use Middag\Ui\Action\Contract\ActionInterface;
use Middag\Ui\Block\Contract\BlockDescriptorInterface;
use Middag\Ui\Block\LayoutDescriptor;
use Middag\Ui\EditablePanel\Contract\EditablePanelDescriptorInterface;
use Middag\Ui\EditablePanel\EditablePanelDescriptor;
use Middag\Ui\Inspector\Contract\InspectorDescriptorInterface;
use Middag\Ui\Inspector\InspectorDescriptor;
use Middag\Ui\Navigation\BreadcrumbListBuilder;
use Middag\Ui\Navigation\Contract\BreadcrumbInterface;
use Middag\Ui\Page\Contract\PageBuilderInterface;
use Middag\Ui\Region\RegionBuilder;
use Middag\Ui\Shared\Enum\ActionIntent;
use Middag\Ui\Shared\Enum\HttpMethod;
use Middag\Ui\Shared\Enum\NotificationLevel;
use Middag\Ui\Shared\UrlSchemeGuard;
use Middag\Ui\Shared\ValueObject\AllowedLinks;
use Middag\Ui\Shared\ValueObject\Notification;
use Middag\Ui\Shared\ValueObject\Translatable;
use Middag\Ui\Table\CrudBuilder;

/**
 * Fluent builder for PageContract (level 3 API).
 *
 * Produces a PageContract from a chainable API.
 *
 * Usage:
 *   PageBuilder::page('segments.index')
 *       ->title('Segments')
 *       ->layout('stack')
 *       ->region('content', [BlockBuilder::denseTable(...)])
 *       ->build();
 *
 * `page()` instantiates the called class, so a subclass gets an instance of
 * itself.
 *
 * The shell defaults to `product`, the default application frame every client
 * registers. Call `shell()` to pick another frame, such as `immersive`.
 *
 * @api
 *
 * @phpstan-consistent-constructor
 */
class PageBuilder implements PageBuilderInterface
{
    private string|Translatable $title = '';

    private string|Translatable|null $subtitle = null;

    private string $shell = 'product';

    private string $layoutTemplate = 'stack';

    /** @var array<string, mixed> */
    private array $layoutMeta = [];

    /** @var array<string, BlockDescriptorInterface[]> */
    private array $regions = [];

    /** @var BreadcrumbInterface[] */
    private array $breadcrumbs = [];

    /** @var ActionInterface[] */
    private array $actions = [];

    private bool $isOverlay = false;

    /** @var array<string, string> */
    private array $entityMap = [];

    private ?AllowedLinks $allowedLinks = null;

    /** @var null|array{title: string|Translatable, body: string|Translatable, learnMore?: null|string} Contextual help, as {@see PageContract} takes it */
    private ?array $helpData = null;

    private ?InspectorDescriptor $inspector = null;

    private ?EditablePanelDescriptor $editablePanel = null;

    /** @var Notification[] */
    private array $notifications = [];

    protected function __construct(
        private readonly string $key,
    ) {}

    /**
     * Start building a page.
     */
    public static function page(string $key): static
    {
        return new static($key);
    }

    /**
     * Start a CRUD convention builder (Levels 1-2).
     *
     * Level 1: PageBuilder::crud(Segment::class)->build('index')
     * Level 2: PageBuilder::crud(Segment::class)->without('show')->columns([...])->build('index')
     */
    public static function crud(string $entityClass): CrudBuilder
    {
        return CrudBuilder::for($entityClass);
    }

    /**
     * Create an Action (convenience factory, avoids importing Action directly).
     */
    public static function action(
        string $id,
        string|Translatable $label,
        ActionTarget $target,
        ActionIntent $intent = ActionIntent::Secondary,
        ?string $icon = null,
    ): Action {
        return new Action(
            id: $id,
            label: $label,
            target: $target,
            intent: $intent,
            icon: $icon,
        );
    }

    public function title(string|Translatable $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function subtitle(string|Translatable $subtitle): static
    {
        $this->subtitle = $subtitle;

        return $this;
    }

    /**
     * Sets the shell (the application frame) the client renders the page in.
     * The default is `product`, the default application frame every client
     * registers.
     */
    public function shell(string $shell): static
    {
        $this->shell = $shell;

        return $this;
    }

    public function layout(string $template): static
    {
        $this->layoutTemplate = $template;

        return $this;
    }

    /**
     * Set layout-level metadata (e.g. wizard steps).
     *
     * @param array<string, mixed> $meta
     */
    public function meta(array $meta): static
    {
        $this->layoutMeta = $meta;

        return $this;
    }

    /**
     * Set the entity route map: entity type to route pattern, where `{id}` is
     * the placeholder for the entity id (e.g. `['user' => '/users/{id}']`).
     * Blocks resolve entity refs against it. Replaces any map set before.
     *
     * @param array<string, string> $map
     *
     * @throws InvalidArgumentException when a key is not a string, or a pattern uses a javascript:, data: or vbscript: scheme
     */
    public function entities(array $map): static
    {
        UrlSchemeGuard::assertStringKeys($map, 'entities');

        foreach ($map as $type => $pattern) {
            UrlSchemeGuard::assertSafe($pattern, sprintf('entities[%s]', $type));
        }

        $this->entityMap = $map;

        return $this;
    }

    /**
     * Declare what a link of this page may open besides `https:` and the site
     * itself: `mailto:`, `tel:`, or a site that has no `https:`. Replaces any
     * list set before. Without it, nothing else opens.
     */
    public function allowedLinks(AllowedLinks $links): static
    {
        $this->allowedLinks = $links;

        return $this;
    }

    /**
     * Add a layout region with blocks.
     *
     * Accepts either a pre-built array of BlockDescriptor objects or a
     * Closure that receives a {@see RegionBuilder} for fluent composition.
     *
     * @param string                             $name   Region name (content, aside, header, footer, etc.)
     * @param BlockDescriptorInterface[]|Closure $blocks Ordered blocks or builder callback
     */
    public function region(string $name, array|Closure $blocks): static
    {
        if ($blocks instanceof Closure) {
            $builder = new RegionBuilder();
            $blocks($builder);
            $this->regions[$name] = $builder->all();
        } else {
            $this->regions[$name] = $blocks;
        }

        return $this;
    }

    /**
     * Set breadcrumbs via a builder callback.
     *
     * Usage: ->breadcrumbs(fn($bc) => $bc->item('Home', '/')->current('Page'))
     */
    public function breadcrumbs(Closure $callback): static
    {
        $builder = new BreadcrumbListBuilder();
        $callback($builder);
        $this->breadcrumbs = $builder->all();

        return $this;
    }

    /**
     * Set page-level actions.
     *
     * @param ActionInterface[] $actions
     */
    public function actions(array $actions): static
    {
        $this->actions = $actions;

        return $this;
    }

    /**
     * Mark this page as an overlay (full-screen panel with X close).
     */
    public function overlay(): static
    {
        $this->isOverlay = true;

        return $this;
    }

    /**
     * Add contextual help data for the client shell.
     *
     * The title, body and optional link travel in the page props as a hint;
     * what the client does with them (a help panel, a tooltip, nothing) is up
     * to its shell. The contract does not guarantee any rendering.
     *
     * @throws InvalidArgumentException when $learnMore uses a javascript:, data: or vbscript: scheme
     */
    public function help(string|Translatable $title, string|Translatable $body, ?string $learnMore = null): static
    {
        UrlSchemeGuard::assertSafe($learnMore, 'PageBuilder help learnMore');

        $this->helpData = [
            'title' => $title,
            'body' => $body,
            'learnMore' => $learnMore,
        ];

        return $this;
    }

    /**
     * Declare an inspector side-panel for this page.
     *
     * The endpoint URL should contain `{id}` as a placeholder for the
     * selected item identifier (replaced client-side on selection).
     *
     * @param string $endpoint API endpoint URL with {id} placeholder
     * @param int    $width    Panel width in pixels (default 440)
     *
     * @throws InvalidArgumentException when $endpoint uses a javascript:, data: or vbscript: scheme
     */
    public function inspector(string $endpoint, int $width = 440): static
    {
        $this->inspector = new InspectorDescriptor(
            endpoint: $endpoint,
            width: $width,
        );

        return $this;
    }

    /**
     * Declare an editable side-panel (drawer) for this page.
     *
     * An action built with {@see ActionTarget::panel()} opens the drawer: the
     * client GETs `$endpoint` (with the `{id}` placeholder replaced by the
     * record) for the form to edit, and saves back to `$submitEndpoint`
     * (defaults to `$endpoint`) with `$submitMethod`. The record is the
     * target's `entity`, then the identity of the surface that drew the action
     * (a table row key, a card id), and otherwise none.
     *
     * This page-level descriptor is the source only for a target that carries
     * no `endpoint` of its own; one that does replaces it for that opening and
     * takes only `$width` from here. A panel opened with no record is a fixed
     * resource, and these URLs must not contain `{id}` for it, so a page that
     * needs both a create panel and an edit panel puts the create URLs on the
     * action (UI-006).
     *
     * @param string      $endpoint       GET endpoint with `{id}` placeholder
     * @param null|string $submitEndpoint Save endpoint with `{id}`; defaults to $endpoint
     * @param HttpMethod  $submitMethod   Save method (post | put | patch)
     * @param int         $width          Panel width in pixels (default 440); an action's `ActionTarget::panel()` size, when present, prevails over it
     *
     * @throws InvalidArgumentException when `$submitMethod` is GET or DELETE, or when `$endpoint` or
     *                                  `$submitEndpoint` uses a javascript:, data: or vbscript: scheme
     */
    public function editablePanel(
        string $endpoint,
        ?string $submitEndpoint = null,
        HttpMethod $submitMethod = HttpMethod::Post,
        int $width = 440,
    ): static {
        $this->editablePanel = new EditablePanelDescriptor(
            endpoint: $endpoint,
            submitEndpoint: $submitEndpoint,
            submitMethod: $submitMethod,
            width: $width,
        );

        return $this;
    }

    /**
     * Attach a notification (flash / toast) to the page.
     */
    public function notify(Notification $notification): static
    {
        $this->notifications[] = $notification;

        return $this;
    }

    /**
     * Attach a success notification.
     */
    public function notifySuccess(string|Translatable $message, string|Translatable|null $title = null): static
    {
        return $this->notify(new Notification(NotificationLevel::Success, $message, $title));
    }

    /**
     * Attach an info notification.
     */
    public function notifyInfo(string|Translatable $message, string|Translatable|null $title = null): static
    {
        return $this->notify(new Notification(NotificationLevel::Info, $message, $title));
    }

    /**
     * Attach a warning notification.
     */
    public function notifyWarning(string|Translatable $message, string|Translatable|null $title = null): static
    {
        return $this->notify(new Notification(NotificationLevel::Warning, $message, $title));
    }

    /**
     * Attach an error notification, at the `danger` level.
     */
    public function notifyError(string|Translatable $message, string|Translatable|null $title = null): static
    {
        return $this->notify(new Notification(NotificationLevel::Danger, $message, $title));
    }

    /**
     * Build the PageContract, including the `help` and `inspector` set on
     * this builder.
     *
     * @throws InvalidArgumentException when two server-mode `dense_table` blocks
     *                                  of the page share a key: they would share
     *                                  their query parameters (UI-004)
     */
    public function build(): PageContract
    {
        $this->assertDistinctTableKeys();

        return new PageContract(
            shell: $this->shell,
            page: new PageMeta(
                key: $this->key,
                title: $this->title,
                subtitle: $this->subtitle,
                breadcrumbs: $this->breadcrumbs,
                actions: $this->actions,
            ),
            layout: new LayoutDescriptor(
                template: $this->layoutTemplate,
                regions: $this->regions,
                meta: $this->layoutMeta,
            ),
            notifications: $this->notifications,
            entities: $this->entityMap,
            help: $this->helpData,
            inspector: $this->inspector,
            allowedLinks: $this->allowedLinks,
        );
    }

    /**
     * Build a props array (contract + overlay + help as separate props).
     *
     * Use this when you need overlay/help metadata alongside the contract.
     * `help` and `inspector` are also inside the contract (see {@see build()});
     * the sibling props stay for clients that read them there. The shape is
     * published as `schema/page-props.json` (see {@see PageProps}).
     *
     * @return array{contract: PageContract, overlay?: bool, help?: array, inspector?: InspectorDescriptor, editablePanel?: EditablePanelDescriptor}
     */
    public function toProps(): array
    {
        $props = [
            'contract' => $this->build(),
        ];

        if ($this->isOverlay) {
            $props['overlay'] = true;
        }

        if ($this->helpData !== null) {
            $props['help'] = $this->helpData;
        }

        if ($this->inspector instanceof InspectorDescriptorInterface) {
            $props['inspector'] = $this->inspector;
        }

        if ($this->editablePanel instanceof EditablePanelDescriptorInterface) {
            $props['editablePanel'] = $this->editablePanel;
        }

        return $props;
    }

    /**
     * Two server-mode tables of one page with one key would read and write
     * the same `<key>[...]` query parameters (UI-004). The check walks the
     * serialized tree of every region, so a table inside another block (the
     * blocks of a `tabs` block, or any block a custom descriptor emits) counts
     * as well as one at the top of a region. The body of a modal, opened by an
     * action of the page or of a block, is checked against the tables of the
     * page: it opens on top of them. Two modals are never open together, so
     * they may share a key.
     */
    private function assertDistinctTableKeys(): void
    {
        $nodes = [];

        foreach ($this->regions as $region => $blocks) {
            foreach ($blocks as $index => $block) {
                $node = $block->jsonSerialize();

                if (is_array($node)) {
                    $nodes[$region . '[' . $index . ']'] = $node;
                }
            }
        }

        foreach ($this->actions as $index => $action) {
            $node = $action->jsonSerialize();

            if (is_array($node)) {
                $nodes['actions[' . $index . ']'] = $node;
            }
        }

        $this->assertDistinctTableKeysOf($nodes, []);
    }

    /**
     * @param array<string, array<array-key, mixed>> $nodes what is on the screen together, by where it is
     * @param array<string, string>                  $seen  the keys of what is below it
     */
    private function assertDistinctTableKeysOf(array $nodes, array $seen): void
    {
        $modals = [];

        foreach ($nodes as $where => $node) {
            $this->collectTableKeys($node, $where, $seen, $modals);
        }

        foreach ($modals as $where => $body) {
            $this->assertDistinctTableKeysOf([$where => $body], $seen);
        }
    }

    /**
     * @param array<array-key, mixed>                $node
     * @param array<string, string>                  $seen   key => where it was first found
     * @param array<string, array<array-key, mixed>> $modals the bodies of the modals found on the way, by where they are
     */
    private function collectTableKeys(array $node, string $where, array &$seen, array &$modals): void
    {
        if (($node['type'] ?? null) === 'dense_table' && is_string($node['key'] ?? null) && array_key_exists('data', $node)) {
            $meta = is_array($node['meta'] ?? null) ? $node['meta'] : [];

            if (($meta['clientSide'] ?? null) !== true) {
                $key = $node['key'];

                if (isset($seen[$key])) {
                    throw new InvalidArgumentException(sprintf('Two server-mode dense_table blocks of page "%s" share the key "%s" (%s and %s); each needs its own, since the key names its query parameters (UI-004).', $this->key, $key, $seen[$key], $where));
                }

                $seen[$key] = $where;
            }
        }

        foreach ($node as $name => $child) {
            if ($child instanceof JsonSerializable) {
                $child = $child->jsonSerialize();
            }

            // Rows carry cell values, never blocks.
            if ($name === 'rows' || !is_array($child)) {
                continue;
            }

            if (($child['kind'] ?? null) === 'modal' && is_array($child['blocks'] ?? null)) {
                $modals[$where . '.' . $name] = $child['blocks'];

                continue;
            }

            $this->collectTableKeys($child, $where . '.' . $name, $seen, $modals);
        }
    }
}
