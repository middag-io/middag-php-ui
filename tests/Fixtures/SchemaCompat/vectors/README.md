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
