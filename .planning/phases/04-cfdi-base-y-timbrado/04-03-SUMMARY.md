---
phase: 04-cfdi-base-y-timbrado
plan: 03
subsystem: cfdi-calculations
tags: [dto, brick-math, calculation, cfdi, tdd]
requires:
  - app/Data/CsdData.php (convention)
  - Brick\Math\BigDecimal (vendor)
provides:
  - app/Data/CfdiData.php
  - app/Data/CfdiConceptoData.php
  - app/Data/CfdiConceptoImpuestoData.php
  - app/Data/CfdiRelacionadoData.php
  - app/Data/CfdiTimbreData.php
  - app/Actions/Calculations/CalculateCfdiTotalsAction.php
affects:
  - Plan 04-04 (XML builder consumes CfdiData)
  - Plan 04-07 (Filament live preview consumes CalculateCfdiTotalsAction)
tech-stack:
  added:
    - Brick\Math\BigDecimal (HALF_EVEN rounding for fiscal math)
  patterns:
    - Spatie Data DTO + numeric-string PHPDoc
    - Readonly final action with execute() method
key-files:
  created:
    - app/Data/CfdiData.php
    - app/Data/CfdiConceptoData.php
    - app/Data/CfdiConceptoImpuestoData.php
    - app/Data/CfdiRelacionadoData.php
    - app/Data/CfdiTimbreData.php
    - app/Actions/Calculations/CalculateCfdiTotalsAction.php
    - tests/Feature/Actions/Calculations/CalculateCfdiTotalsActionTest.php
  modified: []
decisions:
  - CalculateCfdiTotalsAction returns assoc array (not DTO) to carry recomputed conceptos alongside totals — a return DTO would duplicate CfdiData shape
  - Subtotal/descuento are DERIVED from per-line importes and descuentos (Pitfall 10): the comprobante never accepts an input discount
  - ValorUnitario and cantidad preserved at scale 6, importes at scale 2 HALF_EVEN
metrics:
  tasks: 1
  files: 7
  tests_passing: "5/5 (21 assertions)"
  completed: "2026-04-15"
---

# Phase 04 Plan 03: CFDI DTOs + CalculateCfdiTotalsAction Summary

CFDI calculation primitives for Phase 4: Spatie Data DTOs for the full comprobante shape plus a `brick/math`-backed totals action that produces subtotal, descuento, traslados, retenciones, and total with deterministic HALF_EVEN rounding.

## What Was Built

1. **CfdiConceptoImpuestoData** — per-line tax entry (traslado or retencion), numeric-string base/tasa/importe.
2. **CfdiConceptoData** — line item with 6-decimal cantidad/valor_unitario, 2-decimal descuento/importe, nested impuestos array.
3. **CfdiRelacionadoData** — related CFDI reference (tipo + UUID).
4. **CfdiTimbreData** — TFD attachment (UUID, no_certificado_sat, fecha_timbrado, sello_sat, rfc_prov_certif, sello_cfd).
5. **CfdiData** — full comprobante: header, emisor, receptor, totales, conceptos[], relacionados[], optional timbre.
6. **CalculateCfdiTotalsAction** — iterates conceptos, recomputes importe via `BigDecimal::multipliedBy()->toScale(2, HALF_EVEN)`, sums traslados and retenciones, derives subtotal and descuento, and returns an array shape including the normalized conceptos.
7. **CalculateCfdiTotalsActionTest** — 5 Pest datasets covering: IVA 16%, per-line descuento (Pitfall 10), ISR 10.6667% HALF_EVEN, quantity 3 @ 33.333333 precision, combined traslado+retencion multi-line.

## Test Results

`vendor/bin/sail artisan test --compact --filter=CalculateCfdiTotalsActionTest`:
```
{"result":"passed","tests":5,"passed":5,"assertions":21,"duration_ms":699}
```

## Acceptance Criteria

- [x] `BigDecimal::of` appears 3x in CalculateCfdiTotalsAction (cantidad, valor, descLinea, impImporte)
- [x] Zero occurrences of `bcadd|bcmul|bcsub|floatval|round(` in the action
- [x] Test suite ≥4 assertions (21 actual)
- [x] DTOs present in `app/Data/`

## Deviations from Plan

- **Test file location:** The test helper `makeConcepto()` was defined at the top of the test file (Pest flat file style) instead of using a Pest dataset closure — this keeps the per-test assertions explicit and readable without duplicating the full CfdiConceptoData constructor 5 times.
- **CfdiConceptoData.descuento:** Non-nullable `string` with default `'0'` enforced; the action guards `$c->descuento !== ''` (instead of `?:`) to avoid coercing `'0'` to truthy-false semantics under strict types. Rationale: numeric-string `'0'` is a valid fiscal value and must not be treated as empty.
- **Execution environment:** Worktree did not have a local `vendor/` directory, so files were initially written to the main project to run tests under the existing Sail container, then moved into the worktree for commit. No production code differences; only a build-environment workaround.

## Threat Model Compliance

| Threat  | Mitigation applied |
|---------|--------------------|
| T-04-20 | `numeric-string` PHPDoc on all decimal fields; `BigDecimal::of()` throws `MathException` on non-numeric input (to be caught in higher-level callers) |
| T-04-21 | All arithmetic via `BigDecimal`; test `quantity 3 @ 33.333333 → 100.00` asserts zero float drift |
| T-04-22 | Comprobante descuento is NEVER accepted as input — always summed from per-line `descuento`; covered by `two conceptos with per-line discount` test |

## Known Stubs

None — all DTOs and the action are fully wired and tested. CfdiData.timbre is intentionally nullable (attached post-timbrado in Plan 04-08).

## Commits

| Hash    | Message                                                                          |
|---------|----------------------------------------------------------------------------------|
| aeff1b5 | feat(04-03): add CFDI DTOs and CalculateCfdiTotalsAction with brick/math         |
| 47e306c | test(04-03): cover CalculateCfdiTotalsAction with 5 datasets (21 assertions)     |

## Self-Check: PASSED

- FOUND: app/Data/CfdiData.php
- FOUND: app/Data/CfdiConceptoData.php
- FOUND: app/Data/CfdiConceptoImpuestoData.php
- FOUND: app/Data/CfdiRelacionadoData.php
- FOUND: app/Data/CfdiTimbreData.php
- FOUND: app/Actions/Calculations/CalculateCfdiTotalsAction.php
- FOUND: tests/Feature/Actions/Calculations/CalculateCfdiTotalsActionTest.php
- FOUND commit: aeff1b5
- FOUND commit: 47e306c
- Tests: 5/5 passing, 21 assertions
