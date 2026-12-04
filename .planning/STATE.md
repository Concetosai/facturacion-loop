---
gsd_state_version: 1.0
milestone: v1.0
milestone_name: milestone
status: executing
stopped_at: Phase 4 context gathered
last_updated: "2026-04-16T00:30:10.375Z"
last_activity: 2026-04-16 -- Phase 04 execution started
progress:
  total_phases: 11
  completed_phases: 5
  total_plans: 29
  completed_plans: 24
  percent: 83
---

# Project State

## Project Reference

See: .planning/PROJECT.md (updated 2026-02-27)

**Core value:** El usuario puede crear una factura CFDI 4.0 en Filament, timbrarla con Finkok, y obtener el XML timbrado con UUID válido ante el SAT.
**Current focus:** Phase 04 — cfdi-base-y-timbrado

## Current Position

Phase: 04 (cfdi-base-y-timbrado) — EXECUTING
Plan: 1 of 14
Status: Executing Phase 04
Last activity: 2026-04-16 -- Phase 04 execution started

## Session Handoff

**Stopped at:** Phase 4 context gathered
**Resume with:** `/gsd:execute-phase` (Phase 2 — plans 02-02 and 02-03 can run in parallel)
**Resume file:** .planning/phases/04-cfdi-base-y-timbrado/04-CONTEXT.md

Progress: [███░░░░░░░] 12%

## Performance Metrics

**Velocity:**

- Total plans completed: 5
- Average duration: 14 min
- Total execution time: 0.6 hours

**By Phase:**

| Phase | Plans | Total | Avg/Plan |
|-------|-------|-------|----------|
| 01-cat-logos-sat-base | 4/4 | 68 min | 17 min |
| 10 | 2 | - | - |

**Recent Trend:**

- Last 5 plans: 4 min, 20 min, 20 min, 16 min
- Trend: Stable

*Updated after each plan completion*
| Phase 01-cat-logos-sat-base P04 | 8 | 2 tasks | 22 files |
| Phase 02-gesti-n-de-csd P01 | 3 | 2 tasks | 9 files |
| Phase 02-gesti-n-de-csd P02 | 2 | 2 tasks | 4 files |
| Phase 02-gesti-n-de-csd P03 | 5 | 2 tasks | 6 files |
| Phase 02-gesti-n-de-csd P04 | 5 | 2 tasks | 7 files |
| Phase 03-emisor-receptores-y-productos P01 | 3 | 2 tasks | 14 files |
| Phase 03-emisor-receptores-y-productos P02 | 4 | 2 tasks | 6 files |
| Phase 03-emisor-receptores-y-productos P03 | 4 | 2 tasks | 5 files |
| Phase 03-emisor-receptores-y-productos P04 | 5 | 2 tasks | 5 files |
| Phase 10 P02 | 4min | 3 tasks | 4 files |

## Accumulated Context

### Decisions

Decisions are logged in PROJECT.md Key Decisions table.
Recent decisions affecting current work:

- [Roadmap]: eclipxe/cfdiutils for XML generation; phpcfdi ecosystem for credentials, finkok, xml-cancelacion
- [Roadmap]: All PAC calls must be queued jobs — never synchronous from Filament actions
- [Roadmap]: CSD .key and passphrase must be encrypted at rest via Laravel Crypt from day one
- [Roadmap]: bcmath required for all monetary calculations in Pagos 2.0 complement
- [Roadmap]: CAT-13 through CAT-17 (Carta Porte catalogs) seeded in Phase 8, not Phase 1
- [01-01]: TasaOCuota uses auto-increment id (no natural single-column PK in c_TasaOCuota)
- [01-01]: TipoDeComprobante explicitly sets $table='tipos_comprobante' (non-standard plural)
- [01-01]: Sail Docker (PHP 8.5) used for migrations — system PHP is 8.4.1, below project requirement
- [01-03]: Filament 5 uses Schema API (not Form $form) — form() is public static function form(Schema $schema): Schema
- [01-03]: Filament 5 property types: $navigationGroup requires string|UnitEnum|null, $navigationIcon requires string|BackedEnum|null — ?string narrows type illegally
- [01-03]: deferLoading() applied to ClaveProdServResource (53K rows) and ClaveUnidadResource (~2K rows) for performance
- [01-02]: sat:export-csv Artisan command replaces manual XLS export — automatic, repeatable, phpspreadsheet reads XLS
- [01-02]: TipoFactor has no descripcion in XLS; seeder uses clave as descripcion (Tasa/Cuota/Exento are self-describing)
- [01-02]: TasaOCuota XLS impuesto column uses text names — export command maps IVA→002, IEPS→003, ISR→001 at export time
- [01-02]: claves_unidad.descripcion changed to text() and simbolo to string(50) — SAT data exceeds original column sizes
- [Phase 01-04]: 10 SAT catalog models needed explicit $table declarations — Spanish pluralization not handled by Laravel's auto-pluralizer
- [Phase 01-04]: CarbonInterface used for date cast assertions — Laravel 12 'date' cast returns CarbonImmutable, not Illuminate\Support\Carbon
- [Phase 01-04]: TasaOCuota relationship accessed via impuesto()->first() — column name 'impuesto' conflicts with relation name, column takes precedence on property access
- [Phase 02-01]: spatie/laravel-data requires --with-all-dependencies on PHP 8.5 due to phpdocumentor/reflection dependency chain
- [Phase 02-01]: app/Builders/ directory established for custom Eloquent builders pattern with #[UseEloquentBuilder] attribute
- [Phase 02-01]: app/Data/ directory established for spatie/laravel-data DTOs
- [Phase 02-gesti-n-de-csd]: UploadCsdAction uses dual-layer encryption for .key material: Crypt::encryptString for file bytes + 'encrypted' Eloquent cast for passphrase
- [Phase 02-gesti-n-de-csd]: .cer stored unencrypted in local disk — Phase 4 XML signing requires raw .cer bytes on every invoice
- [Phase 02-gesti-n-de-csd]: Upload never auto-activates a CSD — explicit ActivateCsdAction required — business rule enforced at domain layer
- [Phase 02-gesti-n-de-csd]: Filament 5 uses recordActions() in Table definition — row actions no longer defined on ListRecords page
- [Phase 02-gesti-n-de-csd]: Filament 5 Widget: $view is non-static instance property; actions import from Filament\\Actions\\* not Filament\\Tables\\Actions\\*
- [Phase 02-gesti-n-de-csd]: UploadCsdAction uses serialNumber().decimal() for no_certificado — bytes() returns raw binary unsafe for PostgreSQL UTF-8 varchar
- [Phase 02-gesti-n-de-csd]: CSD test fixtures: self-signed cert with x500UniqueIdentifier OID + OU field enables real phpcfdi isCsd() detection in feature tests
- [Phase 03-01]: Emisor is a singleton model with no SoftDeletes — you never delete the issuer
- [Phase 03-01]: Emisor BelongsToMany regimenesFiscales uses 4 explicit key params because RegimenFiscal uses string clave PK
- [Phase 03-01]: regimen_fiscal_clave and uso_cfdi_clave on receptores are nullable — new receptors can be created without catalog selection
- [Phase 03-01]: precio_unitario uses decimal(12,6) — CFDI 4.0 ValorUnitario requires 6 decimal places
- [Phase 03-01]: ProductoFactory uses hardcoded SAT claves (01010101, E48, 02) — tests must seed SAT catalog tables before using this factory
- [Phase 03-emisor-receptores-y-productos]: EmisorSettings uses protected string $view (non-static) — Filament base Page declares $view as instance property
- [Phase 03-emisor-receptores-y-productos]: EmisorSettings regimenes uses manual options()+sync() — BelongsToMany with string FK clave not auto-wireable by Filament relationship()
- [Phase 03-emisor-receptores-y-productos]: ReceptorResource getEloquentQuery() removes SoftDeletingScope — required for TrashedFilter to show all states
- [Phase 03-03]: ClaveProdServ and ClaveUnidad selects use getSearchResultsUsing() with 50-result limit — avoids loading 53K/2K rows as options
- [Phase 03-03]: Tax template presets query TasaOCuota at runtime by (impuesto, factor, valor_maximo, traslado/retencion) — no hardcoded IDs
- [Phase 03-03]: Filament Repeater uses ->relationship('impuestos') — Filament handles ProductoImpuesto create/update/delete automatically
- [Phase 03-04]: ValidaRfc REGEX_MORAL/REGEX_FISICA require /u Unicode flag — Ñ is 2-byte UTF-8, without /u PCRE counts bytes not chars, silently rejecting valid Mexican RFCs with Ñ
- [Phase 03-04]: Empty string passes ValidaRfc without required rule — ValidaRfc is not ImplicitRule, Laravel skips non-implicit rules for absent values; use required+ValidaRfc together for presence enforcement
- [Phase 03-04]: ProductoFactory hardcodes SAT claves (01010101/E48/02) — tests must beforeEach-seed ClaveProdServ, ClaveUnidad, ObjetoImp, or get FK violations
- [Phase 10]: Phase 10 plan 02: fallback-branch page-level persistence chosen for ProductoAduana because custom DTO action pipeline bypasses Filament default save

### Roadmap Evolution

- Phase 10 added: Producto: complemento Comercio Exterior (maestro) — ProductoAduana 1:1 con Producto precarga FraccionArancelaria, conversion_factor, Marca/Modelo/SubModelo para CCE 2.0

### Pending Todos

None yet.

### Blockers/Concerns

- [Pre-Phase 4]: Finkok SOAP WSDL exact method signatures need verification at implementation time
- [Pre-Phase 4]: Finkok sandbox test CSD credentials must be obtained before integration tests can run
- [Pre-Phase 8]: SAT catalog data source URLs (c_ClaveProdServCP, c_Municipio) must be confirmed from omawww.sat.gob.mx before writing seeders
- [Pre-Phase 9]: Existing TariffClassification seeder source must be audited before Comercio Exterior work begins

## Session Continuity

Last session: 2026-04-15T19:58:19.998Z
Stopped at: Completed 02-01-PLAN.md — CSD data layer: model, enum, builder, factory, 2 DTOs committed (aab2544, dcc2b83)
Resume file: Phase 2 plan 02 (.planning/phases/02-gesti-n-de-csd/02-02-PLAN.md)
