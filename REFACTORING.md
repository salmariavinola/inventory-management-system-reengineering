# Tugas 3 EPL: Refactoring dan Testing

Studi kasus: [phi-rakib/inventory-management-system](https://github.com/phi-rakib/inventory-management-system)
(Laravel 10, Filament 3.2, Livewire 3).

## Riwayat Git

```
883be02  kode asli dari GitHub (tidak diubah)
8ec79fd  test: characterization test
6f024a5  chore: skrip metrik                      <- tag pre-refactor
1f9357d  R1 hapus 98 import tidak terpakai
67b871a  R2 logika saldo ke model Account
d7f66e0  R3 logika stok & opsi atribut ke model Product
22cbc3f  R4 rumus dibayar/sisa ke model Transaction
afa834b  R5 rumus total pembelian + unit test
dba61ba  R6 aturan saldo cukup pada form pengeluaran
e36c61a  R7 superclass grafik per tanggal
bbe977a  R8 kolom created_at/updated_at bersama     <- tag post-refactor
```

Lihat perubahan satu langkah: `git show <hash>`. Lihat semua perubahan: `git diff pre-refactor post-refactor -- app`.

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
