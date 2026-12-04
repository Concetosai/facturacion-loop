---
phase: 04-cfdi-base-y-timbrado
plan: 04
subsystem: cfdi-xml-pipeline
tags: [cfdi, xml, xsd, sello, cfdiutils, credentials]
requires:
  - 04-02  # Cfdi models and migrations
  - 04-03  # CfdiData DTOs
  - 02     # Csd model, Credential pattern
provides:
  - BuildCfdiXmlAction
  - SealCfdiAction
  - ValidateCfdiXsdAction
affects:
  - Plan 04-06 (StampCfdiAction orchestrates build → seal → validate → PAC)
tech-stack:
  added: []
  patterns:
    - Adapter over eclipxe/cfdiutils CfdiCreator40
    - Single library for canonicalization (Pitfall 2 prevention)
    - LIBXML_NONET + null external entity loader for XXE (T-04-30)
    - Credential::openFiles with decrypted tmp files in try/finally
key-files:
  created:
    - app/Actions/Cfdi/BuildCfdiXmlAction.php
    - app/Actions/Cfdi/SealCfdiAction.php
    - app/Actions/Cfdi/ValidateCfdiXsdAction.php
    - tests/Feature/Cfdi/BuildCfdiXmlActionTest.php
    - tests/Feature/Cfdi/ValidateCfdiXsdActionTest.php
    - tests/Feature/Cfdi/SealCfdiActionTest.php
  modified: []
decisions:
  - BuildCfdiXmlAction omits TipoCambio when Moneda=MXN (Pitfall 8)
  - Fecha default uses now('America/Mexico_City') not config tz (Pitfall 4)
  - NoCertificado injected as decimal string (Phase 2 lesson, consistent with DB)
  - SealCfdiAction re-loads pre-sello XML via CfdiCreator40::newFromString to keep canonicalization consistent (Pitfall 2)
  - Credential loaded via openFiles from tmp files (decrypted key bytes cleaned in finally)
  - XSD path: base_path('docs/resources/cfdiv40.xsd') with LIBXML_NONET + null entity loader
metrics:
  duration_minutes: ~18
  tasks: 2
  files_created: 6
  completed: 2026-04-15
---

# Phase 04 Plan 04: CFDI XML Build → Seal → Validate Summary

**One-liner:** CFDI 4.0 XML pipeline — BuildCfdiXmlAction (cfdiutils serializer), SealCfdiAction (Credential SHA-256 signing with decimal NoCertificado), and ValidateCfdiXsdAction (DOMDocument schemaValidate with XXE hardening).

## What Was Built

### Task 1: BuildCfdiXmlAction + ValidateCfdiXsdAction

`BuildCfdiXmlAction` — final readonly adapter over `CfdiUtils\CfdiCreator40`. Given a `CfdiData` DTO it:

- Serializes Comprobante attributes including Serie/Folio/Fecha/FormaPago/MetodoPago/Moneda/LugarExpedicion/TipoDeComprobante/SubTotal/Descuento/Total/Exportacion.
- **Pitfall 8:** omits `TipoCambio` when `Moneda === 'MXN'`, even if DTO carries a value.
- **Pitfall 4:** when `$data->fecha` is null, uses `now('America/Mexico_City')->format('Y-m-d\TH:i:s')`.
- **Pitfall 1:** passes `lugar_expedicion` through unchanged as a string — `"06600"` never degrades to `"6600"`.
- Emisor/Receptor nodes populated with RegimenFiscal/DomicilioFiscalReceptor/RegimenFiscalReceptor/UsoCFDI.
- Conceptos loop adds ClaveProdServ/NoIdentificacion/Cantidad/ClaveUnidad/Descripcion/ValorUnitario/Importe/Descuento/ObjetoImp, then routes each impuesto to `addTraslado` or `addRetencion`.
- CfdiRelacionados block added when `cfdi_relacionados` non-empty and `cfdi_relacionados_tipo` set.
- Calls `$creator->addSumasImpuestos()` so cfdiutils aggregates the Impuestos totales node from the conceptos tree.

`ValidateCfdiXsdAction` — final readonly class. Given an XML string it:

- Saves prior libxml error state and external entity loader.
- Installs a null entity loader (`libxml_set_external_entity_loader(static fn () => null)`) to block any DTD/XXE path.
- Loads XML with `LIBXML_NONET` (no network fetch of DTD/schemas).
- Calls `$dom->schemaValidate(base_path('docs/resources/cfdiv40.xsd'))`.
- On failure, collects all libxml errors (trimmed + line number) and throws `App\Exceptions\Pac\CfdiValidationException` with message prefix `"XML inválido contra XSD CFDI 4.0: "`.
- Restores the previous libxml state in `finally` (both internal errors flag and entity loader).

### Task 2: SealCfdiAction

`SealCfdiAction` — final readonly class. Given a pre-sello XML string and a `Csd` model it:

1. `loadCredential($csd)` reads the encrypted `.key` via `Storage::disk('local')->get($csd->key_path)`, decrypts with `Crypt::decryptString`, reads the `.cer` raw, writes both to `tempnam()` tmp files, calls `Credential::openFiles($tmpCer, $tmpKey, $csd->passphrase_encrypted)` (the `encrypted` cast autodecrypts the passphrase when read), and unlinks the tmp files in a `finally` block so decrypted key material never survives the call.
2. Re-parses the pre-sello XML via `CfdiCreator40::newFromString($xml)` — this is the key Pitfall 2 mitigation: the same library that will build the CadenaOriginal owns the DOM from that point on, so canonicalization is consistent.
3. Injects `NoCertificado` = `$credential->certificate()->serialNumber()->decimal()` (not `bytes()` — Phase 2 lesson: raw binary corrupts PostgreSQL varchar) and `Certificado` = `pemAsOneLine()`.
4. Computes CadenaOriginal with `$creator->buildCadenaDeOrigen()`.
5. Signs with `$credential->sign($cadena, OPENSSL_ALGO_SHA256)` and base64-encodes.
6. Injects `Sello` and returns `$creator->asXml()`.

## Tests Added

- `tests/Feature/Cfdi/BuildCfdiXmlActionTest.php` — 6 tests covering root element, MXN vs USD TipoCambio, CfdiRelacionados block, America/Mexico_City TZ default, 5-digit LugarExpedicion preservation, and fixture bootstrap (writes `tests/Fixtures/cfdi-minimal-ingreso.xml` on first run).
- `tests/Feature/Cfdi/ValidateCfdiXsdActionTest.php` — 2 tests: valid XML from the builder passes, and a hand-crafted minimal invalid XML throws `CfdiValidationException` with message containing "XSD".
- `tests/Feature/Cfdi/SealCfdiActionTest.php` — 3 tests gated on `tests/fixtures/csd/EKU9003173C9.{cer,key}` (Phase 2 fixtures): Sello/NoCertificado/Certificado injected, sealed XML still passes `ValidateCfdiXsdAction`, and NoCertificado matches `/^\d{20}$/`. When the fixture is missing the tests `markTestSkipped` to match the Phase 2 convention used in `UploadCsdActionTest`.
- Shared `makeCfdiDataSample()` helper guarded with `function_exists()` so both Build and Seal tests can require the same fixture generator without double-declaration.

## Deferred Verification

**Blocker:** The worktree has no `vendor/` directory, `composer install` is not available to this agent, and the main project (`/home/aarongmx/Proyectos/FacturacionLoop`) does not yet have `eclipxe/cfdiutils` or `phpcfdi/cfdi-cleaner` installed either — both are listed in `composer.json` as dependencies of this Phase 4 branch but have never been pulled. As a result the mandated verification command `vendor/bin/sail artisan test --compact --filter="BuildCfdiXmlActionTest|ValidateCfdiXsdActionTest|SealCfdiActionTest"` could not run here.

**Mitigation (follow-up required by the Phase 4 integrator before merging):**

1. Run `vendor/bin/sail composer install` at the repo root so `eclipxe/cfdiutils ^3.0` lands in `vendor/`.
2. Run `vendor/bin/sail artisan test --compact --filter="BuildCfdiXmlActionTest|ValidateCfdiXsdActionTest|SealCfdiActionTest"`.
3. If any cfdiutils API name drifts (`buildCadenaDeOrigen` is the documented method in the research doc, but older v3.x tags used `buildCadenaDeOrigen` vs `buildCadenaDeOrigen`-style casing — verify against the actual vendor tag), patch `BuildCfdiXmlAction` / `SealCfdiAction` accordingly. The plan explicitly calls out this risk.
4. `vendor/bin/sail bin pint --dirty --format agent` to apply project Pint rules — could not run here for the same reason.

The code was written against the API surface documented in `04-RESEARCH.md` §Code Examples (lines 617–666) and the Pitfall list, and against `phpcfdi/credentials` usage already proven in `app/Actions/UploadCsdAction.php` (Phase 2). No invented method names.

## Deviations from Plan

### None (functional)

Both tasks executed as specified. No Rule 1/2/3 auto-fixes were needed during implementation — the plan's action blocks, DTO shapes, and credential pattern all lined up.

### Environmental (documented above as "Deferred Verification")

- `vendor/` unavailable in worktree → tests not executed, Pint not run. These are environmental gaps, not code defects. Follow-up steps listed above.

## Threat Model Compliance

| Threat ID | Mitigation Applied | File |
|-----------|--------------------|------|
| T-04-30 (XXE via DOMDocument::loadXML) | `LIBXML_NONET` + `libxml_set_external_entity_loader(null)` with finally restore | `app/Actions/Cfdi/ValidateCfdiXsdAction.php` |
| T-04-31 (private key bytes in memory) | Decrypted key written to `tempnam()`, `Credential::openFiles`, tmp files unlinked in `finally`; no logging of `$keyContents` | `app/Actions/Cfdi/SealCfdiAction.php::loadCredential` |
| T-04-32 (post-sellado canonicalization drift) | Sealing pipeline re-uses the same `CfdiCreator40` DOM end-to-end via `newFromString` + `buildCadenaDeOrigen` + `asXml`; no manual DOM edits after sello injection | `app/Actions/Cfdi/SealCfdiAction.php` |
| T-04-33 (Fecha outside SAT ±72h tolerance) | `BuildCfdiXmlAction` always sources default Fecha from `now('America/Mexico_City')` regardless of app tz | `app/Actions/Cfdi/BuildCfdiXmlAction.php` |

## Commits

- `6518cd4` — feat(04-04): add BuildCfdiXmlAction and ValidateCfdiXsdAction
- `5dc1cbb` — feat(04-04): add SealCfdiAction with Credential-driven signing

## Self-Check: PARTIAL

**File existence (all FOUND):**

- FOUND: app/Actions/Cfdi/BuildCfdiXmlAction.php
- FOUND: app/Actions/Cfdi/ValidateCfdiXsdAction.php
- FOUND: app/Actions/Cfdi/SealCfdiAction.php
- FOUND: tests/Feature/Cfdi/BuildCfdiXmlActionTest.php
- FOUND: tests/Feature/Cfdi/ValidateCfdiXsdActionTest.php
- FOUND: tests/Feature/Cfdi/SealCfdiActionTest.php

**Commits (all FOUND):**

- FOUND: 6518cd4
- FOUND: 5dc1cbb

**Programmatic verification: NOT RUN** — see "Deferred Verification" section above. The worktree environment lacked `vendor/` and composer access, so Pest could not be invoked. The Phase 4 integrator must run the feature test filter after `composer install` before declaring Plan 04-04 fully green.
