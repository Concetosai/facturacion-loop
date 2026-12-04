# Phase 4: CFDI Base y Timbrado - Discussion Log

> **Audit trail only.** Do not use as input to planning, research, or execution agents.
> Decisions captured in CONTEXT.md — this log preserves the alternatives considered.

**Date:** 2026-04-15
**Phase:** 04-cfdi-base-y-timbrado
**Mode:** discuss (interactive)
**Areas discussed:** Stack PAC, Persistencia (modelo + series/folios), Cálculos + UX borrador/Relacionados, Pipeline async + estados + 307

---

## Area Selection

| Option | Description | Selected |
|--------|-------------|----------|
| Stack PAC (XML + Interface) | Librería XML + shape del PacServiceInterface | ✓ (vía free text) |
| Persistencia: modelo + series/folios | Normalización vs JSON + concurrencia de folios | ✓ |
| Pipeline async + estados + 307 | Estados, idempotency key, UI refresh | ✓ (segunda ronda) |
| Cálculos + UX borrador/Relacionados | Cálculo de totales, precisión decimal, searchable | ✓ |

**User note (free text):** "Tener enfoque híbrido para permitir generar xml y json, en caso de que algún pac diferente lo necesite" — capturado como D-02.

---

## Persistencia

### Modelo de datos CFDI

| Option | Description | Selected |
|--------|-------------|----------|
| Normalizado | cfdis + cfdi_conceptos + cfdi_concepto_impuestos + cfdi_relacionados | ✓ |
| Híbrido | Normalizado + snapshot JSON + xml_stamped blob | |
| JSON blob principal | Tabla cfdis con columna JSON | |

**User's choice:** Normalizado

### Series y folios (concurrencia)

| Option | Description | Selected |
|--------|-------------|----------|
| Tabla invoice_series + SELECT FOR UPDATE | Transacción + lock pesimista | ✓ |
| Atomic UPDATE sin lock | RETURNING / LAST_INSERT_ID trick | |
| Asignar folio sólo al timbrar | Borradores sin folio | |

**User's choice:** Tabla invoice_series + SELECT FOR UPDATE

---

## Cálculos + UX

### Dónde se calculan los totales

| Option | Description | Selected |
|--------|-------------|----------|
| DTO calculator reusable | app/Actions/Calculations/, invocado por Livewire y Action | ✓ |
| Sólo en Action al guardar | Sin preview live | |
| Live Livewire + recalcular en Action | Código duplicado | |

**User's choice:** DTO calculator reusable

### Precisión decimal

| Option | Description | Selected |
|--------|-------------|----------|
| brick/math BigDecimal | API moderna, type-safe | ✓ |
| bcmath nativo | Sin dependencia nueva | |
| floats con round() | NO recomendado para CFDI | |

**User's choice:** brick/math BigDecimal

### Selección de CFDI relacionado (Egreso)

| Option | Description | Selected |
|--------|-------------|----------|
| Searchable select filtrado | Filtra por receptor + estado=Stamped | ✓ |
| Input manual de UUID | Más flexible, más error-prone | |
| Ambos | Searchable + override | |

**User's choice:** Searchable select filtrado

---

## Error Finkok 307

| Option | Description | Selected |
|--------|-------------|----------|
| Idempotency key + recovery del XML | Hash determinístico + stamped() recovery | ✓ |
| Retry con consulta previa | SAT query antes de timbrar | |
| Claude's discretion | | |

**User's choice:** Idempotency key + recovery del XML

---

## XML builder

| Option | Description | Selected |
|--------|-------------|----------|
| phpcfdi/cfdi | Consistente con phpcfdi/finkok ya instalado | ✓ |
| eclipxe/cfdiutils | Lo que menciona REQ-CFDI-10 (se sustituye) | |
| XML Writer nativo + Blade | Cero dependencia, mucho código | |

**User's choice:** phpcfdi/cfdi

---

## Estados del CFDI

| Option | Description | Selected |
|--------|-------------|----------|
| Enum nativo + Action guards | Consistente con CsdStatus | ✓ |
| spatie/laravel-model-states | State machine formal | |
| String column + scopes | Sin type safety | |

**User's choice:** Enum nativo + Action guards

---

## UI refresh post-timbrado

| Option | Description | Selected |
|--------|-------------|----------|
| Filament poll + Livewire notifications | 5s polling mientras haya Pending | ✓ |
| Laravel Echo + broadcasting | WebSockets en tiempo real | |
| Redirect a página de estado | Poll sobre un único CFDI | |

**User's choice:** Filament poll + Livewire notifications

---

## PacServiceInterface

### Shape

| Option | Description | Selected |
|--------|-------------|----------|
| Interface rica | stamp + cancel + queryStatus con DTOs | ✓ |
| Interface mínima | Sólo stamp, cancel en Phase 6 | |

**User's choice:** Interface rica

### Directorio

| Option | Description | Selected |
|--------|-------------|----------|
| app/Services/Pac/ | Contracts/ + Finkok/ + Data/ | ✓ |
| app/Contracts + app/Services | Plano | |

**User's choice:** app/Services/Pac/

---

## Claude's Discretion

- Esquema exacto de migraciones y nombres de columnas
- Shape interno de PacStampRequest/Result
- Retry policy del queue job
- Mapa de errores Finkok → excepciones de dominio
- Templates del formulario Filament (wizard/tabs/plano)

## Deferred Ideas

- Cancelación → Phase 6
- PDF + email + listado → Phase 5
- Complementos → Phases 7-9
- Broadcasting WebSockets → fuera de scope
- Circuit breaker PAC → fuera de scope
