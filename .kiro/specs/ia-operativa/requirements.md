# .kiro/specs/ia-operativa/requirements.md

# IA operativa — Requisitos

**Feature:** `ia-operativa`
**Alcance:** predicción de tiempo de atención (ETA) y pronóstico de demanda.
**Documento base:** `documento-maestro.md` (misma carpeta).
**Fuera de alcance:** reposición inteligente de stock, recomendador, RFM, LLM,
visión artificial. El chatbot Gemini existente no se modifica.
**Stack:** PHP 8.2 + Laravel 12, sin dependencias nuevas de ML.

---

## 0. Contexto y vocabulario

| Término | Significado en este feature |
|---|---|
| **Orden** | Registro de `lavados` (una atención) |
| **ETA** | Minutos entre `atencion_inicio_at` y `atencion_fin_at` |
| **Cola** | Órdenes abiertas en un instante (`atencion_fin_at IS NULL`) |
| **Modelo A** | Regresión ridge que estima el ETA |
| **Modelo B** | Holt-Winters que pronostica atenciones/día |
| **Baseline** | Referencia simple (media global, naive estacional) |
| **Origen** | Cómo se obtuvo la cifra: `modelo`, `media histórica`, `estimación base` |
| **Fase 0** | Generación de historia sintética para poder demostrar |

Actores: **Visitante** (web pública, sin sesión), **Operador** (registra y confirma
lavados), **Administrador** (ve pronóstico), **Sistema** (entrena, cachea, degrada).

---

## 1. Datos (RF-DAT)

### RF-DAT-01 — Seeder de historia realista
Debe existir `database/seeders/HistorialIaSeeder.php` que genere entre 9 y 12 meses
de historia coherente: clientes recurrentes (Pareto), estacionalidad semanal, curva
horaria, combos de servicios y órdenes confirmadas con `atencion_inicio_at`,
`atencion_fin_at` y `tiempo_atencion_minutos`.

**Criterios de aceptación**
- **Dado** una BD recién migrada, **cuando** se ejecuta
  `php artisan db:seed --class=HistorialIaSeeder`, **entonces** existen ≥ 800 lavados
  confirmados con tiempos válidos y ≥ 180 días con datos.
- **Dado** el mismo comando ejecutado dos veces sobre entornos limpios, **entonces**
  los agregados (n, media, desviación) son idénticos (seeder determinista).

### RF-DAT-02 — Aislamiento de datos de demostración
El seeder no debe ejecutarse en producción ni formar parte de `DatabaseSeeder`.

**Criterios de aceptación**
- **Dado** `app()->environment('production')`, **cuando** se invoca el seeder,
  **entonces** aborta con mensaje y no escribe nada.

### RF-DAT-03 — Señal aprendible
Las duraciones sintéticas se generan con coeficientes conocidos
(`base_tipo + 5.5·servicios + 8.0·cola + 4.0·finde + 1.2·precio/50 + suciedad + ruido`),
de modo que el Modelo A pueda recuperar los coeficientes de servicios y cola con
±20 % de tolerancia.

**Criterios de aceptación**
- **Dado** el dataset sintético, **cuando** se entrena el Modelo A, **entonces**
  `β_servicios` ∈ [4.4, 6.6] y `β_cola` ∈ [6.4, 9.6].

### RF-DAT-06 — Tiempo base por tipo de vehículo
Cada tipo del catálogo tiene un tiempo base estándar (moto 15, hatchback 32,
sedán 35, pickup 50–58, van 65, etc.) y una regla de variabilidad por suciedad
(55 % limpio, 30 % +8 min, 15 % +18–32 min). El seeder asigna a cada vehículo un
tipo coherente y lo mantiene en todas sus órdenes.

**Criterios de aceptación**
- **Dado** el catálogo de 16 tipos, **cuando** se genera historia, **entonces**
  el promedio de Moto Lineal < Hatchback < Pickup Doble Cabina < Van Comercial
  (con tolerancia por muestreo).
- **Dado** un tipo con suficientes órdenes, **cuando** se revisan sus tiempos,
  **entonces** `max − min ≥ 15 min` (variabilidad real).
- **Dado** un hatchback muy sucio, **entonces** puede superar el mínimo de un
  pickup: la regla de tamaño se cumple en promedio, no en cada orden.

### RF-DAT-04 — Universo de entrenamiento
Solo órdenes `estado = 'confirmado'` con `tiempo_atencion_minutos` entre 1 y el
percentil 99.

**Criterios de aceptación**
- **Dada** una orden pendiente o anulada, **cuando** se construye el dataset,
  **entonces** no aparece.
- **Dado** un tiempo de 900 minutos, **cuando** supera el p99, **entonces** se excluye
  y el corte queda registrado en las métricas del entrenamiento.

### RF-DAT-05 — Fecha operativa consistente
La serie de demanda usa `lavados.fecha` y `cambio_aceites.fecha`, igual criterio que
`DashboardService`; si se cambia, se actualizan ambos.

**Criterios de aceptación**
- **Dado** un lavado con `fecha` distinta de `created_at`, **cuando** se agrega la
  serie, **entonces** cuenta en `fecha`.
- **Dado** el dashboard y el pronóstico para el mismo día pasado, **entonces** el
  total de atenciones coincide.

### RF-DAT-07 — Nivel de suciedad en el ticket
El alta y la edición del lavado capturan `nivel_suciedad` con los valores
`limpio`, `normal` y `muy_sucio` (por defecto `normal`). Es la única variable
observable del estado del vehículo y se usa como feature del Motor A.

**Criterios de aceptación**
- **Dado** el formulario de alta o edición, **cuando** se envía sin el campo,
  **entonces** se guarda `normal`.
- **Dado** un valor fuera de la lista, **cuando** se envía, **entonces** responde 422
  con mensaje en español.
- **Dado** un lavado con nivel declarado, **cuando** se construye el dataset,
  **entonces** aparece `suciedad_normal` o `suciedad_muy_sucio` en las columnas y la
  estimación del panel usa ese nivel.
- **Dado** el mismo vehículo y servicios, **cuando** se estima como `muy_sucio`
  frente a `limpio`, **entonces** el tiempo no disminuye.

---

## 2. Motor A — Tiempo de atención (RF-ETA)

### RF-ETA-01 — Features permitidas
El vector de entrada contiene exclusivamente: `n_servicios`, `tipo_vehiculo`
(one-hot), `precio`, `hora_bloque` (4 bloques), `finde`, `cola`, `personal`,
`nivel_suciedad` (one-hot con referencia `limpio`).

**Criterios de aceptación**
- **Dado** el conjunto de features construido, **cuando** se inspecciona,
  **entonces** no contiene `tiempo_atencion_minutos`, `atencion_fin_at`, `total`,
  `updated_at` ni ningún campo calculado al cerrar la orden.

### RF-ETA-02 — Cálculo de la cola
`cola` se calcula con el mismo criterio en entrenamiento y producción.

**Criterios de aceptación**
- **Dado** tres órdenes solapadas, **cuando** se calcula la cola histórica por
  barrido de intervalos, **entonces** cada una recibe el número de órdenes abiertas
  en su instante de inicio (incluyéndose a sí misma según la regla documentada).
- **Dado** el instante actual, **cuando** se estima para un visitante, **entonces**
  `cola` = órdenes del día operativo con `estado IN ('pendiente','confirmado')` y
  `atencion_fin_at NULL` (las órdenes viejas sin cierre no cuentan como cola viva).

### RF-ETA-03 — Modelo
Regresión ridge con `λ = 1.0`, estandarización calculada solo con el train y
resolución por Cholesky de `XᵀX + λI`.

**Criterios de aceptación**
- **Dada** una matriz conocida, **cuando** se resuelve, **entonces** el resultado
  coincide con la solución analítica con error < 1e-6.
- **Dado** un conjunto con colinealidad (precio y tipo de vehículo), **cuando** se
  entrena, **entonces** no hay error numérico ni coeficientes infinitos.

### RF-ETA-04 — Restricciones de dominio
Tras el ajuste se aplican restricciones de signo (`servicios ≥ 0`, `cola ≥ 0`,
`personal ≤ 0`, `finde ≥ 0`) y se recalibra el intercepto con las medias.

**Criterios de aceptación**
- **Dado** cualquier dataset de entrenamiento, **cuando** se obtiene el modelo,
  **entonces** los signos respetan las restricciones (`servicios ≥ 0`, `precio ≥ 0`,
  `cola ≥ 0`, `finde ≥ 0`, `suciedad ≥ 0`, `personal ≤ 0`) y la predicción media se
  mantiene dentro del 5 % de la media real del train.

### RF-ETA-05 — Split temporal
El 20 % más reciente se reserva para prueba; nunca split aleatorio.

**Criterios de aceptación**
- **Dado** el dataset ordenado por fecha, **cuando** se parte, **entonces** toda
  fecha del test es posterior a la máxima del train.

### RF-ETA-06 — Evaluación y baselines
Se calculan MAE, RMSE, R² ajustado y MAPE; se comparan con media global y media por
tipo de vehículo; la mejora se reporta con intervalo bootstrap (1.000 remuestreos,
semilla fija).

**Criterios de aceptación**
- **Dado** el test, **cuando** se evalúa, **entonces** se persisten las métricas y la
  mejora frente a ambos baselines.
- **Dado** un modelo que no supera al baseline, **cuando** se consulta el origen,
  **entonces** el sistema usa el baseline y lo declara (no oculta el resultado).

### RF-ETA-07 — Fallback en escalera
Cuatro niveles: modelo (n ≥ 200), modelo con muestra limitada (40–199), media por
tipo (15–39), tabla base (< 15). Nunca lanza excepción al usuario.

**Criterios de aceptación**
- **Dada** una BD sin órdenes confirmadas, **cuando** se llama al servicio,
  **entonces** devuelve `origen = "estimación base"` y un ETA > 0.
- **Dado** cualquier nivel, **cuando** se devuelve la estimación, **entonces**
  `origen` y `n_muestra` son explícitos.

### RF-ETA-08 — Presentación del resultado
El ETA se redondea a múltiplos de 5 y se acompaña de un rango; nunca se muestra
precisión decimal.

**Criterios de aceptación**
- **Dado** un valor crudo de 38.4, **cuando** se presenta, **entonces** se muestra 40
  y un rango que lo contiene.

### RF-ETA-09 — Endpoint público
`GET /tiempo-estimado` valida `tipo_vehiculo` y `servicios[]` (0–6, existentes y
activos, sin duplicados), aplica `throttle:30,1` y responde JSON.

**Criterios de aceptación**
- **Dada** una petición válida, **cuando** se ejecuta, **entonces** responde 200 con
  `{minutos_estimados, rango, origen, n_muestra, actualizado_at}`.
- **Dado** un `servicio_id` inexistente o inactivo, **entonces** responde 422 con
  errores por campo.
- **Dado** 31 peticiones en un minuto desde la misma IP, **entonces** la 31 responde
  429.

### RF-ETA-10 — Sin PII y sin efectos secundarios
El endpoint es de solo lectura y no recibe ni devuelve datos personales.

**Criterios de aceptación**
- **Dada** la respuesta JSON, **cuando** se inspeccionan las claves, **entonces**
  solo contiene las cinco claves del contrato.
- **Dada** una petición, **cuando** se ejecuta, **entonces** no se crea ni modifica
  ningún registro de negocio.

### RF-ETA-11 — Integración en la cola del panel
La vista `lavados.index` muestra "Entrega est." para órdenes pendientes, calculada en
lote por página.

**Criterios de aceptación**
- **Dado** 10 órdenes pendientes, **cuando** se carga la página, **entonces** se
  ejecuta una sola carga del modelo para toda la página (sin N+1).
- **Dado** un lavado confirmado, **cuando** se lista, **entonces** no muestra
  estimación (ya tiene hora real).

---

## 3. Motor B — Pronóstico de demanda (RF-PRO)

### RF-PRO-01 — Serie diaria
Serie de atenciones por día (lavados + cambios confirmados), con días vacíos = 0 y
exclusión del día en curso.

**Criterios de aceptación**
- **Dado** un hueco de 3 días sin datos, **cuando** se construye la serie,
  **entonces** aparecen tres valores 0 y la longitud es continua.
- **Dado** el día de hoy, **cuando** se construye la serie, **entonces** no se
  incluye.

### RF-PRO-02 — Feriados
Los feriados peruanos configurables se marcan como variable binaria.

**Criterios de aceptación**
- **Dado** el 28 de julio, **cuando** se construye la matriz, **entonces** la
  columna `feriado` vale 1.

### RF-PRO-03 — Modelo
Holt-Winters aditivo con `m = 7`, tendencia amortiguada `φ` y búsqueda en rejilla de
`α, β, γ ∈ {0.10…0.90}` (paso 0.10), `φ ∈ {0.80…1.00}`, minimizando SSE.

**Criterios de aceptación**
- **Dada** una serie sintética con patrón semanal conocido, **cuando** se entrena,
  **entonces** el pronóstico a 7 días reproduce el patrón con error < 15 %.
- **Dado** el modelo entrenado, **cuando** se pronostica, **entonces** los parámetros
  usados (α, β, γ, φ) quedan disponibles para mostrarse.

### RF-PRO-04 — Backtest y baselines
Validación de origen rodante sobre las últimas 2–4 semanas; comparación con naive
estacional (`t−7`), media móvil 7 y media global.

**Criterios de aceptación**
- **Dado** un backtest de 14 días, **cuando** se calcula, **entonces** se reportan
  MAE, MAPE y la mejora frente a cada baseline.
- **Dado** que el modelo no supera al naive, **entonces** se usa el naive y se indica
  en la UI.

### RF-PRO-05 — Banda de incertidumbre
El pronóstico incluye intervalos al 80 % y 95 % derivados de `σ` residual.

**Criterios de aceptación**
- **Dado** cualquier día pronosticado, **cuando** se presenta, **entonces**
  `inferior ≤ punto ≤ superior` y la banda se dibuja en el gráfico.

### RF-PRO-06 — Traducción a decisión
La pantalla muestra personal sugerido por día y refuerzo por bloque.

**Criterios de aceptación**
- **Dado** 38 atenciones y duración media de 35 min en un turno de 8 h, **cuando** se
  calcula, **entonces** sugiere `ceil(38 × 35 / (480 × 0.75)) = 4` lavadores
  (fórmula visible y parámetro `0.75` configurable).

### RF-PRO-07 — Horizonte
Se pronostican 7 días; no se ofrecen horizontes mayores.

**Criterios de aceptación**
- **Dada** la pantalla, **cuando** se carga, **entonces** muestra exactamente 7 filas
  futuras.

### RF-PRO-08 — Serie insuficiente
Con menos de 6 semanas, se usa media móvil y se informa.

**Criterios de aceptación**
- **Dada** una serie de 10 días, **cuando** se pronostica, **entonces** responde con
  `metodo = "media móvil"` y no lanza excepción.

---

## 4. Interfaz (RF-UI)

### RF-UI-01 — Calculadora pública
Tarjeta en `/nuestros-servicios` con selector de tipo de vehículo, servicios activos
y botón "Calcular"; muestra ETA, rango, origen y nota de "estimado".

**Criterios de aceptación**
- **Dado** el visitante sin sesión, **cuando** entra a la página, **entonces** ve la
  calculadora y puede usarla sin login.
- **Dado** un error de red, **cuando** falla la petición, **entonces** se muestra un
  mensaje y un botón de reintento (nunca un resultado inventado).
- **Dado** el modo oscuro, **entonces** usa las clases semánticas del proyecto.

### RF-UI-02 — Pantalla de pronóstico
`GET /ia/pronostico` muestra gráfico histórico + pronóstico con banda, tabla de 7
días, personal sugerido y bloque "Cómo se calcula".

**Criterios de aceptación**
- **Dado** un usuario con `ver-ia`, **cuando** entra, **entonces** responde 200.
- **Dado** un usuario sin `ver-ia`, **entonces** en HTML se redirige al dashboard
  con mensaje de error y en JSON responde 403 (convención global del proyecto).
- **Dado** el bloque "Cómo se calcula", **entonces** muestra α, β, γ, φ, n y MAPE.

### RF-UI-03 — Tarjeta en el dashboard
El dashboard muestra el pronóstico de 7 días y un enlace al detalle, sin romper el
layout existente ni las gráficas actuales.

**Criterios de aceptación**
- **Dado** el dashboard, **cuando** se carga, **entonces** la tarjeta aparece solo si
  el usuario tiene `ver-ia` y hay datos suficientes; si no, muestra un estado vacío.

### RF-UI-04 — Cumplimiento de convenciones
Sin `<script>` inline; JS en `resources/js/ia/`, registrado en `vite.config.js` y
cargado con `@vite`. Tablas con `paginate(10)`, `overflow-x-auto`, celdas `py-6`/`py-8`.

**Criterios de aceptación**
- **Dado** el HTML renderizado, **cuando** se busca `<script>`, **entonces** no hay
  bloques de comportamiento inline.
- **Dado** `npm run build`, **entonces** los módulos nuevos se compilan sin errores.

---

## 5. Seguridad y permisos (RF-SEG)

### RF-SEG-01 — Permiso `ver-ia`
Se crea en `PermissionSeeder` y protege todas las rutas del panel.

**Criterios de aceptación**
- **Dado** el seeder ejecutado, **cuando** se consulta `permissions`, **entonces**
  existe `ver-ia`.
- **Dado** el rol Administrador, **entonces** accede por el bypass de `Gate::before`.

### RF-SEG-02 — Rutas en orden correcto
Las rutas estáticas se declaran antes de cualquier resource que pueda capturarlas.

**Criterios de aceptación**
- **Dado** `php artisan route:list`, **entonces** `/ia/pronostico` y
  `/tiempo-estimado` resuelven a `IaController` y no a un resource.

### RF-SEG-03 — Validación estricta
Toda entrada se valida con FormRequest o `$request->validate`; nunca se confía en el
cliente.

**Criterios de aceptación**
- **Dado** `servicios[]=999999`, **entonces** 422 y mensaje en español.

### RF-SEG-04 — Degradación sin 500
Un fallo del modelo nunca produce error 500 en la web pública.

**Criterios de aceptación**
- **Dado** una excepción simulada en el entrenamiento, **cuando** se llama al
  endpoint, **entonces** responde 200 con `origen = "estimación base"` y registra el
  error en el log.

---

## 6. Observabilidad (RF-MON)

### RF-MON-01 — Persistencia de entrenamientos
Tabla `ia_entrenamientos` con `modelo`, `ejecutado_at`, `n_muestras`, `mae`, `rmse`,
`r2`, `mape`, `parametros` (json), `version_hash`.

**Criterios de aceptación**
- **Dado** un entrenamiento, **cuando** termina, **entonces** se inserta una fila con
  métricas y hash reproducible.
- **Dado** dos entrenamientos con los mismos datos y semilla, **entonces** el hash
  coincide.

### RF-MON-02 — Comando de reentrenamiento
`php artisan ia:entrenar` reentrena ambos modelos, persiste métricas y no falla si no
hay datos (informa).

**Criterios de aceptación**
- **Dado** una BD vacía, **cuando** se ejecuta, **entonces** termina con código 0 y
  mensaje informativo.

### RF-MON-03 — Umbrales de deriva
La UI compara el MAE vivo con el de entrenamiento y avisa si empeora > 20 %.

**Criterios de aceptación**
- **Dado** un MAE de entrenamiento de 7 y uno vivo de 9, **entonces** la pantalla
  muestra una advertencia de deriva.

---

## 7. No funcionales (RF-NFR)

| ID | Requisito | Criterio |
|---|---|---|
| RF-NFR-01 | Rendimiento | Endpoint público < 300 ms p95 con caché caliente; entrenamiento < 1.5 s |
| RF-NFR-02 | Zona horaria | Todo con `now()`/Carbon en `America/Lima`; nunca `date()` crudo |
| RF-NFR-03 | Portabilidad | Funciona en MySQL (local), SQLite (tests) y PostgreSQL (prod) sin SQL específico no soportado |
| RF-NFR-04 | Accesibilidad | `aria-live` en el resultado, navegación por teclado, contraste AA |
| RF-NFR-05 | Dependencias | Cero paquetes Composer/npm nuevos para el modelo |
| RF-NFR-06 | Caché | Modelo A 10 min; pronóstico 30 min; invalidación por reentrenamiento |
| RF-NFR-07 | Idioma | Todos los textos, mensajes y nombres de dominio en español |
| RF-NFR-08 | Compatibilidad | No altera rutas, vistas ni permisos existentes; no toca el chatbot |

---

## 8. Trazabilidad

| Requisito | Documento maestro |
|---|---|
| RF-DAT-01…05 | §5.2–5.5 |
| RF-ETA-01…04 | §6.2–6.5 |
| RF-ETA-05…08 | §6.4, 6.6–6.7 |
| RF-ETA-09…11 | §6.8–6.9 |
| RF-PRO-01…08 | §7.2–7.5 |
| RF-UI-01…04 | §6.9, 7.6 |
| RF-SEG-01…04 | §4.3, 6.8 |
| RF-MON-01…03 | §11.2–11.3 |
| RF-NFR-01…08 | §4, 11 |

## 9. Fuera de alcance (explícito)

- Reposición inteligente de stock (no se lee `movimientos_kardex`).
- Predicción por cliente, por hora o por trabajador.
- Recomendador de servicios, RFM, anomalías de caja.
- Modificación del chatbot Gemini (`App\Services\IA\ChatbotService`).
- Notificaciones, WhatsApp, campañas.
- Notebook de validación en Python: entregable académico paralelo, no runtime.
