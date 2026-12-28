<div align="center">

# middag-io/ui

**Transport-agnostic PHP contract builders — describe a page once, render it anywhere.**

[Documentation](https://docs.middag.dev) · [What it does](#what-it-does) · [GitHub](https://github.com/middag-io/middag-php-ui)

[![CI](https://github.com/middag-io/middag-php-ui/actions/workflows/ci.yml/badge.svg)](https://github.com/middag-io/middag-php-ui/actions/workflows/ci.yml) [![License: Apache 2.0](https://img.shields.io/badge/License-Apache_2.0-blue.svg)](https://opensource.org/licenses/Apache-2.0) [![PHP](https://img.shields.io/badge/php-%5E8.3-777BB4.svg)](https://www.php.net/) [![PHPStan](https://img.shields.io/badge/PHPStan-level%206-brightgreen.svg)](https://phpstan.org/)

[![Packagist Version](https://img.shields.io/packagist/v/middag-io/ui.svg)](https://packagist.org/packages/middag-io/ui) [![Packagist Downloads](https://img.shields.io/packagist/dt/middag-io/ui.svg)](https://packagist.org/packages/middag-io/ui)

</div>

Transport-agnostic PHP contract builder system for MIDDAG's contract-driven UI. Produces `PageContract` (JSON) consumed by `@middag-io/react` via Inertia or any transport layer.

**Zero external dependencies.** PHP 8.3+ only.

**Open source — Apache-2.0.** The foundation layer of the MIDDAG framework stack (`ui` → `framework` → `moodle` / `wordpress` adapters; `@middag-io/react` on the client). Host-agnostic and transport-agnostic by design: this package knows nothing about Moodle, WordPress, or any transport — it only describes pages.

> [!NOTE]
> **Documentation:** https://docs.middag.dev/framework/explanation/ui/overview — the hub is the reference; this README is a summary.

---

## What It Does

Pages in the MIDDAG stack are described by a `PageContract` — a JSON document declaring shell, page metadata, layout template, regions, and blocks. This library provides the PHP side: builders that produce that document. The React side (`@middag-io/react`) consumes it to render the actual UI.

This means PHP never renders HTML for pages — it declares structure, and React renders.

---

## Features

| Feature | What you get |
|---------|--------------|
| **Transport-agnostic contracts** | Builders produce `JsonSerializable` → `PageContract` (JSON). No Inertia/transport dependency; works with any wire. |
| **Zero dependencies** | PHP `^8.3` only. Consumers inherit no transitive packages. |
| **Host-agnostic** | No Moodle / WordPress / `mform` / capability coupling. Host-specifics live in the adapter, never here. `tests/Architecture/HostVocabularyTest.php` scans `src/` and `schema/`, comments included, for host vocabulary. |
| **3 levels of composition** | Convention (`CrudBuilder`) → convention + overrides → free composition (`PageBuilder`). |
| **CRUD convention builder** | `index`/`create`/`edit`/`show` pages from an entity class: i18n titles, filters, search, per-action `capability` gating. |
| **Block types** | `denseTable`, `formPanel`, `detailPanel`, `metricCard`, `emptyState`, `statusStrip`, `activityTimeline`, `markdownPanel`, `cardGrid`, `actionGrid`, `linkList`, `chart`, `tabs` — via `BlockBuilder` or the fluent `RegionBuilder`. |
| **Typed value objects** | `final readonly` + `JsonSerializable`. camelCase wire keys, omit-empty payloads, immutable witters. |
| **Partial fragments** | Server-push slices: `Fragment`, `RegionUpdate`, `ActionResult` (push + pull). Provisional: `@internal` until a first-party client reads them. |
| **Navigation tree** | 3-level `NavigationNode` (group / section / item), capability-filtered, drill-down, collapsible and badge are data hints a client shell may honour (a shell that does not implement them renders the tree flat), delivered as a `NavigationTree` (`tree`, `activeKey`, `footer`). |
| **Shared props** | `SharedProps` describes the props shared with every page (`auth`, `theme`, `flash`, `errors`, `csrfToken`, `locale`, `scope`, `navigation`), published as `schema/shared-props.json`. |
| **Form system** | Contracts + VOs (`FieldDefinition`, `Condition`, `FormState`, `Section`, `Group`). Renderers live in adapters. |
| **i18n intents** | `Translatable` `{key, domain, params}`. The library never resolves translations — the client does. |
| **Quality gates** | CI runs the test suite, PHPStan level 6, php-cs-fixer and Rector (dry run) on every pull request. No coverage threshold is enforced. |

---

## Three Levels of Composition

### Level 1 — Convention (CrudBuilder)

Full CRUD pages from an entity class name:

```php
// index page with default columns, actions, pagination
$contract = PageBuilder::crud(Invoice::class)->build('index', [
    'rows' => $invoices,
    'pagination' => ['page' => 1, 'perPage' => 25, 'total' => 100, 'lastPage' => 4],
]);
```

### Level 2 — Convention + Overrides (CrudBuilder)

Customize columns, actions, layout without leaving the convention:

```php
$contract = CrudBuilder::for(Invoice::class, slug: 'invoices')
    ->without('show')
    ->columns(['number', 'status', 'amount', 'due_date'])
    ->column('status', fn (array &$col) => $col['variant'] = 'badge')
    ->filters([new FilterDefinition(key: 'status', label: 'Status')])
    ->searchable()                        // or mark a column searchable in its configurator
    ->sort('due_date', 'asc')
    ->perPage(50)
    ->i18n(domain: 'local_app')          // titles as i18n intent; falls back to literal nouns
    ->label('Invoice', 'Invoices')        // or override the noun explicitly
    ->build('index', [
        'rows' => $invoices,
        // The applied filters, read from the table's block key (UI-004).
        'filters' => $request->query->all(CrudBuilder::tableKey('invoices'))['filter'] ?? [],
    ]);
```

A CRUD filter is `select` or `date_range`, with a string label; `filters()` refuses any other type. The index table carries the filters as `{available, applied}`; an applied value that is not a known key with a string or a list of strings is dropped. A `select` applies one string, a `multiselect` a list of strings, and a `date_range` a positional `[from, to]` pair of calendar days (`YYYY-MM-DD`), with an empty string for an end the user left open; position is what names the end, so an open end is sent empty rather than dropped.

Row actions take convention names or ready actions with any target, and
`page()` hands over the underlying `PageBuilder` for anything the convention
does not cover (shell, subtitle, extra regions, the editable panel). Use
`toProps()` instead of `build()` when the page declares settings that travel
next to the contract, such as the editable panel:

```php
$props = CrudBuilder::for(Agent::class, slug: 'agents')
    ->columns(['name', 'role', 'workload'])
    ->column('role', fn (array &$col) => $col['variant'] = ColumnVariant::Badge)
    ->rowActions([new Action(id: 'edit', label: 'Edit', target: ActionTarget::panel()), 'delete'])
    ->rowHref('/agents/{id}')
    ->page(fn (PageBuilder $page) => $page
        ->layout('dashboard')                 // renders the `metrics` region above `content`
        ->subtitle('Who answers tickets')
        ->region('metrics', fn (RegionBuilder $r) => $r->metricCard('agents', 12, 'Agents'))
        ->editablePanel('/agents/{id}/panel'))
    ->toProps('index', ['rows' => $agents]);   // ['contract' => PageContract, 'editablePanel' => ...]
```

The class basename is treated as a **singular** noun. The library never
fabricates a plural: the slug defaults to the singular, and `for(class, slug:)`
overrides it for a plural URL. Titles resolve via `->label()` (explicit) →
`<key>_plural` i18n convention → singular fallback; create/edit verbs are
emitted as `crud_create`/`crud_edit` intents in a shared UI domain, and so is
the question before a delete (`crud_delete`, `crud_delete_message`,
`crud_delete_selected`).

### Shells

A shell is the application frame around the page. `PageBuilder` defaults to `product`, the default application frame every client registers, so a page that never calls `shell()` gets it. Call `shell()` to pick another frame, such as `immersive`.

### Layouts

A layout is a `template` plus named regions. The client renders four templates: `stack` (the default), `sidebar` (regions `main` and `aside`), `dashboard` (a `metrics` region above `content`) and `wizard`. Every builder in this library emits one of them.

### Level 3 — Free Composition (PageBuilder)

Full control over every block and region:

```php
$contract = PageBuilder::page('invoices.show')
    ->title('Invoice #1234')
    ->subtitle('Due Jan 31')
    ->shell('product')
    ->layout('sidebar')
    ->breadcrumbs(fn ($bc) => $bc->item('Invoices', '/invoices')->current('#1234'))
    ->actions([
        PageBuilder::action('pay', 'Mark Paid', ActionTarget::request('/invoices/1234/pay'), ActionIntent::Primary),
    ])
    ->region('main', [
        BlockBuilder::detailPanel('invoice.detail', $sections),
    ])
    ->region('aside', [
        BlockBuilder::activityTimeline('invoice.activity', $groups),
    ])
    ->build();
```

`entities()` (on `PageBuilder` and on `CrudBuilder`) maps an entity type to a route pattern, where `{id}` stands for the entity id and blocks resolve their entity refs against it. The keys must be strings, and a pattern with a `javascript:`, `data:` or `vbscript:` scheme is refused:

```php
PageBuilder::page('orders.show')
    ->entities(['user' => '/users/{id}', 'order' => '/orders/{id}'])
    ->build();   // {..., entities: {user: '/users/{id}', order: '/orders/{id}'}}
```

---

## Page Props

A page response carries the contract plus the page-level settings that travel next to it: `contract`, `overlay`, `help`, `inspector` and `editablePanel`. `toProps()` builds them, and `schema/page-props.json` publishes their shape (root `PageProps`). The open-source client renders `overlay`, and its `BasicShell` mounts the editable panel from this prop when the page carries one. An `ActionTarget::panel()` that carries its own `endpoint` replaces this descriptor for that opening, so a page whose panel actions carry their URLs needs no `editablePanel` at all. The record such an action opens is its own `entity`, then the identity of the surface that drew it (a table row, a card), and otherwise none: a panel with no record is a fixed resource, such as a create form, and its URLs must not carry `{id}`. `help` and `inspector` are the open layer that carries data to a commercial client (both also travel inside the contract). The root is open, so a host can merge its own props into the same object.

```php
return $this->inertia('Page', PageBuilder::page('orders.create')
    ->title('New Order')
    ->overlay()
    ->help('Creating an order', 'Fill in the details below.')
    ->inspector('/api/products/{id}')
    ->toProps());
// toProps() returns: ['contract' => ..., 'overlay' => true, 'help' => [...], 'inspector' => ...]
```

---

## Partial Fragments (server push)

> **Provisional.** `Fragment`, `RegionUpdate`, `ActionResult`, `FragmentKind` and `RegionUpdateMode` are `@internal` and outside the support promise until a first-party client reads them. The schema keeps publishing their shapes, marked as provisional. See "Provisional wire shapes" in [`API-STABILITY.md`](API-STABILITY.md#provisional-wire-shapes).

A page can be served two ways, and both share one envelope contract (`ContractEnvelopeInterface`, carrying the same `version`):

1. **Full page in PHP** — `PageContract` declares the whole page (shell, layout, regions, blocks). The default.
2. **Page owned by the client, partial props from PHP** — when React owns the layout, the server returns a `Fragment`: one ready, self-describing slice of the contract (a block, a table, a region update, notifications) plus its routing `kind`. A fragment is a node of the contract with its own header, not a smaller page.

```php
use Middag\Ui\Region\Fragment;
use Middag\Ui\Region\RegionUpdate;

// after a filter/paginate, swap a region's content without reloading the page
$fragment = Fragment::region(RegionUpdate::replace('orders', $block1, $block2));
// {version: '2', kind: 'region', payload: {region: 'orders', mode: 'replace', blocks: [...]}}
```

`RegionUpdate` modes: `replace` / `append` / `prepend` / `remove` (by key) / `update` (match by key).

Mutations return an `ActionResult`, which carries both update strategies — push and pull:

```php
use Middag\Ui\Action\ActionResult;

return new ActionResult(
    fragments: [Fragment::table($tableConfig)],   // push: server already built the fresh piece
    refreshBlocks: ['sidebar'],                    // pull: client re-fetches these keys itself
);
```

---

## Block Types

Static factories in `BlockBuilder::`:

| Method                                                                   | React Component        |
|--------------------------------------------------------------------------|------------------------|
| `BlockBuilder::denseTable($key, $columns, $rows)`                        | Dense data grid        |
| `BlockBuilder::formPanel($key, $action, $method, $schema, $values)`      | Form panel             |
| `BlockBuilder::detailPanel($key, $sections)`                             | Read-only detail view  |
| `BlockBuilder::metricCard($key, $value, $label, $delta, $icon, $href)`   | KPI card               |
| `BlockBuilder::emptyState($key, $variant, $description, $cta, $icon, $ctaHref)` | Empty state            |
| `BlockBuilder::statusStrip($key, $items, $tone)`                         | Status bar             |
| `BlockBuilder::activityTimeline($key, $groups, $hasMore, $loadMoreHref)` | Activity feed          |
| `BlockBuilder::markdownPanel($key, $content, $maxHeight)`                | Markdown body          |
| `BlockBuilder::cardGrid($key, $columns, $rows, $variant)`                | Card grid              |
| `BlockBuilder::actionGrid($key, $items, $flash)`                         | Action card grid       |
| `BlockBuilder::linkList($key, $items)`                                   | Link list              |
| `BlockBuilder::chart($key, $type, ChartSeries[], ...)`                   | Chart (ChartType enum) |
| `BlockBuilder::tabs($key, Tab[])`                                        | Tabs container         |

Every factory also takes an optional trailing `title:`, the block heading (a string or a `Translatable`), for example `BlockBuilder::denseTable('orders', $columns, $rows, title: 'Orders')`.

Or via `RegionBuilder` fluent API inside a `->region()` closure. Each method
mirrors its `BlockBuilder` factory one-to-one, so the same block type produces
an identical descriptor whichever entry point you use:

```php
->region('content', function ($r) {
    $r->metricCard('revenue', 42000, 'Revenue', delta: '+8%')
      ->denseTable('orders', [['key' => 'id', 'label' => 'Order'], ['key' => 'total', 'label' => 'Total']], $rows)
      ->emptyState('no_results', variant: 'no_results');
})
```

---

## Navigation

`NavigationNode` is the `@api` value object for nav tree entries. It serializes to the `NavigationNode` shape of the published schema, which a client's navigation component reads from the `navigation` shared prop. Its `key` has one to three dot-separated segments: one for a group, two for a section, three for an item.

```php
$node = new NavigationNode(
    key: 'audience.segments.index',
    label: 'Segments',
    icon: 'users',
    href: '/segments',
    active: true,
    weight: 10,
);
```

`NavigationNode` also takes the optional `entityType` (an open string the client interprets), `badgeEmphasis` (an `Emphasis`: `subtle` or `strong`), `tone` (a `Tone`: `neutral`, `info`, `success`, `warning` or `danger`) and `target` (an HTML link target such as `_blank`), each omitted when unset. `Emphasis` and `Tone` are open vocabularies: a client shows an unknown value as `subtle` or `neutral`, and a colour outside them comes from the theme, never from a free string. The constructor rejects an `href` with a `javascript:`, `data:` or `vbscript:` scheme.

Hosts build nodes through their implementation of `NavigationRegistryInterface`. Labels are a string or a `Translatable`, stored as given; the client resolves a `Translatable`. `entityType`, `badgeEmphasis` and `tone` work on every level; `target` and `href` are for items. An item has either a route or an external `href` (an absolute `http://` or `https://` URL), never both:

```php
use Middag\Ui\Shared\Enum\Tone;
use Middag\Ui\Shared\ValueObject\Translatable;

$registry->group('audience', Translatable::of('nav.audience', 'app'), icon: 'users', tone: Tone::Info)
    ->section('audience.segments', 'Segments')
    ->item('audience.segments.index', 'All segments', 'segments.index')
    ->item('audience.segments.docs', 'Docs', null, href: 'https://docs.example', target: '_blank');
```

`NavigationRegistryInterface::build()` returns a `NavigationTree`. It always serializes three keys: `tree` (the main node list), `activeKey` (the dot-notation key of the active node, `''` when none is active) and `footer` (the secondary node list).

```php
use Middag\Ui\Navigation\NavigationTree;

$navigation = new NavigationTree(tree: [$node], activeKey: 'audience.segments.index');
// {tree: [...], activeKey: 'audience.segments.index', footer: []}
```

---

## Shared Props

`SharedProps` describes the props shared with every page, next to the page contract. `schema/shared-props.json` publishes it, with the same `x-contract-version` as the page and fragment bundles. Every slot is optional and a `null` slot is omitted from the wire; `scope` is always emitted. The root is open, so hosts and products can add their own keys; the typed slots stay strict.

| Slot | Type | Wire shape |
|------|------|------------|
| `auth` | `SharedAuth` | Flat: `id` (string), `name`, optional `email`, `avatarUrl`, `roles`; `capabilities` (`list<string>`, always emitted); optional `logoutUrl`. |
| `theme` | `SharedTheme` | Optional `appearance` (`ThemeMode`) and a `strings` map, `{}` when empty. |
| `flash` | `FlashMessages` | A non-empty list of strings per level, the shape a session flash bag returns; the only levels are `success`, `error`, `info`, `warning`. A bare string is not a valid level. Blank items and levels left empty are dropped; `fromArray()` also drops other keys and non-string items. `{}` when empty. |
| `errors` | `FormErrors` or `FormErrorBags` | With the `X-Inertia-Error-Bag` header, bag name to a `FormErrors` map; otherwise field name to a message, a structured message or a list of either (`string \| FieldMessage \| (string\|FieldMessage)[]`); `_` is form-level. `{}` when empty. |
| `csrfToken` | string | |
| `locale` | string | |
| `scope` | object | Open object, `{}` when empty. |
| `navigation` | `NavigationTree` | See [Navigation](#navigation). |

```php
use Middag\Ui\Shared\ValueObject\FlashMessages;
use Middag\Ui\Shared\ValueObject\Identity;
use Middag\Ui\Shared\ValueObject\SharedAuth;
use Middag\Ui\Shared\ValueObject\SharedProps;

$shared = new SharedProps(
    auth: new SharedAuth(new Identity(id: '42', name: 'Ada'), capabilities: ['orders.view']),
    flash: new FlashMessages(success: ['Saved.']),
    navigation: $navigation,
);
// {auth: {id: '42', name: 'Ada', capabilities: ['orders.view']}, flash: {success: ['Saved.']}, scope: {}, navigation: {...}}
```

`ui` defines these shapes only; filling them is the host adapter's job. Identity, capabilities, theme and locale travel in the shared props.

---

## Form System

This library provides contracts and value objects only — renderers live in `middag-io/framework` (Inertia) and the host adapters.

### Contracts

| Interface                | Role                                                             |
|--------------------------|------------------------------------------------------------------|
| `FormInterface`          | `schema()` → `hydrate()` → `validate()` → `validated()`          |
| `FieldInterface`         | `toDefinition(): FieldDefinition` — produces the boundary object |
| `FormRendererInterface`  | `target(): RenderTarget` + `render(Form): RendererOutput`        |
| `LayoutElementInterface` | `id()` + `children()` — Section and Group implement this         |

### Value Objects

| Class             | Notes                                                                                                                               |
|-------------------|-------------------------------------------------------------------------------------------------------------------------------------|
| `FieldDefinition` | Immutable boundary object between DSL and renderers. No `JsonSerializable` — renderers map manually.                                |
| `Condition`       | `field + operator (ConditionOperator enum) + value + kind`. Kinds: `visibleWhen`, `hiddenWhen`, `requiredWhen`, `disabledWhen`. |
| `FormState`       | Immutable readonly VO. `withValues()` / `withErrors()` return a new instance. Carries `values`, `errors`, `submitted`.              |
| `RendererOutput`  | Static factories `::html()` and `::props()` for the two render targets. `html()` carries a body a renderer downstream produced, as opaque data; no ui contract produces markup.                                                             |
| `FileValue`       | A file field value: `url` plus optional `name`, `size`, `type`, `id` and `uploadToken`, an opaque string the host adapter maps to its pending-upload storage. |
| `DateRangeValue`  | A `date_range` field value: `period` and `operator`, the two calendar days `startDate` and `endDate` (`YYYY-MM-DD`, never an instant), and `year`, `month`, `quarter`, `halfYear`, `rangeStart` and `rangeEnd` for the units that use them. Every key optional; an absent part is an omitted key, never `null` or `''`. It is not the shape of a `date_range` **filter**, which is a positional `[from, to]` pair. |

### Layout Primitives

```php
$section = Section::of('personal')
    ->label(Translatable::of('personal_info_section', 'forms')) // or a literal string
    ->fields($nameField, $emailField, Group::of('phone')->fields($countryCode, $number));
```

`Section::label()` takes a `string|Translatable` like every other label in the
contract; `labelData()` serializes it via `Label` (a `{key, domain}` payload for
an intent, a raw string for a literal).

### Field Types (FieldType enum)

A backed enum of field types (`Text`, `Textarea`, `Select`, `Date`,
`Richtext`, `Time`, `Autocomplete`, `Tags`, …; a new case ships in a MINOR release) — see `src/Shared/Enum/FieldType.php`
for the full catalogue.

Contract rules that apply to every form, spelled out in [`API-STABILITY.md`](API-STABILITY.md#form-field-rules): a `pattern` is a regular expression without delimiters or flags; `FormInterface::validated()` returns only the keys the schema declares; an optional empty field is sent as `null` or omitted, never as `''`; the value of a `date_range` field is a `DateRangeValue`, whose dates are calendar days; `FieldConstraints` are hints for the client, and the server validates.

Adding a type requires a new field class, matching renderer-side mappers, and the client component — most of which live downstream.

---

## Table Builder

Fluent API for producing a `TableConfig`, a table description with its filters as a plain list (`CrudBuilder` writes the `dense_table` filter shape `{available, applied}` from it):

```php
$config = TableBuilder::make()
    ->column('name', 'Name', ['sortable' => true, 'searchable' => true])
    ->column('amount', 'Amount', ['sortable' => true, 'format' => ValueFormat::Currency, 'formatOptions' => ['currency' => 'BRL']])
    ->filter('status', 'Status', FilterType::Select, [
        ['value' => 'active', 'label' => 'Active'],
        ['value' => 'inactive', 'label' => 'Inactive'],
    ])
    ->rowAction(PageBuilder::action('edit', 'Edit', ActionTarget::link('/invoices/{id}/edit')))
    ->bulkAction(PageBuilder::action('delete', 'Delete', ActionTarget::request('/invoices/bulk/delete'), ActionIntent::Danger))
    ->options(new TableDisplayOptions(perPage: 25, sortColumn: 'name', selectable: true))
    ->build();
```

---

## Security and Symfony

The library escapes nothing and validates nothing: a field that carries formatted text says so, and whoever draws it sanitizes it. Escaping on screen belongs to the client and the host templates. Every URL field of the contract refuses `javascript:`, `data:` and `vbscript:`; when such an address comes from a record, the text stays and the address leaves the wire. What is and is not promised, with the test behind each guarantee, is in [`API-STABILITY.md`](API-STABILITY.md#security). The library uses no Symfony component; where a shape differs from what a Symfony reader expects, [`API-STABILITY.md`](API-STABILITY.md#relation-to-symfony) lists it.

---

## Installation

Requires PHP `^8.3`. Install via Composer:

```bash
composer require middag-io/ui
```

---

## Development

```bash
composer install
composer test           # PHPUnit
composer check          # style + rector + stan + schema drift
composer fix            # style + rector (apply)
composer lint:php83     # parse every file (incl. tooling configs) on real PHP 8.3 (Docker)
```

The dev toolchain may run a newer PHP than the supported floor (`^8.3`). Newer
syntax such as `new X()->method()` parses on 8.4 but is a fatal error on 8.3, so
`composer check` alone will not catch it. Two guards keep the floor honest:
`composer lint:php83` runs `php -l` under a real PHP 8.3 interpreter over the
source, tests, and the `.php-cs-fixer.dist.php` / `.php-rector.php` configs; and
the static checks of the CI run on PHP 8.3, the floor. PHPStan targets the
floor (`phpVersion: 80300`); it does not catch syntax-level issues, which is
the lint's job. A second PHPStan pass targets the ceiling (`phpVersion: 80600`,
`composer check:stan:ceiling`) and runs in the PHP 8.6 CI job. CI runs the tests
on PHP 8.3 to 8.6, and a `highest` job resolves the highest dependency versions
on 8.4, 8.5 and 8.6 without the platform pin.

Git hooks configured automatically via `post-install-cmd`. `commit-msg` enforces Conventional Commits.

```
type(scope): description

Types: feat, fix, chore, docs, style, refactor, perf, test, build, ci, revert
```

Releases managed by [release-please](https://github.com/googleapis/release-please).

---

## Versioning

Support starts at `2.0.0`. The open-source `middag-php-*` libraries form one version family that shares only the MAJOR: MINOR and PATCH releases are per library, a patch carries fixes only and a minor never breaks. Require `middag-io/ui` with `^2.0`, or with the MINOR whose features you use. The PHP API and the wire JSON follow the same rules; the wire evolution and enum policy are in [`API-STABILITY.md`](API-STABILITY.md#the-wire-contract). Enum values follow the policy annotated in the schema (`x-enum-policy`: `open` or `control`). `@middag-io/ui-contracts` and `@middag-io/react` version on their own line, and each MINOR that changes `schema/` names the mirror version that carries it. Support covers the `@api` surface only. Rules: https://docs.middag.dev/libraries/reference/versioning-and-compatibility. Details: [`API-STABILITY.md`](API-STABILITY.md) and [`CONTRIBUTING.md`](CONTRIBUTING.md) §Versioning.

---

## Compatibility gates

The schema compat gate compares `schema/*.json` with the latest published tag, read from the git tags (no version is fixed in the repository). A break that a release candidate accepts on purpose is a narrow exception keyed to the base tag in `.github/schema-compat-exceptions.json`; an exception that matches no break, or that names a tag other than the current base, fails the gate. The BC report (the `bc-check` of `php-library-check`) compares the `@api` signatures with the same latest tag; it is in report mode while that tag is a pre-release. Details: [`CONTRIBUTING.md`](CONTRIBUTING.md#pull-request-gates).

---

## Help and status

- **Status:** support starts at 2.0.0. See https://docs.middag.dev/libraries/reference/versioning-and-compatibility
- **Questions and bugs:** https://github.com/middag-io/middag-php-ui/issues
- **Changes:** see [`CHANGELOG.md`](CHANGELOG.md).
- **Security reports:** see [`SECURITY.md`](SECURITY.md) (do not open a public issue).

## Maintenance

These libraries are maintained by MIDDAG for its own products. External issues and pull requests are handled on a best-effort basis. Security reports follow [`SECURITY.md`](SECURITY.md) (contact security@middag.io). For open-source questions and contributions, write to opensource@middag.io; for services around these libraries, write to services@middag.io. The family versioning policy is at https://docs.middag.dev/libraries/reference/versioning-and-compatibility/

## License

Licensed under the Apache License, Version 2.0. See [`LICENSE`](LICENSE) and [`NOTICE`](NOTICE).

```
Copyright 2026 MIDDAG

Licensed under the Apache License, Version 2.0 (the "License");
you may not use this file except in compliance with the License.
You may obtain a copy of the License at

    http://www.apache.org/licenses/LICENSE-2.0
```

## Contributing

See [`CONTRIBUTING.md`](CONTRIBUTING.md).
