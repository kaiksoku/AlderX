<?php

namespace App\Exports;

use App\Models\Movimiento;
use App\Support\ConsultaColumnas;

class ConsultaExport extends MovimientosExport
{
    public function __construct(private string $busqueda, private ?string $desde = null, private ?string $hasta = null)
    {
    }

    protected function columnas(): array
    {
        return ConsultaColumnas::todas();
    }

    public function query()
    {
        return Movimiento::deEquipo($this->busqueda, $this->desde, $this->hasta);
    }

    public function title(): string
    {
        return 'Consulta';
    }
}
