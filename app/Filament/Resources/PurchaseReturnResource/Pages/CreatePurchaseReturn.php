<?php

namespace App\Filament\Resources\PurchaseReturnResource\Pages;

use App\Filament\Resources\PurchaseReturnResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePurchaseReturn extends CreateRecord
{
    protected static string $resource = PurchaseReturnResource::class;

    /**
     * Kolom purchase_returns.quantity berisi total barang yang diretur.
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['quantity'] = collect($this->data['purchaseReturnProducts'] ?? [])->sum(fn ($row) => (float) ($row['quantity'] ?? 0));

        return $data;
    }

    /**
     * Barang yang diretur ke supplier keluar dari gudang, jadi stoknya dikurangi.
     */
    protected function afterCreate(): void
    {
        foreach ($this->record->purchaseReturnProducts()->with('product')->get() as $row) {
            $row->product->decreaseStock($row->quantity);
        }
    }
}
