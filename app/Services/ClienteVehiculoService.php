<?php

namespace App\Services;

use App\Models\Cliente;
use App\Models\Vehiculo;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Lógica compartida del flujo de tickets (lavado / cambio de aceite):
 * creación del cliente "solo con nombre" y gestión/upsert del vehículo.
 *
 * Centraliza el código que antes duplicaba Cliente::updateOrCreate(['placa' => ...])
 * en LavadoController y CambioAceiteController.
 */
class ClienteVehiculoService
{
    public function __construct(
        private VehiculoApiService $vehiculoApiService,
        private DataNormalizer $dataNormalizer,
    ) {}

    /**
     * Obtiene o crea el cliente a partir de los datos del ticket.
     *
     * - Si viene DNI: busca por DNI y actualiza/completa datos; si no existe, lo crea.
     * - Si no viene DNI: crea/actualiza solo con nombre (DNI y apellidos opcionales).
     */
    public function obtenerCliente(Request $request): Cliente
    {
        $datos = $this->datosClienteNormalizados($request);

        if (blank($datos['nombre'] ?? null)) {
            throw ValidationException::withMessages([
                'nombre' => 'El nombre del cliente es obligatorio.',
            ]);
        }

        $dni = $datos['dni'] ?? null;

        if (! empty($dni)) {
            $cliente = Cliente::where('dni', $dni)->first();
            if ($cliente) {
                $cliente->update($datos);

                return $cliente;
            }
        }

        return Cliente::create($datos);
    }

    /**
     * Obtiene (upsert) el vehículo por placa y lo vincula al cliente.
     *
     * La búsqueda local SIEMPRE va primero. Si la placa ya está registrada
     * (incluidos los vehículos ficticios del seeder), no se consulta la API:
     * así cada confirmación o refresh de un ticket no gasta tokens por datos
     * que el sistema ya tiene. La API solo se usa para placas nuevas.
     *
     * @param  bool  $conApi  Si es true, enriquece con datos de la API vehicular (confirmación).
     */
    public function obtenerVehiculo(string $placa, int $clienteId, bool $conApi = false): Vehiculo
    {
        $placa = Vehiculo::normalizarPlaca($placa);

        $vehiculo = Vehiculo::where('placa', $placa)->first();
        $apiDatos = $conApi ? $this->datosApiVehiculo($placa, $vehiculo) : [];

        if ($vehiculo) {
            $cambios = ['cliente_id' => $clienteId];

            foreach (['marca', 'modelo', 'serie', 'color', 'motor', 'vin'] as $campo) {
                if (blank($vehiculo->{$campo}) && ! empty($apiDatos[$campo])) {
                    $cambios[$campo] = $apiDatos[$campo];
                }
            }

            $vehiculo->update($cambios);

            return $vehiculo;
        }

        return Vehiculo::create(array_merge([
            'placa' => $placa,
            'cliente_id' => $clienteId,
        ], $apiDatos));
    }

    /**
     * Consulta la API solo si hay datos por completar. Devuelve los campos
     * que la API ofrece y que el vehículo aún no tiene.
     */
    private function datosApiVehiculo(string $placa, ?Vehiculo $vehiculo = null): array
    {
        if ($vehiculo !== null && ! $this->vehiculoTieneDatosIncompletos($vehiculo)) {
            return [];
        }

        $apiDatos = $this->vehiculoApiService->buscarPorPlaca($placa);

        return array_filter([
            'marca' => $apiDatos['marca'] ?? null,
            'modelo' => $apiDatos['modelo'] ?? null,
            'serie' => $apiDatos['serie'] ?? null,
            'color' => $apiDatos['color'] ?? null,
            'motor' => $apiDatos['motor'] ?? null,
            'vin' => $apiDatos['vin'] ?? null,
        ], fn ($valor) => $valor !== null && $valor !== '');
    }

    private function vehiculoTieneDatosIncompletos(Vehiculo $vehiculo): bool
    {
        foreach (['marca', 'modelo', 'serie', 'color', 'motor', 'vin'] as $campo) {
            if (blank($vehiculo->{$campo})) {
                return true;
            }
        }

        return false;
    }

    /**
     * Devuelve al dueño actual del vehículo cuando la placa ya existe y los
     * datos enviados coinciden con él. Devuelve null cuando la placa es nueva
     * (flujo de alta normal).
     *
     * @throws ValidationException si la placa ya existe y los datos no
     *                             coinciden con el dueño actual.
     */
    public function duenoVerificado(Request $request): ?Cliente
    {
        $placa = Vehiculo::normalizarPlaca($request->input('placa'));
        $vehiculo = Vehiculo::with('cliente')->where('placa', $placa)->first();

        if (! $vehiculo || ! $vehiculo->cliente) {
            return null;
        }

        $dueno = $vehiculo->cliente;

        if (! $this->coincideConDueno($request, $dueno)) {
            throw ValidationException::withMessages([
                'placa' => 'La placa ya está registrada a nombre de '
                    .$dueno->nombre_completo
                    .'. Verifique el cliente o cambie el dueño desde el módulo de vehículos.',
            ]);
        }

        return $dueno;
    }

    /**
     * Regla de precedencia: el DNI del dueño manda; si no tiene DNI, se
     * compara el nombre normalizado; si tampoco tiene nombre ni DNI es un
     * cliente fantasma y se permite completarlo.
     */
    public function coincideConDueno(Request $request, Cliente $dueno): bool
    {
        $dniDueno = $this->dataNormalizer->normalizarDni($dueno->dni);

        if ($dniDueno !== null) {
            return $this->dataNormalizer->normalizarDni($request->input('dni')) === $dniDueno;
        }

        $nombreDueno = $this->dataNormalizer->normalizarNombre($dueno->nombre);

        if ($nombreDueno !== null) {
            $nombreEnviado = $this->dataNormalizer->normalizarNombre($request->input('nombre'));

            return $nombreEnviado !== null
                && mb_strtolower($nombreEnviado) === mb_strtolower($nombreDueno);
        }

        return true;
    }

    /**
     * Completa únicamente los campos vacíos del cliente existente; nunca
     * sobrescribe los datos que ya tenga registrados.
     */
    public function completarCliente(Cliente $cliente, Request $request): Cliente
    {
        $datos = $this->datosClienteNormalizados($request);

        $cambios = [];

        foreach ($datos as $campo => $valor) {
            if (blank($cliente->{$campo})) {
                $cambios[$campo] = $valor;
            }
        }

        if ($cambios !== []) {
            $cliente->update($cambios);
        }

        return $cliente;
    }

    /**
     * Datos del cliente normalizados; descarta vacíos.
     *
     * @return array{nombre?:string,apellido_paterno?:string,apellido_materno?:string,telefono?:string,dni?:string}
     */
    private function datosClienteNormalizados(Request $request): array
    {
        return array_filter([
            'nombre' => $this->dataNormalizer->normalizarNombre($request->input('nombre')),
            'apellido_paterno' => $this->dataNormalizer->normalizarNombre($request->input('apellido_paterno')),
            'apellido_materno' => $this->dataNormalizer->normalizarNombre($request->input('apellido_materno')),
            'telefono' => $this->dataNormalizer->normalizarTelefono($request->input('telefono')),
            'dni' => $this->dataNormalizer->normalizarDni($request->input('dni')),
        ], fn ($valor) => $valor !== null && $valor !== '');
    }
}
