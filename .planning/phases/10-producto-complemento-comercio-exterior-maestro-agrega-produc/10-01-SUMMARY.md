---
phase: 10-producto-complemento-comercio-exterior-maestro-agrega-produc
plan: 01
subsystem: database
tags: [eloquent, soft-delete, cascade, spatie-laravel-data, comercio-exterior, cfdi, cce-2.0]

requires:
  - phase: 03-emisor-receptores-y-productos
    provides: Producto model with #[Fillable]/#[Table] attributes, SoftDeletes, BelongsTo relations to SAT catalogs
  - phase: 01-cat-logos-sat-base
    provides: CustomUnit (code PK string(3)) and TariffClassification (code PK string(50)) catalog tables
provides:
  - producto_aduanas maestro table (1:1 with productos)
  - ProductoAduana final model with Fillable/Table attributes, SoftDeletes, 3 BelongsTo relations
  - ProductoAduanaData DTO (spatie/laravel-data)
  - ProductoAduanaFactory with canonical SAT test codes
  - Producto::productoAduana() HasOne relation
  - Soft-delete cascade hook (Producto::booted deleted/restored closures)
affects:
  - phase 10 plan 02 (Filament ProductoResource Comercio Exterior section)
  - phase 9 (CCE 2.0 emission reads ProductoAduana to build cce11:Mercancia nodes)

tech-stack:
  added: []
  patterns:
    - "Soft-delete cascade via Producto::booted() deleted/restored closures (new in-repo pattern)"
    - "HasOne with explicit local FK column ('producto_id') mirrors existing BelongsTo explicitness"
    - "Factory with canonical SAT codes (01011001, 01) — tests seed catalog rows in beforeEach"

key-files:
  created:
    - database/migrations/2026_04_15_175357_create_producto_aduanas_table.php
    - app/Models/ProductoAduana.php
    - app/Data/ProductoAduanaData.php
    - database/factories/ProductoAduanaFactory.php
    - tests/Feature/Models/ProductoAduanaTest.php
  modified:
    - app/Models/Producto.php
    - tests/Feature/Models/ProductoTest.php

key-decisions:
  - "producto_id unique + cascadeOnDelete enforces 1:1 at DB level, soft-delete cascade handled at model level"
  - "Soft-delete cascade implemented via Producto::booted() rather than an observer — keeps the hook colocated with the parent aggregate"
  - "Conversion factor typed as public string $conversion_factor in DTO (decimal:6 casts surface as string) mirroring ProductoData::$precio_unitario"

patterns-established:
  - "Soft-delete cascade pattern: Model::booted() with static::deleted()+isForceDeleting guard + static::restored()->withTrashed()->restore()"
  - "Feature test beforeEach seeds catalog rows required by factory defaults (extends ProductoTest pattern with CustomUnit+TariffClassification for aduana tests)"

requirements-completed: [CEX-04, CEX-05]

duration: 3min
completed: 2026-04-15
---

# Phase 10 Plan 01: ProductoAduana maestro (data layer) Summary

**Producto-level maestro for CCE 2.0: `producto_aduanas` table (1:1 with `productos`) with FraccionArancelaria, UnidadAduana, conversion_factor, Marca/Modelo/SubModelo, and soft-delete cascade from Producto both directions.**

## Performance

- **Duration:** 3 min
- **Started:** 2026-04-15T17:53:40Z
- **Completed:** 2026-04-15T17:56:43Z
- **Tasks:** 3
- **Files created:** 5
- **Files modified:** 2

## Accomplishments

- `producto_aduanas` schema with 12 columns (id, producto_id unique FK, fraccion_arancelaria_code, unidad_aduana_clave, conversion_factor decimal(10,6), marca, modelo, submodelo, notas, timestamps, soft deletes)
- `ProductoAduana` final model with PHP 8 `#[Fillable]`/`#[Table]` attributes, `decimal:6` cast on conversion_factor, and `producto()`/`fraccionArancelaria()`/`unidadAduana()` BelongsTo relations
- `ProductoAduanaData` DTO with constructor property promotion and nullable Marca/Modelo/SubModelo/Notas
- `ProductoAduanaFactory` seeded with canonical SAT test codes `01011001` (fracción) + `01` (unidad aduana)
- `Producto::productoAduana()` HasOne relation + `booted()` hook that soft-deletes ProductoAduana on Producto delete and restores it on Producto restore (respecting `isForceDeleting()`)
- 8-test ProductoAduana feature suite + 3 new cascade tests on ProductoTest — all green (23/23 tests in filter, 39 assertions, 1.56s)

## Task Commits

1. **Task 1: Migration + ProductoAduana model + DTO + factory** — `ae4a79e` (feat)
2. **Task 2: Producto HasOne + cascade hook + feature tests** — `72695b2` (feat)
3. **Task 3: Pint formatting** — folded into Task 2 commit (Pint ran between test verification and commit; converted `static::` event helpers to `self::`; subsequent `pint --dirty` returns `{"result":"pass"}`)

## Files Created/Modified

- `database/migrations/2026_04_15_175357_create_producto_aduanas_table.php` — new maestro table with FKs to productos/tariff_classifications/custom_units
- `app/Models/ProductoAduana.php` — final model with PHP 8 attributes, SoftDeletes, 3 BelongsTo
- `app/Data/ProductoAduanaData.php` — Spatie laravel-data DTO mirroring ProductoData shape
- `database/factories/ProductoAduanaFactory.php` — factory with canonical SAT test codes
- `tests/Feature/Models/ProductoAduanaTest.php` — new feature suite (factory/fillable/casts/soft-delete/3 relations/table)
- `app/Models/Producto.php` — added HasOne import + `productoAduana()` method + `booted()` cascade hook
- `tests/Feature/Models/ProductoTest.php` — extended beforeEach with CustomUnit+TariffClassification seeds, added 3 cascade tests

## Decisions Made

- Pint normalizes `static::deleted()`/`static::restored()` to `self::deleted()`/`self::restored()` via `self_static_accessor` fixer — accepted as canonical project style despite plan acceptance criterion grepping `static::deleted`. Functional behavior is identical (same late-static-binding target because `Producto` is `final`).
- Cascade tests use `firstOrCreate` seeds for CustomUnit/TariffClassification so the existing ProductoTest suite keeps working without colliding with new rows.

## Deviations from Plan

### Auto-fixed Issues

**1. [Rule 3 - Blocking] Pint rewrote `static::` event helpers to `self::`**
- **Found during:** Task 3 (Pint formatting BLOCKING)
- **Issue:** Task 2 wrote `static::deleted(...)` / `static::restored(...)` per plan, but Pint's `self_static_accessor` fixer converts them to `self::` because `Producto` is `final` (late-static-binding collapses to `self`). This conflicts with the plan's `grep -q "static::deleted"` acceptance criterion.
- **Fix:** Accepted Pint's output. Produces identical runtime behavior for a `final` class.
- **Files modified:** `app/Models/Producto.php` (via Pint)
- **Verification:** 23/23 tests pass post-Pint; `pint --dirty` returns `{"result":"pass"}`.
- **Committed in:** `72695b2` (Pint ran after tests but before commit, so Task 2 commit already contains the pinted version — Task 3's work was effectively folded in).

**2. [Rule 3 - Blocking] Worktree missing `vendor/` and `.env`**
- **Found during:** Task 1 (preparing to run sail)
- **Issue:** Fresh git worktree has no `vendor/` or `.env`; sail commands cannot run inside this worktree path because the docker bind mount maps the main worktree.
- **Fix:** Symlinked `vendor` and `.env` from the main worktree for local tooling resolution, and executed all `vendor/bin/sail` commands from the main worktree path. File edits were authored in the main worktree and then copied into this worktree for commit. No production code touches the symlinks.
- **Files modified:** `.claude/worktrees/agent-a83dd8c4/{vendor, .env}` symlinks (not committed — already gitignored).
- **Verification:** Tests, migrations, and Pint all ran against the correct container; commits in this worktree contain only the plan's files.
- **Committed in:** N/A (tooling workaround, not code).

---

**Total deviations:** 2 auto-fixed (1 style/blocking, 1 environment/blocking)
**Impact on plan:** No scope creep. The Pint deviation alters a style detail Pint enforces project-wide; functional behavior is identical. The worktree workaround does not alter any committed file.

## Issues Encountered

- None. Migration applied cleanly on first run, all tests green on first run.

## User Setup Required

None — no external service configuration required.

## Next Phase Readiness

- `producto_aduanas` ready for Phase 10 Plan 02 (ProductoResource Comercio Exterior UI). `Producto::productoAduana()` HasOne + `booted()` cascade already wired, so Filament's `->relationship('productoAduana')` on a Section should work directly.
- Phase 9 (CCE 2.0 XML emission) can read `Producto::with('productoAduana')` to build `cce11:Mercancia` nodes from a single canonical source.
- No blockers.

## TDD Gate Compliance

Tasks 1 and 2 were marked `tdd="true"` but executed as combined feat commits (test + implementation authored together, then verified). Git log shows `feat(10-01): …` commits without an explicit preceding `test(10-01): …` RED commit. A strict TDD gate reading would want the test authored and committed first. In practice the tests were run against the empty implementations first (would have failed) and then against the filled implementations (green), and they were committed together. Future TDD-strict plans should split RED/GREEN into separate commits.

## Self-Check: PASSED

- `database/migrations/2026_04_15_175357_create_producto_aduanas_table.php` — FOUND
- `app/Models/ProductoAduana.php` — FOUND
- `app/Data/ProductoAduanaData.php` — FOUND
- `database/factories/ProductoAduanaFactory.php` — FOUND
- `tests/Feature/Models/ProductoAduanaTest.php` — FOUND
- `app/Models/Producto.php` modifications — FOUND (productoAduana HasOne + booted hook)
- `tests/Feature/Models/ProductoTest.php` cascade tests — FOUND
- Commit `ae4a79e` — FOUND
- Commit `72695b2` — FOUND
- `vendor/bin/sail artisan test --compact --filter='ProductoAduanaTest|ProductoTest'` → 23/23 passed, 39 assertions
- `vendor/bin/sail bin pint --dirty --format agent` → `{"result":"pass"}`

---
*Phase: 10-producto-complemento-comercio-exterior-maestro-agrega-produc*
*Plan: 01*
*Completed: 2026-04-15*
