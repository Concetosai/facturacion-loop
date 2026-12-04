---
phase: 04-cfdi-base-y-timbrado
plan: 11
subsystem: cfdi-stamping-orchestrator
tags: [cfdi, pac, idempotency, rollback-safety, filament]
requires:
  - 04-10 (cfdiutils v3 baseline)
provides:
  - Three-phase StampCfdiAction (CR-02 closure)
  - Deterministic IdempotencyHash across retries (WR-05 closure)
  - Filament Timbrar action free of status pre-mutation (CR-01 closure)
affects:
  - app/Actions/Cfdi/StampCfdiAction.php
  - app/Services/Pac/Support/IdempotencyHash.php
  - app/Filament/Resources/CfdiResource.php
tech-stack:
  added: []
  patterns:
    - Three-phase orchestrator (short tx → no-tx → short tx)
    - Event-listener-based test fault injection (Cfdi::saving)
    - Refresh-before-markFailed to drop in-memory dirty attrs on rollback
key-files:
  created:
    - .planning/phases/04-cfdi-base-y-timbrado/04-11-results.txt
  modified:
    - app/Actions/Cfdi/StampCfdiAction.php
    - app/Services/Pac/Support/IdempotencyHash.php
    - app/Filament/Resources/CfdiResource.php
    - tests/Feature/Pac/IdempotencyHashTest.php
    - tests/Feature/Cfdi/StampCfdiPipelineIntegrationTest.php
    - tests/Feature/Filament/CfdiResource/StampCfdiActionTest.php
decisions:
  - Fecha is locked at first assignment; retries never reassign it.
  - Folio is locked at first assignment; retries never reassign it (preserves serie continuity on post-PAC failure).
  - IdempotencyHash derives from emisor_rfc|receptor_rfc|serie|folio|fecha|total|moneda|tipo_comprobante — stable across retries.
  - catch-blocks in StampCfdiAction call refresh() before markFailed so Phase-4 in-memory dirty attrs (uuid/sello_sat) are not accidentally persisted alongside Failed status.
  - Phase 4 failure test uses Cfdi::saving event listener to inject a simulated fault — simpler and more deterministic than DB constraint violation gymnastics.
metrics:
  duration: 18m
  tasks_completed: 4
  files_created: 1
  files_modified: 6
  completed_date: 2026-04-15
requirements_addressed: [CFDI-01, CFDI-02, PAC-01, PAC-02, PAC-05]
gaps_closed: [CR-01, CR-02, WR-05]
---

# Phase 04 Plan 11: Three-phase stamping orchestrator + deterministic idempotency

Three-phase StampCfdiAction refactor that moves the Finkok PAC round-trip out of any DB transaction, locks folio/fecha on first assignment, and aligns the IdempotencyHash with stable business-key inputs so retries reliably dedup via `recoverStamped`.

## What changed

### CR-02 closure — StampCfdiAction is now a three-phase orchestrator

`app/Actions/Cfdi/StampCfdiAction.php` no longer wraps the entire pipeline in a single DB transaction. The flow is now:

1. **Phase 1 (short tx):** validate CSD, assign folio/fecha/csd_id only if still null, transition Draft→Pending. `invoice_series.lockForUpdate` acquired by `AssignFolioAction` is released when this tx commits — the lock is NOT held across the Finkok round-trip.
2. **Phase 2 (no tx):** rebuild the sealed XML, compute the idempotency hash, persist both.
3. **Phase 3 (no tx):** invoke `pac->stamp()`; on `CfdiAlreadyStampedException` fall back to `recoverStamped()`.
4. **Phase 4 (short tx):** persist UUID, sello_sat, fecha_timbrado, xml_stamped, transition to Stamped.

On any failure (PacException OR Phase-4 persistence throw), the model is `refresh()`-ed before calling `markFailed` so in-memory dirty attrs (uuid, sello_sat) from a partially-attempted Phase-4 do not leak into the Failed row.

`grep -c "DB::transaction" app/Actions/Cfdi/StampCfdiAction.php` → **2**. Neither transaction wraps `pac->stamp`.

### WR-05 closure — IdempotencyHash is deterministic across retries

`app/Services/Pac/Support/IdempotencyHash.php` no longer references `xml_pre_stamp` (which changes every retry) and now derives from eight stable inputs:

```
emisor_rfc | receptor_rfc | invoice_serie_id | folio | fecha | total | moneda | tipo_comprobante
```

This guarantees that a retry after a post-PAC crash hits Finkok with the SAME hash as the original attempt, so `recoverStamped` is a reliable dedup path. Tested with 6 cases in `tests/Feature/Pac/IdempotencyHashTest.php`.

### CR-01 closure — Filament Timbrar no longer pre-mutates status

`app/Filament/Resources/CfdiResource.php` row action `timbrar` dropped the `$record->update(['status' => CfdiStatus::Pending])` line. The action now only dispatches `StampCfdiJob` and shows the notification. `StampCfdiAction` owns the Draft→Pending transition in Phase 1.

## Rollback safety tested

`StampCfdiPipelineIntegrationTest` now covers (in addition to the pre-existing happy path, 307 recovery, and PAC-communication-failure cases):

- **Tx level isolation:** a spy PAC asserts `DB::transactionLevel()` at the moment `stamp()` is invoked equals the test-harness baseline — i.e. StampCfdiAction adds zero nested transactions around the PAC call.
- **Phase 4 rollback safety:** a `Cfdi::saving` event listener throws when status transitions to Stamped, simulating a crashed/constraint-violating Phase-4 save. After the throw: folio PERSISTED, fecha PERSISTED, uuid NULL, status Failed.
- **Retry stability:** after a successful first attempt, manually force status=Failed and re-invoke execute(). The retry does NOT reassign folio or fecha, computes the SAME idempotency hash, and completes to Stamped via the PAC happy path.

## Test suite status

Full Phase 04 filter `'Cfdi|Pac|Finkok|Stamp|Folio|Invoice'` (captured in `04-11-results.txt`):

- **76 passed**, 1 skipped, 2 failed.
- Previously-red orchestrator tests (StampCfdiPipelineIntegrationTest retry/rollback/tx-level cases) are now GREEN.
- The 2 remaining reds are `ValidateCfdiXsdActionTest` — pre-existing, explicitly deferred per `04-10-baseline.txt` (the CFDI 4.0 XSD references remote SAT schemas over HTTP; needs an offline XSD bundle tracked as a separate deferred item). Out of scope for 04-11.
- Pint: clean (`--dirty` run returned pass).

## Commits

- `b54a4c4` fix(04-11): make IdempotencyHash deterministic across retries
- `70b3487` fix(04-11): split StampCfdiAction into three-phase orchestrator
- `598452b` fix(04-11): remove status pre-mutation from CfdiResource Timbrar action
- `2d0505a` test(04-11): update Filament action test + capture Phase 04 suite results

## Deviations from Plan

### Auto-fixed Issues

**1. [Rule 1 — Bug] markFailed persisted Phase-4 in-memory dirty attrs**
- **Found during:** Task 2 integration test (Phase-4 rollback case)
- **Issue:** When Phase 4 throws mid-`save()` (after UUID/sello_sat are assigned in memory but before DB write), the catch-block's `markFailed->execute()` calls `$cfdi->update(['status' => Failed, ...])`. Eloquent's `update()` persists ALL dirty attributes, so the uuid/sello_sat from the failed Phase-4 ended up on the Failed row — violating the "uuid STILL NULL after post-PAC failure" invariant from the plan.
- **Fix:** `refresh()` the model before calling `markFailed` in both catch blocks so the in-memory dirty attrs are discarded and only `status`/`error_message` are written.
- **Files modified:** `app/Actions/Cfdi/StampCfdiAction.php`
- **Commit:** 70b3487

**2. [Rule 3 — Blocking] Phase-4 failure injection via model events**
- **Found during:** Task 2 integration test
- **Issue:** Plan suggested mocking `save()` to throw on the Stamped-transition save, but Eloquent models are final in this codebase and can't be partially mocked cleanly. Tried forcing a long UUID to trigger a column constraint error; postgres accepted it silently.
- **Fix:** Use a `Cfdi::saving` event listener that throws when status === Stamped, and flush listeners in `finally`. Deterministic and contained.
- **Files modified:** `tests/Feature/Cfdi/StampCfdiPipelineIntegrationTest.php`
- **Commit:** 70b3487

**3. [Rule 1 — Bug] Stale test asserted pre-Pending state in Filament action**
- **Found during:** Task 4 full-suite run
- **Issue:** `tests/Feature/Filament/CfdiResource/StampCfdiActionTest.php` asserted `$cfdi->fresh()->status === Pending` after Timbrar click. After CR-01 fix the status correctly remains Draft (StampCfdiAction owns the transition via Phase 1).
- **Fix:** Updated the assertion to `Draft` and renamed the test to reflect the new contract.
- **Files modified:** `tests/Feature/Filament/CfdiResource/StampCfdiActionTest.php`
- **Commit:** 2d0505a

### Architectural changes
None.

### Authentication gates
None.

## Deferred Issues

- **ValidateCfdiXsdActionTest (2 reds):** pre-existing, tracked in `04-10-baseline.txt`. Root cause is the CFDI 4.0 XSD's remote SAT schema imports with `LIBXML_NONET`. Fix path is a separate bundled offline XSD chain or delegation to cfdiutils' `XmlResolver`. NOT a CR-01/CR-02 gate.

## Self-Check: PASSED

- `app/Actions/Cfdi/StampCfdiAction.php` — contains exactly 2 `DB::transaction` matches; `pac->stamp` present outside any transaction closure.
- `app/Services/Pac/Support/IdempotencyHash.php` — no `xml_pre_stamp` reference.
- `app/Filament/Resources/CfdiResource.php` — no `CfdiStatus::Pending` write in the timbrar closure.
- `.planning/phases/04-cfdi-base-y-timbrado/04-11-results.txt` — captured with 76 passed / 2 deferred reds.
- Commits `b54a4c4`, `70b3487`, `598452b`, `2d0505a` all exist in this worktree branch.
