# Phase 4: CFDI Base y Timbrado - Context

**Gathered:** 2026-04-15
**Status:** Ready for planning

<domain>
## Phase Boundary

Crear CFDIs 4.0 tipo Ingreso y Egreso desde Filament, con múltiples conceptos e impuestos, cálculo automático de totales, generación de XML sellado con el CSD del emisor, validación contra el XSD del SAT, y timbrado asíncrono con Finkok. Incluye manejo de series/folio concurrentes, estados del CFDI, idempotencia ante error Finkok 307, y la abstracción `PacServiceInterface` para soportar otros PACs a futuro. Post-timbrado (listado, PDF, email) es Phase 5. Cancelación es Phase 6. Complementos son Phases 7-9.

</domain>

<decisions>
## Implementation Decisions

### Stack PAC (XML y servicios)
- **D-01:** Librería XML builder: **`eclipxe/cfdiutils ^3.0.2`** (builder CFDI 4.0 maduro y el único disponible en PHP — verificado contra Packagist 2026-04-15). Corrige el valor previo `phpcfdi/cfdi` que no existe como paquete. Coincide con REQ-CFDI-10. Limpieza/validación complementaria vía `phpcfdi/cfdi-cleaner ^1.4.0`.
- **D-02:** El builder del CFDI debe ser capaz de **generar tanto XML como JSON** del payload. Motivo: permitir integrar a futuro PACs que consuman JSON (no sólo Finkok SOAP). La capa de dominio trabaja con DTOs; los serializers XML y JSON son adapters independientes. **DEFERRED (2026-04-15):** Fase 4 entrega únicamente el serializer XML (consumidor actual: Finkok SOAP). El serializer JSON se revisará cuando se agregue un PAC que lo consuma. La arquitectura ya separa DTOs de adapters, por lo que agregar `BuildCfdiJsonAction` en el futuro es aditivo y no rompe lo construido en Fase 4.
- **D-03:** `PacServiceInterface` rica: `stamp(PacStampRequest): PacStampResult`, `cancel(PacCancelRequest): PacCancelResult`, `queryStatus(string $uuid): PacStatus`. Los métodos reciben/devuelven DTOs del dominio, **nunca** tipos de `phpcfdi/finkok`. Las Actions dependen de la interface, no de la implementación.
- **D-04:** Estructura de directorios PAC: `app/Services/Pac/Contracts/PacServiceInterface.php`, `app/Services/Pac/Finkok/FinkokPacService.php`, `app/Services/Pac/Data/` para los DTOs (`PacStampRequest`, `PacStampResult`, `PacCancelRequest`, etc.). Binding en `AppServiceProvider`.

### Persistencia: Modelo de datos CFDI
- **D-05:** Modelo **normalizado**: tablas `cfdis` (cabecera + atributos root del Comprobante), `cfdi_conceptos` (líneas), `cfdi_concepto_impuestos` (traslados y retenciones por concepto), `cfdi_relacionados` (join table TipoRelacion + UUID relacionado). Phase 5 (listado, búsqueda, reportes) se beneficia directamente.
- **D-06:** Columnas adicionales en `cfdis` para almacenar el XML timbrado y el XML pre-sello como blobs (necesarios para Phase 5 descargas y para recovery del error 307). El payload normalizado es la fuente de verdad, el XML es derivado.

### Persistencia: Series y folios
- **D-07:** Tabla `invoice_series` con columnas `(id, emisor_id, codigo, siguiente_folio, activo, timestamps)`. Múltiples series por emisor (A, B, etc.) soportando REQ-CFDI-04.
- **D-08:** Concurrencia: la asignación de folio usa **`SELECT ... FOR UPDATE`** dentro de una transacción de BD. Garantiza unicidad bajo carga concurrente y es portable MySQL/PostgreSQL.

### Cálculo de totales
- **D-09:** Los cálculos de `SubTotal`, `Descuento`, impuestos trasladados, impuestos retenidos, `Total` viven en un **DTO calculator reutilizable** en `app/Actions/Calculations/` (directorio ya existente). Recibe DTOs de conceptos y devuelve `TotalResultData`. Es invocado tanto por el formulario Livewire/Filament (para preview en vivo) como por la Action al persistir/timbrar. Fuente única de verdad — evita divergencia entre UI y persistencia.
- **D-10:** Precisión decimal: **`brick/math` BigDecimal**. Soporta hasta 6 decimales en bases/tasas y 2 en importes, compatible con Spatie Data DTOs. Nueva dependencia a instalar.

### Pipeline asíncrono y estados
- **D-11:** Enum `app/Enums/CfdiStatus.php` con casos: `Draft`, `Pending`, `Stamped`, `Failed`, `Cancelled`. Transiciones guardadas por cada Action (no se usa `spatie/laravel-model-states` — YAGNI para 5 estados). Consistente con el patrón `CsdStatus` de Phase 2.
- **D-12:** Timbrado asíncrono vía queue job (REQ-PAC-03): `StampCfdiJob` toma el CFDI en estado `Pending`, invoca `StampCfdiAction` → `PacServiceInterface::stamp`, actualiza a `Stamped` o `Failed` con mensaje de error.
- **D-13:** **Idempotencia ante error Finkok 307** (REQ-PAC-05): antes del primer timbrado, se calcula un hash determinístico del CFDI (emisor+serie+folio+fecha+sello). Si Finkok retorna `307 CFDI ya timbrado`, el handler invoca el endpoint `stamped()` de `phpcfdi/finkok` para recuperar el XML timbrado del PAC y mueve el CFDI a `Stamped` sin crear duplicado.
- **D-14:** UI refresh: `ListRecords` de Filament con `pollingInterval` corto (~5s) mientras exista al menos un CFDI en estado `Pending`. Al finalizar el job, `Notification::make()->send()` notifica al usuario. Sin broadcasting/WebSockets en esta fase.

### Borrador y CfdiRelacionados
- **D-15:** Flujo borrador (REQ-CFDI-09): el usuario crea un CFDI en estado `Draft`, puede editar conceptos/impuestos libremente, y dispara el timbrado desde una Action en la página. Al disparar timbrado, se asigna folio (dentro del lock de serie), se cambia a `Pending`, y se dispatch-ea `StampCfdiJob`.
- **D-16:** Selección del CFDI relacionado para Egreso (REQ-CFDI-08): **searchable select filtrado** por CFDIs en estado `Stamped` del mismo receptor. Busca por folio, UUID y total. Pre-llena receptor y moneda del CFDI original para coherencia fiscal.

### Claude's Discretion
- Esquema exacto de migraciones y nombres de columnas (seguir convenciones del proyecto).
- Shape interno de `PacStampRequest` / `PacStampResult` más allá de los campos requeridos por Finkok.
- Estrategia de retry del job (default Laravel backoff o tries configurable).
- Mapa exacto de errores Finkok → excepciones del dominio.
- Templates de formulario Filament (wizard vs tabs vs secciones planas).

</decisions>

<canonical_refs>
## Canonical References

**Downstream agents MUST read these before planning or implementing.**

### SAT / CFDI 4.0
- `docs/resources/cfdiv40.xsd` — XSD oficial del CFDI 4.0. Define toda la estructura del Comprobante, Conceptos, Impuestos y atributos requeridos. Fuente de verdad para validación.

### Roadmap / Requirements
- `.planning/ROADMAP.md` §Phase 4 — Goal, dependencias (Phase 2 y 3), criterios de éxito.
- `.planning/REQUIREMENTS.md` §CFDI (CFDI-01..12) y §Timbrado y PAC (PAC-01..05) — requisitos atómicos que cada plan debe cubrir.

### Phases previas (decisiones locked)
- `.planning/phases/02-gesti-n-de-csd/02-CONTEXT.md` — patrón Actions + Spatie Data DTOs + custom Builders; `ValidateCsdExpiryAction` es consumido aquí antes de timbrar.
- `.planning/phases/03-emisor-receptores-y-productos/03-CONTEXT.md` — modelos `Emisor`, `Receptor`, `Producto` con tax repeater; el formulario CFDI los consume.

### Librerías (docs externas)
- `phpcfdi/finkok` (composer) — cliente SOAP Finkok ya instalado (`^0.6.1`). Ver `StampingService` y método `stamped()` para recuperación del 307.
- `phpcfdi/credentials` (composer) — ya instalado (`^1.3`), usado por Phase 2 para firmar el sello.
- `eclipxe/cfdiutils ^3.0.2` (composer, a instalar) — builder XML CFDI 4.0.
- `phpcfdi/cfdi-cleaner ^1.4.0` (composer, a instalar) — limpieza/validación XSD complementaria.
- `brick/math` (composer, a instalar) — BigDecimal para cálculos fiscales.

</canonical_refs>

<code_context>
## Existing Code Insights

### Reusable Assets
- `app/Actions/ValidateCsdExpiryAction.php` — invocar antes de timbrar para bloquear CFDIs con CSD vencido (REQ-CSD-06, gate definido en Phase 2).
- `app/Actions/Calculations/` — directorio existente donde vive el DTO calculator de totales.
- `app/Data/` (Spatie Data DTOs: `CsdData`, `EmisorData`, `ReceptorData`, `ProductoData`, `TaxLineData`, `TaxResultData`, `TotalResultData`) — extender con `CfdiData`, `CfdiConceptoData`, `CfdiRelacionadoData`, `PacStampRequest`, `PacStampResult`.
- `app/Enums/CsdStatus.php` — plantilla para crear `CfdiStatus`.
- `app/Models/Csd.php` + `CsdBuilder` — patrón de custom Builder a replicar en `CfdiBuilder` (p.ej. `whereDraft()`, `wherePending()`, `whereStamped()`).
- Modelos de catálogos ya seedeados: `FormaPago`, `MetodoPago`, `TipoDeComprobante`, `UsoCfdi`, `RegimenFiscal`, `Impuesto`, `TipoFactor`, `TasaOCuota`, `ObjetoImp`, `TipoRelacion`, `ClaveProdServ`, `ClaveUnidad`, `Currency` — todos consumibles como dropdowns en el formulario CFDI.
- `Emisor`, `Receptor`, `Producto` models de Phase 3 — seleccionables en el formulario.

### Established Patterns
- **Actions invocables** single-responsibility y transaccionales (ver `UploadCsdAction`, `CreateProductoAction`).
- **Spatie Data DTOs** para todo paso de datos entre capas (no arrays tipados — memoria: `feedback_clean_architecture.md`).
- **Custom Eloquent Builders** en `app/Builders/` en lugar de scopes.
- **Relaciones Eloquent con nombres explícitos de dominio** (memoria: `feedback_naming_relations.md`) — usar `serie()`, `emisor()`, `receptor()`, `conceptos()`, `cfdiRelacionados()`.
- **Enums PHP 8.1+** en `app/Enums/`.
- **Filament v5** con namespaces correctos: `Filament\Forms\Components\*`, `Filament\Schemas\Components\*`, `Filament\Actions\*`.
- **Pest v4** para todas las pruebas (feature tests preferidos sobre unit).

### Integration Points
- `AppServiceProvider::register()` — binding de `PacServiceInterface` → `FinkokPacService`.
- `config/services.php` — credenciales Finkok (username/password) vía env vars.
- `config/queue.php` — queue dedicada para `StampCfdiJob` si hace falta aislar el rate limit del PAC.
- Filament navigation group "Facturación" para `CfdiResource` y `InvoiceSeriesResource`.

</code_context>

<specifics>
## Specific Ideas

- El builder XML/JSON debe ser simétrico: dado un `CfdiData` DTO, `CfdiXmlBuilder->build($cfdi)` devuelve XML y `CfdiJsonBuilder->build($cfdi)` devuelve JSON equivalente. Facilita agregar otros PACs JSON sin reescribir el dominio.
- El hash de idempotencia del 307 debe ser reproducible a partir del CFDI persistido (no depender del timestamp del job) para que un retry del job use el mismo hash.
- El `pollingInterval` de Filament sólo debe activarse cuando hay CFDIs en `Pending` (ver condicional en `table()` o `$this->getPollingInterval()`).

</specifics>

<deferred>
## Deferred Ideas

- **Cancelación de CFDI** — Phase 6 (REQ-CANC-*). La `PacServiceInterface::cancel()` queda declarada aquí pero su implementación completa en `FinkokPacService` es Phase 6.
- **Envío por email y generación de PDF** — Phase 5.
- **Listado de CFDIs con filtros y descargas** — Phase 5.
- **Complementos (Pagos, Carta Porte, Comercio Exterior)** — Phases 7, 8, 9. El builder CFDI debe ser extensible a complementos, pero esta phase sólo implementa el Comprobante base.
- **Broadcasting / WebSockets para UI realtime** — fuera de scope; Filament poll es suficiente para MVP.
- **Retry policy avanzada con circuit breaker del PAC** — fuera de scope; defaults de Laravel queue son suficientes.

</deferred>

---

*Phase: 04-cfdi-base-y-timbrado*
*Context gathered: 2026-04-15*
