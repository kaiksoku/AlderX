<?php

namespace App\Exports;

use App\Models\Genset;

class GensetExport extends MovimientosExport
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
            ['Número', fn($g) => $g->gen_numero],
            ['Pulgadas', fn($g) => $g->gen_pulgada ?? '—'],
            ['Cuota', fn($g) => $g->gen_cuota ?? '—'],
            ['Estado', fn($g) => $g->gen_estado],
        ];
    }

    public function query()
    {
        return Genset::query()->filtrar($this->filtros)->orderBy('gen_numero');
    }

    public function title(): string
    {
        return 'Genset';
    }
}
