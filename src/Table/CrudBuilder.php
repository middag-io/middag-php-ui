<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Table;

use Closure;
use InvalidArgumentException;
use Middag\Ui\Action\Action;
use Middag\Ui\Action\ActionTarget;
use Middag\Ui\Action\Confirmation;
use Middag\Ui\Action\Contract\ActionInterface;
use Middag\Ui\Block\BlockDescriptor;
use Middag\Ui\EditablePanel\EditablePanelDescriptor;
use Middag\Ui\Inspector\InspectorDescriptor;
use Middag\Ui\Page\PageBuilder;
use Middag\Ui\Page\PageContract;
use Middag\Ui\Shared\Enum\ActionIntent;
use Middag\Ui\Shared\Enum\ColumnVariant;
use Middag\Ui\Shared\Enum\FilterType;
use Middag\Ui\Shared\Enum\HttpMethod;
use Middag\Ui\Shared\Enum\ValueFormat;
use Middag\Ui\Shared\UrlSchemeGuard;
use Middag\Ui\Shared\ValueObject\Label;
use Middag\Ui\Shared\ValueObject\Translatable;
use Middag\Ui\Table\Contract\CrudBuilderInterface;

/**
 * CRUD convention builder (Levels 1-2).
 *
 * Generates PageContract instances for index/create/edit/show actions
 * following convention-over-configuration. Override methods allow point-of-use
 * customization without dropping to Level 3 composable.
 *
 * `for()` instantiates the called class, so a subclass gets an instance of
 * itself.
 *
 * @api
 *
 * @phpstan-consistent-constructor
 */
class CrudBuilder implements CrudBuilderInterface
{
    /** Default i18n domain for the generic CRUD verb keys (owned by the client UI layer). */
    private const string VERB_DOMAIN = 'ui';

    private readonly string $slug;

    /** Singular, lower-cased entity basename used for singular titles. */
    private readonly string $singular;

    /** @var string[] CRUD actions to generate */
    private array $actions = ['index', 'create', 'edit', 'show'];

    /** @var null|string[] Explicit columns (null = convention) */
    private ?array $columnsList = null;

    /** @var array<string, Closure> Column configurators */
    private array $columnConfigs = [];

    /** @var list<string> The row actions of an index that sets none, less what {@see without()} removed */
    private array $defaultRowActions = ['edit', 'delete'];

    /** @var null|array<ActionInterface|string> Row actions (null = the default ones, {@see self::$defaultRowActions}) */
    private ?array $rowActionsList = null;

    /** @var null|string[] Bulk actions */
    private ?array $bulkActionsList = null;

    /** @var null|ActionInterface[] Page actions (null = default ['create']) */
    private ?array $pageActionsList = null;

    /** @var FilterDefinition[] Index table filter controls */
    private array $filtersList = [];

    /** Whether the index table exposes a search box (also implied by any searchable column). */
    private bool $searchable = false;

    /** Capability stamped on every action this builder fabricates; null = no gate. */
    private ?string $capability = null;

    private int $perPage = 25;

    private string $sortColumn = 'created_at';

    private string $sortDirection = 'desc';

    /** Entity-noun i18n domain; null = no i18n (literal-string fallback). */
    private ?string $i18nDomain = null;

    /** i18n domain for the generic verb keys (crud_create/crud_edit). */
    private string $verbDomain = self::VERB_DOMAIN;

    /** Explicit singular label override (string literal or i18n intent). */
    private string|Translatable|null $labelSingular = null;

    /** Explicit plural label override; null = derive (i18n `_plural` or singular fallback). */
    private string|Translatable|null $labelPlural = null;

    /** @var array<string, string> Entity route map handed to every built page */
    private array $entityMap = [];

    private ?string $customLayout = null;

    /** Index row link template with `{id}`-style placeholders; null = rows are not links. */
    private ?string $rowHref = null;

    /** @var null|Closure(PageBuilder, string): void Runs on the page builder before every build */
    private ?Closure $pageConfigurator = null;

    protected function __construct(private readonly string $entityClass, ?string $slug = null)
    {
        // The class basename is treated as a SINGULAR noun. The library never
        // fabricates a plural (impossible without a locale inflector): the slug
        // defaults to the singular and the caller overrides it for plural URLs.
        $parts = explode('\\', $this->entityClass);
        $basename = end($parts);
        $this->singular = strtolower($basename);
        $this->slug = $slug ?? $this->singular;

        if ($this->slug === '') {
            throw new InvalidArgumentException('A CRUD page needs a non-empty slug: it names the page, its URLs and its table key.');
        }
    }

    public static function for(string $entityClass, ?string $slug = null): static
    {
        return new static($entityClass, $slug);
    }

    // --- Level 2 Override API ---

    /**
     * Remove specific CRUD actions from generation: the page, which
     * {@see build()} then refuses, and the button that leads to it, which the
     * index has by default (`create` on the page, `edit` and `delete` on each
     * row). An action given by the caller in {@see rowActions()} or
     * {@see pageActions()} stays.
     *
     * @param string ...$actions Actions to exclude (index, create, edit, show, delete)
     */
    public function without(string ...$actions): static
    {
        $this->actions = array_values(array_diff($this->actions, $actions));
        $this->defaultRowActions = array_values(array_diff($this->defaultRowActions, $actions));

        return $this;
    }

    /**
     * Set explicit column list for index table.
     *
     * @param string[] $columns
     */
    public function columns(array $columns): static
    {
        $this->columnsList = $columns;

        return $this;
    }

    /**
     * Configure a specific column via callback.
     *
     * The callback receives the column descriptor array **by reference** and
     * mutates it in place (it returns nothing). The descriptor mirrors the
     * {@see Column} shape: keys `key`, `label`, `sortable`, `searchable`,
     * `format` (ValueFormat), `formatOptions`, `options`, `variant`
     * (ColumnVariant or its wire value, e.g. `'badge'`). The descriptor
     * `key` is a data-column name and follows the data layer's casing
     * (snake_case by convention, e.g. `created_at`), distinct from the
     * camelCase wire keys emitted on serialization.
     *
     * @param Closure(array<string, mixed>): void $configurator
     */
    public function column(string $name, Closure $configurator): static
    {
        $this->columnConfigs[$name] = $configurator;

        return $this;
    }

    /**
     * Set row-level actions for index table.
     *
     * Each item is either a convention name (`edit`, `show`, `delete`, or any
     * other name, see {@see buildRowAction()}) or a ready {@see ActionInterface}
     * with any target, for example `ActionTarget::panel()` to open the page's
     * editable panel. Instances are emitted as given, in order.
     *
     * @param array<ActionInterface|string> $actions
     */
    public function rowActions(array $actions): static
    {
        $this->rowActionsList = $actions;

        return $this;
    }

    /**
     * Make each index row a link.
     *
     * The template is emitted as the table's `rowHref`; the client replaces
     * `{field}` placeholders with the row values (e.g. `/agents/{id}`).
     *
     * @throws InvalidArgumentException when $href uses a javascript:, data: or vbscript: scheme
     */
    public function rowHref(string $href): static
    {
        UrlSchemeGuard::assertSafe($href, 'CrudBuilder rowHref');

        $this->rowHref = $href;

        return $this;
    }

    /**
     * Customize the generated page through its {@see PageBuilder}.
     *
     * The configurator runs after the convention has filled the builder and
     * right before it builds, for every action. It receives the builder and
     * the CRUD action name, so it can set the shell or subtitle, add regions,
     * declare an editable panel, or override any convention value. Settings
     * that live outside the contract (the editable panel, the inspector) are
     * returned by {@see toProps()}, not by {@see build()}.
     *
     * @param Closure(PageBuilder, string): void $configurator
     */
    public function page(Closure $configurator): static
    {
        $this->pageConfigurator = $configurator;

        return $this;
    }

    /**
     * Set bulk actions for index table.
     *
     * @param string[] $actions
     */
    public function bulkActions(array $actions): static
    {
        $this->bulkActionsList = $actions;

        return $this;
    }

    /**
     * Set page-level actions.
     *
     * @param ActionInterface[] $actions
     */
    public function pageActions(array $actions): static
    {
        $this->pageActionsList = $actions;

        return $this;
    }

    /**
     * Set the filter controls for the index table.
     *
     * The index table is a `dense_table`, whose filters are `select` or
     * `date_range` (the `multiselect` type has no `FilterType` case): a
     * filter of another type is refused here, because the block's schema and
     * the client refuse it. Its option values are scalars (written as
     * strings); a filter's `placeholder` and `default` are not part of the
     * dense_table shape and are left out.
     *
     * @param FilterDefinition[] $filters
     *
     * @throws InvalidArgumentException when a filter's type or the value of an option is not one a dense_table takes
     */
    public function filters(array $filters): static
    {
        foreach ($filters as $filter) {
            if (!\in_array($filter->type, [FilterType::Select, FilterType::DateRange], true)) {
                throw new InvalidArgumentException(\sprintf('The filter "%s" has type "%s"; a dense_table filter is select or date_range.', $filter->key, $filter->type->value));
            }

            foreach ($filter->options as $option) {
                if (!\is_scalar($option['value'])) {
                    throw new InvalidArgumentException(\sprintf('An option of the filter "%s" has a non-scalar value; a dense_table filter option has a string value.', $filter->key));
                }
            }
        }

        $this->filtersList = $filters;

        return $this;
    }

    /**
     * Toggle the index table search box.
     *
     * A searchable column (set via the column configurator) implies a search
     * box too, so this is only needed to force one on without a typed column.
     */
    public function searchable(bool $searchable = true): static
    {
        $this->searchable = $searchable;

        return $this;
    }

    /**
     * Set items per page for index table.
     */
    public function perPage(int $count): static
    {
        $this->perPage = $count;

        return $this;
    }

    /**
     * Set default sort column and direction.
     *
     * @param string $direction `asc` or `desc`, in any case; it is emitted in lowercase
     *
     * @throws InvalidArgumentException when `$direction` is neither `asc` nor `desc`
     */
    public function sort(string $column, string $direction = 'desc'): static
    {
        $direction = strtolower($direction);

        if ($direction !== 'asc' && $direction !== 'desc') {
            throw new InvalidArgumentException(sprintf('A sort direction is "asc" or "desc", "%s" given.', $direction));
        }

        $this->sortColumn = $column;
        $this->sortDirection = $direction;

        return $this;
    }

    /**
     * Opt into i18n for the generated titles.
     *
     * The entity noun is emitted as an i18n intent in `$domain` (keys derived
     * by convention: `<singular>` and `<singular>_plural`). The create/edit
     * verbs are emitted in `$verbs` — a shared UI domain the client layer owns
     * (keys `crud_create`/`crud_edit` with an `entity` placeholder). Without
     * this call the titles fall back to literal singular strings (no verb).
     */
    public function i18n(string $domain, string $verbs = self::VERB_DOMAIN): static
    {
        $this->i18nDomain = $domain;
        $this->verbDomain = $verbs;

        return $this;
    }

    /**
     * Override the entity label (singular and, optionally, plural).
     *
     * Plural resolution: the explicit `$plural` when given; else, when the
     * singular is an i18n intent, the `<key>_plural` convention in the same
     * domain; else the singular itself (no fabricated plural).
     */
    public function label(string|Translatable $singular, string|Translatable|null $plural = null): static
    {
        $this->labelSingular = $singular;
        $this->labelPlural = $plural;

        return $this;
    }

    /**
     * Set the entity route map: entity type to route pattern, where `{id}` is
     * the placeholder for the entity id (e.g. `['user' => '/users/{id}']`).
     * Blocks resolve entity refs against it. Applied to every built page; the page configurator may replace it.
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
     * Override the layout template.
     */
    public function layout(string $template): static
    {
        $this->customLayout = $template;

        return $this;
    }

    /**
     * Set a required capability for the generated actions.
     *
     * The capability is stamped onto every action this builder fabricates
     * (the default create action, row actions given by name, bulk actions).
     * Caller-supplied ActionInterface instances (pageActions(), rowActions())
     * carry their own capability and are left untouched.
     */
    public function capability(string $cap): static
    {
        $this->capability = $cap;

        return $this;
    }

    // --- Build ---

    /**
     * Build PageContract for the given CRUD action.
     *
     * The accepted `$data` keys depend on `$action` (extra keys are ignored):
     *   - index:        `rows` (list<array>), `pagination` (Pagination|array), `sort`: the order in use,
     *                   which has to be a sortable column or the default of {@see sort()}, or the default goes; and
     *                   `filters`: the applied filter values the caller read from the table's block key
     *   - create:       `schema`, `values`, `errors` (all array)
     *   - edit:         `id` (int|string), `schema`, `values`, `errors` (array)
     *   - show:         `detail` (array), `activity` (array)
     *
     * @param string                                                                                                                                                                                                                                                                                                                                                                    $action One of: index, create, edit, show
     * @param array{rows?: list<array<string, mixed>>, pagination?: array<string, mixed>|Pagination, sort?: array{column: string, direction: 'asc'|'desc'}, filters?: array<string, list<string>|string>, id?: int|string, schema?: array<string, mixed>, values?: array<string, mixed>, errors?: array<string, mixed>, detail?: array<string, mixed>, activity?: array<string, mixed>} $data   Context data keyed by action (see above)
     */
    public function build(string $action = 'index', array $data = []): PageContract
    {
        return $this->pageBuilder($action, $data)->build();
    }

    /**
     * Build the props for the given CRUD action: the contract plus the
     * page-level settings that travel next to it (see {@see PageBuilder::toProps()}),
     * such as the editable panel declared through {@see page()}.
     *
     * @param string               $action One of: index, create, edit, show
     * @param array<string, mixed> $data   Same keys as {@see build()}
     *
     * @return array{contract: PageContract, overlay?: bool, help?: array, inspector?: InspectorDescriptor, editablePanel?: EditablePanelDescriptor}
     */
    public function toProps(string $action = 'index', array $data = []): array
    {
        return $this->pageBuilder($action, $data)->toProps();
    }

    /**
     * Check if a given action is enabled.
     */
    public function hasAction(string $action): bool
    {
        return in_array($action, $this->actions, true);
    }

    /**
     * Get the entity slug.
     */
    public function getSlug(): string
    {
        return $this->slug;
    }

    /**
     * The key of the table: the slug as a query parameter name (UI-004).
     * Every character outside `[a-z0-9_]` becomes `_`, and a key that does
     * not start with a letter gets the prefix `t_`; a reserved host parameter
     * also gets the prefix. The slug itself stays in the page id and the URLs.
     *
     * @api
     */
    public static function tableKey(string $slug): string
    {
        if ($slug === '') {
            throw new InvalidArgumentException('A table key needs a non-empty slug.');
        }

        $key = (string) preg_replace('/[^a-z0-9_]/', '_', strtolower($slug));

        if (preg_match('/^[a-z]/', $key) !== 1 || in_array($key, BlockDescriptor::RESERVED_TABLE_KEYS, true)) {
            $key = 't_' . $key;
        }

        return $key;
    }

    /**
     * A filter definition in the dense_table filter shape: key, label, type
     * and options (each a string value and a label, as a list);
     * `placeholder` and `default` are not part of it. {@see self::filters()}
     * already refused anything else.
     *
     * @return array<string, mixed>
     */
    private static function denseTableFilter(FilterDefinition $filter): array
    {
        $payload = ['key' => $filter->key, 'label' => Label::serialize($filter->label), 'type' => $filter->type->value];

        $options = [];

        foreach ($filter->options as $option) {
            $value = $option['value'];
            $options[] = [
                'value' => \is_scalar($value) ? (string) $value : '',
                'label' => Label::serialize($option['label']),
            ];
        }

        if ($options !== []) {
            $payload['options'] = $options;
        }

        return $payload;
    }

    /**
     * The applied filter values, read from request data the user controls
     * (UI-004): only the keys of the configured filters are kept, each with a
     * string or a list of strings; anything else is dropped, never refused.
     * An empty map is `[]`, as the schema takes.
     *
     * @param array<array-key, mixed> $applied
     * @param list<string>            $keys    the keys of the configured filters
     *
     * @return array<string, list<string>|string>
     */
    private static function appliedFilters(array $applied, array $keys): array
    {
        $values = [];

        foreach ($keys as $key) {
            $value = $applied[$key] ?? null;

            if (\is_string($value)) {
                $values[$key] = $value;
            } elseif (\is_array($value) && array_is_list($value) && array_filter($value, static fn (mixed $item): bool => !\is_string($item)) === []) {
                // @var list<string> $value
                $values[$key] = $value;
            }
        }

        return $values;
    }

    /**
     * Resolve the default page title for a CRUD action.
     *
     * index → plural noun; show → singular noun; create/edit → the verb intent
     * (i18n) or, in literal fallback, the singular noun without a verb.
     */
    private function actionTitle(string $action): string|Translatable
    {
        return match ($action) {
            'index' => $this->pluralLabel(),
            'create', 'edit' => $this->verbTitle($action),
            default => $this->singularLabel(),
        };
    }

    /** Resolve the singular entity label: explicit override, i18n intent, or literal. */
    private function singularLabel(): string|Translatable
    {
        if ($this->labelSingular !== null) {
            return $this->labelSingular;
        }

        if ($this->i18nDomain !== null) {
            return Translatable::of($this->singular, $this->i18nDomain);
        }

        return ucfirst($this->singular);
    }

    /** Resolve the plural entity label: explicit, `<key>_plural` i18n intent, or singular fallback. */
    private function pluralLabel(): string|Translatable
    {
        if ($this->labelPlural !== null) {
            return $this->labelPlural;
        }

        $singular = $this->singularLabel();

        if ($singular instanceof Translatable) {
            return Translatable::of($singular->key . '_plural', $singular->domain, $singular->params);
        }

        return $singular;
    }

    /**
     * Resolve a verb-framed title (create/edit).
     *
     * With an i18n singular, emits `crud_<action>` in the verb domain with the
     * entity intent as the `entity` placeholder; otherwise falls back to the
     * literal singular noun (no fabricated English verb).
     */
    private function verbTitle(string $action): string|Translatable
    {
        $singular = $this->singularLabel();

        if ($singular instanceof Translatable) {
            return Translatable::of('crud_' . $action, $this->verbDomain, ['entity' => $singular]);
        }

        return $singular;
    }

    /**
     * The question before a delete: it says what goes away. `$name` is the
     * placeholder of the row's name, which the client fills; without it the
     * question is about the selected items.
     *
     * With an i18n singular, the texts are intents in the verb domain:
     * `crud_delete`, and `crud_delete_message` (with a `name` placeholder) or
     * `crud_delete_selected`.
     */
    private function deleteConfirmation(?string $name = null): Confirmation
    {
        $singular = $this->singularLabel();

        if ($singular instanceof Translatable) {
            $delete = Translatable::of('crud_delete', $this->verbDomain);
            $message = $name === null
                ? Translatable::of('crud_delete_selected', $this->verbDomain)
                : Translatable::of('crud_delete_message', $this->verbDomain, ['name' => $name]);

            return new Confirmation(title: $delete, message: $message, confirmLabel: $delete, intent: ActionIntent::Danger);
        }

        $message = match ($name) {
            null => 'Delete the selected items?',
            '{id}' => sprintf('Delete %s {id}?', $singular),
            default => sprintf('Delete "%s"?', $name),
        };

        return new Confirmation(title: 'Delete', message: $message, confirmLabel: 'Delete', intent: ActionIntent::Danger);
    }

    /**
     * What names a row of the index: its `name` column when the table has one
     * that holds plain text, otherwise its `id`.
     *
     * @param Column[] $columns
     */
    private static function rowName(array $columns): string
    {
        foreach ($columns as $column) {
            if ($column->key === 'name' && in_array($column->variant, [null, ColumnVariant::Text, ColumnVariant::Link], true)) {
                return '{name}';
            }
        }

        return '{id}';
    }

    /**
     * Fill a PageBuilder by convention for the action, then hand it to the
     * page configurator, if any.
     *
     * @param array<string, mixed> $data
     */
    private function pageBuilder(string $action, array $data): PageBuilder
    {
        $page = match ($action) {
            'index' => $this->buildIndex($data),
            'create' => $this->buildCreate($data),
            'edit' => $this->buildEdit($data),
            'show' => $this->buildShow($data),
            default => throw new InvalidArgumentException('Unknown CRUD action: ' . $action),
        };

        if (!$this->hasAction($action)) {
            throw new InvalidArgumentException(sprintf('The CRUD action "%s" was removed with without().', $action));
        }

        if ($this->entityMap !== []) {
            $page->entities($this->entityMap);
        }

        if ($this->pageConfigurator instanceof Closure) {
            ($this->pageConfigurator)($page, $action);
        }

        return $page;
    }

    private function buildIndex(array $data): PageBuilder
    {
        $title = $this->actionTitle('index');
        $columns = $this->columnsList ?? ['name', 'status', 'created_at'];
        $rowActions = $this->rowActionsList ?? $this->defaultRowActions;
        $pageActions = $this->pageActionsList ?? (!$this->hasAction('create') ? [] : [
            new Action(
                id: 'create',
                label: 'Create',
                target: ActionTarget::link(sprintf('/%s/create', $this->slug)),
                intent: ActionIntent::Primary,
                capability: $this->capability,
            ),
        ]);

        $pagination = $data['pagination'] ?? Pagination::of(1, $this->perPage, 0);

        $builtColumns = $this->buildColumns($columns);
        $rowName = self::rowName($builtColumns);

        // A search box appears when forced on, or when any column opted into search.
        $searchable = $this->searchable;

        foreach ($builtColumns as $column) {
            if ($column->searchable) {
                $searchable = true;

                break;
            }
        }

        $tableConfig = new TableConfig(
            columns: $builtColumns,
            filters: $this->filtersList,
            rowActions: array_map(
                fn (ActionInterface|string $a): ActionInterface => is_string($a) ? $this->buildRowAction($a, $rowName) : $a,
                $rowActions,
            ),
            bulkActions: $this->bulkActionsList !== null
                ? array_map(fn (string $a): Action => $this->buildBulkAction($a), $this->bulkActionsList)
                : [],
            options: new TableDisplayOptions(
                perPage: $this->perPage,
                sortColumn: $this->sortColumn,
                sortDirection: $this->sortDirection,
                selectable: $this->bulkActionsList !== null,
                searchable: $searchable,
            ),
        );

        $tableData = array_merge(
            $tableConfig->jsonSerialize(),
            [
                'rows' => $data['rows'] ?? [],
                'pagination' => $pagination instanceof Pagination ? $pagination->jsonSerialize() : $pagination,
                'sort' => $this->currentSort($data['sort'] ?? null, $builtColumns),
            ],
            $this->rowHref !== null ? ['rowHref' => $this->rowHref] : [],
        );

        // The dense_table filter shape: the definitions under `available` and
        // the current values, read by the caller from the block key, under
        // `applied` (UI-004). TableConfig keeps its own list shape.
        if ($this->filtersList !== []) {
            $tableData['filters'] = [
                'available' => array_map(self::denseTableFilter(...), $this->filtersList),
                'applied' => self::appliedFilters(
                    \is_array($data['filters'] ?? null) ? $data['filters'] : [],
                    array_values(array_map(static fn (FilterDefinition $filter): string => $filter->key, $this->filtersList)),
                ),
            ];
        }

        return PageBuilder::page($this->slug . '.index')
            ->title($title)
            ->layout($this->customLayout ?? 'stack')
            ->actions($pageActions)
            ->region('content', [
                new BlockDescriptor(type: 'dense_table', key: self::tableKey($this->slug), data: $tableData),
            ]);
    }

    /**
     * The sort the table renders as active: the request's sort when it names an
     * order of the table and a valid direction, otherwise the default set by
     * sort(). The orders of the table are its sortable columns and the default.
     *
     * @param Column[] $columns
     *
     * @return array{column: string, direction: string}
     */
    private function currentSort(mixed $sort, array $columns): array
    {
        if (is_array($sort)) {
            $column = $sort['column'] ?? null;
            $direction = $sort['direction'] ?? null;

            $orders = [$this->sortColumn];

            foreach ($columns as $declared) {
                if ($declared->sortable) {
                    $orders[] = $declared->key;
                }
            }

            if (is_string($column) && in_array($column, $orders, true) && in_array($direction, ['asc', 'desc'], true)) {
                return ['column' => $column, 'direction' => $direction];
            }
        }

        return ['column' => $this->sortColumn, 'direction' => $this->sortDirection];
    }

    private function buildCreate(array $data): PageBuilder
    {
        $title = $this->actionTitle('create');

        $formData = [
            'action' => '/' . $this->slug,
            'method' => 'post',
            'schema' => $data['schema'] ?? [],
            'values' => $data['values'] ?? [],
            'errors' => ($data['errors'] ?? []) === [] ? (object) [] : $data['errors'],
            'meta' => [
                'multiStep' => false,
                'cancelHref' => '/' . $this->slug,
            ],
        ];

        return PageBuilder::page($this->slug . '.create')
            ->title($title)
            ->layout($this->customLayout ?? 'stack')
            ->region('content', [
                new BlockDescriptor(type: 'form_panel', key: $this->slug . '.form', data: $formData),
            ]);
    }

    private function buildEdit(array $data): PageBuilder
    {
        $id = $data['id'] ?? 0;
        $title = $this->actionTitle('edit');

        $formData = [
            'action' => sprintf('/%s/%s', $this->slug, $id),
            'method' => 'put',
            'schema' => $data['schema'] ?? [],
            'values' => $data['values'] ?? [],
            'errors' => ($data['errors'] ?? []) === [] ? (object) [] : $data['errors'],
            'meta' => [
                'multiStep' => false,
                'cancelHref' => '/' . $this->slug,
            ],
        ];

        return PageBuilder::page($this->slug . '.edit')
            ->title($title)
            ->layout($this->customLayout ?? 'stack')
            ->region('content', [
                new BlockDescriptor(type: 'form_panel', key: $this->slug . '.form', data: $formData),
            ]);
    }

    private function buildShow(array $data): PageBuilder
    {
        $title = $this->actionTitle('show');

        return PageBuilder::page($this->slug . '.show')
            ->title($title)
            ->layout($this->customLayout ?? 'sidebar')
            ->region('main', [
                new BlockDescriptor(type: 'detail_panel', key: $this->slug . '.detail', data: $data['detail'] ?? ['sections' => []]),
            ])
            ->region('aside', [
                new BlockDescriptor(type: 'activity_timeline', key: $this->slug . '.activity', data: $data['activity'] ?? ['groups' => []]),
            ]);
    }

    /**
     * @param string[] $columns
     *
     * @return array<int, array<string, mixed>>
     */
    private function buildColumnDescriptors(array $columns): array
    {
        return array_map(function (string $col): array {
            $descriptor = [
                'key' => $col,
                'label' => ucfirst(str_replace('_', ' ', $col)),
                'sortable' => in_array($col, ['name', 'created_at', 'updated_at', 'status'], true),
            ];

            if (isset($this->columnConfigs[$col])) {
                ($this->columnConfigs[$col])($descriptor);
            }

            return $descriptor;
        }, $columns);
    }

    /**
     * Convert convention column descriptors into typed Column VOs.
     *
     * @param string[] $columns
     *
     * @return Column[]
     */
    private function buildColumns(array $columns): array
    {
        return array_map(
            static fn (array $d): Column => new Column(
                key: $d['key'],
                label: $d['label'] ?? '',
                sortable: $d['sortable'] ?? false,
                searchable: $d['searchable'] ?? false,
                format: $d['format'] ?? ValueFormat::Text,
                formatOptions: $d['formatOptions'] ?? [],
                options: $d['options'] ?? [],
                variant: self::columnVariant($d['key'], $d['variant'] ?? null),
            ),
            $this->buildColumnDescriptors($columns),
        );
    }

    /**
     * Resolve a descriptor `variant` (enum case or wire value) to a ColumnVariant.
     */
    private static function columnVariant(string $column, mixed $variant): ?ColumnVariant
    {
        if ($variant === null || $variant instanceof ColumnVariant) {
            return $variant;
        }

        $resolved = is_string($variant) ? ColumnVariant::tryFrom($variant) : null;

        if (!$resolved instanceof ColumnVariant) {
            throw new InvalidArgumentException(sprintf(
                'Unknown variant for column "%s": %s. Expected a ColumnVariant or one of: %s.',
                $column,
                is_string($variant) ? $variant : get_debug_type($variant),
                implode(', ', array_map(static fn (ColumnVariant $v): string => $v->value, ColumnVariant::cases())),
            ));
        }

        return $resolved;
    }

    /**
     * Derive a typed row Action from a convention name.
     *
     * Conventions: `delete` → DELETE request (+ a confirmation that names the row); `show` → link to
     * the entity; anything else → link to `/{slug}/{id}/{action}`.
     */
    private function buildRowAction(string $action, string $rowName): Action
    {
        $label = ucfirst($action);

        return match ($action) {
            'delete' => new Action(
                id: 'delete',
                label: $label,
                target: ActionTarget::request(sprintf('/%s/{id}', $this->slug), HttpMethod::Delete),
                intent: ActionIntent::Danger,
                confirmation: $this->deleteConfirmation($rowName),
                capability: $this->capability,
            ),
            'show' => new Action(
                id: 'show',
                label: $label,
                target: ActionTarget::link(sprintf('/%s/{id}', $this->slug)),
                capability: $this->capability,
            ),
            default => new Action(
                id: $action,
                label: $label,
                target: ActionTarget::link(sprintf('/%s/{id}/%s', $this->slug, $action)),
                capability: $this->capability,
            ),
        };
    }

    /**
     * Derive a typed bulk Action from a convention name.
     *
     * Bulk actions POST to `/{slug}/bulk/{action}`; `delete` is DANGER + confirmed.
     */
    private function buildBulkAction(string $action): Action
    {
        return new Action(
            id: $action,
            label: ucfirst($action),
            target: ActionTarget::request(sprintf('/%s/bulk/%s', $this->slug, $action)),
            intent: $action === 'delete' ? ActionIntent::Danger : ActionIntent::Secondary,
            confirmation: $action === 'delete'
                ? $this->deleteConfirmation()
                : null,
            capability: $this->capability,
        );
    }
}
