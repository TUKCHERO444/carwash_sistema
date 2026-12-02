<?php

namespace App\Services;

use App\Models\CambioAceite;
use App\Models\Cliente;
use App\Models\Lavado;
use App\Models\Vehiculo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Resuelve la identidad de un ticket (cliente y vehículo) con las reglas
 * acordadas:
 *
 * - En edición de un ticket pendiente se permite corregir la identidad y se
 *   actualiza la ficha maestra y todo el historial.
 * - En confirmación solo se completan campos vacíos.
 * - Los tickets confirmados no pasan por este servicio: conservan su cliente
 *   y vehículo originales.
 */
class TicketIdentidadService
{
    public function __construct(
        private DataNormalizer $normalizer,
    ) {}

    /**
     * @return array{cliente: Cliente, vehiculo: Vehiculo}
     */
    public function resolverEdicion(Request $request, Cliente $clienteActual, ?Vehiculo $vehiculoActual): array
    {
        $placa = $this->placa($request);
        $vehiculoExistente = Vehiculo::with('cliente')->where('placa', $placa)->first();
        $esMismaPlaca = $vehiculoActual !== null && $vehiculoActual->placa === $placa;

        // Si la placa es distinta y ya existe, manda el vehículo existente y su
        // dueño. Así el ticket se revincula al registro real y no se duplica.
        if ($vehiculoExistente !== null && ! $esMismaPlaca) {
            $cliente = $vehiculoExistente->cliente ?? $this->resolverCliente($request, $clienteActual);

            if ($vehiculoExistente->cliente_id === null) {
                $vehiculoExistente->update(['cliente_id' => $cliente->id]);
            }

            return ['cliente' => $cliente, 'vehiculo' => $vehiculoExistente];
        }

        $cliente = $this->resolverCliente($request, $clienteActual);

        // Misma placa: se corrigen los datos del cliente y el vehículo actual.
        if ($vehiculoExistente !== null) {
            $this->sincronizarVehiculoConCliente($vehiculoExistente, $cliente);

            return ['cliente' => $cliente, 'vehiculo' => $vehiculoExistente];
        }

        // Placa nueva: si el ticket tenía vehículo, se corrige la placa del
        // vehículo maestro y se mueven todos sus tickets.
        if ($vehiculoActual !== null) {
            return [
                'cliente' => $cliente,
                'vehiculo' => $this->cambiarPlaca($vehiculoActual, $placa, $cliente),
            ];
        }

        return [
            'cliente' => $cliente,
            'vehiculo' => Vehiculo::create([
                'placa' => $placa,
                'cliente_id' => $cliente->id,
            ]),
        ];
    }

    /**
     * Confirmación: solo completa campos vacíos. La placa no se modifica.
     *
     * @return array{cliente: Cliente, vehiculo: Vehiculo}
     */
    public function resolverConfirmacion(Request $request, Cliente $clienteActual, ?Vehiculo $vehiculoActual): array
    {
        $datos = $this->datosCliente($request);
        $dni = $datos['dni'] ?? null;

        if ($dni !== null && blank($clienteActual->dni)) {
            $existente = Cliente::where('dni', $dni)->first();

            if ($existente !== null && ! $existente->is($clienteActual)) {
                $cliente = $existente;
            } else {
                $cliente = $this->completarCliente($clienteActual, $datos);
            }
        } else {
            $cliente = $this->completarCliente($clienteActual, $datos);
        }

        $vehiculo = $vehiculoActual
            ?? Vehiculo::where('placa', $this->placa($request))->first();

        if ($vehiculo === null) {
            $vehiculo = Vehiculo::create([
                'placa' => $this->placa($request),
                'cliente_id' => $cliente->id,
            ]);
        } else {
            $this->sincronizarVehiculoConCliente($vehiculo, $cliente);
        }

        return ['cliente' => $cliente, 'vehiculo' => $vehiculo];
    }

    /**
     * Devuelve el vehículo persistido del ticket. Si el ticket es antiguo y no
     * tiene vehículo, lo resuelve desde la placa recibida.
     */
    public function vehiculoParaTicket(Request $request, Cliente $cliente, ?Vehiculo $vehiculo): Vehiculo
    {
        if ($vehiculo !== null) {
            return $vehiculo;
        }

        $placa = $this->placa($request);

        return Vehiculo::where('placa', $placa)->first()
            ?? Vehiculo::create(['placa' => $placa, 'cliente_id' => $cliente->id]);
    }

    private function resolverCliente(Request $request, Cliente $actual): Cliente
    {
        $datos = $this->datosCliente($request);
        $dni = $datos['dni'] ?? null;

        if ($dni !== null) {
            $existente = Cliente::where('dni', $dni)->first();

            if ($existente !== null) {
                if ($existente->is($actual)) {
                    $actual->update($datos);
                }

                return $existente;
            }
        }

        $actual->update($datos);

        return $actual;
    }

    private function completarCliente(Cliente $actual, array $datos): Cliente
    {
        $cambios = [];

        foreach ($datos as $campo => $valor) {
            if (blank($actual->{$campo})) {
                $cambios[$campo] = $valor;
            }
        }

        if ($cambios !== []) {
            $actual->update($cambios);
        }

        return $actual;
    }

    private function cambiarPlaca(Vehiculo $actual, string $nuevaPlaca, Cliente $cliente): Vehiculo
    {
        return DB::transaction(function () use ($actual, $nuevaPlaca, $cliente) {
            $nuevo = Vehiculo::create([
                'placa' => $nuevaPlaca,
                'cliente_id' => $cliente->id,
                'marca' => $actual->marca,
                'modelo' => $actual->modelo,
                'serie' => $actual->serie,
                'color' => $actual->color,
                'motor' => $actual->motor,
                // El VIN se transfiere después para no duplicar el unique.
            ]);

            Lavado::where('vehiculo_id', $actual->placa)->get()
                ->each(fn (Lavado $lavado) => $lavado->update(['vehiculo_id' => $nuevaPlaca]));

            CambioAceite::where('vehiculo_id', $actual->placa)->get()
                ->each(fn (CambioAceite $cambio) => $cambio->update(['vehiculo_id' => $nuevaPlaca]));

            $this->sincronizarVehiculoConCliente($nuevo, $cliente);

            if ($actual->vin) {
                $vin = $actual->vin;
                $actual->update(['vin' => null]);
                $nuevo->update(['vin' => $vin]);
            }

            return $nuevo;
        });
    }

    private function sincronizarVehiculoConCliente(Vehiculo $vehiculo, Cliente $cliente): void
    {
        if ((int) $vehiculo->cliente_id !== (int) $cliente->id) {
            $vehiculo->update(['cliente_id' => $cliente->id]);
        }

        Lavado::where('vehiculo_id', $vehiculo->placa)
            ->where('cliente_id', '!=', $cliente->id)
            ->get()
            ->each(fn (Lavado $lavado) => $lavado->update(['cliente_id' => $cliente->id]));

        CambioAceite::where('vehiculo_id', $vehiculo->placa)
            ->where('cliente_id', '!=', $cliente->id)
            ->get()
            ->each(fn (CambioAceite $cambio) => $cambio->update(['cliente_id' => $cliente->id]));
    }

    /**
     * @return array{nombre?:string,apellido_paterno?:string,apellido_materno?:string,telefono?:string,dni?:string}
     */
    private function datosCliente(Request $request): array
    {
        return array_filter([
            'nombre' => $this->normalizer->normalizarNombre($request->input('nombre')),
            'apellido_paterno' => $this->normalizer->normalizarNombre($request->input('apellido_paterno')),
            'apellido_materno' => $this->normalizer->normalizarNombre($request->input('apellido_materno')),
            'telefono' => $this->normalizer->normalizarTelefono($request->input('telefono')),
            'dni' => $this->normalizer->normalizarDni($request->input('dni')),
        ], fn ($valor) => $valor !== null && $valor !== '');
    }

    private function placa(Request $request): string
    {
        return (string) $this->normalizer->normalizarPlaca((string) $request->input('placa'));
    }
}
