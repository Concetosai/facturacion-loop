---
phase: 04-cfdi-base-y-timbrado
plan: 14
subsystem: cfdi
tags: [cfdi, pac, finkok, filament, observability, gap-closure]
requires: [04-13]
provides: [IN-01, IN-02, IN-03, IN-04]
affects:
  - app/Data/CfdiDataMapper.php
  - app/Data/CfdiData.php
  - app/Actions/Cfdi/AssignFolioAction.php
  - app/Services/Pac/Finkok/FinkokFaultMapper.php
  - app/Filament/Resources/CfdiResource.php
tech-stack:
  added: []
  patterns: [structured-logging, query-guard]
key-files:
  created: []
  modified:
    - app/Data/CfdiDataMapper.php
    - app/Data/CfdiData.php
    - app/Actions/Cfdi/AssignFolioAction.php
    - app/Services/Pac/Finkok/FinkokFaultMapper.php
    - app/Filament/Resources/CfdiResource.php
    - tests/Feature/Cfdi/AssignFolioActionTest.php
    - tests/Feature/Pac/FinkokPacServiceTest.php
    - tests/Feature/Filament/CfdiResource/CreateCfdiTest.php
decisions:
  - "Kept `exportacion='01'` hardcoded and left greppable `TODO(phase-05)` markers in both DTO and mapper so export-CFDI work is discoverable without schema churn."
  - "`AssignFolioAction` surfaces inactive-serie attempts as `ModelNotFoundException` (same shape the caller already handles for missing serie) instead of a bespoke exception."
  - "Non-307 Finkok alerts are logged at `warning` level but never thrown — successful stamps with advisory alerts must still succeed."
metrics:
  tasks: 5
  files_modified: 8
  commits: 5
---

# Phase 04 Plan 14: Info-level cleanup (IN-01..IN-04) Summary

Close the four Info-level findings from `04-REVIEW.md` that were deferred out of plan 04-13: observability and field-coverage polish that improves Phase 04 without blocking it.

## Gaps Closed

### IN-01 — Hardcoded `exportacion='01'` flagged for Phase 05

- `app/Data/CfdiDataMapper.php:84-86` — TODO marker precedes the hardcoded literal.
- `app/Data/CfdiData.php:41-43` — TODO marker precedes the default property value.
- No behavior change. The marker is greppable via `rg "TODO\(phase-05\)"`.
- **Commit:** `a153c34`

### IN-02 — `AssignFolioAction` refuses inactive series

- `app/Actions/Cfdi/AssignFolioAction.php:18` adds `->where('activo', true)` inside the locked read. Inactive-serie attempts now surface as `ModelNotFoundException`, matching the existing missing-serie path.
- Test additions in `tests/Feature/Cfdi/AssignFolioActionTest.php`:
  - `it('assigns a folio from an active serie')` — happy path
  - `it('refuses to assign a folio from an inactive serie')` — `->throws(ModelNotFoundException::class)`
- **Commit:** `df73072`

### IN-03 — Non-307 Finkok alerts are logged

- `app/Services/Pac/Finkok/FinkokFaultMapper.php` now calls `logNon307Alerts()` before any early return. Every alert whose `errorCode()` is not `307` is emitted via `Log::warning('Finkok alert', ['code' => ..., 'message' => ...])`. The 307 recovery path is untouched, and successful stamps carrying advisory alerts still return normally.
- Test: `tests/Feature/Pac/FinkokPacServiceTest.php` — `it('logs non-307 Finkok alerts as warnings without throwing')` uses `Log::spy()` and `Log::shouldHaveReceived('warning')` to assert the 801 alert is forwarded while the stamp still succeeds.
- **Commit:** `8767e1c`

### IN-04 — `no_identificacion` exposed on conceptos repeater

- `app/Filament/Resources/CfdiResource.php` — optional `TextInput::make('no_identificacion')->maxLength(100)->label('No. identificación')` placed between `clave_unidad` and `descripcion`.
- The underlying column (`database/migrations/2026_04_16_100002_create_cfdi_conceptos_table.php:19`), model fillable (`app/Models/CfdiConcepto.php:20`), and DTO (`app/Data/CfdiConceptoData.php:21`) already supported the field — no migration or DTO change needed.
- Test: `tests/Feature/Filament/CfdiResource/CreateCfdiTest.php` — `it('persists no_identificacion from the conceptos repeater')` fills the field and asserts it persists on the created `CfdiConcepto`.
- **Commit:** `83a2bd3`

## Deviations from Plan

None. Plan executed exactly as written.

## Test Results

Tests are executed post-merge by the orchestrator (worktree executor has no `vendor/` of its own). Syntax linted with `php -l` on every modified file. Expected baseline: two pre-existing reds in `ValidateCfdiXsdActionTest` (offline XSD bundle deferred; tracked in `04-10-baseline.txt`). Any new red is a regression to be investigated before merge.

### Pint

Deferred to the orchestrator’s post-merge `pint --dirty` run — the worktree has no Composer install. All touched files follow existing formatting conventions (strict types, final classes, typed properties).

## Commits

| Task | Commit    | Title                                                           |
| ---- | --------- | --------------------------------------------------------------- |
| 1    | `a153c34` | docs(04-14): flag hardcoded exportacion default for phase 05 (IN-01) |
| 2    | `df73072` | fix(04-14): filter AssignFolioAction by activo serie (IN-02)    |
| 3    | `8767e1c` | feat(04-14): log non-307 Finkok alerts for observability (IN-03) |
| 4    | `83a2bd3` | feat(04-14): expose no_identificacion on conceptos repeater (IN-04) |
| 5    | (this)    | docs(04-14): summary for info-level cleanup plan (IN-01..IN-04) |

## Self-Check

All required greppable artifacts verified:

- `rg "TODO\(phase-05\)" app/Data/CfdiData.php app/Data/CfdiDataMapper.php` → matches in both files
- `rg "where\('activo', true\)" app/Actions/Cfdi/AssignFolioAction.php` → present
- `rg "Finkok alert" app/Services/Pac/Finkok/FinkokFaultMapper.php` → present
- `rg "no_identificacion" app/Filament/Resources/CfdiResource.php` → present

## Self-Check: PASSED
