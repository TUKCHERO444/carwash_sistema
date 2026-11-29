# Demo local — IA operativa

Guía para levantar el proyecto en una laptop y exponerlo sin depender de VPS,
cron ni servicios externos.

## 1. Requisitos

- PHP 8.2 con `pdo_mysql` o `pdo_sqlite`, `mbstring`, `bcmath`.
- Composer y Node 20+.
- MySQL local (o SQLite para una demo sin servidor de BD).

## 2. Instalación

```powershell
composer install
copy .env.example .env
php artisan key:generate
```

Configura la base en `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=carwash_sistema
DB_USERNAME=root
DB_PASSWORD=
```

Alternativa sin MySQL (SQLite):

```env
DB_CONNECTION=sqlite
# DB_DATABASE deja el valor por defecto: database/database.sqlite
```

```powershell
New-Item -ItemType File -Force database/database.sqlite
```

## 3. Datos y assets

```powershell
php artisan migrate --seed
npm install
npm run build
```

Si no hay historia confirmada, genera la demo de IA (≈2.700 órdenes):

```powershell
php artisan db:seed --class=HistorialIaSeeder
```

Si hay historia confirmada y quieres reemplazar solo la demo de lavados:

```powershell
$env:IA_SEED_REEMPLAZAR='true'
php artisan db:seed --class=HistorialIaSeeder
Remove-Item Env:IA_SEED_REEMPLAZAR
```

Historia de **cambios de aceite** (recomendado para que el reporte operativo
muestre “Tiempo cambios” y el pronóstico incluya ambos procesos):

```powershell
php artisan db:seed --class=HistorialIaCambiosSeeder
```

Si ya hay cambios confirmados y quieres reemplazar solo la demo:

```powershell
$env:IA_SEED_REEMPLAZAR='true'
php artisan db:seed --class=HistorialIaCambiosSeeder
Remove-Item Env:IA_SEED_REEMPLAZAR
```

Orden recomendado en una demo limpia:

> Para el paso a paso completo desde cero (instalación, migraciones, seeders,
> entrenamiento y producción), ver `docs/resumen-ejecutivo-ia.md` §6.1.

```powershell
php artisan migrate:fresh --seed
php artisan db:seed --class=HistorialIaSeeder
php artisan db:seed --class=HistorialIaCambiosSeeder
php artisan ia:entrenar
php artisan ia:dotacion
```

Verifica que el módulo esté activo en `.env`:

```env
IA_ACTIVO=true
```

## 4. Levantar

```powershell
composer run dev
```

Esto inicia servidor, cola, logs y Vite. Abre:

| Zona | URL |
|---|---|
| Inicio | http://127.0.0.1:8000/ |
| Calculadora pública | http://127.0.0.1:8000/nuestros-servicios |
| Panel | http://127.0.0.1:8000/dashboard |
| Cola de lavados | http://127.0.0.1:8000/lavados |
| Pronóstico IA | http://127.0.0.1:8000/ia/pronostico |
| Menú IA | **IA operativa** en el menú lateral (requiere `ver-ia`) |

Credenciales locales de `AuthSeeder`: `admin@sistema.com` / `password`.
El rol Administrador entra a todo por el bypass de `Gate::before`.

## 5. Antes de exponer

```powershell
php artisan config:clear
php artisan view:clear
php artisan ia:entrenar
```

`ia:entrenar` imprime n, MAE, MAPE y mejora de ambos modelos, y deja la evidencia
en `ia_entrenamientos`. No es obligatorio para que la demo funcione: si no se
ejecuta, el modelo se entrena al expirar la caché.

Para mostrar **“Salud del modelo”** con datos, el seeder de demo ya asigna una
promesa simulada (`eta_origen = demo`) a cada ticket histórico: la tarjeta aparece
como **Estable** con el aviso “incluye promesas simuladas”. Para una métrica real,
registra y confirma tickets nuevos: el aviso desaparece cuando no quedan filas demo
en la ventana de 30 días.

### Dotación de trabajadores

La sección “Dotación recomendada” se llena al abrir el panel. Para generar las
promesas de los próximos días sin abrirlo:

```powershell
php artisan ia:dotacion          # 7 días
php artisan ia:dotacion --dias=14
```

Si ya existen promesas y quieres reflejar una historia regenerada:

```powershell
php artisan ia:dotacion --reemplazar
```

`--reemplazar` borra y recalcula solo las promesas de hoy en adelante; las
pasadas se conservan para el histórico de acierto.

Es idempotente: no sobrescribe promesas existentes. La primera vez no hay
histórico de acierto; se llena cuando pasan los días y hay asistencias marcadas
en el panel de asistencia.

## 6. Programación (opcional en local)

El reentrenamiento nocturno está programado a las 03:00 y el snapshot de
dotación a las 06:00. En local **no hace falta** dejarlo corriendo. Si quieres
probarlo:

```powershell
php artisan schedule:work
```

En el VPS, el cron debe ejecutar `php artisan schedule:run` cada minuto. El
proyecto no depende de ello para responder.

## 7. Si algo falla

```powershell
php artisan config:clear
php artisan route:clear
php artisan view:clear
npm run build
```

- **“Aún no hay datos suficientes”**: hay menos de 6 semanas de atenciones
  confirmadas o el seeder no se ejecutó.
- **La calculadora no aparece**: `IA_ACTIVO=false` o no hay servicios activos.
- **Sin imágenes**: `php artisan storage:link`.
- **Assets 404**: `npm run dev` (o `npm run build` si no usas Vite en caliente).
