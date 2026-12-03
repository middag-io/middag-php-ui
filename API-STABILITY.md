# API Stability

This document defines what is public and supported in `middag-io/ui` from
`2.0.0`, so downstream packages — `middag-io/framework` (which implements the
`Form` render seam), the OSS adapters (`middag-io/moodle`,
`middag-io/wordpress`), the `@middag-io/react` client that consumes the wire
JSON, and any proprietary consumer built on top — can depend on the contract
builders without guessing.

The support rules of the whole library family (lifecycle, what each release
may carry, the compatibility matrix) are summarized here and in
<https://docs.middag.dev/libraries/reference/versioning-and-compatibility>.
This file lists the public surface of `middag-io/ui`.

`middag-io/ui` is the **foundation layer** of the MIDDAG stack (`ui` →
`framework` → the Moodle/WordPress adapters). It has **zero external
dependencies** and knows nothing about any host or transport: it only describes
pages as a `PageContract` (JSON).

## Lifecycle

- **`2.0.0` is the first supported release.** Support starts there.
- **The `1.x` line is pre-stable and unsupported.** It carries no compatibility
  promise, no deprecation cycle, no backports and no security fixes.
- **The cut to `2.0.0` is clean.** There is no upgrade path from `1.x`; the
  `CHANGELOG` continues across the cut.

## Stability levels

Every type carries a class-level annotation that states its stability:

| Annotation | Meaning |
|---|---|
| `@api` | **Public, supported surface.** You may implement, extend, type-hint, instantiate and catch these. Changes follow [Versioning](#versioning-from-200): a patch carries fixes only, a minor is additive, and a break ships only in a MAJOR, following [Deprecation](#deprecation). What you may do with each kind of type is narrower in two places: the builders and their interfaces are a call surface, where a MINOR may add a method or an optional parameter (see [Builders are a call surface](#builders-are-a-call-surface)), and value objects are `final` while `@api` interfaces without methods are type markers (see [Value objects](#value-objects)). |
| `@internal` | **Implementation detail.** Outside the support promise. May change or be removed in any release, including patches. Do not depend on these from outside the package. |

Support covers the `@api` surface only. Anything untagged, or tagged
`@internal`, is outside the promise. Every type in `src/` carries exactly one
of the two tags.

Parameter names of `@api` methods are part of the contract: callers may pass named arguments, so renaming a parameter is a breaking change.

`NavigationRegistryInterface` is an implementable contract that follows the rule of [Builders are a call surface](#builders-are-a-call-surface): a MINOR may add a method, or an optional parameter to an existing method, and implementations must add it to keep up. Removing or renaming a method or parameter, reordering parameters or making one required is a MAJOR change. A node key has one to three dot-separated segments: one for a group (`group()`), two for a section (`section()`) and three for an item (`item()`). Registration methods take `string|Translatable` labels and the optional `entityType`, `badgeEmphasis` (`?Emphasis`), `tone` (`?Tone`) (all levels) and `target`, `href` (items) that `NavigationNode` carries. Labels are never translated by the registry; a `Translatable` reaches the client as `{key, domain, params?}`. An item has either a route or an external `href`, never both, and `href` takes no `routeParams`; `href` must be an absolute URL starting with lowercase `http://` or `https://`. Implementations must use the interface's parameter names, so named arguments work against any implementation.

## The public surface

The public surface is the set of `@api`-annotated types: the interfaces under
each concern's `Contract/` sub-namespace (`Page/Contract/`, `Form/Contract/`,
`Table/Contract/`, `Block/Contract/`, `Region/Contract/`, `Action/Contract/`,
`Navigation/Contract/`, `Inspector/Contract/`, `Envelope/Contract/`,
`EditablePanel/Contract/`), the concern builders and their value objects
(including `Condition\Condition` and `EditablePanel\EditablePanelDescriptor`), and the cross-cutting types under
`Shared/`, except the two `Shared/Concerns/` traits.

`Shared/Concerns/AssertsStringList` and everything under `Schema/` (the JSON
Schema registry) are `@internal`: they support schema export inside the
package and are not part of the public surface. So is the `Shared/Concerns/ProvidesJsonSchema`
trait as a type, but the method it provides is not: see below.

The partial-update types (`Region\Fragment`, `Region\RegionUpdate`, `Action\ActionResult`, `Shared\Enum\FragmentKind` and `Shared\Enum\RegionUpdateMode`) are `@internal` too: see [Provisional wire shapes](#provisional-wire-shapes).

Two interfaces under `Contract/` are `@internal` as well:
`Page\Contract\PageMetaInterface` and `Block\Contract\LayoutDescriptorInterface`.
No signature of the library takes them, so type-hint the concrete `Page\PageMeta`
and `Block\LayoutDescriptor` instead.

### `jsonSchema()` is public API

Every `@api` type that is part of the wire contract has a public static `jsonSchema()` method, defined on the type or provided by the `ProvidesJsonSchema` trait, and the method carries its own `@api` tag. It returns the same array as the `$def` of that type published in `schema/*.json`, and it is covered by SemVer: a change to what it returns follows the rules of [The wire contract](#the-wire-contract). Callers may use it to validate payloads or to build their own schema bundle. The registry that bundles these definitions (`Schema\SchemaRegistry`) stays `@internal`. A test checks that `jsonSchema()` carries the method-level tag on every `@api` type that has one.

### Builders are a call surface

Every builder is `@api` for calling: `Page\PageBuilder`, `Table\CrudBuilder`, `Table\TableBuilder`, `Navigation\BreadcrumbListBuilder`, `Block\BlockBuilder` and `Region\RegionBuilder`, and the builder interfaces `Page\Contract\PageBuilderInterface`, `Table\Contract\CrudBuilderInterface`, `Navigation\Contract\BreadcrumbListBuilderInterface` and `Region\Contract\RegionBuilderInterface`. Type-hint them, instantiate or start them through their factories, and call their methods. Implementing or extending them is not covered. From `2.0.0`, adding a method, or adding an optional parameter to an existing method, is a MINOR change for all of these types. If your code implements one of the builder interfaces, a MINOR may break it. Removing a method or parameter, renaming one, reordering parameters or making one required is still a MAJOR change. Named arguments are part of the call surface, so parameter names follow the same rule.

Each builder interface has every public non-static method of its class, with the same parameter names, order, types and defaults. A test checks this for each pair, so a method added to a builder reaches its interface in the same release.

You may extend a builder class only without declaring or overriding members; a subclass that declares a method may fail to load after a MINOR that adds or extends a method of the same name. The builder classes stay non-final so that empty pass-through subclasses keep working.

### Value objects

Value objects are `final`: construct them and read them, do not extend them. The descriptors (`Page\PageContract`, `Block\BlockDescriptor`, `Block\LayoutDescriptor`, `Navigation\Breadcrumb`, `Navigation\NavigationNode`, `Table\Column`, `Table\TableConfig`, `Inspector\InspectorDescriptor`, `EditablePanel\EditablePanelDescriptor`) follow the same rule.

`Page\PageMeta` is the exception: it stays open (`readonly class`, not `final`) so a product can carry extra page-header keys in the same envelope. A subclass only adds keys and calls `parent::jsonSerialize()`; it never removes or changes a key the parent emits. The published `PageMeta` `$def` accepts those additional keys, while the keys it types stay strict.

The `*Interface` types that declare no methods of their own (`PageContractInterface`, `BlockDescriptorInterface`, `BreadcrumbInterface`, `InspectorDescriptorInterface`, `EditablePanelDescriptorInterface`, `FormSchemaNodeInterface`) are type markers for what the library produces and consumes: type-hint them, but implementing them in your own classes is not covered. There are two exceptions:

- `Action\Contract\ActionInterface` is implementable. A host may provide its own action class, for example one that wraps `Action\Action`. Its `jsonSerialize()` must return a payload valid against the `Action` shape of the published schema.
- `Page\Contract\PageInterface` is implemented through `Page\AbstractPage`: a page extends `AbstractPage`, which stays open.

## The wire contract

Beyond the PHP surface, `middag-io/ui` has a second, stronger compatibility
contract: the **`PageContract` wire JSON** emitted for `@middag-io/react`. The
JSON shape is the real integration boundary with the client. A PHP-level rename
that leaves the emitted JSON unchanged is not a wire break; a change to the JSON
shape is, and follows the same rules as a break of the `@api` surface.

The wire contract has three root bundles under `schema/`: `page-contract.json` (the `PageContract` envelope), `page-props.json` (the page props, see [Page props](#page-props)) and `shared-props.json`, whose root is `SharedProps`, the props shared with every page. Its slots are `auth`, `theme`, `flash`, `errors`, `csrf_token`, `locale`, `scope` and `navigation`. The root is open (`additionalProperties: true`), so hosts and products can add their own keys such as `middag.*`; the typed slots stay strict. A third bundle, `fragment.json` (the `Fragment` envelope), is provisional: see [Provisional wire shapes](#provisional-wire-shapes). All bundles carry the same `$defs` and the same `x-contract-version`. The `$id` of each bundle carries the MAJOR version in its path, `https://ui-docs.middag.io/schemas/ui/<MAJOR>/<file>.json` (for 2.x, `https://ui-docs.middag.io/schemas/ui/2/page-contract.json`), so a MAJOR never reuses the URL of an earlier one.

The shared props types are `@api`: `Shared\ValueObject\SharedProps`, `SharedAuth`, `SharedTheme` and `FlashMessages`, and `Navigation\NavigationTree` (the return type of `NavigationRegistryInterface::build()`). Identity, capabilities, theme and locale travel in the shared props only.

The `errors` slot carries the validation errors of the current request: a `FormErrors` map or, when the request carried the `X-Inertia-Error-Bag` header, a `FormErrorBags` map of bag name to `FormErrors`. The schema accepts either (`anyOf`), and this shape is frozen for 2.x. The two shapes can overlap on the wire (an empty object, or a bag whose fields are named like a `FieldMessage`), so the wire does not say which one it is: a client that sent `X-Inertia-Error-Bag` reads `errors[bag]`, and every other client reads the map as flat. On the PHP side the type (`FormErrors|FormErrorBags`) is unambiguous.

Each value in a `FormErrors` map is a `FieldError`: one message, a list of messages or structured messages, or one structured message. The structured message is `Form\FieldMessage` (`@api`), serialized as `{message, key, domain, params?}`: the server-resolved `message` is the fallback, and `key`, `domain` and `params` let the client translate it. `params` is omitted when empty. A structured message given as its array form (for example rebuilt from the session) is serialized through `FieldMessage` too, so the same rules apply to it. `FormErrors::jsonSerialize()` and `FormErrorBags::jsonSerialize()` return `stdClass`, so a map always encodes as a JSON object, even with numeric field names.

Adding an optional key or a new `$def` is additive and ships in a MINOR; clients ignore keys they do not know. Whether a new value of an enum or discriminator (`kind`, `type`) is a MINOR or a MAJOR depends on its group in [Enum evolution on the wire](#enum-evolution-on-the-wire): a new value of an open vocabulary, such as a custom block `type`, is a MINOR; a new value of a closed control enum or discriminator, such as `ActionTarget.kind`, is a MAJOR. Removing or renaming a key, removing an enum value, changing a type or making a key required is a breaking change: it ships in a MAJOR and raises `ContractEnvelopeInterface::VERSION` and `x-contract-version`. `@middag-io/ui-contracts` mirrors `schema/`, ships the TypeScript types and zod schemas generated from it, and versions on its own line.

### Consumer tolerance rules

The schema in `schema/` describes what a producer of that contract version
emits. Most objects declare `additionalProperties: false` and the enums list
today's values, so a strict validator that rejects anything the schema does not
list would reject a valid later MINOR payload. A consumer of the wire contract
therefore reads it tolerantly, and every MINOR rule above relies on that:

- **Unknown keys.** Ignore a key you do not know, on every object. `BlockDescriptor.meta` and the other open objects carry arbitrary keys by design.
- **New optional fields.** A MINOR may add an optional field. Never require the absence of a field, and treat a missing optional field as its default.
- **New values of an open enum.** Group (a) of [Enum evolution on the wire](#enum-evolution-on-the-wire): fall back to the safe default (a plain button, a text cell, a neutral color) or render the block as unsupported. Do not fail the page.
- **New values of a closed enum or discriminator.** Group (b) changes only in a MAJOR, together with the wire `version`, so a consumer may treat an unknown value there as a contract mismatch.
- **New `$defs`.** Ignore a definition you do not reference.
- **Provisional definitions.** The shapes in [Provisional wire shapes](#provisional-wire-shapes) are outside the promise: do not depend on them, and expect them to change in any release.
- **The wire `version`.** It is the version of the wire contract (`"2"`), independent of the package MAJOR and MINOR. Reject a `version` you do not support; do not reject a payload for a MINOR change inside it.

If you validate against the published schema, treat a failure on an unknown key
or an unknown value of an open enum as a warning, not as an error.

### Enum evolution on the wire

This section covers the enums that appear on the wire: the ones a `$def` of the published schema reaches with a `$ref`, and the enums written inline in the schema. Which rule applies depends on what a client does with a value it does not know. There are three groups.

**(a) Open vocabularies.** The client falls back to a safe default for a value it does not know, such as a plain button, a text cell or a neutral color. Adding a value is a **MINOR** change:

- `BlockDescriptor.type` (a `string`, not an enum: a custom or third-party block type is allowed, and a client renders an unknown type as unsupported)
- `ActionIntent`
- `NotificationLevel`
- `ThemeMode`
- `ValueFormat`
- `ColumnVariant` (`DenseTableColumnDef.variant` also takes any other string)
- `FilterType`
- `ChartType`
- `CardGridVariant` (the `card_grid` `data.variant` also takes any other string)
- `DeltaDirection` (the `metric_card` `data.deltaDirection`)
- `Tone` (every semantic colour: status strip items and the `status_strip` `data.tone` accent, cell values, timeline entries, `statusMap` values, the `tone` of a `NavigationNode`)
- `Emphasis` (the `badgeEmphasis` of a `NavigationNode`)
- `EmptyStateVariant` (the `empty_state` `data.variant`)
- `TimestampFormat` (a `dense_table` column `timestampFormat`)
- `ConditionalActionVariant` (a row action `variant`)
- `Size` (the `size` of an `ActionTarget` of kind `modal` or `panel`: a request the renderer may round to its nearest step)

**(b) Closed control enums and discriminators.** The client matches these exhaustively, or the value decides what the client does with a request. The schema rejects an unknown value instead of guessing, so adding a value is a **MAJOR** change:

- `HttpMethod` (the `method` of an `ActionTarget` of kind `request`)
- `ActionTarget.kind` (`link`, `route`, `request`, `panel`, `modal`; one schema branch per kind)
- `FragmentKind` (`Fragment.kind`) and `RegionUpdateMode` (`RegionUpdate.mode`), once they leave [Provisional wire shapes](#provisional-wire-shapes)

**(c) Inline enums of the schema.** These have no `$def` of their own. Each one is named here with its group and its values:

| Where | Values | Group |
|---|---|---|
| `FormCondition.operator` | every value of `ConditionOperator`: `equals`, `not_equals`, `in`, `not_in`, `gt`, `gte`, `lt`, `lte`, `truthy`, `falsy`, `exists`, `empty`, `matches` | (b) |
| `FormPanelBlockData.method` | `post`, `put`, `patch` | (b) |
| `EditablePanelDescriptor.submitMethod` | `post`, `put`, `patch` | (b) |
| `EmptyStateBlockData` `cta.method` | `get`, `post` | (b) |
| `DenseTableSort.direction` | `asc`, `desc`, `null` | (b) |
| `FormFieldNode.props.documentScope` | `person`, `company`, `any` | (b) |
| `FormGroupNode.columns` | `1`, `2` | (b) |
| `DetailPanelBlockData.columns` | `1`, `2` | (b) |
| `FormFieldNode.component` | the component names of each field branch | (a) |
| `FormFieldNode.props.pattern` | `digits`, `alphanumeric` | (b) |
| `DenseTableFilterDef.type` | `select`, `multiselect`, `date_range` | (a) |
| `CardGridColumnDef.kind` | `text`, `status`, `badge`, `boolean`, `timestamp`, `number` | (a) |
| `DetailPanelFieldDef.kind` | `text`, `status`, `timestamp`, `boolean`, `link`, `code`, `email` | (a) |

`FormCondition.operator` takes every value of the server-side `ConditionOperator` catalogue, so a condition built on the server keeps its operator on the client. The set grows only with `ConditionOperator`, in a MAJOR. `FormCondition.value` is a string or a list of strings, so a server value of another type is sent as a string. Its meaning depends on the operator: `equals` and `not_equals` take the string to compare with; `in` and `not_in` take a list of strings; `gt`, `gte`, `lt` and `lte` take a numeric string, and the client compares both sides as numbers; `truthy`, `falsy`, `exists` and `empty` take no operand, so the client ignores `value` and the server sends `""`; `matches` takes an ECMAScript-compatible regular expression pattern, without delimiters or flags. As on the PHP server, a field value is falsy when PHP casts it to `false` (`null`, `false`, `0`, `0.0`, `'0'`, `''` or `[]`) and truthy otherwise, and it is empty when it is `null`, `''` or `[]`.

Removing or renaming a value is a **MAJOR** change in every group.

### Naming of visual vocabularies

Each word names one concept, with one shared `$def`: `intent` is the emphasis or risk of a control the user acts on (`ActionIntent`: action buttons, confirmation dialogs); `tone` is the semantic colour of a state shown to the user (`Tone`); `level` is the severity of feedback (`NotificationLevel`, which keeps `error`); `variant` is which component or shape renders the data (`ColumnVariant`, `CardGridVariant`, `EmptyStateVariant`, `ConditionalActionVariant`); `size` is a dimension request the renderer rounds (`Size`), except the `size` of a `FileValue`, which is a byte count (an integer); `badgeEmphasis` is how strongly a navigation badge stands out (`Emphasis`). A new key carrying one of these concepts uses that word and the shared `$def`; the schema has no inline colour enum. Composite wire values are snake_case. `ChartSeries.color` is a CSS token for a series, not a tone. The `width` of `EditablePanelDescriptor` and `InspectorDescriptor` is an exact width in pixels, not a size request; for a drawer opened by an `ActionTarget` of kind `panel`, that action's `size`, when present, prevails over `EditablePanelDescriptor.width`. A test checks these rules.

### PHP enums outside the wire policy

The `@api` enums below are not reached by any `$ref` of the published schema, so the groups above do not cover them. Each one is either an **input catalogue** (a new case is a MINOR change; code that matches on it keeps a `default` arm) or a **control** enum (a new case is a MAJOR change). Removing or renaming a case is a MAJOR change in both.

| Enum | Kind | Why |
|---|---|---|
| `Shared\Enum\FieldType` | input catalogue | The field types a `FieldDefinition` is built from. A new type adds a choice for callers and does not change what existing values mean. |
| `Shared\Enum\FormComponent` | input catalogue | The component names a `FormFieldNode` emits. On the wire it is `FormFieldNode.component`, group (a) of the inline enums. |
| `Shared\Enum\ConditionOperator` | control | The operator of a server-side `Condition`. The code that evaluates a condition matches every operator, so a new one changes the result of rules it cannot read. It has no `$def` in the published schema; its values reach the wire only as the inline enum of `FormCondition.operator`. |
| `Shared\Enum\RenderTarget` | control | Selects the output medium of a `FormRendererInterface` adapter (`html` or `props`). A new medium needs a new kind of adapter and a new branch in every caller that picks one. |
| `Shared\Enum\ActionTargetKind` | control | The PHP side of `ActionTarget.kind`, group (b) above: one schema branch per kind. |

### Block loading hints

`BlockDescriptor` carries two optional flags, both omitted when false. They are renderer-neutral hints described by behaviour, not tied to a transport, and a client that does not support one renders the block as usual:

- `deferred`: the block's data is not part of the first response; the client renders the block in a loading state and fetches its data right after the page mounts.
- `remember`: the client keeps the block's local UI state (such as a selected tab or an expanded row) across back and forward navigation instead of resetting it.

`BlockDescriptor.meta` is an open object, but the first-party client reads three keys from it to load a block's data separately from the page:

| Key | Type | What the first-party client does |
|---|---|---|
| `meta.lazyProp` | string | Names the page prop that carries the block's `data`. When it is set, the client renders the block from that prop instead of the embedded `data`, and fetches the prop if the first response did not carry it. |
| `meta.whenVisible` | boolean | With `lazyProp`, fetches the prop when the block scrolls into view instead of right after the page mounts. |
| `meta.buffer` | number | With `whenVisible`, how many pixels before the block enters the viewport the fetch starts. |

These keys are part of the wire contract: renaming one or changing what the first-party client does with it is a MAJOR change. A new key the first-party client reads is a MINOR change.

### Provisional wire shapes

Some `$defs` of the published schema have no reader yet: no first-party client consumes them. They are outside the support promise until a reader exists, and may change or be removed in any release, including a MINOR. Their PHP types are `@internal`, and the description of each `$def` starts with `Provisional:`.

| `$def` | PHP type |
|---|---|
| `Fragment` (and the root of `fragment.json`) | `Region\Fragment` |
| `RegionUpdate` | `Region\RegionUpdate` |
| `ActionResult` | `Action\ActionResult` |
| `FragmentKind` | `Shared\Enum\FragmentKind` |
| `RegionUpdateMode` | `Shared\Enum\RegionUpdateMode` |

A shape leaves this list in a MINOR, together with a first-party client that reads it. From then on it follows the rules of [The wire contract](#the-wire-contract), and its enums join group (b) of [Enum evolution on the wire](#enum-evolution-on-the-wire).

### Block data shapes

`BlockDescriptor.data` is validated by the payload `$def` that matches the sibling `type`: the schema binds each block type in the table below to its payload with an `if`/`then` on `type`. A `type` without a typed payload (a custom or third-party block) keeps an open `data` object. The block builders keep taking plain arrays. The payload `$defs` are schema-only classes (no instances, like `FormCondition`), all `@api`, and `@middag-io/react` generates its types from them:

| Block `type` | Payload `$def` | Nested `$defs` |
|---|---|---|
| `form_panel` | `Block\FormPanelBlockData` | `Form\FormSchemaNode` (the `schema` items), `Form\FormErrors`, `Form\FormStep` (`@internal`, see below) |
| `dense_table` | `Block\DenseTableBlockData` | `Block\DenseTableColumnDef`, `Block\DenseTablePagination`, `Block\DenseTableSort`, `Block\DenseTableFilterDef`, `Block\EntityRef`, `Shared\Enum\TimestampFormat`, `Shared\Enum\Tone`; cell values `Block\RichStatusValue`, `Block\AnnotatedValue`, `Block\ProgressValue`, `Block\LinkGroupItem` |
| `metric_card` | `Block\MetricCardBlockData` | `Shared\Enum\DeltaDirection` |
| `empty_state` | `Block\EmptyStateBlockData` | `Shared\Enum\EmptyStateVariant` |
| `status_strip` | `Block\StatusStripBlockData` | `Block\StatusStripItem`, `Shared\Enum\Tone` (the items and the strip `tone`) |
| `detail_panel` | `Block\DetailPanelBlockData` | `Block\DetailPanelSectionDef`, `Block\DetailPanelFieldDef` |
| `activity_timeline` | `Block\ActivityTimelineBlockData` | `Block\ActivityTimelineEntry`, `Shared\Enum\Tone` |
| `markdown_panel` | `Block\MarkdownPanelBlockData` | |
| `card_grid` | `Block\CardGridBlockData` | `Block\CardGridColumnDef`, `Shared\Enum\CardGridVariant` |
| `link_list` | `Block\LinkListBlockData` | `Block\LinkListItem` |
| `chart` | `Block\ChartBlockData` | `Block\ChartSeries` |
| `tabs` | `Block\TabsBlockData` | `Page\Tab` |
| `action_grid` | `Block\ActionGridBlockData` | `Block\ActionGridItem` |

The `form_panel` block takes its schema nodes as `FormSchemaNodeInterface` value objects; a loose array raises a `TypeError`. `BlockBuilder::formPanel()` accepts POST, PUT or PATCH in any case and emits the method in lowercase; any other method raises an `InvalidArgumentException`. `FormPanelBlockData` lists `action`, `method`, `schema`, `values`, `errors` and `meta` as required, and `steps` and `multiStep` as optional. `values` may be an empty list where PHP encodes an empty map.

Multi-step forms are outside the support promise. `Form\FormStep` is `@internal`, and the `$steps` parameter of `formPanel()` on `BlockBuilder`, `RegionBuilder` and `RegionBuilderInterface` stays in the signature but is outside the promise: the first-party client does not render it. The `steps`, `multiStep` and `meta.multiStep` keys of `FormPanelBlockData` and the `FormStep` `$def` keep their shape, and their schema descriptions say they are outside the promise.

Shared by several payloads: `Block\EmptyStateDef` (the `emptyState` key) and `Action\ConditionalAction` (row actions: an `Action` plus `variant` (`Shared\Enum\ConditionalActionVariant`), `visible_when`, `disabled_when`, `loading_when` and `disabled_reason_field`; a plain `Action` is a valid `ConditionalAction`).

These `$defs` follow the wire rules above: adding an optional key or a `$def` is a MINOR change; removing a key or making one required is a MAJOR change. `DenseTableColumnDef.variant` takes a `ColumnVariant` value or any other string, and the `card_grid` `variant` takes a `CardGridVariant` value (only `default`) or any other string, in the same way. Where PHP encodes an empty map as `[]`, the shapes accept an empty list too: `dense_table` `filters` and `filters.applied`, the rows of `dense_table` and `card_grid`, the `chart` data rows, and a column's `statusMap`, `formatOptions` and `options`. The other enums inside these shapes (kinds) stay inline, and the table in [Enum evolution on the wire](#enum-evolution-on-the-wire) names and classifies each one.

The builders take the optional keys of these payloads as trailing optional parameters: `metricCard(deltaDirection:)`, `emptyState(ctaSecondary:, title:)`, `statusStrip(score:)` and `activityTimeline(limit:)`, on `BlockBuilder`, `RegionBuilder` and `RegionBuilderInterface`. `emptyState(title:)` sets the block heading (`BlockDescriptor::$title`, a string or a `Translatable`).

### Default shell

`PageBuilder` emits `shell: "product"` unless `shell()` sets another value. `product` is the default application frame every client registers, so a client that renders `PageContract` registers a shell under that name. The default is part of the wire contract: changing it is a MAJOR change.

### Page props

`schema/page-props.json` publishes the props of a page response, root `PageProps`: `contract` (required), `overlay`, `help`, `inspector` and `editablePanel`, as `PageBuilder::toProps()` and `CrudBuilder::toProps()` return them. `Page\PageProps` is the schema-only type behind it (no instances; `toProps()` keeps returning an array). The open-source client renders `overlay`. It exports the editable panel components, but none of its shells mounts them, so `editablePanel` is rendered by a shell that does. `help` and `inspector` are the open layer that carries data to a commercial client. The root is open (`additionalProperties: true`), so a host can merge its own props into the same object; the typed slots stay strict. `help.learnMore` is `null` when no link was given.

### Page help and inspector

`PageContract` has two optional slots: `help` (`{title, body, learnMore?}`) and `inspector` (an `InspectorDescriptor`). `PageBuilder::build()` fills them from `help()` and `inspector()`, so a page built with `build()` alone keeps them. `PageBuilder::toProps()` still returns them as sibling props next to `contract`, unchanged.

### Page builder factories

`PageBuilder::page()` and `CrudBuilder::for()` instantiate the called class and declare a `static` return type, so an empty pass-through subclass gets, and is typed as, an instance of itself. Their constructors are `protected`. The pages a `CrudBuilder` builds still start from `PageBuilder::page()`, so they are plain `PageBuilder` instances.

## Versioning from `2.0.0`

From `2.0.0`, the open-source `middag-php-*` libraries (`ui`, `framework`, `moodle`, `wordpress` and the `demo-standalone` example) share the MAJOR version. MINOR and PATCH releases are per library. Each library requires its siblings with `^2.N`, where `N` is the lowest MINOR it needs, so Composer installs a compatible set. Require each package you import with `^2.0`, or with the MINOR whose features you use.

A PATCH carries fixes only. A MINOR carries additive `@api` changes. A MAJOR carries breaking `@api` changes, following [Deprecation](#deprecation).

A platform floor (the lowest PHP version or the lowest Symfony line) rises only in a MAJOR. Support for a new PHP version or a new Symfony LTS line is added in a MINOR.

The next MAJOR (`3.0`) drops the PHP versions that no longer receive security support.

## Deprecation

A removal or incompatible change of an `@api` element ships only in a MAJOR. Where possible it is announced first in a MINOR of the current MAJOR: the element carries `@deprecated` naming its replacement, the changelog lists it, and code that still runs emits an `E_USER_DEPRECATED` notice where PHP can raise one. A change that cannot be deprecated in place, such as a new abstract method on an interface or a changed signature, ships in a MAJOR with an entry in `UPGRADING.md`. This does not apply to the builders in [Builders are a call surface](#builders-are-a-call-surface) or to `NavigationRegistryInterface`: there, a new method or a new optional parameter ships in a MINOR.

## Support

Fixes go to the latest MINOR of the current MAJOR, as PATCH releases. When the next MAJOR ships, the last MINOR of the previous MAJOR receives critical and high severity security fixes only, from an `N.x` branch opened at the cut, for 6 months or until the end of life of the PHP or host version that motivated the new MAJOR, whichever comes first. Releases before `2.0.0` are unsupported.

## Releases and contributing

Releases are cut by release-please from Conventional Commits. The contributor rules, the version check included, are in [`CONTRIBUTING.md`](CONTRIBUTING.md).

## The cross-package seams

`middag-io/ui` defines contracts; some of them have no implementation in this
package and are implemented by the host adapters, the framework or a product.
Every interface listed here is one of those seams. The implementation, its
registration and its discovery belong to the implementer, not to `ui`.

| Contract | Implemented by | Role |
|---|---|---|
| `Middag\Ui\Form\Contract\FormRendererInterface` | `middag-io/framework` (the Inertia renderer) and the host adapters | Turns a `Form` contract into transport output for one `RenderTarget`. |
| `Middag\Ui\Form\Contract\FormInterface` | The form classes of the framework and adapter layers, and of products | The form lifecycle: schema, hydration, validation, submission. The host resolver chain drives it; `ui` ships no implementation. |
| `Middag\Ui\Form\Contract\FieldInterface` | The field classes of the framework and adapter layers | A field of a form schema. `ui` ships no implementation. |
| `Middag\Ui\Navigation\Contract\NavigationRegistryInterface` | The host adapter | Registers the navigation tree, filters it by capability and resolves the active node. `ui` ships only the tree value objects. |
| `Middag\Ui\Action\Contract\ActionInterface` | Any consumer, for example a host-specific action that wraps `Action` | The marker for an action. An implementation must serialize to a valid wire payload. |

`PageInterface` is a marker: a page class implements it by extending
`AbstractPage`, and how a host finds, registers or routes page classes is up to
the host. The other interfaces under `Contract/` are implemented by value
objects of this package (for example `PageBuilderInterface`,
`BlockDescriptorInterface`, `CrudBuilderInterface`, `RegionBuilderInterface`)
and are not extension points.

Everything else in `ui` is self-contained: builders produce value objects that
serialize to the `PageContract` wire JSON; no host or transport is imported.

## Depending on `middag-io/ui` safely

- Depend only on `@api` types. If you need behaviour exposed only by an
  `@internal` symbol, open an issue to have it promoted rather than reaching in.
  A promotion is an additive change that ships in a MINOR.
- Require `middag-io/ui` with `^2.0`, or with the MINOR whose features you use.
- The dependency direction only ever points downward: `ui` is the foundation and
  imports nothing from the rest of the stack; `framework` and the adapters
  depend on `ui`, never the reverse.
