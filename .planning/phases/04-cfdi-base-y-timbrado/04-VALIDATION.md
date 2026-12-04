---
phase: 04
slug: cfdi-base-y-timbrado
status: draft
nyquist_compliant: true
wave_0_complete: false
created: 2026-04-15
updated: 2026-04-15
---

# Phase 04 — Validation Strategy

> Per-phase validation contract for feedback sampling during execution. Populated from `04-RESEARCH.md` "Validation Architecture" and the final plan set 01–09.

---

## Test Infrastructure

| Property | Value |
|----------|-------|
| **Framework** | Pest 4 (PHP) + phpunit/phpunit 12 + pest-plugin-livewire |
| **Config file** | `phpunit.xml` |
| **Quick run command** | `vendor/bin/sail artisan test --compact --filter=Cfdi` |
| **Full suite command** | `vendor/bin/sail artisan test --compact` |
| **Estimated runtime** | ~30–90 seconds |

---

## Sampling Rate

- **After every task commit:** `vendor/bin/sail artisan test --compact --filter={Class}`
- **After every plan wave:** `vendor/bin/sail artisan test --compact`
- **Before `/gsd-verify-work`:** Full suite green + Filament Livewire tests green + `vendor/bin/sail bin pint --dirty --format agent` clean
- **Max feedback latency:** 60 seconds per task

---

## Per-Task Verification Map

One row per task across plans 01–09 (15 tasks total). Status ⬜ pending · ✅ green · ❌ red · ⚠️ flaky · 🔵 scaffold.

| Task ID | Plan | Wave | Requirement | Threat Ref | Secure Behavior | Test Type | Automated Command | File Exists | Status |
|---------|------|------|-------------|------------|-----------------|-----------|-------------------|-------------|--------|
| 04-01-01 | 01 | 1 | PAC-04 | T-04-01, T-04-02 | Finkok creds read only from env; XSD local file, no network fetch | scaffold | `vendor/bin/sail composer show eclipxe/cfdiutils phpcfdi/cfdi-cleaner && vendor/bin/sail artisan config:show services.finkok && test -f docs/resources/cfdiv40.xsd` | ❌ W0 | 🔵 scaffold |
| 04-01-02 | 01 | 1 | PAC-04 | T-04-03 | PAC exceptions carry domain-safe messages, never raw SOAP envelopes | unit/feature | `vendor/bin/sail artisan test --compact --filter=PacServiceBindingTest` | ❌ W0 | ⬜ pending |
| 04-02-01 | 02 | 2 | CFDI-03, CFDI-04, CFDI-08, CFDI-09 | — | Migrations + models enforce CfdiStatus enum cast, uuid unique index (replay mitigation) | scaffold | `vendor/bin/sail artisan migrate:fresh --seed --no-interaction && vendor/bin/sail artisan test --compact --filter=CfdiModelTest` | ❌ W0 | 🔵 scaffold |
| 04-02-02 | 02 | 2 | CFDI-03, CFDI-04, CFDI-08, CFDI-09 | — | Relations + CfdiBuilder wherePending/whereDraft/whereStamped behave correctly | feature | `vendor/bin/sail artisan test --compact --filter="CfdiModelTest\|InvoiceSerieModelTest"` | ❌ W0 | ⬜ pending |
| 04-03-01 | 03 | 2 | CFDI-07 | — | BigDecimal HALF_EVEN arithmetic; no floats; totals aritméticamente coherentes (Pitfall 10) | unit | `vendor/bin/sail artisan test --compact --filter=CalculateTotalActionCfdiTest` | ❌ W0 | ⬜ pending |
| 04-04-01 | 04 | 3 | CFDI-05, CFDI-08, CFDI-10, CFDI-12 | T-04-30, T-04-33 | `LIBXML_NONET` blocks XXE; `now('America/Mexico_City')` for Fecha; XSD validation pre-PAC | unit/integration | `vendor/bin/sail artisan test --compact --filter="BuildCfdiXmlActionTest\|ValidateCfdiXsdActionTest"` | ❌ W0 | ⬜ pending |
| 04-04-02 | 04 | 3 | CFDI-11 | T-04-31, T-04-32 | CSD key bytes decrypted just-in-time; canonicalization preserved post-seal (Pitfall 2); decimal NoCertificado | unit | `vendor/bin/sail artisan test --compact --filter=SealCfdiActionTest` | ❌ W0 | ⬜ pending |
| 04-05-01 | 05 | 3 | PAC-01, PAC-04, PAC-05 | T-04-40, T-04-41, T-04-42, T-04-43 | Vendor isolated in adapter; FaultMapper sanitizes 307 → domain exception; HTTPS via FinkokEnvironment | unit | `vendor/bin/sail artisan test --compact --filter="IdempotencyHashTest\|FinkokPacServiceTest"` | ❌ W0 | ⬜ pending |
| 04-06-01 | 06 | 4 | CFDI-01, CFDI-02, CFDI-03, CFDI-09 | T-04-51 | Draft sin folio; AssignFolio lockForUpdate en transacción; serie lock releases on rollback | feature | `vendor/bin/sail artisan test --compact --filter="CreateCfdiDraftActionTest\|AssignFolioActionTest"` | ❌ W0 | ⬜ pending |
| 04-06-02 | 06 | 4 | CFDI-11, PAC-02, PAC-03, PAC-05 | T-04-50, T-04-52, T-04-53, T-04-54 | 307 recovery via recoverStamped; TOCTOU CSD validation inside tx; job serializes Cfdi id only | feature/unit | `vendor/bin/sail artisan test --compact --filter="StampCfdiActionTest\|StampCfdiJobDispatchTest\|CfdiDataMapperTest"` | ❌ W0 | ⬜ pending |
| 04-07-01 | 07 | 5 | CFDI-01, CFDI-05, CFDI-06, CFDI-07, CFDI-09 | T-04-60, T-04-62 | Filament policies restrict to admin; numeric minValue guards; Edit guard for non-Draft | scaffold | `vendor/bin/sail artisan route:list --path=filament/cfdis --json | php -r 'exit(json_decode(stream_get_contents(STDIN), true) ? 0 : 1);'` | ❌ W0 | 🔵 scaffold |
| 04-07-02 | 07 | 5 | CFDI-01, CFDI-06, CFDI-09 | T-04-60, T-04-61 | Livewire create flow asserts DB state; Bus::fake asserts async dispatch | feature (livewire) | `vendor/bin/sail artisan test --compact --filter="CreateCfdiTest\|StampCfdiActionTest" tests/Feature/Filament/CfdiResource` | ❌ W0 | ⬜ pending |
| 04-08-01 | 08 | 6 | CFDI-02, CFDI-04, CFDI-08 | — | Egreso CfdiRelacionados filtered por receptor + Stamped; InvoiceSerieResource admin-only | feature (livewire) | `vendor/bin/sail artisan test --compact --filter="CreateEgresoTest\|InvoiceSerieResourceTest"` | ❌ W0 | ⬜ pending |
| 04-09-01 | 09 | 6 | CFDI-03, CFDI-10, CFDI-11, CFDI-12, PAC-01 | T-04-80, T-04-81 | Folio concurrency (MySQL/Postgres manual gate); end-to-end pipeline with fake PAC covers 307 recovery + failure | integration | `vendor/bin/sail artisan test --compact --filter="FolioConcurrencyTest\|StampCfdiPipelineIntegrationTest"` | ❌ W0 | ⬜ pending |

*Legend: ⬜ pending · ✅ green · ❌ red · ⚠️ flaky · 🔵 scaffold (task produces no assertions by itself — verification happens in the next task)*

---

## Wave 0 Requirements

Files that MUST exist as empty scaffolds (failing tests) before any implementation task runs. Aligned to the actual test files plans 01–09 create.

- [ ] `composer require eclipxe/cfdiutils:^3.0 phpcfdi/cfdi-cleaner:^1.4` (Plan 01)
- [ ] `tests/Feature/Pac/PacServiceBindingTest.php` (Plan 01)
- [ ] `tests/Feature/Cfdi/CfdiModelTest.php` (Plan 02)
- [ ] `tests/Feature/Cfdi/InvoiceSerieModelTest.php` (Plan 02)
- [ ] `tests/Feature/Calculations/CalculateTotalActionCfdiTest.php` (Plan 03)
- [ ] `tests/Feature/Cfdi/BuildCfdiXmlActionTest.php` (Plan 04)
- [ ] `tests/Feature/Cfdi/ValidateCfdiXsdActionTest.php` (Plan 04)
- [ ] `tests/Feature/Cfdi/SealCfdiActionTest.php` (Plan 04)
- [ ] `tests/Feature/Pac/IdempotencyHashTest.php` (Plan 05)
- [ ] `tests/Feature/Pac/FinkokPacServiceTest.php` (Plan 05)
- [ ] `tests/Feature/Cfdi/CreateCfdiDraftActionTest.php` (Plan 06)
- [ ] `tests/Feature/Cfdi/AssignFolioActionTest.php` (Plan 06)
- [ ] `tests/Feature/Cfdi/StampCfdiActionTest.php` (Plan 06)
- [ ] `tests/Feature/Cfdi/StampCfdiJobDispatchTest.php` (Plan 06)
- [ ] `tests/Unit/Data/CfdiDataMapperTest.php` (Plan 06)
- [ ] `tests/Feature/Filament/CfdiResource/CreateCfdiTest.php` (Plan 07)
- [ ] `tests/Feature/Filament/CfdiResource/StampCfdiActionTest.php` (Plan 07)
- [ ] `tests/Feature/Filament/CfdiResource/CreateEgresoTest.php` (Plan 08)
- [ ] `tests/Feature/Filament/InvoiceSerieResourceTest.php` (Plan 08)
- [ ] `tests/Feature/Cfdi/FolioConcurrencyTest.php` (Plan 09)
- [ ] `tests/Feature/Cfdi/StampCfdiPipelineIntegrationTest.php` (Plan 09)

---

## Manual-Only Verifications

| Behavior | Requirement | Why Manual | Test Instructions |
|----------|-------------|------------|-------------------|
| Real Finkok test-env stamp returns a real UUID | PAC-01 | Requires live Finkok credentials and a real CSD (blocker: sandbox creds unavailable, STATE.md) | Run `php artisan cfdi:smoke-stamp` against test env; verify UUID appears in DB |
| SAT PDF visualization of stamped XML is well-formed | CFDI-11 | Needs human judgement of layout (PDF is Phase 5 anyway) | Phase 5: open Filament invoice → download PDF → verify totals and sello visible |
| **D-08 `SELECT ... FOR UPDATE` concurrency semantics on MySQL/Postgres** | CFDI-03 | SQLite used in tests ignores `lockForUpdate`. `FolioConcurrencyTest` is marked `@group database-lock` and skipped on sqlite. The real guarantee must be validated on production-like DB. | Staging run: point `DB_CONNECTION=mysql` (or pgsql), run `vendor/bin/sail artisan test --group=database-lock`. Additionally open two tinker sessions, inside a transaction lock the same `invoice_series` row from both, confirm second session blocks until first commits and that no duplicate folios are produced under parallel `AssignFolioAction` invocations. |
