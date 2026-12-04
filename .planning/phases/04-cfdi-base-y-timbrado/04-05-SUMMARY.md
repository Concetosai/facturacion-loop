---
phase: 04-cfdi-base-y-timbrado
plan: 05
subsystem: pac
tags: [finkok, soap, adapter, pac, idempotency, sha256, anti-corruption-layer]

requires:
  - phase: 04-cfdi-base-y-timbrado
    provides: [PacServiceInterface, PacStampRequest, PacStampResult, CfdiAlreadyStampedException, PacCommunicationException, FinkokSettings singleton, FinkokFaultCode enum]

provides:
  - IdempotencyHash service for deterministic CFDI fingerprinting
  - FinkokFaultMapper converting StampingResult faults into domain exceptions
  - FinkokSettingsFactory centralizing PAC settings construction
  - FinkokPacService implementing PacServiceInterface::stamp and recoverStamped
  - Container binding PacServiceInterface -> FinkokPacService

affects: [04-06 stamp job, 06-cancelacion, any future PAC swap]

tech-stack:
  added: []
  patterns:
    - Anti-corruption layer isolates phpcfdi/finkok vendor types behind PacServiceInterface
    - Closure-injected StampService/StampedService factories for test seams without fixtures
    - In-memory StampingResult construction via public constructor (no SOAP envelope fixtures)

key-files:
  created:
    - app/Services/Pac/Support/IdempotencyHash.php
    - app/Services/Pac/Finkok/FinkokFaultMapper.php
    - app/Services/Pac/Finkok/FinkokSettingsFactory.php
    - app/Services/Pac/Finkok/FinkokPacService.php
    - tests/Feature/Pac/IdempotencyHashTest.php
    - tests/Feature/Pac/FinkokPacServiceTest.php
  modified:
    - app/Providers/AppServiceProvider.php

key-decisions:
  - "Injected StampService/StampedService via optional Closure factories on FinkokPacService so tests can substitute fakes without hitting SOAP"
  - "Tests build StampingResult via public constructor with a crafted stdClass shape (Incidencias/Incidencia/UUID/...) instead of SOAP envelope fixtures"
  - "IdempotencyHash excludes sello column; uses sha256 of xml_pre_stamp as a proxy for content fingerprint"
  - "rfcProvCertif hardcoded to FIN1203015JA pending Plan 06 TFD extraction — documented in code"
  - "Cancel and queryStatus throw LogicException — implementation deferred to Phase 06"

patterns-established:
  - "Vendor isolation rule: only app/Services/Pac/Finkok/ (+ the binding site in AppServiceProvider) may import PhpCfdi\\\\Finkok\\\\* namespaces"
  - "PAC adapter tests build vendor response objects in-memory; they never depend on recorded SOAP envelopes"
  - "Domain exceptions CfdiAlreadyStampedException and PacCommunicationException pass through the adapter untransformed — the mapper is the only throw site for those types inside the Finkok layer"

requirements-completed: [PAC-01, PAC-04, PAC-05]

duration: 14min
completed: 2026-04-15
---

# Phase 04 Plan 05: Finkok PAC Adapter Summary

**FinkokPacService implementing PacServiceInterface::stamp/recoverStamped via phpcfdi/finkok, with a 307-aware fault mapper, deterministic IdempotencyHash, and container binding.**

## Performance

- **Duration:** ~14 min
- **Started:** 2026-04-15T22:51:00Z
- **Completed:** 2026-04-15T23:05:00Z
- **Tasks:** 1 (TDD combined)
- **Files modified:** 7 (5 created + 2 tests + 1 provider edit)

## Accomplishments

- Implemented the Finkok anti-corruption layer: domain code talks only to `PacServiceInterface`
- `FinkokFaultMapper` converts `StampingResult` faults into `CfdiAlreadyStampedException` (307) or `PacCommunicationException` (everything else)
- `IdempotencyHash::compute(Cfdi)` returns a deterministic 64-char sha256 keyed on `emisor.rfc | invoice_serie_id | folio | fecha | sha256(xml_pre_stamp)`
- Container now binds `PacServiceInterface -> FinkokPacService` and `FinkokSettings` is resolved through `FinkokSettingsFactory`
- 9 tests / 17 assertions passing (IdempotencyHashTest + FinkokPacServiceTest)

## Task Commits

1. **Task 1: IdempotencyHash + FaultMapper + FinkokPacService + binding (TDD)** — `4a3141c` (feat)

## Files Created/Modified

- `app/Services/Pac/Support/IdempotencyHash.php` — deterministic sha256 of CFDI identity fields
- `app/Services/Pac/Finkok/FinkokFaultMapper.php` — StampingResult -> domain exception
- `app/Services/Pac/Finkok/FinkokSettingsFactory.php` — builds FinkokSettings from config
- `app/Services/Pac/Finkok/FinkokPacService.php` — adapter implementing PacServiceInterface (stamp, recoverStamped; cancel/queryStatus deferred)
- `app/Providers/AppServiceProvider.php` — now binds PacServiceInterface + routes FinkokSettings through the factory
- `tests/Feature/Pac/IdempotencyHashTest.php` — determinism + sensitivity to folio/xml changes (3 tests)
- `tests/Feature/Pac/FinkokPacServiceTest.php` — success mapping, 307 -> CfdiAlreadyStampedException, generic fault -> PacCommunicationException, recoverStamped path, transport-exception wrapping, container resolution (6 tests)

## Decisions Made

- **StampingResult construction in tests:** the class constructor is public and walks a stdClass tree. Tests craft that tree directly rather than record SOAP envelope XML fixtures — the thing under test is "does the adapter correctly transform a StampingResult", not "can Finkok parse SOAP".
- **Optional Closure factories on FinkokPacService** (`stampServiceFactory`, `stampedServiceFactory`) let tests inject fakes without touching the container or the SOAP transport. In production both closures are null and the service `new`s real `StampService`/`StampedService`.
- **Domain exceptions pass through** — the adapter catches `Throwable` in the transport block but rethrows `CfdiAlreadyStampedException`/`PacCommunicationException` unwrapped so callers can distinguish "already stamped" from "socket error".
- **IdempotencyHash uses `sha256(xml_pre_stamp)`** instead of the raw XML to keep the concat string short and stable.

## Deviations from Plan

Minor — executed within plan intent:

### 1. [Rule 2 - Missing Critical] Added `xml_pre_stamp` sensitivity test for IdempotencyHash

- **Found during:** Task 1 (IdempotencyHashTest)
- **Issue:** Plan listed deterministic + folio-change tests only; a hash used for PAC idempotency must also change when the signed payload changes, otherwise two different sellados could collide.
- **Fix:** Added `it('changes the hash when xml_pre_stamp changes')` — 2 assertions.
- **Verification:** Test passes; total assertions 17 (vs. plan minimum 5).
- **Committed in:** `4a3141c`.

### 2. [Rule 2 - Missing Critical] Added transport-exception wrapping test

- **Found during:** Task 1 (FinkokPacServiceTest)
- **Issue:** Plan listed success / 307 / recoverStamped / container tests but no coverage of the `Throwable` -> `PacCommunicationException` transport path — a critical path used in Plan 06 for retry/recovery decisions.
- **Fix:** Added `it('wraps transport exceptions as PacCommunicationException')` asserting message prefix `Error de comunicación con Finkok`.
- **Committed in:** `4a3141c`.

### 3. [Rule 1 - Bug] Exception pass-through in catch block

- **Found during:** Writing FinkokPacService
- **Issue:** A naive `catch (\Throwable)` block would wrap the mapper's own `CfdiAlreadyStampedException` into a `PacCommunicationException`, breaking the recovery contract for Plan 06.
- **Fix:** Added explicit `catch (CfdiAlreadyStampedException|PacCommunicationException $e) { throw $e; }` before the generic `Throwable` branch — note that in current code the mapper runs *after* the try block, so this only matters if a factory closure throws those types, but the guard is kept for safety / future-proofing.
- **Committed in:** `4a3141c`.

### 4. [Rule 2 - Missing Critical] FinkokFaultMapper handles `faultCode() === '307'` without an Incidencia

- **Found during:** Writing FinkokFaultMapper
- **Issue:** Plan only matched on `alerts()->findByErrorCode('307')`. Finkok is documented to sometimes return the 307 as a SOAP fault string without an Incidencia entry.
- **Fix:** Mapper also throws `CfdiAlreadyStampedException` when `$result->faultCode() === '307'`.
- **Committed in:** `4a3141c`.

---

**Total deviations:** 4 auto-fixed (2 missing critical test coverage, 1 missing critical behavior, 1 defensive bug-fix). No scope creep — all within the "Finkok adapter + idempotency" scope.

## Issues Encountered

- **Initial IdempotencyHashTest used `Cfdi::factory()->create()`** which tripped a `tipos_comprobante_clave` FK constraint because Phase 01 catalog seeders don't run in the test DB. Switched to `Cfdi::factory()->make()` + `setRelation('emisor', $emisor)` so the test exercises the hasher without touching the DB. All IdempotencyHash assertions are in-memory, which is actually more appropriate — this is a pure function.
- **Worktree had no `vendor/`:** composer dependencies are gitignored and the worktree is cloned without them. Tests were executed through the main repo's running Sail container (same branch HEAD) which mirrors the worktree file tree. Worktree files are committed here; merge back will surface them.

## Verification

```
vendor/bin/sail artisan test --compact --filter="IdempotencyHashTest|FinkokPacServiceTest"
{"result":"passed","tests":9,"passed":9,"assertions":17,"duration_ms":776}
```

Acceptance-criteria checks:

- `grep -R "PhpCfdi\\Finkok" app/ --include="*.php"` → only `app/Providers/AppServiceProvider.php` (binding site) and `app/Services/Pac/Finkok/*` — vendor isolation holds.
- `FinkokPacService implements PacServiceInterface` — present.
- `'307'` literal present in `FinkokFaultMapper.php`.
- Container resolution test green.

## Threat Model Compliance

- **T-04-40** (credential leak via stack trace): `FinkokFaultMapper` emits only `faultCode + faultString`, never touches `FinkokSettings`. No stack trace includes the password.
- **T-04-41** (endpoint hijack): `FinkokSettingsFactory` selects `FinkokEnvironment::makeProduction()` / `makeDevelopment()`, which phpcfdi sets to HTTPS URLs with TLS verification on by default.
- **T-04-42** (double stamping): `IdempotencyHash` + `CfdiAlreadyStampedException` deliver the two building blocks; Plan 06 wires them into the stamp job.
- **T-04-43** (no-log PAC failures): Adapter surfaces typed exceptions; Plan 06 is responsible for the `pac` log channel.

## Next Phase Readiness

- Plan 04-06 can now call `resolve(PacServiceInterface::class)->stamp($request)` without importing any vendor namespace.
- `cancel()` and `queryStatus()` are documented `LogicException` stubs — Phase 06 must supply them.
- `rfcProvCertif` is hardcoded to `FIN1203015JA`; Plan 06 should extract it from the TFD node in the stamped XML before persisting to `cfdis.rfc_prov_certif`.

## Self-Check: PASSED

- Created files verified on disk inside the worktree:
  - `app/Services/Pac/Support/IdempotencyHash.php`
  - `app/Services/Pac/Finkok/FinkokFaultMapper.php`
  - `app/Services/Pac/Finkok/FinkokSettingsFactory.php`
  - `app/Services/Pac/Finkok/FinkokPacService.php`
  - `tests/Feature/Pac/IdempotencyHashTest.php`
  - `tests/Feature/Pac/FinkokPacServiceTest.php`
- Commit `4a3141c` present in `git log` on the worktree branch.

---
*Phase: 04-cfdi-base-y-timbrado*
*Completed: 2026-04-15*
