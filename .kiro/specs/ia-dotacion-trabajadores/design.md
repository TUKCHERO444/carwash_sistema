# .kiro/specs/ia-dotacion-trabajadores/design.md

# Dotación de trabajadores — Diseño técnico

**Requisitos:** `requirements.md` · **Base:** `docs/cierre-ia-operativa-y-modelo-trabajadores.md`
**Depende de:** `ia-operativa` (`PronosticoDemandaService`, `SaludModeloService`,
permiso `ver-ia`, panel `/ia/pronostico`).

---

## 1. Arquitectura

### 1.1 Componentes

| Pieza | Responsabilidad |
|---|---|
| `CalculoDotacion` | Fórmula pura: demanda + duración ⇒ entero recomendado |
| `DotacionTrabajadoresService` | Pronóstico, respaldo, promesas, faltante e histórico |
| `Dto/DotacionDia` | Contrato de un día recomendado |
| `SaludModeloService::dotacion()` | MAE vivo, estados y días excluidos |
| `IaDotacion` (modelo) | Acceso a `ia_dotaciones` |
| `IaController::pronostico()` | Inyecta las colecciones a la vista |
| `ia:dotacion` (comando) | Snapshot de los próximos 7 días |
| `resources/views/ia/pronostico.blade.php` | Sección de dotación |

### 1.2 Flujo

```
PronosticoDemandaService.pronostico(7)
        │  atenciones por fecha
        ▼
DotacionTrabajadoresService.promesas(7)
        │  CalculoDotacion (540 min por trabajador)
        │  firstOrCreate en ia_dotaciones (promesa inmutable)
        ▼
IaController.pronostico()
        │
        ├── vista: tabla de 7 días + faltante + badges
        └── historico(): recomendado vs. asistencias reales
                └── SaludModeloService.dotacion(): MAE 28 días
```

### 1.3 Namespace

Todo en `App\Services\IA` (mayúsculas sostenidas, igual que el módulo actual).
No se crea `App\Services\Ia`.

---

## 2. Base de datos

### 2.1 Nueva tabla `ia_dotaciones`

```php
Schema::create('ia_dotaciones', function (Blueprint $table) {
    $table->id();
    $table->date('fecha')->unique();
    $table->unsignedTinyInteger('recomendado');
    $table->unsignedTinyInteger('minimo');
    $table->unsignedTinyInteger('maximo');
    $table->string('origen', 40);          // pronóstico | media histórica | estimación base
    $table->string('metodo', 40)->nullable(); // Holt-Winters | naive estacional | media móvil
    $table->decimal('atenciones', 8, 1)->nullable();
    $table->decimal('duracion_media', 6, 1)->nullable();
    $table->boolean('demo')->default(false);
    $table->json('parametros')->nullable();
    $table->timestamps();

    $table->index('fecha');
});
```

- `unique(fecha)` garantiza una sola promesa por día.
- No se guardan `asistentes`: se derivan de `asistencias` al leer, para que el
  histórico use siempre la fuente de verdad.
- No se agrega a `AuditServiceProvider`: es telemetría operativa, igual que
  `ia_entrenamientos`.

### 2.2 Modelo `IaDotacion`

`$fillable`: `fecha`, `recomendado`, `minimo`, `maximo`, `origen`, `metodo`,
`atenciones`, `duracion_media`, `demo`, `parametros`.
Casts: `fecha => date`, `demo => boolean`, `parametros => array`,
`recomendado/minimo/maximo => integer`, `atenciones/duracion_media => float`.

### 2.3 Sin cambios en tablas de negocio

No se tocan `lavados`, `cambio_aceites`, `asistencias` ni `trabajadores`. La
dotación es una capa de lectura y una tabla nueva de promesas.

---

## 3. Configuración

```php
'personal' => [
    'horas_jornada' => 12,
    'utilizacion' => 0.75,
    'min_semanas' => 6,
    'min_dias_acierto' => 28,
    'margen' => 1,
    'minimo' => 1,
    'maximo' => 99,
    'duracion_base' => 60,
    'dotacion_base' => 2,
    'dias_promedio' => 56,
    'dias_ventana_mae' => 28,
    'umbral_mae' => 1.0,
    'cache_segundos' => 1800,
    'umbral_deriva' => 0.20, // reservado para la calibración opcional
],
```

- `horas_jornada × 60 × utilizacion = 540` minutos efectivos.
- `duracion_base` se usa solo si no hay tickets con duración.
- `dotacion_base` es el último nivel del fallback.
- `ia.demanda.utilizacion` y `ia.demanda.minutos_turno` quedan obsoletos: se
  conservan en config por compatibilidad, pero `personalSugerido()` deja de
  leerlos.

---

## 4. Cálculo

### 4.1 `CalculoDotacion`

```php
final class CalculoDotacion
{
    public function capacidad(): float
    {
        $horas = (float) config('ia.personal.horas_jornada', 12);
        $utilizacion = (float) config('ia.personal.utilizacion', 0.75);

        return max(1.0, $horas * 60 * $utilizacion);
    }

    public function calcular(float $atenciones, float $duracion): int
    {
        $punto = max(0.0, $atenciones) * max(1.0, $duracion) / $this->capacidad();
        $minimo = (int) config('ia.personal.minimo', 1);
        $maximo = (int) config('ia.personal.maximo', 99);

        return max($minimo, min($maximo, (int) round($punto)));
    }
}
```

- `round()` al entero más cercano (PHP redondea 2.5 a 3).
- Mínimo 1 y máximo 99.
- Determinista y sin dependencias.

### 4.2 Duración media

`DotacionTrabajadoresService::duracionMedia()`:

1. Toma `tiempo_atencion_minutos` de lavados y cambios confirmados de las
   últimas 8 semanas.
2. Recorta el percentil 99 con `Estadistica::percentil`.
3. Devuelve la media; si no hay datos, `config('ia.personal.duracion_base')`.

Se cachea 30 minutos con la clave `ia.dotacion.duracion.v1`.

### 4.3 Atenciones previstas

1. **Pronóstico:** `PronosticoDemandaService::pronostico(7)`. Devuelve una
   colección de `PronosticoDia`; el servicio los normaliza con `toArray()` y
   busca la fecha. Se usa `atenciones` (punto) y `metodo`.
2. **Media histórica:** si el pronóstico no trae la fecha, se promedian las
   atenciones confirmadas del mismo día de la semana en las últimas 8 semanas,
   excluyendo días no laborables e incompletos.
3. **Base:** si no hay ninguna observación, se usa `dotacion_base` y
   `origen = "estimación base"`.

### 4.4 Faltante

```php
$activos = Trabajador::query()->where('estado', true)->count();
$faltante = max(0, $recomendado - $activos);
```

No se recorta la recomendación. La vista muestra “faltan N” cuando `N > 0`.

### 4.5 Fechas

- Se recomiendan `today()->addDay()` hasta `+7 días`, igual que el pronóstico de
  demanda.
- La promesa de una fecha se crea cuando esa fecha todavía es futura; el
  snapshot de las 06:00 la guarda con 1–7 días de anticipación.
- Zona horaria `America/Lima`.

---

## 5. Persistencia e histórico

### 5.1 Promesa inmutable

```php
public function promesa(CarbonImmutable $fecha): IaDotacion
{
    $existente = IaDotacion::paraFecha($fecha->toDateString())->first();

    if ($existente !== null) {
        return $existente;
    }

    try {
        return IaDotacion::create($this->calcularPromesa($fecha));
    } catch (UniqueConstraintViolationException) {
        // Otra petición la guardó entre la comprobación y el insert.
        return IaDotacion::paraFecha($fecha->toDateString())->firstOrFail();
    }
}
```

- `paraFecha()` usa `whereDate` porque Eloquent guarda las columnas `date` de
  SQLite como `Y-m-d H:i:s`; comparar con `where('fecha', 'Y-m-d')` no encuentra
  la fila y provoca un choque con el índice único.
- Si el cálculo falla, se registra y se devuelve la base; no se guarda una
  promesa corrupta.

### 5.2 Snapshot

`php artisan ia:dotacion {--dias=7}`:

1. Itera desde mañana.
2. Llama `promesa()` por fecha.
3. Cuenta cuántas creó y muestra el rango.
4. Es idempotente.

Programación en `routes/console.php`:

```php
Schedule::command('ia:dotacion')
    ->dailyAt('06:00')
    ->withoutOverlapping()
    ->name('ia:dotacion');
```

El panel también completa fechas faltantes al abrirse (misma operación
idempotente). Es una escritura de lectura-modelo, no una acción de negocio.

### 5.3 Histórico

`historico(int $dias = 28)`:

```sql
select d.*, (
    select count(*) from asistencias a where date(a.fecha) = d.fecha
) as asistentes
from ia_dotaciones d
where d.fecha between ? and ?
order by d.fecha desc
```

Para cada fila:

- `asistentes = 0` ⇒ no laborable o incompleto; se excluye del MAE y se cuenta
  aparte.
- `asistentes > 0` ⇒ error = `abs(recomendado − asistentes)`.
- La tabla de acierto solo lista días válidos; el resumen muestra cuántos días
  se excluyeron por cierre o por dato incompleto.

### 5.4 Marca de demostración

`promesa()` guarda `demo = true` cuando existe historia de demostración en la
ventana de 8 semanas:

```php
Lavado::where('eta_origen', 'demo')->exists()
    || CambioAceite::where('eta_origen', 'demo')->exists()
```

Así el panel advierte que el MAE es sintético sin depender de un flag manual.

### 5.5 Salud

`SaludModeloService::dotacion(int $dias = 28)`:

| Campo | Cálculo |
|---|---|
| `n` | días válidos con promesa y asistencia |
| `mae` | media de los errores absolutos |
| `minimo` | `ia.personal.min_dias_acierto` (28) |
| `confiable` | `n >= minimo` |
| `cumple` | `confiable && mae <= umbral_mae` |
| `estado` | Provisional / Cumple / Revisar |
| `excluidos` | días sin asistencia en la ventana |
| `incompletos` | días con atenciones > 0 y asistencia 0 |
| `demo` | alguna promesa con `demo = true` |

No se usa `ia_entrenamientos` en la fase 1: la regla no se entrena. En la fase
de calibración sí se registra `modelo = 'personal'`.

---

## 6. Calibración opcional (fase 2)

Solo se implementa si el MAE de la regla supera 1 tras 4 semanas.

### 6.1 Alternativa simple: factor por día

```
factor[dow] = media( asistentes / recomendado_regla )   sobre días válidos
factor[dow] = 1 + (factor[dow] − 1) × n_dow / (n_dow + k)   // shrinkage, k = 4
recomendado = max(1, round(regla × factor[dow]))
```

- Siete números explicables.
- Se acota el factor a `[0.5, 2.0]` para evitar extremos.
- Si el MAE no baja, se descarta.

### 6.2 Alternativa completa: ridge

Features permitidas:

- `dow` (one-hot, 6 columnas),
- `feriado`, `vispera_feriado`,
- `atenciones_previstas`, `duracion_media`,
- `personal_disponible` del mismo día de semana,
- `mes`, `tendencia_4_semanas`,
- `ratio_lavados_cambios`.

Split temporal 80/20, ridge con `RegresionLineal`, baseline = regla actual.
Telemetría `modelo = 'personal'`. Si no mejora, se conserva la regla.

### 6.3 Prohibiciones

- No se usan nombres, DNI ni datos personales.
- No se evalúa el desempeño individual.
- No se predice “quién” trabajará, solo cuántos.

---

## 7. Capa HTTP y UI

### 7.1 Controlador

`IaController::pronostico()` agrega:

```php
$dotacion = $this->dotacion->promesas(7);
$historico = $this->dotacion->historico(28);
$saludDotacion = $this->salud->dotacion(28);
```

`datosPronostico()` incluye `dotacion`, `historico_dotacion` y
`salud_dotacion` en el JSON.

### 7.2 Vista

En `resources/views/ia/pronostico.blade.php`, después de la tabla de demanda:

1. **KPIs:** máximo recomendado, faltante máximo, MAE y estado.
2. **Tabla de 7 días:** Fecha · Día · Atenciones · Duración · Recomendado ·
   Rango · Faltante · Origen.
3. **Tabla histórica:** Fecha · Recomendado · Asistentes · Error · Estado.
4. **Avisos:** badge Provisional/Cumple/Revisar, “datos demo” y “N días
   excluidos por cierre o dato incompleto”.
5. Sin botones de edición (solo consulta).

### 7.3 Convenciones

- `bg-surface`, `border-main`, `divide-main`, `text-primary`, `text-secondary`.
- Encabezados `text-secondary`, celdas `py-8`, wrapper `overflow-x-auto`.
- Modo oscuro y 390 px sin desborde.
- Sin `<script>` inline; no se necesita JS nuevo.

### 7.4 Integración con la tabla de demanda

La columna “Personal” existente se alimenta del mismo cálculo. Para evitar dos
números distintos:

- `PronosticoDemandaService::personalSugerido()` delega en `CalculoDotacion`.
- La vista puede usar `$dotacion` para pintar la columna, garantizando igualdad.
- `PronosticoDia::personal` se conserva por compatibilidad y se calcula con la
  nueva fórmula.

---

## 8. Operación y errores

- Caché del pronóstico: 30 min (ya existente).
- Caché de duración media: 30 min.
- Caché de promesas del panel: 30 min, invalidada al crear una promesa.
- `try/catch (\Throwable)` en el cálculo: log `ia.dotacion.fallo` y base.
- `IA_ACTIVO=false`: no se guardan promesas y la sección muestra el aviso del
  módulo apagado.
- Comando con salida: `Dotación: 7 días (2026-11-27 a 2026-12-03), 7 nuevas.`

---

## 9. Pruebas

### 9.1 Unitarias

- `tests/Unit/Ia/CalculoDotacionTest.php`: fórmula, redondeo, mínimo, máximo,
  capacidad desde config.

### 9.2 Feature

- `tests/Feature/DotacionTrabajadoresTest.php`:
  - 7 fechas desde mañana.
  - promesa inmutable.
  - faltante contra activos.
  - histórico excluye no laborables e incompletos.
  - salud Provisional / Cumple / Revisar.
  - `IA_ACTIVO=false` sin 500.
  - comando idempotente.
  - igualdad con `PronosticoDia::personal`.

### 9.3 Propiedades (`DotacionTrabajadoresPropertyTest.php`)

| # | Propiedad |
|---|---|
| 1 | La recomendación es ≥ 1 en día operativo. |
| 2 | La recomendación es un entero dentro de `[1, 99]`. |
| 3 | El rango contiene al recomendado y mide 2, salvo recorte en 0/99. |
| 4 | Más atenciones nunca reducen la recomendación. |
| 5 | Más trabajadores activos nunca aumentan el faltante. |
| 6 | Mismos insumos ⇒ misma recomendación (determinismo). |
| 7 | Días sin asistencia no entran al MAE. |
| 8 | Días con atenciones y 0 asistencias se marcan incompletos. |
| 9 | Sin historia no se lanza excepción y se usa la base. |
| 10 | La segunda llamada a `promesa()` no cambia la fila. |

Cada prueba con 100+ iteraciones y comentario
`// Feature: ia-dotacion-trabajadores, Property N: ...`.

---

## 10. Decisiones y alternativas

| Decisión | Alternativa descartada | Motivo |
|---|---|---|
| Regla base primero | Entrenar ridge desde el día 1 | No hay etiqueta de “dotación óptima”; la regla es medible y explicable |
| Pool único | Dos modelos (lavado/cambios) | El negocio confirmó que todos rotan |
| Promesa inmutable | Recalcular y sobrescribir | Se perdería la medición real del acierto |
| Asistentes derivados | Guardar `asistentes` en la tabla | Evita datos obsoletos si se corrige la asistencia |
| 12 h / 75 % | 8 h / 75 % | Decisión del negocio: jornadas corridas |
| Sin costo | Costo por hora | Fuera de alcance de la primera versión |
| Sin permiso nuevo | `ver-dotacion` | El panel ya está protegido por `ver-ia` |

---

## 11. Despliegue

1. `php artisan migrate`.
2. `php artisan config:clear`.
3. Programar el scheduler (`schedule:run` cada minuto) en el VPS.
4. Opcional: `php artisan ia:dotacion` para generar las primeras promesas.
5. Verificar `/ia/pronostico` con un usuario `ver-ia`.

No requiere variables de entorno nuevas: usa `IA_ACTIVO` y el bloque
`ia.personal`.
