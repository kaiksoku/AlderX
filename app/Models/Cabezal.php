<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Cabezal extends Model
{
    // Columnas filtrables desde el listado y usadas por la exportación a Excel
    public const FILTRABLES = [
        'cab_numero',
        'cab_placas',
        'cab_marca',
        'cab_linea',
        'cab_ejes',
        'cab_estado',
    ];

    // Valor que representa los registros sin dato (NULL) en los filtros
    public const VACIO = '__vacio__';

    // Formato con que se escribe un cabezal en el formulario de salidas: CA + número de 4 dígitos
    public const FORMATO_FORMULARIO = '/^CA[0-9]{4}$/';

    protected $table = 'cabezales';

    protected $primaryKey = 'cab_id';

    protected $fillable = [
        'cab_numero',
        'cab_placas',
        'cab_marca',
        'cab_linea',
        'cab_ejes',
        'cab_estado',
    ];

    protected $casts = [
        'cab_ejes' => 'integer',
    ];

    /**
     * Busca por el código del formulario (CA0093 → cab_numero 0093)
     */
    public function scopePorCodigo(Builder $query, string $codigo): Builder
    {
        return $query->where('cab_numero', substr($codigo, 2));
    }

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
