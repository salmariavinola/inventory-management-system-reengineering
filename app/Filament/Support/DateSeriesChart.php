<?php

namespace App\Filament\Support;

use Filament\Widgets\ChartWidget;

/**
 * Kerangka bersama untuk grafik "jumlah per tanggal" di dashboard.
 * Subclass cukup menentukan query (totalsByDate) dan label (seriesLabel).
 */
abstract class DateSeriesChart extends ChartWidget
{
    /**
     * @return array<string, float|int|string> [tanggal => jumlah]
     */
    abstract protected function totalsByDate(): array;

    /**
     * Label data yang tampil pada grafik, misalnya "Payments".
     */
    abstract protected function seriesLabel(): string;

    protected function getData(): array
    {
        $totals = $this->totalsByDate();

        return [
            'datasets' => [
                [
                    'label' => $this->seriesLabel(),
                    'data' => array_values($totals),
                ],
            ],
            'labels' => array_keys($totals),
        ];
    }
}
