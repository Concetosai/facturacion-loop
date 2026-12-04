---
phase: 04-cfdi-base-y-timbrado
plan: 01
subsystem: cfdi-base
tags: [pac, contracts, dtos, enums, composer-deps]
requires: []
provides:
  - eclipxe/cfdiutils ^3.0 installed
  - phpcfdi/cfdi-cleaner ^1.4 installed
  - docs/resources/{cfdiv40,TimbreFiscalDigitalv11,xmldsig-core-schema}.xsd for offline schemaValidate
  - config('services.finkok') block
  - App\Enums\CfdiStatus (Draft/Pending/Stamped/Failed/Cancelled, HasColor+HasLabel)
  - App\Enums\TipoDeComprobanteEnum (I/E/T/N/P)
  - App\Enums\FinkokFaultCode (AlreadyStamped='307', Unknown) with tryFromCode()
  - App\Exceptions\Pac\PacException base + 3 subclasses
  - App\Services\Pac\Contracts\PacServiceInterface (stamp/recoverStamped/cancel/queryStatus)
  - App\Data\Pac\{PacStampRequest,PacStampResult,PacCancelRequest,PacCancelResult,PacStatus}
  - PhpCfdi\Finkok\FinkokSettings singleton in AppServiceProvider
affects: []
tech-stack:
  added:
    - eclipxe/cfdiutils:^3.0 (v3.0.2)
    - phpcfdi/cfdi-cleaner:^1.4 (v1.4.0)
  patterns:
    - port/adapter (PacServiceInterface contract)
    - Spatie\LaravelData DTOs between layers
key-files:
  created:
    - app/Enums/CfdiStatus.php
    - app/Enums/TipoDeComprobanteEnum.php
    - app/Enums/FinkokFaultCode.php
    - app/Exceptions/Pac/PacException.php
    - app/Exceptions/Pac/CfdiAlreadyStampedException.php
    - app/Exceptions/Pac/PacCommunicationException.php
    - app/Exceptions/Pac/CfdiValidationException.php
    - app/Services/Pac/Contracts/PacServiceInterface.php
    - app/Data/Pac/PacStampRequest.php
    - app/Data/Pac/PacStampResult.php
    - app/Data/Pac/PacCancelRequest.php
    - app/Data/Pac/PacCancelResult.php
    - app/Data/Pac/PacStatus.php
    - tests/Feature/Pac/PacServiceBindingTest.php
    - docs/resources/TimbreFiscalDigitalv11.xsd
    - docs/resources/xmldsig-core-schema.xsd
  modified:
    - composer.json
    - composer.lock
    - config/services.php
    - .env.example
    - app/Providers/AppServiceProvider.php
decisions:
  - FinkokSettings registered as singleton in AppServiceProvider; PacServiceInterface binding deferred to Plan 05 when FinkokPacService exists
  - PacStampRequest::fromModel() omitted (Cfdi model does not exist yet; will be added in Plan 06)
metrics:
  duration: ~10m
  completed: 2026-04-15
---

# Phase 04 Plan 01: Wave 0 Bootstrap (CFDI deps, contracts, DTOs) Summary

Wave 0 para Phase 4: se instalaron las librerías CFDI (eclipxe/cfdiutils, phpcfdi/cfdi-cleaner), se publicó el XSD oficial CFDI 4.0 junto con sus dependencias (TimbreFiscalDigital v1.1 y xmldsig-core) para habilitar `schemaValidate` offline, y se crearon los contratos, enums, excepciones y DTOs del dominio PAC que los planes 02–09 consumen en paralelo.

## One-liner

Bootstrap de Phase 4: deps CFDI, XSDs offline, contratos `PacServiceInterface` + DTOs `App\Data\Pac\*`, enum `CfdiStatus`, y `FinkokSettings` singleton — listo para Wave 1+ en paralelo.

## Tasks Executed

| Task | Description | Commit |
| ---- | ----------- | ------ |
| 1    | Install composer deps + publish XSDs + config finkok | `5216e14` |
| 2    | Enums + Exceptions + PacServiceInterface + Pac DTOs + AppServiceProvider binding (RED+GREEN) | `ef835d4` + `e807c94` |

## Verification

- `composer show eclipxe/cfdiutils` → v3.0.2
- `composer show phpcfdi/cfdi-cleaner` → v1.4.0
- `php artisan config:show services.finkok` → username/password/environment keys present
- `docs/resources/cfdiv40.xsd`, `TimbreFiscalDigitalv11.xsd`, `xmldsig-core-schema.xsd` exist
- `php artisan test --filter=PacServiceBindingTest` → 2 passing assertions
- `vendor/bin/pint --dirty --format agent` → `{"result":"pass"}`

## Deviations from Plan

### Auto-fixed Issues

**1. [Rule 3 - Blocking] Worktree missing composer auth.json**
- **Found during:** Task 1 `composer require`
- **Issue:** Composer failed with HTTP 401 against `packages.filamentphp.com` because the worktree had no `auth.json` (which is in `.gitignore`).
- **Fix:** Copied `auth.json` from the main project root into the worktree. Not committed (gitignored).
- **Files modified:** `auth.json` (local only, gitignored)

**2. [Rule 2 - Missing infrastructure] Dependent XSDs not bundled**
- **Found during:** Task 1
- **Issue:** Plan mentioned downloading `TimbreFiscalDigitalv11.xsd` and `xmldsig-core-schema.xsd` but they were neither in the repo nor bundled with `eclipxe/cfdiutils`.
- **Fix:** Downloaded both from SAT/W3C via curl inside the container and committed.
- **Files modified:** `docs/resources/TimbreFiscalDigitalv11.xsd`, `docs/resources/xmldsig-core-schema.xsd`
- **Commit:** `5216e14`

## TDD Gate Compliance

- RED: `ef835d4` `test(04-01): add failing PacServiceInterface binding test` — 2 failing assertions confirmed before implementation.
- GREEN: `e807c94` `feat(04-01): ...` — 2 passing assertions after implementation.
- REFACTOR: none needed.

## Known Stubs

- `AppServiceProvider::register()` does NOT bind `PacServiceInterface` to any concrete implementation. This is intentional and documented in the provider with a comment pointing to Plan 05 (`FinkokPacService`). Resolving `PacServiceInterface` from the container will fail until Plan 05 runs; the test only asserts the interface exists.
- `PacStampRequest::fromModel()` is deliberately absent (no `App\Models\Cfdi` yet). Will be added in Plan 06.

## Deferred Issues

- Pest test run emits warnings `file_get_contents(.env): Failed to open stream` because the worktree has no `.env` file. Pre-existing worktree environment condition, not caused by this plan. Warnings do not affect test outcomes.

## Threat Flags

None — all surface introduced by this plan (contracts, DTOs, enums) is already covered by the threat register (T-04-01/02/03). No new network endpoints, auth paths, or file-access patterns.

## Self-Check: PASSED

Created files verified on disk:
- FOUND: app/Enums/CfdiStatus.php
- FOUND: app/Enums/TipoDeComprobanteEnum.php
- FOUND: app/Enums/FinkokFaultCode.php
- FOUND: app/Exceptions/Pac/PacException.php
- FOUND: app/Exceptions/Pac/CfdiAlreadyStampedException.php
- FOUND: app/Exceptions/Pac/PacCommunicationException.php
- FOUND: app/Exceptions/Pac/CfdiValidationException.php
- FOUND: app/Services/Pac/Contracts/PacServiceInterface.php
- FOUND: app/Data/Pac/PacStampRequest.php
- FOUND: app/Data/Pac/PacStampResult.php
- FOUND: app/Data/Pac/PacCancelRequest.php
- FOUND: app/Data/Pac/PacCancelResult.php
- FOUND: app/Data/Pac/PacStatus.php
- FOUND: tests/Feature/Pac/PacServiceBindingTest.php
- FOUND: docs/resources/TimbreFiscalDigitalv11.xsd
- FOUND: docs/resources/xmldsig-core-schema.xsd

Commits verified in git log:
- FOUND: 5216e14
- FOUND: ef835d4
- FOUND: e807c94
