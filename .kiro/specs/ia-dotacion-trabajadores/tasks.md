# .kiro/specs/ia-dotacion-trabajadores/tasks.md

# Dotación de trabajadores — Tareas de implementación

**Requisitos:** `requirements.md` · **Diseño:** `design.md`
**Base:** `docs/cierre-ia-operativa-y-modelo-trabajadores.md` §6 y §7.
**Depende de:** `ia-operativa` terminado (ETA, demanda, salud y panel).
**Fuera de alcance:** costos, horarios, evaluación individual, stock, chatbot.

Convención: cada tarea es verificable. Las propiedades se etiquetan
`// Feature: ia-dotacion-trabajadores, Property N: ...` y corren 100+
iteraciones.

---

## Fase 0 — Fundaciones

### 0.1 Configuración
- [x] **0.1.1** Agregar el bloque `personal` a `config/ia.php` con
      `horas_jornada = 12`, `utilizacion = 0.75`, `min_semanas = 6`,
      `min_dias_acierto = 28`, `margen = 1`, `minimo = 1`, `maximo = 99`,
      `duracion_base = 60`, `dotacion_base = 2`, `dias_promedio = 56`,
      `dias_ventana_mae = 28`, `umbral_mae = 1.0`, `cache_segundos = 1800`.
- [x] **0.1.2** Comentar que `ia.demanda.utilizacion` y
      `ia.demanda.minutos_turno` quedan obsoletos en favor de `ia.personal`.

### 0.2 Permisos y alcance
- [x] **0.2.1** Confirmar que no se crea un permiso nuevo: se reusa `ver-ia`.
- [x] **0.2.2** Confirmar que no se agregan rutas nuevas; la sección vive en
      `/ia/pronostico`.

---

## Fase 1 — Persistencia

### 1.1 Migración
- [x] **1.1.1** Crear `database/migrations/2026_11_27_000001_create_ia_dotaciones_table.php`
      con `fecha` única, `recomendado`, `minimo`, `maximo`, `origen`, `metodo`,
      `atenciones`, `duracion_media`, `demo`, `parametros` y timestamps.
- [x] **1.1.2** Índice por `fecha`; el `unique` ya cubre la búsqueda. Sin claves
      foráneas.

### 1.2 Modelo
- [x] **1.2.1** Crear `app/Models/IaDotacion.php` con `$fillable` y casts
      (`fecha => date`, `demo => boolean`, `parametros => array`).
- [x] **1.2.2** No agregarlo a `$modelos` de `AuditServiceProvider`.
- [x] **1.2.3** Scope `paraFecha(string $fecha)` con `whereDate` para tolerar el
      formato datetime que SQLite guarda en las columnas `date`.

---

## Fase 2 — Cálculo y servicio

### 2.1 Fórmula pura
- [x] **2.1.1** Crear `app/Services/IA/CalculoDotacion.php` con `capacidad()` y
      `calcular(float $atenciones, float $duracion): int`.
- [x] **2.1.2** Redondeo al entero más cercano, mínimo 1, máximo 99.

### 2.2 DTO
- [x] **2.2.1** Crear `app/Services/IA/Dto/DotacionDia.php` con `fecha`,
      `diaSemana`, `atenciones`, `duracion`, `recomendado`, `minimo`, `maximo`,
      `faltante`, `origen`, `metodo`, `demo` y `toArray()`.

### 2.3 Servicio
- [x] **2.3.1** Crear `app/Services/IA/DotacionTrabajadoresService.php` con:
      - `promesas(int $dias = 7): Collection`
      - `promesa(CarbonImmutable $fecha): IaDotacion`
      - `calcular(CarbonImmutable $fecha): DotacionDia`
      - `duracionMedia(): float`
      - `faltante(int $recomendado): int`
- [x] **2.3.2** Escalera de respaldo: pronóstico → media del mismo día de la
      semana (8 semanas) → `dotacion_base`.
- [x] **2.3.3** Excluir del promedio los días no laborables e incompletos.
- [x] **2.3.4** `try/catch (\Throwable)`: log `ia.dotacion.fallo` y base.
- [x] **2.3.5** Cachear la duración media 30 min; las promesas se leen de BD y
      son inmutables.

---

## Fase 3 — Integración con demanda

- [x] **3.1.1** `PronosticoDemandaService::personalSugerido()` delega en
      `CalculoDotacion`.
- [x] **3.1.2** `PronosticoDia::personal` usa la nueva fórmula (12 h, 75 %,
      mínimo 1).
- [x] **3.1.3** La columna “Personal” usa `PronosticoDia::personal`, que delega
      en la fórmula única; ambos números coinciden.
- [x] **3.1.4** Prueba: `personalSugerido(18, 76) == 3` y `(0, 60) == 1`.

---

## Fase 4 — Histórico y salud

- [x] **4.1.1** Implementar `historico(int $dias = 28): Collection` con
      `asistentes` derivados de `asistencias` y
      `error = abs(recomendado − asistentes)`.
- [x] **4.1.2** Excluir días no laborables y marcarlos como incompletos cuando
      hay atenciones y 0 asistencias.
- [x] **4.1.3** `SaludModeloService::dotacion(28)` con `n`, `mae`, `confiable`,
      `cumple`, `estado`, `excluidos`, `incompletos` y `demo`.
- [x] **4.1.4** Estados: Provisional (n < 28), Cumple (MAE ≤ 1), Revisar
      (MAE > 1).
- [x] **4.1.5** El flag `demo` se propaga desde la promesa (historia demo).

---

## Fase 5 — Interfaz

- [x] **5.1.1** `IaController::pronostico()` inyecta `$dotacion`,
      `$historicoDotacion` y `$saludDotacion`.
- [x] **5.1.2** `datosPronostico()` incluye `dotacion`, `historico_dotacion` y
      `salud_dotacion`.
- [x] **5.1.3** Sección “Dotación recomendada” en
      `resources/views/ia/pronostico.blade.php`:
      KPIs, tabla de 7 días, tabla histórica, badges y avisos.
- [x] **5.1.4** Columna de faltante resaltada cuando es > 0.
- [x] **5.1.5** Cumplir `bg-surface`, `text-primary`, `text-secondary`,
      `border-main`, `divide-main`, `overflow-x-auto`, `py-6`/`py-8`.
- [x] **5.1.6** Modo oscuro y 390 px sin desborde.
- [x] **5.1.7** Con `IA_ACTIVO=false`, ocultar la sección o mostrar el aviso.

---

## Fase 6 — Operación

- [x] **6.1.1** Crear `app/Console/Commands/IaDotacionCommand.php`
      (`ia:dotacion {--dias=7} {--reemplazar}`), idempotente, con resumen en
      consola. `--reemplazar` refresca solo las promesas futuras.
- [x] **6.1.2** Programar en `routes/console.php` a las 06:00 con
      `withoutOverlapping`.
- [x] **6.1.3** Verificar `php artisan schedule:list`.
- [x] **6.1.4** Documentar en `docs/demo-ia-local.md` cómo generar las
      primeras promesas.

---

## Fase 7 — Pruebas

### 7.1 Unitarias
- [x] **7.1.1** `tests/Unit/Ia/CalculoDotacionTest.php`: fórmula, redondeo,
      mínimo, máximo y capacidad desde config.
- [x] **7.1.2** `tests/Unit/Ia/DuracionAtencionServiceTest.php`: duración
      compartida entre lavados y cambios, con base si no hay tickets.

### 7.2 Feature
- [x] **7.2.1** `tests/Feature/DotacionTrabajadoresTest.php`:
      7 fechas, promesa inmutable, faltante, histórico, salud, comando,
      `--reemplazar`, `IA_ACTIVO=false` y fórmula única con
      `PronosticoDia::personal`.
- [x] **7.2.2** `tests/Feature/IaDotacionPanelTest.php`: 200 con `ver-ia`,
      403 sin permiso, tablas y badges visibles, sin nombres de trabajadores.

### 7.3 Propiedades
- [x] **7.3.1** `tests/Feature/DotacionTrabajadoresPropertyTest.php` con las 10
      propiedades de `design.md` §9.3, 100+ iteraciones (2700 aserciones).

### 7.4 Regresión
- [x] **7.4.1** `composer run test` completo en verde: 1062 pruebas.
- [x] **7.4.2** `vendor/bin/pint`.
- [x] **7.4.3** `npm run build` y `npm run test` correctos (145 pruebas JS).

---

## Fase 8 — Calibración opcional (bloqueada)

> No iniciar hasta que la fase 4 lleve 4 semanas y el MAE supere 1.

- [ ] **8.1.1** Medir y documentar el MAE de la regla durante 4 semanas.
- [ ] **8.1.2** Si MAE ≤ 1, cerrar la fase sin modelo.
- [ ] **8.1.3** Si MAE > 1, implementar el factor por día de semana con
      shrinkage (`design.md` §6.1) y comparar contra la regla.
- [ ] **8.1.4** Si el factor no mejora, descartarlo y conservar la regla.
- [ ] **8.1.5** Solo si se activa: telemetría `modelo = 'personal'` y
      `ia:entrenar --solo=personal`.

---

## Fase 9 — Cierre

- [x] **9.1.1** Actualizar `docs/cierre-ia-operativa-y-modelo-trabajadores.md`
      con el estado final.
- [x] **9.2.1** Registrar métricas: aún no hay MAE (0/28 días); se documentó el
      estado Provisional y la recomendación 1–3 de la demo.
- [x] **9.2.2** Verificar el recorrido de demo en `/ia/pronostico`.
- [x] **9.3.1** Confirmar que no se tocó stock, RFM, chatbot ni recomendador.

---

## Orden recomendado

| Fase | Depende de | Esfuerzo |
|---|---|---|
| 0 | — | 0.1 d |
| 1 | 0 | 0.2 d |
| 2 | 0, 1 | 0.5 d |
| 3 | 2 | 0.2 d |
| 4 | 2 | 0.4 d |
| 5 | 3, 4 | 0.4 d |
| 6 | 2 | 0.1 d |
| 7 | todas | 0.5 d |
| 8 | 4 + 4 semanas | condicional |
| 9 | todas | 0.2 d |

**Total fase 1–9: 2–2.5 días.** La fase 8 no se estima hasta tener medición
real.

---

## Definición de terminado (DoD)

1. La sección de dotación aparece en `/ia/pronostico` con 7 días, rango ±1,
   faltante e histórico.
2. Las promesas son inmutables y el comando es idempotente.
3. La columna “Personal” y la dotación muestran el mismo número.
4. `composer run test` verde, incluidas las 10 propiedades.
5. `vendor/bin/pint` sin pendientes.
6. Modo oscuro y 390 px verificados.
7. Sin nombres ni datos personales en el panel.
8. `IA_ACTIVO=false` no rompe el panel.
9. El scheduler muestra `ia:dotacion` a las 06:00.
