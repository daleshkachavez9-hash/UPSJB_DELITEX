<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

// Hoja de Excel con las ventas del reporte (los mismos filtros de la pantalla)
class SalesExport implements FromCollection, WithHeadings, WithMapping, WithColumnFormatting, WithStyles, WithEvents, WithTitle, ShouldAutoSize
{
    private int $fila = 0;

    // Recibe las ventas ya filtradas por ReportController
    public function __construct(private Collection $ventas)
    {
    }

    public function collection(): Collection
    {
        return $this->ventas;
    }

    public function headings(): array
    {
        return ['N°', 'Fecha', 'Cliente', 'Documento', 'Vendedor', 'Tipo de venta', 'Base (S/)', 'IGV (S/)', 'Total (S/)'];
    }

    // Una fila por venta
    public function map($venta): array
    {
        return [
            ++$this->fila,
            $venta->date->format('d/m/Y H:i'),
            $venta->customer->name,
            $venta->customer->documento(),
            $venta->user->name,
            $venta->order ? 'Pedido N° ' . str_pad($venta->order->id, 6, '0', STR_PAD_LEFT) : 'Venta directa',
            (float) $venta->total - (float) $venta->igv,
            (float) $venta->igv,
            (float) $venta->total,
        ];
    }

    // Montos con dos decimales
    public function columnFormats(): array
    {
        return [
            'G' => '#,##0.00',
            'H' => '#,##0.00',
            'I' => '#,##0.00',
        ];
    }

    // Encabezado con el color de DELITEX
    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '2B3A52']],
            ],
        ];
    }

    // Al final de la hoja: fila de totales con fórmulas SUMA y el encabezado fijo al bajar
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $hoja = $event->sheet->getDelegate();
                $hoja->freezePane('A2');

                $ultima = $this->ventas->count() + 1;
                $totales = $ultima + 1;
                $hoja->setCellValue("F{$totales}", 'Totales');
                foreach (['G', 'H', 'I'] as $columna) {
                    $hoja->setCellValue("{$columna}{$totales}", $ultima > 1 ? "=SUM({$columna}2:{$columna}{$ultima})" : 0);
                    $hoja->getStyle("{$columna}{$totales}")->getNumberFormat()->setFormatCode('#,##0.00');
                }
                $hoja->getStyle("F{$totales}:I{$totales}")->applyFromArray([
                    'font' => ['bold' => true],
                    'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'E8E0F4']],
                ]);
            },
        ];
    }

    public function title(): string
    {
        return 'Ventas';
    }
}
