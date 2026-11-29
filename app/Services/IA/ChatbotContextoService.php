<?php

namespace App\Services\IA;

use App\Models\Caja;
use App\Models\CambioAceite;
use App\Models\Lavado;
use App\Models\Marca;
use App\Models\MetodoPago;
use App\Models\Producto;
use App\Models\Servicio;
use App\Models\TipoVehiculo;
use App\Services\Sitio\SitioWebService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Construye el bloque de contexto verificado que recibe Gemini.
 *
 * Es la única fuente de verdad del chatbot:
 *  - Datos del negocio desde la identidad y el contacto del sitio
 *    (config/carwash.php + ajustes del editor web).
 *  - Solo los servicios del giro real (lavado y cambio de aceite).
 *  - Precios de lavado desde `tipos_vehiculo` (módulo del panel).
 *  - Catálogo de productos activos.
 *  - Estado de atención del momento (horario + caja como señal interna), sin
 *    cachear, porque la atención puede cambiar durante el día.
 *
 * El catálogo se cachea porque cambia poco. Si el administrador cambia
 * precios o productos, el cambio se refleja al expirar el TTL (o con
 * `php artisan cache:forget chatbot:contexto-catalogo`).
 */
class ChatbotContextoService
{
    private const CLAVE_CACHE = 'chatbot:contexto-catalogo';

    public function construir(): string
    {
        return $this->catalogo()."\n\n".$this->estadoOperativo();
    }

    /**
     * Parte estable (catálogo). Cacheada.
     */
    private function catalogo(): string
    {
        $ttl = (int) config('chatbot.contexto_cache_segundos', 600);

        if ($ttl <= 0) {
            return $this->generarCatalogo();
        }

        return Cache::remember(self::CLAVE_CACHE, now()->addSeconds($ttl), fn () => $this->generarCatalogo());
    }

    private function generarCatalogo(): string
    {
        $empresa = app(SitioWebService::class)->empresa();
        $whatsapp = preg_replace('/\D+/', '', (string) ($empresa['telefono_whatsapp'] ?? ''));

        $lineas = [
            'NEGOCIO: '.($empresa['nombre'] ?? 'Carwash'),
            'Ubicación: '.($empresa['direccion'] ?? 'Prol. Av. Bolognesi Lote 07, Prj. Los ARENALES. CHICLAYO')
                .'.',
            'Horario: '.($empresa['horario'] ?? 'Todos los días · 7:00 a.m. – 6:00 p.m.')
                .' (puede haber cierres excepcionales).',
            'Teléfono: '.($empresa['telefono'] ?? 'no disponible'),
            'Correo: '.($empresa['email'] ?? 'no disponible'),
            'WhatsApp: '.($whatsapp !== '' ? "https://wa.me/{$whatsapp}" : 'no disponible'),
            'Páginas del sitio: /nuestros-servicios, /nuestros-productos, /nuestras-marcas, /cotiza, /quienes-somos.',
            '',
            'MÉTODOS DE PAGO ACEPTADOS: '.$this->metodosPago().'.',
            '',
            'ALCANCE DEL NEGOCIO: solo lavado (cobrado por tipo de vehículo) y cambio de aceite. '
                .'NO es taller mecánico: no realiza frenos, suspensión, alineación, diagnóstico, batería, '
                .'neumáticos ni otros trabajos mecánicos. Si preguntan por ellos, indica que no se realizan '
                .'y deriva a WhatsApp.',
            'Atendemos cualquier marca y origen de vehículo (japonés, europeo, americano, etc.); '
                .'el origen no limita el lavado ni el cambio de aceite.',
            '',
            'SERVICIOS DEL GIRO (precios en soles peruanos, S/):',
        ];

        $servicios = Servicio::web()
            ->get(['nombre', 'descripcion', 'precio'])
            ->filter(fn (Servicio $servicio) => $this->esDelGiro($servicio->nombre));

        if ($servicios->isEmpty()) {
            $lineas[] = '- No hay servicios de lavado/aceite publicados; usa los precios por tipo de vehículo.';
        } else {
            foreach ($servicios as $servicio) {
                $descripcion = $this->limpiar($servicio->descripcion, 140);
                $lineas[] = '- '.$servicio->nombre.': S/ '.number_format((float) $servicio->precio, 2)
                    .($descripcion !== '' ? ' — '.$descripcion : '');
            }
        }

        $lineas[] = '';
        $lineas[] = 'LAVADOS POR TIPO DE VEHÍCULO (precio base en S/):';

        $tipos = TipoVehiculo::orderBy('nombre')->get(['nombre', 'precio']);
        $precioMaximo = (float) config('carwash.lavado_precio_maximo', 1000);

        if ($tipos->isEmpty()) {
            $lineas[] = '- No hay tipos de vehículo configurados.';
        } else {
            foreach ($tipos as $tipo) {
                $precio = (float) $tipo->precio;
                $precioValido = $precio > 0 && $precio <= $precioMaximo;

                $lineas[] = '- '.$tipo->nombre.': '
                    .($precioValido
                        ? 'S/ '.number_format($precio, 2)
                        : 'precio a confirmar por WhatsApp');
            }
        }

        $lineas[] = 'Si el tipo de vehículo consultado no aparece en esta lista, no confirmes que se atiende: '
            .'deriva a WhatsApp.';

        $lineas[] = '';
        $lineas[] = 'POLÍTICAS DE VENTA Y ATENCIÓN:';
        $lineas[] = '- Comprobante: se entrega ticket de venta; no se emiten boletas ni facturas.';
        $lineas[] = '- Cuotas: no se aceptan pagos en cuotas.';
        $lineas[] = '- Mayoreo: no somos distribuidores; se pueden cotizar compras grandes previa consulta por WhatsApp.';
        $lineas[] = '- Reservas: sí, coordinando por WhatsApp; no hay reserva automática en línea.';
        $lineas[] = '- Dejar el auto y recogerlo: sí, previo contacto por WhatsApp.';
        $lineas[] = '- Postventa: no se gestionan pedidos, garantías, reclamos, seguros ni facturas por este chat; '
            .'derivar a WhatsApp.';

        $lineas[] = '';
        $totalProductos = Producto::where('activo', true)->count();
        $totalCategorias = Producto::where('activo', true)->distinct()->count('categoria_id');
        $limite = max(1, (int) config('chatbot.max_productos_contexto', 60));

        $productos = Producto::query()
            ->where('activo', true)
            ->with(['categoria:id,nombre,slug,descripcion', 'marca:id,nombre'])
            ->orderBy('nombre')
            ->limit($limite)
            ->get(['id', 'nombre', 'descripcion', 'precio_venta', 'stock', 'foto', 'categoria_id', 'marca_id']);

        $lineas[] = 'PRODUCTOS EN VENTA ('.min($totalProductos, $limite).' de '.$totalProductos
            .' activos en '.$totalCategorias.' categorías; precios en S/):';

        if ($productos->isEmpty()) {
            $lineas[] = '- No hay productos publicados en este momento.';
        } else {
            $porCategoria = $productos
                ->groupBy(fn (Producto $producto) => $producto->categoria?->nombre ?? 'Sin categoría')
                ->sortKeys();

            foreach ($porCategoria as $nombreCategoria => $items) {
                $categoria = $items->first()->categoria;
                $marcas = $items->pluck('marca.nombre')->filter()->unique()->sort()->values();

                $lineas[] = '';
                $lineas[] = 'CATEGORÍA "'.$nombreCategoria.'"'
                    .($categoria?->descripcion ? ' — '.$this->limpiar($categoria->descripcion, 120) : '')
                    .'. Marcas: '.($marcas->isNotEmpty() ? $marcas->implode(', ') : 'sin marca').'.';

                foreach ($items as $producto) {
                    $descripcion = $this->limpiar($producto->descripcion, 100);
                    $nombre = $producto->nombre.($descripcion !== '' ? ' ('.$descripcion.')' : '');

                    $partes = [
                        '- '.$nombre,
                        $producto->marca?->nombre ?? 'sin marca',
                        'S/ '.number_format((float) $producto->precio_venta, 2),
                        $producto->stock > 0 ? 'disponible' : 'agotado',
                    ];

                    if ($producto->categoria) {
                        $partes[] = '/nuestros-productos/'.$producto->categoria->slug.'/'.$producto->id;
                    }

                    if ($producto->foto_url) {
                        $partes[] = 'foto: '.$producto->foto_url;
                    }

                    $lineas[] = implode(' — ', $partes);
                }
            }

            $marcasGlobal = Marca::query()
                ->whereHas('productos', fn ($query) => $query->where('activo', true))
                ->orderBy('nombre')
                ->pluck('nombre');

            $lineas[] = '';
            $lineas[] = 'MARCAS CON PRODUCTOS ACTIVOS: '
                .($marcasGlobal->isNotEmpty() ? $marcasGlobal->implode(', ') : 'no disponibles').'.';
        }

        if ($totalProductos > $limite) {
            $lineas[] = 'NOTA: hay más productos activos que los listados; si preguntan por uno que no '
                .'aparece, deriva a WhatsApp.';
        }

        $lineas[] = '';
        $lineas[] = 'INFORMACIÓN NO DISPONIBLE: promociones vigentes, tiempos exactos garantizados, envíos, '
            .'gestión de pedidos/seguros y compatibilidad de repuestos. Si preguntan por ello, indica que se '
            .'confirme por WhatsApp.';

        return implode("\n", $lineas);
    }

    /**
     * Estado del momento. NO se cachea: la caja puede abrir o cerrar en
     * cualquier momento y la respuesta debe ser actual.
     */
    private function estadoOperativo(): string
    {
        $ahora = now();
        $apertura = $this->horaDelDia($ahora, (string) config('carwash.horario_apertura', '07:00'));
        $cierre = $this->horaDelDia($ahora, (string) config('carwash.horario_cierre', '18:00'));
        $enHorario = $ahora->betweenIncluded($apertura, $cierre);
        $cajaAbierta = Caja::abierta()->exists();
        $hayAtencion = $enHorario && $cajaAbierta;

        return implode("\n", [
            'ESTADO DE ATENCIÓN (calculado en este momento, hora de Perú):',
            '- Fecha y hora: '.$ahora->locale('es')->isoFormat('dddd D [de] MMMM [de] YYYY, HH:mm'),
            '- Horario estándar: todos los días de '.$apertura->format('H:i').' a '.$cierre->format('H:i')
                .' (puede haber cierres excepcionales).',
            '- Dentro del horario estándar: '.($enHorario ? 'sí' : 'no'),
            '- ¿Hay atención ahora?: '.($hayAtencion ? 'sí' : 'no'),
            '- ¿Atiende hoy?: '.$this->estadoHoy($ahora, $apertura, $cierre, $hayAtencion),
            '- ¿Atiende mañana?: sí, desde las '.$apertura->format('H:i').', salvo cierre excepcional.',
            '- Tiempo de lavado: '.$this->referenciaTiempo(Lavado::class, 'chatbot:tiempo-lavado').'.',
            '- Cambio de aceite: '.$this->referenciaTiempo(CambioAceite::class, 'chatbot:tiempo-cambio-aceite').'.',
        ]);
    }

    private function metodosPago(): string
    {
        $metodos = MetodoPago::query()
            ->where('activo', true)
            ->orderBy('orden')
            ->pluck('nombre');

        return $metodos->isNotEmpty()
            ? $metodos->implode(', ')
            : 'no configurados; confirmar por WhatsApp';
    }

    /**
     * Referencia real de tiempo de atención a partir de órdenes terminadas.
     * No se usa el modelo ML aquí porque una pregunta genérica no trae tipo de
     * vehículo ni servicios; el promedio y el rango habitual son más honestos.
     * El modelo por orden se usa en el panel de IA.
     *
     * @param  class-string<Model>  $modelo
     */
    private function referenciaTiempo(string $modelo, string $clave): string
    {
        return Cache::remember($clave, now()->addMinutes(30), function () use ($modelo) {
            $consulta = $modelo::query()
                ->where('estado', 'confirmado')
                ->whereNotNull('tiempo_atencion_minutos')
                ->whereDate('fecha', '>=', now()->subDays(90)->toDateString());

            $total = (clone $consulta)->count();

            if ($total < 15) {
                return 'sin datos suficientes; confirmar por WhatsApp';
            }

            $promedio = (int) round((clone $consulta)->avg('tiempo_atencion_minutos'));
            $p25 = (int) (clone $consulta)->orderBy('tiempo_atencion_minutos')
                ->skip((int) floor(($total - 1) * 0.25))
                ->value('tiempo_atencion_minutos');
            $p75 = (int) (clone $consulta)->orderBy('tiempo_atencion_minutos')
                ->skip((int) floor(($total - 1) * 0.75))
                ->value('tiempo_atencion_minutos');

            return 'promedio ~'.$promedio.' min (rango habitual '.$p25.'–'.$p75
                .' min; '.$total.' órdenes de los últimos 90 días)';
        });
    }

    private function horaDelDia(Carbon $referencia, string $hora): Carbon
    {
        [$horas, $minutos] = array_pad(explode(':', $hora), 2, '0');

        return $referencia->copy()->setTime((int) $horas, (int) $minutos);
    }

    private function estadoHoy(Carbon $ahora, Carbon $apertura, Carbon $cierre, bool $hayAtencion): string
    {
        if ($ahora->lt($apertura)) {
            return 'sí, pero la atención empieza a las '.$apertura->format('H:i');
        }

        if ($ahora->gt($cierre)) {
            return 'el horario de hoy ya terminó ('.$cierre->format('H:i').'); '
                .'la atención vuelve mañana a partir de las '.$apertura->format('H:i');
        }

        return $hayAtencion
            ? 'sí, hay atención en este momento'
            : 'el horario está vigente, pero por el momento no hay atención; se puede confirmar por WhatsApp';
    }

    private function esDelGiro(string $nombre): bool
    {
        return Str::contains(Str::lower($nombre), ['lavado', 'aceite']);
    }

    private function limpiar(?string $texto, int $maximo): string
    {
        if ($texto === null) {
            return '';
        }

        $texto = trim(preg_replace('/\s+/u', ' ', strip_tags($texto)) ?? '');

        return mb_substr($texto, 0, $maximo);
    }
}
