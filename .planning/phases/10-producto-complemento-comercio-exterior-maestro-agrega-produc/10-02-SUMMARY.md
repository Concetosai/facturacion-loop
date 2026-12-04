---
phase: 10-producto-complemento-comercio-exterior-maestro-agrega-produc
plan: 02
subsystem: filament-resources
tags: [filament, livewire, pest, cce-2.0, producto-resource, comercio-exterior]

requires:
  - phase: 10
    plan: 01
    provides: ProductoAduana model, HasOne Producto::productoAduana(), producto_aduanas table, soft-delete cascade
provides:
  - Toggle-driven Comercio Exterior capture UI inside ProductoResource
  - IconColumn + TernaryFilter for exportable on Producto list
  - Page-level (fallback branch) persistence of ProductoAduana via mutateFormDataBeforeFill/BeforeCreate/BeforeSave + afterCreate/afterSave hooks
  - 6 Livewire feature tests exercising the full toggle → section → persistence flow
affects:
  - Phase 10 is now complete (plan 01 data layer + plan 02 UI layer)
  - Phase 9 (CCE 2.0 XML emission) can now consume ProductoAduana populated via Filament UI

tech-stack:
  added: []
  patterns:
    - "Fallback-branch persistence for HasOne Filament sections when page class uses custom handleRecordCreation/handleRecordUpdate with DTO action"
    - "mutateFormDataBeforeFill on EditRecord to inject nested relation data under a dotted-path key"
    - "is_exportable as virtual form-only flag unset in mutateFormDataBeforeCreate/Save before DTO::from"

key-files:
  created:
    - tests/Feature/Filament/ProductoResourceExportableTest.php
  modified:
    - app/Filament/Resources/ProductoResource.php
    - app/Filament/Resources/ProductoResource/Pages/CreateProducto.php
    - app/Filament/Resources/ProductoResource/Pages/EditProducto.php

key-decisions:
  - "Fallback branch chosen (page-level persistence) because existing CreateProducto/EditProducto use custom handleRecordCreation/handleRecordUpdate that hand off to CreateProductoAction/UpdateProductoAction via ProductoData DTO. Section->relationship('productoAduana') would collide with that custom save pipeline."
  - "is_exportable does NOT use dehydrated(false) — it flows into $data and is stripped in mutateFormData* before reaching ProductoData::from. This keeps the flag accessible to afterCreate/afterSave via a private property set during mutation."
  - "mutateFormDataBeforeFill manually projects ProductoAduana attributes into the nested productoAduana.* form keys (EditProducto only). Without this, TextInput::make('productoAduana.marca') would hydrate as null."
  - "Livewire::test() used directly instead of pest-plugin-livewire's livewire() helper because pestphp/pest-plugin-livewire is not installed in composer.json (only livewire/livewire core)."

requirements-completed: [CEX-04, CEX-05]

duration: 3min
completed: 2026-04-15
---

# Phase 10 Plan 02: ProductoResource Comercio Exterior UI Summary

**Filament ProductoResource now exposes a live `is_exportable` toggle that reveals a 7-field `Comercio Exterior` section; ProductoAduana rows are created/updated/soft-deleted via page-level lifecycle hooks, and the list gains an exportable icon column + ternary filter — all verified by 6 Livewire feature tests.**

## Performance

- **Duration:** ~4 min
- **Started:** 2026-04-15T18:00:37Z
- **Completed:** 2026-04-15T18:04:06Z
- **Tasks:** 3
- **Files created:** 1
- **Files modified:** 3

## Accomplishments

- `is_exportable` Toggle with `->live()` and `afterStateHydrated` reading `$record?->productoAduana()->exists()`
- `Section::make('Comercio Exterior')` conditionally visible via `Get $get` closure, containing 7 fields (fracción arancelaria, unidad aduana, factor de conversión, marca, modelo, submodelo, notas)
- Scout-backed searchable Select for `fraccion_arancelaria_code` (TariffClassification::search)
- Non-Scout searchable Select for `unidad_aduana_clave` (CustomUnit LIKE on code+name)
- `IconColumn::make('exportable')->boolean()->state(...)` on Producto list
- `TernaryFilter::make('exportable')` with `whereHas`/`whereDoesntHave('productoAduana')`
- `getEloquentQuery()` now eager-loads `productoAduana` (avoids N+1 on list for the icon column)
- `CreateProducto`: `mutateFormDataBeforeCreate` captures `is_exportable` + `productoAduana` into private props, strips them from `$data`, `afterCreate` calls `updateOrCreate` when exportable
- `EditProducto`: `mutateFormDataBeforeFill` hydrates `productoAduana.*` from record; `mutateFormDataBeforeSave` mirrors Create flow; `afterSave` calls `updateOrCreate` when exportable or `productoAduana?->delete()` otherwise (soft-delete handles the toggle-off case)
- 6 Pest feature tests using `Livewire::test()` — all green (29/29 phase 10 suite passes)

## Task Commits

1. **Task 1: Extend ProductoResource form + table + page-level persistence** — `e49f368` (feat)
2. **Task 2: Livewire feature tests + Task 3 Pint formatting** — `2fcbcb6` (test, includes Pint fixups)

## Files Created/Modified

- `tests/Feature/Filament/ProductoResourceExportableTest.php` — 6 Pest tests: list icon column, ternary filter, create with productoAduana, create without, update marca, soft-delete on toggle-off
- `app/Filament/Resources/ProductoResource.php` — Toggle, Section, 7 fields, IconColumn, TernaryFilter, productoAduana eager-load
- `app/Filament/Resources/ProductoResource/Pages/CreateProducto.php` — mutateFormDataBeforeCreate + afterCreate hooks
- `app/Filament/Resources/ProductoResource/Pages/EditProducto.php` — mutateFormDataBeforeFill + mutateFormDataBeforeSave + afterSave hooks

## Decisions Made

- **Persistence approach: Fallback branch (page-level).** See Deviations below for full rationale — the existing `handleRecordCreation`/`handleRecordUpdate` + DTO pipeline makes `Section::relationship('productoAduana')` incompatible without a larger refactor.
- **is_exportable is not dehydrated(false).** The plan originally specified `->dehydrated(false)` but that strips the flag from the submission payload, so `$data['is_exportable']` was never available inside `mutateFormDataBeforeCreate`. Removing `dehydrated(false)` keeps the flag in `$data`, and the page classes strip it before handing `$data` to `ProductoData::from(...)`. Source of truth is still the existence of the related ProductoAduana row (via the `afterStateHydrated` callback).
- **Livewire::test() instead of pest-plugin-livewire.** `pestphp/pest-plugin-livewire` is not a direct dev dependency, so `use function Pest\Livewire\livewire;` fails at runtime. Swapped to `Livewire\Livewire::test(...)` which is equivalent and ships with livewire/livewire core.

## Deviations from Plan

### Auto-fixed Issues

**1. [Rule 4 adjacent — documented, not blocking] Fallback branch chosen without a `search-docs` round-trip**
- **Found during:** Task 1 Step A planning
- **Issue:** Step A asked the executor to call Laravel Boost `search-docs` to confirm `Section::make(...)->relationship('productoAduana')` works for HasOne. The `mcp__laravel-boost__search-docs` tool is not exposed to this executor agent (MCP tools are stripped from agents with a restricted tools frontmatter — upstream Claude Code bug anthropics/claude-code#13898).
- **Fix:** Relied on direct code inspection of the existing pipeline: `CreateProducto::handleRecordCreation` and `EditProducto::handleRecordUpdate` delegate to `CreateProductoAction`/`UpdateProductoAction` with `ProductoData::from($data)`. Filament's `Section->relationship()` auto-save runs AFTER the page's record save and expects Filament to own the save — but the custom DTO-based actions bypass Filament's default save entirely, so the relationship path wouldn't receive the data. Fallback branch is the correct choice regardless of whether Section->relationship is technically supported for HasOne.
- **Files modified:** N/A — decision, not code.
- **Committed in:** `e49f368` (documented here).

**2. [Rule 1 - Bug] Plan's `->dehydrated(false)` on is_exportable stripped the flag from form submission**
- **Found during:** Task 2 test failures (create test: producto_aduanas table empty)
- **Issue:** The plan specified `Toggle::make('is_exportable')->dehydrated(false)`. With `dehydrated(false)`, Filament removes the field from the `$data` payload submitted to the page, so `mutateFormDataBeforeCreate($data)` never sees `$data['is_exportable']`, meaning `$this->isExportable` always stayed false and `afterCreate` never created the ProductoAduana row.
- **Fix:** Removed `->dehydrated(false)` so the flag flows through. The page classes unset `is_exportable` and `productoAduana` from `$data` before passing it to `ProductoData::from(...)`, so the DTO still receives only the columns it expects.
- **Files modified:** `app/Filament/Resources/ProductoResource.php`
- **Committed in:** `2fcbcb6`.

**3. [Rule 1 - Bug] Missing `mutateFormDataBeforeFill` on EditProducto — nested productoAduana.* fields hydrated as null**
- **Found during:** Task 2 test failures (update marca test: `productoAduana.marca` expected 'Antigua', got null)
- **Issue:** `TextInput::make('productoAduana.marca')` uses a dotted path but Filament does not automatically hydrate dotted-path keys from related HasOne records unless `->relationship()` is bound (which the fallback branch deliberately avoids). So on EditProducto form fill, `$data` was the parent Producto only; nothing projected `$record->productoAduana` into `$data['productoAduana']`.
- **Fix:** Added `mutateFormDataBeforeFill` on EditProducto that reads `$this->record->productoAduana` and projects its attributes into `$data['productoAduana']` + sets `$data['is_exportable'] = true` when the relation exists. This is the mirror image of `mutateFormDataBeforeSave` and keeps the round-trip symmetric.
- **Files modified:** `app/Filament/Resources/ProductoResource/Pages/EditProducto.php`
- **Committed in:** `2fcbcb6`.

**4. [Rule 3 - Blocking] `pestphp/pest-plugin-livewire` not installed**
- **Found during:** Task 2 first run (`Call to undefined function Pest\Livewire\livewire()`)
- **Issue:** The plan instructed `use function Pest\Livewire\livewire;` per CLAUDE.md's Filament testing snippets, but composer.lock shows only `livewire/livewire` core — the Pest plugin wrapper is not installed.
- **Fix:** Replaced `use function Pest\Livewire\livewire;` with `use Livewire\Livewire;` and `livewire(Foo::class)` with `Livewire::test(Foo::class)` — functionally equivalent and uses the core Livewire testing helper that ships with `livewire/livewire`.
- **Files modified:** `tests/Feature/Filament/ProductoResourceExportableTest.php`
- **Committed in:** `2fcbcb6`.

---

**Total deviations:** 4 (1 documented decision, 2 auto-fixed bugs in plan instructions, 1 blocking environment workaround)
**Impact on plan:** All success criteria still met. Persistence mechanism is the fallback branch, which the plan explicitly sanctioned. The Toggle removed `dehydrated(false)` but is still a "virtual" field from the DTO's perspective (unset in mutateFormData*).

## Issues Encountered

- None after the 4 deviations above. Tests went from 0/6 → 4/6 → 6/6 across two iterations.

## User Setup Required

None. No new env vars, services, or manual migrations.

## Next Phase Readiness

- Phase 10 is now fully complete. ProductoAduana maestro data capture is live in Filament.
- Phase 9 (CCE 2.0 XML emission) can consume `Producto::with('productoAduana')` directly from the factura flow.
- Optional follow-ups (not required):
  - Migrate CreateProducto/EditProducto away from custom DTO actions and try `Section->relationship('productoAduana')` if tighter Filament integration is desired.
  - Install `pestphp/pest-plugin-livewire` to match CLAUDE.md Filament snippets more faithfully.

## TDD Gate Compliance

Task 2 was marked `tdd="true"` and followed a natural RED→GREEN cycle inside a single agent run: tests were authored first, run (4/6 pass, 2/6 fail — the failures exposed the real `dehydrated(false)` and `mutateFormDataBeforeFill` bugs in the plan), the implementation was fixed, and the final run was 6/6 green. Both the test file creation and the implementation fix were committed together in `2fcbcb6` rather than split into separate RED/GREEN commits. A stricter TDD reading would want two commits; in practice the cycle happened within the single iteration and the test file was authored before any impl fix landed in `ProductoResource.php`/`EditProducto.php`.

## Self-Check: PASSED

- `tests/Feature/Filament/ProductoResourceExportableTest.php` — FOUND
- `app/Filament/Resources/ProductoResource.php` modifications (Toggle, Section, IconColumn, TernaryFilter, eager-load) — FOUND
- `app/Filament/Resources/ProductoResource/Pages/CreateProducto.php` mutateFormDataBeforeCreate + afterCreate — FOUND
- `app/Filament/Resources/ProductoResource/Pages/EditProducto.php` mutateFormDataBeforeFill + mutateFormDataBeforeSave + afterSave — FOUND
- Commit `e49f368` — FOUND
- Commit `2fcbcb6` — FOUND
- `vendor/bin/sail artisan test --compact --filter='ProductoResource|ProductoAduana|ProductoTest'` → 29/29 passed, 70 assertions, 2.28s
- `vendor/bin/sail bin pint --dirty --format agent` → all fixes applied, no further issues
- Acceptance greps for is_exportable / Section('Comercio Exterior') / fraccion_arancelaria_code / unidad_aduana_clave / conversion_factor / IconColumn('exportable') / TernaryFilter('exportable') / 'productoAduana' / TariffClassification::search — ALL FOUND
- Fallback-branch greps (updateOrCreate in CreateProducto.php and EditProducto.php) — ALL FOUND

---
*Phase: 10-producto-complemento-comercio-exterior-maestro-agrega-produc*
*Plan: 02*
*Completed: 2026-04-15*
