<div align="center">

# KostFlow

Platform manajemen hunian dan kost multi-tenant untuk pencarian kamar, sewa, tagihan, dan laporan operasional.

[![Live](https://img.shields.io/badge/Live-kostflow--production.up.railway.app-14b8a6?style=flat)](https://kostflow-production.up.railway.app)
[![Laravel](https://img.shields.io/badge/Laravel-13.x-FF2D20?style=flat&logo=laravel&logoColor=white)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.4-777BB4?style=flat&logo=php&logoColor=white)](https://www.php.net)
[![Livewire](https://img.shields.io/badge/Livewire-4.x-FB70A9?style=flat&logo=livewire&logoColor=white)](https://livewire.laravel.com)
[![Filament](https://img.shields.io/badge/Filament-5.x-FDAE4B?style=flat)](https://filamentphp.com)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-v4-06B6D4?style=flat&logo=tailwindcss&logoColor=white)](https://tailwindcss.com)
[![TiDB Cloud](https://img.shields.io/badge/TiDB_Cloud-MySQL-4479A1?style=flat&logo=mysql&logoColor=white)](https://tidbcloud.com)

<br>

<a href="https://kostflow-production.up.railway.app">
  <img src="https://image.thum.io/get/width/1400/crop/800/wait/5/https://kostflow-production.up.railway.app" alt="Preview KostFlow Live" width="100%">
</a>

</div>

---

## Ringkasan

**KostFlow** bukan sekadar landing page katalog, melainkan aplikasi SaaS operasional kost yang menyatukan alur **calon penyewa / penyewa** dan **pengelola / admin** dalam satu basis kode. Penyewa dapat mencari kamar, mengajukan sewa, mengunggah bukti transfer, mengunduh kwitansi PDF ber-QR, serta melapor kerusakan. Pengelola dapat memantau okupansi, memverifikasi pembayaran, mengelola properti/kamar/kontrak, dan mengekspor laporan pemasukan dari panel Filament.

**Prioritas teknis proyek:**

- **Performa & optimasi media:** Kompresi gambar otomatis ke WebP (resize proporsional, transparansi PNG, fallback aman ke file asli/PDF) lewat `App\Services\ImageCompressor`, plus `loading="eager"`/`fetchpriority="high"` untuk hero pertama dan `loading="lazy" decoding="async"` pada kartu/thumbnail.
- **Keamanan autentikasi & transaksi:** Verifikasi email OTP 6 digit (hash + rate limit + cooldown + `try/catch` SMTP), OAuth Google & GitHub, proteksi bukti transfer & avatar di private storage, serta `DB::transaction` + `lockForUpdate()` saat booking, verifikasi pembayaran, dan auto-expire agar bebas *double booking* atau *race condition*.
- **Pengalaman pengguna modern:** Navbar *liquid glass*, Light/Dark mode dengan animasi circular ala Telegram berbasis View Transitions API (`window.kfToggleTheme`), *smooth scroll*, *scroll progress bar*, *depth parallax*, dan *scroll reveal* yang menghormati `prefers-reduced-motion`.
- **Automasi billing harian:** Command `kostflow:billing` dipicu terjadwal melalui GitHub Actions ke endpoint terproteksi header `X-Cron-Secret` untuk membuat invoice bulanan (setelah `start_date`), menghitung denda keterlambatan, dan membatalkan booking 24 jam yang belum mengunggah bukti transfer.

---

## Tampilan

<table>
  <tr>
    <td width="50%" align="center">
      <strong>Katalog (<code>/</code>)</strong><br>
      <a href="https://kostflow-production.up.railway.app">
        <img src="https://image.thum.io/get/width/900/crop/560/wait/5/https://kostflow-production.up.railway.app" alt="Halaman Katalog KostFlow" width="100%">
      </a>
    </td>
    <td width="50%" align="center">
      <strong>Lokasi (<code>/lokasi</code>)</strong><br>
      <a href="https://kostflow-production.up.railway.app/lokasi">
        <img src="https://image.thum.io/get/width/900/crop/560/wait/5/https://kostflow-production.up.railway.app/lokasi" alt="Halaman Lokasi KostFlow" width="100%">
      </a>
    </td>
  </tr>
  <tr>
    <td width="50%" align="center">
      <strong>Fasilitas (<code>/fasilitas</code>)</strong><br>
      <a href="https://kostflow-production.up.railway.app/fasilitas">
        <img src="https://image.thum.io/get/width/900/crop/560/wait/5/https://kostflow-production.up.railway.app/fasilitas" alt="Halaman Fasilitas KostFlow" width="100%">
      </a>
    </td>
    <td width="50%" align="center">
      <strong>Cara Sewa (<code>/panduan</code>)</strong><br>
      <a href="https://kostflow-production.up.railway.app/panduan">
        <img src="https://image.thum.io/get/width/900/crop/560/wait/5/https://kostflow-production.up.railway.app/panduan" alt="Halaman Cara Sewa KostFlow" width="100%">
      </a>
    </td>
  </tr>
  <tr>
    <td width="50%" align="center">
      <strong>Bantuan (<code>/bantuan</code>)</strong><br>
      <a href="https://kostflow-production.up.railway.app/bantuan">
        <img src="https://image.thum.io/get/width/900/crop/560/wait/5/https://kostflow-production.up.railway.app/bantuan" alt="Halaman Bantuan KostFlow" width="100%">
      </a>
    </td>
    <td width="50%" align="center">
      <strong>Login (<code>/login</code>)</strong><br>
      <a href="https://kostflow-production.up.railway.app/login">
        <img src="https://image.thum.io/get/width/900/crop/560/wait/5/https://kostflow-production.up.railway.app/login" alt="Halaman Login KostFlow" width="100%">
      </a>
    </td>
  </tr>
</table>

---

## Fitur

### Eksplorasi & Penyewa (Customer)
- Katalog kost interaktif dengan filter kota/nama/alamat, tipe (`Campur`, `Putri`, `Putra`), dan batas harga maksimal.
- Halaman jelajah **Lokasi**, **Fasilitas**, **Favorit** (khusus user login & terverifikasi), **Cara Sewa**, **Bantuan**, **Kebijakan Privasi**, dan **Syarat & Ketentuan**.
- Detail kamar lengkap dengan galeri foto, lightbox, fasilitas, aturan properti, kamar lain di properti sama, dan tombol WhatsApp pengelola.
- Pengajuan sewa online (batas konfirmasi 24 jam) dan pembatalan pengajuan berstatus `pending`.
- Dashboard penyewa dengan grafik ApexCharts (ditagih vs dibayar, komposisi tagihan, laporan per kategori), status kepatuhan bayar, dan riwayat aktivitas.
- Manajemen tagihan: upload/ganti bukti transfer manual (`JPG/PNG/WEBP/PDF`), unduh kwitansi **PDF + QR Code** verifikasi keaslian invoice.
- Halaman laporan kerusakan kamar dengan kategori, prioritas, dan pelacakan progres (`Diajukan → Diproses → Selesai`).
- Edit profil lengkap (nama, email, WhatsApp, foto profil WebP terkompresi, ganti kata sandi).

### Autentikasi & Keamanan
- Registrasi & login dengan **Laravel Fortify**, termasuk dukungan **2FA** dan **Passkeys**.
- Verifikasi email menggunakan **OTP 6 digit** (TTL 10 menit, maks. 5 percobaan, cooldown 60 detik, rate-limited).
- Login sosial **Google** dan **GitHub** via **Laravel Socialite** (otomatis menandai email terverifikasi dan mengarahkan sesuai role).
- Pembagian hak akses berbasis role (`super_admin`, `owner`, `staff`, `tenant`) via **Spatie Laravel Permission**.
- Redirect berbasis role: pengelola diarahkan ke `/admin`, customer ke `/`.
- Penyimpanan privat untuk bukti transfer dan foto profil (`local` disk) dengan pengecekan otorisasi di controller.
- Endpoint simulasi pembayaran sandbox dibatasi hanya di environment `local` (`abort_unless(app()->environment('local'), 404)`).

### Panel Pengelola (Admin Filament)
- Panel `/admin` dengan **Filament 5** (mode SPA, sidebar collapsible, halaman login kustom).
- Widget **KostFlowStatsOverview** (okupansi kamar, pendapatan bulan ini, tagihan belum lunas, tiket aktif) dan **FloorPlanWidget**.
- CRUD **Properties**, **Rooms**, **Leases**, **Invoices**, **Payments**, dan **MaintenanceTickets**.
- Alur persetujuan / penolakan bukti transfer lengkap dengan catatan admin wajib, email notifikasi otomatis ke penyewa, serta aktivasi otomatis kontrak `pending → active` dan kamar `occupied`.
- Halaman **Laporan Pemasukan** bulanan + export **CSV** (UTF-8 BOM untuk Excel) dan **PDF** landscape.

### Pengalaman Pengguna
- Tema **Light / Dark mode** global dengan animasi circular *View Transitions API* tanpa flicker (`kf-theme-animating`, `fill: 'forwards'`).
- **Smooth scroll**, progress bar tipis `#14b8a6`, *depth parallax* hero (`requestAnimationFrame` + `lerp`), dan *scroll reveal* bertahap (`IntersectionObserver`).
- Footer global responsif (1 → 2 → 4 kolom) dan tampilan dashboard mobile-friendly bebas *horizontal overflow* (`360px–430px`).

---

## Stack

| Layer | Teknologi | Keterangan |
| :--- | :--- | :--- |
| Backend | Laravel `^13.17` (PHP `^8.3` / produksi PHP 8.4) | Framework utama aplikasi |
| Frontend Dinamis | Livewire `^4.4.12`, Livewire Flux `^2.13.1`, Alpine.js | Komponen reaktif & interaktivitas UI |
| Autentikasi | Laravel Fortify `^1.45.0`, `@laravel/passkeys` `^0.2.0` | Login, register, reset password, 2FA, passkeys |
| OAuth | Laravel Socialite `^5.33` | Login Google & GitHub |
| Panel Admin | Filament `^5.12` | Dashboard operasional & CRUD multi-resource |
| Otorisasi | Spatie Laravel Permission `^8.6` | Manajemen role (`super_admin`, `owner`, `staff`, `tenant`) |
| Dokumen & QR | `barryvdh/laravel-dompdf` `^3.1`, BaconQrCode | Kwitansi PDF, laporan pemasukan PDF, QR verifikasi |
| Styling & Build | Tailwind CSS `^4.0.7`, `@tailwindcss/vite` `^4.1.11`, Vite+ | Utilitas CSS modern & bundling aset |
| Visualisasi | ApexCharts (CDN di dashboard penyewa) | Grafik ringkasan tagihan & laporan |
| Kompresi Gambar | PHP `GD` (`App\Services\ImageCompressor`) | Konversi otomatis ke WebP tanpa package berat |
| Database | SQLite (lokal) / TiDB Cloud MySQL (produksi) | Penyimpanan data relasional |
| Email | Brevo HTTPS API / mailer Laravel | Pengiriman OTP & notifikasi transaksi |
| Deployment | Railway (`docker/start.sh`) | Container deployment & runtime produksi |
| Automasi & CI | GitHub Actions | Jadwal `kostflow:billing` harian & workflow test |

---

## Rute

Dirangkum langsung dari `routes/web.php`:

| Path | Halaman | Akses | Isi |
| :--- | :--- | :--- | :--- |
| `/` | Katalog (`home`) | Publik | Daftar properti, slideshow hero, filter & pencarian |
| `/lokasi` | Lokasi (`locations`) | Publik | Eksplorasi kost dikelompokkan per kota |
| `/fasilitas` | Fasilitas (`facilities`) | Publik | Filter kamar berdasarkan fasilitas tersedia |
| `/panduan` | Cara Sewa (`guide`) | Publik | Panduan 4 langkah menyewa kamar |
| `/bantuan` | Bantuan (`help`) | Publik | FAQ & kontak pengelola |
| `/privasi` | Kebijakan Privasi (`privacy`) | Publik | Informasi privasi & pengelolaan data pengguna |
| `/syarat-ketentuan` | Syarat & Ketentuan (`terms`) | Publik | Aturan akun, booking 24 jam, pembayaran & denda |
| `/rooms/{room}` | Detail Kamar (`rooms.show`) | Publik | Galeri foto, fasilitas, aturan, ajukan sewa, WA |
| `/profil/avatar/{user}` | Avatar (`profile.avatar`) | Publik | Streaming file foto profil dari storage lokal |
| `/verify/invoice/{invoiceNumber}` | Verifikasi Invoice (`invoices.verify`) | Publik | Cek keaslian invoice dari scan QR Code |
| `/auth/google/*` | Google OAuth | Publik | Redirect & callback login Google |
| `/auth/github/*` | GitHub OAuth | Publik | Redirect & callback login GitHub |
| `POST /internal/cron/billing` | Cron Billing (`cron.billing`) | Secret header | Trigger `kostflow:billing` via `X-Cron-Secret` |
| `POST /email/otp/verify` | Verifikasi OTP (`otp.verify`) | `auth` | Validasi OTP 6 digit (`throttle:10,1`) |
| `POST /email/otp/resend` | Kirim Ulang OTP (`otp.resend`) | `auth` | Kirim ulang kode OTP (`throttle:5,1`) |
| `/dashboard` | Dashboard Penyewa (`dashboard`) | `auth`, `verified` | Grafik, kepatuhan bayar, tagihan, laporan |
| `/favorit` | Favorit (`favorites`) | `auth`, `verified` | Daftar kamar favorit tersimpan |
| `/transaksi` | Transaksi (`tenant.invoices`) | `auth`, `verified` | Daftar lengkap tagihan & upload bukti (`/tagihan` redirect 301) |
| `/laporan` | Laporan (`tenant.tickets`) | `auth`, `verified` | Riwayat & form laporan kerusakan |
| `/profil` | Profil (`customer.profile.edit`) | `auth`, `verified` | Edit data diri, avatar WebP, dan kata sandi |
| `POST /rooms/{room}/book` | Ajukan Sewa (`bookings.store`) | `auth`, `verified` | Buat kontrak `pending` & invoice pertama |
| `POST /leases/{lease}/cancel` | Batal Sewa (`leases.cancel`) | `auth`, `verified` | Batalkan pengajuan `pending` |
| `/invoices/{invoice}/pdf` | Unduh PDF (`invoices.pdf`) | `auth`, `verified` | Kwitansi PDF resmi + QR verifikasi |
| `POST /invoices/{invoice}/pay` | Simulasi Pay (`invoices.pay`) | `auth`, `verified` (`local`) | Sandbox pembayaran (404 di luar `local`) |
| `POST /invoices/{invoice}/upload-proof` | Upload Bukti (`invoices.upload-proof`) | `auth`, `verified` | Unggah/ganti bukti transfer manual |
| `/payments/{payment}/proof` | Lihat Bukti (`payments.proof`) | `auth`, `verified` | Akses privat file bukti transfer |
| `/admin/reports/income/csv` | Export CSV | `auth`, `verified`, role admin | Download laporan pemasukan CSV |
| `/admin/reports/income/pdf` | Export PDF | `auth`, `verified`, role admin | Download laporan pemasukan PDF landscape |
| `/admin` | Panel Admin Filament | Panel Auth + role admin | Manajemen properti, kamar, sewa, tagihan, tiket |

---

## Arsitektur

```text
app/
├── Actions/Fortify/        # CreateNewUser, ResetUserPassword
├── Console/Commands/       # RunKostFlowBilling (kostflow:billing)
├── Filament/
│   ├── Pages/              # Login kustom & IncomeReport
│   ├── Resources/          # Properties, Rooms, Leases, Invoices, Payments, MaintenanceTickets
│   └── Widgets/            # KostFlowStatsOverview, FloorPlanWidget
├── Http/Controllers/       # Catalog, Explore, Room, Booking, Invoice, TenantDashboard,
│                           # Profile, OtpVerification, GoogleAuth, GithubAuth, AdminReport, CronBilling
├── Models/                 # User, Organization, Property, Room, Lease, Invoice, Payment, MaintenanceTicket
├── Notifications/          # SendEmailOtpNotification, BookingStatusNotification, PaymentStatusNotification
├── Providers/Filament/     # AdminPanelProvider (hook login kustom & tema panel)
└── Services/               # ImageCompressor (GD -> WebP + preset)
database/
├── migrations/             # Skema inti Laravel, Fortify, Spatie Permission, dan domain kost
└── seeders/                # RoleSeeder & seeder development
docker/
└── start.sh                # Startup container (migrate, RoleSeeder, cache, serve)
resources/
├── css/app.css             # Tailwind v4, liquid glass navbar, view transitions, motion reveal/parallax
├── js/app.js               # window.kfToggleTheme & initKfMotion
└── views/
    ├── components/         # customer-navbar, customer-footer, komponen auth
    ├── filament/           # Login brand/style, income report, floor plan widget
    ├── pages/              # lokasi, fasilitas, favorit, panduan, bantuan, profile, kebijakan-privasi, syarat-ketentuan
    ├── pdf/                # invoice & income-report
    ├── rooms/              # show (detail & galeri kamar)
    └── tenant/             # dashboard, invoices, tickets
.github/workflows/
├── kostflow-billing.yml    # Trigger otomatis harian ke /internal/cron/billing
└── tests.yml               # Workflow pengujian otomatis
```

### Alur Autentikasi & Verifikasi OTP
1. Pengguna mendaftar melalui Fortify (`CreateNewUser`), mendapat role `tenant` secara otomatis, lalu diarahkan ke halaman verifikasi email.
2. Sistem membuat OTP 6 digit yang disimpan dalam bentuk hash di Cache (TTL 10 menit, maks. 5 percobaan, cooldown kirim ulang 60 detik) dan mengirimnya via `SendEmailOtpNotification`.
3. Route `otp.verify` dan `otp.resend` hanya memakai middleware `auth` + `throttle` (tanpa `verified`) agar pengguna yang belum terverifikasi tetap bisa menyelesaikan verifikasi.
4. Setelah terverifikasi (atau login via Google/GitHub OAuth), pengguna diarahkan ke `/` (customer) atau `/admin` (`super_admin`, `owner`, `staff`).

### Alur Booking & Pembayaran
1. Customer terverifikasi mengajukan sewa dari `/rooms/{room}` → `BookingController::store()` mengunci baris kamar (`lockForUpdate()`), membuat `Lease` berstatus `pending` (`booking_expires_at` +24 jam), mengubah kamar menjadi `booked`, dan menerbitkan `Invoice` pertama.
2. Penyewa mengunggah bukti transfer melalui `InvoiceController::uploadProof()` (file gambar otomatis dikompresi ke WebP oleh `ImageCompressor`) → status invoice menjadi `pending_verification`.
3. Admin meninjau bukti di `/admin`:
   - **Setujui:** payment menjadi `settled`, invoice menjadi `paid`, dan jika kontrak masih `pending`, otomatis berubah menjadi `active` serta kamar menjadi `occupied`.
   - **Tolak:** payment ditandai `failed` dengan alasan wajib, dan status invoice dikembalikan (`unpaid`/`overdue`) agar penyewa dapat mengunggah ulang.

### Automasi Billing Harian
GitHub Actions memanggil `POST /internal/cron/billing` dengan header `X-Cron-Secret` yang divalidasi menggunakan `hash_equals()` terhadap `config('app.cron_secret')`. Perintah `kostflow:billing` menjalankan:
1. Pembuatan invoice bulanan untuk kontrak `active` yang sudah mencapai `start_date`.
2. Pembaruan status `overdue` dan kalkulasi denda harian (melewati kontrak yang belum mulai).
3. Pembatalan otomatis booking `pending` yang kedaluwarsa **kecuali** sudah memiliki invoice berstatus `pending_verification`.

---

## Database

Tabel inti berdasarkan migration di `database/migrations/`:

| Tabel | Keterangan |
| :--- | :--- |
| `users` | Akun pengguna, kolom profil (`phone`, `avatar_path`), verifikasi email & 2FA |
| `passkeys` | Kredensial WebAuthn / passkeys pengguna |
| `roles`, `permissions`, `model_has_*` | Tabel RBAC dari Spatie Laravel Permission |
| `organizations` & `organization_user` | Entitas organisasi / pengelola kost multi-tenant |
| `properties` | Data properti kost (nama, kota, alamat, tipe, aturan, publish flag) |
| `rooms` | Unit kamar (nomor, lantai, ukuran, harga, deposit, fasilitas, foto, status) |
| `leases` | Kontrak sewa (`pending`, `active`, `cancelled`, `start_date`, `booking_expires_at`) |
| `invoices` | Tagihan bulanan & booking (pokok, utilitas, denda, diskon, total, status) |
| `payments` | Catatan pembayaran & path bukti transfer privat (`proof_path`, `gateway_payload`) |
| `maintenance_tickets` | Laporan kerusakan fasilitas kamar dan status penanganan |
| `cache`, `jobs` | Penyimpanan cache OTP/sesi dan antrean job Laravel |

---

## Development

### Prasyarat
- PHP `>= 8.3` (disarankan **PHP 8.4**) dengan ekstensi `gd` (WebP), `mbstring`, `openssl`, `pdo_sqlite` / `pdo_mysql`
- Composer `>= 2.x`
- Node.js `>= 20` & npm

### Langkah Instalasi

```bash
git clone https://github.com/HaryMuktiRamdhani/kostflow.git
cd kostflow

composer install
npm install

cp .env.example .env
php artisan key:generate
```

Sesuaikan variabel penting di `.env` (jangan pernah commit file `.env` atau secret ke repository):

```env
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=sqlite

CRON_SECRET=<isi_secret_acak>
OWNER_WHATSAPP=<nomor_wa_format_62>

GOOGLE_CLIENT_ID=<opsional>
GOOGLE_CLIENT_SECRET=<opsional>
GITHUB_CLIENT_ID=<opsional>
GITHUB_CLIENT_SECRET=<opsional>
```

Jalankan migrasi, seeder, build aset, dan server lokal:

```bash
php artisan migrate --seed
npm run build
php artisan serve
```

### Perintah Penting

| Perintah | Kegunaan |
| :--- | :--- |
| `php artisan serve` | Menjalankan server development lokal |
| `npm run dev` / `npm run build` | Hot reload atau build aset produksi via Vite+ |
| `php artisan kostflow:billing` | Menjalankan siklus tagihan, denda, dan auto-expire booking |
| `php artisan db:seed --class=RoleSeeder` | Membuat role dasar (`super_admin`, `owner`, `staff`, `tenant`) |
| `php artisan test --compact` | Menjalankan test suite Pest / PHPUnit |
| `php artisan route:cache && php artisan view:cache` | Memastikan route dan Blade view aman untuk produksi |

---

## Author

Hary Mukti Ramdhani — [@HaryMuktiRamdhani](https://github.com/HaryMuktiRamdhani)

[https://github.com/HaryMuktiRamdhani/kostflow](https://github.com/HaryMuktiRamdhani/kostflow)
