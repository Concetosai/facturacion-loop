---
phase: 04-cfdi-base-y-timbrado
plan: 02
subsystem: cfdi-data-layer
tags: [migrations, eloquent, factories, tests]
requires: [04-01]
provides: [cfdi-model, cfdi-builder, invoice-serie-model, cfdi-factories]
affects: []
tech_stack:
  added: []
  patterns: [Model+Builder+Enum, Fillable attribute, explicit relation names, HasMany/BelongsTo, SoftDeletes]
key_files:
  created:
    - database/migrations/2026_04_16_100000_create_invoice_series_table.php
    - database/migrations/2026_04_16_100001_create_cfdis_table.php
    - database/migrations/2026_04_16_100002_create_cfdi_conceptos_table.php
    - database/migrations/2026_04_16_100003_create_cfdi_concepto_impuestos_table.php
    - database/migrations/2026_04_16_100004_create_cfdi_relacionados_table.php
    - app/Models/InvoiceSerie.php
    - app/Models/Cfdi.php
    - app/Models/CfdiConcepto.php
    - app/Models/CfdiConceptoImpuesto.php
    - app/Models/CfdiRelacionado.php
    - app/Builders/CfdiBuilder.php
    - database/factories/InvoiceSerieFactory.php
    - database/factories/CfdiFactory.php
    - database/factories/CfdiConceptoFactory.php
    - database/factories/CfdiConceptoImpuestoFactory.php
    - database/factories/CfdiRelacionadoFactory.php
    - tests/Feature/Models/CfdiModelTest.php
    - tests/Feature/Models/InvoiceSerieModelTest.php
  modified: []
decisions:
  - moneda_clave persisted as plain char(3) (no FK) because currencies.code is not unique PK; moneda() relation points to Currency via code as owner key
requirements: [CFDI-03, CFDI-04, CFDI-08, CFDI-09]
metrics:
  duration: ~15m
  completed: 2026-04-15
---

# Phase 4 Plan 02: CFDI Data Layer Summary

Normalized CFDI data layer with 5 tables, 5 Eloquent models (Cfdi, CfdiConcepto, CfdiConceptoImpuesto, CfdiRelacionado, InvoiceSerie), CfdiBuilder query scopes, 5 factories, and 12 passing model tests.

## What Was Built

**Migrations (5):** invoice_series, cfdis (with FK to emisores/receptores/csds/invoice_series + FK to catalogs tipos_comprobante, formas_pago, metodos_pago, usos_cfdi; indexed status and idempotency_hash; unique uuid and unique (emisor_id, invoice_serie_id, folio)), cfdi_conceptos (cascadeOnDelete to cfdis), cfdi_concepto_impuestos (cascadeOnDelete to conceptos), cfdi_relacionados (cascadeOnDelete + FK tipos_relacion).

**Models:** All `final class`, strict types, `#[Fillable]` attribute, explicit relation names per `feedback_naming_relations.md`:
- `Cfdi` — uses `CfdiBuilder` via `#[UseEloquentBuilder]`, SoftDeletes, casts status→CfdiStatus, tipo_comprobante_clave→TipoDeComprobanteEnum, fecha/fecha_timbrado→datetime. Relations: emisor, receptor, csd, serie, tipoComprobante, formaPago, metodoPago, moneda, usoCfdi, conceptos (HasMany), cfdiRelacionados (HasMany).
- `CfdiConcepto` — BelongsTo cfdi/producto/claveProdServ/claveUnidad/objetoImp + HasMany impuestos.
- `CfdiConceptoImpuesto` — BelongsTo concepto/impuesto/tipoFactor.
- `CfdiRelacionado` — BelongsTo cfdi/tipoRelacion.
- `InvoiceSerie` — BelongsTo emisor + HasMany cfdis.

**Builder:** `CfdiBuilder` with `whereDraft()`, `wherePending()`, `whereStamped()`, `whereFailed()` (exact template from CsdBuilder).

**Factories:** All 5 factories with sensible defaults; `CfdiFactory::stamped()` state sets uuid, folio=1, status=Stamped, fecha/fecha_timbrado=now, xml_stamped stub.

**Tests:** 12 tests / 31 assertions, all green:
- `CfdiModelTest` (8 tests): Draft persistence without folio, conceptos relation, cfdiRelacionados relation, concepto→impuestos relation, whereDraft/whereStamped scopes, stamped() state, cascade forceDelete, soft delete.
- `InvoiceSerieModelTest` (4 tests): siguiente_folio=1 default, BelongsTo emisor, unique (emisor_id, codigo) constraint, HasMany cfdis.

## Commits

- `244d6ac` feat(04-02): add CFDI data layer (migrations, models, builder, factories)
- `75d4e27` test(04-02): add Cfdi and InvoiceSerie model tests

## Verification

```
vendor/bin/sail artisan migrate:fresh --no-interaction
→ all 35 migrations run DONE

vendor/bin/sail artisan test --compact --filter="CfdiModelTest|InvoiceSerieModelTest"
→ {"result":"passed","tests":12,"passed":12,"assertions":31,"duration_ms":1048}

vendor/bin/sail bin pint --dirty --format agent
→ {"result":"pass"}
```

## Acceptance Criteria

- [x] `migrate:fresh` runs without error
- [x] `grep "class CfdiBuilder" app/Builders/CfdiBuilder.php` finds the class
- [x] `grep "cfdiRelacionados" app/Models/Cfdi.php` finds explicit relation name
- [x] `grep "xml_pre_stamp"` finds the column in cfdis migration
- [x] 5 factories exist in `database/factories/`
- [x] Test suite green (12 tests, 31 assertions)

## Decisions Made

**moneda_clave is not FK-constrained.** The `currencies` table (Phase 3) uses `id` as PK with `code` as a non-unique string column — so a foreign key on `moneda_clave → currencies.code` is not valid. The column is kept as `char(3) default 'MXN'` with no FK; the `moneda()` BelongsTo relation on `Cfdi` still points to `Currency` via the `code` owner key for read purposes. A future plan may promote `currencies.code` to unique to enable DB-level FK enforcement.

## Deviations from Plan

**None structural** — plan executed as written, aside from the moneda_clave FK decision documented above (Rule 3: blocking issue resolved inline since strict FK would have failed migration).

## Self-Check: PASSED

All 18 created files exist:
- 5 migrations, 5 models, 1 builder, 5 factories, 2 test files
- Both commits (244d6ac, 75d4e27) present in `git log`.
