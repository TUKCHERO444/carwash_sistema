# Resumen ejecutivo — Módulo de IA operativa

**Sistema:** carwash / ERP de lavado (Laravel 12 + PHP 8.2)
**Fecha:** 26/11/2026
**Estado:** modelos y dotación técnicamente cerrados; falta medir 4 semanas reales.

---

## 1. Pitch en 30 segundos

> “El sistema ya registra cada lavado, cada cambio de aceite y cada asistencia.
> El módulo de IA convierte esos datos en tres cosas útiles: **cuánto tardará
> una atención**, **cuánta demanda habrá los próximos días** y **cuántos
> trabajadores conviene programar**. Todo corre dentro del mismo Laravel, sin
> Python ni servicios externos, con el error medido y visible.”

No es un chatbot ni un experimento aislado: es **analítica operativa** sobre
datos que el negocio ya produce.

---

## 2. Qué problema resuelve

| Dolor del negocio | Respuesta del módulo |
|---|---|
| “¿Cuánto va a tardar mi lavado?” | ETA con rango y promesa guardada |
| “No sé si el sábado faltará personal” | Pronóstico de demanda a 7 días |
| “¿Cuántos trabajadores programo?” | Dotación recomendada por día |
| “El cambio de aceite no es igual a un lavado” | Modelo propio para cambios |
| “¿La IA está acertando?” | MAE vivo y estados Estable/Provisional/Deriva |

---

## 3. Los cuatro componentes

### 3.1 ETA de lavados

- **Modelo:** regresión ridge con restricciones de signo.
- **Entrada:** tipo de vehículo, servicios, precio, hora, cola, personal,
  trabajadores asignados por ticket, carga por trabajador y nivel de suciedad.
- **Salida:** minutos estimados, rango y origen (`modelo`, `media histórica`,
  `estimación base`).
- **Dónde se usa:** calculadora pública y columna “Entrega est.” de la cola.
- **Utilidad:** expectativa clara al cliente y mejor gestión de la cola.

### 3.2 ETA de cambios de aceite

- **Modelo:** ridge separado, con el mismo núcleo matemático.
- **Entrada:** cantidad de productos, total, bloque horario, cola, personal,
  trabajadores asignados por ticket, carga por trabajador y fin de semana.
- **Por qué separado:** el ticket pide productos (aceite/filtros), no
  servicios, y la duración se distribuye distinto.
- **Salida:** minutos, rango y origen.
- **Utilidad:** la cola de cambios deja de usar una promesa pensada para
  lavados.
- **Regla de negocio:** máximo 2 trabajadores por ticket.

### 3.3 Pronóstico de demanda

- **Modelo:** Holt-Winters semanal con tendencia amortiguada; si no supera al
  naive estacional, se usa el naive y se declara.
- **Entrada:** serie diaria de lavados + cambios confirmados, feriados y
  estacionalidad semanal.
- **Salida:** atenciones por día, rango, método y personal sugerido.
- **Utilidad:** anticipa días pico y permite planificar la semana.

### 3.4 Dotación de trabajadores

- **Enfoque:** regla medible, no un modelo sobreajustado.
- **Fórmula:** `round(atenciones × duración media / 540)`, mínimo 1.
  - 12 h de jornada × 75 % efectivo = **540 min por trabajador**.
- **Salida:** trabajadores recomendados, rango ±1, faltante contra activos,
  origen y estado.
- **Histórico:** recomendado vs. asistentes reales, error y MAE.
- **Utilidad:** traduce el pronóstico en una decisión concreta de personal.
- **Honestidad:** con 12 h la recomendación es menor que con la regla anterior
  de 8 h; se valida con 4 semanas reales antes de calibrar.

---

## 4. Evidencia (demo actual)

| Componente | n | Error | Mejora vs baseline |
|---|---|---|---|
| ETA lavados | 2 777 | MAE **3.97 min** · MAPE 5.66 % | **71.2 %** |
| ETA cambios | 1 007 | MAE **4.51 min** · MAPE 6.52 % | **39.1 %** |
| Salud viva de ETA | 267 tickets | MAE **3.79 min** | estable |
| Salud viva de cambios | 97 tickets | MAE **4.20 min** | estable |
| Demanda | 300 días | MAE **2.19 atenciones/día** | 44.1 % vs naive |
| Dotación | 7 promesas | 1–3 trabajadores | MAE aún no disponible (0/28) |

**Lectura correcta de las métricas:**

- El **MAE** se lee en la unidad del negocio: minutos o trabajadores.
- El **MAPE** de demanda es alto (58 %) porque hay días con muy pocas
  atenciones; para decidir se usa el MAE.
- La **salud viva** compara la promesa original con el resultado real, no un
  backtest.
- Los datos de demo están marcados; la interfaz advierte que el MAE es
  sintético.

**Calidad:** 1 062 pruebas PHP, 145 pruebas JS, 10 propiedades con 100+
iteraciones, `npm run build` y Pint en verde.

---

## 5. Archivos clave

### Núcleo matemático y modelos

| Archivo | Rol |
|---|---|
| `app/Services/IA/RegresionLineal.php` | Ridge, métricas y bootstrap |
| `app/Services/IA/SerieTemporal.php` | Holt-Winters, naive y backtest |
| `app/Services/IA/Estadistica.php` | MAE, RMSE, MAPE, percentiles |
| `app/Services/IA/Matriz.php` | Álgebra lineal (Cholesky) |
| `app/Services/IA/TiempoEstimadoService.php` | ETA de lavados |
| `app/Services/IA/DatasetEta.php` | Features y cola de lavados |
| `app/Services/IA/TiempoCambioAceiteService.php` | ETA de cambios |
| `app/Services/IA/DatasetCambioAceite.php` | Features de cambios |
| `app/Services/IA/PronosticoDemandaService.php` | Demanda y personal |
| `app/Services/IA/CalculoDotacion.php` | Fórmula única de dotación |
| `app/Services/IA/DuracionAtencionService.php` | Duración compartida |
| `app/Services/IA/DotacionTrabajadoresService.php` | Promesas, respaldo e histórico |
| `app/Services/IA/SaludModeloService.php` | MAE vivo de los tres modelos |

### Datos y persistencia

| Archivo | Rol |
|---|---|
| `config/ia.php` | Parámetros de todos los modelos |
| `app/Models/IaEntrenamiento.php` | Telemetría de entrenamientos |
| `app/Models/IaDotacion.php` | Promesas diarias de dotación |
| `database/migrations/2026_11_24_000001_create_ia_entrenamientos_table.php` | Tabla de telemetría |
| `database/migrations/2026_11_26_000001_add_eta_estimado_to_lavados_table.php` | Promesa en lavados |
| `database/migrations/2026_11_26_000002_add_eta_estimado_to_cambio_aceites_table.php` | Promesa en cambios |
| `database/migrations/2026_11_27_000001_create_ia_dotaciones_table.php` | Tabla de dotación |

### Exposición y operación

| Archivo | Rol |
|---|---|
| `app/Http/Controllers/IaController.php` | Panel, JSON y reentrenamiento |
| `app/Http/Controllers/LavadoController.php` | Columna “Entrega est.” |
| `app/Http/Controllers/CambioAceiteController.php` | Cola y promesa de cambios |
| `app/Http/Controllers/DashboardController.php` | Tarjeta de IA |
| `app/Console/Commands/EntrenarIaCommand.php` | `ia:entrenar` |
| `app/Console/Commands/IaDotacionCommand.php` | `ia:dotacion` |
| `routes/web.php` | `/tiempo-estimado` y `/ia/*` |
| `routes/console.php` | 03:00 entrenamiento · 06:00 dotación |
| `resources/views/ia/pronostico.blade.php` | Panel completo |
| `resources/js/ia/pronostico.js` | Gráfico Chart.js |
| `resources/views/publica/partials/calculadora-tiempo.blade.php` | Calculadora pública |

### Demostración y pruebas

| Archivo | Rol |
|---|---|
| `database/seeders/HistorialIaSeeder.php` | Historia demo de lavados |
| `database/seeders/HistorialIaCambiosSeeder.php` | Historia demo de cambios |
| `tests/Feature/Ia*.php` | Pruebas de los modelos |
| `tests/Feature/DotacionTrabajadoresPropertyTest.php` | 10 propiedades de dotación |
| `.kiro/specs/ia-operativa/` | Requisitos, diseño y tareas |
| `.kiro/specs/ia-dotacion-trabajadores/` | Spec de dotación |
| `docs/demo-ia-local.md` | Guion local |
| `docs/cierre-ia-operativa-y-modelo-trabajadores.md` | Decisiones y estado |

---

## 6. Cómo exponerlo

### 6.1 Puesta en marcha desde cero

#### Requisitos

- PHP 8.2 o superior con `pdo_sqlite`, `mbstring`, `openssl` y `fileinfo`.
- Composer 2.
- Node.js 20+ y npm.
- SQLite (por defecto) o MySQL/PostgreSQL configurado en `.env`.

#### Instalación base

```powershell
composer install
npm install
Copy-Item .env.example .env
php artisan key:generate
```

En Linux/macOS, el `.env` se copia con `cp .env.example .env`.

Si se usa SQLite y el archivo no existe:

```powershell
New-Item database/database.sqlite -ItemType File -Force
```

En `.env`:

```env
DB_CONNECTION=sqlite
IA_ACTIVO=true
# Opcional para fotos:
# CLOUDINARY_URL=...
```

Cada vez que se cambie `.env`:

```powershell
php artisan config:clear
```

#### Orden obligatorio de comandos (evita choques de datos)

| # | Comando | Qué hace | Por qué en este orden |
|---|---|---|---|
| 1 | `php artisan migrate:fresh --seed` | Crea el esquema y los datos base | **Solo local**: borra todo. Deja auth, trabajadores, servicios, productos y tickets base en estado pendiente |
| 2 | `php artisan storage:link` | Enlaza `storage/app/public` | Necesario para fotos subidas; los registros demo pueden no tener archivo |
| 3 | `php artisan db:seed --class=HistorialIaSeeder` | Historia demo de lavados + asistencias + trabajadores | Requiere que **no existan lavados confirmados**; el seeder base los deja pendientes |
| 4 | `php artisan db:seed --class=HistorialIaCambiosSeeder` | Historia demo de cambios de aceite | Lee las `asistencias` creadas en el paso 3 para asignar 1–2 trabajadores por ticket |
| 5 | `php artisan ia:entrenar` | Entrena ETA lavados, ETA cambios y demanda | Necesita las dos historias completas |
| 6 | `php artisan ia:dotacion` | Guarda 7 promesas de dotación | Usa el pronóstico de demanda ya entrenado; es idempotente |
| 7 | `npm run build` **o** `composer run dev` | Compila assets o levanta el entorno | `composer run dev` incluye servidor, cola, logs y Vite |
| 8 | `php artisan schedule:work` | Ejecuta el scheduler en local | Opcional; en el VPS se usa cron |
| 9 | `php artisan test` | Verifica el sistema | Opcional, pero recomendado antes de exponer |

**Secuencia mínima copiable (local):**

```powershell
composer install
npm install
Copy-Item .env.example .env
php artisan key:generate

New-Item database/database.sqlite -ItemType File -Force
php artisan migrate:fresh --seed
php artisan storage:link

php artisan db:seed --class=HistorialIaSeeder
php artisan db:seed --class=HistorialIaCambiosSeeder

php artisan ia:entrenar
php artisan ia:dotacion

composer run dev
```

> Si no usas `composer run dev`, recuerda levantar la cola en otra terminal:
> `php artisan queue:listen`.
> Si los thumbnails de la demo salen rotos, es porque el seeder base referencia
> fotos que no se incluyen en el repositorio; no afecta a los modelos de IA.

**Reglas para no romper los datos:**

- `migrate:fresh --seed` **destruye la base**. Nunca usarlo en producción ni con datos reales.
- Los seeders de IA **abortan** si ya existe historia confirmada. Es una protección, no un error.
- Para regenerar la demo sin duplicar, usar la variable de reemplazo (sección siguiente).
- El reemplazo elimina **solo** filas demo (`estado = confirmado` y `caja_id NULL`); no toca tickets reales.
- Ejecutar primero lavados y después cambios: el seeder de cambios depende de las asistencias.
- Entrenar después de sembrar; generar dotación después de entrenar.

#### Regenerar la demo sin duplicar

**PowerShell:**

```powershell
$env:IA_SEED_REEMPLAZAR='true'
php artisan db:seed --class=HistorialIaSeeder
php artisan db:seed --class=HistorialIaCambiosSeeder
Remove-Item Env:IA_SEED_REEMPLAZAR

php artisan ia:entrenar
php artisan ia:dotacion
```

**Linux/macOS:**

```bash
IA_SEED_REEMPLAZAR=true php artisan db:seed --class=HistorialIaSeeder
IA_SEED_REEMPLAZAR=true php artisan db:seed --class=HistorialIaCambiosSeeder

php artisan ia:entrenar
php artisan ia:dotacion --reemplazar
```

Si se quiere empezar de cero otra vez, el único camino seguro es
`migrate:fresh --seed` en local y repetir los pasos 2–6.

#### Producción (sin datos demo)

```powershell
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
npm run build
```

- `APP_ENV=production` y `APP_DEBUG=false`.
- Definir `ADMIN_EMAIL` y `ADMIN_PASSWORD` fuertes.
- Configurar el cron del VPS: `php artisan schedule:run` cada minuto.
- **No** ejecutar `migrate:fresh`, ni `HistorialIaSeeder`, ni
  `HistorialIaCambiosSeeder`, ni `IA_SEED_REEMPLAZAR`.

#### Verificación rápida

```powershell
php artisan about
php artisan schedule:list
php artisan ia:entrenar
php artisan ia:dotacion
php artisan test
```

Login local: `admin@sistema.com` / `password`.

### 6.2 Recorrido de 6 minutos

| Tiempo | Pantalla | Qué decir |
|---|---|---|
| 0:00 | Contexto | “Cada ticket ya genera datos; los usamos para prometer, pronosticar y programar” |
| 1:00 | `/nuestros-servicios` | Calculadora pública: ETA con rango y origen |
| 2:00 | `/lavados` | Columna “Entrega est.” y trabajadores asignados |
| 3:00 | `/cambio-aceite` | Modelo separado y máximo 2 trabajadores |
| 4:00 | Menú **IA operativa** → `/ia/pronostico` | Demanda, salud del modelo, reentrenar |
| 5:00 | `/ia/pronostico` | Dotación: 7 días, rango, faltante e histórico |
| 5:30 | Cierre | Evidencia, límites y siguiente paso |

### 6.3 URLs

- `http://127.0.0.1:8000/nuestros-servicios`
- `http://127.0.0.1:8000/lavados`
- `http://127.0.0.1:8000/cambio-aceite`
- `http://127.0.0.1:8000/dashboard`
- `http://127.0.0.1:8000/ia/pronostico` (o menú **IA operativa**, visible con `ver-ia`)

### 6.4 Comandos que impresionan

```powershell
php artisan ia:entrenar
php artisan ia:dotacion
php artisan schedule:list
php artisan test
```

---

## 7. Cómo validarlo

### 7.1 Reproducibilidad

- Seeders con semilla fija: misma historia, mismos agregados.
- `ia:entrenar` imprime n, MAE, MAPE y mejora.
- `ia:dotacion` es idempotente: la segunda ejecución crea 0 promesas.

### 7.2 Pruebas

| Nivel | Evidencia |
|---|---|
| Unitarias | Fórmula, álgebra, estadística y duración |
| Feature | Endpoints, panel, colas, salud y permisos |
| Propiedades | 100+ iteraciones por invariante |
| Regresión | 1 062 pruebas PHP y 145 JS en verde |

### 7.3 Degradación

- `IA_ACTIVO=false`: el panel avisa y no guarda promesas.
- BD vacía: se usa la tabla base, nunca un 500.
- Excepción simulada: se registra y se responde con la base.

### 7.4 Salud y deriva

- ETA y cambios: MAE vivo vs. MAE de entrenamiento; alerta si supera 1.2×.
- Dotación: MAE de 28 días; estados Provisional, Cumple o Revisar.
- Datos demo: aviso visible para no confundirlos con métricas reales.

---

## 8. Cómo sustentarlo ante un jurado

### 8.1 Narrativa recomendada

1. **Problema:** la operación decide con intuición.
2. **Decisión:** usar los datos existentes, no crear un sistema aparte.
3. **Evidencia:** MAE, mejora vs baseline, pruebas y salud viva.
4. **Límites:** datos demo, 4 semanas pendientes, dotación es una regla.
5. **Siguiente paso:** medir y calibrar solo si hace falta.

### 8.2 Preguntas probables y respuestas

**¿Por qué PHP y no Python?**
Porque el sistema ya es Laravel. No agregamos runtime, dependencias ni un
servidor extra; el cliente puede ejecutarlo en su VPS. Los modelos son
tabulales y pequeños: ridge y Holt-Winters son suficientes y explicables.

**¿Por qué no deep learning?**
Con cientos o pocos miles de filas, una red sería más difícil de explicar y
de mantener, y no garantiza mejor error. La comparación contra baseline es
la que decide, no la complejidad.

**¿Por qué el cambio de aceite tiene modelo propio?**
Porque su ticket es distinto: productos en vez de servicios, otra duración y
otra distribución. Mezclarlos sesga los coeficientes de cola y personal.

**¿Por qué la dotación es una regla y no un modelo?**
Porque no existe una etiqueta de “dotación óptima”. La regla es medible y
explicable; solo se calibra si el MAE de 4 semanas supera 1.

**¿Por qué recomienda 1 trabajador para 10 atenciones?**
Porque 10 × 76 min = 760 min y un trabajador cubre 540 min efectivos; el
cociente es 1.4. Si el negocio quiere cubrir picos por bloque, eso es un
cambio de alcance, no un error del cálculo.

**¿El MAPE de demanda no es muy alto?**
El MAPE se distorsiona con días de pocas atenciones. La decisión se toma con
el MAE (2.19 atenciones/día) y contra el naive estacional.

**¿Los datos son reales?**
La demo es sintética y está marcada. El sistema está listo para datos reales;
las métricas reales aparecen al operar y se ven en “Salud del modelo”.

**¿Y la privacidad?**
El panel de dotación solo muestra conteos. No expone nombres, DNI ni
asistencias individuales.

**¿Qué pasa si no hay datos?**
Se usa la escalera de respaldo y la interfaz dice “estimación base”. Nunca se
inventa una cifra con aire de certeza.

### 8.3 Frases que ayudan

- “No es adivinar: es medir el error y decirlo.”
- “La IA no decide; recomienda con un margen.”
- “Primero la regla medible; el modelo solo si mejora.”
- “Cada promesa se guarda y se compara con la realidad.”

---

## 9. Cómo explicarlo bien

### 9.1 Tres niveles

| Nivel | Mensaje | Ejemplo |
|---|---|---|
| Negocio | Qué gana | “Sabes cuánto tarda y cuántos programar” |
| Técnico | Cómo funciona | “Ridge con split temporal y fallback” |
| Evidencia | Cómo se sabe | “MAE 3.97 vs baseline; 1 082 pruebas” |

### 9.2 Analogías útiles

- **ETA:** como el tiempo de espera de un restaurante, pero con margen.
- **Demanda:** como el pronóstico del clima: probabilidad, no certeza.
- **Dotación:** como una receta que se ajusta al número de comensales.
- **Salud del modelo:** como un termómetro de la promesa.

### 9.3 Qué evitar

- Decir “la IA sabe” o “es exacto”.
- Mostrar solo el número, sin rango ni origen.
- Confundir MAE de entrenamiento con MAE vivo.
- Presentar datos demo como reales.
- Prometer que la dotación reemplaza al administrador.

---

## 10. Límites y siguiente paso

- La dotación aún no tiene MAE real: 0/28 días; estado Provisional.
- La calibración por día de semana está bloqueada hasta medir 4 semanas.
- La recomendación de dotación es diaria, no por bloque horario.
- No incluye costos, sueldos ni horas-hombre.
- El efecto de los trabajadores en ETA está representado y ya genera una señal
  débil (t ≈ 2); todavía no es concluyente. Requiere datos reales o más
  variación de dotación.
- Los datos de demo no sustituyen una validación con operación real.

**Siguiente paso:** operar 4 semanas, revisar el MAE y decidir si la regla
cumple o si se implementa la calibración.

---

## 11. Anexo — Checklist de demo

- [ ] `IA_ACTIVO=true`
- [ ] Base migrada y seeders de IA ejecutados
- [ ] `ia:entrenar` sin errores
- [ ] `ia:dotacion` con 7 promesas
- [ ] Calculadora pública responde
- [ ] Colas muestran “Entrega est.”
- [ ] Panel muestra demanda, salud y dotación
- [ ] Modo oscuro revisado
- [ ] `php artisan test` en verde
- [ ] Discurso de 6 minutos ensayado
