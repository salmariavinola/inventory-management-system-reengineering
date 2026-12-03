<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Illuminate\Contracts\View\View;

/**
 * Faktur pembelian yang bisa dicetak atau disimpan sebagai PDF dari browser.
 */
class PurchaseInvoiceController extends Controller
{
    public function __invoke(Transaction $transaction): View
    {
        $this->authorize('view', $transaction);

        $transaction->load([
            'supplier',
            'productTransactions.product.unitType',
            'productTransactions.attributeValueProductTransactions.attributeValue',
            'payments.account',
            'payments.paymentMethod',
        ]);

        return view('invoices.purchase', ['transaction' => $transaction]);
    }
}
