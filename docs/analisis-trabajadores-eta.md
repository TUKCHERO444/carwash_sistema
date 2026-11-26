# Análisis — efecto de la cantidad de trabajadores en los modelos ETA

**Fecha:** 26/11/2026
**Modelos:** ETA de lavados y ETA de cambios de aceite.
**Pregunta:** ¿la cantidad de trabajadores está representada y afecta la
velocidad del lavado o el tiempo del cambio, en equilibrio con tamaño,
suciedad y cola?

---

## 1. Resumen ejecutivo

Antes de la mejora, ambos modelos incluían `personal` como **asistencia diaria**,
no como trabajadores por ticket. El efecto era prácticamente nulo:

| Modelo | β personal | Error estándar | t | Lectura |
|---|---:|---:|---:|---|
| Lavados | −0.0105 min | 0.1328 | −0.08 | indistinguible de cero |
| Cambios | −0.1032 min | 0.2482 | −0.42 | indistinguible de cero |

La causa principal: **el generador de la demo no incluye un término de personal
en la duración**. No había señal que aprender.

**Mejora implementada:**

1. `trabajadores_asignados`: cantidad real del pivote por ticket (1–2).
2. `carga_por_trabajador`: `cola / max(1, personal)`, que representa el balance
   entre órdenes concurrentes y personal del día.
3. Restricciones de signo: `trabajadores_asignados ≤ 0` y
   `carga_por_trabajador ≥ 0`.
4. Los controladores cargan `withCount('trabajadores')` y el vector de
   predicción usa los mismos features.
5. Caché de modelos a `v2` para forzar el reentrenamiento.

**Resultado actual:** la representación es más correcta, pero el efecto sigue
sin ser concluyente porque la demo no simula un efecto de personal. Para
demostrarlo hace falta un cambio en el generador o datos reales.

---

## 2. Cómo estaba representado antes

`personal` significaba:

> cantidad de trabajadores con asistencia marcada ese día, no los asignados a
> ese ticket.

| Aspecto | Lavados | Cambios |
|---|---|---|
| Fuente | `asistencias` del día | `asistencias` del día |
| Nivel | diario | diario |
| En vivo | asistencia de hoy | asistencia de hoy |
| Pivote 1–2 por ticket | **no se usaba** | **no se usaba** |
| Restricción | coeficiente ≤ 0 | coeficiente ≤ 0 |

Por eso el modelo no podía distinguir “este ticket tuvo 2 trabajadores” de
“ese día había 10 personas”. La variable era igual para todos los tickets del
día.

---

## 3. Por qué el efecto era casi cero

### 3.1 El generador no incluye personal

**Lavados:**

```
minutos = base_tipo + 5.5·servicios + 8.0·cola + 4.0·finde
        + 1.2·(precio/50) + suciedad + ruido
```

**Cambios:**

```
minutos = 45 + 9·líneas + 6·cola + 3·finde + ruido
```

Ninguna de las dos fórmulas tiene un término de trabajadores, por lo que la
variación de personal es ruido para el modelo.

### 3.2 La variable es diaria, no por ticket

Aunque hubiera variación de personal entre días, no explica diferencias entre
tickets del mismo día. Para aprender “más trabajadores en este ticket = más
rápido” hace falta el dato del pivote.

### 3.3 La restricción de signo no inventa señal

La restricción evita el absurdo de que más personal aumente el tiempo, pero si
el dato no contiene el efecto, el coeficiente queda cerca de cero.

---

## 4. Interacción con tamaño, suciedad y cola

El modelo es **lineal aditivo**, sin interacciones:

- El efecto de `personal` era el mismo para una moto que para una van, y para
  un auto limpio que para uno muy sucio.
- La cola se calculaba como órdenes concurrentes **sin dividir por
  trabajadores**: 10 órdenes con 2 personas y 10 órdenes con 10 personas
  recibían el mismo castigo.
- No existía `personal × suciedad`, `personal × tipo` ni `cola / personal`.

Por tanto, no había un “balance” modelado; solo una suma de efectos
independientes.

---

## 5. Mejora implementada

### 5.1 Nuevos features

| Feature | Fórmula | Significado |
|---|---|---|
| `trabajadores_asignados` | conteo del pivote del ticket | Cuántos trabajadores tuvo ese ticket |
| `carga_por_trabajador` | `cola / max(1, personal)` | Órdenes concurrentes por persona disponible |

- `trabajadores_asignados` se normaliza a mínimo 1 para tickets antiguos sin
  pivote.
- `carga_por_trabajador` usa 1 cuando no hay asistencia registrada.

### 5.2 Restricciones de signo

```php
'trabajadores_asignados' => -1, // más trabajadores no pueden alargar
'carga_por_trabajador' => 1,    // más carga por persona sí puede alargar
```

### 5.3 Archivos modificados

| Archivo | Cambio |
|---|---|
| `app/Services/IA/DatasetEta.php` | `withCount(['servicios','trabajadores'])` y dos features nuevas |
| `app/Services/IA/TiempoEstimadoService.php` | vector, `estimar`, `estimarLote` y caché `v2` |
| `app/Services/IA/DatasetCambioAceite.php` | `withCount(['productos','trabajadores'])` y dos features nuevas |
| `app/Services/IA/TiempoCambioAceiteService.php` | vector, firmas y caché `v2` |
| `config/ia.php` | restricciones de signo |
| `LavadoController` / `CambioAceiteController` | cargan el conteo de trabajadores |
| `HistorialIaSeeder` / `HistorialIaCambiosSeeder` | invalidan caché `v2` |
| `tests/Feature/DatasetEtaTrabajadoresTest.php` | valida las features nuevas |
| `tests/Feature/TiempoCambioAceiteTest.php` | valida las columnas nuevas |

### 5.4 Compatibilidad

- `estimar()` mantiene sus argumentos previos; el nuevo es opcional
  (`trabajadoresAsignados = 1`).
- La calculadora pública usa 1 trabajador asignado, que es el valor neutral.
- La cola y los tickets cargan `trabajadores_count`; si falta, se usa 1.
- El cambio de caché a `v2` obliga a reentrenar; no se mezclan vectores viejos
  con features nuevas.
- Tras desplegar: `php artisan config:clear` y `php artisan ia:entrenar`.

---

## 6. Resultado después del cambio

Último entrenamiento local (`php artisan ia:entrenar`):

| Modelo | n | MAE | MAPE | Mejora |
|---|---:|---:|---:|---:|
| ETA lavados | 2 775 | 4.02 min | 5.98 % | 69.5 % |
| ETA cambios | 1 007 | 4.48 min | 6.55 % | 38.9 % |
| Demanda | 300 | 2.19 | 19.58 % | 44.1 % |

Coeficientes relevantes:

### Lavados

| Feature | β | SE | t |
|---|---:|---:|---:|
| `n_servicios` | 5.7806 | 0.1682 | 34.38 |
| `cola` | 8.7889 | 0.4396 | 20.00 |
| `personal` | −0.4585 | 0.2692 | −1.70 |
| `trabajadores_asignados` | −0.0519 | 0.2395 | −0.22 |
| `carga_por_trabajador` | 0.0000 | 1.5999 | 0.00 |

### Cambios

| Feature | β | SE | t |
|---|---:|---:|---:|
| `n_productos` | 8.7311 | 0.3617 | 24.14 |
| `cola` | 3.8204 | 1.4639 | 2.61 |
| `personal` | 0.0000 | 0.5642 | 0.00 |
| `trabajadores_asignados` | 0.0000 | 0.4626 | 0.00 |
| `carga_por_trabajador` | 8.4468 | 5.6027 | 1.51 |

**Lectura honesta:**

- La representación es ahora más correcta: hay trabajadores por ticket y carga
  por trabajador.
- `personal` en lavados se volvió más negativo (−0.46 min por persona, t −1.70),
  pero todavía no es significativo al 5 %.
- En cambios, `carga_por_trabajador` tiene el signo esperado (+8.45 min por
  unidad de carga), pero t = 1.51; no concluyente.
- `trabajadores_asignados` quedó cerca de cero porque en la demo es 1–2 y se
  asigna al azar, sin relación con la duración.
- La señal fuerte sigue siendo **cola, servicios/productos, tamaño y suciedad**.

---

## 7. ¿Está correcto ahora?

| Dimensión | Veredicto |
|---|---|
| Implementación | ✅ Correcta: features, signos, vector, controladores y pruebas |
| Representación | 🟡 Mejor: ya hay nivel ticket y carga por trabajador |
| Evidencia empírica | 🔴 Limitada: la demo no simula el efecto; los t no alcanzan |
| Afirmación “más trabajadores aceleran” | ⚠️ No sustentada todavía con estos datos |

La mejora hace que el modelo **pueda** aprender el efecto; no que lo haya
aprendido con la demo actual.

---

## 8. Qué falta para demostrarlo

### Opción A — Cambiar el generador demo y regenerar

Añadir un término de personal o de carga por trabajador en la duración:

```
minutos += 3.0 · max(0, cola / max(1, personal) − 1)
```

o, más directo:

```
minutos −= 0.8 · personal
```

Luego:

```powershell
$env:IA_SEED_REEMPLAZAR='true'
php artisan db:seed --class=HistorialIaSeeder
php artisan db:seed --class=HistorialIaCambiosSeeder
Remove-Item Env:IA_SEED_REEMPLAZAR
php artisan ia:entrenar
php artisan ia:dotacion
```

Esto cambia las métricas y la historia; es una decisión de demo, no de
producción.

### Opción B — Datos reales

Con 4–8 semanas de operación real, el modelo puede estimar el efecto con
variación genuina de dotación. Es la validación más defendible.

### Opción C — Experimento controlado

Programar días con dotación distinta y comparar duración/espera, controlando
por demanda y tipo de vehículo. Es lo que convertiría la correlación en
evidencia causal.

---

## 9. Cómo explicarlo ante un jurado

- “El modelo incluye trabajadores por ticket y carga por trabajador; antes solo
  tenía la asistencia diaria.”
- “Con la demo actual el efecto no es estadísticamente significativo porque el
  generador no simula el efecto; no lo presentamos como causal.”
- “Las variables que explican el tiempo son tamaño, suciedad, servicios y cola.”
- “Para afirmar que más trabajadores aceleran, el siguiente paso es medir con
  datos reales o un experimento de dotación.”

---

## 10. Verificación

```powershell
php artisan test --filter="DatasetEtaTrabajadoresTest|TiempoCambioAceiteTest|IaSenalSinteticaTest"
php artisan ia:entrenar
php artisan test
```

Resultado: 1 077 pruebas PHP en verde, 10 propiedades de dotación y 145 pruebas
JS.
