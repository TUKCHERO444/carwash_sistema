# Importación de fotos del catálogo a Cloudinary

**Comando:** `php artisan catalogo:importar-fotos`
**Fecha de ejecución:** 27/11/2026
**Resultado:** 30 productos + 15 servicios + 15 marcas + 10 trabajadores con imagen (70/70), todas las URLs responden HTTP 200.

## Qué hace

1. Lee `asignacion-productos.csv`, `asignacion-servicios.csv`, `asignacion-marcas.csv` y `asignacion-trabajadores.csv` de `Downloads/carwash-imagenes`.
2. Verifica que el `id` y el nombre (o DNI) del CSV coincidan con el registro en la base.
3. Sube la imagen a Cloudinary con la ruta:

```
carwash/productos/<categoria>/<slug>
carwash/servicios/<grupo>/<slug>
carwash/marcas/<slug>
carwash/trabajadores/<dni>
```

4. Guarda el `secure_url` en `productos.foto`, `servicios.imagen`, `marcas.foto` o `trabajadores.foto`.
5. Escribe un respaldo JSONL con el valor anterior y el nuevo de cada registro.

No modifica stock, precios, categorías ni ningún otro campo.

## Uso

```bash
# Simulación: muestra qué subiría, sin tocar Cloudinary ni la BD
php artisan catalogo:importar-fotos --dry-run

# Solo un tipo de registro
php artisan catalogo:importar-fotos --solo=productos
php artisan catalogo:importar-fotos --solo=servicios
php artisan catalogo:importar-fotos --solo=marcas
php artisan catalogo:importar-fotos --solo=trabajadores

# Reemplazar imágenes ya asignadas
php artisan catalogo:importar-fotos --force

# Otra carpeta de origen
php artisan catalogo:importar-fotos --ruta="D:\fotos\catalogo"
```

## Idempotencia

Si el registro ya tiene `foto`/`imagen`, se omite salvo que se use `--force`. Una segunda ejecución en modo simulación reportó **70 omitidos, 0 errores**.

## Reutilización en `migrate:fresh --seed`

Las URLs no viven en el seeder ni se vuelven a subir: se guardan en un **manifiesto versionado**:

```
database/seeders/data/fotos-catalogo.json
```

```json
{
  "generado": "2026-11-27T15:22:44-05:00",
  "productos": {
    "Aceite Motor 5W-30 Sintético": "https://res.cloudinary.com/.../aceite-motor-5w-30-sintetico.jpg"
  },
  "servicios": {
    "Pulido de Faros": "https://res.cloudinary.com/.../pulido-de-faros.jpg"
  },
  "marcas": {
    "Fram": "https://res.cloudinary.com/.../marcas/fram.png"
  },
  "trabajadores": {
    "43470684": "https://res.cloudinary.com/.../trabajadores/43470684.jpg"
  }
}
```

- `ProductoSeeder`, `ServicioSeeder`, `MarcaSeeder` y `TrabajadorSeeder` usan el trait `Database\Seeders\Concerns\UsaFotosCatalogo`.
- El trait lee el JSON por nombre exacto (o DNI en trabajadores); **no hace llamadas a Cloudinary ni a Internet**.
- Los productos y marcas usan `updateOrCreate`, por lo que resembrar no duplica.
- `TrabajadorSeeder` usa un roster fijo de 10 DNIs para que el manifiesto sea determinista.
- Si el manifiesto no existe o un registro no está en él, el campo se deja como está (null en un fresh).

### Regenerar el manifiesto

Cuando cambien las fotos asignadas en la base:

```bash
php artisan catalogo:exportar-fotos
```

Escribe el JSON con todas las URLs actuales de `productos.foto`, `servicios.imagen`, `marcas.foto` y `trabajadores.foto` (30 + 15 + 15 + 10 en el catálogo demo).

### Flujo completo

```bash
# 1) Subir/asignar fotos (una vez o cuando se agreguen nuevas)
php artisan catalogo:importar-fotos

# 2) Exportar las URLs al manifiesto que leerán los seeders
php artisan catalogo:exportar-fotos

# 3) Recrear la base conservando las fotos
php artisan migrate:fresh --seed
```

Verificado sobre una base SQLite temporal: tras `migrate:fresh --seed`, **30/30 productos**, **15/15 servicios**, **15/15 marcas** y **10/10 trabajadores** quedaron con URL de Cloudinary.

> Si se renombra un producto o servicio en el seeder, hay que actualizar la clave del manifiesto (lo más simple es ejecutar `catalogo:exportar-fotos` después de corregir los datos).

## Respaldo y reversión

Los respaldos quedan en:

```
storage/app/importaciones/fotos-catalogo-YYYYMMDD-His.jsonl
```

Cada línea contiene:

```json
{"tipo":"producto","id":1,"nombre":"Aceite Motor 5W-30 Sintético","anterior":null,"nueva":"https://res.cloudinary.com/..."}
```

Para revertir un registro se puede volver a dejar el valor `anterior` (normalmente `null`) y, si se desea, eliminar el asset de Cloudinary con su `public_id`.

## Verificación realizada

- `productos` con foto: 30/30.
- `servicios` con imagen: 15/15.
- `marcas` con logo PNG: 15/15.
- `trabajadores` con retrato: 10/10.
- Comprobación HTTP de las 70 URLs: 70/70 con estado 200.
- `--dry-run` posterior: 70 omitidos, 0 errores.

## Archivos

- `app/Console/Commands/ImportarFotosCatalogo.php`
- `app/Console/Commands/ExportarFotosCatalogo.php`
- `database/seeders/Concerns/UsaFotosCatalogo.php`
- `database/seeders/ProductoSeeder.php` / `ServicioSeeder.php` / `MarcaSeeder.php` / `TrabajadorSeeder.php`
- `database/seeders/data/fotos-catalogo.json`
- `tests/Feature/SeederFotosCatalogoTest.php`
- `storage/app/importaciones/fotos-catalogo-*.jsonl`
- Fotos locales: `C:\Users\USUARIO\Downloads\carwash-imagenes`
- Fuentes y licencias: `Downloads\carwash-imagenes\FUENTES.md`, `FUENTES-MARCAS.md`, `FUENTES-TRABAJADORES.md`

## Nota sobre licencias

- **Productos y servicios:** fotos de Wikimedia Commons con licencias libres (CC0, dominio público, CC BY o CC BY-SA). Revisar `FUENTES.md` antes de un uso comercial definitivo.
- **Marcas:** los logos son marcas registradas de sus titulares y se usan solo para identificación visual del catálogo demo. `FUENTES-MARCAS.md` registra la fuente de cada uno.
- **Trabajadores:** retratos de relleno de randomuser.me; no corresponden a personas reales del negocio. Deben sustituirse por fotos propias antes de producción.
