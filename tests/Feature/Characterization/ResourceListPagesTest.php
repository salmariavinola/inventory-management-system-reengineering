<?php

namespace Tests\Feature\Characterization;

use App\Filament\Resources;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Semua halaman daftar (List) harus tetap tampil, dan kolom created_at / updated_at
 * harus tetap punya pengaturan toggle yang sama.
 *
 * Nilai toggle: true = bisa ditampilkan tapi tersembunyi secara bawaan,
 *               false = bisa disembunyikan tapi tampil secara bawaan,
 *               null = tidak bisa di-toggle.
 */
class ResourceListPagesTest extends CharacterizationTestCase
{
    public static function halamanDaftar(): array
    {
        return [
            'Account' => [Resources\AccountResource\Pages\ListAccounts::class, true, true],
            'Adjustment' => [Resources\AdjustmentResource\Pages\ListAdjustments::class, true, true],
            'Attribute' => [Resources\AttributeResource\Pages\ListAttributes::class, null, null],
            'AttributeValue' => [Resources\AttributeValueResource\Pages\ListAttributeValues::class, null, null],
            'Brand' => [Resources\BrandResource\Pages\ListBrands::class, false, true],
            'Category' => [Resources\CategoryResource\Pages\ListCategories::class, false, true],
            'Customer' => [Resources\CustomerResource\Pages\ListCustomers::class, true, true],
            'DepositCategory' => [Resources\DepositCategoryResource\Pages\ListDepositCategories::class, true, true],
            'Deposit' => [Resources\DepositResource\Pages\ListDeposits::class, true, true],
            'ExpenseCategory' => [Resources\ExpenseCategoryResource\Pages\ListExpenseCategories::class, false, true],
            'Expense' => [Resources\ExpenseResource\Pages\ListExpenses::class, null, true],
            'PaymentMethod' => [Resources\PaymentMethodResource\Pages\ListPaymentMethods::class, false, true],
            'Payment' => [Resources\PaymentResource\Pages\ListPayments::class, true, true],
            'Product' => [Resources\ProductResource\Pages\ListProducts::class, true, true],
            'PurchaseReturn' => [Resources\PurchaseReturnResource\Pages\ListPurchaseReturns::class, true, true],
            'Supplier' => [Resources\SupplierResource\Pages\ListSuppliers::class, true, true],
            'Transaction' => [Resources\TransactionResource\Pages\ListTransactions::class, true, true],
            'Transfer' => [Resources\TransferResource\Pages\ListTransfers::class, false, true],
            'UnitType' => [Resources\UnitTypeResource\Pages\ListUnitTypes::class, null, true],
            'User' => [Resources\UserResource\Pages\ListUsers::class, false, true],
            'Warehouse' => [Resources\WarehouseResource\Pages\ListWarehouses::class, false, true],
        ];
    }

    #[DataProvider('halamanDaftar')]
    public function test_halaman_daftar_tampil(string $halaman): void
    {
        Livewire::test($halaman)->assertSuccessful();
    }

    #[DataProvider('halamanDaftar')]
    public function test_pengaturan_kolom_waktu_tetap(string $halaman, ?bool $createdAt, ?bool $updatedAt): void
    {
        $tabel = Livewire::test($halaman)->instance()->getTable();

        $this->assertToggle($createdAt, $tabel->getColumn('created_at'), 'created_at');
        $this->assertToggle($updatedAt, $tabel->getColumn('updated_at'), 'updated_at');
    }

    private function assertToggle(?bool $harapan, $kolom, string $nama): void
    {
        $this->assertNotNull($kolom, "Kolom {$nama} tidak ditemukan");

        if ($harapan === null) {
            $this->assertFalse($kolom->isToggleable(), "{$nama} seharusnya tidak bisa di-toggle");

            return;
        }

        $this->assertTrue($kolom->isToggleable(), "{$nama} seharusnya bisa di-toggle");
        $this->assertSame($harapan, $kolom->isToggledHiddenByDefault(), "{$nama}: status tersembunyi bawaan berubah");
    }
}
