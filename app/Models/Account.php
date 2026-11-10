<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Account extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'account_number',
        'description',
        'balance',
    ];

    /**
     * Get all deposits related to this account.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function deposits(): HasMany
    {
        return $this->hasMany(Deposit::class);
    }

    /**
     * Get all expenses related to this account.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany<Expense>
     */
    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * Menambah saldo, misalnya saat deposit dicatat.
     */
    public function increaseBalance($amount): void
    {
        $this->balance += $amount;
        $this->save();
    }

    /**
     * Mengurangi saldo, misalnya saat pembayaran atau pengeluaran dicatat.
     */
    public function decreaseBalance($amount): void
    {
        $this->balance -= $amount;
        $this->save();
    }

    /**
     * Saldo yang boleh dipakai untuk sebuah pengeluaran.
     * Saat mengedit pengeluaran, nominal lamanya (dibaca dari database) ikut dihitung.
     */
    public function availableBalanceFor(?Expense $editedExpense = null)
    {
        if ($editedExpense === null) {
            return $this->balance;
        }

        return $this->balance + Expense::whereKey($editedExpense->getKey())->value('amount');
    }

    public function hasSufficientBalanceFor($amount, ?Expense $editedExpense = null): bool
    {
        return ! ($this->availableBalanceFor($editedExpense) < $amount);
    }
}
