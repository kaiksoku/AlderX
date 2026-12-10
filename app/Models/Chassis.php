<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Chassis extends Model
{
    use HasFactory;

    // Columnas filtrables desde el listado y usadas por la exportación a Excel
    public const FILTRABLES = [
        'chass_numero',
        'chass_placa',
        'chass_ejes',
        'chass_medida',
        'chass_tipo',
        'chass_categoria',
        'chass_estado',
    ];

    // Valor que representa los registros sin dato (NULL) en los filtros
    public const VACIO = '__vacio__';

    // Nombre de la tabla
    protected $table = 'chassis';

    // Primary Key personalizada
    protected $primaryKey = 'chass_id';

    // Si usas autoincrement (default true, pero lo dejamos claro)
    public $incrementing = true;

    // Tipo de la PK
    protected $keyType = 'int';

    // Campos asignables en masa
    protected $fillable = [
        'chass_numero',
        'chass_placa',
        'chass_ejes',
        'chass_medida',
        'chass_tipo',
        'chass_categoria',
        'chass_estado',
    ];

    // Casts (seguridad y limpieza)
    protected $casts = [
        'chass_ejes'    => 'integer',
        'chass_medida'  => 'integer',
    ];

    /*
    |--------------------------------------------------------------------------
    | Filtros
    |--------------------------------------------------------------------------
    */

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

    /*
    |--------------------------------------------------------------------------
    | Relaciones (a futuro)
    |--------------------------------------------------------------------------
    |
    | Aquí irán cosas como:
    | - historial de movimientos
    | - asignaciones de genset
    | - historial de estados
    |
    */

    // Ejemplo futuro:
    // public function movimientos()
    // {
    //     return $this->hasMany(Movimiento::class, 'mov_chassis_id', 'chass_id');
    // }
}
