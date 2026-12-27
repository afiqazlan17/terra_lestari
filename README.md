# Terra Lestari — Nasi Berlauk Malam Subang

Sistem dalaman untuk Terra Lestari (dulu Sajian Baginda). Dibina Laravel +
MySQL, sedia untuk deploy ke shared hosting cPanel (Exabytes).

## Ciri-ciri

- **Duit Masuk** — staff isi dua jumlah setakat ini (duit laci dan QR), bila-bila
  masa atau masa tutup. Tiada key-in order.
- **Laporan** — jualan mingguan/bulanan, duit keluar dan baki. Hari yang
  terlepas ditanda "Belum diisi".
- **Belian & Perbelanjaan** — rekod atau snap resit.
- **Akaun** — untung rugi dan cash book.
- **Role-based access** — owner/manager akses semua; cashier hanya Duit Masuk.

Order dan Tutup Hari dari sistem POS lama kekal sebagai arkib. `SalesLedger`
ialah satu-satunya sumber angka jualan: `daily_sales` dahulu, order POS untuk
tarikh yang tiada `daily_sales`.

## Struktur data

`Company` (Terra Lestari) → `Project` → `DailySale` / `Purchase`, serta arkib
`Order` / `DailySession`.
Struktur ni sedia untuk tambah projek/outlet lain di bawah Terra Lestari pada
masa hadapan.

## Setup local development

```bash
composer install
npm install && npm run build
cp .env.example .env
php artisan key:generate
touch database/database.sqlite   # atau setup MySQL dalam .env
php artisan migrate --seed
php artisan serve
```

Login default lepas seed: lihat jadual kredential dalam [DEPLOYMENT.md](DEPLOYMENT.md).

## Deploy production

Lihat [DEPLOYMENT.md](DEPLOYMENT.md) untuk panduan deploy ke cPanel Exabytes.
