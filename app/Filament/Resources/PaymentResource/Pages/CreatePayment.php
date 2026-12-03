<?php

namespace App\Filament\Resources\PaymentResource\Pages;

use App\Filament\Resources\PaymentResource;
use App\Models\Transaction;
use Filament\Resources\Pages\CreateRecord;

class CreatePayment extends CreateRecord
{
    protected static string $resource = PaymentResource::class;

    public function mount(): void
    {
        $purchaseId = request()->input('transaction_id');
        
        if ($purchaseId) {
            $this->form->fill([
                'transaction_id' => $purchaseId,
                // Nominal langsung diisi sisa tagihan supaya tidak salah ketik.
                'amount' => Transaction::find($purchaseId)?->dueAmount(),
            ]);
        }
    }

    protected function afterCreate() : void
    {
        $this->record->account->decreaseBalance($this->record->amount);
    }
}
