# middag-io/ui documentation

The documentation lives in the hub: https://docs.middag.dev/framework/explanation/ui/overview

The architecture (PageContract system, concern-first layout, composition levels, OSS boundary) is in the hub: https://docs.middag.dev/framework/explanation/ui/architecture

This repository keeps only the [README](../README.md), [API-STABILITY](../API-STABILITY.md) and the decision records:

- [UI-001 — UI contracts are a separate zero-dependency package at the bottom of the stack](decisions/UI-001-zero-dependency-contracts-package.md)
- [UI-002 — A versioned data contract, published as schema](decisions/UI-002-page-contract-composition-model.md)
- [UI-003 — The first-party UI client is React + TypeScript + Inertia + ReUI](decisions/UI-003-first-party-client-stack.md)
- [UI-004 — A server-mode dense_table keeps its state in the query string under its block key](decisions/UI-004-table-state-under-the-block-key.md)
- [UI-005 — A client on another page contract reloads the page: the contract version rides in the Inertia version](decisions/UI-005-contract-version-check.md)
- [UI-006 — A panel action names the record it opens; a panel opened without one is a fixed resource](decisions/UI-006-panel-target-names-its-record.md)
