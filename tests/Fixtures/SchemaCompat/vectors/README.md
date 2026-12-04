# Schema compatibility conformance vectors

One directory per rule of the wire compatibility comparison. Each holds:

- `base.json`: the schema of the previously published version;
- `next.json`: the schema of the version being checked;
- `expected.json`: `{"verdict": "break" | "addition" | "none", "kinds": [...]}`.

`verdict` is `break` when the change can break a reader or a writer of the base
wire, `addition` when it is only additive (a new `$def`, an optional property,
a new value of an open enum, a policy loosened from `control` to `open`) and
`none` when nothing that matters changed (a description, for example). `kinds`
lists the distinct kinds behind the verdict, sorted: the break kinds for a
`break`, the addition kinds for an `addition`, empty for `none`.

The same vectors are meant to be run by other implementations of these rules,
for example the compat gate of the client package, so that the two sides give
the same verdict on the same change. Here they run in
`tests/SchemaCompat/SchemaCompatVectorsTest.php`. The files are plain JSON on
purpose: copy or mirror the directory as it is, and add a vector here first
when a rule changes. An implementation that names its kinds differently maps
them to these names and still asserts the verdict.

Policy semantics shared by the implementations: an enum without
`x-enum-policy` counts as `control`; a new value in a `control` enum is a
break and in an `open` enum an addition; `control` to `open` is an addition;
`open` to `control`, or dropping the annotation, is a break.

## Rules added with the allOf, oneOf, anyOf and type vectors

- `type-widened`: a type set that gains a type (`string` to `[string, null]`) is a
  break, the same reason as a new value in a control enum: a reader built on the
  base type never handles the new one.
- `allof-if-then-new-value`, `allof-if-then-existing-value`: a new `allOf` entry
  with `if`/`then` is accepted only when its `if` tests const/enum values that are
  new in the diff (the base property is absent or its const/enum lacks the value).
  Any other new `allOf` entry, or a value the base already accepted, is
  `allOf-tightened`.
- `oneof-alternative-overlapping`, `oneof-alternative-disjoint`: a new `oneOf`
  alternative is a break (`oneOf-alternative-overlap`) unless it is provably
  disjoint from every other alternative (disjoint types, or distinct const/enum
  values on a property both require), then an addition.
- `anyof-alternative-added`: a new `anyOf` alternative widens what the producer
  may emit and is a break for readers.

## Known divergences from the client implementation

The client compat gate (`packages/contracts-codegen/lib/compat.mjs` in
`middag-react`) does not run all of these vectors to the same verdict yet. The
ui side is the stricter one in every case below unless stated.

- `type-added`: base without `type`, next with one. ui: break. Client: none (it
  compares type sets only when both sides have one).
- `type-widened`: client: none (it only reports a type removed from the set).
  Client also accepts `integer` to `number`; ui breaks on it (`type-changed`).
- `additional-properties-tightened`, `property-names-added`: the client does not
  model `additionalProperties` (beyond comparing two schema values) or
  `propertyNames`.
- `minimum`, `maximum`, `exclusive*`, `minLength`, `maxLength`, `minItems`,
  `maxItems`, `minProperties`, `maxProperties`, `pattern`, `format`,
  `multipleOf`, `uniqueItems`: tightening is `constraint-tightened` in the ui;
  the client ignores them.
- `enum added` where the base had no enum: ui break (`enum-added`); client none.
- `$ref` widened to an `anyOf` that keeps the `$ref` as a branch: ui reports
  `ref-changed` (break); the client treats it as an addition.
- Unmodelled keyword changes: ui breaks (`keyword-changed`); the client ignores
  keywords it does not list. The client does compare `else` and `not`.
- allOf `if`/`then`: the client breaks on any new `allOf` (`allOf added`, `allOf
  gained N member(s)`) and on any new or changed `if`/`then`/`else`/`not`, so a
  new entry for a new discriminator value is a break there and an addition in the
  ui. The client matches entries by index; the ui also matches a reordered list.
- `oneOf`/`anyOf` alternatives: the client reports a lost branch and compares
  branches by index, but stays silent on a new one; the ui reports a new `anyOf`
  alternative and a new `oneOf` alternative that may overlap (see above).
- Provisional defs: the client skips a `$def` whose base `description` starts
  with `Provisional:` (never a break, listed as provisional); the ui has no such
  exemption and compares every `$def`.

Align one side to the other when a verdict above changes, and add the vector here
first.
