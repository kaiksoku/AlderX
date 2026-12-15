<?php

namespace App\Exports;

use App\Models\Cabezal;

class CabezalesExport extends MovimientosExport
{
    /**
     * @param array<string, mixed> $filtros Mismos filtros que el listado (columna => valores)
     */
    public function __construct(private array $filtros = [])
    {
    }

    protected function columnas(): array
    {
        return [
            ['Cabezal', fn($c) => $c->cab_numero],
            ['Placas', fn($c) => $c->cab_placas],
            ['Marca', fn($c) => $c->cab_marca],
            ['Línea', fn($c) => $c->cab_linea],
            ['Ejes', fn($c) => $c->cab_ejes],
            ['Estado', fn($c) => $c->cab_estado],
        ];
    }

    public function query()
    {
        return Cabezal::query()->filtrar($this->filtros)->orderBy('cab_numero');
    }

    public function title(): string
    {
        return 'Cabezales';
    }
}
