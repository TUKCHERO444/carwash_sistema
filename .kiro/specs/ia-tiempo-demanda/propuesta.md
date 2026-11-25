# Propuesta técnica — IA aplicada al carwash: tiempo de atención y pronóstico de demanda

> Documento de diseño previo a implementación. Cubre los motores 2 (ETA) y 3
> (pronóstico) del paquete "Copiloto IA". No incluye LLM.
>
> Estado: propuesta. No hay código de producción todavía.

## 0. Resumen

Dos modelos, ambos en PHP puro dentro de Laravel, sin Python ni servicios externos:

| Motor | Pregunta que responde | Dónde se ve |
|---|---|---|
| **A. Tiempo de atención (ETA)** | "¿Cuánto tardará este lavado?" | Calculadora pública + cola del panel |
| **B. Pronóstico de demanda** | "¿Cuántas atenciones tendremos mañana / el sábado?" | Panel, tarjeta + pantalla de detalle |

Los dos son **supervisados y explicables**: se entrenan en el momento con los datos
de la propia BD y muestran su error real (MAE, MAPE) contra un baseline. Eso es lo
que los hace demostrables ante un jurado o un dueño de carwash: no "la IA dice",
sino "la IA acierta dentro de ±7 minutos y lo compara con no tener modelo".

---

## 1. Diagnóstico del dato actual (bloqueante)

Antes de elegir algoritmos hay que mirar qué hay. Sondeo sobre la BD de desarrollo
(`carwash_sistema`, MySQL, 24/11/2026):

| Tabla | Filas | Problema |
|---|---|---|
| `lavados` | 50 | **0 confirmados**, **0 con `tiempo_atencion_minutos`**, 0 con `atencion_fin_at` |
| `ventas` | 60 | todas con el mismo `created_at` (hoy 19:06) → sin serie temporal |
| `cambio_aceites` | 40 | 0 con tiempo de atención |
| `movimientos_kardex` | 199 | solo 2 días de historia |
| `detalle_servicios` | 50 lavados | 1–5 servicios por lavado (bien para recomendador) |

Consecuencias:

1. El motor A no tiene **ninguna** fila de entrenamiento (`y` = `tiempo_atencion_minutos`).
2. El motor B no tiene serie: 50 atenciones repartidas en 90 días, casi todas
   "pendientes" (el pronóstico solo considera confirmadas).
3. `LavadoSeeder` no asigna `estado`, así que todo queda `pendiente`; y las fechas
   son aleatorias, sin patrón semanal. Cualquier modelo entrenado con eso
   devolvería ruido y la demo se caería.

**Por eso la Fase 0 no es opcional: sin historia realista no hay nada que demostrar.**
Es también la parte que casi nadie hace y la que permite que las métricas suban.

---

## 2. Motor A — Predicción de tiempo de atención

### 2.1 Qué se predice exactamente

La variable objetivo es `lavados.tiempo_atencion_minutos`, que en este sistema se
calcula como **`atencion_inicio_at` → `atencion_fin_at`** (registro del ticket →
confirmación/pago, ver `LavadoController::procesarConfirmacion`). Es decir:
incluye la espera en cola, no solo el tiempo de lavado.

Eso es correcto para el negocio: lo que el cliente quiere saber es **cuándo estará
listo su auto**, no cuántos minutos dura el cepillado. Hay que nombrarlo así en la UI
("tiempo estimado de atención"), no "duración del lavado", para no prometer de más.

### 2.2 Variables (features) — solo información conocida al registrar

Regla de oro: nada que se conozca recién al final. Se descarta
`lavado_trabajadores` (los trabajadores se asignan en la confirmación) y se usa la
asistencia del día.

| # | Feature | Origen | Tipo |
|---|---|---|---|
| 1 | `n_servicios` | `count(detalle_servicios)` | entero 0–6 |
| 2 | `tipo_vehiculo` | `lavados.tipo_vehiculo_id` | one-hot (k−1) |
| 3 | `precio` | `lavados.precio` | decimal (proxy de complejidad) |
| 4 | `hora` | `hour(atencion_inicio_at)` | 0–23 |
| 5 | `dia_semana` | `dayofweek(atencion_inicio_at)` | one-hot 6 |
| 6 | `cola_simultanea` | órdenes abiertas en ese instante | entero 0–N |
| 7 | `trabajadores_presentes` | `asistencias` del día | entero 0–10 |
| 8 | `es_fin_semana` | sábado/domingo | 0/1 |

`cola_simultanea` es la feature más potente y la más "inteligente" del modelo.
No existe como columna: se **reconstruye históricamente** con un barrido de
intervalos (sweep line). Para cada orden, contar cuántas tenían
`inicio < inicio_orden < fin`. Con ~2.000 filas es O(n log n) y se puede hacer en
PHP una vez por entrenamiento:

```php
// eventos: +1 al iniciar, -1 al cerrar; se recorre ordenado y se guarda
// el valor vigente en el instante de inicio de cada orden.
$eventos = [];
foreach ($confirmados as $l) {
    $eventos[] = [$l->atencion_inicio_at, +1, $l->id];
    $eventos[] = [$l->atencion_fin_at, -1, $l->id];
}
usort($eventos, fn ($a, $b) => $a[0] <=> $b[0]);
```

Ojo con el orden cuando inicio y fin coinciden: procesar los `-1` antes que los
`+1` del mismo minuto.

### 2.3 Modelo

**Regresión lineal múltiple con regularización ridge**, resuelta en forma cerrada:

```
y ≈ β0 + β1·x1 + ... + βp·xp
β = (XᵀX + λI)⁻¹ Xᵀy        con λ = 1.0 y X estandarizada
```

- Se estandarizan las numéricas (media 0, desviación 1) y se deja `β0` fuera de la
  penalización.
- `λ` evita la colinealidad entre `precio`, `n_servicios` y `tipo_vehiculo`, que en
  este catálogo están correlacionados por diseño.
- Se resuelve con Gauss-Jordan con pivoteo parcial (`app/Services/Ia/RegresionLineal.php`).
  Con p ≤ 15 la matriz es diminuta; no hace falta una librería.
- Se recorta `y` al percentil 99 antes de entrenar (órdenes que quedaron abiertas
  toda la noche y dan 900 minutos envenenan la media).

¿Por qué no algo más vistoso? Porque con cientos de filas y 8 features, un modelo
lineal regularizado es **más preciso y muchísimo más explicable** que una red. Y
porque se puede mostrar el peso de cada variable ("cada servicio extra suma ~6 min;
cada orden en cola, ~9 min"), que es oro para la defensa del proyecto.

### 2.4 Fallback en escalera (nunca falla, nunca miente)

| Condición | Estrategia |
|---|---|
| `n ≥ 40` y R² de validación > 0.15 | Modelo completo |
| `15 ≤ n < 40` | Media por tipo de vehículo + 6 min por servicio |
| `n < 15` | Tabla estática en `config/ia.php` por tipo de vehículo |

La UI siempre indica el origen: `modelo`, `media histórica` o `estimación base`. Si
el modelo no tiene datos, no inventa una cifra con aires de certeza.

### 2.5 Evaluación (lo que se muestra al jurado)

- Split **temporal**: 80 % más antiguo para entrenar, 20 % más reciente para probar
  (nunca aleatorio: sería fuga de información).
- Métricas: **MAE**, RMSE y R², contra baseline "media global".
- Se muestra la mejora: *"MAE 7.2 min vs 16.8 min del baseline (−57 %)"*.
- Se cachea el resultado del entrenamiento 10 min (`Cache::remember`), no se
  reentrena en cada request.

### 2.6 Dónde se usa

**Público — `/nuestros-servicios`**: tarjeta "Calcula tu tiempo".
El cliente elige tipo de vehículo y servicios; un `GET /tiempo-estimado` validado y
con `throttle:30,1` devuelve:

```json
{ "minutos": 38, "rango": [32, 44], "confianza": 0.78, "origen": "modelo" }
```

Se pinta "≈ 38 min" con el rango y una nota de "estimado según atención histórica".
No pide datos personales. Módulo JS nuevo `resources/js/ia/tiempo-estimado.js`
(entrada en `vite.config.js` y `@vite` al final del `@section('content')`).

**Admin — cola de `lavados.index` y `lavados.show`**: por cada orden pendiente,
"Entrega estimada 11:40". Se calcula en lote en el controlador (una sola pasada),
nunca dentro del `@foreach` de la vista.

### 2.7 Tests

- Unitario: la resolución del sistema lineal con una matriz conocida.
- Feature: el endpoint devuelve 200, respeta validación, no rompe con BD vacía.
- Property test (`tests/Feature/IaTiempoEstimadoPropertyTest.php`): para 100
  combinaciones aleatorias, la predicción es ≥ 0, crece o se mantiene al agregar
  servicios, y el rango contiene al punto.

---

## 3. Motor B — Pronóstico de demanda

### 3.1 Serie objetivo

`atenciones_por_dia` = lavados confirmados + cambios de aceite confirmados, por
`fecha` (día calendario de Perú). Opcional y en la misma pasada:
`ingresos_por_dia` para la versión monetaria.

Preparación obligatoria:

1. Rellenar con **0** los días sin registros (un día cerrado es información, no un
   hueco).
2. Excluir el día en curso (está incompleto) y los outliers > p99.
3. Marcar feriados relevantes (28–29 jul, 25 dic, 1 may, Semana Santa) como
   variable exógena binaria; sin esto el modelo aprende una caída falsa de tendencia.
4. Tratar la cuarentena/cierres largos como faltantes, no como ceros.

### 3.2 Modelo

**Holt-Winters aditivo con tendencia amortiguada**, estacionalidad semanal `m = 7`:

```
l_t = α (y_t − s_{t−m}) + (1−α)(l_{t−1} + φ·b_{t−1})
b_t = β (l_t − l_{t−1}) + (1−β)·φ·b_{t−1}
s_t = γ (y_t − l_{t−1} − φ·b_{t−1}) + (1−γ)·s_{t−m}
ŷ_{t+h} = l_t + (φ + φ² + ... + φ^h)·b_t + s_{t+h−m}
```

- Inicialización: nivel = media de la primera semana; tendencia = diferencia entre
  medias de la semana 1 y 2 ÷ 7; estacionales = `y_i − nivel`.
- Búsqueda en rejilla de `α, β, γ ∈ {0.05 … 0.95}` y `φ ∈ {0.80 … 1.00}`,
  minimizando SSE. Son ~8.000 combinaciones sobre ≤ 400 puntos: menos de un segundo
  en PHP. Se guarda la mejor tupla junto al modelo.
- La tendencia amortiguada (`φ < 1`) evita el clásico "crecimiento infinito" cuando
  la última semana fue excepcionalmente buena.

**Intervalo de predicción:** `ŷ ± z·σ_residual` (z = 1.28 → 80 %, z = 1.96 → 95 %).
Se muestra como banda en el gráfico y como "34–41 atenciones" en el texto.

¿Por qué no ARIMA, Prophet o LSTM? Porque con 6–12 meses de datos diarios, un
suavizado exponencial estacional es más robusto, corre sin dependencias y se explica
en una pizarra. Un LSTM con 300 puntos solo demuestra que se puede importar TensorFlow.

### 3.3 Evaluación con backtest real

Validación de **origen rodante**: se entrena con todo hasta `t`, se predice `t+1…t+7`,
se avanza y se repite en las últimas 2–4 semanas.

Se reporta:

- **MAPE** y **MAE** del modelo.
- MAPE del **naive estacional** (`ŷ_t = y_{t−7}`) y de la **media móvil 7**.
- Mejora relativa. Ejemplo esperado con datos realistas:
  `MAPE 14 % vs 24 % naive (−42 %)`.

Si el modelo no supera al naive, se dice y se usa el naive: eso también es rigor.

### 3.4 De pronóstico a decisión (lo que lo hace útil de verdad)

No basta el gráfico. La pantalla traduce:

```
Sábado 29/11: 38 atenciones (rango 34–41)
Pico 10:00–14:00 (≈ 55 % del día)
Personal sugerido: 3 lavadores
Insumos: +18 % de shampoo vs. semana pasada
```

Fórmula de personal: `lavadores = ceil(atenciones_turno × duración_media / minutos_turno / 0.75)`,
donde `duración_media` sale del Motor A y 0.75 es la utilización realista (traslados,
cobros, pausas). Así los dos motores se alimentan entre sí y la demo cuenta una
historia coherente.

### 3.5 Dónde se usa

- Tarjeta en `dashboard.blade.php`: "Pronóstico 7 días" + sparkline.
- Pantalla `GET /ia/pronostico` (permiso nuevo `ver-ia` en `PermissionSeeder`,
  registrado en `routes/web.php` **antes** de cualquier resource):
  gráfico histórico vs. pronóstico con banda, tabla día a día y un bloque
  desplegable "Cómo se calcula" (transparencia total).
- Chart.js ya está en el proyecto; el JS va en `resources/js/ia/pronostico.js`.

### 3.6 Tests

- Property: el pronóstico es ≥ 0, reproducible con la misma semilla de datos, y el
  intervalo contiene al punto en el 100 % de los casos generados.
- Feature: la pantalla responde 200 con permiso, 403 sin él, y no revienta con
  serie vacía o de un solo día.

---

## 4. Fase 0 — Seeder de historia realista (imprescindible)

`database/seeders/HistorialIaSeeder.php`, solo local/testing, determinista
(`mt_srand(2026)`), 9–12 meses:

1. **Clientes recurrentes** con distribución Pareto: 20 % de clientes generan 60 %
   de las visitas. Sin esto el RFM posterior no tiene sentido.
2. **Patrón semanal**: sábado ×1.8, domingo ×1.3, martes ×0.7.
3. **Curva horaria**: pico 10–13 h y 15–18 h.
4. **Combos de servicios** con lift real (lavado + encerado, lavado + aspiración),
   no aleatorios.
5. **Duración generada con el mismo modelo** que el Motor A:
   `minutos = 22 + 6·n_servicios + 9·cola + 4·(fin de semana) + ruido N(0, 5)`,
   truncado a [15, 180]. Así el modelo puede recuperar los coeficientes y la demo
   muestra pesos cercanos a los reales. **Este es el truco que hace creíble la demo.**
6. **Estados realistas**: 92 % confirmado, 5 % pendiente, 3 % anulado; pagos y caja
   coherentes para que el dashboard no se rompa.

Comando: `php artisan db:seed --class=HistorialIaSeeder` (documentado como demo,
nunca en `DatabaseSeeder` de producción).

---

## 5. Estructura de código propuesta

```
app/Services/Ia/
  RegresionLineal.php        # ridge + Gauss-Jordan + métricas
  SerieTemporal.php          # Holt-Winters + backtest
  TiempoEstimadoService.php  # features, fallback, caché
  PronosticoDemandaService.php
  Dto/EstimacionTiempo.php
  Dto/PronosticoDia.php
config/ia.php                # λ, mínimos de muestra, tabla base, festivos
app/Http/Controllers/IaController.php
resources/views/ia/pronostico.blade.php
resources/js/ia/{pronostico,tiempo-estimado}.js
tests/Feature/Ia*Test.php
tests/Feature/Ia*PropertyTest.php
```

Todo respeta las reglas del proyecto: servicios como única fuente de cálculo,
rutas estáticas antes de las resource, sin `<script>` inline, JS en el `input` de
Vite, permisos en el seeder y fechas con `now()` (America/Lima).

---

## 6. Fases y esfuerzo

| Fase | Contenido | Esfuerzo |
|---|---|---|
| 0 | `HistorialIaSeeder` + verificación de datos | 0.5 día |
| A | Motor A (servicio, endpoint público, ETA en cola, tests) | 1.5–2 días |
| B | Motor B (servicio, backtest, pantalla, tests) | 1.5–2 días |
| C | Permiso, dashboard, pulido visual, guion de demo | 0.5 día |

## 7. Guion de demostración (5 minutos)

1. Panel → "Pronóstico": el modelo predice el sábado, muestra MAPE y se compara con
   el naive. Se cambia el período y se ve la banda.
2. Web pública → "Calcula tu tiempo": elegir Camioneta + 3 servicios → "≈ 42 min".
3. Panel → cola de lavados: cada orden pendiente ya trae "entrega estimada".
4. Confirmar una orden y ver el tiempo real vs. el estimado; al recargar, el error
   medio baja (el modelo aprende con el dato nuevo).
5. Abrir "Cómo se calcula": pesos de las variables, tamaño de muestra y error.

## 8. Riesgos y mitigaciones

| Riesgo | Mitigación |
|---|---|
| Datos insuficientes o sucios | Fase 0 + fallback en escalera + aviso de origen |
| `tiempo_atencion_minutos` incluye espera | Nombrar "tiempo de atención", no "duración del lavado" |
| Outliers (órdenes abiertas días) | Recorte p99 y mínimo 1 min |
| Sobreajuste con pocas filas | Ridge, split temporal, comparación con baseline |
| Estacionalidad inventada con 3 semanas | Exigir ≥ 6 semanas; si no, media móvil y avisarlo |
| Coste de cómputo en cada request | Caché de 10 min del entrenamiento |
| Promesa pública incumplida | Mostrar rango, no un número exacto, y "estimado" |
