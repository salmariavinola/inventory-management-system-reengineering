# Re-engineering Inventory Management System

Tugas final melanjutkan hasil refactoring. Re-engineering ini memperbaiki error yang ditemukan,
mengubah tampilan web, mendesain ulang dua modul (Dashboard dan Product), dan menambah fitur baru
(stok minimum, faktur pembelian, dan status pembayaran).

| Tag | Isi |
| --- | --- |
| `pre-reengineering` | Sistem sebelum re-engineering (hasil refactoring, commit `d2957f3`) |
| `post-reengineering` | Sistem sesudah re-engineering (commit RE7) |

## Tujuh langkah re-engineering

| Commit | Perubahan |
| --- | --- |
| RE1 | Tampilan baru panel admin: warna Indigo, logo dan favicon InventoryHub, font Poppins, halaman login baru, CSS tambahan tanpa build npm |
| RE2 | Modul Product didesain ulang: kolom `min_stock`, status stok (In stock / Low stock / Out of stock), filter status stok, angka peringatan di menu, form dibagi tiga section, perbaikan bug baris atribut kosong |
| RE3 | Dashboard didesain ulang: kartu ringkasan dengan format uang, ikon, keterangan dan grafik mini; tabel Products to restock dan Latest purchases |
| RE4 | Fitur baru faktur pembelian: halaman `/purchases/{id}/invoice` yang bisa dicetak atau disimpan sebagai PDF, tombol Invoice di tabel Purchase dan dashboard |
| RE5 | Perbaikan error: retur pembelian (nomor pembelian tidak valid membuat error, stok tidak berkurang, tabel relasi salah), penyesuaian stok tidak mengubah stok, transfer ke gudang yang sama, pembayaran melebihi tagihan/saldo, salah ketik pesan |
| RE6 | Stok dan saldo tetap cocok: edit/hapus Deposit, Expense, Payment menyesuaikan saldo; edit/hapus pembelian, retur, dan penyesuaian menyesuaikan stok; simpan dan hapus dibungkus transaksi database |
| RE7 | Batas minimum bisa diketik langsung di widget dashboard; badge status pembayaran (Unpaid / Partially paid / Paid) di tabel Purchase |

## Menjalankan

```bash
git checkout post-reengineering        # atau pre-reengineering
php artisan optimize:clear
php artisan migrate:fresh --seed
php artisan shield:generate --all --option=permissions --minimal -n
php artisan shield:super-admin --user=1 -n
cd public
php -d error_reporting="E_ALL & ~E_DEPRECATED" -d display_errors=0 -S 127.0.0.1:8000 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
```

Buka http://127.0.0.1:8000/admin, login `mdrakibulhaider.int@gmail.com` / `123456`.

Server harus dijalankan dari folder `public`, karena router bawaan Laravel mencari `index.php` di folder
tempat perintah dijalankan.

## Test

```bash
php -d error_reporting="E_ALL & ~E_DEPRECATED" artisan test
```

Hasil di `post-reengineering`: 101 test lulus. Rinciannya:

- 60 characterization test dari tugas refactoring. Tiga di antaranya sengaja diperbarui karena
  perilakunya memang diubah: dua di `DashboardWidgetTest` (label kartu dan urutan widget, RE3; nilai
  yang dihitung tetap sama) dan satu di `AccountBalanceTest` (edit pengeluaran kini menyesuaikan saldo, RE6).
- 8 unit test rumus total pembelian.
- 31 test baru di `tests/Feature/Reengineering` untuk RE2 sampai RE7.
- 2 test bawaan Laravel.
