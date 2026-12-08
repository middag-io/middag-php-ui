---
title: 'A server-mode dense_table keeps its state in the query string under its block key'
status: proposed
date: 2026-12-08
last-updated: 2026-12-08
lang: en
domains: [ui, frontend, wire]
deciders: [leadership]
decision: 'A server-mode dense_table writes and reads its page, page size, sort, direction, search and filters as <key>[page], <key>[per_page], <key>[sort], <key>[direction], <key>[search] and <key>[filter][<field>], where <key> is the block key, which must match ^[a-z][a-z0-9_]*$ and stay stable across requests; the client keeps every other query parameter as it is.'
related: [UI-002, UI-003]
supersedes: []
enforced_by:
  mdgstan: []
  docs: []
---

# UI-004: A server-mode dense_table keeps its state in the query string under its block key

## Context

A `dense_table` block in server mode (no `meta.clientSide`) asks the server for each page, sort, search and filter change. The first-party client writes that state as top-level query parameters: `page`, `per_page`, `sort`, `direction`, `search` and `filter[<field>]`.

Those names collide with the host:

- WordPress admin names the plugin's screen with `page` (`admin.php?page=<slug>`). Sorting or paginating a table rewrites `page`, the URL loses the slug, and WordPress no longer serves the screen.
- On the WordPress front, `page`, `paged`, `s`, `search`, `order` and `orderby` are public query vars, read by the main query before the plugin runs.
- Two server-mode tables on one page share the same names, so changing one changes the other.

A rename per host (`hd_page` on WordPress, `page` elsewhere) would need host configuration in the contract and a translation in each adapter. Symfony Form already solves the same problem for form fields with `form[field]`.

## Considered Options

1. Keep the top-level names and let each adapter translate them. Every adapter and every server query reader carries a mapping, and two tables still collide.
2. A configurable prefix per table, a new field on the contract. It adds a field that every page must fill, and a default that still collides.
3. Nest the state under the block key, which every block already has and which is unique on its page. ← chosen

## Decision

**Wire names.** A server-mode `dense_table` whose block key is `<key>` writes and reads only these query parameters:

| State | Parameter | Value |
|---|---|---|
| page | `<key>[page]` | integer, 1-based |
| page size | `<key>[per_page]` | integer |
| sort column | `<key>[sort]` | the column key |
| sort direction | `<key>[direction]` | `asc` or `desc` |
| search | `<key>[search]` | string |
| filter | `<key>[filter][<field>]` | string; a multiselect joins its values with `,` |

- The client removes and rewrites only the parameters whose name starts with `<key>[`. Every other parameter of the page URL stays as it is, the host's included (`page=<slug>`, `route=...`). There is no fallback to the old top-level names.
- A change of sort, direction, search or filter sends `<key>[page]=1`. A change of page size keeps the other state.
- A cleared filter is sent as an empty value, so the server drops it; a cleared search is sent as an empty string.
- Names and values are percent-encoded as `application/x-www-form-urlencoded` (`&`, `=`, `[`, `]` and space included). PHP reads the state with `$request->query->all('<key>')`, which gives the nested array; `$request->query->get('<key>')` throws on an array and is not the reader.
- The search box takes its initial value from `<key>[search]`.

**The key.** In server mode the block key is required, matches `^[a-z][a-z0-9_]*$`, and is stable across requests of the same page: it is the name the server reads. A client-side table (`meta.clientSide: true`) writes nothing to the URL and keeps any key.

**Where it is enforced.**

- `schema/page-contract.json` and the `jsonSchema()` of `BlockDescriptor` keep `key` a string. A `dense_table` block without `meta.clientSide: true` gets the pattern above. A schema vector accepts a valid key and refuses a missing, empty or invalid one.
- `API-STABILITY.md` states the parameter names as wire contract: renaming one is a MAJOR change.
- `@middag-io/react` (`DenseTableBlock`) implements the names; its tests cover sort, page, search, filter, clear and page size against a URL that carries `?page=<slug>&route=/tickets`, the reset to page 1, two tables with different keys, and the encoding of `&`, `=` and space.

## Consequences

- Hosts need no configuration and adapters no translation: WordPress keeps `page` for its screen, and the front query vars are never written by a table.
- Two tables on one page keep separate state.
- A server reader changes from `$request->query->get('page')` to `$request->query->all('<key>')['page'] ?? 1`. This is a breaking change for any consumer that reads the old names. The library family is still in release candidates, so it ships in the next `rc` of `middag-io/ui` with the matching `@middag-io/react` minor, and the release notes and the Consumer impact of its pull request name the change.
- URLs saved with the old names stop restoring their table state.
- A block key that is not a valid name in server mode is refused by the schema instead of producing a URL the server cannot read back.
