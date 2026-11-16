# Tugas 3 EPL: Refactoring dan Testing

Studi kasus: [phi-rakib/inventory-management-system](https://github.com/phi-rakib/inventory-management-system)
(Laravel 10, Filament 3.2, Livewire 3).

## Riwayat Git

```
883be02  kode asli dari GitHub (tidak diubah)
8ec79fd  test: characterization test
6f024a5  chore: skrip metrik                      <- tag pre-refactor
81a135a  R1 hapus 98 import tidak terpakai
cfc8c40  R2 logika saldo ke Account (credit/debit)
5d178a3  R3 logika stok & opsi atribut ke model Product
feb08c0  R4 rumus dibayar/sisa ke model Transaction
3aadbc5  R5 TransactionTotalCalculator + pecah form/table
9840b3e  R6 balanceAvailableForExpense pada pengeluaran
7d09748  R7 superclass grafik DateSeriesChart
bdff911  R8 helper kolom created_at/updated_at     <- tag post-refactor
```

Lihat perubahan satu langkah: `git show <hash>`. Lihat semua perubahan: `git diff pre-refactor post-refactor -- app`.

Versi sebelumnya (nama method berbeda dari rencana Bab IV) masih disimpan di branch
`refactoring-v1` dan tag `post-refactor-v1` sebagai cadangan.

## Persiapan (sekali saja)

```
composer install
cp .env.example .env        # jika belum ada
php artisan key:generate
php artisan migrate --seed
```

Login demo dari seeder: `mdrakibulhaider.int@gmail.com` / `123456`. Jika menu kosong
setelah login, beri peran super admin: `php artisan shield:super-admin --user=1`.

Test memakai SQLite in-memory, jadi ekstensi `pdo_sqlite` harus aktif di PHP.
Di XAMPP (Windows): buka `php.ini`, hapus titik koma di depan `extension=pdo_sqlite`
dan `extension=sqlite3`, lalu restart terminal.

## Menjalankan test

```
git checkout pre-refactor
php artisan test            # versi sebelum refactoring

git checkout post-refactor
php artisan test            # versi sesudah refactoring (+ unit test baru)

git checkout refactoring    # kembali ke ujung branch
```

Hanya characterization test: `php artisan test --filter=Characterization`.

Jika ada test yang gagal di `pre-refactor`, berarti test itu salah mencatat perilaku
asli (bukan kodenya yang salah). Perbaiki harapan di test itu, lalu jalankan ulang di
kedua tag.

## Mengukur metrik

```
php tools/metrics.php app            # ringkasan
php tools/metrics.php app --detail   # method paling kompleks + daftar import tak terpakai
```

Jalankan di masing-masing tag untuk membandingkan sebelum dan sesudah.

## Demo UI

```
git checkout pre-refactor && php artisan serve     # buka http://127.0.0.1:8000/admin
git checkout post-refactor && php artisan serve
```

Skenario yang sama di kedua versi, hasilnya harus identik:
1. Accounts > Deposit: tambah deposit, cek saldo akun bertambah.
2. Billing & Payments > Purchase: buat pembelian 2 produk, isi ongkir dan diskon, cek total dan stok produk bertambah.
3. Pada daftar Purchase: cek kolom Paid dan Due, klik Pay, bayar sebagian, cek Due berkurang.
4. Accounts > Expense: coba pengeluaran melebihi saldo, muncul pesan error.
5. Dashboard: cek angka ringkasan dan grafik.

## Catatan untuk PHP 8.5 dan database SQLite

- PHP 8.5 lebih baru dari yang didukung proyek ini. Pasang paket dengan
  `composer install --ignore-platform-req=php`. Pesan `Deprecated:` boleh diabaikan.
- Agar halaman login tidak rusak oleh pesan `Deprecated`, jalankan server dengan:

```
php -d error_reporting="E_ALL & ~E_DEPRECATED" -d display_errors=0 -S 127.0.0.1:8000 -t public vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
```

- Test tanpa pesan `Deprecated`: `php -d error_reporting="E_ALL & ~E_DEPRECATED" artisan test`
- Database SQLite: di `.env` isi `DB_CONNECTION=sqlite` dan `DB_DATABASE` dengan path
  lengkap ke `database/database.sqlite`, lalu `php artisan config:clear`,
  `touch database/database.sqlite`, dan `php artisan migrate --seed`.
- Mengulang data dari awal sebelum demo: `php artisan migrate:fresh --seed`.
