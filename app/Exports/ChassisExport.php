<?php

namespace App\Exports;

use App\Models\Chassis;

class ChassisExport extends MovimientosExport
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
            ['Chassis', fn($c) => $c->chass_numero],
            ['Tipo de arrastre', fn($c) => $c->nombreArrastre()],
            ['Placa', fn($c) => $c->chass_placa ?? '—'],
            ['Ejes', fn($c) => $c->chass_ejes],
            ['Medida', fn($c) => $c->chass_medida ?? '—'],
            ['Tipo', fn($c) => $c->chass_tipo ?: '—'],
            ['Categoría', fn($c) => $c->chass_categoria ?: '—'],
            ['Estado', fn($c) => $c->chass_estado],
        ];
    }

    public function query()
    {
        return Chassis::query()->filtrar($this->filtros)->orderBy('chass_numero');
    }

    public function title(): string
    {
        return 'Chassis';
    }
}
