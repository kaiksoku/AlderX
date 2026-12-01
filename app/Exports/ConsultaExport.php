<?php

namespace App\Exports;

use App\Models\Movimiento;
use App\Support\ConsultaColumnas;

class ConsultaExport extends MovimientosExport
{
    public function __construct(private string $busqueda)
    {
    }

    protected function columnas(): array
    {
        return ConsultaColumnas::todas();
    }

    public function query()
    {
        return Movimiento::deEquipo($this->busqueda);
    }

    public function title(): string
    {
        return 'Consulta';
    }
}
