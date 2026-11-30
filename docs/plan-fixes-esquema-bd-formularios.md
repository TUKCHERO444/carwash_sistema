# Plan de correcciones: esquema BD ↔ formularios ↔ servidor

**Sistema:** carwash_sistema (Laravel 12 / PHP 8.2)
**Documento base:** `docs/analisis-esquema-bd-vs-formularios.md`
**Objetivo:** aplicar los fixes necesarios para que las tres capas (BD, formulario y servidor) acepten exactamente el mismo contrato, sin romper datos históricos ni restricciones de negocio deliberadas.

---

## 1. Principios de decisión

Antes de tocar código hay que distinguir tres tipos de desviación:

| Tipo | Ejemplo | Decisión |
|---|---|---|
| **Contrato roto** | El formulario permite 100 caracteres y la columna es `varchar(50)`; una acción de auditoría de 32 caracteres contra `varchar(30)`. | **Corregir** en la capa que se equivoca (normalmente formulario o longitud de columna). |
| **Restricción de negocio intencional** | Teléfono de 9 dígitos frente a `varchar(20)`; nombre de servicio de 50 frente a `varchar(100)`. | **Conservar** y documentar. No se “arregla” ampliando la app: la regla de negocio manda. |
| **Riesgo de integridad** | Importes sin tope; precios de venta tomados del request; correlativos por `max(id)+1`. | **Corregir en servidor** y cubrir con tests. |

**Regla de oro:** la BD define el límite físico; el servidor define la regla de negocio; el formulario refleja ambas. Nunca al revés. Si el formulario es más laxo que el servidor, es solo UX; si es más laxo que la BD, es un bug.

---

## 2. Matriz de fixes

| ID | Hallazgo | Fix | Prioridad | Tipo | Rompe datos existentes |
|---|---|---|---|---|---|
| F1 | H1 | Ampliar `registros_auditoria.accion` a `varchar(150)` | Alta | Migración | No |
| F2 | H2 | `maxlength=50` para el nombre del dueño en vehículos | Alta | Vista | No |
| F3 | H3 | Recalcular/validar `precio` y `total` en confirmación/edición de lavados | Alta | Servidor | No (puede exigir recargar tickets con precios viejos) |
| F4 | H4 | Recalcular el precio unitario de ventas/cambios desde `productos.precio_venta` | Media | Servidor | No |
| F5 | H5 | Poner `max:99999999.99` a todos los importes `decimal(10,2)` | Media | Validación + vistas | No |
| F6 | H6 | Migrar `marcas.foto` y `servicios.imagen` a `TEXT` | Media | Migración | No |
| F7 | H7 | Correlativos con tabla de secuencia y bloqueo | Media | Migración + servicio | No (backfill) |
| F8 | H8 | Alinear el formulario de clientes con la BD/servidor (DNI y apellidos opcionales) | Baja | Vista | No |
| F9 | H9 | Actualizar el DER | Baja | Documentación | No |
| F10 | RIESGO | Snapshot de precio en `detalle_servicios` (histórico inmutable) | Media (estructural) | Migración + servidor | Sí, con backfill |
| F11 | RIESGO | `distinct` en líneas de venta/cambio/lavado | Media | Validación | No |
| F12 | m1–m5 | Completar `maxlength`/`max` en formularios | Baja | Vistas | No |

> F10 es opcional a corto plazo, pero es la única forma de que un ticket pendiente conserve el precio con el que se cotizó si el catálogo cambia. F3 y F10 se complementan.

---

## 3. Fixes detallados

### F1 — Auditoría: ampliar `registros_auditoria.accion`

#### Contraste

| Capa | Hoy | Después |
|---|---|---|
| BD | `accion varchar(30) NOT NULL` | `accion varchar(150) NOT NULL` |
| Servidor | `PublicadorService` escribe `'publicó la página '.$nombre` (hasta 98) y `'publicó los ajustes de '.$clave` (hasta 83) | Las mismas acciones, pero la columna las admite |
| Formulario | No aplica | No aplica |

#### Por qué 150 y no 30

- Nombre de página máximo: 80 (`sitio_paginas.nombre`), prefijo 18 → 98.
- Clave de ajuste máximo: 60 (`sitio_ajustes.clave`), prefijo 23 → 83.
- Acciones actuales del sistema: máximo 22 (`anular compra recibida`).
- 150 deja margen para acciones futuras sin volver a migrar.

#### Migración

`database/migrations/2026_11_30_000003_widen_accion_in_registros_auditoria.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registros_auditoria', function (Blueprint $table) {
            $table->string('accion', 150)->change();
        });
    }

    public function down(): void
    {
        $expr = DB::getDriverName() === 'sqlite' ? 'LENGTH(accion)' : 'CHAR_LENGTH(accion)';

        $hayAccionesLargas = DB::table('registros_auditoria')
            ->whereRaw("{$expr} > 30")
            ->exists();

        if ($hayAccionesLargas) {
            throw new RuntimeException(
                'No se puede volver a varchar(30): existen acciones de más de 30 caracteres. '
                .'Limpie o archive esos registros antes de revertir.'
            );
        }

        Schema::table('registros_auditoria', function (Blueprint $table) {
            $table->string('accion', 30)->change();
        });
    }
};
```

> Laravel 12 no necesita `doctrine/dbal` para `change()`.

#### Test

`tests/Feature/Auditoria/AccionLongitudTest.php`:

```php
<?php

namespace Tests\Feature\Auditoria;

use App\Services\Sitio\SitioDefaults;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AccionLongitudTest extends TestCase
{
    use RefreshDatabase;

    public function test_las_acciones_de_publicacion_caben_en_la_columna(): void
    {
        $limite = 150;

        foreach (SitioDefaults::PAGINAS as $nombre) {
            $this->assertLessThanOrEqual(
                $limite,
                mb_strlen('publicó la página '.$nombre),
                "La acción para la página «{$nombre}» no cabe en la columna."
            );
        }

        foreach (['identidad', 'contacto', 'horario'] as $clave) {
            $this->assertLessThanOrEqual(
                $limite,
                mb_strlen('publicó los ajustes de '.$clave),
                "La acción para el ajuste «{$clave}» no cabe en la columna."
            );
        }
    }

    public function test_la_columna_admite_al_menos_150_caracteres(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            $this->markTestSkipped('La longitud de varchar solo se puede inspeccionar en MySQL.');
        }

        $columna = collect(Schema::getColumns('registros_auditoria'))
            ->firstWhere('name', 'accion');

        $this->assertStringContainsString('150', (string) $columna['type']);
    }
}
```

#### Rollback

La migración de bajada solo revierte si no hay acciones de más de 30 caracteres; de lo contrario lanza una excepción explicativa. Es preferible fallar a truncar historia de auditoría.

---

### F2 — Vehículos: nombre del dueño a 50

#### Contraste

| Capa | Hoy | Después |
|---|---|---|
| BD | `clientes.nombre varchar(50) NOT NULL` | Sin cambio |
| Servidor | `VehiculoController::reglasVehiculo()` → `max:50` | Sin cambio |
| Formulario | `maxlength="100"` | `maxlength="50"` + `data-length="50"` |

#### Cambio en vistas

`resources/views/vehiculos/create.blade.php` (bloque `nombre`):

```blade
<input
    type="text"
    id="nombre"
    name="nombre"
    value="{{ old('nombre') }}"
    required
    maxlength="50"
    data-length="50"
    data-filter="letters"
    ...
>
```

`resources/views/vehiculos/edit.blade.php`: añadir los mismos atributos (hoy no tiene `maxlength`) para que create y edit se comporten igual.

Si se extrae un componente compartido para “datos del dueño” (recomendado), el límite se declara una sola vez y se reutiliza en clientes, vehículos y tickets.

#### Test

Extender `tests/Feature/VehiculoCrudTest.php`:

```php
public function test_rechaza_nombre_de_dueno_mayor_a_50(): void
{
    $response = $this->actingAs($this->user)->post(route('vehiculos.store'), [
        'placa' => 'ABC123',
        'nombre' => str_repeat('A', 51),
    ]);

    $response->assertSessionHasErrors('nombre');
    $this->assertDatabaseCount('vehiculos', 0);
}
```

#### Criterio de aceptación

El HTML y el servidor rechazan en el mismo punto (51 caracteres) y el mensaje de error es visible en el formulario.

---

### F3 — Lavados: precio y total en confirmación/edición

#### Contraste

| Capa | Hoy | Después |
|---|---|---|
| BD | `lavados.precio/total decimal(10,2) NOT NULL` | Sin cambio |
| Servidor (alta) | Calcula `precio = tipo + Σ servicios` | Sin cambio |
| Servidor (confirmar/editar) | Guarda `precio`/`total` del request (`min:0`/`gt:0`) | Recalcula `precio`; valida `total` contra ese precio |
| Formulario | `precio` y `total` son `readonly`, salvo `total` con descuento manual | Sin cambio (el servidor deja de confiar) |

#### Regla de negocio

1. `precio` = `tipos_vehiculo.precio` + suma de servicios del ticket (catálogo actual).
2. `total` = importe cobrado; puede ser menor por descuento o hasta `1.18 × precio` por compatibilidad histórica.
3. Si el `precio` enviado no coincide con el calculado (±0.01), se rechaza con un mensaje que pide **recargar el ticket**. Esto evita confirmar con un precio viejo si el catálogo cambió y evita que un POST manipule la base.

#### Cambio en `LavadoController`

Añadir los imports que hoy no existen:

```php
use App\Services\TotalesService;
use Illuminate\Validation\ValidationException;
```

Inyectar `TotalesService`:

```php
public function __construct(
    private AsistenciaService $asistenciaService,
    private CajaService $cajaService,
    private ClienteVehiculoService $clienteVehiculoService,
    private PagoService $pagoService,
    private TotalesService $totalesService,
) {}
```

Añadir un helper para no duplicar la lógica entre `store`, `procesarConfirmacion` y `update`:

```php
/**
 * Calcula el precio base del lavado desde el catálogo y devuelve las líneas
 * de servicio normalizadas.
 *
 * @return array{precio: float, servicios: array{lineas: array<int, array{cantidad: int}>, total: float}}
 */
private function calcularPrecioBase(Request $request): array
{
    $tipo = TipoVehiculo::findOrFail($request->tipo_vehiculo_id);
    $servicios = $this->prepararServicios($request);

    return [
        'precio' => round((float) $tipo->precio + $servicios['total'], 2),
        'servicios' => $servicios,
    ];
}

/**
 * Valida que el precio base enviado coincida con el catálogo actual.
 */
private function validarPrecioBase(float $precioEnviado, float $precioCalculado): void
{
    if (abs(round($precioEnviado, 2) - round($precioCalculado, 2)) > TotalesService::TOLERANCIA) {
        throw ValidationException::withMessages([
            'precio' => 'El precio base no coincide con el catálogo actual. Recarga el ticket para recalcularlo antes de confirmar.',
        ]);
    }
}
```

En `procesarConfirmacion()`, **antes** del `try` y después de la validación:

```php
$calculo = $this->calcularPrecioBase($request);
$this->validarPrecioBase((float) $request->precio, $calculo['precio']);
$this->totalesService->validarCabecera((float) $request->total, $calculo['precio']);
$servicios = $calculo['servicios'];
```

Dentro de la transacción, usar `$calculo['precio']` en lugar de `$request->precio`, y eliminar el `$servicios = $this->prepararServicios($request)` interno (pasar `$servicios` por `use`):

```php
$lavado->update([
    // ...
    'precio' => $calculo['precio'],
    'total' => $request->total,
    // ...
]);
```

En `update()` hacer exactamente lo mismo. En `store()` se puede reutilizar `calcularPrecioBase()` para unificar, pero no es obligatorio.

#### Mensajes y UX

- Si el `precio` no coincide, el formulario debe mostrar el error en el campo `precio` y el usuario recarga (el JS de lavados ya recalcula al cambiar cualquier línea).
- Si el `total` supera el tope, `TotalesService` ya devuelve un mensaje con el máximo permitido.

#### Tests

Ampliar `tests/Feature/CoherenciaTotalesTest.php` o crear `tests/Feature/Lavado/CoherenciaTotalesLavadoTest.php`:

```php
public function test_confirmar_rechaza_precio_manipulado(): void
{
    // ticket pendiente con precio 50 y total 50
    // POST con precio 1 y total 1 → assertSessionHasErrors('precio')
}

public function test_confirmar_acepta_descuento_dentro_del_tope(): void
{
    // precio 50, total 40 → redirect; lavado.total = 40
}

public function test_confirmar_rechaza_total_sobre_el_tope(): void
{
    // precio 50, total 100 → assertSessionHasErrors('total')
}

public function test_editar_recalcula_precio(): void
{
    // update con precio manipulado → error; con precio correcto → guarda el calculado
}
```

#### Compatibilidad

- Tickets pendientes creados antes de un cambio de precio: al confirmar, el servidor detecta la diferencia y pide recargar. No se pierde el ticket; solo se obliga a re-cotizar.
- Si se quiere evitar esa recarga, implementar F10 (snapshot de precios).

---

### F4 — Ventas y cambios: precio unitario desde el catálogo

#### Contraste

| Capa | Hoy | Después |
|---|---|---|
| BD | `detalle_ventas.precio_unitario`, `cambio_productos.precio` `decimal(10,2)` | Sin cambio |
| Servidor | Usa el precio del request (`gt:0`) y solo valida coherencia interna | Recalcula desde `productos.precio_venta`; rechaza producto sin precio |
| Formulario | La UI muestra el precio como texto; el hidden se genera desde el carrito | Sin cambio |

#### Regla de negocio

- El precio de una línea de venta/cambio es el `productos.precio_venta` vigente.
- El descuento se aplica solo en la cabecera (`total`), no por línea.
- Si un producto comercial no tiene `precio_venta` (dato legado), se bloquea la operación con un error claro en vez de guardar `NULL`/0.

#### Implementación compartida

Añadir a `App\Services\TotalesService` (los `use` van al inicio del archivo; `ValidationException` ya está importado):

```php
use App\Models\Producto;
use Illuminate\Validation\ValidationException;

/**
 * Recalcula las líneas usando el precio de venta del catálogo.
 *
 * @param  list<array<string, mixed>>  $items
 * @return list<array<string, mixed>>
 */
public function normalizarLineasConCatalogo(
    array $items,
    string $precioKey = 'precio_unitario',
    string $totalKey = 'subtotal'
): array {
    $productos = Producto::whereIn('id', collect($items)->pluck('producto_id'))
        ->get(['id', 'nombre', 'precio_venta'])
        ->keyBy('id');

    return collect($items)->map(function (array $item) use ($productos, $precioKey, $totalKey) {
        $producto = $productos->get((int) $item['producto_id']);

        if (! $producto || $producto->precio_venta === null || (float) $producto->precio_venta <= 0) {
            throw ValidationException::withMessages([
                'productos' => 'El producto "'.($producto->nombre ?? $item['producto_id'])
                    .'" no tiene un precio de venta vigente. Actualízalo en el catálogo antes de continuar.',
            ]);
        }

        $precio = round((float) $producto->precio_venta, 2);
        $cantidad = (int) $item['cantidad'];

        return array_merge($item, [
            $precioKey => $precio,
            $totalKey => round($cantidad * $precio, 2),
        ]);
    })->values()->all();
}
```

#### `VentaController::store()`

Reemplazar:

```php
$lineas = $this->totalesService->normalizarLineas($request->productos, 'precio_unitario', 'subtotal');
```

por:

```php
$lineas = $this->totalesService->normalizarLineasConCatalogo(
    $request->productos,
    'precio_unitario',
    'subtotal'
);
```

El resto del flujo (suma, `validarIgualdad`, `validarCabecera`, stock) no cambia. Si el request trae un `subtotal` calculado con otro precio, `validarIgualdad` devuelve 422 en `subtotal`; si el request está manipulado solo en `precio_unitario` pero el `subtotal` es coherente con el catálogo, el precio enviado se ignora y se guarda el del catálogo.

#### `CambioAceiteController`

Reemplazar las tres apariciones de:

```php
$lineasDetalle = $this->totalesService->normalizarLineas($request->productos);
```

por:

```php
$lineasDetalle = $this->totalesService->normalizarLineasConCatalogo(
    $request->productos,
    'precio',
    'total'
);
```

En `store()` se usa el resultado para calcular `precio`/`total`; en `confirmar/editar` se mantiene `validarIgualdad($request->precio, $sumaDetalle, 'precio')` y `validarCabecera($request->total, $sumaDetalle)`. Si el catálogo cambió y el formulario quedó viejo, la igualdad falla y pide recargar.

#### Tests

Ampliar `tests/Feature/CoherenciaTotalesTest.php`:

```php
public function test_venta_ignora_precio_unitario_manipulado_y_usa_catalogo(): void
{
    // producto con precio_venta 35
    // POST precio_unitario 1, subtotal 2, total 2
    // → 422 en subtotal (la suma del catálogo es 70) y no se crea venta
}

public function test_venta_guarda_el_precio_del_catalogo(): void
{
    // POST precio_unitario 1, subtotal 70, total 70
    // → redirect; detalle_ventas.precio_unitario = 35
}

public function test_cambio_usa_precio_del_catalogo(): void
{
    // POST productos[0][precio] = 1, total coherente con 35
    // → guarda cambio_productos.precio = 35
}
```

#### Compatibilidad

- La UI no permite editar el precio unitario; el cambio no afecta al usuario normal.
- Si en el futuro se quiere precio libre por línea, habrá que añadir una columna `precio_autorizado`/`descuento_linea` y una regla explícita; no reutilizar `precio_unitario`.

---

### F5 — Topes de importes

#### Contraste

| Capa | Hoy | Después |
|---|---|---|
| BD | `decimal(10,2)` → máximo `99 999 999.99`; `decimal(8,2)` → `999 999.99` | Sin cambio |
| Servidor | Varias reglas `numeric` sin `max` | Todas con `max` |
| Formulario | Varios `number` sin `max` | Todos con `max` |

#### Constante compartida

`app/Support/Limites.php`:

```php
<?php

namespace App\Support;

final class Limites
{
    /** Máximo de decimal(10,2). */
    public const DECIMAL_10_2 = '99999999.99';

    /** Máximo de decimal(8,2). */
    public const DECIMAL_8_2 = '999999.99';
}
```

#### Reglas a modificar

| Archivo | Campo | Regla nueva |
|---|---|---|
| `ProductoController::reglasPrecio()` | `precio_compra`, `precio_venta` | `max:'.Limites::DECIMAL_10_2` |
| `ServicioController::reglas()` | `precio` | `max:'.Limites::DECIMAL_10_2` |
| `TipoVehiculoController` | `precio` | `max:'.Limites::DECIMAL_10_2` |
| `CajaController::registrarEgreso()` | `monto` | `max:'.Limites::DECIMAL_10_2` |
| `PagoService::reglas()` | `monto_{codigo}` | `max:'.Limites::DECIMAL_10_2` |
| `VentaController::store()` | `subtotal`, `total`, `productos.*.precio_unitario`, `productos.*.subtotal` | `max:'.Limites::DECIMAL_10_2` |
| `LavadoController` (confirmar/update) | `precio`, `total` | `max:'.Limites::DECIMAL_10_2` |
| `CambioAceiteController` | `precio`, `total`, `productos.*.precio`, `productos.*.total` | `max:'.Limites::DECIMAL_10_2` |
| `TrabajadorController` | `pago_diario` | Ya tiene `max:999999.99`; usar `Limites::DECIMAL_8_2` por claridad |
| `CompraController` | `detalle.*.costo_unitario` | Ya tiene `max:9999999.99`; mantener (regla de negocio) |

> **Interacción con el tope de cabecera:** `TotalesService::validarCabecera` permite `total ≤ 1.18 × suma`. Si la suma se acerca a `99 999 999.99`, el 1.18 podría superar la columna. El `max` de `total` actúa como límite físico final; si se quiere evitar el 422 genérico, limitar la suma de líneas a `DECIMAL_10_2 / 1.18` en la validación de la venta. Para el volumen real del negocio no es un problema, pero conviene dejarlo documentado.

#### Vistas

Añadir `max` a los inputs numéricos:

| Vista | Campo | Atributo |
|---|---|---|
| `productos/create.blade.php`, `edit.blade.php` | `precio_compra`, `precio_venta` | `max="99999999.99"` |
| `servicios/create.blade.php`, `edit.blade.php` | `precio` | `max="99999999.99"` |
| `tipos-vehiculo/create.blade.php`, `edit.blade.php` | `precio` | `max="99999999.99"` |
| `caja/partials/modal-egreso.blade.php` | `monto` | `max="99999999.99"` |
| `ventas/create.blade.php` | `subtotal`, `total` | `max="99999999.99"` |
| `lavados/confirmar.blade.php`, `edit.blade.php` | `precio`, `total` | `max="99999999.99"` |
| `cambio-aceite/confirmar.blade.php`, `edit.blade.php` | `precio`, `total` | `max="99999999.99"` |

#### Tests

- `tests/Feature/ProductoPrecioTest.php`: `1e12` → 422 en `precio_venta`.
- `tests/Feature/CoherenciaTotalesTest.php`: `total = 1e12` → 422.
- `tests/Feature/Lavado/...`: `total = 1e12` → 422.
- `tests/Feature/Caja...`: `monto = 1e12` → 422.

---

### F6 — Fotos de marcas y servicios a `TEXT`

#### Contraste

| Capa | Hoy | Después |
|---|---|---|
| BD | `marcas.foto varchar(255)`, `servicios.imagen varchar(255)` | `TEXT` |
| Servidor | Guarda `secure_url` de Cloudinary | Sin cambio |
| Formulario | `image` ≤ 2 MB | Sin cambio |

#### Migración

`database/migrations/2026_11_30_000004_widen_fotos_catalogo.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('marcas', function (Blueprint $table) {
            $table->text('foto')->nullable()->change();
        });

        Schema::table('servicios', function (Blueprint $table) {
            $table->text('imagen')->nullable()->change();
        });
    }

    public function down(): void
    {
        $expr = DB::getDriverName() === 'sqlite' ? 'LENGTH(%s)' : 'CHAR_LENGTH(%s)';

        $marcaLarga = DB::table('marcas')
            ->whereRaw(sprintf($expr, 'foto').' > 255')
            ->exists();

        $servicioLargo = DB::table('servicios')
            ->whereRaw(sprintf($expr, 'imagen').' > 255')
            ->exists();

        if ($marcaLarga || $servicioLargo) {
            throw new RuntimeException(
                'No se puede volver a varchar(255): hay URLs de imagen de más de 255 caracteres.'
            );
        }

        Schema::table('marcas', function (Blueprint $table) {
            $table->string('foto', 255)->nullable()->change();
        });

        Schema::table('servicios', function (Blueprint $table) {
            $table->string('imagen', 255)->nullable()->change();
        });
    }
};
```

#### Alternativa

Si se prefiere no usar `TEXT`, `varchar(500)` es suficiente para Cloudinary y coincide con `categorias.imagen`/`equipo_web.foto`. En ese caso, añadir `max:500` en la validación del request no aplica (el campo es un archivo, no una URL), pero sí en `foto_url` de equipo.

#### Tests

- `tests/Feature/MarcaCloudinaryTest.php`: mock de Cloudinary que devuelva una URL de 300 caracteres; assert que se guarda completa.
- `tests/Feature/ServicioCloudinaryTest.php`: ídem.

---

### F7 — Correlativos robustos

#### Contraste

| Capa | Hoy | Después |
|---|---|---|
| BD | `ventas.correlativo` UNIQUE, `devoluciones_venta.correlativo` UNIQUE | Sin cambio |
| Servidor | `max(id)+1` (VTA/DEV) y `max(origen_id)` (CMP/AJU/INV) sin bloqueo | Secuencia con `lockForUpdate` |
| Formulario | No aplica | No aplica |

#### Diseño

Tabla `secuencias`:

| Columna | Tipo | Restricción |
|---|---|---|
| `clave` | varchar(10) | PK (`VTA`, `DEV`, `CMP`, `AJU`, `INV`) |
| `ultimo` | bigint unsigned | default 0 |
| timestamps | — | — |

Servicio `App\Services\CorrelativoService`:

```php
<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class CorrelativoService
{
    /**
     * Devuelve el siguiente correlativo con formato PREFIJO-0001.
     * Debe ejecutarse dentro de la transacción que crea el documento.
     */
    public function siguiente(string $clave, int $longitud = 4): string
    {
        return DB::transaction(function () use ($clave, $longitud) {
            DB::table('secuencias')->insertOrIgnore([
                'clave' => $clave,
                'ultimo' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $fila = DB::table('secuencias')
                ->where('clave', $clave)
                ->lockForUpdate()
                ->first();

            $siguiente = ((int) $fila->ultimo) + 1;

            DB::table('secuencias')
                ->where('clave', $clave)
                ->update(['ultimo' => $siguiente, 'updated_at' => now()]);

            return $clave.'-'.str_pad((string) $siguiente, $longitud, '0', STR_PAD_LEFT);
        });
    }
}
```

#### Migración y backfill

```php
Schema::create('secuencias', function (Blueprint $table) {
    $table->string('clave', 10)->primary();
    $table->unsignedBigInteger('ultimo')->default(0);
    $table->timestamps();
});

DB::table('secuencias')->insert([
    ['clave' => 'VTA', 'ultimo' => (int) DB::table('ventas')->max('id'), 'created_at' => now(), 'updated_at' => now()],
    ['clave' => 'DEV', 'ultimo' => (int) DB::table('devoluciones_venta')->max('id'), 'created_at' => now(), 'updated_at' => now()],
]);
```

Para `CMP`, `AJU` e `INV`, calcular el máximo desde `movimientos_kardex.origen_id` con el prefijo correspondiente:

```php
$max = DB::table('movimientos_kardex')
    ->where('fuente', 'compra')
    ->where('origen_id', 'like', 'CMP-%')
    ->max('origen_id');

$ultimo = $max ? (int) substr($max, 4) : 0;
```

#### Reemplazos

- `VentaController::store()`: `app(CorrelativoService::class)->siguiente('VTA')`.
- `DevolucionVentaController::store()`: `siguiente('DEV')`.
- `DevolucionVentaController::registrarVentaSustituta()`: `siguiente('VTA')`.
- `KardexService::siguienteCorrelativoCompra/Ajuste/Inventario()`: delegar en `CorrelativoService` (`CMP`, `AJU`, `INV`), conservando los métodos públicos para no romper llamadas.

#### Tests

`tests/Feature/CorrelativosTest.php`:

```php
public function test_genera_correlativos_secuenciales_y_unicos(): void
{
    $servicio = app(CorrelativoService::class);

    $a = $servicio->siguiente('VTA');
    $b = $servicio->siguiente('VTA');

    $this->assertSame('VTA-0001', $a);
    $this->assertSame('VTA-0002', $b);
    $this->assertNotSame($a, $b);
}

public function test_no_duplica_correlativos_en_ventas_sucesivas(): void
{
    // crear 5 ventas y assert count(distinct correlativo) = 5
}
```

La prueba de concurrencia real requiere dos conexiones; se puede dejar como prueba manual o con un job paralelo. El `lockForUpdate` + PK de `secuencias` elimina la carrera.

---

### F8 — Formulario de clientes alineado con la BD

#### Decisión

La BD y el servidor ya admiten DNI y apellidos nulos; los tickets crean clientes solo con nombre. El CRUD es la única capa que los exige. **Fix recomendado:** quitar `required` del formulario, no endurecer la BD.

| Capa | Hoy | Después |
|---|---|---|
| BD | `dni`, `apellido_paterno`, `apellido_materno` NULL | Sin cambio |
| Servidor | `nullable` para los tres | Sin cambio |
| Formulario | `required` + asterisco rojo | Opcionales, con textos “Opcional” |

#### Cambio en `clientes/create.blade.php`

- Quitar `required` de `dni`, `apellido_paterno`, `apellido_materno`.
- Quitar el `<span class="text-red-500">*</span>` de sus labels.
- Mantener `maxlength`. Añadir `data-length` (recorte) en los campos de longitud máxima; usar `data-validate-length` **solo** en los campos de longitud exacta (DNI 8, teléfono 9).
- Cambiar la ayuda a “Opcional. Si lo completas, debe tener 8 dígitos.” / “Opcional.”

#### `clientes/edit.blade.php`

Añadir los mismos `maxlength`/`data-length` que create (hoy no los tiene). No hace falta `required` porque el servidor ya valida.

#### Alternativa (no recomendada)

Si el negocio decide que el DNI y los apellidos son obligatorios en el CRUD:

1. Cambiar `ClienteController::validationRules()` a `required`.
2. Migración `clientes.dni NOT NULL` y apellidos `NOT NULL`.
3. Ajustar los flujos de tickets (`ClienteVehiculoService`) para exigir DNI.
4. Evaluar el impacto en clientes históricos sin DNI.

Es un cambio de alcance mayor y contradice la operación actual de tickets; por eso se recomienda la opción de formulario.

#### Tests

`tests/Feature/ClienteCrudTest.php`:

```php
public function test_crea_cliente_solo_con_nombre(): void
{
    $this->actingAs($this->user)->post(route('clientes.store'), [
        'nombre' => 'Juan',
    ])->assertRedirect();

    $this->assertDatabaseHas('clientes', ['nombre' => 'Juan', 'dni' => null]);
}
```

---

### F9 — Actualizar el DER

#### Problema

`docs/diagrama-entidad-relacion.md` describe un esquema anterior. Correcciones mínimas:

1. `clientes.nombre` → `NOT NULL`; `clientes.placa` → eliminada.
2. `vehiculos` → PK `placa varchar(7)`; `cliente_id` FK; `vin` unique.
3. `lavados` → `vehiculo_id varchar(7)` FK a `vehiculos.placa`, `tipo_vehiculo_id` FK a `tipos_vehiculo.id`; eliminar `metodo_pago`/`monto_*`; añadir `nivel_suciedad`, `eta_*`, `caja_id`.
4. `productos.precio_venta` → nullable; `categoria_id`/`marca_id` → NOT NULL RESTRICT.
5. Añadir `proveedores`, `compras`, `detalle_compras`, `pagos`, `metodos_pago`, `movimientos_kardex`, `ajustes_inventario`, `detalle_ajustes_inventario`, `devoluciones_venta`, `detalle_devoluciones_venta`, `registros_auditoria`, `sitio_*`, `equipo_web`, `ia_*`, `customer_user_links`, `one_time_tokens`, `social_identities`, `carritos`, `carrito_items`.
6. `trabajadores` → `dni char(8) unique`, apellidos, `foto text`, `pago_diario decimal(8,2)`.
7. `users` → `status`, `password_changed_at`, `failed_attempts`, `locked_until`, `last_login_at`.
8. `registros_auditoria.auditable_id` → `varchar(50)`; `accion` → `varchar(150)` (después de F1).

#### Proceso sugerido

- Regenerar el documento desde el esquema real con un script de introspección (`Schema::getColumns`, `Schema::getIndexes`, `Schema::getForeignKeys`) y revisar manualmente.
- Añadir al inicio del documento: “Última migración aplicada: `2026_11_30_000005`”.
- No mantener dos fuentes de verdad: si el DER no se actualiza automáticamente, al menos enlazar cada tabla a su migración.

---

### F10 — Snapshot de precios en `detalle_servicios` (opcional estructural)

#### Problema

`detalle_servicios` guarda solo `servicio_id` y `cantidad`. El precio del servicio se lee del catálogo actual. Si el precio cambia:

- El desglose de un ticket histórico muestra el precio nuevo.
- Al confirmar/editar un ticket pendiente, el servidor recalcula con el precio nuevo (F3) y puede pedir recargar.

`cambio_productos` y `detalle_ventas` ya guardan precio; lavados es la excepción.

#### Cambios

1. Migración:
   - `detalle_servicios.precio_unitario decimal(10,2) nullable after servicio_id`.
   - `detalle_servicios.subtotal decimal(10,2) nullable after precio_unitario`.
   - `lavados.precio_tipo_vehiculo decimal(10,2) nullable after tipo_vehiculo_id`.
2. Backfill:
   - `detalle_servicios.precio_unitario = servicios.precio` para filas existentes.
   - `subtotal = cantidad × precio_unitario`.
   - `lavados.precio_tipo_vehiculo = tipos_vehiculo.precio`.
3. `LavadoController::prepararServicios()`:
   - Devolver `['cantidad','precio_unitario','subtotal']`.
   - Al crear, guardar el precio actual del catálogo en el pivote.
   - Al confirmar/editar, para un `servicio_id` que ya existe en el pivote, conservar su `precio_unitario`; para uno nuevo, usar el precio actual.
4. `Lavado::servicios()`: añadir `->withPivot('cantidad', 'precio_unitario', 'subtotal')`.
5. `DetalleServicio`: agregar `precio_unitario` y `subtotal` a `$fillable`; casts `decimal:2`.
6. `Lavado`: agregar `precio_tipo_vehiculo` a `$fillable` y `$casts` (`decimal:2`).
7. `precio` del lavado = `precio_tipo_vehiculo` (snapshot) + suma de `subtotal` del pivote.
8. `total` = request (descuento) validado contra ese `precio`.

#### Por qué es la solución definitiva

- Un ticket pendiente conserva el precio con el que se cotizó.
- El desglose histórico no cambia si el catálogo sube o baja.
- F3 deja de necesitar el “recarga el ticket” en la mayoría de casos; solo aplica cuando el usuario agrega un servicio nuevo.

#### Coste

- Migración con backfill (seguro, solo agrega columnas).
- Cambios en `LavadoController`, modelo `DetalleServicio`, vistas de ticket/show y reportes que hoy leen `servicio->precio`.
- Tests de “precio congelado” después de cambiar el catálogo.

> Se recomienda implementarlo después de F3 y F5, en una fase separada, para no mezclar el fix de validación con el cambio de modelo.

---

### F11 — Líneas duplicadas: `distinct`

#### Problema

- `VentaController` no exige `distinct` en `productos.*.producto_id`; la BD no tiene unique. Un POST manipulado puede vender dos veces el mismo producto en la misma venta.
- `CambioAceiteController` no exige `distinct`; el `sync()` deduplica silenciosamente (la última línea gana), lo que puede ocultar un error.
- `detalle_servicios` sí tiene unique y el servidor deduplica por `keyBy`.

#### Fix inmediato (sin migración)

Añadir `distinct`:

```php
// VentaController
'productos.*.producto_id' => ['required', 'integer', 'exists:productos,id', 'distinct', new ProductoVendible],

// CambioAceiteController
'productos.*.producto_id' => ['required', 'integer', 'exists:productos,id', 'distinct', new ProductoVendible],

// LavadoController
'servicios.*.servicio_id' => ['required', 'integer', 'exists:servicios,id', 'distinct'],
```

La UI ya suma cantidades, así que el usuario normal no cambia de comportamiento. Un request manipulado recibe 422 con un mensaje claro.

#### Fix definitivo (opcional, requiere limpieza)

Añadir `UNIQUE(venta_id, producto_id)` en `detalle_ventas`, pero antes:

1. Detectar duplicados con `GROUP BY venta_id, producto_id HAVING COUNT(*) > 1`.
2. Consolidar cantidades y recalcular `subtotal` (misma lógica que `TotalesService`).
3. Recién entonces crear el unique.

No hacerlo en la misma migración sin backup: puede haber datos históricos con duplicados legítimos.

---

### F12 — Completar límites en formularios

Sin cambiar la lógica del servidor, alinear el HTML con las reglas existentes:

| Vista | Campo | Cambio |
|---|---|---|
| `productos/create.blade.php`, `edit.blade.php` | `nombre` | `maxlength="150" data-length="150"` |
| `productos/create.blade.php`, `edit.blade.php` | `precio_compra`, `precio_venta` | `max="99999999.99"` |
| `marcas/create.blade.php`, `edit.blade.php` | `nombre` | `maxlength="150"` |
| `marcas/create.blade.php`, `edit.blade.php` | `descripcion` | Ya tiene `maxlength="100"` |
| `clientes/edit.blade.php` | `dni` | `maxlength="8" data-length="8" data-validate-length="8"` |
| `clientes/edit.blade.php` | `nombre`, `apellido_paterno`, `apellido_materno` | `maxlength="50" data-length="50"` |
| `clientes/edit.blade.php` | `telefono` | `maxlength="9" data-length="9" data-validate-length="9"` |
| `vehiculos/edit.blade.php` | `placa` | `maxlength="7" data-length="7"` (la regla admite 6-7; no usar `data-validate-length`) |
| `vehiculos/edit.blade.php` | `dni` / `telefono` | `maxlength="8" data-validate-length="8"` / `maxlength="9" data-validate-length="9"` |
| `vehiculos/edit.blade.php` | `nombre` | `maxlength="50" data-length="50"` |
| `vehiculos/edit.blade.php` | `marca`, `modelo`, `serie`, `motor`, `vin` | `maxlength="100"` |
| `vehiculos/edit.blade.php` | `color` | `maxlength="50"` |
| `caja/partials/modal-egreso.blade.php` | `descripcion` | `maxlength="500"` |
| `caja/partials/modal-egreso.blade.php` | `monto` | `max="99999999.99"` |
| `ventas/create.blade.php` | `observacion` | `maxlength="500"` |
| `ventas/create.blade.php` | `subtotal`, `total` | `max="99999999.99"` |
| `cambio-aceite/create.blade.php`, `edit.blade.php`, `confirmar.blade.php` | `descripcion` | `maxlength="1000"` |
| `cambio-aceite/confirmar.blade.php`, `edit.blade.php` | `precio`, `total` | `max="99999999.99"` |
| `lavados/confirmar.blade.php`, `edit.blade.php` | `precio`, `total` | `max="99999999.99"` |
| `servicios/create.blade.php`, `edit.blade.php` | `precio` | `max="99999999.99"` |
| `tipos-vehiculo/create.blade.php`, `edit.blade.php` | `precio` | `max="99999999.99"` |
| `resources/js/compras/detalle.js` | `cantidad` | `max="999999"` (server) |
| `resources/js/compras/detalle.js` | `costo` | `max="9999999.99"` (server) |

> No se propone añadir `maxlength` a campos `TEXT` que el servidor limita a 500/1000: si se quiere consistencia total, hacerlo; si no, el servidor ya protege.

---

## 4. Lo que NO se debe cambiar (restricciones intencionales)

| Elemento | BD | App | Decisión |
|---|---|---|---|
| `clientes.telefono` | `varchar(20)` | 9 dígitos | **Mantener 9** (celular Perú). La BD admite más por compatibilidad. |
| `servicios.nombre` | `varchar(100)` | `max:50` | **Mantener 50** (UI y catálogo). |
| `tipos_vehiculo.nombre` | `varchar(100)` | `max:30` | **Mantener 30**. |
| `users.name` | `varchar(255)` | `max:20` | **Mantener 20** (panel interno). |
| `roles.name` | `varchar(255)` | `max:20` | **Mantener 20**. |
| `cajas.monto_inicial` | `decimal(10,2)` | `max:10000` | **Mantener 10000** (control de riesgo). |
| `egresos_caja.tipo_pago` manual | 4 valores | 2 (`efectivo`,`yape`) | **Mantener 2** en caja chica; compras usan transferencia/tarjeta. Documentar. |
| `proveedores.ruc` | `char(11)` | `starts_with:20` | **Mantener** (solo persona jurídica). |
| `productos.precio_venta` | NULL | NULL si consumo interno | **Mantener** (invariante de negocio). |
| `clientes.dni` | NULL | NULL | **Mantener** (tickets sin DNI). |
| `compras.fecha` | `date` | sin restricción de futuro | **Mantener** por ahora; evaluar `before_or_equal:today` si el negocio lo pide. |
| `detalle_servicios` sin precio | — | — | **Corregir con F10** si se quiere histórico inmutable; no es un bug de validación. |
| `pago_diario` default 50 | default 50 | validación `required` | **Mantener** el default para seeds/inserciones directas; el formulario siempre lo envía. |

---

## 5. Orden de implementación

### Fase 1 — Correcciones no destructivas (1 sprint)

| Paso | Fix | Comando/verificación |
|---|---|---|
| 1 | F1 migración `accion` | `php artisan migrate` |
| 2 | F2 `vehiculos/create` y `edit` | Revisar HTML; test de 51 caracteres |
| 3 | F5 topes de importes | `php artisan test --filter=Coherencia` |
| 4 | F8 formulario clientes | Test “cliente solo con nombre” |
| 5 | F12 límites HTML | Revisión manual + `npm run build` |
| 6 | F11 `distinct` | Tests de líneas duplicadas |

### Fase 2 — Correcciones de lógica (1 sprint)

| Paso | Fix | Verificación |
|---|---|---|
| 7 | F3 lavados | Tests de precio manipulado, descuento y tope |
| 8 | F4 ventas/cambios | Tests de precio de catálogo |
| 9 | F6 fotos a TEXT | Tests de Cloudinary con URL larga |
| 10 | F7 correlativos | Tests de secuencia y unicidad |

### Fase 3 — Estructural y documentación

| Paso | Fix | Verificación |
|---|---|---|
| 11 | F10 snapshot de servicios | Test “precio congelado” |
| 12 | F9 DER | Revisión contra `Schema::getColumns` |
| 13 | Limpieza de duplicados en ventas + unique (opcional) | Script de detección y consolidación |

### Comandos de cierre

```powershell
composer run test          # PHPUnit, SQLite en memoria
npm run test               # Vitest, property tests
vendor/bin/pint            # Formato
php artisan migrate --force
```

---

## 6. Criterios de aceptación globales

1. **Ningún formulario permite enviar más de lo que la columna soporta** (longitud, precisión, nulabilidad).
2. **Toda regla `numeric` de dinero tiene `max`** y coincide con la precisión de la columna (`decimal(10,2)` → `99999999.99`; `decimal(8,2)` → `999999.99`).
3. **Ningún controlador guarda un importe de cabecera o línea sin recalcularlo o validarlo** contra el catálogo o contra el detalle.
4. **Los correlativos no dependen de `max(id)`** y no pueden colisionar en concurrencia.
5. **Las acciones de auditoría caben en la columna** y hay test que lo verifica.
6. **Las migraciones de bajada fallan de forma explícita** antes de truncar datos.
7. **`composer run test` y `npm run test` en verde**; los tests nuevos cubren cada fix.
8. **El DER coincide con el esquema final** o está marcado como histórico.

---

## 7. Riesgos y mitigaciones

| Riesgo | Probabilidad | Mitigación |
|---|---|---|
| Un ticket pendiente con precio viejo no se puede confirmar tras F3 | Media | Mensaje claro “recarga el ticket”; implementar F10 para eliminarlo. |
| Un usuario legítimo usaba precio libre por línea en ventas | Baja | La UI no lo permitía; si el negocio lo necesita, añadir una regla explícita y auditoría. |
| La migración `change()` de `accion` falla en MySQL por índice | Baja | Laravel 12 lo maneja; probar en una copia de la BD antes de producción. |
| El backfill de `secuencias` se equivoca y repite un correlativo | Baja | Insertar la fila con `ultimo = max(id)` y probar con datos reales; el unique de `ventas.correlativo` actúa como red. |
| `TEXT` en `marcas.foto` rompe algún reporte que asumía 255 | Muy baja | Buscar usos de `foto`/`imagen`; son URLs, no índices. |
| F10 requiere tocar reportes que leen `servicio->precio` | Media | Hacerlo en fase separada; dejar `servicio->precio` como fallback si el pivote es null. |

---

## 8. Anexo: resumen de archivos a tocar

| Fix | Archivos |
|---|---|
| F1 | `database/migrations/2026_11_30_000003_widen_accion_in_registros_auditoria.php`, `tests/Feature/Auditoria/AccionLongitudTest.php` |
| F2 | `resources/views/vehiculos/create.blade.php`, `resources/views/vehiculos/edit.blade.php`, `tests/Feature/VehiculoCrudTest.php` |
| F3 | `app/Http/Controllers/LavadoController.php`, `tests/Feature/CoherenciaTotalesTest.php` o `tests/Feature/Lavado/CoherenciaTotalesLavadoTest.php` |
| F4 | `app/Services/TotalesService.php`, `app/Http/Controllers/VentaController.php`, `app/Http/Controllers/CambioAceiteController.php`, `tests/Feature/CoherenciaTotalesTest.php` |
| F5 | `app/Support/Limites.php`, `ProductoController`, `ServicioController`, `TipoVehiculoController`, `CajaController`, `PagoService`, `VentaController`, `LavadoController`, `CambioAceiteController`, vistas de precios |
| F6 | `database/migrations/2026_11_30_000004_widen_fotos_catalogo.php`, `tests/Feature/MarcaCloudinaryTest.php`, `tests/Feature/ServicioCloudinaryTest.php` |
| F7 | `database/migrations/2026_11_30_000005_create_secuencias_table.php`, `app/Services/CorrelativoService.php`, `VentaController`, `DevolucionVentaController`, `KardexService`, `tests/Feature/CorrelativosTest.php` |
| F8 | `resources/views/clientes/create.blade.php`, `resources/views/clientes/edit.blade.php`, `tests/Feature/ClienteCrudTest.php` |
| F9 | `docs/diagrama-entidad-relacion.md` |
| F10 | Migración de columnas, `app/Http/Controllers/LavadoController.php`, `app/Models/DetalleServicio.php`, vistas `lavados/show` y `lavados/ticket`, reportes |
| F11 | `VentaController`, `CambioAceiteController`, `LavadoController` |
| F12 | Vistas listadas en la sección F12, `resources/js/compras/detalle.js` |

---

## 9. Nota final

Este plan no busca “hacer que la BD acepte todo”, sino que **cada capa respete el contrato de la otra**:

- Si la BD es más amplia por compatibilidad histórica, la app puede ser más estricta (restricción de negocio) siempre que lo documente.
- Si la app es más amplia que la BD, es un bug: se corrige en el servidor y se refleja en el formulario.
- Si el formulario es más amplio que el servidor, es un bug de UX: se corrige en la vista.
- Los datos históricos no se truncan ni se borran: las migraciones fallan explícitamente antes de destruir información.

Con F1–F8 y F11–F12 se eliminan los incumplimientos duros. F10 es la evolución natural para que el histórico de lavados sea tan inmutable como el de ventas y cambios de aceite.

