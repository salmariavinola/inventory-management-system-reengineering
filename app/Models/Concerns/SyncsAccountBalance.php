<?php

namespace App\Models\Concerns;

use App\Models\Account;

/**
 * Menjaga saldo akun tetap cocok saat catatan uang (deposit, pengeluaran, pembayaran)
 * diedit atau dihapus.
 *
 * Saat dibuat, saldo sudah diubah oleh halaman Create masing-masing. Sebelumnya edit dan
 * hapus tidak menyentuh saldo sama sekali, sehingga saldo akun bisa tidak sesuai catatan.
 */
trait SyncsAccountBalance
{
    /**
     * +1 jika catatan ini menambah saldo (deposit), -1 jika mengurangi (pengeluaran, pembayaran).
     */
    abstract protected function balanceDirection(): int;

    public static function bootSyncsAccountBalance(): void
    {
        static::updating(function (self $record) {
            if (! $record->isDirty(['amount', 'account_id'])) {
                return;
            }

            $record->applyToBalance($record->getOriginal('account_id'), - (float) $record->getOriginal('amount'));
            $record->applyToBalance($record->account_id, (float) $record->amount);
        });

        static::deleting(function (self $record) {
            $record->applyToBalance($record->getOriginal('account_id'), - (float) $record->getOriginal('amount'));
        });
    }

    private function applyToBalance($accountId, float $amount): void
    {
        $account = Account::find($accountId);
        if (! $account) {
            return;
        }

        $change = $amount * $this->balanceDirection();
        $change >= 0 ? $account->increaseBalance($change) : $account->decreaseBalance(-$change);
    }
}
