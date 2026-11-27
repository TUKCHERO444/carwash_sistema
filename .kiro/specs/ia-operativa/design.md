# .kiro/specs/ia-operativa/design.md

# IA operativa — Diseño técnico

**Feature:** `ia-operativa`
**Requisitos:** `requirements.md` (misma carpeta)
**Namespace del módulo:** `App\Services\IA` (existente; ver §1.2)
**Sin dependencias nuevas.**

---

## 1. Arquitectura

### 1.1 Componentes

```
IaController
 ├─ tiempoEstimado()  ──► TiempoEstimadoService ──► RegresionLineal
 │                              │                        ▲
 │                              ├─ Cache 10 min          │
 │                              └─ Fallback               │
 └─ pronostico()      ──► PronosticoDemandaService ──► SerieTemporal
        │                       │                        ▲
        │                       ├─ Cache 30 min          │
        │                       └─ Fallback (media móvil)
        │
        └─ entrenar()   ──► ambos servicios + persistencia de métricas
```

### 1.2 Namespace y carpetas

`App\Services\IA` ya existe (`ChatbotService`, `GeminiService`,
`ChatbotContextoService`). **No crear `App\Services\Ia`**: en Windows/macOS es la misma
carpeta, pero en Linux (Render) son rutas distintas y PSR-4 falla al desplegar.

```
app/Services/IA/
  Estadistica.php
  Matriz.php
  RegresionLineal.php
  SerieTemporal.php
  DatasetEta.php          # features + cola histórica (extraído para testear)
  Demo/GeneradorHistorial.php
  Demo/TiempoBaseVehiculo.php
  TiempoEstimadoService.php
  PronosticoDemandaService.php
  Dto/EstimacionTiempo.php
  Dto/PronosticoDia.php
  Dto/MetricasModelo.php
```

### 1.3 Flujo de datos (Motor A)

```
lavados confirmados + detalle_servicios + asistencias
        │
        ▼
DatasetBuilder (en TiempoEstimadoService::dataset)
  - filtra estado/tiempo
  - calcula cola histórica (sweep line)
  - one-hot de tipo y bloque horario
  - estandariza con train
        │
        ▼
RegresionLineal::entrenar(X, y, λ)
  - XtX + λI  →  Cholesky  →  β
  - restricciones de signo + intercepto recalibrado
  - métricas en test temporal
        │
        ▼
Modelo en caché (10 min) + fila en ia_entrenamientos
        │
        ▼
estimar(tipo, servicios, cola, personal) → EstimacionTiempo
```

---

## 2. Base de datos

### 2.1 Sin cambios en tablas de negocio

No se alteran `lavados`, `detalle_servicios`, `asistencias` ni `servicios`. Todo lo
necesario ya existe.

### 2.2 Nueva tabla `ia_entrenamientos`

```php
// database/migrations/2026_11_24_000001_create_ia_entrenamientos_table.php
Schema::create('ia_entrenamientos', function (Blueprint $table) {
    $table->id();
    $table->string('modelo', 20);          // 'eta' | 'demanda'
    $table->timestamp('ejecutado_at');
    $table->unsignedInteger('n_muestras');
    $table->decimal('mae', 10, 4)->nullable();
    $table->decimal('rmse', 10, 4)->nullable();
    $table->decimal('r2', 8, 4)->nullable();
    $table->decimal('mape', 8, 4)->nullable();
    $table->decimal('mejora_baseline', 8, 4)->nullable();
    $table->json('parametros');            // β, α/β/γ/φ, umbrales, cortes
    $table->string('version_hash', 64);    // sha256 de datos + parámetros
    $table->timestamps();

    $table->index(['modelo', 'ejecutado_at']);
});
```

Modelo `App\Models\IaEntrenamiento` con `$fillable` y casts (`parametros => array`,
`ejecutado_at => datetime`). **No** es auditable: es telemetría del modelo, no una
entidad de negocio (no se agrega a `$modelos` de `AuditServiceProvider`).

### 2.3 Campo `nivel_suciedad` en `lavados`

```php
// database/migrations/2026_11_25_000001_add_nivel_suciedad_to_lavados_table.php
Schema::table('lavados', function (Blueprint $table) {
    $table->string('nivel_suciedad', 20)->default('normal')->after('estado');
});
```

- Valores: `limpio`, `normal`, `muy_sucio` (`Lavado::SUCIEDAD`).
- Se captura en el alta y la edición del ticket; por defecto `normal` para no romper
  integraciones ni filas históricas.
- Se usa como feature one-hot (referencia `limpio`) en `DatasetEta`.

### 2.4 Promesa de tiempo en el ticket

```php
// database/migrations/2026_11_26_000001_add_eta_estimado_to_lavados_table.php
Schema::table('lavados', function (Blueprint $table) {
    $table->unsignedInteger('eta_estimado_minutos')->nullable()->after('tiempo_atencion_minutos');
    $table->string('eta_origen', 40)->nullable()->after('eta_estimado_minutos');
    $table->dateTime('eta_estimado_at')->nullable()->after('eta_origen');
});
```

- Se guarda **una sola vez**, al registrar el ticket (no al confirmar), para medir la
  promesa original.
- `SaludModeloService` calcula `MAE_vivo = AVG(|real − estimado|)` sobre confirmados
  de los últimos 30 días y lo compara con el último MAE de entrenamiento.
- El seeder de demo rellena la promesa con el valor esperado y `eta_origen = demo`;
  la tarjeta muestra un aviso para no confundirla con una métrica real.
- Las mismas columnas `eta_estimado_minutos`, `eta_origen` y `eta_estimado_at` existen
  en `cambio_aceites`, con su propio modelo (`eta_cambio`).

---

## 3. Configuración `config/ia.php`

```php
return [
    'activo' => (bool) env('IA_ACTIVO', true),

    'eta' => [
        'lambda' => 1.0,
        'min_muestras_modelo' => 200,
        'min_muestras_limitado' => 40,
        'min_muestras_media' => 15,
        'percentil_recorte' => 0.99,
        'cache_segundos' => 600,
        'bloques_horarios' => [7, 10, 13, 16],   // cortes: 7-10, 10-13, 13-16, 16-20
        'tabla_base' => [                        // fallback con n < 15 (minutos)
            'default' => 40,
            1 => 30, 2 => 35, 3 => 45, 4 => 50,   // ids de tipos_vehiculo
        ],
        'restricciones_signo' => [
            'n_servicios' => 1,   // >= 0
            'precio' => 1,        // >= 0
            'cola' => 1,
            'finde' => 1,
            'suciedad_normal' => 1,
            'suciedad_muy_sucio' => 1,
            'personal' => -1,     // <= 0
            'trabajadores_asignados' => -1,
            'carga_por_trabajador' => 1,
        ],
        'niveles_suciedad' => ['limpio', 'normal', 'muy_sucio'],
    ],

    'demanda' => [
        'horizonte' => 7,
        'estacionalidad' => 7,
        'min_semanas_modelo' => 6,
        'cache_segundos' => 1800,
        'utilizacion' => 0.75,
        'minutos_turno' => 480,
        'feriados' => ['01-01', '05-01', '06-29', '07-28', '07-29', '08-30', '10-08', '11-01', '12-08', '12-25'],
        'semilla_bootstrap' => 20261125,
    ],

    'vehiculos' => [
        // Minutos base con suciedad normal (registro -> pago).
        'base' => [
            ['clave' => 'moto', 'minutos' => 15],
            ['clave' => 'hatchback', 'minutos' => 32],
            ['clave' => 'sedan compacto', 'minutos' => 35],
            ['clave' => 'crossover', 'minutos' => 38],
            ['clave' => 'sedan medio', 'minutos' => 40],
            ['clave' => 'station wagon', 'minutos' => 42],
            ['clave' => 'coupe', 'minutos' => 44],
            ['clave' => 'sedan ejecutivo', 'minutos' => 46],
            ['clave' => 'suv compacta', 'minutos' => 45],
            ['clave' => 'convertible', 'minutos' => 48],
            ['clave' => 'pickup doble', 'minutos' => 58],
            ['clave' => 'pickup', 'minutos' => 50],
            ['clave' => 'suv mediana', 'minutos' => 52],
            ['clave' => 'minivan', 'minutos' => 55],
            ['clave' => 'suv grande', 'minutos' => 60],
            ['clave' => 'van comercial', 'minutos' => 65],
        ],
        'fallback' => 40,
        'suciedad' => [
            'limpio_hasta' => 0.55,
            'normal_hasta' => 0.85,
            'extra_normal' => 8,
            'extra_sucio_min' => 18,
            'extra_sucio_max' => 32,
        ],
        'variabilidad' => 5,
        'flota' => [
            ['clave' => 'moto', 'peso' => 4],
            ['clave' => 'hatchback', 'peso' => 14],
            ['clave' => 'sedan compacto', 'peso' => 20],
            ['clave' => 'crossover', 'peso' => 10],
            ['clave' => 'sedan medio', 'peso' => 10],
            ['clave' => 'suv compacta', 'peso' => 10],
            ['clave' => 'suv mediana', 'peso' => 8],
            ['clave' => 'pickup simple', 'peso' => 6],
            ['clave' => 'pickup doble', 'peso' => 5],
            ['clave' => 'minivan', 'peso' => 5],
            ['clave' => 'suv grande', 'peso' => 4],
            ['clave' => 'van comercial', 'peso' => 4],
        ],
    ],

    'publico' => [
        'throttle' => '30,1',
        'max_servicios' => 6,
    ],
];
```

---

## 4. Núcleo matemático

### 4.1 `Estadistica`

```php
final class Estadistica
{
    public static function media(array $v): float;
    public static function desviacion(array $v, bool $muestral = true): float;
    public static function percentil(array $v, float $p): float;   // interpolación lineal
    public static function mediana(array $v): float;
    public static function mae(array $y, array $yHat): float;
    public static function rmse(array $y, array $yHat): float;
    public static function mape(array $y, array $yHat): float;     // ignora y = 0
    public static function r2(array $y, array $yHat): float;
    public static function r2Ajustado(float $r2, int $n, int $p): float;
}
```

Casos borde: arrays vacíos → `0.0` (nunca `NAN`/`INF`); desviación 0 → evitar división
por cero en la estandarización (se usa 1.0).

### 4.2 `Matriz`

```php
final class Matriz
{
    /** @param array<int, array<int, float>> $a */
    public static function cholesky(array $a): array;          // L tal que A = L·Lᵀ
    /** @param array<int, array<int, float>> $l */
    public static function resolverCholesky(array $l, array $b): array;
    /** @param array<int, array<int, float>> $a */
    public static function inversaSimetrica(array $a): array;  // vía Cholesky
    public static function multiplicar(array $a, array $b): array;
    public static function identidad(int $n, float $valor): array;
}
```

`cholesky` lanza `InvalidArgumentException` si la matriz no es definida positiva; el
servicio captura y cae al fallback (nunca 500).

### 4.3 `RegresionLineal`

```php
final class RegresionLineal
{
    /**
     * @param array<int, array<int, float>> $x   sin intercepto
     * @param array<int, float> $y
     * @param array<string, int> $restricciones  nombre de columna => +1|-1
     * @return array{
     *   beta: array<int, float>, beta0: float,
     *   medias: array<int, float>, desviaciones: array<int, float>,
     *   columnas: array<int, string>
     * }
     */
    public function entrenar(array $x, array $y, float $lambda, array $restricciones = []): array;

    public function predecir(array $modelo, array $x): float;

    /** @return array{mae: float, rmse: float, r2: float, mape: float} */
    public function evaluar(array $modelo, array $x, array $y): array;

    /** Intervalos bootstrap de la mejora frente a un baseline. */
    public function bootstrapMejora(array $erroresModelo, array $erroresBase, int $semilla, int $n = 1000): array;
}
```

**Algoritmo (centrado, sin penalizar el intercepto):**

1. `x̄j`, `sj` con el train; `z_ij = (x_ij − x̄j) / sj` (si `sj = 0` → 1).
2. `ȳ`; `yc_i = y_i − ȳ`.
3. `A = ZᵀZ + λI` (p×p), `b = Zᵀyc`.
4. `β = A⁻¹ b` por Cholesky.
5. Restricciones: `βj = max(0, βj)` si `+1`; `βj = min(0, βj)` si `−1`.
6. `β0 = ȳ − Σ βj·x̄j / sj` (recalibración tras el recorte).

**Errores estándar (aproximados):** `σ² = SSE/(n−p−1)`;
`se(βj) = sqrt(σ² · [A⁻¹]_jj / sj²)`; IC 95 % = `βj ± 1.96·se`. Se etiquetan como
aproximados en la UI.

**Predicción:** `ŷ = β0 + Σ βj · (x_j − x̄j)/sj`, luego `max(0, ŷ)`.

### 4.4 `SerieTemporal`

```php
final class SerieTemporal
{
    /**
     * @param array<int, float> $y  serie diaria sin huecos
     * @param array<int, int> $feriados  índices con feriado = 1
     */
    public function entrenar(array $y, int $m = 7, array $feriados = []): array;

    /** @return array<int, array{punto: float, inf80: float, sup80: float, inf95: float, sup95: float}> */
    public function pronosticar(array $modelo, int $horizonte): array;

    /** Backtest de origen rodante. @return array{mape: float, mae: float, detalle: array} */
    public function backtest(array $y, int $origenes = 14, int $horizonte = 7): array;

    public function predecirNaiveEstacional(array $y, int $h, int $m = 7): array;
    public function predecirMediaMovil(array $y, int $h, int $ventana = 7): array;
}
```

**Ecuaciones (aditivas, tendencia amortiguada):**

```
l_t = α(y_t − s_{t−m}) + (1−α)(l_{t−1} + φ·b_{t−1})
b_t = β(l_t − l_{t−1}) + (1−β)·φ·b_{t−1}
s_t = γ(y_t − l_{t−1} − φ·b_{t−1}) + (1−γ)·s_{t−m}
ŷ_{t+h} = l_t + (φ + … + φ^h)·b_t + s_{t+h−m}
```

Inicialización: `l_0 = media(y_1..y_m)`, `b_0 = (media(y_{m+1}..y_{2m}) − l_0)/m`,
`s_i = y_i − l_0`.

Rejilla: `α, β, γ ∈ {0.10…0.90}` (paso 0.10), `φ ∈ {0.80, 0.85, 0.90, 0.95, 1.00}`.
Son 3.645 combinaciones; se conserva la de menor SSE y, en empate, el menor φ
(más conservador). El paso 0.10 mantiene el coste por debajo de ~0.3 s en PHP sin
diferencia práctica frente a 0.05.

**Intervalos:** `σ = desviación muestral de los residuos del train`;
`z80 = 1.2816`, `z95 = 1.9600`. Se documenta como aproximación.

**Backtest:** para `origen = n − 1 … n − 14`, entrenar con `y[0..origen]`, pronosticar
`min(horizonte, n − origen)` y acumular errores. Comparar contra naive y media móvil.

---

## 5. Construcción de datasets

### 5.1 Dataset ETA

```php
$lavados = Lavado::query()
    ->where('estado', 'confirmado')
    ->whereNotNull('tiempo_atencion_minutos')
    ->where('tiempo_atencion_minutos', '>', 0)
    ->withCount('servicios')
    ->orderBy('atencion_inicio_at')
    ->get();
```

Todo el cálculo derivado (hora, día, cola, personal) se hace **en PHP**, no en SQL:
es portable entre MySQL, SQLite y PostgreSQL y testeable sin motor.

- `cola`: sweep line. Eventos `[timestamp, tipo, id]` con `tipo = +1` inicio,
  `-1` fin; ordenar por timestamp y, en empate, procesar los `-1` antes que los `+1`.
  Al procesar el bloque de inicios de un mismo instante, primero se incrementan todos
  y luego se asigna `cola[id] = activos`. Así la orden se cuenta a sí misma y el
  resultado es determinista.
- `personal`: `Asistencia::whereDate('fecha', $fecha)->count()`. Se precargan los
  conteos por fecha en un mapa (`pluck('total','fecha')`) para evitar N+1.
- `trabajadores_asignados`: conteo del pivote del ticket, normalizado a mínimo 1.
- `carga_por_trabajador`: `cola / max(1, personal)`.
- Recorte: `p99` de `tiempo_atencion_minutos` calculado sobre el train.

Codificación: `tipo_vehiculo` → one-hot con la primera categoría omitida (referencia);
`hora_bloque` → one-hot con la primera omitida; `nivel_suciedad` → one-hot con
`limpio` como referencia (`suciedad_normal`, `suciedad_muy_sucio`); `finde`,
`personal`, `trabajadores_asignados` y `carga_por_trabajador` numéricas.

### 5.2 Dataset demanda

```php
$porDia = Lavado::where('estado', 'confirmado')
    ->selectRaw('fecha, COUNT(*) as n')->groupBy('fecha')->pluck('n', 'fecha')
    ->union(CambioAceite::where('estado', 'confirmado')
        ->selectRaw('fecha, COUNT(*) as n')->groupBy('fecha')->pluck('n', 'fecha'));
```

Se recorre desde `min(fecha)` hasta `ayer` rellenando con 0, se marca `feriado` con
`config('ia.demanda.feriados')` y se descarta el día actual.

### 5.3 Generador de historia (solo demo)

`app/Services/IA/Demo/GeneradorHistorial.php` produce las órdenes sintéticas y
`TiempoBaseVehiculo.php` resuelve el estándar por carrocería desde
`config('ia.vehiculos.base')` (coincidencia por palabra clave, insensible a
tildes/mayúsculas).

```
minutos = base_tipo
        + 5.5·n_servicios
        + 8.0·cola
        + 4.0·finde
        + 1.2·(precio/50)
        + suciedad            # 55 % 0; 30 % +8; 15 % +18…32
        + 2.0·(cola/personal) # carga por trabajador
        + N(0, 5)
```

El seeder asigna a cada vehículo una carrocería (ciclo de flota con cobertura de
todos los tipos) y mantiene ese tipo en todas sus órdenes. El precio de la orden
sigue la regla real: `precio = tipo.precio + suma de servicios`.

La suciedad **declarada** en el ticket es una feature observada; la suciedad real
puede diferir y queda en el residuo. Así, la regla "más grande → más tiempo" se
cumple en promedio, no en cada orden.

---

## 6. Servicios

### 6.1 `TiempoEstimadoService`

```php
final class TiempoEstimadoService
{
    public function estimar(
        ?int $tipoVehiculoId,
        array $servicioIds,
        ?CarbonImmutable $ahora = null,
        string $nivelSuciedad = 'normal'
    ): EstimacionTiempo;

    /** @return array<string, EstimacionTiempo> */
    public function estimarLote(Collection $lavados, ?CarbonImmutable $ahora = null): array;

    public function obtenerModelo(): array;   // bundle: estrategia, modelo, parámetros, métricas

    public function entrenarYGuardar(): ?MetricasModelo;

    public function estrategia(int $n, float $mejora): string;  // política testeable

    // El dataset se delega en DatasetEta::construir().
}
```

- `estimar()` arma el vector con la cola viva y el personal de hoy. La cola cuenta
  solo órdenes **del día operativo** sin `atencion_fin_at`: una orden vieja sin cierre
  es un error operativo, no carga real. El nivel de suciedad por defecto es `normal`
  (el público no lo declara); el panel usa el del ticket.
- `estimarLote()` calcula un único contexto (cola/personal/bloque) y reutiliza el
  modelo para toda la página; el `Lavado` debe llegar con `servicios_count` y
  `nivel_suciedad`.
- Caché: `Cache::remember('ia.eta.modelo.v2', 600, fn () => $this->construirModelo())`.
- Estrategia: `n < 15` → base; mejora ≤ 0 → media histórica; `n ≥ 200` → modelo;
  `40 ≤ n < 200` → modelo con muestra limitada. La decisión se persiste en
  `ia_entrenamientos`.
- El rango es `± 1.28σ` (mínimo ±5 min) y el punto se redondea a múltiplos de 5.
- Nunca lanza: `try/catch (\Throwable)` → log + tabla base.

### 6.2 `PronosticoDemandaService`

```php
final class PronosticoDemandaService
{
    /** @return array{dias: PronosticoDia[], metodo: string, metricas: ?MetricasModelo, parametros: array, serie: array} */
    public function pronostico(int $horizonte = 7): array;

    /** @return array{fechas: string[], valores: float[]} */
    public function serie(): array;

    public function personalSugerido(float $atenciones, float $duracionMedia): int;

    public function entrenarYGuardar(int $horizonte = 7): ?MetricasModelo;
}
```

- Serie: lavados + cambios confirmados por fecha operativa. Las claves de fecha se
  normalizan a `Y-m-d` (en SQLite pueden venir con hora), se rellenan los huecos con
  0 y se excluye el día en curso.
- Si `n_dias < 6 semanas` → `metodo = "media móvil"` y banda ±1.28σ.
- Si el MAPE del backtest es peor que el naive estacional, se devuelve el naive como
  pronóstico (`metodo = "naive estacional"`) y se declara en la UI.
- El horizonte empieza **mañana** (7 días). Cada día incluye banda 80 %, personal
  sugerido y marca de feriado.
- `duracionMedia` = promedio real de `tiempo_atencion_minutos` de los últimos 90 días;
  si no hay, `config('ia.eta.tabla_base.default')`.
- Personal: `ceil(atenciones × duración / (minutos_turno × utilización))`.
- Caché: `Cache::remember('ia.demanda.pronostico.v1|7', 1800, ...)`.
- Métricas: se persisten en `ia_entrenamientos` (`modelo = 'demanda'`) con hash; se
  evita duplicar la fila si el hash no cambió y la última es reciente (< 1 h).
- Pantalla `/ia/pronostico` (gráfico con banda, tabla, KPIs y "Cómo se calcula") y
  tarjeta resumida en el dashboard para quien tenga `ver-ia`.

### 6.3 DTOs

```php
final class EstimacionTiempo
{
    public function __construct(
        public readonly int $minutos,
        public readonly int $minimo,
        public readonly int $maximo,
        public readonly string $origen,
        public readonly int $nMuestra,
        public readonly CarbonImmutable $actualizadoAt,
    ) {}

    public function toArray(): array;   // contrato exacto del endpoint
}

final class PronosticoDia
{
    public function __construct(
        public readonly string $fecha,       // Y-m-d
        public readonly string $diaSemana,   // "Sábado"
        public readonly float $atenciones,
        public readonly float $minimo,
        public readonly float $maximo,
        public readonly int $personal,
        public readonly bool $feriado,
    ) {}
}

final class MetricasModelo
{
    public function __construct(
        public readonly string $modelo,
        public readonly int $n,
        public readonly float $mae,
        public readonly float $rmse,
        public readonly float $r2,
        public readonly float $mape,
        public readonly float $mejora,
        public readonly array $parametros,
        public readonly string $hash,
    ) {}
}
```

### 6.4 `SaludModeloService`

```php
final class SaludModeloService
{
    /** @return array{disponible: bool, confiable: bool, n: int, minimo: int,
     *   mae: ?float, mae_entrenamiento: ?float, umbral: ?float,
     *   alerta: bool, desde: string} */
    public function eta(int $dias = 30): array;
}
```

- Filtra confirmados con `eta_estimado_minutos` y `tiempo_atencion_minutos` en los
  últimos N días.
- `confiable` exige `ia.eta.min_muestras_error` (20 por defecto); con menos, la
  tarjeta muestra “Provisional”.
- `alerta` si `mae > mae_entrenamiento × (1 + ia.eta.umbral_deriva)` y es confiable.
- La pantalla `/ia/pronostico` pinta la tarjeta “Salud del modelo”; el endpoint JSON
  incluye `salud_eta` y `salud_cambio`.

### 6.5 `TiempoCambioAceiteService`

```php
final class TiempoCambioAceiteService
{
    public function estimar(int $cantidadProductos, float $total, ?CarbonImmutable $ahora = null): EstimacionTiempo;

    /** @return array<int, EstimacionTiempo> */
    public function estimarLote(Collection $cambios, ?CarbonImmutable $ahora = null): array;

    public function entrenarYGuardar(): ?MetricasModelo;
}
```

- Modelo **separado** de lavados: el ticket pide productos, no servicios, y la
  distribución de duración es distinta.
- Features: `n_productos`, `total`, bloque horario, `cola`, `personal`,
  `trabajadores_asignados`, `carga_por_trabajador`, `finde`.
  Sin tipo de vehículo (el formulario de cambio no lo captura).
- Config `ia.cambio` (lambda, umbrales, tabla base 50 min, restricciones).
- Telemetría `modelo = 'eta_cambio'`; salud con `SaludModeloService::cambioAceite()`.
- Seeder `HistorialIaCambiosSeeder`: promesa demo, 1–2 trabajadores por ticket.

---

## 7. Capa HTTP

### 7.1 Rutas

```php
// routes/web.php — zona pública, junto a las páginas del sitio
Route::get('/tiempo-estimado', [IaController::class, 'tiempoEstimado'])
    ->middleware('throttle:30,1')   // literal: sobrevive a route:cache
    ->name('ia.tiempo-estimado');

// dentro del grupo Route::middleware(['auth'])->group(...)
Route::middleware('permission:ver-ia')->prefix('ia')->name('ia.')->group(function () {
    Route::get('/pronostico', [IaController::class, 'pronostico'])->name('pronostico');
    Route::get('/pronostico/datos', [IaController::class, 'datosPronostico'])->name('pronostico.datos');
    Route::post('/entrenar', [IaController::class, 'entrenar'])->name('entrenar');
});
```

Sin colisiones: no existe un resource `ia`. Aun así, las rutas estáticas van antes de
cualquier resource del bloque por convención del proyecto.

### 7.2 `IaController`

```php
public function tiempoEstimado(Request $request): JsonResponse
{
    $datos = $request->validate([
        'tipo_vehiculo' => ['nullable', 'integer', Rule::exists('tipos_vehiculo', 'id')],
        'servicios' => ['array', 'max:'.config('ia.publico.max_servicios')],
        'servicios.*' => ['integer', 'distinct', Rule::exists('servicios', 'id')->where('activo', true)],
    ]);

    $estimacion = $this->tiempo->estimar(
        isset($datos['tipo_vehiculo']) ? (int) $datos['tipo_vehiculo'] : null,
        $datos['servicios'] ?? []
    );

    return response()->json($estimacion->toArray())
        ->header('Cache-Control', 'public, max-age=60');
}
```

- Mensajes en español.
- `pronostico()` devuelve la vista con los datos ya calculados (sin segunda petición).
- `datosPronostico()` existe para recargar el gráfico sin refrescar la página.
- `entrenar()`: `Cache::forget(...)` + `entrenarYGuardar()` de ambos servicios;
  responde `back()` con flash `success` o `error`.

### 7.3 Respuesta pública

```json
{
  "minutos_estimados": 40,
  "rango": [33, 47],
  "origen": "modelo",
  "n_muestra": 812,
  "actualizado_at": "2026-11-24T20:15:00-05:00"
}
```

`actualizado_at` se serializa con `->toIso8601String()` (respeta `America/Lima`).

---

## 8. Interfaz

### 8.1 Calculadora pública

- Parcial: `resources/views/publica/partials/calculadora-tiempo.blade.php`.
- Se incluye en `publica/servicios.blade.php` después del grid de servicios.
- Recibe `$tiposVehiculo` y `$serviciosWeb` desde `PaginaInicioController::servicios()`
  (solo activos, con `id`, `nombre`, `precio`).
- Datos iniciales en un `<script>` **solo de datos** (`window.iaCalculadora = @json($variable)`)
  antes de `@vite`, conforme a la convención del proyecto.
  **Gotcha:** `@json` con un array literal multilínea se compila mal en este Blade;
  se calcula primero en `@php` y se pasa la variable. Igual con `@php(...)` inline:
  no se compila en esta versión; usar bloque `@php ... @endphp`.
- JS: `resources/js/ia/tiempo-estimado.js`. Registrado en `vite.config.js` y cargado
  con `@vite(['resources/js/ia/tiempo-estimado.js'])` al final del `@section('content')`.
- Estados: `idle`, `loading`, `ok`, `error`. `aria-live="polite"` en el resultado.
- Clases semánticas: `.bg-surface`, `.text-primary`, `.text-secondary`, `.border-main`,
  `.input-main`, `.label-main`.

### 8.2 Pantalla de pronóstico

- `resources/views/ia/pronostico.blade.php`, layout del panel.
- Gráfico con Chart.js (ya instalado): serie histórica sólida, pronóstico punteado y
  banda con `fill: '+1'`.
- Tabla de 7 días con celdas `py-6`/`py-8`, `overflow-x-auto`, sin paginación (7 filas).
- Bloque `<details>` "Cómo se calcula" con α, β, γ, φ, n, MAPE, baseline y fecha de
  entrenamiento.
- JS: `resources/js/ia/pronostico.js` + entrada en Vite.

### 8.3 Dashboard

- Tarjeta nueva en `resources/views/dashboard.blade.php`, condicionada a
  `@can('ver-ia')` y a que exista pronóstico.
- `DashboardController` inyecta `PronosticoDemandaService` y pasa `$pronosticoIa`
  (solo los 2 primeros días para la tarjeta).
- Estado vacío: "Aún no hay datos suficientes para pronosticar".

### 8.4 Cola de lavados

- `LavadoController@index` calcula un mapa `[lavado_id => hora_estimada]` en una sola
  llamada a `TiempoEstimadoService::estimarLote($lavados)`.
- La vista muestra la columna solo para `estado = 'pendiente'`.
- Si el servicio falla, la columna queda vacía; la tabla nunca se rompe.

---

## 9. Seguridad y privacidad

| Riesgo | Control |
|---|---|
| Abuso del endpoint público | `throttle:30,1` por IP |
| Datos personales | El endpoint no recibe ni devuelve PII; solo ids de catálogo |
| Inyección / mass assignment | Validación con `Rule::exists` y listas blancas |
| Fuga de información del negocio | La respuesta pública solo expone minutos, rango y n |
| Acceso al panel | `permission:ver-ia` + `auth` (HTML: redirect con error; JSON: 403, según `bootstrap/app.php`) |
| Errores internos | `try/catch`, log y fallback; nunca traza al cliente |
| CSRF | Rutas POST del panel dentro del grupo web con token |

---

## 10. Rendimiento

| Operación | Coste esperado | Mitigación |
|---|---|---|
| Dataset ETA (hasta 5.000 filas) | ~80 ms | Índice por `estado`, `atencion_inicio_at` |
| Cholesky p≈12 | < 1 ms | — |
| Grid Holt-Winters | 0.2–1 s | Caché 30 min; poda de combinaciones |
| Endpoint público | < 50 ms con caché | `Cache::remember` |
| Pronóstico en dashboard | < 5 ms con caché | Se cachea el resultado, no la vista |

El dashboard no debe entrenar en cada carga: la primera petición del día paga el
coste y el resto lee caché. Si la caché se pierde, el fallback responde igual.

---

## 11. Errores y observabilidad

```php
try {
    // ...
} catch (\Throwable $e) {
    Log::warning('ia.eta.fallo', ['error' => $e->getMessage()]);
    return $this->tablaBase(...);
}
```

- Nunca se registra PII en el log.
- `ia_entrenamientos` guarda el `version_hash` = `sha256(json(datos_normalizados) .
  json(parametros))`, lo que permite reproducibilidad y detección de cambios.
- Se registra `origen` usado en cada respuesta (contador en log, sin datos personales).

---

## 12. Estrategia de pruebas

### 12.1 Unitarias

| Archivo | Cubre |
|---|---|
| `tests/Unit/Ia/MatrizTest.php` | Cholesky con matriz conocida, matriz no definida positiva |
| `tests/Unit/Ia/RegresionLinealTest.php` | Recupera coeficientes exactos sin ruido; restricciones de signo; métricas |
| `tests/Unit/Ia/SerieTemporalTest.php` | Serie senoidal semanal → pronóstico; naive; backtest |
| `tests/Unit/Ia/EstadisticaTest.php` | Percentiles, MAPE con ceros, R² |

### 12.2 Integración

| Archivo | Cubre |
|---|---|
| `tests/Feature/IaTiempoEstimadoTest.php` | 200/422/429, contrato, sin PII, fallback con BD vacía |
| `tests/Feature/IaPronosticoTest.php` | 200 con permiso, 403 sin permiso, 7 filas, serie vacía |
| `tests/Feature/IaEntrenamientoTest.php` | Persistencia de métricas, hash reproducible |

### 12.3 Propiedades (`tests/Feature/IaOperativaPropertyTest.php`)

Cada una con 100+ iteraciones aleatorias y su etiqueta
`// Feature: ia-operativa, Property N: ...`:

1. **No negatividad:** toda estimación es ≥ 0 y ≤ 240.
2. **Monotonía en servicios:** agregar un servicio nunca reduce la estimación.
3. **Rango contiene al punto:** `minimo ≤ minutos ≤ maximo`.
4. **Redondeo:** `minutos % 5 === 0`.
5. **Determinismo:** misma entrada + mismo modelo → misma salida.
6. **Pronóstico no negativo:** todas las atenciones pronosticadas ≥ 0.
7. **Banda contiene al punto:** `inf80 ≤ punto ≤ sup80` y `inf95 ≤ sup80`.
8. **Reproducibilidad del hash:** mismo dataset + parámetros → mismo `version_hash`.
9. **Anti-fuga:** el set de features no incluye campos prohibidos.
10. **Fallback:** con `n = 0`, `origen = "estimación base"` y sin excepción.
11. **Suciedad:** a igual orden, `muy_sucio` nunca estima menos que `normal`, y
    `normal` nunca menos que `limpio`.

### 12.4 Regresión

- Ejecutar `HistorialIaSeeder` y verificar que los coeficientes recuperados están en
  tolerancia ±20 % (RF-DAT-03). Se marca como test `@group lento`.

### 12.5 Comandos

```bash
composer run test
npm run test          # solo si se agregan tests JS
vendor/bin/pint
```

---

## 13. Despliegue

1. `php artisan migrate` (solo crea `ia_entrenamientos`).
2. `php artisan db:seed --class=PermissionSeeder` (agrega `ver-ia`).
3. `php artisan config:clear` (nueva config).
4. Asignar `ver-ia` al rol deseado desde Roles (Administrador ya pasa por
   `Gate::before`).
5. `php artisan ia:entrenar` opcional; si no, el primer request entrena y cachea.
6. `npm run build` (nuevos módulos JS).

No requiere variables de entorno nuevas. `IA_ACTIVO=false` apaga el módulo y deja los
fallbacks visibles (útil para una demo controlada).

---

## 14. Decisiones y alternativas

| Decisión | Alternativa | Motivo |
|---|---|---|
| Ridge + Cholesky | Gradient descent | Solución exacta, p pequeño, sin hiperparámetros de optimización |
| Centrar X/y | Columna de intercepto penalizada | Evita penalizar el intercepto y simplifica la recalibración |
| Restricciones de signo | Modelo sin restricciones | Garantiza coherencia de dominio y propiedades testeables |
| Cálculo en PHP | SQL con `EXTRACT` | Portabilidad MySQL/SQLite/PostgreSQL y tests sin motor |
| Holt-Winters | ARIMA/Prophet | Menos datos, más robusto, cero dependencias |
| Caché de resultados | Persistir modelo en disco | Menos estado; los datos cambian a diario |
| `App\Services\IA` | `App\Services\Ia` | Colisión de carpetas en Windows/Linux |
| Tabla de telemetría | Solo logs | Evidencia académica y detección de deriva |

---

## 15. Preguntas abiertas

1. ¿El negocio registra la orden al llegar o al terminar? Hoy el flujo usa
   `created_at` como inicio; si cambia, el modelo debe reentrenarse y se documenta.
2. ¿Se incluirán `cambio_aceites` en el Motor A? En esta versión no: proceso distinto.
   Para demanda sí se suman.
3. ¿Se usará `fecha` o `created_at` para cambios de aceite? Se usa `fecha` (ver
   RF-DAT-05); confirmar con el dashboard antes de implementar.
