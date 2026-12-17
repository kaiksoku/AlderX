<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Genset extends Model
{
    // Columnas filtrables desde el listado y usadas por la exportación a Excel
    public const FILTRABLES = [
        'gen_numero',
        'gen_pulgada',
        'gen_cuota',
        'gen_estado',
    ];

    // Valor que representa los registros sin dato (NULL) en los filtros
    public const VACIO = '__vacio__';

    // Formato con que se escribe un genset en los formularios: GS + número de 4 dígitos
    public const FORMATO_FORMULARIO = '/^GS[0-9]{4}$/';

    protected $table = 'genset';

    protected $primaryKey = 'gen_id';

    protected $fillable = [
        'gen_numero',
        'gen_pulgada',
        'gen_cuota',
        'gen_estado',
    ];

    /**
     * Aplica filtros tipo Excel: por cada columna, los valores seleccionados.
     *
     * @param array<string, mixed> $filtros columna => lista de valores
     */
    public function scopeFiltrar(Builder $query, array $filtros): Builder
    {
        foreach (self::FILTRABLES as $columna) {
            $valores = array_filter((array) ($filtros[$columna] ?? []), fn($v) => $v !== null && $v !== '');

            if (!$valores) {
                continue;
            }

            $incluyeVacio = in_array(self::VACIO, $valores, true);
            $valores = array_values(array_diff($valores, [self::VACIO]));

            $query->where(function (Builder $q) use ($columna, $valores, $incluyeVacio) {
                if ($valores) {
                    $q->whereIn($columna, $valores);
                }
                if ($incluyeVacio) {
                    $q->orWhereNull($columna);
                }
            });
        }

        return $query;
    }
}
