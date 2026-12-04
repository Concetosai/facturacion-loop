---
phase: 10-producto-complemento-comercio-exterior-maestro-agrega-produc
reviewed: 2026-04-15T00:00:00Z
depth: standard
files_reviewed: 11
files_reviewed_list:
  - app/Data/ProductoAduanaData.php
  - app/Filament/Resources/ProductoResource.php
  - app/Filament/Resources/ProductoResource/Pages/CreateProducto.php
  - app/Filament/Resources/ProductoResource/Pages/EditProducto.php
  - app/Models/Producto.php
  - app/Models/ProductoAduana.php
  - database/factories/ProductoAduanaFactory.php
  - database/migrations/2026_04_15_175357_create_producto_aduanas_table.php
  - tests/Feature/Filament/ProductoResourceExportableTest.php
  - tests/Feature/Models/ProductoAduanaTest.php
  - tests/Feature/Models/ProductoTest.php
findings:
  critical: 0
  warning: 4
  info: 4
  total: 8
status: issues_found
---

# Phase 10: Code Review Report

**Reviewed:** 2026-04-15
**Depth:** standard
**Files Reviewed:** 11
**Status:** issues_found

## Summary

Phase 10 adds the `ProductoAduana` maestro (CCE 2.0) sibling model to `Producto`, wires it into the Filament `ProductoResource` via a conditional section driven by an `is_exportable` toggle, and covers the flow with model and Filament feature tests. The overall structure is clean, follows the project's Filament v5 and Laravel v13 conventions, preserves soft-delete/restore cascading in `Producto::booted()`, and adds sensible relationship method names (`productoAduana`, `fraccionArancelaria`, `unidadAduana`) matching the project's naming-memory rule.

No critical bugs or security issues were found. However, there are four warnings worth addressing before merge, most importantly a **soft-delete re-activation path** that will hit a UNIQUE constraint on `producto_id`, and a **dead-code DTO** (`ProductoAduanaData`) that is defined but never used — contradicting the user-memory "Prefer DTOs over raw arrays" guideline.

## Warnings

### WR-01: `ProductoAduanaData` DTO declared but never used

**File:** `app/Data/ProductoAduanaData.php:1-21`
**Issue:** The DTO is defined but neither `CreateProducto::afterCreate()` nor `EditProducto::afterSave()` constructs or consumes it. Both pages persist aduana data via `updateOrCreate($this->productoAduanaData)` using a raw `array<string, mixed>`. This contradicts the project guideline "Prefer DTOs over raw arrays — use `app/Data/` DTOs instead of typed arrays between layers." Either wire the DTO through (ideally via a dedicated `SyncProductoAduanaAction`) or remove the unused class.
**Fix:**
```php
// In CreateProducto::afterCreate() / EditProducto::afterSave()
$payload = ProductoAduanaData::from([
    ...$this->productoAduanaData,
    'producto_id' => $record->id,
])->toArray();

$record->productoAduana()->updateOrCreate(
    ['producto_id' => $record->id],
    $payload,
);
```
Better: introduce `App\Actions\SyncProductoAduanaAction` that accepts `Producto` + `ProductoAduanaData` and encapsulates the updateOrCreate/restore/soft-delete branches, mirroring `CreateProductoAction`/`UpdateProductoAction`.

### WR-02: `conversion_factor` lacks numeric bounds validation

**File:** `app/Filament/Resources/ProductoResource.php:184-189`
**Issue:** The field is marked `numeric()` but has no `minValue`/`maxValue`. The underlying column is `decimal(10, 6)` (max ≈ 9999.999999), so a value ≥ 10000 or negative will be accepted by the form and then blow up the DB INSERT. `0` is also semantically invalid for a CCE 2.0 conversion factor. `ProductoAduanaData::$conversion_factor` is typed as `string` with no validation either.
**Fix:**
```php
TextInput::make('productoAduana.conversion_factor')
    ->label('Factor de conversión')
    ->numeric()
    ->step(0.000001)
    ->minValue(0.000001)
    ->maxValue(9999.999999)
    ->default('1.000000')
    ->required(),
```

### WR-03: UNIQUE on `producto_id` breaks the off→on re-enable flow

**File:** `database/migrations/2026_04_15_175357_create_producto_aduanas_table.php:18`, `app/Filament/Resources/ProductoResource/Pages/EditProducto.php:96-107`
**Issue:** The migration declares `$table->foreignId('producto_id')->unique()`. When a user flips `is_exportable` off, `afterSave()` soft-deletes the `ProductoAduana` (row still exists with `deleted_at`). If the user later flips the toggle back on, `afterSave()` calls `$record->productoAduana()->updateOrCreate([...])`, but the `productoAduana` relation applies the `SoftDeletingScope` and won't find the trashed row — so it attempts an INSERT, which fails on the UNIQUE index on `producto_id`. No feature test covers this off→on round-trip.
**Fix:** Restore the trashed aduana before updating, and add a regression test:
```php
// EditProducto::afterSave()
if ($this->isExportable && $this->productoAduanaData !== null) {
    $aduana = $record->productoAduana()->withTrashed()->first();

    if ($aduana !== null) {
        if ($aduana->trashed()) {
            $aduana->restore();
        }
        $aduana->update($this->productoAduanaData);
    } else {
        $record->productoAduana()->create($this->productoAduanaData);
    }

    return;
}

$record->productoAduana?->delete();
```
Alternative: replace the fluent `unique()` with a partial unique index (`WHERE deleted_at IS NULL`) via a raw `DB::statement`, since Laravel's Blueprint does not emit partial indexes natively.

### WR-04: `afterCreate` silently drops aduana data when payload is missing

**File:** `app/Filament/Resources/ProductoResource/Pages/CreateProducto.php:55-57`
**Issue:** `if (! $this->isExportable || $this->productoAduanaData === null) { return; }` silently no-ops even when `is_exportable === true` but `productoAduanaData === null`. Filament required-field validation normally prevents this, but any future form-state bug or programmatic invocation could silently create a `Producto` without its CCE sibling — a data-integrity loss that's hard to detect.
**Fix:** Surface the inconsistency:
```php
if (! $this->isExportable) {
    return;
}

if ($this->productoAduanaData === null) {
    throw new \RuntimeException(
        'is_exportable was enabled but productoAduana payload was not captured.'
    );
}

$record->productoAduana()->updateOrCreate(
    ['producto_id' => $record->id],
    $this->productoAduanaData,
);
```

## Info

### IN-01: Repeated `value()` queries in `getOptionLabelUsing`

**File:** `app/Filament/Resources/ProductoResource.php:78-89, 101-112, 150-159, 173-182`
**Issue:** Each `getOptionLabelUsing` closure issues a fresh single-column `->value(...)` query on every render. For edit pages and tables this produces several avoidable round-trips. Out of v1 perf scope, but worth a request-scoped cache or an in-memory `once()` helper later.

### IN-02: Tax-template lookups rely on exact decimal string literals

**File:** `app/Filament/Resources/ProductoResource.php:378, 391, 402, 426`
**Issue:** `->where('valor_maximo', '0.160000')` compares against a literal string. If the underlying `TasaOCuota.valor_maximo` decimal is stored with a different scale (e.g., `0.1600`), the lookup silently returns `null` and the template applies a broken row with `tasa_o_cuota_id => null`. Confirm scale matches, or use a tolerant comparison:
```php
->whereRaw('ROUND(valor_maximo, 6) = ?', [0.16])
```

### IN-03: `getEloquentQuery` removes `SoftDeletingScope` globally

**File:** `app/Filament/Resources/ProductoResource.php:351-358`
**Issue:** Dropping `SoftDeletingScope` at the resource level means every list, edit action, table export, and relation fetch sees trashed rows — not just the explicit `TrashedFilter`. The idiomatic Filament pattern is to rely on `TrashedFilter::make()` (already present on line 326) without removing the global scope. Verify this is intentional; if it's only for the trashed filter UX, the `withoutGlobalScopes` call is unnecessary and may leak archived products elsewhere (e.g., into future reports or API resources using the same query).
**Fix:**
```php
public static function getEloquentQuery(): Builder
{
    return parent::getEloquentQuery()
        ->with(['impuestos.tasaOCuota', 'impuestos.impuesto', 'productoAduana']);
}
```

### IN-04: `ProductoAduanaData::$producto_id` is required but unavailable from form payload

**File:** `app/Data/ProductoAduanaData.php:12`
**Issue:** The constructor requires `producto_id` as its first parameter, but the Filament form never captures it — the parent `Producto` doesn't exist yet in `mutateFormDataBeforeCreate`, and on edit the FK is implicit via the relation. This makes `ProductoAduanaData::from($formArray)` impossible from the current form payload, which is likely a contributing reason the DTO is currently unused (see WR-01).
**Fix:** Make it nullable and defaulted:
```php
public function __construct(
    public string $fraccion_arancelaria_code,
    public string $unidad_aduana_clave,
    public string $conversion_factor,
    public ?string $marca = null,
    public ?string $modelo = null,
    public ?string $submodelo = null,
    public ?string $notas = null,
    public ?int $producto_id = null,
) {}
```

---

_Reviewed: 2026-04-15_
_Reviewer: Claude (gsd-code-reviewer)_
_Depth: standard_
