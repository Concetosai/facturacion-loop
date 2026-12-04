---
phase: 04-cfdi-base-y-timbrado
plan: 08
subsystem: cfdi
tags: [filament, cfdi, egreso, invoice-serie, relacionados]
requires: [04-07]
provides: [InvoiceSerieResource, CfdiEgresoForm]
affects: [CfdiResource, CreateCfdi]
tech-stack:
  added: []
  patterns:
    - Filament searchable select with getSearchResultsUsing/getOptionLabelUsing
    - afterStateUpdated cross-field pre-fill (D-16)
    - Repeater nested path traversal (../../field)
key-files:
  created:
    - app/Filament/Resources/InvoiceSerieResource.php
    - app/Filament/Resources/InvoiceSerieResource/Pages/ListInvoiceSeries.php
    - app/Filament/Resources/InvoiceSerieResource/Pages/CreateInvoiceSerie.php
    - app/Filament/Resources/InvoiceSerieResource/Pages/EditInvoiceSerie.php
    - tests/Feature/Filament/CfdiResource/CreateEgresoTest.php
    - tests/Feature/Filament/InvoiceSerieResource/InvoiceSerieResourceTest.php
  modified:
    - app/Filament/Resources/CfdiResource.php
    - app/Filament/Resources/CfdiResource/Pages/CreateCfdi.php
decisions:
  - "CreateCfdi maps cfdi_relacionados rows into CfdiRelacionadoData DTOs in a dedicated mapRelacionados helper"
  - "Egreso searchable select uses uuid as the stored value (matches DB schema) to simplify afterStateUpdated pre-fill"
metrics:
  duration: ~25m
  completed: 2026-04-15
---

# Phase 04 Plan 08: CFDI Egreso + InvoiceSerieResource Summary

One-liner: Adds Filament CRUD for invoice series and extends CfdiResource to create Egreso (nota de crédito) CFDIs with CfdiRelacionados pre-filling receptor/moneda from a searchable Stamped CFDI list.

## What Shipped

- **InvoiceSerieResource** (`Facturación` nav group): list/create/edit pages for `invoice_series` with fields `codigo`, `siguiente_folio`, `activo`, `emisor_id`. Default emisor pre-loaded from first Emisor.
- **CfdiResource Egreso support**:
  - `tipo_comprobante` select adds `E → Egreso` option (already `live()`).
  - `Tab "Relacionados"` shown when `tipo_comprobante === 'E'` (was already visible-only for Egreso in Plan 07; now the form rewires its repeater).
  - The inner repeater replaces the prior two-field (`cfdi_relacionado_id` + free `uuid_relacionado`) layout with a single `Select::make('uuid_relacionado')` that:
    - Searches `Cfdi::whereStamped()` filtered by `../../receptor_id` (mitigates T-04-70: prevents referencing CFDIs from other receptors).
    - Search labels include `Folio`, partial UUID, and `total`.
    - `afterStateUpdated` looks up the source CFDI and sets `../../receptor_id` + `../../moneda_clave` (D-16 pre-fill).
    - `getOptionLabelUsing` restores labels on form re-render.
- **CreateCfdi page**: adds `mapRelacionados()` that converts Filament form rows to `CfdiRelacionadoData[]`, replacing the previous hardcoded `[]` stub. The existing `CreateCfdiDraftAction` loop now receives real data and persists `cfdi_relacionados` rows with `tipo_relacion_clave` + `uuid_relacionado`.

## Tests

| Test | Result |
|------|--------|
| `tests/Feature/Filament/InvoiceSerieResource/InvoiceSerieResourceTest.php::admin creates a new InvoiceSerie` | pass |
| `tests/Feature/Filament/InvoiceSerieResource/InvoiceSerieResourceTest.php::admin lists InvoiceSeries` | pass |
| `tests/Feature/Filament/CfdiResource/CreateEgresoTest.php::creates a CFDI Egreso with a cfdi_relacionados row referencing a stamped Ingreso` | pass |

Verification command run:
```
php artisan test --compact --filter="CreateEgresoTest|InvoiceSerieResourceTest"
=> 3 passed (13 assertions)
```

Broader smoke check (`--filter="CfdiResource|CreateCfdi|InvoiceSerie"`): 13 passed / 52 assertions — no regressions on Plan 07 tests.

`vendor/bin/pint --dirty`: `{"result":"pass"}`.

## Requirements Closed

- CFDI-02 — InvoiceSerie CRUD available from admin panel.
- CFDI-04 — Egreso (nota de crédito) creation path with typed relación.
- CFDI-08 — CFDI Relacionados searchable select restricted to Stamped CFDIs of the same receptor, with auto pre-fill.

## Threat Model Follow-through

| Threat ID | Category | Disposition | Implemented Mitigation |
|-----------|----------|-------------|------------------------|
| T-04-70 | Tampering | mitigate | Searchable select `whereStamped()->when($receptorId, …)` restricts cross-receptor references. UI cannot surface CFDIs outside the selected receptor. |
| T-04-71 | Information Disclosure | accept | Admin-only Filament panel (single-tenant); no change. |

Note: stronger server-side validation (e.g., in `CreateCfdiDraftAction`) was not added here; the plan scopes the mitigation to the UI filter, which matches the accepted disposition. A future plan may add explicit assertion in the Action.

## Deviations from Plan

None material. Minor clarifications:

- **Rule 2 - Correctness**: The plan sketch kept `afterStateUpdated` on the select, but the existing repeater also needed `getOptionLabelUsing` for the select to re-render labels after persistence — added for UX correctness.
- **Rule 3 - Blocker**: Running tests from the worktree required routing fixtures through the main repo's Docker mount (the worktree has no dedicated vendor). Resolved by copying modified files into the main repo tree, running the filter, and reverting; main repo working tree was left clean after execution.

## Known Stubs

None.

## Threat Flags

None.

## Self-Check: PASSED

- `app/Filament/Resources/InvoiceSerieResource.php` — FOUND
- `app/Filament/Resources/InvoiceSerieResource/Pages/{List,Create,Edit}InvoiceSerie*.php` — FOUND
- `app/Filament/Resources/CfdiResource.php` — MODIFIED (contains `whereStamped` + Egreso option)
- `app/Filament/Resources/CfdiResource/Pages/CreateCfdi.php` — MODIFIED (`mapRelacionados`, CfdiRelacionadoData)
- `tests/Feature/Filament/CfdiResource/CreateEgresoTest.php` — FOUND
- `tests/Feature/Filament/InvoiceSerieResource/InvoiceSerieResourceTest.php` — FOUND
- Commit `a8f98d8` — FOUND
