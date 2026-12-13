<?php

namespace App\Services;

use App\Models\Genset;
use App\Models\Movimiento;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Exception;
use RuntimeException;
use Throwable;

/**
 * Servicio para guardar movimientos de ingreso
 *
 * Un ingreso cierra una salida existente y reutiliza su boleta (no genera una nueva).
 * Reutiliza el mapeo de campos del servicio de salidas y solo cambia el tipo de movimiento.
 */
class GuardarMovimientoEntradaService extends GuardarMovimientoSalidaService
{
    /**
     * Busca la salida de una boleta que todavía no tiene ingreso
     */
    public function buscarSalida(string $boleta, bool $bloquear = false): array
    {
        $salida = Movimiento::where('mov_boleta', $boleta)
            ->where('mov_tipomovimiento', 'salida')
            ->when($bloquear, fn($query) => $query->lockForUpdate())
            ->first();

        if (!$salida) {
            return ['status' => 'no_existe', 'mensaje' => 'No existe una salida con esa boleta'];
        }

        $yaIngresada = Movimiento::where('mov_boleta', $boleta)
            ->where('mov_tipomovimiento', 'ingreso')
            ->exists();

        if ($yaIngresada) {
            return ['status' => 'ya_ingresada', 'mensaje' => 'La salida con esa boleta ya tiene un ingreso registrado'];
        }

        return ['status' => 'valido', 'salida' => $salida];
    }

    /**
     * Guarda un movimiento de ingreso
     *
     * @param array $datos Array con todos los datos del formulario
     * @return array Array con status, boleta y mensaje
     * @throws Exception Si hay error durante el guardado
     */
    public function guardar(array $datos): array
    {
        $rutaFirma = null;

        try {
            return DB::transaction(function () use ($datos, &$rutaFirma) {
                $boleta = trim($datos['mov_boleta']);

                $estado = $this->buscarSalida($boleta, true);
                if ($estado['status'] !== 'valido') {
                    throw ValidationException::withMessages(['mov_boleta' => $estado['mensaje']]);
                }

                // El chassis que regresa es el mismo que salió con esa boleta
                if ((string) $datos['mov_chassis'] !== (string) $estado['salida']->mov_chassis) {
                    throw ValidationException::withMessages(['mov_chassis' => 'El chassis no corresponde a la boleta de salida']);
                }

                $conMotor = !($datos['sin_motor'] ?? false);
                $conSegundoMotor = $conMotor && ($datos['toggle_genset_2'] ?? false);
                $gensets = $conMotor ? ['gen_numero_1' => (int) $datos['gen_numero_1']] : [];
                if ($conSegundoMotor) {
                    $gensets['gen_numero_2'] = (int) $datos['gen_numero_2'];
                    if ($gensets['gen_numero_1'] === $gensets['gen_numero_2']) {
                        throw ValidationException::withMessages(['gen_numero_2' => 'Los gensets deben ser diferentes']);
                    }
                }

                // Se bloquean en orden para evitar interbloqueos entre ingresos simultáneos
                $ids = array_values($gensets);
                sort($ids, SORT_NUMERIC);
                $equipos = [];
                foreach ($ids as $id) {
                    $equipos[$id] = Genset::whereKey($id)->lockForUpdate()->first();
                }

                foreach ($gensets as $campo => $id) {
                    if (!$equipos[$id]) {
                        throw ValidationException::withMessages([$campo => 'El genset no existe en el sistema']);
                    }
                    if (strtolower($equipos[$id]->gen_estado) === 'taller') {
                        throw ValidationException::withMessages([$campo => 'El genset está en taller']);
                    }
                }

                if (!$conMotor) {
                    unset($datos['gen_numero_1']);
                }
                if (!$conSegundoMotor) {
                    unset($datos['gen_numero_2']);
                }

                $datosMovimiento = $this->prepararDatos($datos, $boleta);

                $rutaFirma = 'firmas-pilotos/' . Str::uuid() . '.png';
                $firma = base64_decode(substr($datos['firma_piloto'], strlen('data:image/png;base64,')), true);
                if ($firma === false || !Storage::disk('local')->put($rutaFirma, $firma)) {
                    throw new RuntimeException('No se pudo guardar la firma del piloto.');
                }
                $datosMovimiento['mov_firma_piloto'] = $rutaFirma;

                $movimiento = Movimiento::create($datosMovimiento);

                Log::info('Movimiento de ingreso guardado exitosamente', [
                    'mov_id' => $movimiento->mov_id,
                    'mov_boleta' => $boleta,
                    'mov_tipomovimiento' => 'ingreso',
                    'user_id' => auth()->id(),
                ]);

                return [
                    'status' => 'success',
                    'boleta' => $boleta,
                    'mov_id' => $movimiento->mov_id,
                    'mensaje' => "Movimiento de ingreso registrado exitosamente. Boleta: {$boleta}",
                ];
            });
        } catch (Throwable $e) {
            if ($rutaFirma !== null && Storage::disk('local')->exists($rutaFirma)
                && !Storage::disk('local')->delete($rutaFirma)) {
                Log::error('No se pudo eliminar la firma tras fallar el guardado', ['ruta' => $rutaFirma]);
            }

            if ($e instanceof ValidationException) {
                throw $e;
            }

            Log::error('Error al guardar movimiento de ingreso', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id(),
            ]);

            throw new Exception("Error al guardar movimiento: " . $e->getMessage(), 0, $e);
        }
    }

    protected function prepararDatos(array $datos, string $boleta): array
    {
        return array_merge(parent::prepararDatos($datos, $boleta), [
            'mov_tipomovimiento' => 'ingreso',
        ]);
    }
}
