# .kiro/specs/ia-operativa/tasks.md

# IA operativa — Tareas de implementación

**Requisitos:** `requirements.md` · **Diseño:** `design.md` · **Base:** `documento-maestro.md`
**Alcance:** Motor A (ETA) + Motor B (demanda). **Sin** reposición de stock, RFM,
recomendador ni cambios al chatbot.

Convención: cada tarea es verificable. Las pruebas de propiedad se etiquetan
`// Feature: ia-operativa, Property N: ...` y corren 100+ iteraciones aleatorias.

---

## Fase 0 — Fundaciones

### 0.1 Configuración
- [x] **0.1.1** Crear `config/ia.php` con los bloques `activo`, `eta`, `demanda`,
      `publico` (contenido exacto en `design.md` §3).
- [x] **0.1.2** Verificar `php artisan config:clear` y que `config('ia.eta.lambda')`
      devuelve `1.0`.

### 0.2 Persistencia de telemetría
- [x] **0.2.1** Migración `2026_11_24_000001_create_ia_entrenamientos_table.php`.
- [x] **0.2.2** Modelo `app/Models/IaEntrenamiento.php` con `$fillable` y casts
      (`parametros => array`, `ejecutado_at => datetime`).
- [x] **0.2.3** No agregarlo a `$modelos` de `AuditServiceProvider` (es telemetría).

### 0.3 Permiso
- [x] **0.3.1** Agregar `'ver-ia'` al array de `PermissionSeeder` (sección Reportes
      o una nueva "Inteligencia").
- [x] **0.3.2** Ejecutar el seeder y confirmar con `Permission::where('name','ver-ia')->exists()`.

### 0.4 Rutas
- [x] **0.4.1** Ruta pública `GET /tiempo-estimado` con `throttle` de config.
- [x] **0.4.2** Grupo `permission:ver-ia` con `/ia/pronostico`, `/ia/pronostico/datos`,
      `POST /ia/entrenar`.
- [x] **0.4.3** `php artisan route:list` sin colisiones; estáticas antes de resources.

---

## Fase 1 — Datos (Fase 0 del documento maestro)

### 1.1 Seeder determinista
- [x] **1.1.1** `database/seeders/HistorialIaSeeder.php`:
      - guard `if (app()->environment('production')) { abort/return; }`
      - semilla fija `20261125` con RNG local (no altera `mt_rand` global)
      - 9–12 meses, clientes Pareto, patrón semanal (sáb ×1.8, dom ×1.3, mar ×0.7),
        curva horaria con picos 10–13 y 15–18
      - duraciones: `22 + 5.5·n_servicios + 8.0·cola + 4.0·finde + 1.2·(precio/50) + N(0,5)`,
        truncado [15, 180]
      - `estado = 'confirmado'` con `atencion_inicio_at`, `atencion_fin_at`,
        `tiempo_atencion_minutos` coherentes
      - pagos y caja coherentes para no romper el dashboard
- [x] **1.1.2** Documentar el comando en `docs/` o en el propio seeder.
- [x] **1.1.3** Verificar: ≥ 800 lavados confirmados, ≥ 180 días con datos, 0 nulos en
      los tres campos de tiempo.

### 1.2 Verificación de señal
- [x] **1.2.1** Test `@group lento` que entrena con el dataset sintético y comprueba
      `β_servicios ∈ [4.4, 6.6]` y `β_cola ∈ [6.4, 9.6]`.
      **Depende de `RegresionLineal` (Fase 2).** Implementado en
      `tests/Feature/IaSenalSinteticaTest.php` (45 días). Verificación sobre la
      historia completa (2.592 filas, `DatasetEta` + `RegresionLineal`):
      `β_servicios = 5.687`, `β_cola = 7.891`, `β_finde = 4.103`,
      `β_precio = 0.023`, `MAE = 3.97`, `R² = 0.820`.
- [x] **1.2.2** Si no se cumple, ajustar el generador (no el modelo).
      No fue necesario: los coeficientes quedaron dentro de tolerancia.

### 1.3 (Académico, opcional) Notebook de validación
- [ ] **1.3.1** `docs/ia/validacion.ipynb` con el mismo dataset exportado a CSV,
      `scikit-learn`/`statsmodels`, mismas métricas y split temporal.
- [ ] **1.3.2** Tabla comparativa PHP vs. Python en el informe. **No es runtime.**

---

## Fase 2 — Núcleo matemático

### 2.1 `Estadistica`
- [x] **2.1.1** `app/Services/IA/Estadistica.php` con media, desviación (muestral),
      percentil (interpolación lineal), mediana, MAE, RMSE, MAPE (ignora `y = 0`),
      R², R² ajustado.
- [x] **2.1.2** Arrays vacíos → `0.0`, nunca `NAN`/`INF`.

### 2.2 `Matriz`
- [x] **2.2.1** `cholesky`, `resolverCholesky`, `inversaSimetrica`, `multiplicar`,
      `multiplicarVector`, `identidad`.
- [x] **2.2.2** Lanzar `InvalidArgumentException` si la matriz no es definida positiva.

### 2.3 `RegresionLineal`
- [x] **2.3.1** `entrenar(x, y, lambda, restricciones, columnas)`: centrado,
      estandarización, `A = ZᵀZ + λI`, Cholesky, recorte de signos, intercepto
      recalibrado y coeficientes devueltos en escala original.
- [x] **2.3.2** `predecir`, `evaluar`, `erroresAbsolutos`, `bootstrapMejora`
      (semilla fija).
- [x] **2.3.3** Errores estándar aproximados (`se`) para reportar IC 95 %.

### 2.4 `SerieTemporal`
- [x] **2.4.1** `entrenar` con rejilla α/β/γ (0.10…0.90, paso 0.10) y φ
      (0.80…1.00), desempate por menor φ.
- [x] **2.4.2** `pronosticar` con banda 80/95.
- [x] **2.4.3** `backtest` de origen rodante + `predecirNaiveEstacional` +
      `predecirMediaMovil`.

### 2.5 Pruebas unitarias
- [x] **2.5.1** `tests/Unit/Ia/EstadisticaTest.php`.
- [x] **2.5.2** `tests/Unit/Ia/MatrizTest.php` (matriz conocida y no SPD).
- [x] **2.5.3** `tests/Unit/Ia/RegresionLinealTest.php` (recupera β exactos sin ruido;
      restricciones; métricas; bootstrap).
- [x] **2.5.4** `tests/Unit/Ia/SerieTemporalTest.php` (serie semanal sintética; naive;
      backtest).
- [x] **2.5.5** `app/Services/IA/DatasetEta.php` (features + cola por sweep line)
      extraído para testear la señal sin depender del servicio completo.

---

## Fase 3 — Motor A: servicio

### 3.1 Dataset
- [x] **3.1.1** `DatasetEta::construir()`: query de confirmados con
      `withCount('servicios')`, orden por `atencion_inicio_at`.
- [x] **3.1.2** Cola por sweep line (cierres antes que aperturas en empate).
- [x] **3.1.3** Personal por fecha precargado (sin N+1).
- [x] **3.1.4** Recorte p99; one-hot de tipo y bloque horario (primera omitida).

### 3.2 Entrenamiento y caché
- [x] **3.2.1** `obtenerModelo()` con `Cache::remember('ia.eta.modelo.v1', 600, ...)`.
- [x] **3.2.2** `entrenarYGuardar()`: split temporal, métricas, baselines, bootstrap,
      inserción en `ia_entrenamientos` con hash.
- [x] **3.2.3** Restricciones de signo desde `config('ia.eta.restricciones_signo')`.
- [x] **3.2.4** Si la mejora en test es ≤ 0, usar el baseline y persistir la decisión
      (`origen = "media histórica"`).

### 3.3 Estimación y fallback
- [x] **3.3.1** `estimar(tipo, servicios, ahora)`: vector con cola actual y personal de
      hoy; predicción; rango `± 1.28σ` redondeado a 5.
- [x] **3.3.2** Escalera de fallback (200/40/15) con `origen` y `n_muestra`.
- [x] **3.3.3** `try/catch (\Throwable)` → log + tabla base; nunca 500.
- [x] **3.3.4** `estimarLote(Collection $lavados)` para la cola del panel.

### 3.4 DTO
- [x] **3.4.1** `Dto/EstimacionTiempo.php` con `toArray()` de contrato exacto.
- [x] **3.4.2** `Dto/MetricasModelo.php`.

### 3.5 Pruebas
- [x] **3.5.1** `tests/Feature/IaTiempoEstimadoTest.php`: BD vacía → base; contrato;
      sin efectos secundarios.
- [x] **3.5.2** Property 1, 2, 3, 4, 5, 9, 10 en
      `tests/Feature/IaOperativaPropertyTest.php`.

---

## Fase 4 — Motor A: HTTP y web pública

### 4.1 Controlador
- [x] **4.1.1** `app/Http/Controllers/IaController.php` con `tiempoEstimado()`,
      validación y mensajes en español.
- [x] **4.1.2** `Cache-Control: public, max-age=60`.
- [x] **4.1.3** Test de 422 (servicio inactivo/inexistente) y 429 (throttle).

### 4.2 Vista y JS
- [x] **4.2.1** `resources/views/publica/partials/calculadora-tiempo.blade.php`
      (selector, checkbox de servicios, botón, estados, `aria-live`).
- [x] **4.2.2** Incluir en `publica/servicios.blade.php` tras el grid.
- [x] **4.2.3** `PaginaInicioController::servicios()` pasa `tiposVehiculo` y
      `serviciosWeb` (activos).
- [x] **4.2.4** `resources/js/ia/tiempo-estimado.js` (fetch, estados, reintento).
- [x] **4.2.5** Registrar entrada en `vite.config.js` y `@vite` en la vista.
- [x] **4.2.6** Sin `<script>` de comportamiento inline; solo datos (`window.*`).

### 4.3 Pruebas
- [x] **4.3.1** Feature: la página pública responde 200 y contiene la calculadora.
- [x] **4.3.2** `npm run build` sin errores.

---

## Fase 5 — Motor A: panel

### 5.1 Cola de lavados
- [x] **5.1.1** `LavadoController@index` calcula el mapa de estimaciones en lote.
- [x] **5.1.2** `resources/views/lavados/pendientes.blade.php`: columna "Entrega
      est." con hora y margen; `overflow-x-auto`; celdas `py-6`/`py-8`.
- [x] **5.1.3** Test: una sola carga del modelo por página (mock de `estimarLote`).

### 5.2 Casos borde
- [x] **5.2.1** Sin estimación → columna muestra "—" y la tabla sigue intacta.
- [x] **5.2.2** Confirmados no pasan por esta vista (solo pendientes); el
      `origen` queda visible en el `title` de la celda.

---

## Fase 6 — Motor B: servicio

### 6.1 Serie
- [ ] **6.1.1** `PronosticoDemandaService::serie()`: lavados + cambios por `fecha`,
      relleno de ceros, exclusión de hoy, feriados.
- [ ] **6.1.2** Test: hueco de 3 días → tres ceros; hoy excluido.

### 6.2 Modelo y decisión
- [ ] **6.2.1** Entrenar con `SerieTemporal`; si `n < 6 semanas` → media móvil.
- [ ] **6.2.2** `pronostico(7)` con banda y `metodo`.
- [ ] **6.2.3** Si el MAPE del backtest no supera al naive, devolver naive como
      `metodo` y declararlo.
- [ ] **6.2.3** `personalSugerido()` con `utilizacion` y `minutos_turno` de config.
- [ ] **6.2.4** Caché 30 min; persistencia de métricas y parámetros.
- [ ] **6.2.5** `Dto/PronosticoDia.php`.

### 6.3 Pruebas
- [ ] **6.3.1** `tests/Feature/IaPronosticoTest.php`: 200/403, 7 filas, serie vacía.
- [ ] **6.3.2** Property 6, 7, 8.

---

## Fase 7 — Motor B: interfaz

### 7.1 Pantalla
- [ ] **7.1.1** `resources/views/ia/pronostico.blade.php` (gráfico, tabla, personal,
      `<details>` "Cómo se calcula").
- [ ] **7.1.2** `resources/js/ia/pronostico.js` + entrada Vite.
- [ ] **7.1.3** Botón "Reentrenar" con confirmación SweetAlert2 y `POST /ia/entrenar`.
- [ ] **7.1.4** Mensajes de deriva si MAE vivo > 1.2 × MAE de entrenamiento.

### 7.2 Dashboard
- [ ] **7.2.1** `DashboardController` inyecta el servicio y pasa `$pronosticoIa`.
- [ ] **7.2.2** Tarjeta condicionada a `@can('ver-ia')` y a datos disponibles.
- [ ] **7.2.3** Estado vacío con texto claro (sin alarmar).
- [ ] **7.2.4** No romper las gráficas existentes (`dashboard.js`).

### 7.3 Pruebas
- [ ] **7.3.1** Feature: dashboard responde 200 con y sin datos.
- [ ] **7.3.2** Revisión visual en modo oscuro (guía del proyecto).

---

## Fase 8 — Operación

### 8.1 Comando
- [ ] **8.1.1** `app/Console/Commands/EntrenarIaCommand.php` (`ia:entrenar`), ambos
      modelos, resumen en consola, código 0 con BD vacía.
- [ ] **8.1.2** Programarlo (opcional) en `routes/console.php` a las 03:00.

### 8.2 Degradación
- [ ] **8.2.1** `IA_ACTIVO=false` → endpoint responde base y la pantalla muestra aviso.
- [ ] **8.2.2** Simular excepción y verificar 200 con origen base + log.

---

## Fase 9 — Calidad y cierre

### 9.1 Pruebas de propiedad
- [ ] **9.1.1** `tests/Feature/IaOperativaPropertyTest.php` con las 10 propiedades de
      `design.md` §12.3, etiquetadas y con 100+ iteraciones.

### 9.2 Regresión
- [ ] **9.2.1** `composer run test` completo en verde.
- [ ] **9.2.2** `vendor/bin/pint`.
- [ ] **9.2.3** `npm run build` y `npm run test` (si aplica).

### 9.3 Documentación
- [ ] **9.3.1** Actualizar `documento-maestro.md` si cambió alguna decisión.
- [ ] **9.3.2** Guion de demo de 6 minutos verificado (sección 13 del maestro).
- [ ] **9.3.3** Registrar métricas finales (MAE, MAPE, mejora) para el informe.

### 9.4 Revisión de alcance
- [ ] **9.4.1** Confirmar que no se agregó nada de stock, RFM, recomendador ni se tocó
      `App\Services\IA\ChatbotService`.

---

## Orden recomendado y esfuerzo

| Fase | Depende de | Esfuerzo |
|---|---|---|
| 0 | — | 0.25 d |
| 1 | 0 | 0.5 d |
| 2 | 0 | 1 d |
| 3 | 1, 2 | 0.75 d |
| 4 | 3 | 0.5 d |
| 5 | 3 | 0.25 d |
| 6 | 2 | 0.75 d |
| 7 | 6 | 0.5 d |
| 8 | 3, 6 | 0.25 d |
| 9 | todas | 0.5 d |

**Total: 5–5.5 días.** La Fase 1 debe completarse antes de la 3: sin datos, el
criterio de aceptación de recuperación de coeficientes no se puede verificar.

---

## Definición de terminado (DoD)

1. Todos los requisitos `RF-*` con su criterio de aceptación demostrado.
2. `composer run test` en verde, incluidas las 10 propiedades.
3. `vendor/bin/pint` sin cambios pendientes.
4. `npm run build` sin errores.
5. Endpoint público responde con BD vacía sin 500.
6. Pantalla de pronóstico: sin permiso redirige con error (HTML) o responde 403
   (JSON); con permiso, 200.
7. Demo de 6 minutos ejecutada de punta a punta.
8. Métricas persistidas en `ia_entrenamientos` y capturadas para el informe.
