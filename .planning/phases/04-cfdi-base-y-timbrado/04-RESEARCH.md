# Phase 4: CFDI Base y Timbrado - Research

**Researched:** 2026-04-15
**Domain:** Mexican CFDI 4.0 invoicing + Finkok SOAP PAC integration on Laravel 13 / Filament 5
**Confidence:** HIGH for installed vendor code and Laravel/Filament patterns; MEDIUM for Finkok behavior (verified via installed SDK source); HIGH for XSD (present in repo).

## Summary

Phase 4 delivers the core legal value of the product: build a CFDI 4.0 Ingreso/Egreso from a Filament form, compute fiscal totals with exact decimal arithmetic, serialize the payload to SAT-compliant XML, seal it with the active CSD, timbrar it asynchronously via Finkok, and persist the timbrado (TimbreFiscalDigital) fields. Phase 2 supplies the CSD infrastructure (model, encrypted storage, `ValidateCsdExpiryAction`); Phase 3 supplies `Emisor`, `Receptor`, `Producto`. All SAT catalogs were seeded in Phase 1. `phpcfdi/finkok ^0.6.1`, `phpcfdi/credentials ^1.3`, and `brick/math 0.14.8` are already installed.

**CRITICAL research finding:** CONTEXT.md D-01 locks the XML builder to **`phpcfdi/cfdi`** (claimed to be "from the same author as phpcfdi/finkok"). This package **does not exist on Packagist** (verified 2026-04-15: HTTP 404, and absent from the full `phpcfdi` org package listing). The phpcfdi org publishes support tools (`cfdi-expresiones`, `cfdi-cleaner`, `cfdi-to-json`, `cfditopdf`, `timbrado`) but **no CFDI 4.0 XML builder**. The only mature PHP CFDI 4.0 builder in the ecosystem is **`eclipxe/cfdiutils`** — which is exactly what REQ-CFDI-10 originally called for. This must be reconciled with the user before the planner locks the dependency (see Assumptions Log A1).

**Primary recommendation:** Revert D-01 to `eclipxe/cfdiutils v3.0.2` (the package REQ-CFDI-10 already mandates), keep D-02's hybrid XML+JSON approach at the *DTO/serializer* layer (`CfdiXmlBuilder` wraps cfdiutils, `CfdiJsonBuilder` uses Spatie Data → array → json_encode), and treat cfdiutils as a low-level CFDI 4.0 node/attribute API that the project's `CfdiXmlBuilder` assembles from `CfdiData` DTO. Everything else in CONTEXT.md holds.

## User Constraints (from CONTEXT.md)

### Locked Decisions

- **D-01 (⚠ BLOCKED — see Assumptions Log A1):** Librería XML builder `phpcfdi/cfdi` + validación XSD via `phpcfdi/cfdi-cleaner` o equivalente. *Neither `phpcfdi/cfdi` nor a phpcfdi standalone CFDI 4.0 builder exists on Packagist as of 2026-04-15.*
- **D-02:** El builder CFDI debe generar **tanto XML como JSON** del payload para soportar PACs JSON a futuro. Dominio trabaja con DTOs; XML y JSON son adapters independientes.
- **D-03:** `PacServiceInterface` rica: `stamp(PacStampRequest): PacStampResult`, `cancel(PacCancelRequest): PacCancelResult`, `queryStatus(string $uuid): PacStatus`. Actions dependen de la interface, nunca de tipos de `phpcfdi/finkok`.
- **D-04:** Estructura: `app/Services/Pac/Contracts/PacServiceInterface.php`, `app/Services/Pac/Finkok/FinkokPacService.php`, `app/Services/Pac/Data/` para DTOs. Binding en `AppServiceProvider`.
- **D-05:** Modelo normalizado: `cfdis`, `cfdi_conceptos`, `cfdi_concepto_impuestos`, `cfdi_relacionados` (join TipoRelacion + UUID).
- **D-06:** Columnas blob en `cfdis` para XML pre-sello y XML timbrado. Payload normalizado es fuente de verdad.
- **D-07:** `invoice_series (id, emisor_id, codigo, siguiente_folio, activo, timestamps)`. Múltiples series por emisor.
- **D-08:** Asignación de folio con **`SELECT ... FOR UPDATE`** dentro de transacción.
- **D-09:** Cálculos en un DTO calculator reutilizable en `app/Actions/Calculations/` (ya existe, con `CalculateTaxesAction.php` y `CalculateTotalAction.php`). Invocado por Livewire y por la Action de timbrado.
- **D-10:** Precisión decimal: **`brick/math` BigDecimal** (ya instalado ^0.14.8).
- **D-11:** Enum `app/Enums/CfdiStatus.php`: `Draft`, `Pending`, `Stamped`, `Failed`, `Cancelled`. Transiciones guardadas por Actions. No `spatie/laravel-model-states`.
- **D-12:** Timbrado async vía `StampCfdiJob` → `StampCfdiAction` → `PacServiceInterface::stamp`.
- **D-13:** Idempotencia 307: hash determinístico (emisor+serie+folio+fecha+sello) previo al primer timbrado; en fault 307 llamar `stamped()` del PAC para recuperar el XML.
- **D-14:** UI refresh por `pollingInterval` ~5s cuando hay CFDIs `Pending`. Notification al finalizar job. Sin broadcasting.
- **D-15:** Flujo borrador: `Draft` sin folio → usuario dispara Action de timbrado → se asigna folio (dentro del lock) → `Pending` → dispatch `StampCfdiJob`.
- **D-16:** Searchable select filtrado para CFDI relacionado (por receptor + estado `Stamped`, buscable por folio/UUID/total). Pre-llena receptor y moneda.

### Claude's Discretion

- Esquema exacto de migraciones y nombres de columnas (seguir convenciones existentes).
- Shape interno de `PacStampRequest` / `PacStampResult`.
- Retry policy del queue job (default Laravel backoff o configurable).
- Mapa de errores Finkok → excepciones del dominio.
- Templates de formulario Filament (wizard vs tabs vs plano).

### Deferred Ideas (OUT OF SCOPE)

- Cancelación de CFDI → Phase 6. `PacServiceInterface::cancel()` queda **declarada** aquí, implementación completa en Phase 6.
- Envío por email y generación de PDF → Phase 5.
- Listado de CFDIs con filtros y descargas → Phase 5.
- Complementos (Pagos, Carta Porte, Comercio Exterior) → Phases 7/8/9.
- Broadcasting / WebSockets para UI realtime.
- Retry avanzado con circuit breaker del PAC.

## Phase Requirements

| ID | Description | Research Support |
|----|-------------|------------------|
| CFDI-01 | Crear CFDI Ingreso en Filament | Filament Resource + Schema (§Architecture Patterns); `Filament\Schemas\Components\*` |
| CFDI-02 | Crear CFDI Egreso con CfdiRelacionados | Egreso = Ingreso + nodo CfdiRelacionados con TipoRelacion 01/03; searchable select D-16 |
| CFDI-03 | Serie + Folio con secuencia auto | Lock pesimista D-08 (`SELECT ... FOR UPDATE`) |
| CFDI-04 | Múltiples series independientes | `invoice_series` table D-07 |
| CFDI-05 | FormaPago, MetodoPago, Moneda, TipoCambio, LugarExpedicion | Catálogos Phase 1; LugarExpedicion = CP del emisor (sólo dígitos) |
| CFDI-06 | Repeater de conceptos con impuestos | Filament Repeater + Get/Set (§Filament Repeater) |
| CFDI-07 | Cálculo auto de totales | `CalculateTaxesAction` + `CalculateTotalAction` existentes + `brick/math` D-10 |
| CFDI-08 | CfdiRelacionados nodo | Tabla `cfdi_relacionados` D-05 |
| CFDI-09 | Guardar borrador antes de timbrar | Estado `Draft` D-11; sin folio hasta timbrar D-15 |
| CFDI-10 | XML CFDI 4.0 válido | ⚠ **Resolver D-01 antes de planear** — `eclipxe/cfdiutils v3.0.2` es la única opción viable (A1) |
| CFDI-11 | Sellar con CSD del emisor | `phpcfdi/credentials` (instalado, usado en Phase 2) → `Credential::sign()` SHA256 |
| CFDI-12 | Validar contra XSD del SAT | XSD en `docs/resources/cfdiv40.xsd`; usar `libxml` nativo (`DOMDocument::schemaValidate`) |
| PAC-01 | Timbrar con Finkok SOAP | `phpcfdi/finkok` `StampService::stamp(StampingCommand)` |
| PAC-02 | Almacenar UUID, NoCertificadoSAT, FechaTimbrado, SelloSAT | Campos disponibles en `StampingResult` (`uuid()`, `xml()` con TFD) |
| PAC-03 | Async queued job | `StampCfdiJob` D-12 |
| PAC-04 | `PacServiceInterface` para otros PACs | D-03, D-04 |
| PAC-05 | Recovery fault 307 | D-13 + `StampedService::stamped()` de `phpcfdi/finkok` |

## Project Constraints (from CLAUDE.md)

- **Sail obligatorio**: todo comando PHP/Artisan/Composer/Pint/Pest pasa por `vendor/bin/sail …`.
- **Tests obligatorios**: cada cambio requiere un test nuevo o actualizado que pase. Preferir feature tests Pest sobre unit.
- **Pest 4**: `vendor/bin/sail artisan make:test --pest`. Para Livewire/Filament usar `livewire()` helper.
- **Pint** antes de cerrar cambios: `vendor/bin/sail bin pint --dirty --format agent`.
- **Laravel Way**: usar `artisan make:*` con `--no-interaction`. Sin `find/grep/cat/head/tail/sed/awk/echo` desde Bash agent.
- **No crear docs** sin petición explícita.
- **Filament v5 namespaces correctos**: `Filament\Forms\Components\*`, `Filament\Schemas\Components\*` (layout), `Filament\Actions\*` (acciones — nunca `Filament\Tables\Actions\*`), icons via `Filament\Support\Icons\Heroicon` enum.
- **Property types Filament**: `$navigationIcon: string|BackedEnum|null`, `$navigationGroup: string|UnitEnum|null`, `$view: string` (instance, non-static).
- **DTOs sobre arrays** (memoria `feedback_clean_architecture.md`) — usar `app/Data/` Spatie Data.
- **Relaciones con nombres explícitos** (memoria `feedback_naming_relations.md`) — `serie()`, `conceptos()`, `cfdiRelacionados()`, nunca `relacionados()`.
- **PHP**: llaves obligatorias, constructor property promotion, return types explícitos, TitleCase para enum cases, PHPDoc con array shapes.
- **Boost tools first**: `search-docs`, `database-query`, `database-schema`, `browser-logs` antes de comandos shell manuales.

## Architectural Responsibility Map

| Capability | Primary Tier | Secondary Tier | Rationale |
|------------|-------------|----------------|-----------|
| Formulario CFDI y repeater de conceptos | Filament Resource (Livewire) | — | SDUI: Filament v5 con Schema + Repeater es la forma idiomática |
| Cálculo de totales (preview en vivo) | Livewire state (`Get`/`Set` closures) → `CalculateTotalAction` | DTO calculator puro | D-09 exige una sola fuente de verdad |
| Validación RFC, campos, conceptos no vacíos | FormRequest/Filament rules | DTO Spatie Data | Capas: UI valida formato; dominio valida invariantes fiscales |
| Asignación de folio | Transacción DB (`SELECT … FOR UPDATE`) | `InvoiceSerie` model | D-08 concurrencia |
| Serialización XML | `CfdiXmlBuilder` (adapter sobre `eclipxe/cfdiutils`) | `CfdiData` DTO | Adapter pattern D-02 |
| Serialización JSON | `CfdiJsonBuilder` | Spatie Data `->toArray()` | D-02 hybrid |
| Sellado (CadenaOriginal + Sello) | `SealCfdiAction` usando `phpcfdi/credentials` | `Csd` model (Phase 2) | Dominio, no PAC |
| Validación XSD | `DOMDocument::schemaValidate()` contra `docs/resources/cfdiv40.xsd` | `phpcfdi/cfdi-cleaner` (opcional) | Fail-fast antes de enviar al PAC |
| Timbrado | `StampCfdiJob` → `StampCfdiAction` → `PacServiceInterface::stamp` | `FinkokPacService` implementación | D-12 |
| Persistencia del resultado | `StampCfdiAction` dentro de transacción | `Cfdi` model + `cfdi_timbres` (o columnas inline) | D-06 |
| Recovery 307 | Mismo Action detecta fault 307 → `stamped()` del PAC | hash idempotente D-13 | PAC-05 |
| UI refresh | Filament `pollingInterval` | `Notification::make()` | D-14 |

## Standard Stack

### Core (to add)

| Library | Version | Purpose | Why Standard |
|---------|---------|---------|--------------|
| `eclipxe/cfdiutils` | `^3.0.2` (2026-03-17) | CFDI 4.0 XML builder (nodes, attributes, CadenaOriginal via XSLT incluida, Sello helper) | Única librería PHP madura que construye CFDI 4.0 desde cero; la que REQ-CFDI-10 siempre pidió; PHP >=8.0 (compatible con PHP 8.5) `[VERIFIED: packagist.org/eclipxe/cfdiutils v3.0.2]` |
| `phpcfdi/cfdi-cleaner` | `^1.4.0` | Sanea XML CFDI (arregla namespaces, whitespace, entities) antes de validar/sellar | Estándar de facto del ecosistema phpcfdi para pre-procesar XML ajeno; útil si en algún flujo el usuario sube XML o si el builder genera nodos con whitespace extraño `[VERIFIED: packagist.org/phpcfdi/cfdi-cleaner v1.4.0]` |

### Core (already installed — verified in composer.json)

| Library | Version | Purpose | Notes |
|---------|---------|---------|-------|
| `phpcfdi/finkok` | `^0.6.1` | Cliente SOAP Finkok | `StampService`, `StampedService`, `QueryPendingService`, `FinkokEnvironment::makeDevelopment()` / `makeProduction()` `[VERIFIED: vendor/phpcfdi/finkok source]` |
| `phpcfdi/credentials` | `^1.3` | Carga CSD (.cer/.key), firma SHA256 | Ya usado en Phase 2 (`UploadCsdAction`) para extraer NoCertificado; expone `Credential::sign($data, OPENSSL_ALGO_SHA256)` para sellado `[VERIFIED: Phase 2 code insights]` |
| `brick/math` | `0.14.8` (latest 0.17.0) | BigDecimal arbitrary-precision | D-10. Instalado como dep transitiva probablemente — la versión instalada es 0.14.8 vía `composer show`; 0.17.0 es el actual. 0.14.x expone `BigDecimal::of()`, `plus()`, `multipliedBy()`, `withScale()` — API estable, no cambiar por ahora `[VERIFIED: composer show]` |
| `spatie/laravel-data` | `^4.21.0` | DTOs fuertemente tipados | D-02 (JSON via `->toArray()` + `json_encode`) y toda la capa de datos Phase 2/3 |

### Alternatives Considered

| Instead of | Could Use | Tradeoff |
|------------|-----------|----------|
| `eclipxe/cfdiutils` | Escribir XML a mano con `XMLWriter`/Blade | CFDI 4.0 tiene ~70 atributos y un XSLT oficial para CadenaOriginal; hand-rolling regresa bugs de ordenamiento y escaping. **Don't hand-roll.** |
| `eclipxe/cfdiutils` | `phpcfdi/cfdi` | **No existe.** `[VERIFIED: Packagist 404 + org listing]` |
| `phpcfdi/cfdi-cleaner` | Sin cleaner | Aceptable si el XML se construye 100% con cfdiutils (es consistente). Cleaner sólo hace falta para XMLs de terceros o si el pipeline pre-sella serializa con DOM que agrega whitespace. Instalarlo es barato y evita errores de sello por canonicalización divergente. |
| `phpcfdi/timbrado` | `phpcfdi/finkok` directamente | `phpcfdi/timbrado` es un wrapper multi-PAC encima de Finkok/otros. CONTEXT.md ya define el propio `PacServiceInterface` del proyecto (D-03/D-04), así que `timbrado` agregaría una capa innecesaria. Usar finkok directo. |
| `brick/math` | `bcmath` nativo | `bcmath` está habilitado (`ext-bcmath` en composer.json) y es más barato en runtime, pero su API de strings sueltos es más error-prone; D-10 prefiere `BigDecimal` type-safe. Decisión respetada. |
| `DOMDocument::schemaValidate` | `phpcfdi/xml-schema-validator` | No existe en Packagist `[VERIFIED]`. `libxml` nativo es la solución estándar y está siempre disponible. |

**Installation (subject to reconciling D-01):**

```bash
vendor/bin/sail composer require eclipxe/cfdiutils:^3.0 phpcfdi/cfdi-cleaner:^1.4
```

No hace falta instalar `brick/math` (ya está) ni `phpcfdi/finkok`/`phpcfdi/credentials` (ya instalados).

### Available Packages — Verified Versions (2026-04-15)

```
eclipxe/cfdiutils      v3.0.2   2026-03-17   php >=8.0    [VERIFIED: packagist]
phpcfdi/cfdi-cleaner   v1.4.0   [exists]                   [VERIFIED: packagist]
phpcfdi/finkok         ^0.6.1   [installed]                [VERIFIED: composer show]
phpcfdi/credentials    ^1.3     [installed]                [VERIFIED: composer show]
brick/math             0.14.8   [installed] (latest 0.17)  [VERIFIED: composer show]
phpcfdi/cfdi           —        DOES NOT EXIST             [VERIFIED: Packagist 404]
phpcfdi/xml-schema-validator — DOES NOT EXIST              [VERIFIED: Packagist 404]
```

## Architecture Patterns

### System Architecture Diagram

```
┌──────────────────────────────────────────────────────────────────────────┐
│                       Filament CfdiResource (Livewire)                   │
│  Wizard/Tabs form:                                                       │
│   • Emisor (readonly, del singleton Emisor de Phase 3)                   │
│   • Receptor (searchable select → Receptor de Phase 3)                   │
│   • Comprobante (Serie, FormaPago, MetodoPago, Moneda, TipoCambio)       │
│   • Conceptos (Repeater → Producto searchable → tax lines)               │
│   • CfdiRelacionados (condicional tipo Egreso → Ingreso existente)       │
└─────────────────────┬────────────────────────────────────────────────────┘
                      │ Get/Set closures (preview totales en vivo)
                      ▼
┌──────────────────────────────────────────────────────────────────────────┐
│       CalculateTaxesAction + CalculateTotalAction  (app/Actions/Calc/)   │
│       entradas: TaxLineData[]  →  salida: TotalResultData (brick/math)   │
└─────────────────────┬────────────────────────────────────────────────────┘
                      │
                      ▼
   User presiona "Guardar borrador"          User presiona "Timbrar"
                │                                         │
                ▼                                         ▼
  CreateCfdiDraftAction                   StampCfdiFlow (todo en 1 tx DB)
   • valida invariantes                    1. ValidateCsdExpiryAction (gate Phase 2)
   • CfdiStatus::Draft                     2. AssignFolioAction:
   • sin folio                                SELECT FOR UPDATE invoice_series
   • persiste en `cfdis`                      siguiente_folio++
                                            3. CfdiData DTO (desde payload + emisor + csd)
                                            4. CfdiXmlBuilder->build()  → XML pre-sello
                                            5. SealCfdiAction:
                                               a. CadenaOriginal (XSLT cfdiutils)
                                               b. Credential::sign() SHA256
                                               c. inyecta Sello + Certificado+NoCertificado
                                            6. ValidateXsdAction (schemaValidate libxml)
                                            7. CfdiStatus::Pending
                                            8. persiste xml_pre_stamp blob
                                            9. dispatch(StampCfdiJob)   ◄── async cut
              ─────────────────────────────────────────────────────────────
                                            ▼
                               ┌────────────────────────┐
                               │  Queue worker          │
                               │  StampCfdiJob          │
                               │  → StampCfdiAction     │
                               └────────────┬───────────┘
                                            ▼
                         ┌──────────────────────────────────────┐
                         │ PacServiceInterface::stamp(request)  │
                         │          ↑ bind en AppServiceProvider│
                         │ FinkokPacService (adapter)           │
                         └────────────┬─────────────────────────┘
                                      ▼
                         phpcfdi/finkok StampService::stamp()
                                      │
                 ┌────────────────────┼─────────────────────┐
                 ▼                    ▼                     ▼
           UUID + XML         fault 307 (ya           error (otros)
           TFD                timbrado)
                 │                    │                     │
                 ▼                    ▼                     ▼
           Stamped            StampedService          Failed
           persiste xml       ::stamped(xml)          error_message,
           timbrado,          recupera XML            dispatchea retry
           tfd fields         Stamped                 según política
                 │                    │
                 └────────┬───────────┘
                          ▼
                  Notification::make()
                  → Filament poll UI refresca
```

### Recommended Project Structure

```
app/
├── Actions/
│   ├── Calculations/                  # ya existe
│   │   ├── CalculateTaxesAction.php   # ya existe
│   │   └── CalculateTotalAction.php   # ya existe — extender si hace falta para CFDI
│   ├── Cfdi/
│   │   ├── CreateCfdiDraftAction.php
│   │   ├── UpdateCfdiDraftAction.php
│   │   ├── AssignFolioAction.php      # SELECT FOR UPDATE + tx
│   │   ├── BuildCfdiXmlAction.php     # DTO → CfdiXmlBuilder → string XML
│   │   ├── SealCfdiAction.php         # CadenaOriginal + sign + inyecta sello
│   │   ├── ValidateCfdiXsdAction.php  # DOMDocument::schemaValidate
│   │   ├── StampCfdiAction.php        # invocado por job; orquesta PAC + 307 recovery
│   │   └── MarkCfdiFailedAction.php
│   └── ValidateCsdExpiryAction.php    # ya existe (Phase 2), reutilizar
├── Builders/
│   └── CfdiBuilder.php                # whereDraft/wherePending/whereStamped
├── Data/
│   ├── CfdiData.php
│   ├── CfdiConceptoData.php
│   ├── CfdiConceptoImpuestoData.php
│   ├── CfdiRelacionadoData.php
│   ├── CfdiTimbreData.php             # TFD fields
│   └── Pac/                           # namespace App\Data\Pac
│       ├── PacStampRequest.php
│       ├── PacStampResult.php
│       ├── PacCancelRequest.php       # declarada; impl Phase 6
│       ├── PacCancelResult.php
│       └── PacStatus.php
├── Enums/
│   ├── CfdiStatus.php                 # Draft, Pending, Stamped, Failed, Cancelled
│   ├── TipoDeComprobanteEnum.php      # si no existe — I/E/T/N/P
│   └── FinkokFaultCode.php            # 307, 308, etc → map a excepciones dominio
├── Exceptions/
│   └── Pac/
│       ├── PacException.php
│       ├── CfdiAlreadyStampedException.php  # 307
│       ├── PacCommunicationException.php
│       └── CfdiValidationException.php
├── Jobs/
│   └── StampCfdiJob.php               # ShouldQueue, tries, backoff
├── Models/
│   ├── Cfdi.php                       # usa CfdiBuilder
│   ├── CfdiConcepto.php
│   ├── CfdiConceptoImpuesto.php
│   ├── CfdiRelacionado.php
│   └── InvoiceSerie.php
├── Services/
│   └── Pac/
│       ├── Contracts/
│       │   └── PacServiceInterface.php
│       ├── Finkok/
│       │   ├── FinkokPacService.php
│       │   ├── FinkokSettingsFactory.php   # lee config/services.php
│       │   └── FinkokFaultMapper.php       # StampingAlert → domain exception
│       └── Support/
│           └── IdempotencyHash.php
├── Filament/
│   └── Resources/
│       ├── CfdiResource.php           # form + table + pages
│       ├── CfdiResource/Pages/
│       │   ├── ListCfdis.php          # pollingInterval condicional
│       │   ├── CreateCfdi.php
│       │   ├── EditCfdi.php           # draft edit
│       │   └── ViewCfdi.php           # post-stamp infolist
│       └── InvoiceSerieResource.php
└── Providers/
    └── AppServiceProvider.php         # bind PacServiceInterface → FinkokPacService

database/migrations/
├── xxxx_create_invoice_series_table.php
├── xxxx_create_cfdis_table.php
├── xxxx_create_cfdi_conceptos_table.php
├── xxxx_create_cfdi_concepto_impuestos_table.php
└── xxxx_create_cfdi_relacionados_table.php

config/services.php (add)
  'finkok' => [
      'username' => env('FINKOK_USERNAME'),
      'password' => env('FINKOK_PASSWORD'),
      'environment' => env('FINKOK_ENV', 'development'),  # development|production
  ],
```

### Pattern 1: Ports & Adapters for PAC

**What:** `PacServiceInterface` is a port in `app/Services/Pac/Contracts/`. `FinkokPacService` is an adapter that translates the project's domain DTOs (`PacStampRequest`, `PacStampResult`) to/from `phpcfdi/finkok` types. The rest of the app NEVER imports `PhpCfdi\Finkok\*` — only `App\Services\Pac\Contracts\PacServiceInterface` and `App\Data\Pac\*`.

**When to use:** Always (D-03/D-04). Guarantees PAC-04 — swapping PACs requires one new adapter class and one line in `AppServiceProvider`.

**Example binding (`AppServiceProvider::register`):**
```php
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
```
`[VERIFIED: vendor/phpcfdi/finkok/src/FinkokEnvironment.php]`

### Pattern 2: Filament Repeater con cálculo reactivo

**What:** Conceptos como `Repeater::make('conceptos')->relationship('conceptos')`. Cada item tiene `valor_unitario`, `cantidad`, `descuento`, un sub-repeater de impuestos. El total del comprobante se recalcula vía `Get`/`Set` en `->live(onBlur: true)` callbacks que llaman a `CalculateTotalAction`.

**When:** Formulario principal de CFDI (CFDI-06, CFDI-07).

**Example:**
```php
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;

Repeater::make('conceptos')
    ->relationship('conceptos')
    ->schema([
        Select::make('producto_id')
            ->relationship('producto', 'descripcion')
            ->searchable()
            ->preload()
            ->live()
            ->afterStateUpdated(function (Set $set, ?int $state): void {
                if ($state === null) { return; }
                $producto = \App\Models\Producto::find($state);
                $set('clave_prod_serv', $producto->clave_prod_serv);
                $set('clave_unidad', $producto->clave_unidad);
                $set('descripcion', $producto->descripcion);
                $set('valor_unitario', (string) $producto->precio_unitario);
            }),
        TextInput::make('cantidad')
            ->numeric()->required()
            ->live(onBlur: true),
        TextInput::make('valor_unitario')
            ->numeric()->required()
            ->live(onBlur: true),
        TextInput::make('importe')
            ->disabled()
            ->dehydrated()
            ->state(function (Get $get): string {
                $cantidad = \Brick\Math\BigDecimal::of($get('cantidad') ?: '0');
                $valor    = \Brick\Math\BigDecimal::of($get('valor_unitario') ?: '0');
                return (string) $cantidad->multipliedBy($valor)->toScale(2, \Brick\Math\RoundingMode::HALF_EVEN);
            }),
    ])
    ->afterStateUpdated(function (Get $get, Set $set): void {
        // Recalcular totales del comprobante con CalculateTotalAction
        $result = app(\App\Actions\Calculations\CalculateTotalAction::class)
            ->execute(\App\Data\Pac\CfdiDraftData::from($get('../../')));
        $set('../../subtotal',           $result->subtotal);
        $set('../../total_traslados',    $result->total_traslados);
        $set('../../total_retenciones',  $result->total_retenciones);
        $set('../../total',              $result->total);
    });
```
`[CITED: laravel-boost search-docs filament v5 repeater patterns]` + project convention from Phase 3 `ProductoResource`.

### Pattern 3: SELECT ... FOR UPDATE para folios concurrentes

**What:** Dentro de `DB::transaction`, hacer `InvoiceSerie::whereKey($serieId)->lockForUpdate()->first()`, leer `siguiente_folio`, incrementar, `save()`. Laravel propaga el lock al commit/rollback.

**Example:**
```php
final class AssignFolioAction
{
    public function execute(int $serieId): int
    {
        return \DB::transaction(function () use ($serieId): int {
            /** @var \App\Models\InvoiceSerie $serie */
            $serie = \App\Models\InvoiceSerie::query()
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
`[CITED: Laravel docs — Database: Pessimistic Locking]`. Portable entre MySQL/PostgreSQL/SQLite (SQLite ignora el lock pero tests no son concurrentes).

### Pattern 4: 307 Recovery con hash idempotente

**What:** Antes del primer timbrado, calcular un hash determinístico del CFDI. Si el job reintenta o Finkok responde 307, el hash es el mismo; se usa como clave de idempotencia. El handler invoca `StampedService::stamped()` pasándole el MISMO XML pre-sello; Finkok devuelve el XML ya timbrado si existe.

**Source-verified:** el propio `StampService::stamp()` de `phpcfdi/finkok` ya reintenta internamente en 307 con 0.2s backoff hasta obtener un UUID (`[VERIFIED: vendor/phpcfdi/finkok/src/Services/Stamping/StampService.php líneas 20-35]`). Por tanto el código de aplicación sólo necesita manejar el caso en que ese loop agote su presupuesto y retorne un `StampingResult` con fault 307 + uuid vacío → ahí sí llamar `StampedService::stamped()` manualmente.

**Example:**
```php
final class StampCfdiAction
{
    public function __construct(
        private \App\Services\Pac\Contracts\PacServiceInterface $pac,
    ) {}

    public function execute(\App\Models\Cfdi $cfdi): void
    {
        $request = \App\Data\Pac\PacStampRequest::fromModel($cfdi);
        try {
            $result = $this->pac->stamp($request);
        } catch (\App\Exceptions\Pac\CfdiAlreadyStampedException) {
            $result = $this->pac->recoverStamped($request);  // wraps stamped()
        }
        $cfdi->applyStampResult($result);  // uuid, no_cert_sat, fecha_tfd, sello_sat, xml_stamped
        $cfdi->status = \App\Enums\CfdiStatus::Stamped;
        $cfdi->save();
    }
}
```
`[VERIFIED: vendor/phpcfdi/finkok/src/Services/Stamping/StampedService.php]` — `stamped(StampingCommand)` accepts the same xml as input, returns `StampingResult`.

### Pattern 5: CalculateTotalAction con brick/math

**What:** Toda suma, multiplicación, IVA, retención, usa `BigDecimal`. Scale 6 durante cálculo, scale 2 al final para importes (Total, SubTotal, Descuento, Importe por concepto); scale 6 para ValorUnitario y Base de impuesto.

**Example:**
```php
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

$subtotal = BigDecimal::zero();
foreach ($conceptos as $c) {
    $importe  = BigDecimal::of($c->cantidad)
        ->multipliedBy($c->valor_unitario)
        ->toScale(2, RoundingMode::HALF_EVEN);
    $subtotal = $subtotal->plus($importe);
}
$subtotal = $subtotal->toScale(2, RoundingMode::HALF_EVEN);
```
`[CITED: brickphp.io/brick-math README]` — `BigDecimal::of()`, `plus()`, `multipliedBy()`, `toScale($scale, RoundingMode)`. API estable desde 0.9+.

**Rounding mode:** CFDI 4.0 no prescribe un modo específico pero la práctica generalizada es `HALF_EVEN` (bancario) para evitar sesgo acumulativo. El SAT valida `abs(calculado - declarado) < 0.01` por línea, así que `HALF_UP` también es aceptable. Documentar la elección en el Action.

### Anti-Patterns to Avoid

- **Construir el XML con `sprintf` o Blade.** CFDI 4.0 tiene >70 atributos, namespaces (`xmlns:cfdi`, `xmlns:xsi`, `schemaLocation`), y un XSLT oficial para CadenaOriginal — el bug rate de hand-rolling lo garantiza. Usar `eclipxe/cfdiutils`.
- **`floatval`/`round` en cálculos fiscales.** Perde precisión en centavos. Toda matemática pasa por `brick/math`.
- **Persistir sólo el XML timbrado.** El XML pre-sello es indispensable para el recovery 307 y para auditoría. D-06 ya lo captura.
- **Timbrar sincrónicamente desde la Filament Action.** SOAP Finkok puede tardar 2-30s y bloquea Livewire. Usar job (D-12, PAC-03).
- **Loguear el XML timbrado en claro.** Contiene RFC + razones sociales + montos (PII fiscal). Usar canales de log dedicados con retención corta o silenciar en producción.
- **Acoplar Actions a `PhpCfdi\Finkok\*`.** Rompe D-03/D-04. Sólo `FinkokPacService` puede importar esos namespaces.
- **Asignar folio en `Draft`.** Si el usuario descarta el borrador, se pierde el folio y la serie queda con agujeros (inaceptable para SAT). Asignar SÓLO al timbrar (D-15).
- **Usar `pollingInterval` fijo.** Gastas recursos. Condicional: sólo polling si `Cfdi::query()->wherePending()->exists()`.
- **Dropdown de "CFDI relacionado" sin filtrar.** Con >1000 CFDIs el select colapsa. Searchable D-16 con restricción a mismo receptor + estado Stamped.

## Don't Hand-Roll

| Problem | Don't Build | Use Instead | Why |
|---------|-------------|-------------|-----|
| CFDI 4.0 XML con todos los nodos y namespaces | Plantilla Blade / `XMLWriter` manual | `eclipxe/cfdiutils` | XSD >70 atributos, `schemaLocation`, orden de atributos, escaping CDATA, XSLT para CadenaOriginal |
| CadenaOriginal | Concatenar pipes por código | XSLT oficial del SAT (incluido en cfdiutils) | El XSLT oficial normaliza whitespace, codificación, orden — un carácter mal y el sello falla |
| Firma digital SHA256 del sello | `openssl_sign` manual + conversión PEM | `phpcfdi/credentials` `Credential::sign()` | Ya instalado, ya usado en Phase 2, maneja PKCS#8/#12, DER/PEM, frase de paso encriptada |
| Validación XSD | Parser regex/manual | `DOMDocument::loadXML` + `schemaValidate(cfdiv40.xsd)` | libxml nativo, el XSD ya está en `docs/resources/cfdiv40.xsd` |
| Lock de folio concurrente | Mutex en Redis / advisory lock | `lockForUpdate()` en `DB::transaction` | Portable, ACID, zero-dep |
| Enum de estados | String column + scopes | `app/Enums/CfdiStatus.php` (D-11) | Type-safe, `HasLabel`/`HasColor` para Filament |
| Cliente SOAP Finkok | `SoapClient` nativo + parsers | `phpcfdi/finkok` | Maneja WSDL, envelopes, 307 retry loop, fault extraction |
| Aritmética fiscal | `floatval + round` o `bcmath` suelto | `brick/math BigDecimal` (D-10) | Type-safe, immutable, encadenable, scale explícito |
| Extracción de TFD del XML timbrado | Parsear `<tfd:TimbreFiscalDigital>` con DOMXPath manual | cfdiutils tiene `CfdiCreator40::newFromString()` + navegación tipada | Menos bugs |
| Generación de código QR (Phase 5) | N/A esta phase | `phpcfdi/cfdi-expresiones` (ya instalado) | Phase 5 |
| Extracción de certificado SAT del XML | manual | cfdiutils `Comprobante` node API | nativo |

**Key insight:** Todo el stack phpcfdi/eclipxe existe para que no reinventes nada del flujo fiscal. El código del proyecto debe limitarse a: mapear DTOs ↔ objetos de la librería, orquestar Actions, y persistir. Cada línea de XML/sellado/SOAP que escribas manualmente es deuda técnica y un vector de bugs fiscales con consecuencias legales.

## Runtime State Inventory

(Not applicable — Phase 4 es greenfield: tablas nuevas, modelos nuevos, sin rename/migración de datos existentes.)

## Common Pitfalls

### Pitfall 1: LugarExpedicion debe ser sólo el código postal numérico del emisor
**What goes wrong:** Incluir el CP formateado (`"06600"` con ceros a la izquierda) o la dirección completa. El SAT rechaza con CFDI40114.
**Root cause:** `LugarExpedicion` en CFDI 4.0 es **exactamente** un código postal de 5 dígitos del catálogo `c_CodigoPostal`.
**Prevention:** Tipar `lugar_expedicion` como `string` de 5 chars en migración con `CHECK` / validator regex `/^\d{5}$/`. Preservar los ceros a la izquierda (no castear a int).
**Warning sign:** CP del emisor mostrándose como `6600` en vez de `06600` en el XML.

### Pitfall 2: Canonicalización divergente entre pre-sello y post-sello rompe la firma
**What goes wrong:** Generas XML, calculas CadenaOriginal con XSLT, firmas, inyectas Sello, re-serializas el DOM — y el SAT rechaza con CFDI40101 o CFDI40103.
**Root cause:** Ediciones posteriores al DOM (reformat, reorden, whitespace) cambian la CadenaOriginal que el SAT recalcula del lado servidor.
**Prevention:** Calcular CadenaOriginal y Sello usando SOLO las APIs de `cfdiutils` (que manejan el XSLT oficial internamente). No reformatear el XML después de inyectar el Sello. Si hay que pasarlo por `phpcfdi/cfdi-cleaner`, hacerlo ANTES del sellado.
**Warning sign:** El sello cambia entre dos corridas con los mismos inputs.

### Pitfall 3: Decimales con más precisión de la permitida por el XSD
**What goes wrong:** `ValorUnitario=100.123456789` → XSD rechaza (CFDI40114) porque `ValorUnitario` permite hasta 6 decimales, `Importe` 2.
**Root cause:** `brick/math` preserva la precisión de la entrada; si no llamas `toScale()` expones decimales internos.
**Prevention:** En el DTO serializer, forzar `->toScale(6, RoundingMode::HALF_EVEN)` para ValorUnitario/Base/TasaOCuota, `->toScale(2, …)` para Importe/SubTotal/Descuento/Total/Traslados/Retenciones. Document la tabla de escalas en un enum o const class.
**Warning sign:** XSD validation falla en `pattern` antes de enviar al PAC.

### Pitfall 4: Zona horaria fecha != America/Mexico_City
**What goes wrong:** `Fecha` del CFDI en UTC o en zona del servidor → SAT la valida contra ahora-72h/+72h en tiempo del SAT, rechaza con CFDI40147 "fuera de rango".
**Root cause:** Laravel default TZ es UTC.
**Prevention:** Generar `Fecha` siempre con `now('America/Mexico_City')->format('Y-m-d\TH:i:s')` (ISO 8601 sin TZ offset — CFDI 4.0 NO lleva zona en el atributo `Fecha`, siempre es hora local del emisor). Verificar `config('app.timezone')`: el proyecto puede seguir en UTC para resto de features, sólo forzar el TZ en esta Action.
**Warning sign:** Job timbra 6h después de crear → Fecha queda 6h atrás → SAT rechaza si el retraso pasa la tolerancia.

### Pitfall 5: Finkok 307 sin recovery = CFDI duplicado
**What goes wrong:** Job reintenta tras un timeout; Finkok ya había timbrado el primero; segunda llamada retorna 307; sin recovery, el job cae en `Failed` y el CFDI queda sin UUID en la DB aunque esté timbrado ante el SAT.
**Root cause:** Retry ciego del job.
**Prevention:** D-13 + Pattern 4 arriba. Importante: `phpcfdi/finkok` YA hace un loop interno con 0.2s sleep en 307 (`[VERIFIED: StampService.php líneas 27-35]`), pero eventualmente retorna el `StampingResult` con fault si no resuelve. En ese caso llamar `StampedService::stamped($mismoXml)` devuelve el XML timbrado previamente.
**Warning sign:** `cfdis` table con status=Failed pero el mismo RFC+Serie+Folio aparece ante el SAT como timbrado.

### Pitfall 6: Confundir test/production credentials y endpoints
**What goes wrong:** Timbrar en producción con CSD de pruebas del SAT, o al revés.
**Root cause:** `FINKOK_ENV=production` con CSD test → SAT rechaza. `FINKOK_ENV=development` con CSD real → el CFDI "se timbra" pero el UUID no vale en producción.
**Prevention:** Validación en `FinkokPacService::stamp()`: si el CSD tiene serie de certificado marcada como test (SAT dedica un rango) y `FINKOK_ENV=production`, throw; y viceversa. Documentar en `config/services.php`. Para testing automatizado, Finkok provee un CSD de pruebas descargable del panel — registrar en `Pre-Phase 4` blockers (ya está).
**Warning sign:** "Certificate mismatch" en fault de Finkok.

### Pitfall 7: UTF-8 doble codificado en Razón Social o Descripción
**What goes wrong:** `"Péréz SA"` queda como `"PÃ©rÃ©z SA"` en el XML → XSD no falla pero cadena original cambia → sello falla.
**Root cause:** Columnas DB MySQL latin1, o `htmlentities` en el form antes de guardar.
**Prevention:** Confirmar `utf8mb4` en migraciones del proyecto (ya establecido en Phase 1-3); no usar `htmlentities`/`htmlspecialchars` en los DTOs — cfdiutils se encarga del escaping XML.
**Warning sign:** Caracteres mojibake en el XML pre-sello.

### Pitfall 8: TipoCambio con moneda MXN debe ser omitido o "1"
**What goes wrong:** Incluir `TipoCambio="1.000000"` con `Moneda="MXN"` genera warning del SAT (CFDI40108) en algunos escenarios.
**Root cause:** XSD permite ambos pero la regla de negocio del Anexo 20 sólo pide TipoCambio cuando `Moneda != MXN`.
**Prevention:** En `CfdiXmlBuilder`, omitir el atributo `TipoCambio` cuando `Moneda === 'MXN'`. Si es otra moneda, `TipoCambio` es obligatorio y debe ser el oficial de Banxico del día.
**Warning sign:** Warnings 40108 en respuesta Finkok.

### Pitfall 9: CfdiRelacionados con TipoRelacion incorrecto para Egreso
**What goes wrong:** Nota de crédito con `TipoRelacion=04` ("sustitución") cuando debe ser `01` ("Nota de crédito de los documentos relacionados"). SAT acepta pero el CFDI queda mal categorizado para efectos fiscales del receptor.
**Root cause:** Confusión en el catálogo `c_TipoRelacion`.
**Prevention:** En el formulario de Egreso, default `tipo_relacion='01'` y tooltip explicando cuándo usar `03`/`04`. Validator rule que sólo permite ciertos valores para Egreso.
**Warning sign:** Contador del cliente reporta que la nota de crédito "no baja" el ingreso original.

### Pitfall 10: `Descuento` a nivel Comprobante debe igualar suma de `Descuento` por concepto
**What goes wrong:** El usuario entra un descuento global pero los conceptos no lo propagan → SubTotal-Descuento != suma de importes → CFDI40109.
**Root cause:** CFDI 4.0 exige coherencia aritmética exacta.
**Prevention:** `CalculateTotalAction` debe derivar `Descuento` del comprobante SIEMPRE como suma de `Descuento` de cada concepto, no como input libre. UI presenta el campo como readonly.
**Warning sign:** Rechazos aritméticos recurrentes.

## Code Examples

### Example 1: Finkok SOAP call completo (verificado)

```php
use PhpCfdi\Finkok\FinkokSettings;
use PhpCfdi\Finkok\FinkokEnvironment;
use PhpCfdi\Finkok\Services\Stamping\StampService;
use PhpCfdi\Finkok\Services\Stamping\StampedService;
use PhpCfdi\Finkok\Services\Stamping\StampingCommand;
use PhpCfdi\Finkok\Services\Stamping\StampingResult;

$settings = new FinkokSettings(
    username: config('services.finkok.username'),
    password: config('services.finkok.password'),
    environment: config('services.finkok.environment') === 'production'
        ? FinkokEnvironment::makeProduction()
        : FinkokEnvironment::makeDevelopment(),
);

$command = new StampingCommand($xmlPreSellado);

// Normal path
$result = (new StampService($settings))->stamp($command);
$result->uuid();            // string — TimbreFiscalDigital/@UUID
$result->xml();             // string — CFDI timbrado completo
$result->faultCode();       // string — vacío si todo bien
$result->faultString();
$result->statusCode();      // CodEstatus SAT
$result->seal();            // SatSeal (SelloSAT)
$result->certificateSat();  // NoCertificadoSAT
$result->date();            // FechaTimbrado
$result->alerts();          // StampingAlerts collection — iterar para 307

// Recovery path (si uuid() vacío y alerts tiene 307)
if ($result->uuid() === '' && $result->alerts()->findByErrorCode('307') !== null) {
    $recovered = (new StampedService($settings))->stamped($command);
    // mismo shape de StampingResult
}
```
`[VERIFIED: vendor/phpcfdi/finkok/src/Services/Stamping/*.php]`

### Example 2: Firmar con phpcfdi/credentials (patrón Phase 2, reusado)

```php
use PhpCfdi\Credentials\Credential;

$credential = Credential::openFiles(
    $certFile,           // .cer path  (raw bytes, decrypted by project)
    $keyFile,            // .key path
    $passphrase,         // plain passphrase, Laravel Crypt decrypted
);

$cadenaOriginal = $cfdiUtilsCreator->buildCadenaOriginal();  // cfdiutils XSLT
$selloBase64 = base64_encode($credential->sign($cadenaOriginal, OPENSSL_ALGO_SHA256));

$comprobante->addAttributes([
    'Sello'          => $selloBase64,
    'NoCertificado'  => $credential->certificate()->serialNumber()->bytes(),
    'Certificado'    => $credential->certificate()->pemAsOneLine(),  // sin headers/footers
]);
```
`[VERIFIED: Phase 2 `UploadCsdAction` uses same `Credential::openFiles` pattern]`. NOTA: En Phase 2 (note de state) se documentó que `serialNumber().bytes()` produjo issues UTF-8 en PostgreSQL; `serialNumber().decimal()` es lo que `no_certificado` usa en DB. Para el atributo XML `NoCertificado`, usar el decimal (que es lo que SAT espera).

### Example 3: XSD validation con libxml

```php
final class ValidateCfdiXsdAction
{
    public function execute(string $xml): void
    {
        $prevUseErrors = libxml_use_internal_errors(true);
        try {
            $dom = new \DOMDocument();
            $dom->loadXML($xml, LIBXML_NONET);
            if (! $dom->schemaValidate(base_path('docs/resources/cfdiv40.xsd'))) {
                $errors = array_map(
                    static fn (\LibXMLError $e): string => trim($e->message).' (line '.$e->line.')',
                    libxml_get_errors()
                );
                libxml_clear_errors();
                throw new \App\Exceptions\Pac\CfdiValidationException(
                    'XML inválido contra XSD CFDI 4.0: '.implode('; ', $errors)
                );
            }
        } finally {
            libxml_use_internal_errors($prevUseErrors);
        }
    }
}
```
`[CITED: PHP docs — DOMDocument::schemaValidate, LibXMLError]`

## State of the Art

| Old Approach | Current Approach | When Changed | Impact |
|--------------|------------------|--------------|--------|
| CFDI 3.3 | CFDI 4.0 | 2022-04 (obligatorio 2023) | Nuevos campos (`Exportacion`, `ObjetoImp`, `DomicilioFiscalReceptor`, `RegimenFiscalReceptor`) — todos ya en catálogos Phase 1 |
| `eclipxe/cfdiutils` v2.x (PHP <8.4) | v3.x (PHP >=8.0, soporta 8.5) | 2025-03 | Requerido para este proyecto (PHP 8.5). v3.0.2 publicado 2026-03-17. |
| Cancelación informativa | Cancelación CFDI 4.0 con Motivo obligatorio | 2022-01 | Phase 6 scope, mencionado aquí sólo por la interface `PacServiceInterface::cancel()` |
| Sello SHA-1 | Sello SHA-256 | SAT 2017 | Ya es el default en `phpcfdi/credentials`; `OPENSSL_ALGO_SHA256` explícito |

**Deprecated/outdated:**
- **`phpcfdi/cfdi` (el nombre referenciado en D-01):** no existe, nunca existió. Corregir a `eclipxe/cfdiutils`.
- **`SoapClient` directo contra WSDL de Finkok:** viable pero innecesario — `phpcfdi/finkok` ya maneja `SoapCaller`, retry 307, fault extraction.

## Validation Architecture

### Test Framework
| Property | Value |
|----------|-------|
| Framework | Pest v4 + pest-plugin-laravel v4 + pest-plugin-livewire |
| Config file | `tests/Pest.php`, `phpunit.xml` |
| Quick run command | `vendor/bin/sail artisan test --compact --filter=<name>` |
| Full suite command | `vendor/bin/sail artisan test --compact` |

### Phase Requirements → Test Map

| Req ID | Behavior | Test Type | Automated Command | File Exists? |
|--------|----------|-----------|-------------------|--------------|
| CFDI-01 | Crear CFDI Ingreso draft vía Filament | feature (livewire) | `sail artisan test --compact --filter=CfdiResourceCreateTest` | ❌ Wave 0 |
| CFDI-02 | Crear CFDI Egreso con CfdiRelacionados | feature | `sail artisan test --compact --filter=CfdiEgresoTest` | ❌ Wave 0 |
| CFDI-03 | Folio auto-increment | unit | `sail artisan test --compact --filter=AssignFolioActionTest` | ❌ Wave 0 |
| CFDI-04 | Múltiples series independientes | unit | `sail artisan test --compact --filter=InvoiceSerieTest` | ❌ Wave 0 |
| CFDI-05 | FormaPago/MetodoPago/Moneda/TipoCambio/LugarExpedicion | feature | `sail artisan test --compact --filter=CfdiAttributesTest` | ❌ Wave 0 |
| CFDI-06 | Repeater conceptos con impuestos | feature (livewire) | `sail artisan test --compact --filter=CfdiConceptosRepeaterTest` | ❌ Wave 0 |
| CFDI-07 | Cálculo auto totales con brick/math | unit | `sail artisan test --compact --filter=CalculateTotalActionCfdiTest` | ❌ Wave 0 (extender existente) |
| CFDI-08 | Nodo CfdiRelacionados | unit | `sail artisan test --compact --filter=BuildCfdiXmlActionTest::relacionados` | ❌ Wave 0 |
| CFDI-09 | Draft sin folio persistido | feature | `sail artisan test --compact --filter=CfdiDraftTest` | ❌ Wave 0 |
| CFDI-10 | XML CFDI 4.0 válido contra XSD | integration | `sail artisan test --compact --filter=ValidateCfdiXsdActionTest` | ❌ Wave 0 |
| CFDI-11 | Sellado con CSD | unit | `sail artisan test --compact --filter=SealCfdiActionTest` | ❌ Wave 0 |
| CFDI-12 | Validación XSD pre-envío | integration | `sail artisan test --compact --filter=ValidateCfdiXsdActionTest` | ❌ Wave 0 |
| PAC-01 | Finkok SOAP stamp (fake SOAP) | integration (Mockery de `PacServiceInterface`) | `sail artisan test --compact --filter=FinkokPacServiceTest` | ❌ Wave 0 |
| PAC-02 | Persistir UUID/NoCertSAT/FechaTimbrado/SelloSAT | feature | `sail artisan test --compact --filter=StampCfdiActionTest::persists_tfd` | ❌ Wave 0 |
| PAC-03 | Async vía queued job | feature (`Bus::fake`) | `sail artisan test --compact --filter=StampCfdiJobDispatchTest` | ❌ Wave 0 |
| PAC-04 | `PacServiceInterface` swappable | unit (bind de fake) | `sail artisan test --compact --filter=PacServiceBindingTest` | ❌ Wave 0 |
| PAC-05 | Recovery 307 | unit (mock `StampingResult` con alert 307) | `sail artisan test --compact --filter=StampCfdiActionTest::recovers_307` | ❌ Wave 0 |

### Sampling Rate
- **Per task commit:** `vendor/bin/sail artisan test --compact --filter=<nombreRelevante>`
- **Per wave merge:** `vendor/bin/sail artisan test --compact` (suite completa)
- **Phase gate:** Suite full verde + `vendor/bin/sail bin pint --dirty --format agent` sin cambios pendientes antes de `/gsd-verify-work`.

### Wave 0 Gaps
- [ ] `tests/Feature/Filament/CfdiResource/CreateCfdiTest.php`
- [ ] `tests/Feature/Filament/CfdiResource/EditDraftTest.php`
- [ ] `tests/Feature/Filament/CfdiResource/StampCfdiActionTest.php`
- [ ] `tests/Feature/Cfdi/AssignFolioActionTest.php`
- [ ] `tests/Feature/Cfdi/BuildCfdiXmlActionTest.php`
- [ ] `tests/Feature/Cfdi/SealCfdiActionTest.php`
- [ ] `tests/Feature/Cfdi/ValidateCfdiXsdActionTest.php`
- [ ] `tests/Feature/Cfdi/StampCfdiActionTest.php` — incluye caso 307 recovery
- [ ] `tests/Feature/Cfdi/StampCfdiJobDispatchTest.php`
- [ ] `tests/Feature/Pac/FinkokPacServiceTest.php` — usa `PhpCfdi\Finkok\FinkokSettings` mock
- [ ] `tests/Feature/Pac/PacServiceBindingTest.php`
- [ ] `tests/Feature/Calculations/CalculateTotalActionCfdiTest.php` — datasets con casos borde de impuestos
- [ ] `database/factories/CfdiFactory.php`, `CfdiConceptoFactory.php`, `InvoiceSerieFactory.php`
- [ ] Fixture `tests/Fixtures/cfdi-minimal-ingreso.xml` — CFDI 4.0 válido contra XSD para golden tests
- [ ] Fixture `tests/Fixtures/finkok-stamp-success.xml`, `finkok-307.xml` — respuestas SOAP canned

## Security Domain

### Applicable ASVS Categories

| ASVS Category | Applies | Standard Control |
|---------------|---------|------------------|
| V2 Authentication | yes | Filament built-in auth (existing); no new auth en Phase 4 |
| V3 Session Management | yes | Laravel session (existing); PAC credentials no cachean en sesión |
| V4 Access Control | yes | Filament policies / Resource authorization — sólo usuarios con rol admin pueden timbrar |
| V5 Input Validation | yes | Filament validation rules + Spatie Data DTO constraints + `DOMDocument::schemaValidate` (XSD) |
| V6 Cryptography | yes | `phpcfdi/credentials` maneja toda la firma SHA256; NUNCA hand-roll `openssl_*` |
| V7 Error Handling / Logging | yes | No loguear XML con PII fiscal (Pitfall 7 arriba); dedicated log channel `pac` con redacción |
| V8 Data Protection | yes | CSD ya encriptado en Phase 2 (dual-layer: Crypt + encrypted cast); Finkok creds en env; password del .key jamás en session |
| V9 Communications | yes | Finkok SOAP usa HTTPS obligatorio — `SoapCaller` lo aplica; TLS verify ON en `config/services.php` |
| V10 Malicious Code | partial | XSD validation + `LIBXML_NONET` (deshabilitar entity expansion) previene XXE en XMLs de entrada |
| V12 Files | yes | XML timbrado se almacenará en Phase 5 en disco privado; aquí persistir en blob DB D-06 |
| V13 API | yes | `PacServiceInterface` es una frontera clara; mapping de errores via `FinkokFaultMapper` evita filtrar detalles internos de la librería al user |

### Known Threat Patterns for CFDI/Finkok/Laravel

| Pattern | STRIDE | Standard Mitigation |
|---------|--------|---------------------|
| XXE en XML procesado (si alguna vez el sistema acepta XML externo) | Information Disclosure | `libxml_set_external_entity_loader(null)` + `LIBXML_NONET` en `loadXML()` |
| Doble timbrado (idempotencia rota) | Integrity / $ | Hash idempotente D-13 + recovery 307 |
| Filtración del .key via logs | Info Disclosure | Dedicated `pac` log channel; redactar `Credential` en `laravel-ray`/`stack` drivers |
| Enumeración de folios SSRF-like | Info Disclosure | Folios no son secretos pero policies de Filament restringen listado a admins |
| Race condition en folio asignado | Tampering | `lockForUpdate()` D-08 (ya decidido) |
| Inyección SOAP via user input en RFC/nombre | Injection | `cfdiutils` hace el escape XML correcto; nunca construir XML con concatenación |
| Timing attack extrayendo pass del .key | Info Disclosure | La pass vive sólo en memoria durante firma; `Crypt::decryptString` + pasa a `Credential::openFiles` y se libera — nada que mitigar adicional |
| Replay de CFDI del PAC (un CFDI timbrado aparece dos veces) | Integrity | UUID es PK secundaria única en `cfdis`; constraint DB |
| TOCTOU en `ValidateCsdExpiryAction` (cert expira entre validación y firma) | Availability | Validar inmediatamente antes de `Credential::sign()`, no minutos antes |

## Environment Availability

| Dependency | Required By | Available | Version | Fallback |
|------------|------------|-----------|---------|----------|
| PHP 8.5 | Todo | ✓ (vía Sail) | 8.5 | — |
| ext-soap | `phpcfdi/finkok` | ✓ (verify con `sail php -m`) | Sail image default | — |
| ext-openssl | `phpcfdi/credentials` | ✓ | — | — |
| ext-libxml / ext-dom | `DOMDocument::schemaValidate` | ✓ | — | — |
| ext-bcmath | `ext-bcmath` listado en composer.json | ✓ | — | `brick/math` lo usa como backend |
| Laravel queue worker | `StampCfdiJob` | ✓ (composer script `dev` ya lo corre) | — | Sync driver en tests |
| MySQL/PostgreSQL con SELECT FOR UPDATE | Folio lock | ✓ | — | SQLite para tests — lock no-op |
| `docs/resources/cfdiv40.xsd` | XSD validation | ✓ | — | — |
| Finkok sandbox credentials | Integration tests contra PAC real | ✗ | — | **Blocker pre-Phase 4 ya registrado en STATE.md** — usar mocks de `PacServiceInterface` para todos los feature tests; opcionalmente un test marcado `@group external` que corre sólo con env flag |

**Missing dependencies with no fallback:**
- Credentials Finkok sandbox — known blocker. Plan debe explícitamente diseñar para mockability (`PacServiceInterface` fake) y dejar tests externos detrás de un flag.

**Missing dependencies with fallback:**
- `eclipxe/cfdiutils` + `phpcfdi/cfdi-cleaner` — NO instalados, debe haber una task explícita `composer require` en el plan (Wave 0).

## Assumptions Log

| # | Claim | Section | Risk if Wrong |
|---|-------|---------|---------------|
| A1 | `phpcfdi/cfdi` no existe en Packagist; `eclipxe/cfdiutils` es la única librería PHP madura que construye CFDI 4.0 desde cero. | User Constraints, Standard Stack, Don't Hand-Roll | ⚠ ALTO — D-01 está basada en un paquete inexistente. Si el usuario insistió en `phpcfdi/cfdi` porque lo vio en otro proyecto, puede que se refiriera informalmente al ecosistema phpcfdi en general; el planner / discuss-phase DEBE confirmar con el usuario antes de hacer `composer require`. Confirmado `[VERIFIED: Packagist 404 + listing completo del org phpcfdi]` 2026-04-15. |
| A2 | `phpcfdi/finkok 0.6.1` ya implementa retry interno en 307 con 0.2s sleep, por lo que la aplicación sólo necesita manejar el caso en que el loop agote intentos y retorne con fault. | Pattern 4 | MEDIO — si el loop interno no escala a 307 persistentes, nuestro recovery via `stamped()` lo cubre. Verificado en código del vendor. |
| A3 | `DOMDocument::schemaValidate` contra `docs/resources/cfdiv40.xsd` incluye resolución de schemas importados (TimbreFiscalDigital, xmldsig, etc.) vía `schemaLocation`. | Code Examples, Pitfall 2 | MEDIO — si el XSD del SAT referencia XSDs externos con URLs HTTP, `LIBXML_NONET` los bloquea. Validar en Wave 0 descargando los XSDs dependientes a `docs/resources/` y resolviéndolos localmente, o usar `phpcfdi/cfdi-cleaner`/cfdiutils que maneja esto. |
| A4 | El scale "6 decimales" para ValorUnitario y "2 decimales" para Importe corresponde al XSD CFDI 4.0 Anexo 20. | Pitfall 3 | BAJO — Ampliamente documentado por el SAT, patrón universal en la industria. Si hay dudas, el XSD mismo define los `pattern` restrictions. |
| A5 | Las credenciales sandbox de Finkok no están disponibles todavía; los tests de integración reales quedan bloqueados pero los unit+feature con mocks cubren >95% del código de la phase. | Environment Availability, Validation | BAJO — Blocker ya reconocido en STATE.md. |
| A6 | La versión de `brick/math` instalada (0.14.8) expone la misma API `BigDecimal::of()/plus()/multipliedBy()/toScale()` que 0.17.x; no hay razón para actualizar. | Standard Stack | BAJO — API de `BigDecimal` ha sido estable desde 0.9+. |
| A7 | El `phpcfdi/credentials` `Credential::sign($cadena, OPENSSL_ALGO_SHA256)` devuelve bytes raw del sello, requiere base64 encode para el atributo `Sello` del XML. | Example 2 | BAJO — Comportamiento documentado y ya validado en Phase 2. |

**If this table's top-priority item (A1) is confirmed correct by user, the planner MUST replace every mention of `phpcfdi/cfdi` with `eclipxe/cfdiutils` before generating tasks.**

## Open Questions (RESOLVED)

1. **¿`phpcfdi/cfdi` era un error tipográfico por `eclipxe/cfdiutils`?** (A1)
   - What we know: El paquete `phpcfdi/cfdi` no existe. `eclipxe/cfdiutils` sí y era el pedido original de REQ-CFDI-10.
   - What's unclear: Si el usuario quería intencionalmente otro paquete (¿alguno interno de la empresa? ¿un fork privado?).
   - Recommendation: `/gsd-discuss-phase` debe reabrir la decisión D-01 con esta evidencia antes del `/gsd-plan-phase`.
   - **RESOLVED:** 04-CONTEXT.md D-01 parchado el 2026-04-15 a `eclipxe/cfdiutils ^3.0.2` + `phpcfdi/cfdi-cleaner ^1.4.0`. Plan 01 Task 1 ejecuta el `composer require`.

2. **¿Con qué frecuencia ocurre Finkok 307 en prod?**
   - What we know: `StampService::stamp()` ya tiene retry interno de 0.2s → `StampingResult` con fault si no resuelve.
   - What's unclear: Si 307 es frecuente o excepcional.
   - Recommendation: Instrumentar el contador con un log metric desde día 1. Circuit breaker es fuera de scope (D-deferred).
   - **RESOLVED:** No requiere métrica al lanzamiento. El manejo es determinístico: `IdempotencyHash` (Plan 05) + catch `CfdiAlreadyStampedException` → `PacServiceInterface::recoverStamped()` (Plan 06 StampCfdiAction Task 2). Frecuencia se observará en producción vía logs estándar del queue; circuit breaker queda Deferred.

3. **¿Qué rounding mode usa el SAT en sus propios cálculos de validación (HALF_UP vs HALF_EVEN)?**
   - What we know: CFDI 4.0 no prescribe modo. Validación SAT tolera `|calculado - declarado| < 0.01` por línea.
   - What's unclear: El modo exacto interno del SAT.
   - Recommendation: `HALF_EVEN` (bancario) — menor sesgo acumulativo. Si aparecen rechazos, cambiar a `HALF_UP`. Documentar en `CalculateTotalAction`.
   - **RESOLVED:** `HALF_EVEN` (bancario) locked en Plan 03 `CalculateCfdiTotalsAction` con `brick/math RoundingMode::HALF_EVEN`. Documentado en el Action. Si el SAT rechaza por redondeo, cambiar el modo es un 1-line edit.

4. **¿Filament Wizard, Tabs o layout plano para el formulario CFDI?**
   - What we know: Marcado como Claude's Discretion.
   - What's unclear: Preferencia UX del usuario.
   - Recommendation: **Tabs** (Emisor/Receptor, Comprobante, Conceptos, Relacionados). Wizard agrega fricción para usuarios que facturan varios CFDIs al día. Plano colapsa con el repeater grande.
   - **RESOLVED:** **Tabs** locked en Plan 07 `CfdiResource::form()` (Datos Generales, Conceptos, Relacionados).

5. **¿Dónde vive el TFD (TimbreFiscalDigital) — columnas inline en `cfdis` o tabla `cfdi_timbres`?**
   - What we know: D-05 normaliza el Comprobante, pero no dice nada del TFD.
   - What's unclear: Decisión del planner (D-05 sólo menciona cabecera/conceptos/impuestos/relacionados).
   - Recommendation: Columnas inline `uuid`, `no_certificado_sat`, `fecha_timbrado`, `sello_sat`, `rfc_prov_certif`, `xml_stamped` en `cfdis`. Un timbre por CFDI (1-a-1). Tabla separada sólo complica queries Phase 5.
   - **RESOLVED:** Columnas inline en la migración `cfdis` de Plan 02 Task 1: `uuid`, `no_certificado_sat`, `fecha_timbrado`, `sello_sat`, `rfc_prov_certif`, `xml_pre_stamp`, `xml_stamped`, `idempotency_hash`, `error_message`. Sin tabla `cfdi_timbres` separada.

## Sources

### Primary (HIGH confidence)
- `vendor/phpcfdi/finkok/src/Services/Stamping/StampService.php` — verified 307 retry loop behavior
- `vendor/phpcfdi/finkok/src/Services/Stamping/StampedService.php` — verified `stamped()` signature
- `vendor/phpcfdi/finkok/src/Services/Stamping/StampingResult.php` — verified `uuid()`/`xml()`/`faultCode()`/`seal()`/`certificateSat()`/`date()` getters
- `vendor/phpcfdi/finkok/src/Services/Stamping/StampingAlert.php` — verified `errorCode()`/`findByErrorCode()`
- `vendor/phpcfdi/finkok/src/FinkokEnvironment.php` — verified `makeDevelopment()`/`makeProduction()` factories
- `composer.json` (root project) — verified installed versions of phpcfdi/finkok ^0.6.1, phpcfdi/credentials ^1.3, spatie/laravel-data ^4.21, ext-bcmath
- `composer show` output — verified brick/math 0.14.8 installed, eclipxe/cfdiutils NOT installed
- Packagist API `https://repo.packagist.org/p2/eclipxe/cfdiutils.json` — v3.0.2 released 2026-03-17, PHP >=8.0
- Packagist API `https://repo.packagist.org/p2/phpcfdi/cfdi.json` — HTTP 404 (package does not exist)
- Packagist search `q=phpcfdi` — full org listing, no CFDI 4.0 builder package exists
- `docs/resources/cfdiv40.xsd` — present in repo, usable for `schemaValidate`
- `.planning/phases/04-cfdi-base-y-timbrado/04-CONTEXT.md` — user-locked decisions
- `.planning/phases/04-cfdi-base-y-timbrado/04-DISCUSSION-LOG.md` — alternatives considered
- `.planning/REQUIREMENTS.md` §CFDI, §Timbrado y PAC — atomic requirement list
- `.planning/ROADMAP.md` §Phase 4 — goal and success criteria
- `.planning/STATE.md` — Phase 2/3 decisions, blocker list
- `CLAUDE.md` — Laravel Boost + Sail + Pest + Filament conventions
- Project memory files `feedback_clean_architecture.md`, `feedback_naming_relations.md`

### Secondary (MEDIUM confidence)
- SAT Anexo 20 CFDI 4.0 (public domain documentation, training knowledge) — decimal scales, Fecha format, LugarExpedicion rules, CfdiRelacionados semantics
- Laravel docs: Database pessimistic locking, queues, jobs — training knowledge confirmed via existing project patterns
- `brick/math` README `https://github.com/brick/math` — BigDecimal API surface (training knowledge, API stable since 0.9+)

### Tertiary (LOW confidence)
- Finkok 307 frequency in production — anecdotal; no authoritative source
- Exact rounding mode used by SAT internal validator — not published; industry consensus is HALF_EVEN

## Metadata

**Confidence breakdown:**
- Installed vendor APIs (`phpcfdi/finkok`, `phpcfdi/credentials`): HIGH — verified against source
- Packagist package availability: HIGH — verified via HTTP
- SAT CFDI 4.0 semantic rules (decimals, TZ, LugarExpedicion, CfdiRelacionados): HIGH — Anexo 20 is stable and the XSD is in repo
- Laravel/Filament 5 patterns: HIGH — project already has 3 phases of working code to pattern-match
- Finkok operational edge cases (307 recovery exact flow): MEDIUM — documented in vendor code but not tested end-to-end; requires sandbox creds
- Optimal Filament form layout: LOW — Claude's discretion, no objective answer
- Exact rounding mode matching SAT validator: LOW — not publicly specified

**Research date:** 2026-04-15
**Valid until:** 2026-05-15 for vendor/Packagist claims; indefinite for SAT spec citations (Anexo 20 changes once every couple years)
