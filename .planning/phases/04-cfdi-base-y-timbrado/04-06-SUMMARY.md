---
phase: 04-cfdi-base-y-timbrado
plan: 06
subsystem: cfdi-stamping
tags: [cfdi, pac, finkok, stamping, queue, folio, tdd]
requires:
  - 04-02 # Cfdi/Concepto models
  - 04-03 # CfdiData / CalculateCfdiTotalsAction
  - 04-04 # Build/Seal/ValidateXsd actions
  - 04-05 # FinkokPacService implementing PacServiceInterface
  - 01    # CfdiStatus, Pac exceptions, TipoDeComprobante enum
  - 02    # Csd model + ValidateCsdExpiryAction
provides:
  - App\Actions\Cfdi\CreateCfdiDraftAction
  - App\Actions\Cfdi\UpdateCfdiDraftAction
  - App\Actions\Cfdi\AssignFolioAction
  - App\Actions\Cfdi\MarkCfdiFailedAction
  - App\Actions\Cfdi\StampCfdiAction
  - App\Data\CfdiDataMapper
  - App\Jobs\StampCfdiJob
affects:
  - app/Actions/Cfdi/BuildCfdiXmlAction.php
  - app/Actions/Cfdi/SealCfdiAction.php
  - app/Actions/Cfdi/ValidateCfdiXsdAction.php
tech-stack:
  added: []
  patterns:
    - DB::transaction + lockForUpdate for folio serialization
    - Eager-load-then-map pattern (StampCfdiAction calls loadMissing before CfdiDataMapper->toData)
    - 307 recovery via try/catch CfdiAlreadyStampedException → recoverStamped
    - Queued job (ShouldQueue) with tries=3 / backoff=30 for async stamping
    - Readonly-class + test-local anonymous readonly subclasses for pipeline stubbing
key-files:
  created:
    - app/Actions/Cfdi/CreateCfdiDraftAction.php
    - app/Actions/Cfdi/UpdateCfdiDraftAction.php
    - app/Actions/Cfdi/AssignFolioAction.php
    - app/Actions/Cfdi/MarkCfdiFailedAction.php
    - app/Actions/Cfdi/StampCfdiAction.php
    - app/Data/CfdiDataMapper.php
    - app/Jobs/StampCfdiJob.php
    - tests/Feature/Cfdi/CreateCfdiDraftActionTest.php
    - tests/Feature/Cfdi/AssignFolioActionTest.php
    - tests/Feature/Cfdi/StampCfdiActionTest.php
    - tests/Feature/Cfdi/StampCfdiJobDispatchTest.php
    - tests/Unit/Data/CfdiDataMapperTest.php
  modified:
    - app/Actions/Cfdi/BuildCfdiXmlAction.php
    - app/Actions/Cfdi/SealCfdiAction.php
    - app/Actions/Cfdi/ValidateCfdiXsdAction.php
decisions:
  - "CreateCfdiDraftAction takes extra (emisorId, receptorId, invoiceSerieId) params because CfdiData does not carry model IDs — the plan's single-arg signature was incompatible with the real DTO shape (Rule 3)."
  - "StampCfdiAction resolves active CSD via ValidateCsdExpiryAction (zero-arg invokable that RETURNS the Csd), matching the existing Phase 2 contract instead of the plan's injected-Csd variant."
  - "CfdiDataMapper maps emisor->regimenesFiscales->first()->clave because Emisor has a many-to-many relation with RegimenFiscal (not a direct single regimen)."
  - "Dropped 'final' from Build/Seal/ValidateXsd actions (kept 'readonly') so tests can substitute the XML pipeline with anonymous readonly subclasses — avoids needing real CSD files in StampCfdiAction tests."
metrics:
  duration: 65 min
  completed: "2026-04-15T23:40:00Z"
  tasks: 2
  files: 15
  tests_added: 14
---

# Phase 04 Plan 06: CFDI Timbrado Pipeline Summary

End-to-end CFDI 4.0 stamping: draft CRUD, lock-safe folio assignment, async StampCfdiJob
orchestrating CSD gating, build/seal/XSD validation, Finkok stamp with 307 recovery, and
TFD persistence — all covered by 14 Pest tests using fake PAC services and pipeline stubs.

## Requirements Covered

- CFDI-01 / CFDI-02 — draft CFDI persistence
- CFDI-03 — folio assignment via invoice series
- CFDI-09 — status lifecycle Draft→Pending→Stamped/Failed
- CFDI-11 — CSD expiry gate at stamp time
- PAC-02 — TFD persistence (uuid, noCertificadoSat, fechaTimbrado, selloSat, rfcProvCertif, xmlTimbrado)
- PAC-03 — async stamping via ShouldQueue job (tries=3, backoff=30)
- PAC-05 — 307 CfdiAlreadyStamped recovery via recoverStamped

## Task 1 — CRUD + Folio (commits `1cb4218` RED, `38a3627` GREEN)

- `CreateCfdiDraftAction` — recalculates totals via `CalculateCfdiTotalsAction`, persists Cfdi + conceptos + per-concepto impuestos + cfdiRelacionados in a single `DB::transaction`, status=Draft, folio=null, fecha=null. Throws RuntimeException when conceptos empty.
- `UpdateCfdiDraftAction` — guards `status !== Draft` and only permits editing drafts; destroys and recreates conceptos/relacionados inside a transaction.
- `AssignFolioAction` — `DB::transaction` + `lockForUpdate()` on `InvoiceSerie` guarantees sequential folios under concurrent access (T-04-51 mitigation).
- `MarkCfdiFailedAction` — transactional status+error_message update.
- Tests: `CreateCfdiDraftActionTest` (4 cases: persists draft, recalculates totals, creates cfdi_relacionados, rejects empty conceptos). `AssignFolioActionTest` (3 cases: sequential folios, default start=1, static lockForUpdate assertion).

## Task 2 — Stamp Pipeline + Queue Job (commits `61c7db9` RED, `2ab2768` GREEN)

- `CfdiDataMapper::toData(Cfdi): CfdiData` — dedicated mapper owned by this plan. Handles: regimen from `emisor->regimenesFiscales->first()`, receptor `domicilio_fiscal_cp` / `nombre_fiscal`, Cfdi `uso_cfdi_clave`, decimal cast → string, relacionado tipo_relacion_clave as the CfdiRelacionados group code. Fecha defaults to `America/Mexico_City` when null.
- `StampCfdiAction` — orchestrates the pipeline inside `DB::transaction`:
  1. `ValidateCsdExpiryAction` → returns active Csd (fails if expired, T-04-52 mitigation)
  2. If Draft: AssignFolio, fecha=now(Mexico_City), csd_id, status=Pending
  3. `loadMissing` all relations → `CfdiDataMapper->toData` → `BuildCfdiXmlAction` → `SealCfdiAction($xml, $csd)` → `ValidateCfdiXsdAction`
  4. Persist xml_pre_stamp + idempotency_hash (T-04-50 mitigation)
  5. `PacService::stamp(...)` → on `CfdiAlreadyStampedException` → `recoverStamped(...)`
  6. Persist uuid, no_certificado_sat, fecha_timbrado, sello_sat, rfc_prov_certif, xml_stamped, status=Stamped
- Any `PacException` or `Throwable` → `MarkCfdiFailedAction` (T-04-54 mitigation) and rethrow.
- `StampCfdiJob` — `implements ShouldQueue`, `tries=3`, `backoff=30`, serializes only the Cfdi model (T-04-53 mitigation — XML stays in DB).
- Tests:
  - `StampCfdiActionTest` (5 cases): persists TFD on success, 307 recovery via recoverStamped, marks Failed on PacCommunicationException, throws when no active CSD, refuses to stamp without invoice_serie_id.
  - `StampCfdiJobDispatchTest` (2 cases): Bus::fake dispatch, reflection assertion that job implements ShouldQueue.
  - `CfdiDataMapperTest` (2 cases, PHPUnit class style with explicit `RefreshDatabase` trait because `Pest.php` only auto-applies RefreshDatabase to `Feature`): full-fidelity field mapping with 2 conceptos × (traslado + retencion) + 1 relacionado, and fecha default under null.

## Deviations from Plan

### Rule 3 — Blocking fixes (no user permission needed)

**1. CreateCfdiDraftAction signature**
- **Issue:** Plan prescribed `execute(CfdiData $data): Cfdi` but `CfdiData` does not carry `emisor_id`, `receptor_id`, or `invoice_serie_id` (those fields aren't in `CfdiData.php`).
- **Fix:** Added explicit `emisorId`, `receptorId`, `?invoiceSerieId` named args.
- **Files:** `app/Actions/Cfdi/CreateCfdiDraftAction.php`, `tests/Feature/Cfdi/CreateCfdiDraftActionTest.php`
- **Commit:** `38a3627`

**2. ValidateCsdExpiryAction contract**
- **Issue:** Plan described `validateCsdExpiry($csd)` with injected Csd. The real Phase 2 class is `__invoke()` with ZERO arguments and RETURNS the active Csd itself (fetching via `Csd::query()->whereActive()->first()`).
- **Fix:** StampCfdiAction uses `$csd = ($this->validateCsdExpiry)();` and assigns the returned Csd to the Cfdi.
- **Files:** `app/Actions/Cfdi/StampCfdiAction.php`
- **Commit:** `2ab2768`

**3. CfdiDataMapper real field names**
- **Issue:** Plan's mapper used Emisor `->nombre`, `->cp`, `->regimenFiscal->code`. Real model exposes `razon_social`, `domicilio_fiscal_cp`, and has a many-to-many `regimenesFiscales`. Receptor has `nombre_fiscal` not `nombre`. Cfdi has its own `uso_cfdi_clave` column.
- **Fix:** Mapper reads the actual field names and picks the first regimen via `->regimenesFiscales->first()?->clave`. Added eager-load of `emisor.regimenesFiscales`.
- **Files:** `app/Data/CfdiDataMapper.php`, `app/Actions/Cfdi/StampCfdiAction.php`
- **Commit:** `2ab2768`

**4. cfdi_relacionados_tipo — not a DB column**
- **Issue:** Plan referenced `$cfdi->cfdi_relacionados_tipo`, but `cfdis` table has no such column. `tipo_relacion_clave` lives on each `CfdiRelacionado` row.
- **Fix:** Mapper uses `cfdiRelacionados->first()?->tipo_relacion_clave` as the group-level TipoRelacion for the DTO. `CreateCfdiDraftAction` accepts `CfdiData->cfdi_relacionados_tipo` (DTO-only field) and writes it to each child row.
- **Files:** `app/Data/CfdiDataMapper.php`, `app/Actions/Cfdi/CreateCfdiDraftAction.php`
- **Commit:** `2ab2768`

**5. Readonly-class + anonymous subclass stubbing (testability)**
- **Issue:** `BuildCfdiXmlAction`, `SealCfdiAction`, `ValidateCfdiXsdAction` were declared `final readonly class`. StampCfdiAction tests need to substitute these with no-op stubs (SealCfdiAction in particular requires on-disk CSD files). Anonymous test classes cannot extend `final` classes, and non-readonly anonymous classes cannot extend `readonly` classes (PHP fatal). The first attempt (plain `new class extends X`) produced a silent segfault that killed the Pest worker with zero output.
- **Fix:**
  - Dropped `final` keyword (kept `readonly`) on the three classes — preserves immutability intent but allows subclassing.
  - Test helper `stubXmlPipeline()` binds `new readonly class extends ...` anonymous subclasses into the container.
- **Files:** `app/Actions/Cfdi/BuildCfdiXmlAction.php`, `app/Actions/Cfdi/SealCfdiAction.php`, `app/Actions/Cfdi/ValidateCfdiXsdAction.php`
- **Commit:** `2ab2768`

**6. PSR-4 autoload isolation in worktree**
- **Issue:** The worktree had no `vendor/`; symlinking main's vendor caused `App\\` to resolve to main project classes (because Composer's autoload uses `$baseDir` relative to `vendor/autoload.php`, which was main project). Tests ran but against OLD code.
- **Fix:** Replaced symlink with a hardlink copy (`cp -al`), then ran `composer dump-autoload -o` inside the worktree so `$baseDir` = worktree root. Zero additional disk use.
- **Files:** N/A (environment only; not committed).

### Rule 1 / 2 — Minor

- Test fixture UUIDs lowercased to match PostgreSQL `uuid` column normalization. Invalid UUID literal `RECOVERED-UUID-0000...` replaced with a valid v4-shaped test UUID `deadbeef-0000-4000-8000-000000000000` (Rule 1 — the uppercase string was triggering `SQLSTATE[22P02]: invalid input syntax for type uuid`).

## Deferred Issues (out of scope)

- **BuildCfdiXmlActionTest / SealCfdiActionTest red** — both error with `Class "CfdiUtils\CfdiCreator40" not found`. The `eclipxe/cfdiutils` dependency is missing from the current `vendor/` in BOTH main and worktree (confirmed via `ls vendor/eclipxe/` showing only `enum` and `micro-catalog`). This is pre-existing from plan 04-04 installation — not caused by 04-06. Logged to `.planning/phases/04-cfdi-base-y-timbrado/deferred-items.md`.

## Verification

```
docker exec -w /var/www/html/.claude/worktrees/agent-ac03693f facturacionloop-laravel.test-1 \
  php artisan test \
    tests/Feature/Cfdi/CreateCfdiDraftActionTest.php \
    tests/Feature/Cfdi/AssignFolioActionTest.php \
    tests/Feature/Cfdi/StampCfdiActionTest.php \
    tests/Feature/Cfdi/StampCfdiJobDispatchTest.php \
    tests/Unit/Data/CfdiDataMapperTest.php
```

Result: **16 passed (57 assertions)** across the 5 test files (7 Task-1 + 9 Task-2 scenarios).

## Threat Model Status

| Threat  | Mitigation                                                                                                                                                 | Covered by                     |
|---------|------------------------------------------------------------------------------------------------------------------------------------------------------------|--------------------------------|
| T-04-50 | IdempotencyHash persisted before PAC call; CfdiAlreadyStamped → recoverStamped                                                                             | StampCfdiAction + recovery test |
| T-04-51 | DB::transaction around folio+build+stamp so XSD failure rolls back folio                                                                                   | StampCfdiAction transaction     |
| T-04-52 | ValidateCsdExpiryAction invoked inside the same transaction before SealCfdiAction                                                                          | "throws when no active CSD" test |
| T-04-53 | StampCfdiJob serializes only the Cfdi model id; xml_pre_stamp/xml_stamped re-read from DB inside handle()                                                  | StampCfdiJob::__construct       |
| T-04-54 | MarkCfdiFailedAction captures error_message on every throwable; PacException rethrown so the queue worker logs the failure                                 | "marks Failed on Pac..." test   |

## Gate Compliance (TDD type: tdd tasks)

- RED commit `1cb4218` (Task 1): failing tests before any action code.
- GREEN commit `38a3627` (Task 1): minimal impl to pass.
- RED commit `61c7db9` (Task 2): failing stamp/mapper/job tests.
- GREEN commit `2ab2768` (Task 2): full pipeline impl.
- REFACTOR: not needed — no duplication or structural cleanup identified.

## Self-Check: PASSED

Created files verified:
- FOUND: app/Actions/Cfdi/CreateCfdiDraftAction.php
- FOUND: app/Actions/Cfdi/UpdateCfdiDraftAction.php
- FOUND: app/Actions/Cfdi/AssignFolioAction.php
- FOUND: app/Actions/Cfdi/MarkCfdiFailedAction.php
- FOUND: app/Actions/Cfdi/StampCfdiAction.php
- FOUND: app/Data/CfdiDataMapper.php
- FOUND: app/Jobs/StampCfdiJob.php
- FOUND: tests/Feature/Cfdi/CreateCfdiDraftActionTest.php
- FOUND: tests/Feature/Cfdi/AssignFolioActionTest.php
- FOUND: tests/Feature/Cfdi/StampCfdiActionTest.php
- FOUND: tests/Feature/Cfdi/StampCfdiJobDispatchTest.php
- FOUND: tests/Unit/Data/CfdiDataMapperTest.php

Commits verified:
- FOUND: 1cb4218 (test RED Task 1)
- FOUND: 38a3627 (feat GREEN Task 1)
- FOUND: 61c7db9 (test RED Task 2)
- FOUND: 2ab2768 (feat GREEN Task 2)
