<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

/**
 * Base de las exportaciones de movimientos: mismas columnas que la tabla en pantalla
 * (definidas por cada subclase) y un único estilo de hoja.
 */
abstract class MovimientosExport extends DefaultValueBinder implements
    FromQuery,
    WithHeadings,
    WithMapping,
    WithTitle,
    WithEvents,
    WithCustomValueBinder
{
    /**
     * @return array<int, array{0: string, 1: callable}> Pares [encabezado, función que obtiene el valor]
     */
    abstract protected function columnas(): array;

    public function headings(): array
    {
        return array_map(fn($columna) => $columna[0], $this->columnas());
    }

    public function map($movimiento): array
    {
        return array_map(fn($columna) => $columna[1]($movimiento), $this->columnas());
    }

    // Todo se escribe como texto para que Excel no altere boletas, fechas ni ceros a la izquierda
    public function bindValue(Cell $cell, $value)
    {
        $cell->setValueExplicit((string) $value, DataType::TYPE_STRING);

        return true;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $hoja = $event->sheet->getDelegate();
                $ultimaColumna = $hoja->getHighestColumn();
                $ultimaFila = $hoja->getHighestRow();
                $rango = "A1:{$ultimaColumna}{$ultimaFila}";

                $hoja->getParent()->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10);

                // Encabezado
                $hoja->getStyle("A1:{$ultimaColumna}1")->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '343A40']],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                        'wrapText' => true,
                    ],
                ]);
                $hoja->getRowDimension(1)->setRowHeight(32);

                // Bordes finos en toda la tabla
                $hoja->getStyle($rango)->getBorders()->getAllBorders()
                    ->setBorderStyle(Border::BORDER_THIN)
                    ->getColor()->setRGB('BFBFBF');

                // Filas alternas
                for ($fila = 3; $fila <= $ultimaFila; $fila += 2) {
                    $hoja->getStyle("A{$fila}:{$ultimaColumna}{$fila}")
                        ->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F2F2F2');
                }

                if ($ultimaFila > 1) {
                    $hoja->getStyle("A2:{$ultimaColumna}{$ultimaFila}")
                        ->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
                }

                // Ancho automático con un mínimo y un máximo, y ajuste de texto en la última columna
                foreach (range(1, Coordinate::columnIndexFromString($ultimaColumna)) as $indice) {
                    $letra = Coordinate::stringFromColumnIndex($indice);
                    $hoja->getColumnDimension($letra)->setAutoSize(true);
                }
                $hoja->calculateColumnWidths();
                foreach ($hoja->getColumnDimensions() as $dimension) {
                    $ancho = $dimension->getWidth();
                    $dimension->setAutoSize(false);
                    $dimension->setWidth(min(max($ancho, 10), 45));
                }
                $hoja->getStyle("{$ultimaColumna}2:{$ultimaColumna}{$ultimaFila}")
                    ->getAlignment()->setWrapText(true);

                // Encabezado fijo y autofiltro
                $hoja->freezePane('A2');
                $hoja->setAutoFilter("A1:{$ultimaColumna}{$ultimaFila}");

                // Impresión horizontal, ajustada al ancho, repitiendo el encabezado
                $hoja->getPageSetup()
                    ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
                    ->setFitToWidth(1)
                    ->setFitToHeight(0)
                    ->setRowsToRepeatAtTopByStartAndEnd(1, 1);
                $hoja->getPageSetup()->setFitToPage(true);
            },
        ];
    }
}
