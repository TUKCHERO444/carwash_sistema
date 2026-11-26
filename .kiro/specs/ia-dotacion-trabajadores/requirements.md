# .kiro/specs/ia-dotacion-trabajadores/requirements.md

# Dotación de trabajadores — Requisitos

**Feature:** `ia-dotacion-trabajadores`
**Alcance:** recomendación diaria de cuántos trabajadores programar en el local.
**Documento base:** `docs/cierre-ia-operativa-y-modelo-trabajadores.md` §6 y §7.
**Depende de:** `ia-operativa` (pronóstico de demanda, permiso `ver-ia`, panel
`/ia/pronostico`, `SaludModeloService`).
**Fuera de alcance:** sueldos y costos, registro de horarios, predicción de
asistencia individual, evaluación de personas, stock, RFM, recomendador y
chatbot.
**Stack:** PHP 8.2 + Laravel 12, sin dependencias nuevas de ML.

---

## 0. Contexto y vocabulario

| Término | Significado en este feature |
|---|---|
| **Dotación** | Cantidad de trabajadores que conviene programar para un día |
| **Pool único** | Todos los trabajadores rotan entre lavado y cambio de aceite; no hay mecánicos separados |
| **Día operativo** | Fecha con al menos un trabajador marcado en `asistencias` |
| **Día no laborable** | Fecha sin ninguna asistencia; se excluye del entrenamiento y del histórico |
| **Dato incompleto** | Fecha con atenciones confirmadas pero cero asistencias; no es un cierre, es un panel sin llenar |
| **Promesa de dotación** | Recomendación guardada para una fecha, inmutable una vez creada |
| **Faltante** | Diferencia entre la dotación recomendada y los trabajadores activos |
| **MAE de dotación** | Error absoluto medio entre lo recomendado y los asistentes reales |
| **Regla base** | `round(atenciones × duración / capacidad)`; sustituye al modelo cuando no hay historia |
| **Calibración** | Ajuste opcional por día de la semana, solo si mejora la regla base |

Actores: **Administrador** (ve la recomendación con `ver-ia`), **Sistema**
(calcula, persiste, mide y degrada). No hay edición desde la interfaz.

---

## 1. Datos (RF-DAT)

### RF-DAT-01 — Universo de días
Solo se consideran días operativos. Una fecha sin ninguna asistencia es no
laborable y se excluye del histórico y de cualquier promedio. Si una fecha tiene
atenciones confirmadas pero cero asistencias, se marca como **dato incompleto**
y también se excluye; nunca se trata como cierre.

**Criterios de aceptación**
- **Dado** un día con 2 asistencias y 15 atenciones, **cuando** se calcula el
  histórico, **entonces** el día aparece como válido.
- **Dado** un día con 0 asistencias y 0 atenciones, **cuando** se calcula el
  histórico, **entonces** el día se excluye como no laborable.
- **Dado** un día con 0 asistencias y 8 atenciones, **cuando** se calcula el
  histórico, **entonces** se excluye y se reporta como dato incompleto.

### RF-DAT-02 — Fuentes y ventana
La dotación usa: atenciones confirmadas de `lavados` y `cambio_aceites` por
`fecha`, asistencias por `fecha`, trabajadores con `estado = true` y la duración
real de los tickets confirmados. La ventana de promedios es de 8 semanas y la de
medición de acierto de 4 semanas (28 días).

**Criterios de aceptación**
- **Dado** un cambio de aceite confirmado, **cuando** se cuenta la demanda del
  día, **entonces** suma igual que un lavado confirmado.
- **Dado** un ticket pendiente o anulado, **entonces** no suma a la demanda.

### RF-DAT-03 — Historia mínima
La recomendación se considera confiable con **6 semanas** de historia. Con menos,
se publica como **provisional**. El MAE solo se declara con al menos **28 días
válidos** de promesas guardadas.

**Criterios de aceptación**
- **Dado** un sistema con 3 semanas de datos, **cuando** se abre el panel,
  **entonces** la recomendación aparece con el badge “Provisional”.
- **Dado** 28 días válidos de comparación, **entonces** el panel muestra el MAE y
  su estado (Cumple / Revisar).

### RF-DAT-04 — Datos de demostración
Los seeders existentes deben cubrir al menos 6 semanas con asistencias en todos
los días operativos. Toda promesa generada con historia demo se marca como demo
y el panel lo advierte. Los seeders siguen bloqueados en producción.

**Criterios de aceptación**
- **Dado** la demo regenerada, **cuando** se abre el panel, **entonces** hay al
  menos 42 días operativos con asistencia.
- **Dado** un entorno `production`, **cuando** se intenta sembrar historia,
  **entonces** aborta sin escribir.

---

## 2. Regla de dotación (RF-DOT)

### RF-DOT-01 — Cálculo base
La dotación se calcula con la demanda prevista y la duración media:

```
capacidad = 12 h × 60 × 0.75 = 540 min por trabajador
carga     = atenciones_previstas × duración_media
punto     = carga / capacidad
dotación  = max(1, round(punto))
```

**Criterios de aceptación**
- **Dado** 18 atenciones previstas y 76 min de duración, **cuando** se calcula,
  **entonces** `punto = 2.53` y la recomendación es **3**.
- **Dado** un día operativo con demanda 0, **entonces** la recomendación es **1**.

### RF-DOT-02 — Escalera de respaldo
Si no hay pronóstico de demanda, se usa el promedio de atenciones del mismo día
de la semana en las últimas 8 semanas. Si tampoco hay historia, se usa la
dotación base de configuración. El `origen` siempre queda visible.

**Criterios de aceptación**
- **Dado** un pronóstico disponible, **entonces** `origen = "pronóstico"`.
- **Dado** un pronóstico vacío pero 4 semanas de historia, **entonces**
  `origen = "media histórica"`.
- **Dado** una BD sin historia, **entonces** `origen = "estimación base"`, la
  recomendación es la configurada y no se lanza ninguna excepción.

### RF-DOT-03 — Redondeo y mínimo
Se redondea al entero más cercano, con mínimo 1 en días operativos y máximo 99.

**Criterios de aceptación**
- **Dado** `punto = 2.4`, **entonces** recomendación 2.
- **Dado** `punto = 2.5`, **entonces** recomendación 3.
- **Dado** `punto = 0.2`, **entonces** recomendación 1.

### RF-DOT-04 — Margen
Toda recomendación muestra un margen de **±1 trabajador**, recortado en 0 por
abajo y en 99 por arriba.

**Criterios de aceptación**
- **Dado** recomendación 3, **entonces** el rango es 2–4.
- **Dado** recomendación 1, **entonces** el rango es 0–2 y la interfaz aclara que
  el mínimo operativo es 1.

### RF-DOT-05 — Faltante de plantilla
El faltante es `max(0, recomendado − trabajadores_activos)`. La recomendación
**no se recorta** a la plantilla: si faltan personas, se muestran.

**Criterios de aceptación**
- **Dado** recomendación 4 y 2 trabajadores activos, **entonces** faltante = 2.
- **Dado** recomendación 2 y 5 activos, **entonces** faltante = 0.

### RF-DOT-06 — Horizonte y explicación
Se recomiendan los **próximos 7 días**, desde mañana, alineados con el pronóstico
de demanda. Cada día muestra sus insumos: atenciones previstas, duración media,
trabajadores recomendados y rango.

**Criterios de aceptación**
- **Dado** el panel abierto, **entonces** hay exactamente 7 fechas consecutivas
  desde mañana.
- **Dado** un día de la tabla, **entonces** se leen sus atenciones y duración.

---

## 3. Persistencia e histórico (RF-HIS)

### RF-HIS-01 — Tabla de promesas
Debe existir `ia_dotaciones` con una fila por fecha (`unique(fecha)`), la
recomendación, el rango, los insumos usados, el origen, el método de demanda y la
marca de demo.

**Criterios de aceptación**
- **Dado** dos intentos de guardar la misma fecha, **entonces** existe una sola
  fila.
- **Dado** una promesa guardada, **entonces** sus campos de cálculo quedan
  disponibles para auditoría.

### RF-HIS-02 — Promesa inmutable
La primera promesa de una fecha no se sobrescribe. Los recálculos posteriores
devuelven la promesa original.

**Criterios de aceptación**
- **Dado** una promesa de 3 guardada, **cuando** el modelo cambia y se recalcula,
  **entonces** la fila sigue en 3 y la interfaz lo indica.

### RF-HIS-03 — Snapshot diario
Un comando guarda las promesas de los próximos 7 días. Está programado a las
**06:00** y es idempotente. El panel completa las fechas faltantes al abrirse,
sin sobrescribir las existentes.

**Criterios de aceptación**
- **Dado** el comando ejecutado dos veces, **entonces** no hay duplicados.
- **Dado** el panel abierto antes del snapshot, **entonces** las 7 promesas
  existen al terminar la carga.

### RF-HIS-04 — Histórico de acierto
Se muestra una tabla con fecha, recomendado, asistentes reales y error absoluto,
desde la primera promesa disponible. Los días no laborables e incompletos se
excluyen y se informan por separado.

**Criterios de aceptación**
- **Dado** una promesa de 3 y 4 asistentes, **entonces** el error mostrado es 1.
- **Dado** un día no laborable, **entonces** no aparece en la tabla de acierto.

### RF-HIS-05 — Salud de la dotación
El MAE se calcula sobre los últimos 28 días válidos. Estados:
**Provisional** (menos de 28 días), **Cumple** (MAE ≤ 1) y **Revisar**
(MAE > 1). Si la ventana incluye promesas demo, se advierte.

**Criterios de aceptación**
- **Dado** 20 días válidos, **entonces** el estado es Provisional.
- **Dado** 28 días con MAE 0.8, **entonces** el estado es Cumple.
- **Dado** 28 días con MAE 1.4, **entonces** el estado es Revisar.

---

## 4. Integración con el módulo actual (RF-INT)

### RF-INT-01 — Una sola fórmula de personal
La columna “Personal” del pronóstico de demanda y la sección de dotación deben
mostrar el mismo número para la misma fecha. `personalSugerido()` deja de usar
480 min y pasa a usar la configuración `ia.personal` (12 h, 75 %, redondeo
cercano y mínimo 1).

**Criterios de aceptación**
- **Dado** un día del pronóstico, **entonces**
  `dia.personal == dotacion[dotacion.fecha].recomendado`.
- **Dado** un cambio de `ia.personal.utilizacion`, **entonces** ambos valores
  cambian de forma consistente.

### RF-INT-02 — Sin permisos nuevos
La sección usa el permiso existente `ver-ia`. Un usuario sin permiso recibe 403
(JSON) o redirección con error (HTML), igual que el resto del panel.

**Criterios de aceptación**
- **Dado** un usuario sin `ver-ia`, **cuando** visita `/ia/pronostico`,
  **entonces** no ve la sección.
- **Dado** un usuario con `ver-ia`, **entonces** la ve.

---

## 5. Interfaz (RF-UI)

### RF-UI-01 — Sección en `/ia/pronostico`
La pantalla muestra, debajo del pronóstico de demanda: KPIs (máximo recomendado,
faltante máximo, MAE), tabla de 7 días, tabla histórica y badges de estado.

**Criterios de aceptación**
- **Dado** el panel con datos, **entonces** se ven las dos tablas y los KPIs.
- **Dado** un faltante mayor que cero, **entonces** se resalta en la fila.

### RF-UI-02 — Convenciones visuales
Se respetan las guías del proyecto: clases semánticas (`bg-surface`,
`text-primary`, `text-secondary`, `border-main`, `divide-main`), encabezados
`text-secondary`, celdas `py-8`, contenedor `overflow-x-auto`, modo oscuro y
responsive.

**Criterios de aceptación**
- **Dado** modo oscuro, **entonces** no hay fondos claros inesperados.
- **Dado** 390 px de ancho, **entonces** no hay desborde del documento y la tabla
  hace scroll interno.

### RF-UI-03 — Degradación
Con `IA_ACTIVO=false`, la sección se oculta o muestra un aviso y no se guardan
promesas nuevas.

**Criterios de aceptación**
- **Dado** el módulo apagado, **cuando** se abre el panel, **entonces** no hay
  error 500 y se explica que la IA está desactivada.

---

## 6. Operación y observabilidad (RF-OPS)

### RF-OPS-01 — Comando y scheduler
`php artisan ia:dotacion` guarda las promesas de los próximos 7 días y reporta
cuántas creó. Está programado a las 06:00 con `withoutOverlapping`.

**Criterios de aceptación**
- **Dado** el comando ejecutado, **entonces** imprime el rango y el número de
  promesas nuevas.
- **Dado** `schedule:list`, **entonces** aparece a las 06:00.

### RF-OPS-02 — Rendimiento y errores
El panel responde en menos de 300 ms con caché caliente. Cualquier fallo del
cálculo se registra y se degrada a la regla base; nunca devuelve 500.

**Criterios de aceptación**
- **Dado** una excepción simulada, **entonces** el panel responde 200 con origen
  “estimación base” y queda un log.
- **Dado** dos cargas seguidas, **entonces** la segunda no recalcula de más.

### RF-OPS-03 — Privacidad
El panel solo muestra conteos agregados. No expone nombres, DNI ni asistencias
individuales.

**Criterios de aceptación**
- **Dado** el HTML del panel, **entonces** no aparece ningún nombre de trabajador.

---

## 7. Calibración opcional (RF-CAL)

### RF-CAL-01 — Disparador
Solo se implementa un modelo de calibración si, tras **4 semanas**, el MAE de la
regla base supera **1 trabajador**. Si la regla cumple, no se entrena nada.

### RF-CAL-02 — Alcance del modelo
El modelo, si se implementa, aprende un factor por día de la semana con
contracción hacia 1 (shrinkage) o una regresión ridge con las features de
`design.md` §6. Debe superar a la regla base en validación temporal; si no,
se descarta y se conserva la regla.

**Criterios de aceptación**
- **Dado** un modelo que no mejora el MAE, **entonces** no se activa y el panel
  sigue usando la regla.
- **Dado** un modelo activo, **entonces** la telemetría queda en
  `ia_entrenamientos` con `modelo = 'personal'`.

---

## 8. No funcionales (RF-NFR)

- Determinismo: mismos insumos ⇒ misma recomendación.
- Cálculo en PHP puro, sin servicios externos.
- Zona horaria `America/Lima`; fechas con `now()`/Carbon.
- Pruebas de propiedad con 100+ iteraciones y etiqueta
  `// Feature: ia-dotacion-trabajadores, Property N: ...`.
- Código, mensajes y documentación en español.

---

## 9. Trazabilidad con las decisiones del negocio

| Decisión | Requisito |
|---|---|
| 1. Dotación recomendada | RF-DOT-01 |
| 2. Pool único (lavado + cambios) | RF-DAT-02, RF-INT-01 |
| 3. 7 días, por día | RF-DOT-06 |
| 4. Solo consulta | RF-UI-01, RF-UI-03 |
| 5. Sin historia: regla base + aviso | RF-DOT-02, RF-DAT-03 |
| 6. 12 h, 75 % | RF-DOT-01 |
| 7. Mínimo 6 semanas | RF-DAT-03 |
| 8. Mostrar faltante sin limitar | RF-DOT-05 |
| 9. MAE ≤ 1 en 4 semanas | RF-HIS-05 |
| 10. Sin costo | Fuera de alcance |
| 11. Reusar `ver-ia` y `/ia/pronostico` | RF-INT-02, RF-UI-01 |
| 12. Sin asistencias = no laborable | RF-DAT-01 |
| 13. Redondeo cercano, mínimo 1 | RF-DOT-03 |
| 14. Margen ±1 | RF-DOT-04 |
| 15. Histórico desde el inicio | RF-HIS-04 |

---

## 10. Fuera de alcance (explícito)

- Sueldos, costo por hora, horas-hombre y ahorro económico.
- Registro o edición de horarios y turnos.
- Predicción de asistencia individual o evaluación de trabajadores.
- Costos por proceso (lavado vs. cambio): el pool es único.
- Notificaciones, WhatsApp o correo.
- Cambios al chatbot, stock, RFM o recomendador.
