<?php

namespace App\Filament\Support;

use Filament\Widgets\ChartWidget;

/**
 * Kerangka bersama untuk grafik "jumlah per tanggal" di dashboard.
 * Subclass cukup menentukan query dan label dataset.
 */
abstract class SumByDateChart extends ChartWidget
{
    protected static string $datasetLabel = '';

    protected static ?string $maxHeight = '260px';

    /**
     * @return array<string, float|int|string> [tanggal => jumlah]
     */
    abstract protected function sumsByDate(): array;

    protected function getData(): array
    {
        $sums = $this->sumsByDate();

        return [
            'datasets' => [
                [
                    'label' => static::$datasetLabel,
                    'data' => array_values($sums),
                ],
            ],
            'labels' => array_keys($sums),
        ];
    }
}
