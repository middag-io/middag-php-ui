# AGENTS.md — middag-io/ui

> A **durable** orientation guide for the agent: what this package is, its boundaries, conventions and
> workflow. **Not a file index** (an index breaks on every move). To locate symbols, use Glob/Grep.
> **The codebase is the source of truth.** Live structure/counts come from `src/`, not from here.

## Mental model in 30s

MIDDAG's **UI contract-builder** library: a transport-agnostic system for describing a page **once**
and rendering it **anywhere**. Builders produce an immutable **page contract** (`JsonSerializable` →
JSON) that a host/adapter or `@middag-io/react` turns into UI — over Inertia or any transport.

- **Transport-agnostic** — builders produce `JsonSerializable` value objects; no Inertia/transport dependency.
- **Zero runtime dependencies** — PHP `^8.3` only. Consumers inherit nothing transitive.
- **Host-agnostic** — knows nothing about Moodle, WordPress, or any host. No `mform`, `wpdb`,
  capability calls, column names, or plugin conventions. Anything host-specific lives in the consuming
  adapter, never here.
- **Closed by intent** — new public surface only lands with a real use case (no speculative contracts).
- **Three builder levels** — level 1 convention, level 2 convention + overrides, level 3 free composition. A fourth
  level (level 4, a dedicated frontend page) has no builder here: the consuming product owns it.

## Rule #1 — the OSS boundary (the invariant everything respects)

This package is the **bottom** of the MIDDAG stack: it defines the generic contracts and produces
data. **Rendering, host wiring, and HTTP transport live downstream**, never here.

- **No contract here produces HTML** (`render(): string`). Rendering is a product/host concern and
  lives in `middag-io/framework` and the adapters. ui contracts produce **data / value objects**
  (e.g. `FormRendererInterface` → `RendererOutput`, not a string).
- **No proprietary or host concepts** anchor this surface — no edition or commercial labels, no named
  host APIs, in code, docblocks or schemas. `tests/Architecture/HostVocabularyTest.php` scans `src/`
  and `schema/` (comments included) against a host deny list; a host-specific value travels as an
  opaque neutral field (e.g. `FileValue::$uploadToken`) that the adapter maps.
- **A markup body is opaque data:** `RendererOutput::html()` / `RenderTarget::Html` carry a body a
  renderer downstream produced; no ui contract produces markup, so this is not an exception.
- **Authorization is data, not a call:** opaque authorization tokens (e.g. the `capability` field on
  `Action`/`NavigationNode`/`CrudBuilder`) are **data** the contract may carry. What is forbidden is
  *calling* a host API (`has_capability`/`mform`/`wpdb`). The adapter resolves the token; ui only carries it.

## How the code is organised (the rule, not the list)

**Concern-first** at the root of `src/`: each *concern* is a top-level directory (`Action/ Block/
Condition/ EditablePanel/ Envelope/ Form/ Inspector/ Navigation/ Page/ Region/ Table/`, plus `Shared/`). The `src/`
root hosts the page-contract entry points and the root envelope.

Inside each concern:

- **`@api` interfaces** live in the concern's `Contract/` sub-namespace (suffix `Interface`); never
  put anything concrete in an interface.
- **fluent builders** return `static` and produce value objects.
- **value objects** are `readonly` (serializable when they go on the wire). A VO paired with a
  dedicated `*Interface` extension seam may be `readonly` (non-`final`) by design; a leaf VO is
  `final readonly`.
- **backed enums** (closed catalogs), cross-cutting VOs and helpers live in `Shared/`
  (`Shared/Enum/`, `Shared/ValueObject/`, `Shared/Concerns/`); the schema registry lives in the
  top-level `Schema/` concern.

> The wire value objects are an intentionally interlinked cluster (an envelope can embed any payload,
> a builder can emit a full page), so "concern" is an organisational axis, not an acyclic dependency
> boundary.

### Design invariants

| Rule | Why |
|------|-----|
| Zero external dependencies | Consumers inherit no unwanted transitivity |
| `Shared/ValueObject/` are `readonly class` | Immutability guaranteed at compile time |
| No host leak (Moodle/WordPress/`mform`/etc.), guarded by `tests/Architecture/HostVocabularyTest.php` | Agnostic lib; host-specifics live in the adapter |
| Renderers and field-mappers live in `framework`/adapters, not here | ui hosts only contracts + layout primitives |
| No ui contract produces HTML (`render(): string`) | Rendering is a product/host concern (downstream) |
| `FieldDefinition` and `Condition` do NOT implement `JsonSerializable` | They are boundary objects; renderers map them — avoids coupling to the wire format |
| `@api` interfaces in each concern's `Contract/`; concrete VOs outside interfaces | Concern-first axis |

## How to work here

- **Gates (everything green before any delivery):** `composer check` (php-cs-fixer + Rector +
  PHPStan + schema check) **&&** `composer test` (PHPUnit). Auto-fix: `composer fix`.
- **Schemas:** the emitted JSON schemas under `schema/` are published artifacts (codegen consumes
  them). `composer check` runs `bin/emit-schemas.php --check` to catch drift; regenerate with
  `composer emit:schemas`.
- **Style:** `declare(strict_types=1)` in every file; PSR-4 root namespace `Middag\Ui\`; camelCase;
  fluent builders return `static`; cover new behaviour with a test (`tests/` mirrors `src/`,
  `#[CoversClass]`). `@api` = public surface (enters the generated xRef/docs); `@internal` = internal.
- **Commits:** Conventional Commits; **NEVER** `Co-Authored-By`. Single lowercase scope. Branch base: `main`.
  Versioning follows the version family of the `middag-php-*` libs; the one normative copy is
  https://docs.middag.dev/libraries/reference/versioning-and-compatibility/. In short: only the MAJOR
  is shared, MINOR and PATCH are per library; a `feat:` needs an open `2.N` (or MAJOR) window, and
  never `!`, `BREAKING CHANGE:` or `Release-As:` outside an open window (the version family check
  fails them). Keep a waiting PR current by merging `main`
  (never rebase or force-push). See [`CONTRIBUTING.md`](CONTRIBUTING.md) §Versioning and
  [`API-STABILITY.md`](API-STABILITY.md).

## Installation data and domains (MFM-154)

An example URL, e-mail address or institution name never comes from a real installation — not in code, not in a test, not in a fixture, not in a docblock or a comment. Use what RFC 2606 and RFC 6761 reserve: `lms.example.org`, `aluno@example.org`, any name under `.example`, `.test`, `.invalid` or `.localhost`, an IP address of RFC 5737 (`203.0.113.0/24`, `198.51.100.0/24`, `192.0.2.0/24`), and "example institution" for a name.

The gate is the `github-source-domain-check` composite action of the `actions` repository, called as a step of CI. It reads every text file of the tree — code, tests, fixtures, documentation and comments alike — takes the host of each URL and the domain of each e-mail address, and fails on anything `.domain-allowlist` does not hold. Each failure is an annotation with the file, the line and the column, and it carries the name to write instead; the job summary holds the same hits as a table. Three classes pass by themselves: the reserved namespaces, a host with no dot, and an IP literal no public host answers on.

There is also a `pre-commit` hook in `.githooks/`, which runs the same check over the staged files. **The hook is a convenience, CI is the authority**: the hook is skippable (`git commit --no-verify`), it exits in silence when the component is not on the machine, and it does not run for an edit made in the GitHub interface. What guarantees the rule is the CI step.

**A new domain costs one line.** Every dependency that brings a domain asks for an entry in `.domain-allowlist`, lower case, with the reason after a `#`. That is the running cost of a gate that works by allowlist, and it is deliberate: the alternative is to write down the list of what to keep out, and `actions` is public. What cannot be rewritten at all — a literal a digest is computed from, a value an outside source publishes — goes to `.domain-baseline.json` with its reason written; a baseline entry that no longer matches anything fails the gate, so the file can only shrink. **Customer data never goes to the baseline.**

### The three limits of the gate

These are not pending work: they are the decided reach. In these three cases the guarantee is human, not automatic.

1. **An institution or a person's name in prose.** Out of reach by decision, not by a technical limit: `'institution' => 'Universidade Federal de ...'` and `'contact_name' => 'Ana Silva'` are neither a URL nor an e-mail address and pass untouched. The rule above still holds for them.
2. **A customer name inside an allowed suffix.** `*.localhost` and `.test` are allowed, so `customer.moodle.localhost` or `customer.test` pass. Stopping them would need a list of forbidden names, and the component lives in a public repository where naming a customer is forbidden.
3. **A product identifier that carries a customer name.** The slug of a consumer plugin, its table prefix and the repositories named after it are not hosts and are never read. Out of reach and out of this task: changing them would rename a plugin, its tables and its repositories.

Also out of reach, because it is not the repository's own text: `vendor/`, `node_modules/`, build output and the lock file of a package manager.

Running the same gate locally:

```sh
git clone --depth 1 https://github.com/middag-io/actions /tmp/mdg-actions
python3 -I /tmp/mdg-actions/github-source-domain-check/scripts/check.py run \
  --path=. --allowlist-file=.domain-allowlist --format=plain
```

## Decision records

Architecture decisions live in [`docs/decisions/`](docs/decisions/). A record states **why** (the
choice, the alternatives, the consequences); specification (class lists, catalogs, wire shapes)
lives in the reference docs at docs.middag.dev. OSS records never cite proprietary records.
`deciders` is a role id (`leadership`), never a person.

## Relationship to other packages

```
middag-io/ui (this repo)        ← zero deps, host-agnostic
  └─ middag-io/framework        ← requires ui; generic renderers/kernel
       ├─ middag-io/moodle      ← requires framework; Moodle adapters + host-specifics
       └─ middag-io/wordpress   ← requires framework; WordPress adapters
  └─ @middag-io/react (NPM)     ← consumes the JSON this package produces
```

## State

Public under Apache-2.0. Support starts at 2.0.0. The `middag-php-*` family shares the MAJOR; from
2.0.0 a minor never breaks — the policy is [`CONTRIBUTING.md`](CONTRIBUTING.md) §Versioning. Technical docs live in **`docs/`** and
are published at **docs.middag.dev**.
