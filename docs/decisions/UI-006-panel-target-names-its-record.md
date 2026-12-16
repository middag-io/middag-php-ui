---
title: 'A panel action names the record it opens; a panel opened without one is a fixed resource'
status: proposed
date: 2026-12-16
last-updated: 2026-12-16
lang: en
domains: [ui, frontend, wire]
deciders: [leadership]
decision: 'An ActionTarget of kind panel may carry entity {type, id}, the record the panel opens; the client takes the record from target.entity, then from the identity of the surface that drew the action (a table row key, a card id), and otherwise opens the panel with no record, as a fixed resource whose endpoint and submitEndpoint must not contain {id}: the client refuses such a panel with a dev diagnostic instead of sending a literal {id}. Proposed for the architect: the panel target may also carry its own server-resolved endpoint, submitEndpoint and submitMethod, which replace the page editablePanel for that opening.'
related: [UI-002, UI-003, UI-005]
supersedes: []
enforced_by:
  mdgstan: []
  docs: []
---

# UI-006: A panel action names the record it opens; a panel opened without one is a fixed resource

## Context

An `Action` reaches the client from many surfaces: the page header, a wizard footer, a `dense_table` row, a `card_grid` card, a `detail_panel` section, an `action_grid` item, a toast. Its `target` says what the action does, in one of four kinds: `link`, `request`, `panel` and `modal`.

Three kinds say where they go. A `link` or `request` target carries a URL; the server resolves the route and the wire carries only the result (`UrlResolverInterface`). On a row surface the URL is a template, and the client fills `{field}` from the row the server sent, so the server still names the record. A `modal` target carries its own content.

A `panel` target says nothing about its record. It is `{kind: "panel", size?}`. The panel itself is one page-level descriptor, `PageProps.editablePanel` (`EditablePanelDescriptor`): an `endpoint` with an `{id}` placeholder, an optional `submitEndpoint`, a `submitMethod` and a `width`. The client fills `{id}` with the record the action is about, and today it finds that record only in the surface that drew the action:

- A `dense_table` row gives its row key (`meta.rowKey`, default `id`), and a `card_grid` card gives `row.id`. This works.
- A `detail_panel` has no record of its own. `DetailPanelFieldDef.entity` belongs to one field and often points to another record (the owner of a ticket, the course of an enrolment). A section action (`DetailPanelSectionDef.actions`) has nothing to use, so `@middag-io/react` refuses it with a dev diagnostic, and the record the page shows cannot be edited in a panel.
- A page action and an `action_grid` item open the panel with no record. The client then shows an inline descriptor only, and that descriptor is a client-side option that the wire does not carry: with the `endpoint` the wire does carry, the client stays shut.

The client already separates "the panel is open" from "a record is selected" (`isOpen` next to `selectedId` in the editable panel context, middag-io/middag-react#240). What it lacks is an answer from the contract: which record a panel action opens, and what a panel opened without a record loads and saves.

Other systems declare the record and never infer it from a field. A Jira app reads the issue of the page from its context (`context.extension.issue` in Forge). A Salesforce record page passes `recordId` to its components, quick actions act on that record, and a related list carries the id of each of its rows. react-admin puts the record in a `RecordContext`, and a Filament infolist receives `$record`.

## Audit: where each surface takes its record

The schema at `x-contract-version` 2 and the client at middag-io/middag-react `fe8fc4a` (2026-12-16) were read for every place an `Action` or a `ConditionalAction` reaches the wire, and for each of the four target kinds.

| Surface (wire) | Drawn by the first-party client | `link` | `request` | `panel` | `modal` |
|---|---|---|---|---|---|
| `PageMeta.actions`, and `layout.meta.actions` of the wizard layout | yes, `PageActionButton` | final URL from the server | final URL from the server, empty body | **no record**: opens with none; works only with a client-side inline descriptor | body on the target |
| `BlockDescriptor.actions` | no reader in `src/` | — | — | — | — |
| `Notification.action` | yes, as the toast action, `link` only | final URL from the server | not drawn | not drawn | not drawn |
| `TableConfig.rowActions`, `TableConfig.bulkActions` | no: no `$ref` reaches `TableConfig`, so it is not on the wire | — | — | — | — |
| `DenseTableBlockData.rowActions` | yes | row template: `{field}` filled from the row | row template: `{field}` filled from the row | row key `row[meta.rowKey ?? "id"]` | body on the target, the same for every row |
| `DenseTableBlockData.bulkActions` | yes | sent as `POST`, selected keys in the body (`{ids}`) | selected keys in the body (`{ids}`) | **falls through** to a `GET` on an empty URL | **falls through** to a `GET` on an empty URL |
| `DenseTableBlockData.saveViewAction` | yes | final URL from the server, the view in it | final URL from the server, the view in it | **falls through** to a `GET` on an empty URL | **falls through** to a `GET` on an empty URL |
| `CardGridBlockData.rowActions` | yes | row template: `{field}` filled from the card | row template: `{field}` filled from the card | the card's `id` | body on the target, the same for every card |
| `DetailPanelSectionDef.actions` | yes | final URL from the server | final URL from the server, empty body | **no record**: refused with a dev diagnostic | body on the target |
| `ActionGridItem` | yes | final URL from the server | final URL from the server, empty body | **no record**: opens with none, as a page action | body on the target |

What the table shows:

- **`link` and `request` are never ambiguous.** Away from a row the server sends the final URL, and the record is already in it. On a row the template names the field to read, so the server still says which record. A bulk action sends the selected keys in the body.
- **`modal` needs no record.** It carries its content. On a row the body is the same for every row, because row actions are declared once per table; that is a limit of what a row modal can say, not an ambiguity, and this record does not change it.
- **The gap is `panel` alone.** It is the only kind whose record is neither in the target nor named by a template.

Other things the audit found, for the issues that implement this record. A `panel` or `modal` target on a bulk action or on `saveViewAction` falls through to a `GET` on an empty URL, which reloads the page. The table reads its row key from `meta.rowKey`, which `API-STABILITY.md` does not list among the block `meta` keys the client reads. `PageProps` still says that none of the client's shells mounts the editable panel, which stopped being true when `BasicShell` began to mount it from the page props. `$defs/EntityRef` (`{type, id}`, used by `DenseTableColumnDef.entity`) names in `id` the row field that holds the id, not an id value, so it is not the shape of a record reference.

## Considered Options

1. Infer the record from the surface only, as today. It leaves the `detail_panel` without an answer, and a page action can open only what has no record.
2. Refuse a `panel` target on every surface that has no row. It is safe and leaves the record a page shows impossible to edit in a panel.
3. A `subject` on the block, inherited by every action inside it, as react-admin does with its record context. It needs inheritance rules in the client (block, section, nested block in a modal or a tab) and gives no way to point one action at another record. It can come later as an additive shortcut that the server expands.
4. The action names its record: the `panel` target carries an optional `entity`. ← chosen

## Decision

### On the wire

The `panel` branch of `ActionTarget` gains an optional `entity`, the record the panel opens:

```json
{
  "type": "object",
  "required": ["kind"],
  "properties": {
    "kind": { "const": "panel" },
    "size": { "$ref": "#/$defs/Size" },
    "entity": {
      "type": "object",
      "description": "The record this panel opens. Absent: the record comes from the surface that draws the action (a table row, a card), or the panel opens with no record, as a fixed resource.",
      "required": ["type", "id"],
      "properties": {
        "type": { "type": "string" },
        "id": { "type": ["string", "number"] }
      },
      "additionalProperties": false
    }
  },
  "additionalProperties": false
}
```

- `id` is the id value of the record, a string or a number, as in `DetailPanelFieldDef.entity`. The shape is written inline and does not reuse `$defs/EntityRef`, whose `id` names a row field.
- `type` is the entity type, the same vocabulary as the keys of the page `entities` map. The client does not route by it: it hands it to the panel with the id and names it in its diagnostics.
- `ActionTarget::panel()` takes the record as an optional trailing parameter. On a row surface the server leaves it out, because row actions are declared once per table and each row gives its own key.

### In the client: which record

When a `panel` action runs, the record is, in order:

1. `target.entity`, when the target carries one, on any surface;
2. otherwise the identity of the surface that drew the action: the row key of a `dense_table` row (`meta.rowKey`, default `id`) or the `id` of a `card_grid` card;
3. otherwise none, and the panel opens with no record.

`open(record | null, options)` opens the panel. Opening and selecting are separate: a panel can be open with no record.

### A panel without a record is a fixed resource

A panel opened with no record loads and saves one fixed resource: the form that creates a record, or a screen that is not about a record at all, such as the settings of a feature.

- Its `endpoint` and `submitEndpoint` must not contain `{id}`. The client GETs `endpoint` as it is and saves to `submitEndpoint` (default `endpoint`) with `submitMethod`.
- If one of them contains `{id}`, the client refuses: it does not open the panel, or does not save, and in development it logs a diagnostic that names the action, the surface and the URL. It never sends a literal `{id}`.
- With a record, `{id}` is replaced by the record id, percent-encoded as a path segment. `{id}` stays the only placeholder of these URLs, as in the page `entities` map.

### Proposed for the architect: where the panel's URLs come from

The page has one `editablePanel` descriptor. With panels opening from any surface, one page often needs two: the page action "New" opens a fixed resource (`GET /tasks/new`, `POST /tasks`) and the row action "Edit" opens a record (`GET /tasks/{id}/edit`, `PATCH /tasks/{id}`). The fixed-resource rule forbids `{id}` on the first and needs it on the second, so one descriptor cannot serve both.

Three answers were weighed:

1. Keep one page-level descriptor. "New" then needs a separate page and the panel serves only one of the two.
2. A map of named descriptors (`editablePanels: {create: …, edit: …}`), and a `panel` key on the target that picks one. It keeps `{id}` templates in the page, adds a second page prop beside `editablePanel` with rules for which one wins, a lookup that can miss, and a diagnostic for the miss.
3. The `panel` target carries its own `endpoint`, and optionally `submitEndpoint` and `submitMethod`, resolved by the server like the URL of any `link` or `request` target. ← recommended

The recommendation is the third. It is the same rule the wire already follows for `link` and `request` (the server resolves the route, the wire carries the result), so it adds no new way to name a destination. It also fixes a conflict that the `{id}` template of the page descriptor has with `UrlResolverInterface`: a host whose route declares a requirement on its `id` parameter cannot generate `/tasks/{id}/edit` with the literal token, and a row target can instead read the URL from a row field, as row `link` and `request` targets already do.

The shape, additive on the same branch:

```json
"endpoint": { "type": "string", "description": "GET URL of the panel's form for this action, resolved by the server. When present, endpoint, submitEndpoint and submitMethod of this target replace the page editablePanel for this opening." },
"submitEndpoint": { "type": "string", "description": "Save URL. Defaults to endpoint. Only with endpoint." },
"submitMethod": { "enum": ["post", "put", "patch"], "x-enum-policy": "control", "description": "Save method. Defaults to post. Only with endpoint." }
```

The rules that go with it:

- **The source is all or nothing.** When the target carries `endpoint`, the opening takes `endpoint`, `submitEndpoint` and `submitMethod` from the target; the page `editablePanel` gives only its `width`, and the target `size` still prevails over it. Without `endpoint` on the target, the page `editablePanel` is the source, as today. With neither, the action does nothing and logs a dev diagnostic. `ActionTarget::panel()` throws `InvalidArgumentException` for a `submitEndpoint` or a `submitMethod` without an `endpoint`, and for `get` or `delete` as `submitMethod`. The schema does not express that dependency, because the schema codegen of `@middag-io/ui-contracts` reads only the `if`/`then` form the block discriminator uses; the value object enforces it, as it already does for `EditablePanelDescriptor`.
- **Interpolation follows the surface.** On a surface with no row the target URLs are final, apart from the `{id}` rule above. On a row or card surface they get the same `{field}` interpolation that `link` and `request` targets get there, after `{id}` is replaced by the record id.
- **The client mounts the panel when any source exists.** A page with panel targets that carry their own `endpoint` needs no page `editablePanel`.
- **The page descriptor stays.** A page with one kind of panel keeps sending `editablePanel` and plain `panel` targets, with no change.

If the architect prefers to decide this later, the decided part (the `entity`, the client precedence and the fixed-resource rule) stands alone: a page that needs both a create panel and an edit panel then uses a page for one of them.

### Where it is enforced

- **The schema and the value object.** `ActionTarget::jsonSchema()` and `schema/page-contract.json` gain the optional keys on the `panel` branch. `ActionTarget::panel()` takes them as trailing optional parameters, serializes them omit-empty, and checks the URL schemes with `UrlSchemeGuard`. `tests/Action/ActionTargetTest.php` and the schema round-trip tests cover a panel with a record, without one, and with its own URLs, and the refusals above. The new inline enum of `submitMethod` is declared in `EnumPolicy` and in the enum table of `API-STABILITY.md`.
- **The contract policy.** Every key is optional, so the `schema-compat` gate reports additions only, `x-contract-version` stays `2`, and the change ships as a `feat` of `middag-io/ui`. A client older than the change strips the unknown keys (its object schemas do not reject them, by the consumer tolerance rules of `API-STABILITY.md`) and behaves as before: a row action keeps its row key, and a section action stays refused. No reload is needed, so the version check of UI-005 does not apply. The contracts mirror of `@middag-io/react` opens a `feat(ui-contracts)` pull request for it.
- **The client.** `@middag-io/react` implements the precedence on every surface that draws a `panel` target, the separate `open`, the fixed-resource refusal and the source rules. Its tests cover each surface with and without `target.entity`, a page action that opens a fixed resource, a fixed resource whose URL holds `{id}` (refused, nothing sent), and a target that carries its own URLs.

## Consequences

- A `detail_panel` section action can edit the record the page shows: the server puts that record on the action.
- A page action can open a create form or a settings screen from the wire alone, without the client-side inline descriptor.
- The server says which record every `panel` action opens, so the same action never opens a different record because it moved to another surface.
- A row action that carries an `entity` opens that record from every row. That is what the server asked for; a row action that is about its row leaves `entity` out.
- With the recommendation, one action can carry its URLs and the next one rely on the page descriptor. The diagnostics name which source an opening used, so a mix that surprises the author shows up in development.
- A `subject` on the block, inherited by its actions, stays open as a later additive shortcut. If it comes, the server expands it into `target.entity`, so the client rules here do not change.
