# Análisis — ¿Reutilizar el modelo ETA para cambios de aceite o crear uno propio?

**Estado:** **implementado** como modelo separado (26/11/2026).
**Contexto:** el Motor A estima el tiempo de atención de **lavados**. El negocio
pidió evaluar si podía usarse el mismo modelo para **cambios de aceite**. La
investigación recomendó un modelo propio; ya está operativo.

---

## 1. Qué hace hoy el modelo de lavados

- Objetivo: `lavados.tiempo_atencion_minutos` (registro → pago).
- Features: `n_servicios`, `tipo_vehiculo`, `precio`, `hora_bloque`, `finde`,
  `cola`, `personal`, `nivel_suciedad`.
- Algoritmo: ridge con Cholesky, split temporal, fallback en escalera,
  telemetría en `ia_entrenamientos` (`modelo = 'eta'`).

## 2. En qué se diferencia un cambio de aceite

| Dimensión | Lavado | Cambio de aceite |
|---|---|---|
| Ítems del ticket | Servicios (`detalle_servicios`) | Productos (`cambio_productos`): aceite, filtros |
| Precio | Tarifa de tipo + servicios | Suma de líneas de producto |
| Duración típica | 50–100 min (cola incluida) | 50–80 min; más estable |
| Suciedad |Influye mucho |Influye poco; no se captura |
| Volumen demo | 2.761 / 300 días | 945 / 300 días |
| Puesto de trabajo | Bahía de lavado | Fosa/rampa de lubricentro |
| Personal | 1–2 lavadores | 1–2 mecánicos |
| Riesgo de mezclar | — | Sesga cola/personal/precio entre procesos |

El cambio tiene menos variabilidad y otros predictores. La suciedad, que fue la
variable más potente en lavados, **no aplica** (o aplica muy poco).

## 3. Opciones evaluadas

### A. Un solo modelo con variable `proceso`
Añadir `proceso = lavado|cambio` y entrenar con ambos.

- **Ventaja:** un solo artefacto, menos código.
- **Problema:** comparte coeficientes de cola, personal y precio entre procesos
  que no se comportan igual. El cambio es minoría (25 % de los tickets) y el
  modelo tendería a ajustar para lavados.
- **Mitigación posible:** interacciones `proceso × n_items`, `proceso × cola`.
  Aumenta features y complejidad, y con 3.700 filas el riesgo de sobreajuste
  sube.

### B. Modelo separado, infraestructura compartida
Un `TiempoCambioAceiteService` + `DatasetCambioAceite`, reutilizando
`RegresionLineal`, `Estadistica`, `MetricasModelo`, el patrón de fallback y
`SaludModeloService`.

- **Ventaja:** coeficientes propios, telemetría separada
  (`modelo = 'eta_cambio'`), explicable y fácil de mantener.
- **Coste:** un servicio y un dataset nuevos (~150–200 líneas), sin tocar el
  motor de lavados.
- **Features propuestas:** `n_productos`, `tipo_vehiculo`, `total`, `cola`,
  `personal`, `hora_bloque`, `finde`. Opcional: `incluye_filtro`,
  `tipo_aceite` si se captura.
- **Fallback:** base por tipo (p. ej. 45 min) → media histórica → modelo.

### C. Híbrido: un modelo con intercepto y pendientes por proceso
Equivale a B pero dentro de una sola clase. No aporta ventaja frente a B y
complica la lectura.

## 4. Evidencia del dataset actual (demo)

- 945 cambios confirmados en 300 días.
- Tiempo promedio: **69,9 min**; 1,79 productos por ticket.
- Lavados: 2.761; tiempo promedio 77,4 min.
- Distribuciones y medianas distintas → mezclar en un solo modelo no es neutral.

## 5. Recomendación

**Modelo separado (opción B)**, reutilizando el núcleo matemático y el patrón de
servicio, no la clase `TiempoEstimadoService` (que está acoplada a `lavados` y
`servicios`).

Razones:

1. **Constructo distinto:** productos vs. servicios; la suciedad no aplica.
2. **Volumen asimétrico:** 945 vs. 2.761; un modelo único priorizaría lavados.
3. **Operación distinta:** fosa/rampa y mecánicos, no bahía de lavado.
4. **Telemetría y deriva separadas:** se puede apagar/ajustar un proceso sin
   afectar al otro.
5. **Coste bajo:** se reutiliza el 80 % del código (álgebra, métricas, caché,
   fallback, salud), solo cambia el dataset y el servicio orquestador.

## 6. Qué haría falta para implementarlo (no ahora)

1. `DatasetCambioAceite::construir()` con las features propuestas.
2. `TiempoCambioAceiteService` con la misma escalera de fallback y caché.
3. `ia_entrenamientos` con `modelo = 'eta_cambio'` y `SaludModeloService`
   parametrizado por modelo.
4. Columna “Entrega est.” en la cola de cambios y tarjeta de salud propia.
5. Pruebas de propiedad equivalentes (no negatividad, monotonía en productos,
   rango contiene al punto, fallback).

## 7. Conclusión

No conviene reutilizar el modelo de lavados tal cual. Sí conviene reutilizar su
**infraestructura**. Un modelo separado para cambios es más preciso, más
explicable y más seguro operativamente; el esfuerzo es acotado porque el álgebra
y la telemetría ya están resueltas.

## 8. Implementación realizada

- `DatasetCambioAceite`: features `n_productos`, `total`, bloque horario, cola,
  personal y fin de semana (sin tipo de vehículo: el ticket de cambio no lo pide).
- `TiempoCambioAceiteService`: ridge, split temporal, baselines, bootstrap,
  fallback en escalera, caché y telemetría `modelo = 'eta_cambio'`.
- Migración `eta_estimado_minutos`, `eta_origen` y `eta_estimado_at` en
  `cambio_aceites`; el alta guarda la promesa y la confirmación el tiempo real.
- Columna “Entrega est.” en la cola de cambios.
- `SaludModeloService::cambioAceite()` y tarjeta propia en `/ia/pronostico`.
- `ia:entrenar` entrena los tres modelos (`eta`, `eta_cambio`, `demanda`).
- Seeder de cambios con promesa simulada (`eta_origen = demo`) y máximo
  2 trabajadores por ticket.

Resultado sobre la demo (última corrida con features de personal): 1 007
cambios, MAE de entrenamiento 4.48 min, MAE vivo 4.47 min (98 tickets),
estable y sin deriva.
