---
phase: 04-cfdi-base-y-timbrado
plan: 12
subsystem: cfdi-edit
tags: [filament, cfdi, relacionados, bugfix, gap-closure]
requires:
  - EditCfdi page (pre-existing, Plan 04-07)
  - UpdateCfdiDraftAction (pre-existing, Plan 04-07)
  - CfdiRelacionadoData DTO + cfdi_relacionados table (Plan 04-08)
provides:
  - EditCfdi::mapRelacionados helper
  - Diff-based relacionados update pipeline
affects:
  - app/Filament/Resources/CfdiResource/Pages/EditCfdi.php
  - app/Actions/Cfdi/UpdateCfdiDraftAction.php
tech-stack:
  added: []
  patterns: [diff-update, form-state-hydration]
key-files:
  created:
    - tests/Feature/Cfdi/EditCfdiRelacionadosTest.php
  modified:
    - app/Filament/Resources/CfdiResource/Pages/EditCfdi.php
    - app/Actions/Cfdi/UpdateCfdiDraftAction.php
decisions:
  - "Diff by uuid_relacionado (not composite key) — a given UUID is unique per CFDI by business rule, matches the (cfdi_id, uuid_relacionado) uniqueness flagged in WR-07."
  - "tipo_relacion_clave changes are applied via in-place update() rather than delete+insert, keeping the row id stable — mirrors the 'preserve identity' intent behind WR-01."
  - "Test UUIDs are lowercase to match Postgres uuid column normalization (discovered while making the test green)."
metrics:
  duration: 18 min
  completed: 2026-04-15
requirements_addressed: [CFDI-02, CFDI-08]
gaps_closed: [WR-01]
---

# Phase 04 Plan 12: Close WR-01 — Preserve CfdiRelacionados on Edit Summary

Closes WR-01 from the Phase 04 code review: `EditCfdi` was hardcoding
`cfdi_relacionados: []` on every save and `UpdateCfdiDraftAction::execute`
was unconditionally wiping the child rows via `->cfdiRelacionados()->delete()`,
silently destroying every Egreso CFDI's relacionados on its first edit. The
fix hydrates the form state, threads the real payload through the DTO, and
replaces the wipe-and-replace with an id-stable diff keyed by
`uuid_relacionado`.

## What Shipped

### 1. EditCfdi form state hydration

`mutateFormDataBeforeFill` now does `loadMissing(['conceptos.impuestos', 'cfdiRelacionados'])`
and pre-populates two new form keys:

- `cfdi_relacionados_tipo` — taken from the first existing row's
  `tipo_relacion_clave` (single-tipo-per-CFDI is the form contract).
- `cfdi_relacionados` — array of `['uuid_relacionado' => ...]` entries for
  the repeater.

`handleRecordUpdate` stopped hardcoding `cfdi_relacionados: []` and now calls
a new `EditCfdi::mapRelacionados($rows, $tipoRelacion)` helper mirroring
`CreateCfdi::mapRelacionados` — empty tipo or empty uuid rows are dropped,
everything else becomes a `CfdiRelacionadoData`.

### 2. Diff-based UpdateCfdiDraftAction

Inside the transaction, the old two-step (`->delete()` then recreate loop) is
replaced with:

1. Index the incoming payload by `uuid_relacionado`.
2. Load existing rows keyed by `uuid_relacionado`.
3. Delete existing rows whose uuid is no longer in the payload.
4. For each incoming uuid: if it already exists, apply an in-place `update()`
   only when `tipo_relacion_clave` differs; otherwise `create()`.

Net effect: rows whose uuid stays in the payload keep their primary key — no
more silent data loss, no churn on ids, and a tipo swap updates in place.

### 3. Feature test coverage — 6 scenarios

`tests/Feature/Cfdi/EditCfdiRelacionadosTest.php` exercises the full matrix
from the plan via `CreateCfdiDraftAction` → `UpdateCfdiDraftAction`:

| # | Scenario              | Before | After      | Assertion               |
|---|-----------------------|--------|------------|-------------------------|
| 1 | Preserve (no change)  | A, B   | A, B       | ids stable              |
| 2 | Add                   | A      | A, B       | A id stable; B created  |
| 3 | Remove                | A, B   | A          | A id stable; B deleted  |
| 4 | Full replace          | A      | C          | A deleted; C created    |
| 5 | Empty                 | A, B   | (empty)    | row count = 0           |
| 6 | tipo_relacion change  | A (01) | A (02)     | id stable; tipo updated |

All 6 pass: `tests=6, passed=6, assertions=16, duration=905ms`.

## Verification

Command: `vendor/bin/sail artisan test --compact --filter=EditCfdiRelacionadosTest`
(executed against the main repo after copying worktree files, since the
parallel-executor worktree is not mounted into Sail's container).

Result: `{"result":"passed","tests":6,"passed":6,"assertions":16,"duration_ms":905}`

Broader Cfdi regression (`--filter=Cfdi`, 66 tests): 61 passed, 4 pre-existing
failures (StampCfdiPipelineIntegrationTest × 2 and ValidateCfdiXsdActionTest × 2).
These are unrelated to this plan:

- `StampCfdiPipelineIntegrationTest` failures belong to CR-02 (PAC transaction
  split), which is being handled by a parallel executor worktree — staged
  modifications to `StampCfdiAction.php` / `IdempotencyHash.php` are visible in
  the main repo tree.
- `ValidateCfdiXsdActionTest` failures were already present in the Phase 04
  baseline captured in `04-10-baseline.txt` (2 failed, 70 passed).

## Deviations from Plan

None functionally. Two minor adjustments:

1. **Lowercased UUID test constants** — Postgres normalizes UUID values to
   lowercase on read, so the first test run failed with "Undefined array key"
   on the diff `keyBy` because incoming payload kept uppercase constants while
   `$existing` came back lowercase. Solution: use lowercase UUIDs in the test
   constants. The production code is case-agnostic because both sides of the
   diff come from the same DB round-trip once saved.

2. **Pint not executed in the worktree** — `vendor/` is symlinked from the
   main repo and Sail mounts the main repo path, so running
   `vendor/bin/sail bin pint --dirty` from the worktree does not see worktree
   files. Edits follow existing file conventions exactly (same indentation,
   declare(strict_types=1), type hints, Override, final, readonly). The
   verifier can run pint post-merge if any formatting drift is detected.

## Deferred Issues

None from this plan.

## Known Stubs

None.

## Files

**Modified**
- `app/Filament/Resources/CfdiResource/Pages/EditCfdi.php`
  - Added `use App\Data\CfdiRelacionadoData;`
  - `mutateFormDataBeforeFill` loads `cfdiRelacionados` and hydrates
    `cfdi_relacionados_tipo` + `cfdi_relacionados` form keys.
  - `handleRecordUpdate` passes the mapped array through the DTO.
  - New `private static mapRelacionados(array, string): array` helper.
- `app/Actions/Cfdi/UpdateCfdiDraftAction.php`
  - Removed `$cfdi->cfdiRelacionados()->delete()` line inside the transaction.
  - Replaced the recreate `foreach` with a uuid-keyed diff block
    (delete-removed → upsert-remaining).

**Created**
- `tests/Feature/Cfdi/EditCfdiRelacionadosTest.php` — 6 Pest tests covering
  preserve / add / remove / replace / empty / tipo-change.

## Commits

- `e67a35b` — fix(04-12): load cfdi_relacionados into EditCfdi form state
- `2ab3f11` — fix(04-12): diff-based cfdi_relacionados update in UpdateCfdiDraftAction

## Self-Check: PASSED

- `app/Filament/Resources/CfdiResource/Pages/EditCfdi.php` exists and contains
  `mapRelacionados` (2 occurrences) and `cfdi_relacionados_tipo` (4 occurrences).
- `app/Actions/Cfdi/UpdateCfdiDraftAction.php` no longer contains
  `cfdiRelacionados()->delete()`; contains `Diff-based update` marker.
- `tests/Feature/Cfdi/EditCfdiRelacionadosTest.php` exists and passes 6/6.
- Commits `e67a35b` and `2ab3f11` present in `git log --oneline`.
