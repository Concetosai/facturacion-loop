# Phase 10: ProductoAduana (maestro CCE 2.0) - Pattern Map

**Mapped:** 2026-04-15
**Files analyzed:** 7 (5 new, 2 modified)
**Analogs found:** 7 / 7

## File Classification

| New/Modified File | Role | Data Flow | Closest Analog | Match Quality |
|-------------------|------|-----------|----------------|---------------|
| `database/migrations/{ts}_create_producto_aduanas_table.php` | migration | schema | `database/migrations/2026_02_28_200003_create_productos_table.php` | exact |
| `app/Models/ProductoAduana.php` | model | CRUD (Eloquent) | `app/Models/Producto.php` | exact |
| `app/Data/ProductoAduanaData.php` | DTO | transform | `app/Data/ProductoData.php` | exact |
| `database/factories/ProductoAduanaFactory.php` | factory | test-data | `database/factories/ProductoFactory.php` | exact |
| `tests/Feature/Models/ProductoAduanaTest.php` | test (feature) | request-response | `tests/Feature/Models/ProductoTest.php` | exact |
| `app/Models/Producto.php` (modify) | model | CRUD (Eloquent) | self + existing HasMany `impuestos()` | exact |
| `app/Filament/Resources/ProductoResource.php` (modify) | Filament resource | request-response | self + `TariffClassificationResource.php` (searchable Select pattern) | exact |

## Pattern Assignments

### `database/migrations/{ts}_create_producto_aduanas_table.php` (migration)

**Analog:** `database/migrations/2026_02_28_200003_create_productos_table.php`

**Full pattern** (lines 1-38) — copy the anonymous-class migration skeleton verbatim, including `declare(strict_types=1)`, `Blueprint $table` typed closure, `timestamps()` + `softDeletes()` at bottom, and `Schema::dropIfExists` in `down()`.

**Key excerpts to replicate:**

```php
// lines 3-10
declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
```

```php
// lines 16-28 — body shape for producto_aduanas
Schema::create('producto_aduanas', function (Blueprint $table): void {
    $table->id();
    $table->foreignId('producto_id')->unique()->constrained()->cascadeOnDelete();
    // fraccion_arancelaria -> tariff_classifications.code (FK string, NOT id)
    $table->string('fraccion_arancelaria_code');   // match TariffClassification.code type
    $table->string('unidad_aduana_clave');          // match CustomUnit.code type
    $table->decimal('conversion_factor', 10, 6)->default(1.0);
    $table->string('marca')->nullable();
    $table->string('modelo')->nullable();
    $table->string('submodelo')->nullable();
    $table->text('notas')->nullable();
    $table->foreign('fraccion_arancelaria_code')->references('code')->on('tariff_classifications');
    $table->foreign('unidad_aduana_clave')->references('code')->on('custom_units');
    $table->timestamps();
    $table->softDeletes();
});
```

Note: `productos` base migration uses `$table->foreign(...)->references('clave')->on(...)` (string FKs, not `foreignId`). Follow that pattern for FKs to catalog tables. Planner: verify column names (`code` vs `clave`) against `TariffClassification` and `CustomUnit` migrations when planning.

---

### `app/Models/ProductoAduana.php` (model, final + PHP 8 attributes)

**Analog:** `app/Models/Producto.php`

**Imports + class header** (lines 1-29):

```php
<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ProductoAduanaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'producto_id',
    'fraccion_arancelaria_code',
    'unidad_aduana_clave',
    'conversion_factor',
    'marca',
    'modelo',
    'submodelo',
    'notas',
])]
#[Table(name: 'producto_aduanas')]
final class ProductoAduana extends Model
{
    /** @use HasFactory<ProductoAduanaFactory> */
    use HasFactory;

    use SoftDeletes;
```

**Cast pattern** (lines 31-39 of Producto.php):

```php
protected function casts(): array
{
    return [
        'conversion_factor' => 'decimal:6',
    ];
}
```

**Inverse relation pattern** — copy shape of `claveUnidad()`/`claveProdServ()` (Producto.php lines 42-57). Example for `productoAduana`:

```php
/** @return BelongsTo<Producto, $this> */
public function producto(): BelongsTo
{
    return $this->belongsTo(Producto::class, 'producto_id');
}

/** @return BelongsTo<TariffClassification, $this> */
public function fraccionArancelaria(): BelongsTo
{
    return $this->belongsTo(TariffClassification::class, 'fraccion_arancelaria_code', 'code');
}

/** @return BelongsTo<CustomUnit, $this> */
public function unidadAduana(): BelongsTo
{
    return $this->belongsTo(CustomUnit::class, 'unidad_aduana_clave', 'code');
}
```

Note the explicit local + owner key tuple (matches Producto.php line 44's `belongsTo(ClaveProdServ::class, 'clave_prod_serv', 'clave')`).

---

### `app/Models/Producto.php` (modify — add `productoAduana()` HasOne)

**Analog:** same file, existing `impuestos()` HasMany (lines 59-63).

**Excerpt to adapt** (lines 12-14 need `use HasOne`):

```php
use Illuminate\Database\Eloquent\Relations\HasOne;
```

**Relation to append after `impuestos()`:**

```php
/** @return HasOne<ProductoAduana, $this> */
public function productoAduana(): HasOne
{
    return $this->hasOne(ProductoAduana::class, 'producto_id');
}
```

**Soft-delete cascade pattern** — Laravel does not natively cascade soft-deletes. Implement via model events (`booted()`) inside `Producto` or within `ProductoAduana` observer. Closest in-repo analog is the `impuestos` cascade test in `tests/Feature/Models/ProductoTest.php` (lines 107-125) which relies on DB `cascadeOnDelete`. For soft-delete cascade, planner should add a `static::deleted()` / `static::restored()` hook inside `Producto::booted()`:

```php
protected static function booted(): void
{
    static::deleted(function (Producto $producto): void {
        if (! $producto->isForceDeleting()) {
            $producto->productoAduana?->delete();
        }
    });

    static::restored(function (Producto $producto): void {
        $producto->productoAduana()->withTrashed()->restore();
    });
}
```

(No existing `booted()` hook in the codebase — this is new territory; derive shape from Laravel docs, not from an analog.)

---

### `app/Data/ProductoAduanaData.php` (DTO)

**Analog:** `app/Data/ProductoData.php` (entire file, 1-19)

**Full copy template:**

```php
<?php

declare(strict_types=1);

namespace App\Data;

use Spatie\LaravelData\Data;

final class ProductoAduanaData extends Data
{
    public function __construct(
        public int $producto_id,
        public string $fraccion_arancelaria_code,
        public string $unidad_aduana_clave,
        public string $conversion_factor,
        public ?string $marca = null,
        public ?string $modelo = null,
        public ?string $submodelo = null,
        public ?string $notas = null,
    ) {}
}
```

Notes:
- `final class` + constructor property promotion (matches project PHP rules).
- `decimal` casts surface as `string` in Laravel — use `public string $conversion_factor` to mirror `ProductoData::$precio_unitario` (line 15).

---

### `database/factories/ProductoAduanaFactory.php`

**Analog:** `database/factories/ProductoFactory.php` (entire file, 1-23)

**Full copy template:**

```php
<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Producto;
use App\Models\ProductoAduana;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ProductoAduana> */
final class ProductoAduanaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'producto_id' => Producto::factory(),
            'fraccion_arancelaria_code' => '01011001',   // seed a canonical test code
            'unidad_aduana_clave' => '01',                // canonical CustomUnit code
            'conversion_factor' => '1.000000',
            'marca' => fake()->company(),
            'modelo' => fake()->bothify('MOD-####'),
            'submodelo' => null,
            'notas' => null,
        ];
    }
}
```

Defaults mirror `ProductoFactory::definition()` style: hardcoded canonical SAT codes (see ProductoFactory lines 16-21 using `'01010101'`, `'E48'`, `'02'`). Tests must seed referenced catalog rows in `beforeEach()` — see test pattern below.

---

### `tests/Feature/Models/ProductoAduanaTest.php`

**Analog:** `tests/Feature/Models/ProductoTest.php`

**Setup pattern** (lines 13-20):

```php
beforeEach(function (): void {
    // Seed catalog rows required by ProductoFactory + ProductoAduanaFactory defaults
    ClaveProdServ::factory()->create(['clave' => '01010101', 'descripcion' => '...']);
    ClaveUnidad::factory()->create(['clave' => 'E48', 'nombre' => '...']);
    ObjetoImp::factory()->create(['clave' => '02', 'descripcion' => '...']);
    TariffClassification::factory()->create(['code' => '01011001', ...]);
    CustomUnit::factory()->create(['code' => '01', ...]);
});
```

**Test cases to replicate** — copy the `it(...)` structure from ProductoTest for:

| ProductoTest case | ProductoAduanaTest analog |
|-------------------|---------------------------|
| `can be created via factory` (22-27) | same |
| `has fillable attributes` (29-36) | same |
| `casts precio_unitario to decimal:6` (38-43) | cast `conversion_factor` to decimal:6 |
| `supports soft delete` (45-53) | same |
| `can be restored after soft delete` (55-63) | same + assert cascade restore from Producto |
| `has claveProdServ BelongsTo` (65-69) | `has producto BelongsTo`, `has fraccionArancelaria BelongsTo`, `has unidadAduana BelongsTo` |
| `uses productos table` (157-160) | `uses producto_aduanas table` |

**New test unique to this phase (cascade behavior):**

```php
it('soft-deletes cascade from Producto to ProductoAduana', function (): void {
    $producto = Producto::factory()
        ->has(ProductoAduana::factory(), 'productoAduana')
        ->create();

    $producto->delete();

    expect(ProductoAduana::query()->where('producto_id', $producto->id)->count())->toBe(0)
        ->and(ProductoAduana::withTrashed()->where('producto_id', $producto->id)->count())->toBe(1);
});
```

Uses `it()` + `expect()->toBe()` chained with `->and(...)` — matches ProductoTest.php lines 24-27 style.

---

### `app/Filament/Resources/ProductoResource.php` (modify)

**Analogs:**
- Self — existing `Section::make('Datos del Producto')` schema (lines 61-124), Toggle usage (line 164), `Get $get` conditional (lines 146-162).
- `app/Filament/Resources/TariffClassificationResource.php` — searchable Select with `getSearchResultsUsing` + `getOptionLabelUsing` for `CustomUnit` (lines 57-83) — reuse verbatim for `unidad_aduana_clave` field.

**1. Toggle pattern** — existing in ProductoResource line 164:

```php
Toggle::make('es_retencion')->label('¿Es retención?')->default(false),
```

Adapt as top-level (outside any Section or in its own row):

```php
Toggle::make('is_exportable')
    ->label('Es exportable (CCE 2.0)')
    ->live()
    ->dehydrated(false)   // virtual field; source of truth is productoAduana existence
    ->afterStateHydrated(function (Toggle $component, ?Producto $record): void {
        $component->state($record?->productoAduana()->exists() ?? false);
    }),
```

**2. Conditional visibility pattern** — copy the `Get $get` closure pattern used in the tax repeater (lines 146-162). Apply to a new tab via `->visible(fn (Get $get): bool => (bool) $get('is_exportable'))`.

**3. Tabs pattern** — no existing usage of `Tabs` in ProductoResource. The current form uses flat `Section::make(...)` (line 61, 125). Planner options:
  - **Option A (minimal deviation):** add a third `Section::make('Comercio Exterior')->visible(...)` after the tax section. Reuses the existing Section pattern (lines 61, 125).
  - **Option B (Filament Tabs):** introduce `Filament\Schemas\Components\Tabs` + `Tabs\Tab`. No in-repo analog — consult Filament docs via `search-docs`.

Recommend Option A for consistency with existing ProductoResource structure. Use Section with `->visible(fn (Get $get): bool => (bool) $get('is_exportable'))`.

**4. Select with searchable Scout/custom lookup** — copy `clave_prod_serv` select (lines 63-85) for `fraccion_arancelaria_code` (which is Scout-indexed on `TariffClassification`):

```php
Select::make('productoAduana.fraccion_arancelaria_code')
    ->label('Fracción Arancelaria')
    ->searchable()
    ->getSearchResultsUsing(
        fn (string $search): array => TariffClassification::search($search)
            ->take(50)
            ->get()
            ->mapWithKeys(fn (TariffClassification $t): array => [$t->code => $t->code.' — '.$t->name])
            ->all()
    )
    ->getOptionLabelUsing(function (?string $value): ?string {
        if ($value === null) {
            return null;
        }

        $name = TariffClassification::query()->where('code', $value)->value('name');

        return $name !== null ? sprintf('%s — %s', $value, $name) : $value;
    })
    ->required(),
```

And for `unidad_aduana_clave`, copy verbatim from TariffClassificationResource.php lines 57-83 (it already does `CustomUnit` searchable select with the exact `code` + `name` shape).

**5. Persistence of nested productoAduana record** — the existing tax repeater uses `->relationship('impuestos')` (line 128). For 1:1 HasOne, Filament supports nested data via a Section bound to a relation. Simplest shape:

```php
Section::make('Comercio Exterior')
    ->visible(fn (Get $get): bool => (bool) $get('is_exportable'))
    ->relationship('productoAduana')   // HasOne — Filament handles create/update
    ->schema([
        // ...fraccion_arancelaria_code, unidad_aduana_clave, conversion_factor, marca, modelo, submodelo, notas
    ]),
```

Planner: verify `relationship()` on Section/Group works for HasOne in Filament v5. If not, fall back to manual handling in `CreateProducto`/`EditProducto` page overrides (`mutateFormDataBeforeCreate`, `handleRecordUpdate`).

**6. Table IconColumn + filter (new in this file)**

Table currently uses `TextColumn` only (lines 199-236) and `TrashedFilter::make()` (line 244). Add after the existing columns:

```php
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Filters\TernaryFilter;

IconColumn::make('exportable')
    ->label('Exportable')
    ->boolean()
    ->state(fn (Producto $record): bool => $record->productoAduana()->exists()),
```

And add to filters array (near line 244):

```php
TernaryFilter::make('exportable')
    ->label('Exportable')
    ->placeholder('Todos')
    ->trueLabel('Solo exportables')
    ->falseLabel('No exportables')
    ->queries(
        true: fn (Builder $query): Builder => $query->whereHas('productoAduana'),
        false: fn (Builder $query): Builder => $query->whereDoesntHave('productoAduana'),
    ),
```

**7. Eager load** — extend `getEloquentQuery()` (lines 260-267):

```php
return parent::getEloquentQuery()
    ->with(['impuestos.tasaOCuota', 'impuestos.impuesto', 'productoAduana'])
    ->withoutGlobalScopes([SoftDeletingScope::class]);
```

---

## Shared Patterns

### Final classes + PHP 8 attributes
**Source:** `app/Models/Producto.php` lines 16-29
**Apply to:** `ProductoAduana`
Use `#[Fillable([...])]` + `#[Table(name: '...')]` + `final class ... extends Model`. Never use `protected $fillable`/`$table` legacy properties.

### DTO shape
**Source:** `app/Data/ProductoData.php` lines 9-18
**Apply to:** `ProductoAduanaData`
`final class X extends Spatie\LaravelData\Data` + constructor property promotion only. No methods unless transformation is needed.

### Test setup seeds catalog rows
**Source:** `tests/Feature/Models/ProductoTest.php` lines 13-20
**Apply to:** Every feature test touching ProductoAduana
`beforeEach(function (): void { ... Factory::create(['clave' => ...]) ... })`. Catalog seeds required because factory defaults reference real SAT codes.

### Relation naming — explicit domain terms
**Source:** Memory rule + `Producto::productoAduana()` (this phase)
**Apply to:** All new relations
Use `productoAduana()` (not `aduana()`), `fraccionArancelaria()` (not `fraccion()`), `unidadAduana()` (not `unidad()`).

### Searchable Select with type-ahead
**Source:** `ProductoResource.php` lines 63-85 (non-Scout) and `TariffClassificationResource.php` lines 57-83 (CustomUnit) and lines 134-147 (Scout)
**Apply to:** `fraccion_arancelaria_code` (Scout-backed), `unidad_aduana_clave` (regular like-search)
Always pair `getSearchResultsUsing` + `getOptionLabelUsing` so the current value renders on edit.

### Conditional visibility
**Source:** `ProductoResource.php` lines 146-162 (`Get $get` inside closure)
**Apply to:** Comercio Exterior section visibility via `->visible(fn (Get $get): bool => (bool) $get('is_exportable'))` + `Toggle::make('is_exportable')->live()`.

### Migration shape
**Source:** `database/migrations/2026_02_28_200003_create_productos_table.php`
**Apply to:** new `producto_aduanas` migration
`declare(strict_types=1)` + anonymous class + `Blueprint $table` typed closure + `timestamps()` + `softDeletes()` + explicit `foreign()->references()->on()` for catalog FKs.

## No Analog Found

| File/Concern | Reason | Fallback |
|--------------|--------|----------|
| Soft-delete cascade hook in `Producto::booted()` | No existing `booted()` override in codebase | Laravel docs — `static::deleted()` + `static::restored()` closures |
| `Filament\Schemas\Components\Tabs` usage | Not used anywhere in current Filament resources | Prefer existing `Section` pattern (Option A) unless user explicitly wants tabs |
| HasOne `->relationship()` on a Section | Only `->relationship('impuestos')` on `Repeater` exists (line 128) | `search-docs` Filament or fall back to page-level `mutateFormDataBeforeCreate`/`handleRecordUpdate` overrides |

## Metadata

**Analog search scope:** `app/Models/`, `app/Data/`, `app/Filament/Resources/`, `database/migrations/`, `database/factories/`, `tests/Feature/`
**Files scanned:** 8 direct reads
**Pattern extraction date:** 2026-04-15
