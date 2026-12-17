<?php

namespace App\Exports;

use App\Models\Chassis;

class DollysExport extends MovimientosExport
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
            ['Dolly', fn($c) => $c->chass_numero],
            ['Ejes', fn($c) => $c->chass_ejes],
            ['Estado', fn($c) => $c->chass_estado],
        ];
    }

    public function query()
    {
        return Chassis::dollys()->filtrar($this->filtros)->orderBy('chass_numero');
    }

    public function title(): string
    {
        return 'Dollys';
    }
}
