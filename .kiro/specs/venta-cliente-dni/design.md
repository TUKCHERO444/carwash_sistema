# .kiro/specs/venta-cliente-dni/design.md

# Venta con cliente por DNI o cliente genérico — Diseño técnico

**Requisitos:** `requirements.md`
**Depende de:** `VentaController`, `ClienteController`, `ClienteConsultaService`,
`DataNormalizer`, `DniApiService`, `config/navegacion`, `resources/js/ventas`.

---

## 1. Hallazgos que condicionan el diseño

1. `resources/views/ventas/create.blade.php` **no tiene cliente**: solo productos,
   totales, pagos y observación.
2. La tabla `ventas` **no tiene `cliente_id`**; hay que agregarla.
3. `Cliente.dni` es **unique** y nullable; el DNI genérico `00000001` es válido
   como clave única.
4. `ClienteConsultaService::porDni()` ya prioriza local y cae a la API, pero
   cuando el cliente es local **no devuelve `cliente_id`**. Hay que agregarlo.
5. Ya existe `GET /consulta-dni` (`tickets.consultarDni`) bajo `acceso-ventas`.
   Se puede reutilizar para la búsqueda sin crear otro endpoint de lectura.
6. El formulario de venta se envía completo por POST; el bloque de cliente debe
   vivir **dentro del `<form>`** para enviar el `cliente_id` oculto.
7. Hay 12 pruebas que hacen `POST ventas.store` sin cliente; habrá que
   actualizarlas.

---

## 2. Modelo de datos

### 2.1 Migración `ventas.cliente_id`

```php
Schema::table('ventas', function (Blueprint $table) {
    $table->foreignId('cliente_id')
        ->nullable()
        ->after('user_id')
        ->constrained('clientes')
        ->restrictOnDelete();
});
```

- **Nullable** para ventas históricas y pruebas que crean `Venta::create`
  directamente.
- **Obligatorio en la aplicación** para ventas nuevas (`store`).
- `restrictOnDelete`: no se puede borrar un cliente con ventas; el genérico se
  protege además en el controlador.
- Backfill en la misma migración **solo si ya existen ventas**:
  1. Buscar/crear el cliente `00000001`.
  2. `UPDATE ventas SET cliente_id = ? WHERE cliente_id IS NULL`.
  - En una base nueva no hay ventas, así que la migración no crea el genérico;
    lo hace `ClienteGenericoSeeder`.
  - En una base con ventas históricas, evita que queden huérfanas.

### 2.2 Modelo `Venta`

- Agregar `cliente_id` a `$fillable`.
- Relación:
  ```php
  public function cliente(): BelongsTo
  {
      return $this->belongsTo(Cliente::class);
  }
  ```

### 2.3 Cliente genérico

En `App\Models\Cliente`:

```php
public const DNI_GENERICO = '00000001';

public static function generico(): self
{
    return static::firstOrCreate(
        ['dni' => self::DNI_GENERICO],
        ['nombre' => 'Cliente genérico'],
    );
}

public function esGenerico(): bool
{
    return $this->dni === self::DNI_GENERICO;
}
```

- `firstOrCreate` garantiza el botón aunque el seeder no haya corrido.
- Si ya existe con otro nombre, no se sobrescribe.
- Seeder `ClienteGenericoSeeder`:
  - `firstOrCreate` por DNI.
  - Llamado desde `DatabaseSeeder` después de `ClienteSeeder`.
  - Idempotente.

### 2.4 Datos demo y fábrica

- `VentaFactory`: `'cliente_id' => Cliente::factory()`.
- `VentaSeeder`: asigna un cliente aleatorio; si no hay, usa
  `Cliente::generico()`.
- `DatabaseSeeder`: agregar `ClienteGenericoSeeder` antes de `VentaSeeder`.

---

## 3. Flujo funcional

```
[Nueva venta]
    │
    ├─ DNI (opcional)
    │    ├─ Buscar → local → API
    │    ├─ Existe → seleccionar cliente
    │    └─ No existe → alta inline → seleccionar
    │
    └─ Botón "Cliente genérico" → seleccionar 00000001
    │
    ▼
Hidden cliente_id
    │
    ▼
POST /ventas (cliente_id requerido)
    │
    ▼
Venta + detalle + pagos + stock (flujo actual)
```

### 3.1 Estados del bloque

| Estado | UI | `cliente_id` |
|---|---|---|
| Inicial | DNI + Buscar + Genérico | vacío |
| Encontrado | Nombre + DNI + Cambiar | real |
| No encontrado | Alta inline con DNI fijo | vacío hasta guardar |
| Guardando | Spinner/disabled | vacío |
| Genérico | “Cliente genérico · 00000001” | genérico |
| Error | Mensaje inline | vacío |

---

## 4. Backend

### 4.1 Reutilizar la consulta de DNI

`GET /consulta-dni?dni=12345678` (`tickets.consultarDni`, `acceso-ventas`).

Extender `ClienteConsultaService::porDni()`:

```php
if ($cliente !== null) {
    return [
        'cliente_id' => $cliente->id,
        'numero' => $cliente->dni,
        'nombres' => $cliente->nombre,
        'apellido_paterno' => $cliente->apellido_paterno,
        'apellido_materno' => $cliente->apellido_materno,
        'nombre_completo' => $cliente->nombre_completo,
        'telefono' => $cliente->telefono,
        'registrado' => true,
    ];
}
```

- El resto de consumidores ignora la clave extra.
- Si no es local, se devuelve la respuesta de la API (sin `cliente_id`).
- El JS decide: si hay `cliente_id`, selecciona; si no, muestra alta.

### 4.2 Alta de cliente desde la venta

Ruta nueva, **antes** del resource de ventas:

```php
Route::post('/ventas/cliente', [VentaClienteController::class, 'store'])
    ->name('ventas.cliente.store');
```

Dentro del grupo `auth` + `permission:acceso-ventas`.

Validación:

```php
'dni' => ['required', 'digits:8', 'regex:/^[0-9]{8}$/'],
'nombre' => ['required', 'string', 'max:50', ...],
'apellido_paterno' => ['nullable', 'string', 'max:50', ...],
'apellido_materno' => ['nullable', 'string', 'max:50', ...],
'telefono' => ['nullable', 'string', 'max:20', ...],
```

- Normalizar con `DataNormalizer`.
- Si `dni === Cliente::DNI_GENERICO`, devolver `Cliente::generico()`.
- Si el DNI ya existe, devolver el existente (200), no error.
- Si no, `Cliente::create` y devolver:
  ```json
  { "cliente": { "id": 12, "dni": "12345678", "nombre_completo": "..." } }
  ```
- Errores 422 con el formato estándar de Laravel.

### 4.3 Store de venta

Agregar a la validación:

```php
'cliente_id' => ['required', 'integer', 'exists:clientes,id'],
```

Mensaje:

> “Selecciona un cliente por DNI o usa el cliente genérico.”

`Venta::create([... 'cliente_id' => $request->cliente_id])`.

Si falta, no se descuenta stock ni se registra pago (la validación ocurre antes).

### 4.4 `create()` de venta

Pasar:

```php
$clienteGenerico = Cliente::generico();
return view('ventas.create', compact('metodosPago', 'catalogoProductos', 'clienteGenerico'));
```

Así el botón funciona incluso si el seeder no corrió.

### 4.5 Protección del genérico

En `ClienteController::update()` y `destroy()`:

```php
if ($cliente->esGenerico()) {
    return back()->with('error', 'El cliente genérico no se puede modificar ni eliminar.');
}
```

- También se puede excluir de listados/reportes de clientes.
- Si se borra por SQL, `Cliente::generico()` lo recrea.

### 4.6 Ventas históricas

La migración backfillea `cliente_id` nulo al genérico **solo si la tabla
`ventas` ya tiene filas**. En una base nueva no crea el genérico; de eso se
encarga `ClienteGenericoSeeder` y `Cliente::generico()`. En una base con ventas
históricas, la migración evita que queden huérfanas.

---

## 5. Frontend

### 5.1 Blade

Dentro de `<form id="form-venta">`, antes de “Buscar producto”:

- Card **Cliente**.
- Input `#cliente-dni` (8 dígitos, `inputmode="numeric"`).
- Botón `#btn-buscar-cliente`.
- Botón `#btn-cliente-generico`.
- `<input type="hidden" name="cliente_id" id="cliente_id">`.
- Área `#cliente-estado` con `aria-live="polite"`.
- Panel `#cliente-alta` (oculto) con nombres, apellidos, teléfono y
  “Guardar y usar”.
- Chip de seleccionado con “Cambiar”.

Datos para JS:

```blade
<script>
    window.ventaCliente = {
        generico: @json($clienteGenerico->only(['id', 'dni', 'nombre_completo'])),
        urls: {
            buscar: @json(route('tickets.consultarDni')),
            crear: @json(route('ventas.cliente.store')),
        },
        oldClienteId: @json(old('cliente_id')),
    };
</script>
```

### 5.2 JS

Crear `resources/js/ventas/cliente.js`:

- `initClienteVenta()`.
- Buscar: fetch GET, normaliza, estados, render.
- Alta: fetch POST con CSRF, maneja 422, selecciona.
- Genérico: asigna el ID y muestra el chip.
- `cambiar`: limpia el estado y el hidden.
- Guardia de submit: si no hay `cliente_id`, muestra error y enfoca el bloque.
- Sin lógica inline en Blade.
- Importar desde `resources/js/ventas/create.js` (sin nueva entrada Vite) o
  registrar una entrada propia; se prefiere importar para no duplicar.

### 5.3 Detalle, ticket y listado

- `ventas/show.blade.php`: fila **Cliente** con nombre + DNI.
- `ventas/ticket.blade.php`:
  - cliente real: `Cliente: {nombre_completo} · DNI {dni}`;
  - cliente genérico: solo `Cliente: Cliente genérico` (sin `00000001`);
  - mantener el ancho de la nota de venta y la impresión.
- `ventas/index.blade.php`: **no** se agrega columna Cliente.
- `VentaController@show` y `@ticket`: eager load `cliente`.

Ejemplo de línea en el ticket:

```
Cliente: Juan Pérez · DNI 12345678
Cliente: Cliente genérico
```

---

## 6. Seguridad y errores

| Caso | Respuesta |
|---|---|
| Sin `acceso-ventas` | 403 / redirección |
| DNI inválido | 422, mensaje de formato |
| DNI no encontrado y API caída | Alta manual, sin 500 |
| DNI duplicado | Devuelve el existente |
| DNI genérico en alta | Devuelve el genérico |
| `cliente_id` inexistente | 422 `exists` |
| Cliente eliminado con ventas | `restrict` + aviso claro |
| Cliente genérico editado/eliminado | Bloqueado |
| Doble clic en guardar | Idempotente |

---

## 7. Pruebas

### 7.1 Nuevas

- `ClienteGenericoSeederTest`: idempotencia y DNI.
- `VentaClienteTest`:
  - formulario muestra el bloque,
  - búsqueda encontrada/no encontrada,
  - alta de cliente,
  - duplicado devuelve existente,
  - genérico funciona,
  - venta sin cliente rechazada,
  - venta con cliente real/genérico guarda `cliente_id`,
  - detalle muestra el cliente,
  - ticket real muestra nombre + DNI,
  - ticket genérico muestra solo “Cliente genérico”, sin `00000001`,
  - permisos.
- `VentaClientePropertyTest` (opcional): DNI normalizado, idempotencia.
- `ClienteGenericoProtegidoTest`: update/destroy bloqueados.
- Migración/backfill: ventas históricas quedan con genérico.

### 7.2 Regresión

- Actualizar 12 pruebas que envían `ventas.store`:
  - `CoherenciaTotalesTest` (7)
  - `KardexTest` (2)
  - `ProductoConsumoInternoNoVendibleTest` (2)
  - `StockAgotadoAlertaTest` (1)
- `VentaFactory` con cliente.
- `VentaSeeder` con cliente.
- `composer run test`, `npm run test`, `npm run build`, Pint.

---

## 8. Despliegue

```powershell
php artisan migrate
php artisan db:seed --class=ClienteGenericoSeeder
php artisan config:clear
php artisan view:clear
npm run build
```

- La migración backfillea ventas históricas.
- El seeder es idempotente; se puede correr en producción sin duplicar.
- No hay permiso nuevo: se reutiliza `acceso-ventas`.
- No cambia el flujo de caja/stock/pagos.

---

## 9. Decisiones confirmadas

| Tema | Decisión |
|---|---|
| Nombre del genérico | **Cliente genérico** |
| DNI del genérico | **00000001** |
| Cliente en la venta | **Obligatorio** (real o genérico) |
| Borrado | **`restrictOnDelete`**; el genérico además bloqueado |
| Listado de ventas | **Sin columna**; solo detalle y ticket |
| Reportes de clientes | **Excluir al genérico** (hoy no aparece en `topClientes` porque ese reporte solo suma lavados/cambios; si se agrega un reporte por cliente de ventas, filtrar `dni = 00000001`) |
| Datos en el ticket | **Nombre + DNI** para cliente real |
| Genérico en el ticket | Solo **“Cliente genérico”**, sin DNI |

No quedan decisiones bloqueantes para implementar.
