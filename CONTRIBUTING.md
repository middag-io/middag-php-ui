# Contributing

Thanks for your interest in `middag-io/ui`. This package owns the UI **contract
vocabulary** (builders, value objects, enums, JSON schemas) shared between
`middag-io/framework`, the host adapters, and the SPA renderer. This guide covers
the workflow, coding standards, and quality pipeline the project expects.

## Scope

This library is **contract-first** and a **leaf** (zero runtime dependencies). It
produces data; it does not render. It does **not** own:

- **Renderer implementations** (Inertia, host UIs) — those live in
  `middag-io/framework` and the host adapters.
- **Validation engines** — the form validator lives in `middag-io/framework`.
- **Persistence** — none, by design.

New public surface only lands with a real use case — no speculative contracts.
If you want to add behaviour, double-check it belongs here (a generic, renderer-
agnostic contract) rather than downstream (a renderer or host concern).

## Workflow

1. Fork and clone.
2. Create a feature branch off `main`.
3. Run the full check suite locally before pushing: `composer check && composer test`.
4. Open a pull request against `main`.

## Coding standards

### Typing and formatting

- `declare(strict_types=1);` at the top of **every** PHP file, no exceptions.
- The style is **PSR-12 plus the `@PhpCsFixer` ruleset**, enforced by
  PHP-CS-Fixer. `camelCase` for methods and properties, `PascalCase` for classes.
- **PSR-4**: the namespace mirrors the path — `Middag\Ui\<Concern>\...`.
- Explicit types on every signature. Target PHP `^8.3`; use enums, `readonly`,
  and `final` where they fit. Fluent builders return `static`.
- The Apache-2.0 license header is applied automatically by PHP-CS-Fixer — run
  `composer fix` and it is added for you.

### Naming by type tier

The tree is **concern-first**: each concern (`Action/`, `Block/`, `Form/`,
`Page/`, `Table/`, …) is a top-level directory. Put each symbol where it belongs:

| Symbol            | Directory               | Convention                                       |
| ----------------- | ----------------------- | ------------------------------------------------ |
| Interface         | `<Concern>/Contract/`   | mandatory `*Interface` suffix, no implementation |
| Backed enum       | `Shared/Enum/`          | closed catalog (`: string` / `: int`), immutable |
| Cross-cutting VO  | `Shared/ValueObject/`   | `readonly class`, dumb data                      |
| Builder / VO      | concern root            | fluent builders return `static`; leaf VOs `final readonly` |

An interface always ends in `*Interface` and lives in the concern's `Contract/`.

### Docblocks and the public surface

- `@api` marks the stable public surface: what consumers may call and what the
  generated reference documents. It follows semver.
- `@internal` marks implementation detail that may change without notice.
- A docblock explains the **why** and the non-obvious contracts (immutability,
  trust boundaries, wire shape). Do not restate a typed signature.

### Tests

- Cover **new behaviour** with a test. `tests/` mirrors `src/`; every test
  declares `#[CoversClass]` (or `#[CoversNothing]` for pure value/enum pins).
- Backed enums pin their exact wire values; the emitted schemas have round-trip
  and strictness (discriminator / `additionalProperties:false`) coverage.

## Quality gates

Everything green before you push:

```bash
composer check    # PHP-CS-Fixer + Rector (dry-run) + PHPStan (level 8) + schema check
composer test     # PHPUnit
composer fix      # auto-fix: PHP-CS-Fixer + Rector
composer fix:all  # style → rector → style (re-settles formatting after Rector)
```

- PHPStan runs at **level 8** with zero errors and an empty baseline: there is
  no `ignoreErrors` entry for a finding of the analysis, only the repo-wide
  `missingType.iterableValue` identifier that the configuration documents. A new
  error is fixed in the code, not listed. The ceiling pass
  (`composer check:stan:ceiling`) runs the same level against the top of the
  supported PHP range.
- Line coverage has a floor of **98.2%** in CI: the `coverage` job measures
  `src/` once with PCOV, on PHP 8.3, and a run under the floor fails the pull
  request (a run exactly on it passes). The floor is the figure the job
  measures — 2721 of 2771 statements — so the gate fails on any drop. Raise it
  when the real figure rises; never lower it to make a red run green. Measure
  locally with `composer test:cov`.
- The floor is **aggregate line coverage**: `covers` attributes are not used to
  narrow it. The `@PhpCsFixer` preset would turn on
  `php_unit_test_class_requires_covers`, which injects a covers marker into any
  test class without one and renders it as `#[CoversNothing]`; PHPUnit then
  discards that test's coverage, so code the suite runs is never credited. The
  rule is off in `.php-cs-fixer.dist.php` — do not turn it back on. A test that
  genuinely exercises nothing under `src/` (a file scan, a reflection-only
  contract) carries `#[CoversNothing]` written by hand, and that is the only way
  the attribute enters this repository. Aggregate coverage does count a line
  that ran without anything asserting on it; the tool for "is this really
  tested" is mutation testing (`mutation: true` in the shared workflow), not a
  narrowed line count.
- PHP-CS-Fixer and Rector must be clean (the dry-run shows no diff).
- `composer check` runs `bin/emit-schemas.php --check`: the committed
  `schema/*.json` are published artifacts and must match `SchemaRegistry`.
  Regenerate with `composer emit:schemas` when you change a wire shape.

### Pull request gates

Besides the checks above, a pull request runs these gates in CI. The check
that the branch rules require is `ci-gate`; it passes only when the gates
that block have passed.

| Gate | What it checks | Blocks the pull request |
| ---- | -------------- | ----------------------- |
| Drift | `composer check:schemas`: the committed `schema/*.json` equal the output of `SchemaRegistry` | yes |
| Schema compat | `bin/schema-compat.php` (`composer check:schema-compat`) compares `schema/*.json` with the same files at the latest published tag and fails on an enum value removed, a new value in a control enum, a `$def` or property removed, a property newly required, a type changed or narrowed, `additionalProperties` tightened or `propertyNames` added. A new `$def`, an optional property, a new value in an open enum or a policy loosened from `control` to `open` passes; `open` to `control` fails. The rules are pinned by the plain JSON vectors in `tests/Fixtures/SchemaCompat/vectors/`, which other implementations of the rules can run too. | yes |
| BC check | the `@api` surface of `src/` against the latest published tag, in the `bc-report` job of `ci`, on every pull request that runs the checks. The mode is `auto`: it reports while the latest tag is a pre-release, and fails the pull request once it is a stable release. On the release pull request the `bc-report-comment` job also posts the report as a comment | yes, from `2.0.0`; until then it reports |
| Dependency audit | the advisories of the installed packages, in the `ci` job: one of severity `critical` or `high` fails, a lower one is reported | yes |
| Purity | every runtime package (in `composer.json` and `composer.lock`) and every imported namespace belongs to the allowlist in `ci.yml`, the package itself or PHP core | yes |
| Release-tag guard | a pull request that changes a workflow file fails while a release of `main` is pending (its Release PR merged and the tag not created yet) | yes |

Pull requests run PHP 8.3 (which also runs the static checks), PHP 8.4 and
the lowest dependency versions. The release pull request and the weekly
schedule run PHP 8.3 to 8.6, with the locked and with the highest dependency
versions.

A break that a release candidate accepts on purpose is listed in
`.github/schema-compat-exceptions.json`, keyed by the tag it was measured
against, one line of reason each. On a pull request, an entry keyed to a tag
that is no longer the latest fails the gate, and so does an entry that matches
no break: remove it when the tag it names is no longer the base. On a push to
`main`, a schedule and a manual run the same entries only print a `::warning::`
annotation and the gate passes, so a release tag does not turn `main` red; after
a release tag the first pull request must clear the exceptions of the previous
base. A break no exception covers fails on every event. The event comes from
`GITHUB_EVENT_NAME` (CI sets it) or `--event=<name>`; an absent or unknown event
is strict, like a pull request. Run the gate locally with the tags fetched
(`git fetch --tags`).

## Commit messages and branch

[Conventional Commits](https://www.conventionalcommits.org/):

```
type(scope): short summary

Longer body when the "why" isn't obvious.
```

- Types: `feat`, `fix`, `refactor`, `perf`, `docs`, `style`, `test`, `build`,
  `ci`, `chore`, `revert` — the set `release-please` maps to CHANGELOG sections.
- One scope per commit, lowercase — the `commit-msg` hook rejects
  comma-separated multi-scope subjects.
- Do not mark a break with `!` or a `BREAKING CHANGE:` footer unless a MAJOR
  window is open (see Versioning below). The hook accepts both markers; the
  version family check rejects them outside a MAJOR window.
- **Never** add `Co-Authored-By` trailers.
- The branch base is **`main`**.

### Versioning (release-please)

Releases are cut **exclusively** by `release-please` from the Conventional
Commit history — there are no manual tags. The family rules are in
https://docs.middag.dev/libraries/reference/versioning-and-compatibility and
the public surface of this lib in [`API-STABILITY.md`](API-STABILITY.md).

Support starts at 2.0.0.

| Commit | Release |
| ------ | ------- |
| `fix:` | PATCH |
| `feat:` | MINOR, per library: only the MAJOR is shared across the family; the maintainers open and close each repository's `2.N` release window |
| `!` or `BREAKING CHANGE:` | only in a MAJOR window, announced by a deprecation in an earlier MINOR where possible |

The family policy (lifecycle, release windows, support) has one normative copy:
<https://docs.middag.dev/libraries/reference/versioning-and-compatibility/>.
In short: the libraries share only the MAJOR, MINOR and PATCH are per library,
and the `php-version-family-check / check` job reads the PR title and every
non-merge commit against the window of this repository. A `feat:` needs an open
`2.N` window (or a MAJOR window), and `!`, `BREAKING CHANGE:` and `Release-As:`
are refused outside an open window. Give each commit the type that matches the
change.

A PR that waits on the check stays open and is kept current by merging `main`
into it, never by rebase or force-push; re-run the check afterwards. A re-run
reads the base of the original event, so a PR opened before a release must
merge `main` in so that the check reads the new version.

## Pull request checklist

1. `declare(strict_types=1);` in every new file.
2. Interfaces in `<Concern>/Contract/` with the `*Interface` suffix; enums in
   `Shared/Enum/`; cross-cutting VOs in `Shared/ValueObject/`.
3. `@api` / `@internal` marked on the surface you touched.
4. New behaviour covered by a test; wire shapes pinned.
5. `composer check && composer test` green (schemas regenerated if a wire shape changed), and `composer check:schema-compat` green when you touched `schema/`.
6. Boundaries respected: no host APIs, nothing renders (data only), the library
   stays agnostic and dependency-free.
7. Conventional Commit, no `Co-Authored-By`, single scope.

## Architecture

The full technical reference — the PageContract system, the concern-first
layout, the three composition levels, and the OSS boundary — lives in the hub:
https://docs.middag.dev/framework/explanation/ui/architecture

## Code of conduct

This project follows the [`CODE_OF_CONDUCT.md`](https://github.com/middag-io/middag-php-ui/blob/main/CODE_OF_CONDUCT.md). By
participating you agree to uphold it.

## Security

Found a security issue? Follow [`SECURITY.md`](https://github.com/middag-io/middag-php-ui/blob/main/SECURITY.md). Please do not open a
public issue for vulnerabilities.

## License

By contributing you agree your contribution is released under the Apache License
2.0, the same license as the project.
