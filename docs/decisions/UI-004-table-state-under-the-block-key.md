---
title: 'A server-mode dense_table keeps its state in the query string under its block key'
status: accepted
date: 2026-12-07
last-updated: 2026-12-07
lang: en
domains: [ui, frontend, wire]
deciders: [leadership]
decision: 'A server-mode dense_table (meta.clientSide is not true) writes and reads its page, page size, sort, direction, search and filters as <key>[page], <key>[per_page], <key>[sort], <key>[direction], <key>[search] and <key>[filter][<field>], where <key> is the block key: it matches ^[a-z][a-z0-9_]*$, is not a query parameter a host reads, is unique among the server-mode tables of its page and stays stable across requests; the client keeps every other query parameter as it is.'
related: [UI-002, UI-003]
supersedes: []
enforced_by:
  mdgstan: []
  docs: []
---

# UI-004: A server-mode dense_table keeps its state in the query string under its block key

## Context

A `dense_table` block in server mode asks the server for each page, sort, search and filter change. Server mode is a `dense_table` whose `meta.clientSide` is not `true`; this record uses that one definition throughout. The first-party client writes that state as top-level query parameters: `page`, `per_page`, `sort`, `direction`, `search` and `filter[<field>]`.

Those names collide with the host:

- WordPress admin names the plugin's screen with `page` (`admin.php?page=<slug>`). Sorting or paginating a table rewrites `page`, the URL loses the slug, and WordPress no longer serves the screen.
- On the WordPress front, `p`, `page`, `paged`, `s`, `search`, `order` and `orderby` are public query vars, read by the main query before the plugin runs.
- Two server-mode tables on one page share the same names, so changing one changes the other.

A rename per host (`hd_page` on WordPress, `page` elsewhere) would need host configuration in the contract and a translation in each adapter. Symfony Form already solves the same problem for form fields with `form[field]`.

## Considered Options

1. Keep the top-level names and let each adapter translate them. Every adapter and every server query reader carries a mapping, and two tables still collide.
2. A configurable prefix per table, a new field on the contract. It adds a field that every page must fill, and a default that still collides.
3. Nest the state under the block key, which every block already has. ← chosen

## Decision

### Wire names

A server-mode `dense_table` whose block key is `<key>` writes and reads only these query parameters:

| State | Parameter | Value |
|---|---|---|
| page | `<key>[page]` | integer, 1-based |
| page size | `<key>[per_page]` | integer |
| sort column | `<key>[sort]` | the column key |
| sort direction | `<key>[direction]` | `asc` or `desc` |
| search | `<key>[search]` | string |
| filter, one value | `<key>[filter][<field>]` | string |
| filter, several values (multiselect) | `<key>[filter][<field>][]` | one parameter per value, a native array, never joined with a comma |

- `<field>` matches `^[A-Za-z0-9_]+$`. A filter definition whose `key` does not is refused, as below.
- **Full state on every change.** Each request carries the table's whole state. A state with no value (no search, no sort, a cleared filter) is omitted, never sent empty: an absent parameter means unset. `page` and `per_page` are always sent. The client removes every parameter whose name starts with `<key>[` from the page URL and writes the current state in its place.
- **Everything else stays.** Every other parameter of the page URL stays as it is, the host's included (`page=<slug>`, `route=...`). There is no fallback to the old top-level names, in writing or in reading.
- **Page reset.** A change of sort, direction, search or filter goes to page 1. A change of page size keeps the other state and goes to page 1.
- **Encoding.** Names and values are percent-encoded as `application/x-www-form-urlencoded` (`&`, `=` and space included). A reader accepts the brackets literal or as `%5B` and `%5D`; PHP and `URLSearchParams` already do.

### History and deep links

- Each change of page, page size, sort, direction or filter adds one history entry, so back and forward walk the table's states. The search writes with a debounce, and the entries a debounce window produces replace each other, so typing a word adds one entry, not one per key.
- The client reads its state from the URL on load and again whenever the URL changes (back, forward, a link to the same page). The search box re-reads `<key>[search]` then, so it never shows a value the table no longer applies.
- A client-side table (`meta.clientSide: true`) writes nothing to the URL, but reads `<key>[search]` once on load, so a deep link can open it filtered. Links that used `?search=<term>` move to `?<key>[search]=<term>`.

### The server reader

The server reads the state with `$request->query->all('<key>')`; `$request->query->get('<key>')` throws on an array and is not the reader. The reader checks types and clamps:

- `page` and `per_page` are read as integers, `page` is clamped to at least 1 (and to the last page when the total is known), `per_page` to the range the page allows;
- `sort` must name a sortable column and `direction` be `asc` or `desc`, or the default sort applies;
- `search` is a string; `filter` is an array whose keys match `^[A-Za-z0-9_]+$` and whose values are strings or lists of strings; anything else is dropped.

### The key

In server mode the block key:

- matches `^[a-z][a-z0-9_]*$`;
- is not a top-level query parameter a host reads: `p`, `page`, `paged`, `s`, `search`, `order`, `orderby`, `route`, and `id` are refused (the WordPress public query vars, the WordPress admin screen parameter, the route parameter of an admin entry and a record id). Moodle's session key, `sesskey`, is not on the list: `src/` and `schema/` carry no host vocabulary (UI-001), and Moodle reads `sesskey` only on the requests that change data, which a table's navigation is not;
- is unique among the server-mode tables of its page;
- stays stable across requests of the same page: it is the name the server reads.

A client-side table keeps any key.

`CrudBuilder` emits `<slug>.table` today, which the pattern refuses. Its table key becomes the slug normalised: every character outside `[a-z0-9_]` becomes `_`, and a key that does not start with a letter gets the prefix `t_`. A `tickets` slug gives the key `tickets`. The slug stays in the page id (`<slug>.index`) and in the URLs.

### Where it is enforced

- **The schema.** `schema/page-contract.json` and the `jsonSchema()` of `BlockDescriptor` keep `key` a string, and add an `if`/`then` on `type: dense_table` whose `meta.clientSide` is not `true`: the key matches the pattern and is not in the deny-list. `DenseTableFilterDef.key` matches `^[A-Za-z0-9_]+$`. Schema vectors accept a valid key and refuse a missing, empty, invalid or denied one, and refuse an invalid filter field.
- **The builders.** The schema does not run in production, so the PHP side enforces the same rules: `BlockDescriptor` throws `InvalidArgumentException` for a server-mode `dense_table` whose key fails the pattern or is in the deny-list, and `PageBuilder` throws when two server-mode tables of one page share a key. Each has a test.
- **The contract policy.** The pattern, the deny-list and the field pattern tighten the contract. Each break the schema gate reports gets an entry in `.github/schema-compat-exceptions.json` under the current release candidate, with this record as its reason. `API-STABILITY.md` states the parameter names as wire contract: renaming one is a MAJOR change.
- **The client.** `@middag-io/react` (`DenseTableBlock`) implements the names. Its tests run against a URL that carries `?page=<slug>&route=/tickets` and cover sort, page, search, filter, multiselect, clear and page size; the reset to page 1; two tables with different keys; history (one entry per change, one per debounced search, the box re-reading the URL on back and forward); the reserved keys left untouched; and the encoding of `&`, `=`, space and the brackets.

## Consequences

- Hosts need no configuration and adapters no translation: WordPress keeps `page` for its screen, and no table writes a front query var.
- Two tables on one page keep separate state, and a page that would give two of them one key does not build.
- A server reader changes from `$request->query->get('page')` to the typed read of `$request->query->all('<key>')`. This is a breaking change for any consumer that reads the old names or that gives a server-mode table a key outside the rules, and for `CrudBuilder` keys. The library family is still in release candidates, so it ships in the next `rc` of `middag-io/ui` with the matching `@middag-io/react` minor, and the release notes and the Consumer impact of its pull request name the change.
- URLs saved with the old names stop restoring their table state.
