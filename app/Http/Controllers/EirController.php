<?php

namespace App\Http\Controllers;

use App\Models\Movimiento;
use App\Models\Recintos;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Picqer\Barcode\BarcodeGeneratorPNG;
use RuntimeException;

class EirController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Hoja EIR de una boleta: salida a la izquierda e ingreso a la derecha.
     */
    public function pdf(string $boleta)
    {
        $movimientos = Movimiento::with(['recinto', 'condicionista', 'digitador', 'chassis', 'genset1', 'genset2'])
            ->where('mov_boleta', $boleta)
            ->get();

        abort_if($movimientos->isEmpty(), 404);

        $salida = $movimientos->firstWhere('mov_tipomovimiento', 'salida');
        $ingreso = $movimientos->firstWhere('mov_tipomovimiento', 'ingreso');

        $firmaPiloto = null;
        if ($salida && $salida->mov_firma_piloto) {
            $firma = Storage::disk('local')->get($salida->mov_firma_piloto);
            if (!is_string($firma)) {
                throw new RuntimeException('No se pudo leer la firma del piloto para el EIR.');
            }
            $firmaPiloto = 'data:image/png;base64,' . base64_encode($firma);
        }

        $codigoBarras = 'data:image/png;base64,' . base64_encode(
            (new BarcodeGeneratorPNG())->getBarcode($boleta, BarcodeGeneratorPNG::TYPE_CODE_128, 2, 60)
        );

        return Pdf::loadView('operaciones.registros.eir', [
                'boleta' => $boleta,
                'salida' => $salida,
                'ingreso' => $ingreso,
                'firmaPiloto' => $firmaPiloto,
                'codigoBarras' => $codigoBarras,
                'recintos' => Recintos::orderBy('reci_id')->get(),
                'recintoActual' => optional($salida ?? $ingreso)->mov_recinto,
            ])
            ->setPaper('letter', 'portrait')
            ->stream("EIR_{$boleta}.pdf");
    }
}
