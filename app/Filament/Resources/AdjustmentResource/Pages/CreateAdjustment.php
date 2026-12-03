<?php

namespace App\Filament\Resources\AdjustmentResource\Pages;

use App\Filament\Resources\AdjustmentResource;
use Filament\Resources\Pages\CreateRecord;

class CreateAdjustment extends CreateRecord
{
    protected static string $resource = AdjustmentResource::class;

    /**
     * Sebelumnya penyesuaian hanya dicatat tanpa mengubah stok produk.
     */
    protected function afterCreate(): void
    {
        foreach ($this->record->adjustmentProducts()->with('product')->get() as $row) {
            $row->type === 'subtraction'
                ? $row->product->decreaseStock($row->quantity)
                : $row->product->increaseStock($row->quantity);
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
