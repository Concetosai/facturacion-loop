# Phase 10: ProductoAduana (maestro CCE 2.0) - Context

**Gathered:** 2026-04-15
**Status:** Ready for planning

<domain>
## Phase Boundary

Agregar un modelo `ProductoAduana` con relación 1:1 opcional con `Producto` que precargue los datos requeridos por el Complemento Comercio Exterior 2.0 (FraccionArancelaria, UnidadAduana, conversion_factor, Marca/Modelo/SubModelo, notas). El objetivo es que la Fase 9 (emisión CCE 2.0) pueda leer estos datos maestros sin pedirlos en cada factura.

**Dentro del alcance:**
- Migración, modelo, factory y (si aplica) seeder de `producto_aduanas`
- Extender `ProductoResource` (Filament) con tab "Comercio Exterior" y toggle "Es exportable"
- Badge/filtro de exportable en el listado de productos
- DTO `ProductoAduanaData` en `app/Data/`
- Tests (feature + unit) siguiendo Pest

**Fuera del alcance:**
- Emisión real del CCE 2.0 en CFDIs (eso es Phase 9)
- Catálogo Marca/Modelo dedicado (texto libre)
- Reportes de productos exportables

</domain>

<decisions>
## Implementation Decisions

### Opcionalidad y ciclo de vida
- **D-01:** ProductoAduana es opcional — relación 1:1 **nullable**. Solo productos marcados como exportables tienen registro asociado.
- **D-02:** Creación **lazy** vía toggle "Es exportable" en ProductoResource. Al activarlo, Filament muestra el tab de captura en vivo (`->live()`); al guardar con toggle en `true`, se crea/actualiza el registro ProductoAduana.
- **D-03:** Soft-delete en **cascada** — `ProductoAduana` usa `SoftDeletes`. Al soft-delete de `Producto`, su `ProductoAduana` también se soft-deletea; al restaurar `Producto`, se restaura el registro aduana.

### UI: integración en Filament
- **D-04:** La captura vive en un **tab "Comercio Exterior"** dentro del form de `ProductoResource` (crear/editar). No se crea un `ProductoAduanaResource` independiente.
- **D-05:** El tab solo es visible cuando el toggle "Es exportable" está activo — usar `Get $get` + `->live()` + `->visible()` siguiendo el patrón de Filament v5.
- **D-06:** La tabla de `ProductoResource` muestra una **columna "Exportable"** con icono/badge (verde si tiene ProductoAduana, gris si no) y un **filtro** para listar solo productos exportables.

### Campos y validación
- **D-07:** `fraccion_arancelaria_id` — FK a `TariffClassification`. Select con búsqueda tipo-ahead. **Obligatorio** cuando el producto es exportable.
- **D-08:** `unidad_aduana_clave` — FK a `CustomUnit`. Siempre se captura explícitamente (sin auto-inferir desde `Producto.clave_unidad`). **Obligatorio** cuando exportable.
- **D-09:** `conversion_factor` — `decimal(10,6)`, **default 1.0**, **obligatorio** cuando exportable. Precisión consistente con `productos.precio_unitario`.
- **D-10:** `marca`, `modelo`, `submodelo` — tres campos `string` nullable (texto libre). Sin catálogo dedicado, sin autosugerencia en esta fase.
- **D-11:** `notas` — `text` nullable. Notas internas libres para el equipo de facturación.

### Arquitectura (aplica patrones del proyecto)
- **D-12:** Crear `app/Data/ProductoAduanaData.php` (DTO) siguiendo el patrón de `ProductoData`/`EmisorData`. Las capas intermedias usan el DTO, no arrays.
- **D-13:** Nombre de la relación en `Producto`: **`productoAduana()`** (HasOne), no `aduana()`. Respeta la convención de relaciones explícitas del proyecto.
- **D-14:** `ProductoAduana` es un modelo `final`, con `#[Table]` y `#[Fillable]` vía atributos PHP 8, cast decimal para `conversion_factor`, y factory.

### Claude's Discretion
- Estructura exacta del tab Filament (`Tabs\Tab` vs `Section`) dentro del schema.
- Nombres internos de migraciones y orden de columnas.
- Detalles del icono/color exactos del badge "Exportable".
- Estrategia de seeding (si se añade alguno — probablemente no, salvo para tests).

</decisions>

<canonical_refs>
## Canonical References

**Downstream agents MUST read these before planning or implementing.**

### Requisitos del proyecto
- `.planning/REQUIREMENTS.md` §Complemento Comercio Exterior 2.0 — CEX-01..CEX-05 (esta fase prepara los datos maestros que la Fase 9 consumirá)
- `.planning/ROADMAP.md` §Phase 10 — título y dependencia en Phase 9
- `.planning/ROADMAP.md` §Phase 9 — Goal y Success Criteria de CCE 2.0 (define qué datos se requieren en el complemento real)

### Contextos previos relevantes
- `.planning/phases/03-emisor-receptores-y-productos/03-CONTEXT.md` — patrón establecido para ProductoResource, DTOs de producto, tax config repeater, type-ahead search UX
- `.planning/phases/03.1-admin-crud-fracciones-arancelarias/03.1-CONTEXT.md` — decisiones sobre TariffClassification CRUD (cómo se expone el catálogo que consumirá el Select de FraccionArancelaria)

### Código base existente (leer antes de planear)
- `app/Models/Producto.php` — modelo final con `SoftDeletes`, relaciones `claveProdServ`, `claveUnidad`, `objetoImp`, `impuestos`. Base para añadir `productoAduana()`.
- `app/Models/TariffClassification.php` — catálogo fracción arancelaria (consumido por el Select)
- `app/Models/CustomUnit.php` — catálogo unidad aduana (consumido por el Select)
- `app/Filament/Resources/ProductoResource.php` — resource a extender con tab "Comercio Exterior"
- `app/Filament/Resources/TariffClassificationResource.php` — referencia del patrón Resource para catálogos con búsqueda
- `app/Data/ProductoData.php` — referencia del patrón DTO a replicar para `ProductoAduanaData`
- `database/migrations/2026_02_28_200003_create_productos_table.php` — estructura y convenciones de la migración base

### Documentación externa SAT (referencia)
- SAT Complemento Comercio Exterior 2.0 — estructura del nodo `cce11:Mercancia` (FraccionArancelaria, CantidadAduana, UnidadAduana, ValorUnitarioAduana, ValorDolares) define qué campos precargar.

</canonical_refs>

<code_context>
## Existing Code Insights

### Reusable Assets
- **Producto model** (`app/Models/Producto.php`): usa `SoftDeletes`, Fillable attribute, casts decimales, relaciones BelongsTo y HasMany. Añadir `productoAduana(): HasOne` sigue el mismo patrón.
- **TariffClassification / CustomUnit**: ya son modelos Eloquent con Resources Filament. Los Select del tab aduana simplemente apuntan a ellos con `->relationship()` + `->searchable()`.
- **ProductoData DTO** (`app/Data/ProductoData.php`): plantilla directa para `ProductoAduanaData`.
- **ProductoResource**: resource ya establecido; el tab "Comercio Exterior" se añade en el schema sin reestructurar lo existente.
- **Pest + RefreshDatabase**: infra de testing establecida en fases 1–3.

### Established Patterns
- Modelos `final` con atributos PHP 8 (`#[Table]`, `#[Fillable]`) — no `$table`/`$fillable` clásicos.
- Nombres de relación **explícitos** al dominio (`productoAduana`, no `aduana`) — memoria del usuario.
- **DTOs en `app/Data/`** para cruzar capas, no arrays tipados — memoria del usuario.
- Migraciones usan snake_case en tablas (`producto_aduanas`), timestamps + softDeletes, FKs con nombres `{tabla}_id`.
- Filament forms con `Get $get` + `->live()` + `->visible()` para visibilidad condicional (patrón en `laravel-boost-guidelines`).
- Pest tests siguen `describe/it` o `test()` con factories; feature tests sobre resources Filament usan `Livewire::test()`.

### Integration Points
- **`Producto` model**: añadir relación `productoAduana(): HasOne`.
- **`ProductoResource` form**: añadir toggle "Es exportable" + `Tabs\Tab` "Comercio Exterior" con `->visible(fn (Get $get) => $get('is_exportable'))`.
- **`ProductoResource` table**: añadir `IconColumn` "exportable" + `TernaryFilter` / filtro por `whereHas('productoAduana')`.
- **Phase 9 (futuro)**: al construir el nodo `cce11:Mercancia`, leer desde `$producto->productoAduana` en lugar de pedir captura.

</code_context>

<specifics>
## Specific Ideas

- El toggle "Es exportable" debe comportarse como un interruptor visible en el form de producto, no escondido en un acordeón. Usuario lo ve al primer vistazo al editar un producto.
- El tab "Comercio Exterior" debe sentirse como una extensión natural del form de producto — misma paleta, misma densidad — no como un formulario secundario.
- Mantener `conversion_factor` default 1.0 para el caso común (la unidad del producto y la unidad de aduana coinciden).

</specifics>

<deferred>
## Deferred Ideas

- **Catálogo dedicado de Marca/Modelo/SubModelo** — podría ser una fase futura si la base de productos exportables crece y la consistencia se vuelve problema. Por ahora texto libre.
- **Autosugerencia de Marca/Modelo basada en valores previos** (datalist) — posible mejora UX de bajo costo, pero no necesaria en la primera iteración.
- **Auto-inferir UnidadAduana desde `Producto.clave_unidad`** — explícitamente rechazado: se capturan siempre. Si en el futuro se vuelve fricción, se evalúa.
- **Reportes / export CSV de productos exportables** — out of scope.
- **Validación en vivo contra el catálogo SAT CCE** (relación fracción ↔ unidad aduana) — a considerar si el SAT rechaza CCEs por combinaciones inválidas; por ahora confiar en captura del usuario.

</deferred>

---

*Phase: 10-producto-complemento-comercio-exterior-maestro-agrega-produc*
*Context gathered: 2026-04-15*
