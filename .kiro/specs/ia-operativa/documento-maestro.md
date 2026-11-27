# Documento maestro — IA operativa para el carwash

**Proyecto:** Sistema de lavado (Laravel 12 / PHP 8.2)
**Módulo:** IA operativa — predicción de tiempo de atención y pronóstico de demanda
**Versión:** 1.0 (propuesta de implementación)
**Estado:** documento de diseño y justificación. Aún no implementado.
**Stack:** PHP 8.2 nativo + Laravel 12. Sin Python, sin dependencias nuevas, sin GPU.
(El chatbot Gemini existente es un módulo aparte y no interviene en este alcance.)

---

## Índice

0. [Cómo leer este documento](#0-cómo-leer-este-documento)
1. [Resumen ejecutivo](#1-resumen-ejecutivo)
2. [Contexto y problema de negocio](#2-contexto-y-problema-de-negocio)
3. [Alcance, límites y supuestos](#3-alcance-límites-y-supuestos)
4. [Arquitectura](#4-arquitectura)
5. [Datos: qué hay, qué falta y cómo se resuelve](#5-datos-qué-hay-qué-falta-y-cómo-se-resuelve)
6. [Motor A — Tiempo de atención (ETA)](#6-motor-a--tiempo-de-atención-eta)
7. [Motor B — Pronóstico de demanda](#7-motor-b--pronóstico-de-demanda)
8. [Valor para el negocio](#8-valor-para-el-negocio)
9. [Validez académica](#9-validez-académica)
10. [Cómo justificarlo](#10-cómo-justificarlo)
11. [Sostenibilidad y operación](#11-sostenibilidad-y-operación)
12. [Plan de implementación](#12-plan-de-implementación)
13. [Guion de demostración](#13-guion-de-demostración)
14. [Glosario](#14-glosario)
15. [Anexos](#15-anexos)

---

## 0. Cómo leer este documento

Tres lecturas posibles, según quién lo lea:

| Lector | Secciones | Qué obtiene |
|---|---|---|
| Dueño / gerente | 1, 2, 6.9, 7.7, 8, 11 | Qué gana, cuánto cuesta, qué decisiones cambia |
| Jurado / docente | 6, 7, 9, 10, 15 | Método, métricas, validez, límites, reproducibilidad |
| Desarrollador | 4, 5, 6.2–6.8, 7.2–7.6, 12 | Cómo se calcula, dónde vive, cómo se prueba |

Convención: las cifras marcadas como **ilustrativas** son hipótesis de trabajo con
supuestos explícitos; las marcadas como **objetivo** son criterios de aceptación que
deben verificarse con datos reales antes de afirmarse.

---

## 1. Resumen ejecutivo

### 1.1 La decisión

Se implementan **dos modelos de aprendizaje supervisado** dentro del ecosistema PHP
existente, sin añadir un runtime, un servicio ni una dependencia externa:

1. **Motor A — Tiempo de atención:** estima cuánto tardará una orden desde que se
   registra hasta que se entrega, a partir del tipo de vehículo, los servicios, la
   carga de la cola y el personal presente.
2. **Motor B — Pronóstico de demanda:** estima cuántas atenciones habrá cada día de
   la próxima semana, con banda de incertidumbre, para planificar personal.

Ambos se entrenan con los datos del propio negocio, muestran su error contra un
baseline y se degradan con elegancia cuando no hay datos suficientes.

### 1.2 Qué se obtiene, en una frase

| Antes | Después |
|---|---|
| "Tu auto estará en un rato" | "Estará listo a las 11:40 (±8 min)" |
| El sábado se descubre si falta personal | El jueves ya se sabe que el sábado se necesitan 3 lavadores |
| Decisiones por intuición | Decisiones con margen de error declarado |

### 1.3 Qué NO se implementa (y por qué)

| Descartado | Motivo |
|---|---|
| Deep learning / redes neuronales | Sin volumen de datos ni GPU; no superaría a un modelo lineal |
| Visión artificial (OCR de placas, daños) | Requiere modelos preentrenados y servicio aparte; fuera del stack PHP |
| LLM / chatbot conversacional | Ya existe un chatbot Gemini independiente (`App\Services\IA\ChatbotService`); este módulo no lo modifica ni depende de él |
| **Reposición inteligente de stock** | **Fuera de alcance por decisión del proyecto.** No se usa `movimientos_kardex` ni se generan sugerencias de compra |
| Optimización dinámica de precios | El negocio no tiene elasticidad de demanda medida; sería adivinar |
| Predicción por hora y por trabajador | El volumen actual no permite esa granularidad sin sobreajuste |
| Recomendador de servicios | Pertenece a otro motor del paquete; sinergia futura, no alcance de este documento |

### 1.4 Por qué PHP nativo y no Python

No es una preferencia de lenguaje: es una decisión de arquitectura.

- Los dos modelos son **álgebra pequeña y cerrada**: regresión ridge (p ≈ 12) y
  Holt-Winters semanal. Se implementan en ~250 líneas.
- El despliegue actual es **un contenedor** `php:8.2-apache` en Render con PostgreSQL
  y un solo proceso. Un servicio Python añadiría cold starts de 30–60 s en el plan
  bajo, un salto de red por request público y un segundo pipeline de despliegue.
- Los datos y las reglas de negocio (solo `estado = 'confirmado'`, caja abierta,
  zona horaria de Perú, normalización) viven en PHP. El modelo lee en el mismo
  perímetro; no se duplica lógica ni se abren credenciales.
- El costo marginal de **este módulo** es cero y funciona sin internet, incluida la
  demo (el chatbot Gemini existente es independiente y no interviene).
- La ventaja de `scikit-learn` es de comodidad, no de precisión: con ~2.000 filas, el
  límite es la calidad del dato, no la librería.

**Compromiso académico:** el mismo experimento se replica en un notebook de
validación (`docs/ia/validacion.ipynb`, a crear en la Fase 0) con
`scikit-learn`/`statsmodels` para el informe. Si ambos coinciden, eso demuestra que la
implementación es correcta. Python queda como laboratorio, no como dependencia de
producción.

---

## 2. Contexto y problema de negocio

### 2.1 El negocio

Carwash y estética automotriz en Perú. Opera con:

- **Servicios** (`servicios`): lavado, encerado, aspiración, detailing, etc., con
  precio y orden de publicación.
- **Tipos de vehículo** (`tipos_vehiculo`): auto, camioneta, SUV, moto… con precio.
- **Tres fuentes de ingreso**: lavados, ventas de productos y cambios de aceite.
- **Caja** obligatoria: sin caja abierta no se confirma ninguna operación.
- **Personal** que marca asistencia diaria y se asigna a cada orden.
- **Web pública** con servicios, productos, marcas y cotización.

### 2.2 Dolores reales (no inventados)

| Dolor | Cómo se manifiesta hoy | Costo |
|---|---|---|
| Promesa de tiempo imprecisa | "En un rato", "ya casi"; el cliente vuelve a preguntar | Insatisfacción, reseñas, menos recompra |
| Dotación por intuición | El sábado llega gente y falta un lavador; el martes sobran dos | Sueldos ociosos o esperas largas |
| Cliente que se va al ver la cola | No sabe cuánto esperará y abandona | Venta perdida en hora pico |
| Decisiones sin evidencia | No hay forma de discutir una decisión con datos | Se repiten errores, no se aprende |

Ninguno de estos problemas requiere inteligencia artificial “de película”. Requieren
**estimar con datos** y **declarar el error**.

### 2.3 Por qué este proyecto puede hacerlo

Porque el sistema ya captura lo necesario, aunque hoy no lo use:

- `lavados.atencion_inicio_at`, `atencion_fin_at`, `tiempo_atencion_minutos`
  (migración `2026_10_03_000001`).
- `detalle_servicios` (qué servicios lleva cada orden).
- `asistencias` (quién trabajó cada día).
- `pagos` y `cajas` (consistencia económica).

El sistema **ya mide**; lo que falta es **aprender de lo medido**.

---

## 3. Alcance, límites y supuestos

### 3.1 Dentro del alcance

| Entregable | Tipo | Visible para |
|---|---|---|
| Motor A + endpoint público de estimación | Backend + API | Cliente web |
| Tarjeta "Calcula tu tiempo" en `/nuestros-servicios` | UI pública | Cliente web |
| Columna "Entrega estimada" en la cola de lavados | UI admin | Operador |
| Motor B + pantalla `/ia/pronostico` | Backend + UI | Administrador |
| Tarjeta de pronóstico en el dashboard | UI admin | Administrador |
| Persistencia de métricas de entrenamiento | BD | Auditoría académica |
| Seeder de historia realista (solo local/testing) | Datos | Desarrollo |
| Pruebas unitarias, de integración y de propiedad | Calidad | Desarrollo |

### 3.2 Fuera del alcance

- **Reposición inteligente de stock.** Decisión explícita del proyecto: no se
  implementa predicción de consumo, punto de pedido ni sugerencias de compra. El
  módulo no lee `movimientos_kardex` ni modifica Compras/Inventario.
- Predicción individual por cliente (riesgo de privacidad y de datos insuficientes).
- Pronóstico por hora; se entrega por día y, como derivado, por bloque horario
  (mañana/tarde) usando la distribución histórica, no un modelo aparte.
- Recomendación de servicios, segmentación RFM y detección de anomalías: otros
  motores del paquete, con su propio documento.
- Integración con WhatsApp, correo o campañas.
- Aprendizaje en línea (online learning). El reentrenamiento es por lote.
- Modificar el chatbot Gemini existente (`App\Services\IA\ChatbotService`).

### 3.3 Supuestos

1. El negocio registra las órdenes al momento de la llegada (no después de lavar).
   Es lo que hace el flujo actual: `procesarConfirmacion` usa `created_at` como inicio.
2. Las órdenes que quedan abiertas más de un día son errores operativos, no
   atenciones reales; se recortan al percentil 99.
3. El catálogo de servicios y tipos de vehículo es estable en el horizonte de
   pronóstico (7 días).
4. La demanda tiene estacionalidad semanal (fin de semana distinto de martes).
5. El personal presente se conoce por `asistencias`, no por asignación a la orden
   (la asignación ocurre al confirmar, demasiado tarde para predecir).

### 3.4 Dependencias

- PHP 8.2 con extensiones estándar (las del `Dockerfile`: `bcmath`, `pdo_pgsql`).
- Laravel 12: `Cache`, `Config`, `Carbon`, `Validation`, `DB`.
- Chart.js (ya presente) solo para visualización.
- **Ninguna librería nueva de ML.** Ningún paquete Composer adicional.

---

## 4. Arquitectura

### 4.1 Vista de componentes

```
┌────────────────────────────── Web pública ──────────────────────────────┐
│  /nuestros-servicios                                                    │
│  └─ resources/js/ia/tiempo-estimado.js ──► GET /tiempo-estimado         │
└───────────────────────────────────┬─────────────────────────────────────┘
                                    │ (JSON, throttle, sin PII)
┌───────────────────────────────────▼─────────────────────────────────────┐
│                         Laravel (un solo runtime)                       │
│                                                                         │
│  IaController ──► TiempoEstimadoService ──► RegresionLineal              │
│        │                    │                     ▲                      │
│        │                    └── Cache 10 min ────┘                      │
│        │                                                                │
│        └────────► PronosticoDemandaService ──► SerieTemporal            │
│                              │                     ▲                    │
│                              └── Cache 30 min ────┘                     │
│                                                                         │
│  Fuentes: lavados · detalle_servicios · asistencias · cambio_aceites    │
│           DashboardService (serie de ingresos, reutilizado)             │
└───────────────────────────────────┬─────────────────────────────────────┘
                                    │
                        PostgreSQL (prod) / MySQL (local)
```

### 4.2 Flujo de una estimación pública

1. El visitante elige tipo de vehículo y servicios.
2. El JS hace `GET /tiempo-estimado?tipo_vehiculo=2&servicios[]=1&servicios[]=4`.
3. `IaController` valida: tipo existe, servicios existen y están activos, máximo 6.
4. `TiempoEstimadoService`:
   a. construye las features (incluida la cola abierta ahora mismo),
   b. obtiene el modelo (caché de 10 min o entrena),
   c. predice y calcula el intervalo,
   d. aplica el fallback si el modelo no es confiable.
5. Devuelve `{minutos, rango, origen, n_muestra}`.
6. El JS pinta "≈ 40 min" con el rango y la nota de origen.

### 4.3 Decisiones de diseño

| Decisión | Alternativa descartada | Motivo |
|---|---|---|
| Servicio Laravel con lógica pura | Microservicio Python | Un contenedor, cero latencia de red, cero cold start |
| Entrenar en la petición con caché | Modelo preentrenado en disco | Los datos cambian a diario; el costo es < 1 s |
| Coeficientes en BD + snapshot JSON | Solo en memoria | Evidencia académica y detección de deriva |
| Fallback en escalera | Error 503 | El negocio no puede quedarse sin calcular |
| Fecha operativa (`fecha`) para demanda | `created_at` | Es la misma que ya usa el dashboard; evita divergencias |
| `precio`, no `total`, en ETA | `total` | `total` incluye descuentos aplicados al pagar (fuga de datos) |

---

## 5. Datos: qué hay, qué falta y cómo se resuelve

### 5.1 Inventario de fuentes

| Fuente | Campos usados | Frecuencia | Calidad |
|---|---|---|---|
| `lavados` | `fecha`, `estado`, `precio`, `tipo_vehiculo_id`, `atencion_inicio_at`, `atencion_fin_at`, `tiempo_atencion_minutos` | Por orden | Alta si se confirma |
| `detalle_servicios` | `lavado_id`, `servicio_id` | Por orden | Alta |
| `servicios` | `precio`, `activo` | Catálogo | Alta |
| `asistencias` | `trabajador_id`, `fecha`, `hora_entrada` | Diaria | Alta |
| `cambio_aceites` | `fecha`, `estado`, `atencion_*` | Por orden | Media (se usa solo para demanda) |
| `pagos`, `cajas` | Consistencia | Por ticket | Alta |

### 5.2 Calidad actual (medición, no impresión)

Sondeo real sobre la BD de desarrollo (24/11/2026):

| Hecho | Valor | Implicancia |
|---|---|---|
| Lavados totales | 50 | Insuficiente |
| Lavados confirmados | **0** | No hay `y` para entrenar |
| Con `tiempo_atencion_minutos` | **0** | Modelo A imposible hoy |
| Ventas | 60, todas creadas en el mismo segundo | Sin serie temporal |
| Servicios por lavado | 1–5 | Bien para features |

**Conclusión:** el sistema está bien instrumentado, pero el entorno de demostración
no tiene historia. Sin resolver esto, cualquier métrica sería inventada.

### 5.3 Fase 0 — Historia realista (imprescindible)

`database/seeders/HistorialIaSeeder.php`, solo `local` y `testing`, determinista
(`LCG` local con semilla fija; no altera el RNG global del proceso), 9-12 meses:

1. **Clientes recurrentes** con distribución Pareto (20 % de clientes → 60 % de
   visitas).
2. **Estacionalidad semanal**: sábado ×1.8, domingo ×1.3, martes ×0.7.
3. **Curva horaria**: picos 10–13 h y 15–18 h.
4. **Combos de servicios** con asociación realista (lavado + encerado, lavado +
   aspiración), no aleatorios.
5. **Tiempos base por carrocería** (estándar operativo, no regla rígida):

   | Tipo | Base | Rango típico |
   |---|---:|---|
   | Moto Lineal | 15 | 10–20 |
   | Hatchback | 32 | 25–40 |
   | Sedan Compacto | 35 | 28–42 |
   | Crossover | 38 | 30–45 |
   | Sedan Medio | 40 | 32–48 |
   | Station Wagon | 42 | 34–50 |
   | Coupe Deportivo | 44 | 35–52 |
   | Sedan Ejecutivo | 46 | 36–55 |
   | SUV Compacta | 45 | 36–55 |
   | Convertible | 48 | 38–58 |
   | Pickup Simple | 50 | 40–60 |
   | SUV Mediana | 52 | 42–62 |
   | Minivan | 55 | 45–65 |
   | Pickup Doble Cabina | 58 | 46–70 |
   | SUV Grande | 60 | 48–72 |
   | Van Comercial | 65 | 52–80 |

   **Base de la investigación:** PROFECO reporta 10 min–2 h según servicio y
   tamaño; AutoRivet y CarsBibles ubican compactos en 10–20, sedanes en 15–30,
   SUV/camionetas en 30–60 y SUV grandes en 60–90; Brilloo mide ocupación de
   bahía (sedán 18, SUV 25, camioneta 32). Nuestros valores son del ciclo
   completo (registro → pago), por eso quedan por encima de la bahía.

6. **Duraciones generadas con coeficientes conocidos**:

   ```
   minutos = base_tipo + 5.5·n_servicios + 8.0·cola + 4.0·fin_de_semana
             + 1.2·(precio/50) + suciedad + ε,   ε ~ N(0, 5)
   truncado a [10, 180]
   ```

   `suciedad` es el nivel declarado en el ticket (limpio / normal / muy sucio).
   El generador le suma 0, +8 o +18–32 minutos según el nivel y **lo persiste en
   `lavados.nivel_suciedad`**, de modo que el modelo puede aprenderlo. La
   suciedad *real* puede diferir de la declarada; esa diferencia queda en el
   residuo. Por eso un hatchback muy sucio puede superar a un pickup limpio: la
   regla de tamaño se cumple en promedio, no en cada orden. El modelo recupera
   `β_servicios ≈ 5.5`, `β_cola ≈ 8.0` y los efectos de suciedad.
7. **Estados realistas**: 92 % confirmado, 5 % pendiente, 3 % anulado; pagos y caja
   coherentes para no romper el dashboard.

Comando único, documentado como demo:
`php artisan db:seed --class=HistorialIaSeeder`.
**Nunca** se incluye en `DatabaseSeeder` de producción.

### 5.4 Diccionario de variables (Motor A)

| Variable | Definición | Tipo | Se conoce al registrar |
|---|---|---|---|
| `y` | `tiempo_atencion_minutos` | entero ≥ 0 | No (objetivo) |
| `n_servicios` | `count(detalle_servicios)` | 0–6 | Sí |
| `tipo_vehiculo` | `tipo_vehiculo_id` (null → "otro") | categórica | Sí |
| `precio` | `lavados.precio` | decimal | Sí |
| `cola` | órdenes abiertas en el instante de inicio | entero | Sí |
| `personal` | `count(asistencias)` del día | entero | Sí |
| `hora_bloque` | 4 bloques: 7–10, 10–13, 13–16, 16–20 | categórica | Sí |
| `finde` | sábado o domingo | 0/1 | Sí |
| `nivel_suciedad` | declarado en el ticket: limpio / normal / muy sucio | categórica | Sí |

### 5.5 Reglas de negocio que el modelo debe respetar

1. Solo órdenes `estado = 'confirmado'` y con `tiempo_atencion_minutos > 0`.
2. Nunca usar `atencion_fin_at`, `tiempo_atencion_minutos` ni `total` como features.
3. Fechas en `America/Lima`; los cálculos usan `now()`/Carbon, nunca `date()` crudo.
4. La fecha operativa de demanda es `lavados.fecha` y `cambio_aceites.fecha`; si se
   cambia el criterio, se actualiza también `DashboardService` para no divergir.
5. Datos agregados para el público: sin DNI, placa, teléfono ni nombres.

---

## 6. Motor A — Tiempo de atención (ETA)

### 6.1 Qué se predice y qué significa

**Definición:** minutos entre el registro del ticket (`atencion_inicio_at`, que hoy
equivale a `created_at`) y la confirmación/pago (`atencion_fin_at`).

**Semántica honesta:** incluye la espera en cola y el cobro. No es “tiempo de
lavado”. Por eso la UI dice **“tiempo estimado de atención”** y no “duración del
servicio”. Es exactamente lo que el cliente necesita para decidir si espera o vuelve.

**Unidad de análisis:** una orden de lavado.

### 6.2 Representación (features)

Se construyen en `DatasetEta::construir()`. Matriz `X` con
intercepto, numéricas estandarizadas y categóricas con one-hot (se omite la primera
categoría para evitar colinealidad perfecta).

`cola` se calcula igual en entrenamiento y en producción:

- **Histórico:** barrido de intervalos (sweep line) sobre órdenes confirmadas.
  Para cada orden, contar cuántas estaban abiertas en su instante de inicio.
  Al ordenar eventos, procesar los cierres (`-1`) antes que las aperturas del mismo
  minuto.
- **Producción:** `count(lavados abiertos ahora)` con
  `estado IN ('pendiente','confirmado') AND atencion_fin_at IS NULL`.

Es la variable de mayor poder explicativo y la que diferencia este modelo de un
simple promedio.

El **nivel de suciedad** se declara al registrar el ticket (`limpio`, `normal`,
`muy sucio`) y entra como one-hot con referencia `limpio`. Es la única variable del
estado del vehículo que el sistema puede observar; su efecto se aprende de los
datos, no se fija a mano.

### 6.3 Modelo formal

Regresión lineal múltiple con regularización **ridge**:

```
y_i = β0 + Σ βj·x_ij + ε_i

β = (XᵀX + λI)⁻¹ Xᵀy      λ = 1.0,  X estandarizada,  β0 no penalizado
```

Se resuelve por **descomposición de Cholesky** de `XᵀX + λI` (simétrica definida
positiva): más estable numéricamente que Gauss-Jordan y O(p³/3). Con p ≤ 15 es
instantáneo.

**Por qué ridge:** `precio`, `n_servicios` y `tipo_vehiculo` están correlacionados por
diseño (camioneta cuesta más y suele llevar más servicios). La penalización estabiliza
los coeficientes sin sesgar la predicción.

**Por qué no un modelo más complejo:** con n en cientos y p ≈ 12, un modelo lineal
regularizado generaliza igual o mejor que un árbol y permite **leer los
coeficientes**. La interpretabilidad no es un adorno: es el argumento de venta y la
prueba de que el modelo aprendió algo con sentido.

### 6.4 Entrenamiento

- Universo: lavados confirmados, `tiempo_atencion_minutos` entre 1 y p99.
- Split **temporal**: 80 % más antiguo entrena, 20 % más reciente prueba. Nunca
  aleatorio: sería fuga de información.
- Estandarización calculada **solo con el train** y aplicada al test.
- Se guarda un snapshot en `ia_entrenamientos` (parámetros, n, métricas, hash).
- Se cachea 10 minutos (`Cache::remember('ia.eta.modelo')`).
- Comando opcional `php artisan ia:entrenar` para recalcular por la noche.

### 6.5 Interpretación de los coeficientes

Cada coeficiente se traduce a una frase operativa:

| Coeficiente | Lectura | Uso |
|---|---|---|
| `β_servicios = +5.8` | Cada servicio adicional suma ~6 min | Decidir si ofrecer combo |
| `β_cola = +8.1` | Cada orden en cola suma ~8 min | Justificar abrir otra línea |
| `β_suciedad_normal = +8` | Suciedad normal suma ~8 min frente a limpio | Cobrar/planificar el lavado |
| `β_suciedad_muy_sucia = +25` | Muy sucio suma ~25 min | Ajustar promesa y precio |
| `β_finde = +4.2` | Fin de semana suma ~4 min | Ajustar promesa del sábado |
| `β_personal = −3.0` | Un lavador más resta ~3 min (hasta saturación) | Demostrar el valor de dotar |

> Nota de la demo: en la historia sintética **no se inyectó efecto del personal** en
> la duración, así que su coeficiente se estima ≈ 0 (signo correcto, sin efecto). Con
> datos reales podrá medirse; no se debe afirmar lo que el dato no muestra.

Se reportan **intervalos de confianza al 95 %** aproximados:
`βj ± 1.96·se(βj)`, con `se` derivado de `σ²(XᵀX + λI)⁻¹`. Si un intervalo cruza
cero, se dice: “esta variable no muestra efecto con los datos actuales”.

Esto es lo que separa un modelo defendible de una caja negra: **se puede auditar**.

### 6.6 Evaluación

| Métrica | Fórmula | Lectura |
|---|---|---|
| MAE | `(1/n)Σ|y−ŷ|` | Error promedio en minutos (la principal) |
| RMSE | `√((1/n)Σ(y−ŷ)²)` | Penaliza errores grandes |
| R² ajustado | `1−(1−R²)(n−1)/(n−p−1)` | Varianza explicada, corregida por predictors |
| MAPE | `(100/n)Σ|y−ŷ|/y` | Error relativo, para comunicar |

**Baselines obligatorios:**

1. Media global de minutos.
2. Media por tipo de vehículo.

**Mejora:** `1 − MAE_modelo / MAE_baseline`. Objetivo: ≥ 30 %.
Se reporta con **intervalo bootstrap** (1.000 remuestreos, semilla fija) para no
afirmar una mejora que podría ser azar.

### 6.7 Fallback en escalera

| Condición | Estrategia | Origen reportado |
|---|---|---|
| n ≥ 200 y R²_adj > 0.10 | Modelo completo | `modelo` |
| 40 ≤ n < 200 | Modelo, con IC amplios | `modelo (muestra limitada)` |
| Modelo no supera al baseline en test | Baseline (media por tipo) | `media histórica` |
| 15 ≤ n < 40 | Media por tipo + 6 min/servicio | `media histórica` |
| n < 15 | Tabla base en `config/ia.php` | `estimación base` |

La UI **siempre** expone el origen. Nunca se presenta una tabla estática como si
fuera una predicción aprendida: eso sería deshonesto y frágil ante preguntas.

### 6.8 Contrato de API

```
GET /tiempo-estimado?tipo_vehiculo=2&servicios[]=1&servicios[]=4
```

Validación: `tipo_vehiculo` existe; `servicios` array de 0–6 ids existentes y
activos; sin duplicados. `throttle:30,1` por IP. Sin autenticación, sin PII.

```json
200 OK
{
  "minutos_estimados": 40,
  "rango": [33, 47],
  "origen": "modelo",
  "n_muestra": 812,
  "actualizado_at": "2026-11-24T20:15:00-05:00"
}
```

```json
422 Unprocessable Entity
{ "message": "El servicio seleccionado no está disponible.", "errors": { ... } }
```

Errores siempre degradados: si el modelo falla, responde 200 con `origen:
"estimación base"`. Un 500 en la web pública es peor que una estimación conservadora.

### 6.9 Representación en la interfaz

**Público — tarjeta en `/nuestros-servicios`**

```
┌─────────────────────────────────────────────┐
│  ¿Cuánto tardará tu lavado?                 │
│                                             │
│  Vehículo   [ Camioneta        ▾ ]          │
│  Servicios  [x] Lavado basic    [ ] Encerado│
│             [x] Aspiración      [ ] Motor   │
│                                             │
│              [ Calcular ]                   │
│                                             │
│         ≈ 40 min                            │
│         Entre 33 y 47 min                   │
│   Estimado con 812 atenciones históricas.   │
└─────────────────────────────────────────────┘
```

Reglas de presentación:

- Redondear a múltiplos de 5: la falsa precisión (“38,4 min”) resta credibilidad.
- Mostrar rango, no solo el punto.
- `aria-live="polite"` en el resultado; funciona con teclado; contraste según
  `guia-modo-oscuro.md`.
- Estados: cargando (skeleton), error (mensaje + reintento), sin datos (estimación
  base, sin alarmar).

**Admin — cola de lavados (`lavados.index`)**

Nueva columna “Entrega est.” solo para órdenes pendientes:

| # | Cliente | Vehículo | Servicios | Estado | Entrega est. |
|---|---|---|---|---|---|
| 12 | Ana R. | ABC-123 | 3 | Pendiente | **11:40** (±8 min) |

Se calcula en lote en el controlador (una pasada por página de 10), nunca dentro del
`@foreach` de la vista.

### 6.10 Casos de uso

| Actor | Situación | Uso |
|---|---|---|
| Cliente web | Quiere saber si le da tiempo | Calculadora antes de venir |
| Operador | Registra una orden | Ve la hora estimada y la comunica |
| Cajero | Cliente pregunta “¿ya está?” | Consulta la cola con hora estimada |
| Dueño | Decide abrir una segunda línea | Lee el peso de `cola` en el modelo |

### 6.11 Límites

- No distingue calidad del trabajo ni experiencia del lavador individual (no hay
  datos suficientes y sería injusto evaluar personas con esto).
- Si el cuello de botella es la caja y no el lavado, el modelo lo absorbe en la
  predicción pero no puede señalar la causa.
- No extrapola a vehículos o servicios nuevos sin historia: caen en el fallback.
- Con menos de 200 órdenes, los intervalos son anchos; se debe decir.
- No reemplaza la comunicación humana: es una promesa con margen, no un compromiso
  contractual.

### 6.12 Motor A2 — Cambios de aceite (modelo propio)

El cambio de aceite no reutiliza el modelo de lavados: su ticket pide **productos**
(aceite, filtros), no servicios, y su distribución de duración es distinta. Se
implementó un modelo separado con el mismo núcleo matemático:

- Features: `n_productos`, `total`, bloque horario, `cola`, `personal`, `finde`.
  Sin tipo de vehículo (el formulario de cambio no lo captura).
- Config `ia.cambio`, telemetría `modelo = 'eta_cambio'`, caché y fallback propios.
- La promesa se guarda en `cambio_aceites.eta_estimado_*` al registrar y se compara
  al confirmar. `SaludModeloService::cambioAceite()` alimenta una tarjeta propia.
- Resultado demo: 1 007 cambios, MAE de entrenamiento 4.51 min, MAE vivo 4.47 min
  (98 tickets), estable.

---

## 7. Motor B — Pronóstico de demanda

### 7.1 Qué se predice y qué significa

**Definición:** número de atenciones por día calendario de Perú, en los próximos
7 días, con banda de incertidumbre.

**Universo:** lavados confirmados + cambios de aceite confirmados. Se excluye el día
en curso (incompleto).

**Semántica:** no es una promesa de ventas; es una estimación de **carga operativa**
para decidir personal. Se comunica como "se esperan 38 atenciones (34–41)",
nunca como “venderás S/ 1.330”.

### 7.2 Preparación de la serie

1. Agregar por fecha operativa y rellenar con **0** los días sin registros.
2. Excluir el día actual y los valores > p99.
3. Marcar feriados peruanos relevantes (28–29 jul, 25 dic, 1 may, Semana Santa) como
   variable binaria; sin esto se aprende una caída falsa de tendencia.
4. Tratar cierres largos como faltantes, no como ceros.
5. Mínimo técnico: **6 semanas**; recomendado: **12–26 semanas**.

### 7.3 Modelo formal

**Holt-Winters aditivo con tendencia amortiguada**, estacionalidad semanal `m = 7`:

```
l_t = α (y_t − s_{t−m}) + (1−α)(l_{t−1} + φ·b_{t−1})
b_t = β (l_t − l_{t−1}) + (1−β)·φ·b_{t−1}
s_t = γ (y_t − l_{t−1} − φ·b_{t−1}) + (1−γ)·s_{t−m}

ŷ_{t+h} = l_t + (φ + φ² + … + φ^h)·b_t + s_{t+h−m}
```

Inicialización:

```
l_0 = media(y_1..y_7)
b_0 = (media(y_8..y_14) − media(y_1..y_7)) / 7
s_i = y_i − l_0            para i = 1..7
```

Búsqueda en rejilla: `α, β, γ ∈ {0.10 … 0.90}` (paso 0.10) y
`φ ∈ {0.80, 0.85, 0.90, 0.95, 1.00}`, minimizando SSE en el train. Son 3.645
combinaciones sobre ≤ 400 puntos: por debajo de 0.3 s en PHP. Se persiste la mejor
tupla; en empate gana el menor φ.

**Intervalo:** `ŷ ± z·σ_residual`, con `z = 1.28` (80 %) y `z = 1.96` (95 %). Se
documenta que el intervalo asume residuos aproximadamente normales; es una
aproximación honesta, no una garantía.

**Por qué no ARIMA/Prophet/LSTM:** con 6–12 meses de datos diarios, el suavizado
estacional es más robusto, corre sin dependencias, se explica en una pizarra y no
sobreajusta. Un modelo más complejo exigiría más historia y un runtime distinto.

### 7.4 Evaluación con backtest

Validación de **origen rodante** en las últimas 2–4 semanas:

1. Entrenar con todo hasta `t`.
2. Predecir `t+1 … t+7`.
3. Avanzar un día y repetir.
4. Agregar errores.

**Comparaciones obligatorias:**

| Baseline | Definición |
|---|---|
| Naive estacional | `ŷ_t = y_{t−7}` |
| Media móvil 7 | `ŷ_t = media(y_{t−7..t−1})` |
| Media global | `ŷ_t = media(train)` |

**Métricas:** MAE, RMSE, MAPE (excluyendo días con `y = 0`).
**Criterio de aceptación:** MAPE ≤ 20 % y mejor que el naive estacional; si no se
cumple, se usa el naive y se declara.

### 7.5 De pronóstico a decisión

La pantalla traduce el número a una acción:

```
SÁBADO 29/11
  Atenciones previstas   38   (rango 34–41)
  Pico                  10:00–14:00 (≈ 55 % del día)
  Personal sugerido      3 lavadores
  Refuerzo               1 apoyo 10:00–14:00
```

Fórmulas:

```
lavadores_turno = ceil(atenciones_turno × duración_media / (minutos_turno × 0.75))
```

- `duración_media` proviene del Motor A (los motores se alimentan entre sí).
- `0.75` es la utilización realista (traslados, cobros, pausas). Es un parámetro
  visible en `config/ia.php`, no un número mágico.
- El aprovisionamiento de insumos queda **fuera de este alcance** (ver 3.2).

### 7.6 Representación en la interfaz (admin)

**Tarjeta en el dashboard**

```
┌──────────────────────────────────────────────┐
│  Pronóstico 7 días            Precisión 86 % │
│  ▁▂▄▅▇▆▅  (histórico)  ┄┄┄┄ (pronóstico)     │
│  Mañana: 31 atenciones (27–35)               │
│  Sábado: 38 atenciones (34–41) → 3 lavadores │
│                              [Ver detalle →] │
└──────────────────────────────────────────────┘
```

**Pantalla `/ia/pronostico`** (permiso `ver-ia`)

- Gráfico: histórico sólido, pronóstico punteado, banda sombreada.
- Tabla: fecha, día, previsto, rango, personal sugerido.
- Bloque “Cómo se calcula”: α, β, γ, φ, n de días, MAPE del backtest, baseline.
- Botón “Reentrenar” (acción explícita, con confirmación SweetAlert2).

### 7.7 Casos de uso

| Actor | Situación | Uso |
|---|---|---|
| Dueño | Arma el horario del fin de semana | Personal sugerido por día |
| Administrador | Arma el horario del fin de semana | Personal sugerido por día |
| Cajero | Prepara caja chica | Carga esperada por bloque horario |
| Jurado | Verifica el método | Backtest, parámetros y baseline visibles |

### 7.8 Límites

- Horizonte útil: 7 días. Más allá, la incertidumbre crece y el modelo no lo oculta.
- No incorpora promociones, clima ni eventos locales (no hay datos).
- Un local nuevo con < 6 semanas no tiene pronóstico estacional: se usa media móvil.
- La banda asume error simétrico; en picos puede quedarse corta. Se comunica el rango,
  no una falsa exactitud.

---

## 8. Valor para el negocio

### 8.1 Mapa de valor

| Motor | Decisión que mejora | Mecanismo | Indicador |
|---|---|---|---|
| A (ETA) | Qué prometer al cliente | Menos incertidumbre, menos “¿ya está?” | % de entregas dentro del rango prometido |
| A (ETA) | Cuándo abrir otra línea | Peso de la cola en el tiempo | Espera media en pico |
| B (demanda) | Cuántos lavadores programar | Dotación ajustada al día | Horas-hombre ociosas / faltantes |
| Ambos | Discutir con datos | Evidencia reproducible | Decisiones documentadas |

**Nota de alcance:** la reposición de stock queda fuera (ver 3.2), por lo que no se
promete ningún beneficio asociado a quiebres de inventario.

### 8.2 Cómo se cuantifica (fórmulas, no promesas)

```
Ahorro por dotación   = días_evitados × costo_lavador_día
Costo de espera       = espera_media_pico × atenciones_pico × valor_hora_cliente (estimado)
Mejora de recompra    = tickets_mes × Δtasa_recompra × ticket_promedio × margen
```

Cada una se mide **antes y después** (4 semanas de línea base, 4 semanas con modelo),
no se afirma de memoria.

### 8.3 Escenario base (ilustrativo, con supuestos explícitos)

Supuestos: 30 atenciones/día, ticket promedio S/ 35, 4 lavadores, costo lavador-día
S/ 55, margen bruto 30 %.

| Efecto | Supuesto conservador | Valor mensual |
|---|---|---|
| Evitar 2 días sobre-dotados | S/ 55 × 2 | S/ 110 |
| +2 % de recompra por mejor promesa | 900 tickets × 2 % × S/ 35 × 30 % | S/ 189 |
| **Total** | | **≈ S/ 299/mes** |

**Esto es una hipótesis, no una medición.** El documento define cómo verificarla en
8.4. Aun en el escenario pesimista (un tercio), el módulo se paga solo: su costo
marginal es cero y el desarrollo es acotado.

### 8.4 Validación en la realidad (diseño pre/post)

1. **Semanas 1–4 (línea base):** registrar atenciones/día, espera en pico, entregas
   fuera de promesa y horas-hombre.
2. **Semanas 5–8 (con modelo):** usar las recomendaciones y registrar lo mismo.
3. Comparar medianas y dispersión; reportar el cambio con su incertidumbre.
4. Si no hay mejora, se documenta y se ajusta. Un módulo que no mejora se apaga; eso
   también es ingeniería.

### 8.5 Costos

| Concepto | Costo |
|---|---|
| Licencias / APIs | S/ 0 |
| Infraestructura adicional | S/ 0 (mismo contenedor) |
| Consumo de CPU | < 1 s por entrenamiento, cacheado |
| Mantenimiento | ~2 h/mes (revisar métricas) |
| Formación | 1 sesión de 30 min |

---

## 9. Validez académica

### 9.1 Enfoque metodológico: CRISP-DM

| Fase | Artefacto en este proyecto |
|---|---|
| Comprensión del negocio | Secciones 2 y 8 |
| Comprensión de los datos | 5.1–5.2 (sondeo real) |
| Preparación | 5.3–5.4, seeder determinista |
| Modelado | 6.3 y 7.3 |
| Evaluación | 6.6 y 7.4 (backtest, baselines, IC) |
| Despliegue | 4, 6.8–6.9, 7.6 |
| Monitoreo | 11.2–11.3 |

### 9.2 Pregunta de investigación e hipótesis

**Pregunta:** ¿es posible mejorar la estimación del tiempo de atención y la
planificación de la demanda en un carwash usando aprendizaje supervisado clásico
sobre datos operativos, sin infraestructura especializada?

| Hipótesis | Prueba | Criterio |
|---|---|---|
| H1: el modelo de ETA reduce el error frente a la media | MAE test vs. baseline | Mejora ≥ 30 % con IC bootstrap > 0 |
| H2: el pronóstico supera al naive estacional | MAPE backtest | Mejora ≥ 20 % |
| H3: los coeficientes son interpretables y coherentes | Signo y magnitud vs. dominio | `cola` y `servicios` positivos; `personal` negativo |
| H4: el sistema es operable sin infraestructura extra | Prueba de despliegue | Un contenedor, sin servicios externos |

### 9.3 Diseño de evaluación

- **Predictivo:** split temporal 80/20 + backtest de origen rodante.
- **Comparativo:** baselines obligatorios; nunca se reporta una métrica sin contraste.
- **Inferencial:** intervalos bootstrap para la diferencia de MAE/MAPE.
- **Cualitativo:** entrevista breve al dueño/operador sobre utilidad percibida
  (3 preguntas, escala 1–5), para triangular.

### 9.4 Cómo se leen las métricas (y cómo no)

| Métrica | Se lee así | NO se lee así |
|---|---|---|
| MAE = 7 min | “En promedio me equivoco 7 minutos” | “Acierto siempre” |
| MAPE = 15 % | “Error relativo típico del 15 %” | “15 % de los días falla” |
| R² = 0.42 | “Explica el 42 % de la variación” | “Acierta el 42 %” |
| IC 95 % | “Rango plausible del parámetro” | “Probabilidad de que sea cierto” |

Esta sección existe porque el error más común en trabajos académicos es presentar R²
como porcentaje de acierto.

### 9.5 Reproducibilidad

- Seeder determinista (RNG local con semilla fija) → mismos datos en cada corrida.
- Semilla fija en el bootstrap.
- Parámetros del modelo persistidos en `ia_entrenamientos` con hash.
- Pruebas que verifican que el modelo recupera coeficientes conocidos.
- Comando único para regenerar todo el entorno de demostración.
- Notebook de validación en Python **solo para el informe**, no en producción.

### 9.6 Amenazas a la validez

| Tipo | Amenaza | Mitigación |
|---|---|---|
| Interna | Fuga de datos (usar el resultado como feature) | Lista explícita de features prohibidas + test |
| Interna | Split aleatorio infla métricas | Split temporal obligatorio |
| Constructo | `tiempo_atencion_minutos` incluye cobro, no solo lavado | Se nombra y documenta |
| Externa | Un solo negocio, datos sintéticos en demo | Se declara; se replica el método con datos reales al operar |
| Estadística | Muestra pequeña, IC anchos | Umbrales mínimos y fallback |
| Deriva | Cambios de precio, personal o temporada | Monitoreo mensual y reentrenamiento |

### 9.7 Ética y privacidad

- El endpoint público devuelve **agregados**, nunca datos de personas.
- No se envía PII a terceros: este módulo no tiene terceros (el chatbot Gemini es
  independiente y no recibe datos de este módulo).
- Las predicciones no deciden sobre clientes (no se rechaza, no se tarifa distinto).
- El modelo no evalúa el desempeño individual de trabajadores; sería injusto y
  estadísticamente inválido con estos volúmenes.
- Los datos de demostración son sintéticos y se identifican como tales.

### 9.8 Contribución

1. Un pipeline de ML **completo y medido** dentro de un stack PHP-only, reutilizable
   por PyMEs sin equipo de datos.
2. Un patrón de **degradación elegante** (modelo → media → tabla) que evita promesas
   falsas.
3. Evidencia de que la interpretabilidad y el baseline importan más que la
   sofisticación del algoritmo en negocios pequeños.
4. Un conjunto de pruebas que garantizan que el modelo no use información futura.

---

## 10. Cómo justificarlo

### 10.1 Argumento de 30 segundos

> “El sistema ya registra cuándo entra y cuándo sale cada auto y cuánta gente trabaja
> cada día. Con esos datos entrenamos dos modelos que caben en el mismo servidor:
> uno dice cuánto va a tardar el próximo lavado, con margen de error; el otro dice
> cuánta gente vas a necesitar el sábado. No usamos servicios externos, no pagamos
> licencias y el sistema sigue funcionando si el modelo no tiene datos: en ese caso
> avisa que está estimando con promedios.”

### 10.2 Para el dueño (negocio)

- “Vas a dejar de decir ‘en un rato’ y empezar a decir ‘a las 11:40’.”
- “El jueves vas a saber si el sábado necesitas 2 o 3 lavadores.”
- "El jueves vas a saber si el sábado necesitas 2 o 3 lavadores."
- “No cuesta más: corre en el mismo servidor.”

### 10.3 Para el jurado (académico)

- Problema real, datos reales, métrica contra baseline.
- Split temporal, backtest, intervalos de confianza y bootstrap.
- Modelo interpretable con coeficientes y significancia.
- Límites declarados y amenazas a la validez identificadas.
- Reproducibilidad total (seeder determinista, semillas fijas, tests).
- Justificación técnica de no usar Python, con criterios verificables.

### 10.4 Para el técnico

- Sin nuevas dependencias; ~250 líneas de álgebra + servicios Laravel.
- Cholesky sobre matriz SPD; grid search acotado; caché.
- Contratos de API, validación, throttle, fallback, tests.
- Cero acoplamiento con proveedores; cero secretos nuevos.

### 10.5 Objeciones y respuestas

| Objeción | Respuesta |
|---|---|
| “Eso no es IA, es un promedio” | Es regresión entrenada con datos y validada contra un baseline. El promedio **es** el baseline que superamos; si no lo supera, lo decimos. |
| “¿Por qué no Python?” | Porque el despliegue es un contenedor, los modelos son pequeños y el costo/riesgo de un segundo servicio supera el beneficio. Sección 1.4. |
| “¿Cómo sé que acierta?” | Backtest con datos no vistos, MAE/MAPE y comparación con naive. Se muestra en pantalla. |
| “¿Y si no hay datos?” | Fallback en escalera con origen visible. Nunca una cifra inventada. |
| “Esto lo hace Excel” | Excel no sirve la web pública, no respeta permisos ni auditoría, no se reentrena solo ni se prueba con PHPUnit. |
| “Vas a prometer una hora y fallar” | Se muestra un rango y se mide el cumplimiento; el objetivo es ≥ 80 % dentro del rango, no el 100 %. |
| “¿No es caro?” | S/ 0 marginal; mismo servidor, sin APIs, sin licencias. |
| “¿Y la privacidad?” | El endpoint público solo recibe tipo de vehículo y servicios; no hay PII ni terceros. |

---

## 11. Sostenibilidad y operación

### 11.1 Costo marginal

Cero. Sin servicios, sin tokens, sin almacenamiento extra relevante. El único costo es
el tiempo de cómputo, cacheado.

### 11.2 Reentrenamiento

- **Automático:** al expirar la caché (10 min ETA / 30 min pronóstico) se reentrena
  con los datos disponibles.
- **Programado:** `php artisan ia:entrenar` a las 03:00 (`routes/console.php`). En el
  VPS se ejecuta con `schedule:run` por cron; en local es opcional porque el modelo
  también entrena al expirar la caché.
- **Manual:** botón “Reentrenar” en el panel, con confirmación.
- **Interruptor:** `IA_ACTIVO=false` apaga el módulo sin tocar código; la web responde
  con la tabla base y el panel muestra el aviso.

### 11.3 Monitoreo y deriva

| Señal | Umbral | Acción |
|---|---|---|
| MAE en vivo > 1.2 × MAE de entrenamiento | 20 % | Revisar datos; reentrenar |
| MAPE del backtest > 25 % | — | Volver al naive y avisar |
| n de muestras se duplica | — | Reentrenar y revisar coeficientes |
| Coeficiente cambia de signo | — | Investigar cambio operativo (precio, personal) |

Todo queda en `ia_entrenamientos`, que es a la vez tablero y evidencia académica.

**MAE vivo (implementado):** `SaludModeloService` compara la promesa guardada al
registrar (`eta_estimado_minutos`) con el tiempo real de cierre
(`tiempo_atencion_minutos`) de los últimos 30 días. La pantalla `/ia/pronostico`
muestra “Salud del modelo” con MAE vivo, tickets medidos y MAE de entrenamiento.
Si `MAE_vivo > 1.2 × MAE_entrenamiento` y hay al menos 20 tickets, marca
**Deriva detectada**; con menos tickets, **Provisional**; si no, **Estable**.

> En la historia de demostración la promesa se genera como valor esperado y se
> marca `eta_origen = demo`. La tarjeta lo advierte; no debe presentarse como
> métrica real hasta operar con tickets propios.

### 11.4 Degradación elegante

1. Si el modelo no está disponible → media histórica.
2. Si no hay media → tabla base.
3. Si todo falla → mensaje honesto, sin bloquear el flujo de lavado.
4. La web pública nunca devuelve 500 por culpa del modelo.

### 11.5 Mantenimiento anual

- Revisar la tabla de feriados.
- Revisar los umbrales de fallback con el volumen actual.
- Confirmar que el split temporal sigue siendo el último 20 %.
- Actualizar el notebook de validación si cambia el modelo.

---

## 12. Plan de implementación

### 12.1 Fases y entregables

| Fase | Entregable | Criterio de aceptación | Esfuerzo |
|---|---|---|---|
| 0 | `HistorialIaSeeder` | Genera ≥ 9 meses, determinista, métricas del modelo recuperan coeficientes (±20 %) | 0.5 d |
| A1 | `RegresionLineal` + tests | Matriz conocida → solución exacta; MAE < baseline en datos sintéticos | 0.5 d |
| A2 | `TiempoEstimadoService` + fallback | Nunca lanza excepción; origen correcto en los 4 casos | 0.5 d |
| A3 | Endpoint público + tarjeta | 200 con datos, 422 inválidos, 429 por throttle, sin PII | 0.5 d |
| A4 | Columna en cola admin | Cálculo en lote; sin N+1; paginación intacta | 0.25 d |
| B1 | `SerieTemporal` + backtest | Holt-Winters reproduce una serie sintética conocida | 0.5 d |
| B2 | `PronosticoDemandaService` | MAPE ≤ 20 % en sintético; serie vacía no rompe | 0.5 d |
| B3 | Pantalla `/ia/pronostico` + dashboard | 200 con permiso, 403 sin él; gráfico y tabla coherentes | 0.5 d |
| C | Permiso, métricas, pulido, guion | `ver-ia` en seeder; auditoría; demo cronometrada | 0.5 d |

Total: **4–5 días** de desarrollo efectivo.

### 12.2 Archivos

```
app/Services/IA/                  # namespace EXISTENTE (chatbot). No crear Services/Ia
  Estadistica.php              # media, desviación, percentil, correlación
  Matriz.php                   # Cholesky, multiplicación, estandarización
  RegresionLineal.php          # ridge, predicción, métricas, IC
  SerieTemporal.php            # Holt-Winters, grid search, backtest
  TiempoEstimadoService.php    # features, fallback, caché
  PronosticoDemandaService.php # serie, pronóstico, personal sugerido
  Dto/EstimacionTiempo.php
  Dto/PronosticoDia.php

app/Http/Controllers/IaController.php
app/Console/Commands/EntrenarIaCommand.php
config/ia.php
database/migrations/xxxx_create_ia_entrenamientos_table.php
database/seeders/HistorialIaSeeder.php

resources/views/ia/pronostico.blade.php
resources/views/publica/partials/calculadora-tiempo.blade.php
resources/js/ia/tiempo-estimado.js
resources/js/ia/pronostico.js

tests/Unit/Ia/RegresionLinealTest.php
tests/Unit/Ia/SerieTemporalTest.php
tests/Feature/IaTiempoEstimadoTest.php
tests/Feature/IaPronosticoTest.php
tests/Feature/Ia*PropertyTest.php
```

> **Nota de namespace:** el proyecto ya tiene `App\Services\IA\ChatbotService`. En
> Windows/macOS `IA` y `Ia` apuntan a la misma carpeta, pero en Linux (Render) son
> rutas distintas y PSR-4 falla. Todo el módulo nuevo usa `App\Services\IA`.

### 12.3 Criterios de aceptación (formato verificable)

- **Dado** un entorno sin datos, **cuando** se llama al endpoint, **entonces**
  responde 200 con `origen = "estimación base"` y no registra error.
- **Dado** un modelo entrenado, **cuando** se agrega un servicio, **entonces** la
  estimación no disminuye.
- **Dado** un usuario sin `ver-ia`, **cuando** entra a `/ia/pronostico`, **entonces**
  recibe 403.
- **Dado** el seeder determinista, **cuando** se corre dos veces, **entonces** las
  métricas son idénticas.
- **Dado** un conjunto de validación, **cuando** se evalúa, **entonces** el MAE del
  modelo es menor que el baseline y el IC bootstrap no cruza cero.

### 12.4 Pruebas

| Tipo | Qué cubre |
|---|---|
| Unitaria | Álgebra (Cholesky, ridge), métricas, Holt-Winters con serie conocida |
| Integración | Endpoints, validación, throttle, permisos, BD vacía |
| Propiedad | No negatividad, monotonía, rango contiene al punto, reproducibilidad |
| Regresión | El seeder produce métricas dentro de tolerancia |
| Anti-fuga | El set de features no contiene `tiempo_atencion_minutos`, `atencion_fin_at` ni `total` |

### 12.5 Riesgos

| Riesgo | Prob. | Impacto | Mitigación |
|---|---|---|---|
| Datos insuficientes | Alta | Alto | Fase 0 + fallback + mensaje claro |
| Sobreajuste | Media | Medio | Ridge, split temporal, baseline |
| Promesa incumplida en público | Media | Alto | Rango, redondeo, “estimado”, medición de cumplimiento |
| Coste de cómputo | Baja | Bajo | Caché, grid acotado |
| Deriva del modelo | Media | Medio | Monitoreo mensual |
| Complejidad percibida | Media | Medio | Bloque “Cómo se calcula” y coeficientes legibles |

---

## 13. Guion de demostración (6 minutos)

| # | Acción | Qué se ve | Qué se dice |
|---|---|---|---|
| 1 | Abrir `/ia/pronostico` | Gráfico histórico + pronóstico con banda | “El sistema ya sabía el sábado desde el jueves” |
| 2 | Abrir “Cómo se calcula” | α, β, γ, φ, n, MAPE, baseline | “No es una caja negra: estos son los parámetros” |
| 3 | Ir a la web pública y calcular | “≈ 40 min (33–47)” | “Esto es lo que ve el cliente” |
| 4 | Volver a la cola de lavados | “Entrega est. 11:40” | “El operador ya no improvisa” |
| 5 | Confirmar una orden | El tiempo real queda registrado | “Cada confirmación mejora el modelo” |
| 6 | Mostrar tabla de coeficientes | +5.8 por servicio, +8.1 por cola | “Aprendió lo que el negocio ya sabía, y lo cuantificó” |

---

## 14. Glosario

| Término | Definición |
|---|---|
| **Feature** | Variable de entrada del modelo |
| **Baseline** | Referencia simple contra la que se compara el modelo |
| **MAE** | Error absoluto medio, en la unidad del objetivo (minutos) |
| **RMSE** | Raíz del error cuadrático medio; castiga errores grandes |
| **MAPE** | Error porcentual absoluto medio |
| **R² ajustado** | Proporción de varianza explicada, penalizada por nº de variables |
| **Ridge** | Regresión lineal con penalización L2 |
| **Holt-Winters** | Suavizado exponencial con nivel, tendencia y estacionalidad |
| **Split temporal** | Entrenar con el pasado y evaluar con el futuro |
| **Backtest** | Evaluación simulación hacia adelante sobre datos históricos |
| **Fuga de datos** | Usar información no disponible al momento de predecir |
| **Deriva** | Degradación del modelo porque el mundo cambió |
| **Fallback** | Estrategia de respaldo cuando el modelo no es confiable |

---

## 15. Anexos

### A. Fórmulas

```
Ridge:            β = (XᵀX + λI)⁻¹ Xᵀy
Error estándar:   se(βj) ≈ √(σ² · [(XᵀX + λI)⁻¹]_jj)
σ²:               SSE / (n − p − 1)
R² ajustado:      1 − (1 − R²)(n − 1)/(n − p − 1)
MAE:              (1/n) Σ |yᵢ − ŷᵢ|
RMSE:             √[(1/n) Σ (yᵢ − ŷᵢ)²]
MAPE:             (100/n) Σ |yᵢ − ŷᵢ| / yᵢ        (yᵢ > 0)
Mejora:           1 − métrica_modelo / métrica_baseline
Bootstrap:        B = 1.000 remuestreos con reemplazo, semilla fija
Personal:         ceil(atenciones × duración / (minutos_turno × 0.75))
```

### B. Consultas de referencia

**Dataset ETA**

```sql
SELECT l.id,
       l.atencion_inicio_at,
       l.tiempo_atencion_minutos,
       l.tipo_vehiculo_id,
       l.precio,
       EXTRACT(HOUR FROM l.atencion_inicio_at) AS hora,
       EXTRACT(DOW  FROM l.atencion_inicio_at) AS dia_semana,
       (SELECT COUNT(*) FROM detalle_servicios ds WHERE ds.lavado_id = l.id) AS n_servicios
FROM lavados l
WHERE l.estado = 'confirmado'
  AND l.tiempo_atencion_minutos BETWEEN 1 AND 1440;
```

**Serie de demanda**

```sql
SELECT fecha, COUNT(*) AS atenciones
FROM (
    SELECT fecha FROM lavados WHERE estado = 'confirmado'
    UNION ALL
    SELECT fecha FROM cambio_aceites WHERE estado = 'confirmado'
) t
GROUP BY fecha
ORDER BY fecha;
```

> Nota: ajustar `EXTRACT` a MySQL (`HOUR()`, `DAYOFWEEK()`) en desarrollo; en
> producción (PostgreSQL) usar la versión estándar.

### C. Descomposición en specs

Este documento se descompone en la misma carpeta:

```
.kiro/specs/ia-operativa/
  documento-maestro.md   # este documento (qué, por qué, valor, validez)
  requirements.md        # requisitos numerados RF-* con criterios de aceptación
  design.md              # clases, algoritmos, contratos, migración, pruebas
  tasks.md               # tareas ejecutables y propiedades
```

Se respeta el flujo `requirements-first` y la convención de nombres del repositorio.
El alcance excluye explícitamente la reposición inteligente de stock.

---

## Cierre

Este módulo no pretende “poner IA” como adorno. Pretende responder dos preguntas que
un carwash real se hace todos los días —*¿cuánto tarda?* y *¿cuánta gente necesito?*—
con un número, un margen de error y una explicación. Si el número no mejora al
baseline, se dice y se apaga. Esa honestidad es, a la vez, la mejor ingeniería y el
mejor argumento académico.
