<?php

namespace App\Exports;

use App\Models\Movimiento;
use App\Support\HistorialColumnas;

class HistorialExport extends MovimientosExport
{
    public function __construct(private string $desde, private string $hasta)
    {
    }

    protected function columnas(): array
    {
        return HistorialColumnas::todas();
    }

    public function query()
    {
        return Movimiento::historial($this->desde, $this->hasta);
    }

    public function title(): string
    {
        return 'Historial';
    }
}
