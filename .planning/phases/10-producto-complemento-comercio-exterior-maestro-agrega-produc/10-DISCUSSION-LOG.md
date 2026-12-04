# Phase 10: ProductoAduana - Discussion Log

> **Audit trail only.** Not consumed by downstream agents.

**Date:** 2026-04-15
**Phase:** 10-producto-complemento-comercio-exterior-maestro-agrega-produc
**Mode:** discuss (interactive)

## Gray Areas Presented

1. Opcionalidad y ciclo de vida **[selected]**
2. UI: integración en Filament **[selected]**
3. Marca/Modelo/SubModelo (texto vs catálogo) **[explored in round 2]**
4. conversion_factor y unidad aduana **[explored in round 2]**

## Q&A

### Opcionalidad y ciclo de vida

| Question | Answer |
|---|---|
| ¿ProductoAduana obligatorio o solo exportables? | Opcional — solo exportables (nullable 1:1) |
| ¿Cómo se crea el registro? | Lazy — toggle "Es exportable" en ProductoResource |
| ¿Qué pasa en soft-delete de Producto? | Cascada soft-delete (ProductoAduana también usa SoftDeletes) |

### UI: integración en Filament

| Question | Answer |
|---|---|
| ¿Dónde se capturan los datos? | Tab "Comercio Exterior" dentro de ProductoResource |
| ¿Cómo se ven los productos con aduana en el listado? | Badge/icono + filtro "Exportable" en tabla |
| ¿Qué campos incluir? | FraccionArancelaria, UnidadAduana + conversion_factor, Marca/Modelo/SubModelo, Notas (todos) |

### Round 2 — áreas adicionales

| Question | Answer |
|---|---|
| Marca/Modelo/SubModelo: ¿texto o catálogo? | Texto libre simple |
| conversion_factor: default y validación | Default 1.0, obligatorio si exportable, decimal(10,6) |
| UnidadAduana: ¿capturar siempre o auto-inferir? | Siempre capturar explícitamente |

## Corrections / Clarifications

Ninguna — el usuario aceptó las opciones recomendadas en todas las preguntas.

## Deferred Ideas Captured

- Catálogo dedicado Marca/Modelo (future phase si crece la base de exportables)
- Autosugerencia datalist Marca/Modelo
- Auto-inferir UnidadAduana (rechazado)
- Reportes de exportables
- Validación cruzada SAT fracción ↔ unidad aduana
