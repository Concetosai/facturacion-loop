# Phase 4: CFDI Base y Timbrado — Pattern Map

**Mapped:** 2026-04-15
**Files analyzed:** 38 new files
**Analogs found:** 33 / 38

## File Classification

| New/Modified File | Role | Data Flow | Closest Analog | Match Quality |
|-------------------|------|-----------|----------------|---------------|
| `app/Models/Cfdi.php` | Model | CRUD | `app/Models/Csd.php` | exact (Model + Builder + Enum status) |
| `app/Models/CfdiConcepto.php` | Model | CRUD child | `app/Models/Producto.php` | exact (BelongsTo catalogs + HasMany) |
| `app/Models/CfdiConceptoImpuesto.php` | Model | CRUD child | `app/Models/ProductoImpuesto.php` | exact |
| `app/Models/CfdiRelacionado.php` | Model | CRUD child | `app/Models/ProductoImpuesto.php` | role-match |
| `app/Models/InvoiceSerie.php` | Model | CRUD | `app/Models/Csd.php` | role-match |
| `app/Builders/CfdiBuilder.php` | Builder | query | `app/Builders/CsdBuilder.php` | exact |
| `app/Enums/CfdiStatus.php` | Enum | — | `app/Enums/CsdStatus.php` | exact |
| `app/Enums/TipoDeComprobanteEnum.php` | Enum | — | `app/Enums/CsdStatus.php` | role-match (no color) |
| `app/Enums/FinkokFaultCode.php` | Enum | — | `app/Enums/CsdStatus.php` | role-match |
| `database/migrations/*create_invoice_series_table.php` | Migration | — | `2026_02_28_100000_create_csds_table.php` | exact |
| `database/migrations/*create_cfdis_table.php` | Migration | — | `2026_02_28_100000_create_csds_table.php` | exact |
| `database/migrations/*create_cfdi_conceptos_table.php` | Migration | — | `2026_02_28_200003_create_productos_table.php` | exact |
| `database/migrations/*create_cfdi_concepto_impuestos_table.php` | Migration | — | `2026_02_28_200004_create_producto_impuestos_table.php` | exact |
| `database/migrations/*create_cfdi_relacionados_table.php` | Migration | — | `2026_02_28_200004_create_producto_impuestos_table.php` | role-match |
| `app/Data/CfdiData.php` | DTO | transform | `app/Data/CsdData.php` | exact |
| `app/Data/CfdiConceptoData.php` | DTO | transform | `app/Data/ProductoData.php` | exact |
| `app/Data/CfdiConceptoImpuestoData.php` | DTO | transform | `app/Data/TaxLineData.php` | exact |
| `app/Data/CfdiRelacionadoData.php` | DTO | transform | `app/Data/ProductoData.php` | role-match |
| `app/Data/CfdiTimbreData.php` | DTO | transform | `app/Data/TotalResultData.php` | role-match |
| `app/Data/Pac/PacStampRequest.php` | DTO | transform | `app/Data/UploadCsdData.php` | role-match |
| `app/Data/Pac/PacStampResult.php` | DTO | transform | `app/Data/TotalResultData.php` | role-match |
| `app/Data/Pac/PacCancelRequest.php` | DTO | transform | `app/Data/UploadCsdData.php` | role-match |
| `app/Data/Pac/PacCancelResult.php` | DTO | transform | `app/Data/TotalResultData.php` | role-match |
| `app/Data/Pac/PacStatus.php` | DTO | transform | `app/Data/TotalResultData.php` | role-match |
| `app/Actions/Cfdi/CreateCfdiDraftAction.php` | Action | CRUD+tx | `app/Actions/UploadCsdAction.php` | exact |
| `app/Actions/Cfdi/UpdateCfdiDraftAction.php` | Action | CRUD+tx | `app/Actions/UpdateProductoAction.php` | exact |
| `app/Actions/Cfdi/AssignFolioAction.php` | Action | tx+lock | `app/Actions/UploadCsdAction.php` (DB::transaction) | role-match |
| `app/Actions/Cfdi/BuildCfdiXmlAction.php` | Action | transform | `app/Actions/Calculations/CalculateTotalAction.php` | role-match |
| `app/Actions/Cfdi/SealCfdiAction.php` | Action | crypto | `app/Actions/UploadCsdAction.php` (Credential::openFiles) | role-match |
| `app/Actions/Cfdi/ValidateCfdiXsdAction.php` | Action | validate | `app/Actions/ValidateCsdExpiryAction.php` | role-match |
| `app/Actions/Cfdi/StampCfdiAction.php` | Action | PAC call | `app/Actions/UploadCsdAction.php` | role-match |
| `app/Actions/Cfdi/MarkCfdiFailedAction.php` | Action | CRUD | `app/Actions/DeactivateCsdAction.php` | exact |
| `app/Actions/Calculations/CalculateCfdiTotalsAction.php` | Action | transform | `app/Actions/Calculations/CalculateTotalAction.php` | exact |
| `app/Jobs/StampCfdiJob.php` | Job | async | — | **no analog** (first job in repo) |
| `app/Services/Pac/Contracts/PacServiceInterface.php` | Interface | port | — | **no analog** (first interface) |
| `app/Services/Pac/Finkok/FinkokPacService.php` | Service | SOAP adapter | `app/Actions/UploadCsdAction.php` | role-match (vendor integration) |
| `app/Services/Pac/Finkok/FinkokSettingsFactory.php` | Factory | config | — | **no analog** |
| `app/Services/Pac/Finkok/FinkokFaultMapper.php` | Mapper | transform | — | **no analog** |
| `app/Services/Pac/Support/IdempotencyHash.php` | Utility | hash | — | **no analog** |
| `app/Exceptions/Pac/PacException.php` | Exception | — | — | **no analog** (first custom exception) |
| `app/Exceptions/Pac/CfdiAlreadyStampedException.php` | Exception | — | — | **no analog** |
| `app/Exceptions/Pac/PacCommunicationException.php` | Exception | — | — | **no analog** |
| `app/Exceptions/Pac/CfdiValidationException.php` | Exception | — | — | **no analog** |
| `app/Filament/Resources/CfdiResource.php` | Filament Resource | SDUI | `app/Filament/Resources/ProductoResource.php` | exact |
| `app/Filament/Resources/CfdiResource/Pages/ListCfdis.php` | Filament Page | SDUI | `app/Filament/Resources/CsdResource/Pages/ListCsds.php` | exact |
| `app/Filament/Resources/CfdiResource/Pages/CreateCfdi.php` | Filament Page | SDUI | `app/Filament/Resources/ProductoResource/Pages/CreateProducto.php` | exact |
| `app/Filament/Resources/CfdiResource/Pages/EditCfdi.php` | Filament Page | SDUI | `app/Filament/Resources/ProductoResource/Pages/EditProducto.php` | exact |
| `app/Filament/Resources/CfdiResource/Pages/ViewCfdi.php` | Filament Page | SDUI | `app/Filament/Resources/CsdResource/Pages/ViewCsd.php` | exact |
| `app/Filament/Resources/InvoiceSerieResource.php` | Filament Resource | SDUI | `app/Filament/Resources/ProductoResource.php` | role-match |
| `app/Providers/AppServiceProvider.php` (modify) | Provider | binding | `app/Providers/AppServiceProvider.php` (current empty) | stub |
| `config/services.php` (modify) | Config | — | existing | — |
| `database/factories/CfdiFactory.php` | Factory | test | existing CsdFactory | exact (not read) |
| `database/factories/CfdiConceptoFactory.php` | Factory | test | existing ProductoFactory | exact |
| `database/factories/InvoiceSerieFactory.php` | Factory | test | existing CsdFactory | exact |
| `tests/Feature/Cfdi/*ActionTest.php` (many) | Test | Pest feature | `tests/Feature/Actions/UploadCsdActionTest.php` | exact |
| `tests/Feature/Actions/Calculations/CalculateTotalActionCfdiTest.php` | Test | Pest unit-ish | `tests/Feature/Actions/Calculations/CalculateTotalActionTest.php` | exact |
| `tests/Feature/Filament/CfdiResource/*Test.php` | Test | Livewire | `tests/Feature/Filament/ProductoResourceExportableTest.php` | exact |

## Pattern Assignments

### `app/Models/Cfdi.php` (Model + Builder + Enum status)

**Analog:** `app/Models/Csd.php`

**Full skeleton to copy** (lines 1–52):
```php
<?php
declare(strict_types=1);
namespace App\Models;

use App\Builders\CfdiBuilder;
use App\Enums\CfdiStatus;
use Database\Factories\CfdiFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[UseEloquentBuilder(CfdiBuilder::class)]
#[Fillable([...])]
final class Cfdi extends Model
{
    /** @use HasFactory<CfdiFactory> */
    use HasFactory;
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'fecha' => 'datetime',
            'status' => CfdiStatus::class,
            // 'xml_pre_stamp' / 'xml_stamped' are blob, no cast
        ];
    }
}
```

**Relationships** — use explicit domain names per memory `feedback_naming_relations.md`:
`emisor()`, `receptor()`, `serie()`, `conceptos()`, `cfdiRelacionados()`, `csd()`, `formaPago()`, `metodoPago()`, `moneda()`, `usoCfdi()`. Copy `BelongsTo` declaration shape from `Producto.php` lines 45–72.

---

### `app/Builders/CfdiBuilder.php` (custom Eloquent builder)

**Analog:** `app/Builders/CsdBuilder.php`

**Full skeleton** (lines 1–38):
```php
<?php
declare(strict_types=1);
namespace App\Builders;

use App\Enums\CfdiStatus;
use Illuminate\Database\Eloquent\Builder;

/**
 * @template TModelClass of \App\Models\Cfdi
 * @extends Builder<TModelClass>
 */
final class CfdiBuilder extends Builder
{
    public function whereDraft(): static
    {
        return $this->where('status', CfdiStatus::Draft);
    }

    public function wherePending(): static
    {
        return $this->where('status', CfdiStatus::Pending);
    }

    public function whereStamped(): static
    {
        return $this->where('status', CfdiStatus::Stamped);
    }

    public function whereFailed(): static
    {
        return $this->where('status', CfdiStatus::Failed);
    }
}
```

---

### `app/Enums/CfdiStatus.php`

**Analog:** `app/Enums/CsdStatus.php` (exact template)

**Copy structure** (lines 1–36):
```php
<?php
declare(strict_types=1);
namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum CfdiStatus: string implements HasColor, HasLabel
{
    case Draft = 'draft';
    case Pending = 'pending';
    case Stamped = 'stamped';
    case Failed = 'failed';
    case Cancelled = 'cancelled';

    public function getColor(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Pending => 'warning',
            self::Stamped => 'success',
            self::Failed => 'danger',
            self::Cancelled => 'gray',
        };
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::Draft => 'Borrador',
            self::Pending => 'Timbrando',
            self::Stamped => 'Timbrado',
            self::Failed => 'Error',
            self::Cancelled => 'Cancelado',
        };
    }
}
```

Note: TitleCase case names per CLAUDE.md PHP rules.

---

### Migrations (invoice_series, cfdis, cfdi_conceptos, cfdi_concepto_impuestos, cfdi_relacionados)

**Analog (cabecera):** `database/migrations/2026_02_28_100000_create_csds_table.php`

**Copy shape** (lines 1–40):
```php
<?php
declare(strict_types=1);
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cfdis', function (Blueprint $table): void {
            $table->id();
            // ... columns
            $table->string('status', 20)->default('draft');
            $table->timestamps();
            $table->softDeletes();
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cfdis');
    }
};
```

**Foreign keys pattern** — `database/migrations/2026_02_28_200003_create_productos_table.php` lines 23–25:
```php
$table->foreign('clave_prod_serv')->references('clave')->on('claves_prod_serv');
$table->foreign('clave_unidad')->references('clave')->on('claves_unidad');
$table->foreign('objeto_imp_clave')->references('clave')->on('objetos_imp');
```

Use this FK style for all catalog references (`forma_pago_clave`, `metodo_pago_clave`, `moneda_clave`, `uso_cfdi_clave`, `regimen_fiscal_receptor_clave`, `tipo_comprobante_clave`, `tipo_relacion_clave`, `impuesto_clave`, `tipo_factor`, `objeto_imp_clave`).

**LugarExpedicion** — fixed `char(5)` with regex check to preserve leading zeros (Pitfall 1).

**Blob columns** for D-06: `$table->longText('xml_pre_stamp')->nullable(); $table->longText('xml_stamped')->nullable();`

---

### DTOs: `app/Data/CfdiData.php`, `CfdiConceptoData.php`, `CfdiConceptoImpuestoData.php`, Pac/*

**Analog:** `app/Data/CsdData.php` + `app/Data/TaxLineData.php` + `app/Data/ProductoData.php`

**Pattern** (from `CsdData.php` lines 1–22):
```php
<?php
declare(strict_types=1);
namespace App\Data;

use Spatie\LaravelData\Data;

final class CfdiConceptoData extends Data
{
    /**
     * @param  numeric-string  $cantidad
     * @param  numeric-string  $valor_unitario
     * @param  array<int, CfdiConceptoImpuestoData>  $impuestos
     */
    public function __construct(
        public string $clave_prod_serv,
        public string $clave_unidad,
        public string $descripcion,
        public string $cantidad,
        public string $valor_unitario,
        public string $descuento,
        public string $objeto_imp_clave,
        public array $impuestos,
    ) {}
}
```

Rules from memory `feedback_clean_architecture.md`: **DTOs over arrays** everywhere between layers. `numeric-string` PHPDoc on decimal fields (see `TaxLineData.php` lines 11–18).

Pac DTOs live under `App\Data\Pac` namespace (`app/Data/Pac/` directory) — new subfolder, same `Spatie\LaravelData\Data` base.

---

### `app/Actions/Cfdi/CreateCfdiDraftAction.php` + sibling CRUD actions

**Analog:** `app/Actions/UploadCsdAction.php`

**Invokable pattern + DB::transaction + type-safe data flow** (lines 18–23, 82–92):
```php
final class CreateCfdiDraftAction
{
    public function __invoke(CfdiDraftData $data): Cfdi
    {
        return DB::transaction(fn (): Cfdi => Cfdi::query()->create([
            'emisor_id' => $data->emisor_id,
            'receptor_id' => $data->receptor_id,
            'status' => CfdiStatus::Draft,
            // ... no folio yet (D-15)
        ]));
    }
}
```

Rules: `final class`, single `__invoke` (or `execute` if dependencies — see `CalculateTotalAction`), return type, DTO input, transactional DB writes, throw `RuntimeException` with Spanish message on invariant violation (matches `UploadCsdAction` lines 32–40 style).

---

### `app/Actions/Cfdi/AssignFolioAction.php` (pessimistic lock)

**Analog:** `app/Actions/UploadCsdAction.php` (DB::transaction) + RESEARCH Pattern 3

**Full implementation** (RESEARCH Pattern 3 lines 404–424):
```php
final class AssignFolioAction
{
    public function execute(int $serieId): int
    {
        return DB::transaction(function () use ($serieId): int {
            /** @var InvoiceSerie $serie */
            $serie = InvoiceSerie::query()
                ->whereKey($serieId)
                ->lockForUpdate()
                ->firstOrFail();
            $folio = $serie->siguiente_folio;
            $serie->siguiente_folio = $folio + 1;
            $serie->save();
            return $folio;
        });
    }
}
```

---

### `app/Actions/Cfdi/SealCfdiAction.php`

**Analog:** `app/Actions/UploadCsdAction.php` lines 25–48 (`Credential::openFiles`) — reuse the SAME credential-loading technique.

**Pattern**:
```php
use PhpCfdi\Credentials\Credential;

$credential = Credential::openFiles($cerPath, $keyDecryptedTempPath, $passphrase);
// Phase 2 already stores encrypted key: decrypt via Crypt::decryptString + write temp file, OR
// use Credential::create(cerContents, keyContents, passphrase) if available.
$cadenaOriginal = $cfdiUtilsCreator->buildCadenaOriginal();
$sello = base64_encode($credential->sign($cadenaOriginal, OPENSSL_ALGO_SHA256));
```

`no_certificado` must be obtained via `$certificate->serialNumber()->decimal()` — **not** `bytes()` — per Phase 2 lesson (`UploadCsdAction` line 48 comment): "bytes() returns raw binary causing PostgreSQL UTF-8 issues".

---

### `app/Actions/Calculations/CalculateCfdiTotalsAction.php`

**Analog:** `app/Actions/Calculations/CalculateTotalAction.php`

**Full excerpt** (lines 10–34):
```php
final readonly class CalculateTotalAction
{
    public function __construct(
        private CalculateTaxesAction $calculateTaxesAction,
    ) {}

    public function execute(string $amount, array $taxes): TotalResultData
    {
        $taxResult = $this->calculateTaxesAction->execute($amount, $taxes);
        $total = bcadd($amount, $taxResult->total_traslados, 2);
        $total = bcsub($total, $taxResult->total_retenciones, 2);
        return new TotalResultData(...);
    }
}
```

**IMPORTANT divergence:** existing action uses `bcmath` (`bcadd`/`bcmul`/`bcsub`) at scale 2. New action must migrate to `brick/math BigDecimal` per D-10 (scale 6 during calc, scale 2 for importes — Pitfall 3). See RESEARCH Pattern 5. Plan should **extend** the existing `CalculateTotalAction` OR create `CalculateCfdiTotalsAction` that handles per-concepto aggregation (sum importes → subtotal → taxes per line → totals).

---

### `app/Filament/Resources/CfdiResource.php`

**Analog:** `app/Filament/Resources/ProductoResource.php`

**Class header + static props** (lines 45–60):
```php
final class CfdiResource extends Resource
{
    #[Override]
    protected static ?string $model = Cfdi::class;

    #[Override]
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    #[Override]
    protected static string|UnitEnum|null $navigationGroup = 'Facturación';

    #[Override]
    protected static ?string $modelLabel = 'CFDI';
}
```

**Repeater with reactive totals** — copy `ProductoResource.php` lines 203–267 (Impuestos repeater) + RESEARCH Pattern 2 lines 356–397 for `afterStateUpdated` bubbling totals via `$set('../../subtotal', ...)`.

**Searchable select for Producto** — copy lines 68–89 (`getSearchResultsUsing` + `getOptionLabelUsing`) for selecting productos inside conceptos; adapt for `Receptor` and for the "CFDI relacionado" searchable D-16.

**Tax-template hint action** — pattern from lines 247–267 (useful for "aplicar impuestos del Producto" default).

**Navigation group** — use `'Facturación'` (new group), not `'Entidades'`.

**`getEloquentQuery` eager loading** (lines 350–358):
```php
public static function getEloquentQuery(): Builder
{
    return parent::getEloquentQuery()
        ->with(['conceptos.producto', 'conceptos.impuestos.tasaOCuota', 'cfdiRelacionados', 'receptor', 'serie'])
        ->withoutGlobalScopes([SoftDeletingScope::class]);
}
```

**`table()`** — copy skeleton from lines 272–338. Status column with `->badge()` driven by `CfdiStatus` enum (implements `HasColor`/`HasLabel`, so Filament renders automatically).

---

### `app/Filament/Resources/CfdiResource/Pages/ListCfdis.php`

**Analog:** `app/Filament/Resources/CsdResource/Pages/ListCsds.php` (full file, 24 lines)

```php
final class ListCsds extends ListRecords
{
    #[Override]
    protected static string $resource = CsdResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Subir CSD'),
        ];
    }
}
```

**Addition for D-14 conditional polling**:
```php
public function getPollingInterval(): ?string
{
    return Cfdi::query()->wherePending()->exists() ? '5s' : null;
}
```

---

### `app/Providers/AppServiceProvider.php` (modify)

**Current file is empty** (lines 14–16 are `//`). Add port/adapter binding per RESEARCH Pattern 1 lines 322–339:
```php
public function register(): void
{
    $this->app->bind(
        \App\Services\Pac\Contracts\PacServiceInterface::class,
        \App\Services\Pac\Finkok\FinkokPacService::class,
    );

    $this->app->singleton(\PhpCfdi\Finkok\FinkokSettings::class, function () {
        $env = config('services.finkok.environment') === 'production'
            ? \PhpCfdi\Finkok\FinkokEnvironment::makeProduction()
            : \PhpCfdi\Finkok\FinkokEnvironment::makeDevelopment();
        return new \PhpCfdi\Finkok\FinkokSettings(
            username: config('services.finkok.username'),
            password: config('services.finkok.password'),
            environment: $env,
        );
    });
}
```

---

### `tests/Feature/Cfdi/*ActionTest.php` (Pest feature tests)

**Analog:** `tests/Feature/Actions/UploadCsdActionTest.php`

**Header + it() pattern** (lines 1–40):
```php
<?php
declare(strict_types=1);

use App\Actions\Cfdi\CreateCfdiDraftAction;
use App\Data\CfdiData;
use App\Enums\CfdiStatus;
use App\Models\Cfdi;

it('creates a Cfdi in Draft status without folio', function (): void {
    $data = CfdiData::from([...]);
    $cfdi = resolve(CreateCfdiDraftAction::class)($data);

    expect($cfdi)->toBeInstanceOf(Cfdi::class)
        ->and($cfdi->status)->toBe(CfdiStatus::Draft)
        ->and($cfdi->folio)->toBeNull();
});

it('throws RuntimeException when ...', function (): void {
    resolve(...)(...);
})->throws(RuntimeException::class);
```

Rules: `it('…', function (): void { … });`, `expect()->toBe…`, `resolve()` for DI, `->throws()` modifier for failure cases, `test()->markTestSkipped(...)` when fixtures missing.

---

### `tests/Feature/Actions/Calculations/CalculateTotalActionCfdiTest.php`

**Analog:** `tests/Feature/Actions/Calculations/CalculateTotalActionTest.php` (full file 1–57)

**Copy pattern** (lines 8–28):
```php
test('calculates total with IVA 16%', function (): void {
    $taxes = [
        new TaxLineData(impuesto: 'IVA', tasa_o_cuota: '0.1600'),
    ];
    $result = resolve(CalculateTotalAction::class)->execute('100.00', $taxes);

    expect($result->subtotal)->toBe('100.00')
        ->and($result->total_traslados)->toBe('16.00')
        ->and($result->total)->toBe('116.00');
});
```

Extend with datasets for per-concepto aggregation edge cases (multiple conceptos, descuento por línea, retenciones mixtas, redondeo bancario HALF_EVEN).

---

### `tests/Feature/Filament/CfdiResource/*Test.php` (Livewire component tests)

**Analog:** `tests/Feature/Filament/ProductoResourceExportableTest.php`

Use `livewire(ListCfdis::class)`, `fillForm()`, `call('create')`, `assertNotified()`, `assertHasFormErrors()`. Use `actingAs($admin)` before Livewire call. `RefreshDatabase` trait (via Pest `uses()` in `Pest.php`).

---

## Shared Patterns

### Pattern: Fillable via PHP attribute
**Source:** `app/Models/Csd.php` lines 23–32, `app/Models/Producto.php` lines 18–24
**Apply to:** all new Eloquent models
```php
#[Fillable(['col1', 'col2', ...])]
#[Table(name: 'cfdis')]  // if table name diverges from pluralization
final class Cfdi extends Model { ... }
```

### Pattern: Strict file header
**Source:** every PHP file in `app/`
**Apply to:** every new PHP file
```php
<?php
declare(strict_types=1);

namespace App\...;
```

### Pattern: Transactional Actions
**Source:** `app/Actions/UploadCsdAction.php` lines 82–92
**Apply to:** every Action that writes to DB
```php
return DB::transaction(fn (): Cfdi => Cfdi::query()->create([...]));
```

### Pattern: Spanish domain error messages
**Source:** `app/Actions/UploadCsdAction.php` lines 32–40, `ValidateCsdExpiryAction.php` lines 21–30
**Apply to:** all custom exceptions and `throw new RuntimeException(...)` sites
```php
throw new RuntimeException('No hay CSD activo. Configure un certificado antes de timbrar.');
```

### Pattern: Encrypted passphrase cast
**Source:** `app/Models/Csd.php` line 49
**Apply to:** `Cfdi` model when persisting blob XML is NOT needed encrypted (xml_pre_stamp/xml_stamped stored as plain longText per D-06). Passphrase for CSD already encrypted via `'passphrase_encrypted' => 'encrypted'`. Reuse for any new columns storing secrets.

### Pattern: `final readonly class` for stateless calculator actions
**Source:** `app/Actions/Calculations/CalculateTotalAction.php` line 10
**Apply to:** `CalculateCfdiTotalsAction`, `BuildCfdiXmlAction`, `ValidateCfdiXsdAction`, `IdempotencyHash`.

### Pattern: Explicit domain relationship names
**Source:** memory `feedback_naming_relations.md`; `Producto.php` uses `productoAduana()` not `aduana()`, `claveProdServ()` not `clave()`
**Apply to:** `cfdiRelacionados()` (not `relacionados()`), `serie()`, `conceptos()`, `conceptoImpuestos()`, `usoCfdi()`, `formaPago()`, `metodoPago()`, `tipoComprobante()`.

### Pattern: Filament v5 namespaces (CLAUDE.md)
**Apply to:** CfdiResource and InvoiceSerieResource
- Form fields: `Filament\Forms\Components\{TextInput, Select, Repeater, Toggle, Textarea, DateTimePicker}`
- Layout: `Filament\Schemas\Components\{Section, Tabs, Grid, Fieldset}` + `Filament\Schemas\Schema`
- Utilities: `Filament\Schemas\Components\Utilities\{Get, Set}`
- Actions: `Filament\Actions\{Action, CreateAction, EditAction, DeleteAction}` (NEVER `Filament\Tables\Actions\*`)
- Icons: `Filament\Support\Icons\Heroicon` enum

### Pattern: Override attribute on static Resource props
**Source:** `ProductoResource.php` lines 47–60 — every static prop is prefixed with `#[Override]`.

### Pattern: Test file header
**Source:** `tests/Feature/Actions/UploadCsdActionTest.php` lines 1–10
```php
<?php
declare(strict_types=1);

use App\Actions\...;
use App\Data\...;
use App\Enums\...;
use App\Models\...;

it('does X', function (): void { ... });
```

No class, no namespace — flat Pest `it()`/`test()` at file level.

---

## No Analog Found

These files have no direct codebase precedent. Planner should use RESEARCH.md references + cite external examples.

| File | Role | Reference |
|------|------|-----------|
| `app/Jobs/StampCfdiJob.php` | Async job | First queue job in repo. Use Laravel docs `ShouldQueue` + `tries`/`backoff`. Constructor takes `Cfdi $cfdi` via `SerializesModels`. Delegates to `StampCfdiAction` via DI in `handle()`. |
| `app/Services/Pac/Contracts/PacServiceInterface.php` | Port interface | First interface in repo. Methods from D-03: `stamp(PacStampRequest): PacStampResult`, `cancel(PacCancelRequest): PacCancelResult`, `queryStatus(string $uuid): PacStatus`. Include `recoverStamped(PacStampRequest): PacStampResult` for 307 recovery (RESEARCH Pattern 4 line 448). |
| `app/Services/Pac/Finkok/FinkokPacService.php` | Adapter | See RESEARCH Example 1 (lines 580–615) for Finkok SOAP wiring. Inject `FinkokSettings` via constructor (bound in AppServiceProvider). ONLY file allowed to import `PhpCfdi\Finkok\*`. |
| `app/Services/Pac/Finkok/FinkokFaultMapper.php` | Mapper | Maps `StampingAlert->errorCode()` → domain exceptions. `307 → CfdiAlreadyStampedException`. |
| `app/Services/Pac/Support/IdempotencyHash.php` | Utility | `final readonly class` with `compute(Cfdi $cfdi): string` using `hash('sha256', $emisorRfc.'|'.$serie.'|'.$folio.'|'.$fecha.'|'.$sello)` (D-13). |
| `app/Exceptions/Pac/*.php` | Custom exceptions | First custom exceptions. Extend `RuntimeException`. `CfdiAlreadyStampedException` carries `string $uuid` property (nullable) for recovery flow. |
| `app/Data/Pac/PacStampRequest.php` etc. | Pac DTOs | Same shape rules as existing `CsdData` — `final class extends Spatie\LaravelData\Data`, promoted constructor, numeric-string PHPDoc for decimals. Add `fromModel(Cfdi $cfdi): self` static constructor per RESEARCH Pattern 4 line 443. |

---

## Metadata

**Analog search scope:** `app/Actions/`, `app/Actions/Calculations/`, `app/Builders/`, `app/Data/`, `app/Enums/`, `app/Filament/Resources/`, `app/Models/`, `app/Providers/`, `database/migrations/`, `tests/Feature/`
**Files scanned:** ~35 existing files read
**Pattern extraction date:** 2026-04-15
