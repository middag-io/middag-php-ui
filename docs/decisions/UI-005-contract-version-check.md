---
title: 'A client on another page contract reloads the page: the contract version rides in the Inertia version'
status: accepted
date: 2026-12-15
last-updated: 2026-12-15
lang: en
domains: [ui, frontend, wire]
deciders: [leadership]
decision: 'The page contract version is checked the way Inertia checks the asset version: every page carries a version made of the contract version and the client build ({contract}.{build}), the client sends it on every request, and a mismatch answers 409 Conflict so the client reloads the whole page. The server keeps one contract version; negotiation is rejected. The first-party client also reloads once when a contract arrives with a version it does not know, and renders the invalid-contract diagnostic if the same version comes back. This is an integrity check, not a security boundary.'
related: [UI-002, UI-003]
supersedes: []
enforced_by:
  mdgstan: []
  docs: []
---

# UI-005: A client on another page contract reloads the page: the contract version rides in the Inertia version

## Context

Every envelope carries a literal contract version (`ContractEnvelopeInterface::VERSION`, `version` on the page and on a fragment). The first-party client validates the page against the schema generated for that version. Until now, a page with another version failed that validation and the user saw the invalid-contract diagnostic, with no way back except a manual reload.

A mismatch happens around a deploy. A browser holds a page and a bundle from before the deploy, and its next visit reaches a server that emits a newer contract. The Inertia protocol already handles the same case for the build: the server compares the `X-Inertia-Version` the client sends with its own version and answers a stale `GET` visit with `409 Conflict` and `X-Inertia-Location`, and the client reloads the whole page. Until this record, the version compared was the build alone (a manual version, the md5 of the bundle, or `dev`), so a contract change that left the build part unchanged did not mark a held page stale.

## Considered Options

1. Negotiation: the client announces the contract versions it understands, and the server keeps more than one and emits the one the client asks for. Every builder and every schema would exist in several versions at once, for a window that only lasts until the next reload.
2. A separate header for the contract version, with its own check. A second mechanism beside the one the protocol already has, with the same outcome.
3. Put the contract version into the Inertia version and keep the protocol's check. ← chosen

## Decision

### On the wire

- The Inertia version is `{contract}.{build}`: `ContractEnvelopeInterface::VERSION`, a dot, then the build part (the manual version, the md5 of the bundle, or `dev`). The page's `version` and the `X-Inertia-Version` header carry it on every response.
- The client sends it back on every visit (the Inertia client does so already). A `GET` visit whose version differs, in either part, answers `409 Conflict` with `X-Inertia-Location`, and the client reloads the whole page. Other methods are not checked, as the protocol says; the redirect after a write lands on a `GET`.
- The server keeps one contract version. A client on another one is refreshed, never served a page in its own version.

### In the first-party client

- The 409 reload refreshes the page, not the bundle. When the bundle itself does not know the server's contract (the library upgraded on the server without a rebuild of the client, or a page served from a stale cache), the client guards on its own: a contract whose `version` is a string the client does not know reloads the page once. A guard in session storage, per version, stops a second reload; when the same version arrives again, the client renders the invalid-contract diagnostic instead of looping.
- A missing or non-string version is a malformed contract: no reload, the diagnostic.

### What it is not

An integrity check, not a security boundary. The server validates every action whatever the client sends, and both ends stay compatible by CI: the contract golden on the client and the schema compatibility gate here.

### Where it is enforced

- **The framework.** `InertiaVersionManager::getVersion()` composes `{contract}.{build}` in `middag-io/framework`; every emitter and the 409 checks of `InertiaResponse` and `InertiaResponseListener` read it. Tests cover a contract change with the same build, a build change with the same contract, and a client that sends the build alone.
- **The client.** `@middag-io/react` (`ContractPage` and its contract version guard) reloads once per unknown version and then renders the diagnostic. Its tests cover the known version, one reload per unknown version, the guard cleared by the known version, and a malformed version.

## Consequences

- A user who keeps a tab open across a deploy that changes the contract sees one full reload instead of an error panel.
- `X-Inertia-Version` and the page's `version` change format, for example `2.9f1c…` instead of `9f1c…`. The value stays opaque to the client. A consumer test that asserts a literal version changes with it; the framework lists this under its 2.0.0 consumer breaks.
- A contract bump now also invalidates every held page, even when the build part would not have changed.
- In one PHP process that loads two copies of this library (two plugins, each with its own), one copy decides `VERSION` for the process. The check neither detects nor fixes that mix, which the family already treats as unsupported.
