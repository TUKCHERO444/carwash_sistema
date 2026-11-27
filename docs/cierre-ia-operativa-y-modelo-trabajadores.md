# Cierre del módulo IA operativa y preparación del modelo de trabajadores

**Fecha:** 26/11/2026
**Estado:** documento de traspaso y definición.
**Objetivo:** dejar constancia de todo lo construido, lo que falta para cerrarlo
correctamente y las reglas que deben definirse antes de implementar el siguiente
modelo (dotación de trabajadores por día).

---

## 1. Cómo usar este documento

1. La sección 2 a 5 describe el módulo actual y su checklist de cierre.
2. La sección 6 describe el siguiente modelo y las reglas ya decididas.
3. La sección 7 es el registro de decisiones: se completa con las respuestas de
   la ronda de preguntas y pasa a ser la entrada de la nueva especificación.

Nada de este documento autoriza a tocar stock, RFM, recomendador ni
`App\Services\IA\ChatbotService` (fuera de alcance del módulo).

---

## 2. Qué está construido (inventario)

### 2.1 Modelos predictivos

| Modelo | Servicio | Telemetría | Datos |
|---|---|---|---|
| ETA lavados | `TiempoEstimadoService` + `DatasetEta` | `modelo = 'eta'` | `lavados` confirmados |
| ETA cambios de aceite | `TiempoCambioAceiteService` + `DatasetCambioAceite` | `modelo = 'eta_cambio'` | `cambio_aceites` confirmados |
| Pronóstico de demanda | `PronosticoDemandaService` | `modelo = 'demanda'` | lavados + cambios confirmados |

Núcleo compartido: `RegresionLineal` (ridge con restricciones de signo),
`SerieTemporal` (Holt-Winters / naive estacional / media móvil), `Estadistica`,
`Matriz`, DTOs `EstimacionTiempo`, `MetricasModelo`, `PronosticoDia`.

### 2.2 Configuración

Todo vive en `config/ia.php`:

- `activo` (`IA_ACTIVO`, por defecto `true`): interruptor general.
- `eta`: umbrales 200/40/15 muestras, recorte p99, caché 600 s, bloques
  `[7, 10, 13, 16]`, tabla base por tipo, restricciones de signo, niveles de
  suciedad.
- `cambio`: umbrales 150/40/15, tabla base 50 min, restricciones propias.
- `demanda`: horizonte 7, estacionalidad 7, mínimo 6 semanas, utilización 0.75,
  turno 480 min, feriados peruanos, semilla de bootstrap.
- `vehiculos`: tiempos base por tipo y mezcla de flota para la demo.
- `publico`: throttle `30,1`, máximo 6 servicios.
- `demo`: días, base diaria, cambios diarios, clientes mínimos, semilla.

### 2.3 Rutas

| Método | Ruta | Acceso | Uso |
|---|---|---|---|
| GET | `/tiempo-estimado` | público, throttle 30/min | calculadora pública |
| GET | `/ia/pronostico` | `auth` + `ver-ia` | panel de demanda y salud |
| GET | `/ia/pronostico/datos` | `auth` + `ver-ia` | JSON para Chart.js |
| POST | `/ia/entrenar` | `auth` + `ver-ia` | reentrenar (SweetAlert) |

### 2.4 Interfaz

- `resources/views/ia/pronostico.blade.php`: KPIs, gráfico, tabla por día con
  personal sugerido, tarjetas de salud de lavados y cambios, aviso de demo.
- `resources/js/ia/pronostico.js` (Chart.js) registrado en `vite.config.js`.
- Columna **“Entrega est.”** en la cola de lavados y en la cola de cambios.
- Calculadora pública en `/nuestros-servicios`.
- Tarjeta de pronóstico en el dashboard, condicionada a `ver-ia`.

### 2.5 Persistencia y operación

- `lavados`: `eta_estimado_minutos`, `eta_origen`, `eta_estimado_at`,
  `nivel_suciedad`.
- `cambio_aceites`: `eta_estimado_minutos`, `eta_origen`, `eta_estimado_at`.
- `ia_entrenamientos`: modelo, ejecutado_at, n_muestras, MAE, RMSE, R², MAPE,
  mejora vs baseline, parámetros y hash de versión.
- Comando `php artisan ia:entrenar [--solo=eta|cambio|demanda]`.
- Programado en `routes/console.php` a las **03:00** con `withoutOverlapping`.
- Promesa guardada **una sola vez al registrar**; se compara al confirmar.

### 2.6 Datos de demostración

- `HistorialIaSeeder`: ~300 días de lavados, asistencias por día, trabajadores
  1–2 por orden, promesas demo y suciedad.
- `HistorialIaCambiosSeeder`: ~945 cambios confirmados, 1–2 trabajadores por
  ticket, productos, pagos y promesas demo.
- Regeneración:
  ```powershell
  $env:IA_SEED_REEMPLAZAR='true'
  php artisan db:seed --class=HistorialIaCambiosSeeder
  Remove-Item Env:IA_SEED_REEMPLAZAR
  php artisan ia:entrenar
  ```
- Todo dato simulado se marca `eta_origen = 'demo'` y la interfaz lo advierte.

### 2.7 Pruebas y documentación

- Feature: `IaFundacionesTest`, `IaTiempoEstimadoTest`, `IaTiemposPorTipoTest`,
  `IaCalculadoraPublicaTest`, `IaColaPanelTest`, `IaPronosticoTest`,
  `IaSaludModeloTest`, `IaOperacionTest`, `IaSenalSinteticaTest`,
  `IaOperativaPropertyTest`, `TiempoCambioAceiteTest`,
  `HistorialIaSeederTest`, `HistorialIaCambiosSeederTest`,
  `CambioAceite/EntregaEstimadaTest`.
- JS: property tests en `tests/js/**` (Vitest + fast-check).
- Spec: `.kiro/specs/ia-operativa/{requirements,design,tasks,documento-maestro}.md`.
- Investigación: `docs/analisis-modelo-cambios-aceite.md`.
- Guía local: `docs/demo-ia-local.md`.

### 2.8 Métricas de referencia (demo actual)

| Modelo | n | MAE | MAPE | Mejora vs baseline |
|---|---|---|---|---|
| ETA lavados | 2 777 | 3.97 min | 5.66 % | 71.2 % |
| ETA cambios | 1 007 | 4.51 min | 6.52 % | 39.1 % |
| Demanda | 300 | 2.19 | 19.58 % | 44.1 % |

Salud viva de ETA: MAE 3.79 min sobre 267 tickets; cambios: MAE 4.20 min
sobre 97 tickets, sin deriva.

> El MAPE de demanda es alto porque hay días con muy pocas atenciones; el MAE
> es la métrica que se debe mostrar al usuario.

---

## 3. Reglas ya decididas (no se reabren)

1. **Stack nativo:** PHP 8.2 / Laravel 12. Sin Python en runtime, sin servicios
   externos de ML.
2. **Cambios de aceite = modelo separado** de lavados, con el mismo núcleo
   matemático. No se usa tipo de vehículo ni suciedad porque el ticket no los
   captura.
3. **Máximo 2 trabajadores por cambio de aceite**; los lavados pueden tener más.
4. **Demo marcada:** las promesas simuladas llevan `eta_origen = 'demo'`.
5. **Zona horaria Perú:** todo con `now()`/Carbon; nunca `date()` crudo.
6. **Degradación obligatoria:** sin datos o con excepción, se responde con la
   tabla base y se registra el fallo; nunca se bloquea el formulario.
7. **Una promesa por ticket**, guardada al registrar, no al confirmar.
8. **RBAC:** el panel usa `ver-ia`; el `Administrador` tiene bypass por
   `Gate::before`.

---

## 4. Checklist de cierre del módulo actual

### 4.1 Bloqueantes

| # | Tarea | Estado | Criterio de aceptación |
|---|---|---|---|
| C1 | Commit del trabajo | ✅ hecho (5 commits) | árbol limpio; IA y caja separadas |
| C2 | Suite PHP en verde | ✅ 1023 ok | 0 fallas; Vitest 145; build OK |
| C3 | `tasks.md` actualizado | ✅ hecho | 9.1.1, 9.2.x, 9.3.1, 9.4.1 y 7.3.2 marcados; 1.3.x diferido |
| C4 | QA visual modo oscuro y móvil | ✅ hecho | colas, panel y dashboard revisados en Chromium a 390 px |
| C5 | Métricas finales registradas | ⬜ | tabla de la sección 2.8 en el documento maestro |
| C6 | Guion de demo de 6 minutos verificado | ⬜ | recorrido completo sin pasos muertos |
| C7 | Limpieza de demo documentada | ⚠️ parcial | cómo borrar promesas `demo` antes de producción |
| C8 | Operación en VPS documentada | ⬜ | cron de `schedule:run` y verificación de `ia:entrenar` |

### 4.2 Deuda conocida (no bloquea el siguiente modelo)

- **MAE vivo de demanda:** no existe. Los pronósticos no se persisten, así que
  solo hay MAE de entrenamiento. Para tenerlo haría falta guardar el pronóstico
  del día y compararlo al cierre.
- **25 fallas preexistentes:** resueltas. Eran fixtures viejos que no enviaban
  `compras.tipo_documento`/`numero_documento` (24) y una aserción sensible a
  mayúsculas de la portada (1). La suite quedó en 1023 pruebas verdes.
- **Property tests dispersos:** las 10 propiedades están repartidas entre
  `IaOperativaPropertyTest` y `IaPronosticoTest`; conviene un índice en el spec.
- **`ia-tiempo-demanda/propuesta.md`:** propuesta histórica; marcar como
  reemplazada por `ia-operativa` para evitar lecturas cruzadas.
- **Riesgo de demo:** si se presenta con datos demo, el MAE vivo es sintético.
  La interfaz lo advierte, pero el discurso debe decirlo también.

### 4.3 Resultado de C4 (26/11/2026)

Revisión en Chromium real, con sesión de administrador y modo oscuro:

- Páginas: `/lavados`, `/cambio-aceite`, `/ia/pronostico` y `/dashboard`.
- Fondo del body `#020617`, tarjetas `#0f172a`, bordes `#1e293b` y textos
  `#e2e8f0`/`#94a3b8`; sin fondos claros inesperados.
- A 390 px no hay desborde del documento; las tablas quedan dentro de
  `overflow-x-auto` y hacen scroll horizontal interno.
- Corregidos bordes de miniaturas (`border-main`) y encabezados de tabla
  (`text-secondary`) en las colas de lavados y cambios.
- Hallazgo fuera del módulo IA: 15 lavados antiguos apuntan a fotos
  inexistentes en `/storage/fotos/...` y muestran el ícono roto. Es dato de
  prueba, no un fallo del modelo; se resolverá con la limpieza de demo (C7).

---

## 5. Riesgos si se pasa al siguiente modelo sin cerrar

| Riesgo | Impacto | Mitigación |
|---|---|---|
| Trabajo sin commit | Pérdida total o parcial del módulo | C1 antes de escribir código nuevo |
| Suite roja | Una regresión real pasa desapercibida | C2 |
| Specs desfasadas | Se implementa dos veces lo mismo | C3 |
| Datos demo confundidos con reales | Métricas y decisiones falsas | C7 + aviso en UI |
| Modelo nuevo sin línea base | No se puede demostrar mejora | medir primero la regla actual |

---

## 6. Siguiente modelo: dotación de trabajadores por día

**Especificación:** `.kiro/specs/ia-dotacion-trabajadores/`
(`requirements.md`, `design.md`, `tasks.md`).

### 6.1 Qué existe hoy (punto de partida)

- `PronosticoDemandaService::personalSugerido($atenciones, $duracionMedia)`:
  regla actual `ceil(atenciones × duración / (480 × 0.75))`.
- `PronosticoDia::personal` y columna “Personal” en `/ia/pronostico`.
- Historial de `asistencias` por fecha y trabajador (tabla con
  `trabajador_id`, `fecha`, `hora_entrada`, único por día).
- Pivotes de trabajadores en lavados y en cambios de aceite.
- Reporte operativo con participaciones por trabajador.
- Núcleo de regresión, series, métricas y salud reutilizable.

### 6.2 Definiciones que hay que fijar

| Término | Definición propuesta |
|---|---|
| Dotación requerida | trabajadores necesarios para cubrir la demanda pronosticada dentro del turno |
| Asistencia esperada | trabajadores que efectivamente se presentarán (incluye ausentismo) |
| Horas-hombre | suma de horas reales trabajadas por día |
| Turno | ventana operativa del local (por definir, hoy 480 min en config) |
| Refuerzo | trabajadores adicionales en un bloque horario pico |

> **Decidido:** el negocio no separa mecánicos de lavadores. Todos los
> trabajadores rotan entre lavado y cambio de aceite, así que la recomendación
> es **una sola dotación total por día**, no dos modelos.

### 6.3 Datos disponibles y faltantes

**Disponibles**

- `asistencias.fecha`, `trabajador_id`, `hora_entrada`.
- Conteo diario de lavados y cambios confirmados, con hora de inicio y fin.
- Duración real por ticket y por proceso.
- Trabajadores asignados por ticket (pivotes).
- Calendario: día de semana, feriados configurados.

**Faltantes (impactan el alcance)**

- Programación de turnos vs. real (no hay tabla de horarios planificados).
- Hora de salida, horas-hombre y horas extra.
- Faltas, permisos y vacaciones tipificadas.
- Costo por trabajador/hora.
- Demanda no atendida (cola rechazada o abandono), que sería el mejor
  indicador de falta de personal.

### 6.4 Opciones de objetivo

| Opción | Qué predice | Pros | Contras |
|---|---|---|---|
| A. Dotación recomendada | trabajadores a programar por día | accionable, no necesita ground truth | se valida contra una regla, no contra la realidad |
| B. Asistencia esperada | cuántos se presentarán | tiene datos reales | menos útil para armar horario |
| C. Ambas | dotación + asistencia | vista completa | más trabajo y dos métricas |

**Decidido: A.** Una sola dotación total por día (lavado + cambios en el mismo
pool de trabajadores). B queda como posible fase futura.

### 6.5 Features candidatas

- Día de la semana (one-hot).
- Feriado / víspera de feriado.
- Demanda pronosticada del día y su rango.
- Duración media histórica del proceso.
- Personal disponible (asistencias históricas del mismo día de semana).
- Mes / temporada.
- Tendencia reciente (últimas 4 semanas).
- Proporción lavado vs. cambio de aceite.

### 6.6 Reglas de negocio (estado de la definición)

| # | Regla | Estado |
|---|---|---|
| 1 | Objetivo: dotación recomendada | ✅ decidido |
| 2 | Procesos: pool único (lavado + cambios) | ✅ decidido |
| 3 | Horizonte: 7 días, por día | ✅ decidido |
| 4 | Uso: solo consulta, sin registrar horario | ✅ decidido |
| 5 | Sin historia: regla base + aviso provisional | ✅ decidido |
| 6 | Turno operativo y utilización | ✅ 12 h corridas, 75 % efectivo (540 min por trabajador) |
| 7 | Mínimo de datos para publicar | ✅ 6 semanas |
| 8 | Exceso sobre la plantilla disponible | ✅ mostrar faltante, sin limitar |
| 9 | Métrica de acierto y periodo de confianza | ✅ MAE ≤ 1 trabajador durante 4 semanas |
| 10 | Costo y ahorro | ✅ sin costo en la primera versión |
| 11 | Permiso y edición | ✅ reusar `ver-ia`; se muestra en `/ia/pronostico` |
| 12 | Días de cierre / feriados propios | ✅ día sin asistencias = no laborable; se excluye del entrenamiento |

**Parámetros operativos confirmados:** la ventana de atención es de **07:00 a
19:00–19:30**. El local abre casi todos los días, incluidos la mayoría de
feriados; los cierres son excepcionales. El personal rota durante la semana.
Por eso el modelo **no debe asumir 0 en feriados**: debe recomendar con
normalidad y, como mucho, señalar el feriado como contexto.

### 6.6.1 Reglas derivadas de lo confirmado

- Una sola serie diaria, sin separar lavadores de mecánicos.
- El faltante se calcula contra los trabajadores activos, pero no recorta la
  recomendación.
- La medición de acierto usa **cantidad de asistentes por día**, no horas.
- La primera versión no calcula soles ni ahorro.
- Capacidad por trabajador: **12 horas corridas** dentro de la ventana
  operativa (07:00–19:00/19:30), afectadas por el factor de utilización.
- Historia mínima para publicar sin aviso: **6 semanas**.
- **Día no laborable = fecha sin ningún trabajador marcado en asistencias.**
  Esos días se excluyen del entrenamiento y no se recomienda personal para
  fechas futuras asumiendo cierres.
- La recomendación vive en `/ia/pronostico`, protegida por `ver-ia`, sin
  permiso nuevo.
- Redondeo: **al entero más cercano, con mínimo 1** en días operativos.
- Margen visible: **±1 trabajador**.
- Acierto: **MAE ≤ 1 trabajador durante 4 semanas** para considerar el modelo
  confiable.
- El histórico de acierto (recomendado vs. asistentes reales) se muestra
  **desde el primer día**.
- **Sensibilidad:** con 12 h al 75 % la capacidad por trabajador es 540 min,
  un 50 % más que las 8 h actuales. La dotación sugerida será aproximadamente
  un tercio menor; hay que validarla contra la operación real en la fase 1.

### 6.6.2 Consecuencias técnicas (para la spec)

1. **Hay que persistir la recomendación.** Aunque el uso sea “solo consulta”,
   para comparar contra la realidad hace falta guardar la promesa del día. Sin
   eso no existe el histórico acordado.
2. **Tabla propuesta:** `ia_dotaciones` con `fecha`, `recomendado`, `minimo`,
   `maximo`, `asistentes`, `origen`, `modelo`, `calculado_at` y único por fecha.
3. **Snapshot diario:** una tarea programada (por ejemplo 06:00) guarda la
   recomendación de los próximos 7 días; el panel puede completar días
   faltantes al abrirse.
4. **Config nueva `ia.personal`:**
   - `horas_jornada = 12`
   - `utilizacion = 0.75`
   - `min_semanas = 6`
   - `margen = 1`
   - `minimo = 1`
   - `redondeo = 'cercano'`
5. **Cálculo base:**
   `dotación = max(1, round(atenciones × duración_media / (720 × 0.75)))`.
6. **Telemetría:** `modelo = 'personal'` en `ia_entrenamientos`, reusando
   `MetricasModelo`.
7. **Servicios nuevos:** `DatasetDotacion`, `DotacionTrabajadoresService` y la
   extensión de `SaludModeloService` para MAE vivo de dotación.
8. **Sin costo:** no se agregan campos de sueldo ni tablas de planilla.
9. **Integridad de datos:** si una fecha tiene atenciones pero **cero**
   asistencias, se marca como “dato incompleto” y no como día cerrado; de lo
   contrario se subestimaría la dotación por un panel de asistencia sin llenar.

### 6.7 Fases propuestas

| Fase | Entregable | Criterio de salida |
|---|---|---|
| 0 | Reglas y decisiones (este documento, sección 7) | ✅ 15 reglas respondidas |
| 1 | Dataset de dotación + línea base + persistencia (`ia_dotaciones`) | MAE de la regla actual sobre 4+ semanas |
| 2 | Modelo (solo si la línea base no basta) | mejora estadística sostenida |
| 3 | Pantalla en `/ia/pronostico`: dotación por día, margen ±1, faltante e histórico | QA visual y pruebas HTTP |
| 4 | Operación: snapshot 06:00, `ia:entrenar --solo=personal`, salud y aviso demo | comando y scheduler verificados |
| 5 | Medición real y ajuste | MAE ≤ 1 durante 4 semanas |

**Regla de oro:** no se escribe la fase 2 sin cerrar la fase 1. Si la regla
actual ya acierta, el “modelo” es la regla con mejor presentación y medición.

### 6.8 Criterios de éxito

- Error absoluto medio ≤ **1 trabajador por día** durante 4 semanas.
- Ningún día operativo con recomendación menor a 1.
- El margen mostrado es ±1 y el número se redondea al entero más cercano.
- Explicación legible: “sábado, 18 atenciones previstas, 76 min promedio,
  3 trabajadores (2–4)”.
- Tiempo de respuesta del panel < 300 ms con caché.
- 0 bloqueos de formularios por fallos del modelo.
- Histórico visible desde el primer día, con datos demo claramente marcados.

### 6.9 Estado de implementación (26/11/2026)

**Implementado (fases 0–7):**

- Config `ia.personal`, migración y modelo `ia_dotaciones`.
- `CalculoDotacion`, `DuracionAtencionService` y `DotacionTrabajadoresService`.
- Histórico y salud con `SaludModeloService::dotacion()`.
- Sección “Dotación recomendada” en `/ia/pronostico`: KPIs, 7 días, rango ±1,
  faltante, histórico y badges Provisional/Cumple/Revisar.
- JSON `/ia/pronostico/datos` con `dotacion`, `historico_dotacion` y
  `salud_dotacion`.
- Comando `ia:dotacion` a las 06:00, idempotente.
- Pruebas: 16 de servicio, 4 de panel, 2 unitarias y 10 propiedades
  (2 700 aserciones).

**Estado de la demo:**

- 7 promesas (27/11–03/12), recomendación 1–3 trabajadores, duración compartida
  de 76 min.
- La columna “Trabajadores” y la dotación coinciden para las 7 fechas.
- MAE todavía no disponible: 0/28 días; la tarjeta muestra **Provisional**.
- Con 12 h al 75 % (540 min efectivos) la recomendación es menor que con la
  regla anterior de 8 h; es la consecuencia directa de la jornada decidida.

**Pendiente (no bloquea el cierre técnico):**

- Acumular 4 semanas de asistencias para declarar Cumple o Revisar.
- Fase 8 (calibración por día de semana) solo si el MAE supera 1.

---

## 7. Registro de decisiones

| # | Decisión | Respuesta | Fecha |
|---|---|---|---|
| 1 | Objetivo del modelo | Dotación recomendada a programar | 26/11/2026 |
| 2 | Procesos cubiertos | Pool único: todos los trabajadores (lavado + cambios); no hay mecánicos separados | 26/11/2026 |
| 3 | Horizonte y granularidad | 7 días, por día | 26/11/2026 |
| 4 | Uso en el sistema | Solo consulta; el horario se arma fuera | 26/11/2026 |
| 5 | Sin historia suficiente | Regla base + aviso provisional | 26/11/2026 |
| 6 | Turno y utilización | 12 h corridas por trabajador, 75 % efectivo (540 min) | 26/11/2026 |
| 7 | Mínimo de datos | 6 semanas | 26/11/2026 |
| 8 | Exceso sobre plantilla | Mostrar dotación necesaria y faltante; no limitar | 26/11/2026 |
| 9 | Métrica de acierto | MAE ≤ 1 trabajador durante 4 semanas | 26/11/2026 |
| 10 | Costo y ahorro | Sin costo en la primera versión | 26/11/2026 |
| 11 | Permiso y edición | Reusar `ver-ia`; mostrar en `/ia/pronostico` | 26/11/2026 |
| 12 | Días de cierre / feriados propios | Sin asistencias = no laborable; excluir del entrenamiento | 26/11/2026 |
| 13 | Redondeo y mínimo | Entero más cercano, mínimo 1 en día operativo | 26/11/2026 |
| 14 | Margen visible | ±1 trabajador | 26/11/2026 |
| 15 | Histórico de acierto | Visible desde el primer día | 26/11/2026 |

---

## 8. Comandos de verificación

```powershell
# Suite PHP
composer run test

# Pruebas JS
npm run test

# Formato
vendor/bin/pint

# Compilación de vistas y frontend
php artisan view:cache
npm run build

# Entrenamiento y estado
php artisan ia:entrenar
php artisan schedule:list
```

---

## 9. Glosario

- **Baseline:** predicción de referencia (media global o naive estacional).
- **Fallback:** escalera de respaldo cuando no hay muestras suficientes.
- **MAE:** error absoluto medio, en las unidades del objetivo.
- **MAPE:** error porcentual absoluto medio; se distorsiona con valores bajos.
- **Ridge:** regresión lineal con penalización L2.
- **Salud del modelo:** comparación entre la promesa guardada y el resultado
  real de los últimos 30 días.
