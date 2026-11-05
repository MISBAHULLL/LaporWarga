# WargaLapor

WargaLapor adalah aplikasi pendataan warga dan pengelolaan pengaduan warga untuk
uji kompetensi BNSP Junior Web Programmer. Aplikasi dibuat tanpa framework dengan
PHP 8.3, MySQL, HTML, CSS, dan JavaScript native.

Dokumen ini berfungsi sebagai panduan instalasi sekaligus modul pembelajaran dari
fondasi project sampai simulasi presentasi kepada asesor.

## Daftar isi

1. Fondasi dan arsitektur project
2. Database, koneksi PDO, schema, dan seed
3. Autentikasi, session, dan logout
4. Layout bersama dan responsive sidebar
5. Dashboard dan agregasi data
6. Read Data Pengguna
7. Create dan Update Data Pengguna
8. Delete Data Pengguna
9. CRUD Data Warga
10. CRUD Data Pengaduan
11. Relasi database dan integritas data
12. Validasi, keamanan, dan error handling
13. JavaScript asynchronous dan pengelolaan DOM
14. CSS, responsive design, dan aksesibilitas
15. Instalasi dan pengujian menyeluruh
16. Simulasi presentasi dan pertanyaan asesor

## Ringkasan stack dan arsitektur

- PHP 8.3 menjalankan logika server, autentikasi, validasi, dan akses database.
- MySQL menyimpan tabel `users`, `citizens`, dan `complaints`.
- PDO adalah ekstensi PHP yang menghubungkan PHP dengan MySQL dan menyediakan
  prepared statement. PDO bukan package Composer.
- HTML membentuk halaman; CSS native mengatur tampilannya.
- JavaScript native menjalankan CRUD tanpa refresh menggunakan `fetch()`.
- Arsitekturnya procedural monolith: seluruh modul berada dalam satu aplikasi dan
  satu proses deploy, dengan instruksi dan fungsi procedural.
- HTML awal memakai server-side rendering: PHP membentuk HTML sebelum respons
  dikirim. JavaScript kemudian memperbarui bagian DOM tertentu.

Project tidak memakai framework, Composer, ORM, atau package JavaScript.

## Struktur direktori

```text
warga_lapor/
|-- index.php                 pengarah login atau dashboard
|-- login.php                 form login
|-- logout.php                penghancuran session
|-- dashboard.php             ringkasan dan monitoring
|-- users.php                 halaman CRUD pengguna
|-- citizens.php              halaman CRUD warga
|-- complaints.php            halaman CRUD pengaduan
|-- auth/
|   |-- auth-check.php        proteksi halaman HTML
|   `-- login-process.php     pemeriksaan kredensial
|-- config/
|   |-- app.php               identitas aplikasi
|   |-- database.php          koneksi PDO
|   |-- session.php           konfigurasi session cookie
|   `-- csrf.php              token CSRF
|-- api/
|   |-- bootstrap.php         fondasi API JSON
|   |-- users/                endpoint CRUD pengguna
|   |-- citizens/             endpoint CRUD warga
|   `-- complaints/           endpoint CRUD pengaduan
|-- includes/                 header, sidebar, navbar, footer
|-- assets/
|   |-- css/style.css         seluruh stylesheet
|   |-- js/app.js             sidebar, pengguna, dan warga
|   `-- js/complaints.js      pengaduan
|-- database/
|   |-- warga_lapor.sql       schema
|   |-- seed_admin.php        seed melalui PHP CLI
|   `-- dummy-data.sql        seed melalui SQL
`-- uploads/complaints/       file foto pengaduan
```

## Peta request

```text
Browser meminta halaman → file PHP → auth-check → PDO → MySQL → HTML
Browser menjalankan fetch → api/modul/aksi.php → validasi → MySQL → JSON → DOM
```

Endpoint adalah file PHP yang menerima request dan mengembalikan kontrak data.
Endpoint API project ini mengembalikan JSON, bukan halaman HTML lengkap.

# Bab 1 - Fondasi dan arsitektur project

## Tujuan

- Memahami urutan eksekusi PHP dan struktur project.
- Membedakan monolith dengan microservices.
- Memahami `require_once`, strict types, redirect, dan `exit`.

## Fundamental

Setiap file PHP memakai:

```php
<?php
declare(strict_types=1);
```

`strict_types=1` memperketat pemeriksaan tipe argumen dan return value pada
pemanggilan fungsi dari file tersebut. PHP tetap merupakan bahasa dinamis.

```php
require_once __DIR__ . '/config/session.php';
```

- `__DIR__` adalah direktori absolut file saat ini.
- `require` menghentikan request jika file gagal dimuat.
- `_once` mencegah file yang sama dimuat dua kali dalam satu request.

## Flow `index.php`

```text
Request /
→ muat session.php
→ cek $_SESSION['user_id']
→ ada: redirect dashboard.php
→ tidak ada: redirect login.php
→ exit menghentikan eksekusi request
```

`exit` tidak mengatur tombol Back. Ia mencegah kode setelah redirect ikut
dijalankan. Proteksi halaman berada di `auth/auth-check.php`.

## Bukti procedural monolith

- Semua fitur berada dalam satu codebase dan memakai session serta database sama.
- Tidak ada service dengan proses deploy atau database sendiri.
- Browser mengakses satu server PHP.
- Logika utama berbentuk urutan instruksi dan fungsi, bukan class framework.

Pemeriksaan satu key session pada `index.php` adalah `O(1)` waktu dan ruang.

## Latihan

1. Mengapa project ini bukan microservices?
2. Apa fungsi `require_once`?
3. Mengapa redirect harus diikuti `exit`?

# Bab 2 - Database, PDO, schema, dan seed

## Schema

`database/warga_lapor.sql` membuat database dan tiga tabel:

```text
users             citizens
  id PK              id PK
                       ^
                       | citizen_id FK
                   complaints
```

`users` menyimpan akun petugas. Email memiliki constraint `UNIQUE`; password
menyimpan hash; status dibatasi menjadi `active` atau `inactive`.

`citizens` menyimpan warga. NIK boleh kosong tetapi unik ketika diisi. Gender
dibatasi menjadi `Laki-laki` atau `Perempuan`.

`complaints` menyimpan laporan, status penanganan, response, dan path foto.
Statusnya: `Diajukan`, `Diverifikasi`, `Diproses`, `Selesai`, atau `Ditolak`.

Relasinya:

```sql
FOREIGN KEY (citizen_id) REFERENCES citizens(id)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
```

- `ON UPDATE CASCADE` meneruskan perubahan ID warga ke pengaduan.
- `ON DELETE RESTRICT` mencegah warga yang masih memiliki pengaduan dihapus.
- Index status dan tanggal mempercepat pembacaan pada kolom tersebut, dengan biaya
  tambahan ruang dan pemeliharaan ketika menulis data.

`AUTO_INCREMENT` membuat ID berikutnya otomatis. `IF NOT EXISTS` mencegah error
jika objek sudah ada, tetapi tidak memperbarui struktur tabel lama.

## Koneksi `config/database.php`

DSN adalah alamat koneksi PDO:

```php
$dsn = "mysql:host={$databaseHost};port={$databasePort};dbname={$databaseName};charset={$databaseCharset}";
$pdo = new PDO($dsn, $databaseUser, $databasePassword, $pdoOptions);
```

Opsi yang dipakai:

- `ERRMODE_EXCEPTION`: error database menjadi exception.
- `FETCH_ASSOC`: hasil default menjadi associative array.
- `EMULATE_PREPARES => false`: memakai prepared statement native MySQL.
- `utf8mb4`: mendukung Unicode lengkap.

Detail kegagalan koneksi ditulis ke log, sedangkan browser menerima pesan umum.

## Schema versus seed

- Schema membuat struktur database.
- Seed mengisi data awal setelah struktur tersedia.

Pilihan seed pertama:

```powershell
php database/seed_admin.php
```

Flow PHP seeder:

```text
pastikan PHP_SAPI adalah cli
→ koneksi PDO
→ cari email admin
→ sudah ada: berhenti
→ belum ada: password_hash → INSERT
```

Seeder bersifat idempotent: dijalankan berulang kali tidak menduplikasi admin.

Pilihan kedua adalah mengimpor `database/dummy-data.sql` melalui phpMyAdmin atau
MySQL client. File SQL tidak bisa dijalankan dengan perintah `php`.

Kredensial lokal:

```text
Email: admin@wargalapor.test
Password: admin12345
```

Kredensial demo ini harus diganti pada deployment nyata.

## Latihan

1. Apa perbedaan schema dan seed?
2. Mengapa password disimpan sebagai hash?
3. Apa akibat `ON DELETE RESTRICT`?

# Bab 3 - Autentikasi, session, dan logout

## Session

Session menyimpan state login di server. Browser menyimpan cookie yang membawa ID
session. `config/session.php` mengatur:

- `lifetime = 0`: cookie sampai browser ditutup.
- `secure`: hanya HTTPS jika request memakai HTTPS.
- `httponly`: JavaScript tidak dapat membaca cookie.
- `samesite = Lax`: mengurangi pengiriman cookie lintas situs.

## Flow login

```text
login.php mengirim POST
→ auth/login-process.php
→ validasi method dan input kosong
→ validasi format email
→ SELECT user berdasarkan email
→ password_verify(input, hash)
→ cek status active
→ session_regenerate_id(true)
→ simpan user_id, user_name, user_email
→ redirect dashboard
```

`password_verify()` membandingkan password dengan hash tanpa membuka hash menjadi
password asli. `session_regenerate_id(true)` mencegah session fixation setelah
login berhasil.

Pesan gagal dan email lama disimpan sementara dalam session, dibaca `login.php`,
lalu dihapus dengan `unset()`.

## Proteksi dan logout

`auth/auth-check.php` mengarahkan request tanpa `user_id` ke login. Header
`no-store` dan `no-cache` mencegah halaman rahasia dipakai kembali dari cache.

`logout.php` hanya menerima POST, mengosongkan `$_SESSION`, menghapus cookie,
menjalankan `session_destroy()`, lalu redirect ke login.

Catatan audit: form login dan logout saat ini belum membawa token CSRF. Token CSRF
project digunakan pada operasi CRUD. Jangan mengklaim login sudah memakai CSRF.

## Pengujian

- Email/password kosong atau format email salah harus ditolak.
- Password salah memberi pesan umum.
- Akun inactive tidak dapat login.
- Login benar membuat session dan membuka dashboard.
- Dashboard tanpa session mengarah ke login.
- Logout menghancurkan session dan halaman lama tidak aktif ketika Back ditekan.

# Bab 4 - Layout bersama dan responsive sidebar

Halaman internal menetapkan `$pageTitle` dan `$activePage`, lalu memuat:

```text
includes/header.php
→ includes/sidebar.php
→ includes/navbar.php
→ konten halaman
→ includes/footer.php
```

`header.php` memuat CSS dan `app.js` dengan `defer`, yaitu menunda eksekusi script
sampai HTML selesai diparsing tanpa menghambat parsing.

`sidebar.php` menyimpan menu dalam array `$navigationItems`; `foreach` menghasilkan
link dan `$activePage` menentukan `is-active` serta `aria-current`.

Flow responsive:

```text
Desktop: sidebar tetap terlihat
Mobile: CSS menggeser sidebar ke luar layar
Klik hamburger: JS menambah class sidebar-open
CSS menampilkan sidebar dan overlay
Klik overlay atau Escape: JS menghapus class
Kembali ke desktop: state mobile dibersihkan
```

Sidebar tetap ada dalam DOM. DOM adalah struktur objek yang dibuat browser dari
HTML. `aria-expanded` diperbarui agar keadaan menu terbaca teknologi bantu.

# Bab 5 - Dashboard dan agregasi data

`dashboard.php` mengambil total data dengan tiga subquery `COUNT(*)` untuk
`users`, `citizens`, dan `complaints`. Hasil masuk ke associative array `$summary`
dan di-cast menjadi integer sebelum ditampilkan.

## Monitoring status

`$complaintStatuses` memetakan nama status ke class CSS dan deskripsi. Seluruh
status dibuat bernilai nol terlebih dahulu:

```php
$statusCounts = array_fill_keys(array_keys($complaintStatuses), 0);
```

Database lalu menghitung kelompok:

```sql
SELECT status, COUNT(*) AS total
FROM complaints
GROUP BY status
```

`GROUP BY` mengelompokkan baris dengan status sama; `COUNT(*)` menghitung anggota
kelompok. `foreach` mengganti nilai nol dengan hasil database. Status tanpa data
tetap tampil sebagai nol. Untuk `n` pengaduan dan `k` status, pembacaan mendekati
`O(n)` dan pemetaan hasil `O(k)`.

Pengaduan terbaru memakai `INNER JOIN` ke `citizens`, diurutkan berdasarkan
`created_at` dan `id` terbaru, dibatasi lima baris, lalu disimpan dalam array
`$latestComplaints`. Semua data teks diamankan dengan `htmlspecialchars()`.

Latihan: mengapa `array_fill_keys()` tetap diperlukan walaupun ada `GROUP BY`?

# Bab 6 - Read Data Pengguna

## Daftar

```text
users.php → auth-check + database → SELECT → fetchAll → $users
→ foreach → tabel HTML
```

```php
$users = $statement->fetchAll(PDO::FETCH_ASSOC);
```

Ini memenuhi ketentuan data disimpan dalam variabel array sebelum ditampilkan.
Setiap hasil berupa associative array. Empty state dibuat jika `$users === []`.
Rendering `n` pengguna membutuhkan `O(n)` waktu dan `O(n)` ruang.

## Detail

```text
klik .detail-user-button
→ listener users-table-body membaca data-user-id
→ GET api/users/detail.php?id=<id>
→ validasi ID positif
→ SELECT WHERE id = :id LIMIT 1
→ JSON → fillDetailUserModal() → showModal()
```

Satu modal `detail-user-modal` dipakai untuk semua ID. Event delegation berarti
satu listener pada induk menangani tombol lama dan tombol hasil Create.

| Kondisi | Status |
|---|---|
| Detail berhasil | `200` |
| ID tidak valid | `422` |
| Tidak ditemukan | `404` |
| Session berakhir | `401` |

`textContent` mencegah data respons diperlakukan sebagai HTML. GET detail tidak
mengubah data sehingga tidak membutuhkan CSRF, tetapi tetap membutuhkan session.

# Bab 7 - Create dan Update Data Pengguna

Form Create membawa `csrf_token`, `name`, `email`, `phone`, `password`,
`password_confirmation`, dan `status`. JavaScript mencegah submit normal, membuat
`FormData`, lalu mengirim POST melalui `fetch()` tanpa refresh.

```text
auth API + method POST → CSRF → normalisasi → validasi
→ cek email unik → password_hash → INSERT → lastInsertId
→ SELECT data baru tanpa password → JSON 201
```

Pemeriksaan email sebelum INSERT memberi pesan ramah; constraint `UNIQUE` tetap
mencegah duplikasi akibat dua request bersamaan. Setelah sukses, `app.js` membuat
baris DOM, menghapus empty state, menomori ulang, mereset form, dan menutup modal.

Update memakai alur:

```text
Klik Edit → GET detail → isi modal → POST update → validasi + UPDATE
→ SELECT hasil → JSON → perbarui sel baris yang sama
```

Server mencegah akun session sendiri menjadi inactive. Password tidak dikirim
dalam update profil. Error `422` dipetakan per field dan `401` mengarah ke login.
Tombol disabled selama request dan dipulihkan dalam `finally`.

Validasi field `O(1)`, penambahan baris `O(1)`, penomoran ulang tabel `O(n)`.

# Bab 8 - Delete Data Pengguna

```text
Klik Hapus → modal konfirmasi → POST id + csrf_token
→ validasi auth, method, CSRF, ID → larang hapus akun sendiri
→ SELECT target → DELETE → cek rowCount() → JSON
→ hapus baris DOM → nomor ulang → modal sukses
```

Aturan akun sendiri diperiksa di HTML dan server. Browser berada di luar trust
boundary dan dapat dimodifikasi, sehingga server menjadi keputusan terakhir.

Prepared statement mencegah SQL injection dan CSRF mencegah situs lain mengirim
delete menggunakan cookie korban. Pencarian primary key mendekati `O(log n)`;
penomoran ulang DOM `O(n)`.

Status error penting: ID tidak valid `422`, akun sendiri `403`, tidak ditemukan
`404`, konflik constraint `409`, dan kegagalan server `500`.

# Bab 9 - CRUD Data Warga

Data warga memiliki `identity_number`, `name`, `gender`, `phone`, `hamlet`, dan
`address`. NIK, telepon, dan dusun boleh kosong; nama, gender, dan alamat wajib.
Gender hanya boleh `Laki-laki` atau `Perempuan`.

## Alur CRUD

Read menjalankan SELECT terbaru, `fetchAll()` ke `$citizens`, lalu `foreach`.
Detail memakai `GET api/citizens/detail.php?id=...`.

```text
Create: form → FormData → POST create.php → auth + CSRF + validasi
→ cek NIK unik → INSERT → SELECT hasil → JSON 201 → tambah baris DOM

Update: GET detail → isi modal → POST update.php → validasi
→ UPDATE → SELECT hasil → JSON → ubah baris DOM

Delete: konfirmasi → POST delete.php → validasi → DELETE
→ JSON → hapus baris DOM
```

Input opsional kosong diubah menjadi `null`. Saat Update, pemeriksaan NIK unik
mengecualikan ID yang sedang diedit agar NIK miliknya sendiri tidak dianggap
duplikat.

Jika warga mempunyai pengaduan, `ON DELETE RESTRICT` menolak DELETE. Endpoint
menerjemahkan error constraint menjadi respons `409` yang mudah dipahami.

Rendering daftar adalah `O(n)`. Pencarian ID atau NIK unik dengan index mendekati
`O(log n)`.

Pengujian penting: NIK kosong boleh, NIK duplikat ditolak, gender invalid ditolak,
edit berjalan tanpa refresh, warga tanpa pengaduan dapat dihapus, sedangkan warga
dengan pengaduan tidak dapat dihapus.

# Bab 10 - CRUD Data Pengaduan

## Read

`complaints.php` memakai `INNER JOIN` antara `complaints` dan `citizens`, mengurutkan
data terbaru, menyimpannya dalam `$complaints`, lalu membentuk tabel. Halaman juga
mengambil daftar warga untuk pilihan pelapor.

## Create

Field-nya: `csrf_token`, `citizen_id`, `title`, `category`, `location`,
`description`, `complaint_date`, dan `photo`. Status awal berasal dari default
schema `Diajukan`, bukan dipercaya dari browser.

```text
auth + POST + CSRF → validasi warga, teks, tanggal, foto
→ pastikan citizen_id ada → buat complaint_code acak
→ pindahkan foto → beginTransaction → INSERT → SELECT JOIN
→ commit → JSON 201
```

Tanggal divalidasi dengan `DateTimeImmutable::createFromFormat()` dan tidak boleh
melewati hari ini.

Foto bersifat opsional, maksimal 2 MB, harus berasal dari HTTP upload, dan MIME-nya
harus JPEG, PNG, atau WebP. MIME mengidentifikasi format isi file sehingga lebih
aman daripada percaya pada ekstensi nama asli. Nama baru dibuat menggunakan
`random_bytes(16)` dan database hanya menyimpan path relatif.

## Transaction dan Update

Transaction menyatukan operasi database: seluruh perubahan di-commit jika sukses
atau di-roll back jika gagal. Bila Create gagal setelah foto dipindah, foto baru
dihapus sebagai kompensasi.

Update dapat mengubah warga, isi, tanggal, status, response, dan foto. Tidak
memilih foto mempertahankan foto lama; foto baru mengganti yang lama;
`remove_photo=1` menghapus referensinya. Mengganti dan menghapus sekaligus ditolak.
Foto lama baru dihapus setelah commit berhasil.

## Delete

```text
beginTransaction → SELECT ... FOR UPDATE → DELETE → cek rowCount
→ commit → hapus file foto → JSON
```

`FOR UPDATE` mengunci baris target sampai transaction selesai agar request lain
tidak mengubahnya di tengah proses. Jika database sudah terhapus tetapi file gagal
dihapus, kegagalan file dicatat ke log; DELETE yang sudah commit tidak dibatalkan.

Database transaction tidak dapat mengembalikan file filesystem otomatis. Karena
itu kode memakai kompensasi manual untuk membersihkan foto baru saat query gagal.

# Bab 11 - Relasi database dan integritas data

Primary key mengidentifikasi satu baris secara unik. `complaints.citizen_id` adalah
foreign key yang harus cocok dengan `citizens.id`.

```text
satu warga → dapat memiliki banyak pengaduan
satu pengaduan → harus dimiliki tepat satu warga
```

Server mengecek keberadaan warga sebelum membuat pengaduan agar dapat memberi
pesan ramah. Foreign key tetap menjadi jaminan terakhir jika keadaan berubah di
antara pemeriksaan dan INSERT.

```text
Validasi aplikasi → pengalaman pengguna yang jelas
Constraint database → integritas data terakhir
```

Project memakai satu JOIN untuk mengambil pengaduan dan warga. Mengambil daftar
lebih dahulu lalu SELECT warga di dalam loop akan menimbulkan masalah N+1: satu
query daftar ditambah `n` query relasi.

Index penting:

- Primary key pada setiap `id`.
- Unique index pada email, NIK, dan kode pengaduan.
- Index eksplisit pada status dan tanggal pengaduan.
- Index relasi pada `citizen_id`.

Scan tanpa index adalah `O(n)`. Pencarian index tree biasanya mendekati `O(log n)`,
tergantung rencana eksekusi MySQL.

# Bab 12 - Validasi, keamanan, dan error handling

## Trust boundary

Trust boundary adalah batas ketika data yang tidak dipercaya masuk:

```text
form/query/file browser
→ $_POST, $_GET, atau $_FILES
→ normalisasi dan validasi PHP
→ prepared statement/filesystem
→ database, JSON, atau HTML
```

Validasi HTML seperti `required` dapat dilewati, sehingga server wajib memvalidasi
ulang.

## Lapisan yang sudah ada

- Session authentication pada halaman dan API.
- Pemeriksaan method request.
- CSRF pada Create, Update, dan Delete.
- Prepared statement untuk parameter SQL.
- `password_hash()`, `password_verify()`, dan regenerasi ID session.
- `htmlspecialchars()` pada HTML dan `textContent` pada DOM.
- Validasi ID positif, whitelist status dan gender.
- Validasi MIME, ukuran, sumber, dan nama acak upload.
- Constraint database sebagai pelindung terakhir.
- Pesan umum ke browser; detail exception masuk `error_log`.

CSRF memanfaatkan cookie korban untuk mengirim perubahan data dari situs lain.
Token acak disimpan dalam session, dikirim form, dan dibandingkan memakai
`hash_equals()`.

XSS adalah masuknya script ke halaman. `htmlspecialchars()` dan `textContent`
membuat data diperlakukan sebagai teks. SQL injection dicegah dengan placeholder
seperti `:id` yang memisahkan nilai input dari sintaks SQL.

## Kontrak JSON dan status HTTP

```json
{
  "success": true,
  "message": "Operasi berhasil.",
  "data": {}
}
```

Validasi gagal menambahkan object `errors` yang key-nya sama dengan nama field.

| Status | Arti di project |
|---|---|
| `200` | Read, Update, atau Delete berhasil |
| `201` | Create berhasil |
| `401` | Session tidak valid |
| `403` | CSRF atau hak aksi ditolak |
| `404` | Data tidak ditemukan |
| `405` | Method salah |
| `409` | Konflik constraint atau relasi |
| `422` | Input tidak valid |
| `500` | Kesalahan internal |

## Batas implementasi saat ini

- Kredensial database masih hardcoded untuk lokal; production sebaiknya memakai
  environment variables.
- Login dan logout belum memakai token CSRF.
- Belum ada rate limiting untuk membatasi percobaan login.
- Belum ada role/permission; semua user login mempunyai akses sama.
- Server production harus mencegah file dalam direktori upload dieksekusi sebagai
  script.

Catatan ini tidak menggagalkan scope ujian, tetapi menunjukkan pemahaman keamanan
dan kemampuan mengevaluasi pengembangan berikutnya.

# Bab 13 - JavaScript asynchronous dan pengelolaan DOM

## Model eksekusi

JavaScript browser berjalan pada event loop. Event klik atau submit memanggil
callback, yaitu fungsi yang disimpan untuk dijalankan ketika event terjadi.

```javascript
form.addEventListener('submit', async function (event) {
    event.preventDefault();
    const response = await fetch(form.action, {
        method: 'POST',
        body: new FormData(form),
    });
});
```

`fetch()` mengembalikan Promise, yaitu representasi hasil yang belum tersedia.
`await` menunda lanjutan fungsi async tersebut sampai hasil tersedia; browser tetap
dapat menggambar UI dan memproses event lain.

## Pola CRUD frontend

```text
ambil referensi elemen
→ pasang listener
→ validasi awal
→ ubah state tombol menjadi loading
→ fetch
→ parse JSON
→ tangani 401
→ periksa response.ok dan success
→ ubah DOM atau tampilkan error
→ finally pulihkan tombol
```

`response.ok` melihat status HTTP 2xx, sedangkan `result.success` memeriksa kontrak
bisnis JSON. Keduanya diperiksa agar frontend tidak menganggap semua JSON sebagai
hasil sukses.

## FormData

`new FormData(form)` mengambil pasangan `name=value` dari form. Ia juga mendukung
file upload sehingga pengaduan tidak perlu diserialisasi manual menjadi JSON.

## DOM yang aman

Baris tabel dibangun dengan `createElement()`, `textContent`, `appendChild()`, dan
`dataset`. Pendekatan ini lebih panjang daripada string `innerHTML`, tetapi lebih
aman untuk data eksternal dan mudah memperbarui satu sel.

Setelah operasi:

- Create menambah baris dan menghapus empty state.
- Update mengganti isi sel baris yang sama.
- Delete menghapus baris dan membuat empty state jika tabel menjadi kosong.
- Fungsi penomoran mengurutkan kembali nomor tampilan.

## Modal `dialog`

`showModal()` membuka dialog modal dan `close()` menutupnya. Project mendukung
tombol close, cancel, klik backdrop, serta Escape bawaan browser. Form dan pesan
error direset ketika lifecycle dialog selesai.

## Pembagian file JavaScript

- `assets/js/app.js`: sidebar, pengguna, dan warga.
- `assets/js/complaints.js`: pengaduan dan upload foto.

Pemisahan pengaduan masuk akal karena fiturnya paling kompleks. Namun `app.js`
sudah besar; pengembangan berikutnya dapat memisahkan `users.js`, `citizens.js`,
dan `layout.js` tanpa mengubah kontrak API.

## Kompleksitas

- Mencari satu baris dengan selector umumnya bergantung pada ukuran DOM.
- Membuat atau menghapus satu baris `O(1)` secara konseptual.
- Menomori seluruh tabel `O(n)`.
- Satu event delegation memakai satu listener, bukan `n` listener.

# Bab 14 - CSS, responsive design, dan aksesibilitas

## Struktur layout

`style.css` mengatur beberapa kelompok:

- login dan setup page;
- app shell, sidebar, navbar, content, footer;
- dashboard hero, statistic card, panel, dan grid;
- table, badge status, form, dialog, konfirmasi, dan modal sukses;
- media query untuk tablet dan mobile.

CSS Grid dipakai saat hubungan baris dan kolom penting, seperti dashboard. Flexbox
dipakai pada susunan satu dimensi seperti tombol, navbar, dan actions.

## Responsive design

Media query mengubah aturan saat viewport melewati batas tertentu. Dashboard dua
kolom menjadi satu kolom, statistic card menyusut, tabel memperoleh overflow
horizontal, dan sidebar berubah menjadi off-canvas pada mobile.

Untuk menyamakan tinggi dua panel dashboard dalam satu baris, parent grid perlu
meregangkan item, dan panel memakai tinggi penuh. Mengubah tinggi statis sebaiknya
dihindari karena konten mobile dapat terpotong.

## Penamaan class

Prefix seperti `dashboard-`, `sidebar-`, `navbar-`, `status-`, dan `modal-`
mengelompokkan tanggung jawab selector dan mengurangi benturan style.

## Aksesibilitas yang digunakan

- `lang="id"` menetapkan bahasa dokumen.
- Label form terhubung dengan `for` dan `id`.
- `scope="col"` membantu struktur tabel.
- `aria-current="page"` menandai navigasi aktif.
- `aria-expanded` menunjukkan keadaan sidebar.
- `aria-labelledby` memberi nama dialog.
- Elemen dekoratif memakai `aria-hidden="true"`.
- Tombol memakai elemen `<button>`, bukan `<div>` yang diberi klik.

## Pengujian visual

Uji minimal pada lebar 1440, 1024, 768, 540, dan 375 piksel:

- tidak ada konten utama tertutup sidebar;
- hamburger hanya berfungsi pada mobile;
- tabel dapat digeser horizontal;
- modal tidak keluar viewport;
- focus keyboard tetap terlihat;
- teks dan badge tidak saling menimpa.

# Bab 15 - Instalasi dan pengujian menyeluruh

## Prasyarat

- PHP 8.3 dengan ekstensi `pdo_mysql` dan `fileinfo`.
- MySQL atau MariaDB kompatibel.
- Browser modern.
- Folder `uploads/complaints` dapat ditulis oleh proses PHP.

Cek lingkungan:

```powershell
php -v
php -m
mysql --version
```

Perintah `mysql -u root` membuka client; perintah itu tidak menyalakan server
database. Nyalakan service MySQL melalui XAMPP Control Panel, Services Windows,
atau mekanisme instalasi MySQL yang digunakan.

## Langkah instalasi dari nol

### 1. Nyalakan MySQL

Pastikan service berjalan pada host dan port yang cocok dengan
`config/database.php`, yaitu `127.0.0.1:3306` secara default.

### 2. Buat schema

Pilihan phpMyAdmin:

1. Buka phpMyAdmin.
2. Pilih tab Import.
3. Pilih `database/warga_lapor.sql`.
4. Jalankan import.

Pilihan MySQL client:

```powershell
mysql -u root -p
```

Lalu dalam prompt MySQL:

```sql
SOURCE D:/bidang/fullstack/warga_lapor/database/warga_lapor.sql;
```

Jika akun root tidak memakai password, opsi `-p` dapat dihilangkan.

### 3. Buat administrator

Pilih satu metode.

Metode PHP:

```powershell
php database/seed_admin.php
```

Metode SQL: import `database/dummy-data.sql` melalui phpMyAdmin setelah schema.

### 4. Jalankan server PHP

Dari root project:

```powershell
php -S localhost:8000
```

Terminal harus tetap terbuka. Server berhenti jika proses dihentikan atau terminal
ditutup.

### 5. Buka aplikasi

```text
http://localhost:8000/
```

Gunakan hostname yang sama selama satu sesi. Server yang di-bind ke `localhost`
tidak selalu menerima koneksi melalui `127.0.0.1` pada semua konfigurasi sistem.

## Urutan diagnosis jika gagal login

1. Pastikan MySQL service aktif.
2. Pastikan database `warga_lapor` ada.
3. Jalankan `SELECT id, name, email, status FROM users;`.
4. Jika kosong, jalankan satu seed.
5. Pastikan status admin adalah `active`.
6. Pastikan konfigurasi koneksi cocok.
7. Hapus cookie localhost atau logout jika menguji session dari awal.
8. Lihat terminal PHP dan log error untuk kegagalan server.

## Pemeriksaan syntax

Periksa satu file:

```powershell
php -l index.php
```

Periksa semua file PHP di PowerShell:

```powershell
Get-ChildItem -Recurse -Filter *.php | ForEach-Object { php -l $_.FullName }
```

`php -l` hanya memeriksa syntax; ia tidak menguji query, session, atau perilaku UI.

## Peta endpoint

Semua endpoint membutuhkan session. GET hanya membaca data. POST perubahan data
membutuhkan token CSRF.

| Method | Endpoint | Fungsi |
|---|---|---|
| GET | `api/users/detail.php?id=` | detail pengguna |
| POST | `api/users/create.php` | tambah pengguna |
| POST | `api/users/update.php` | ubah pengguna |
| POST | `api/users/delete.php` | hapus pengguna |
| GET | `api/citizens/detail.php?id=` | detail warga |
| POST | `api/citizens/create.php` | tambah warga |
| POST | `api/citizens/update.php` | ubah warga |
| POST | `api/citizens/delete.php` | hapus warga |
| GET | `api/complaints/detail.php?id=` | detail pengaduan |
| POST | `api/complaints/create.php` | tambah pengaduan |
| POST | `api/complaints/update.php` | ubah pengaduan |
| POST | `api/complaints/delete.php` | hapus pengaduan |

## Test matrix manual

### Autentikasi

- Login benar membuka dashboard.
- Password salah tetap di login.
- Akun inactive ditolak.
- URL dashboard tanpa session mengarah ke login.
- Logout menghancurkan session.

### Pengguna

- Daftar tampil dari array `$users`.
- Create valid menambah baris tanpa refresh dan menutup modal.
- Email duplikat menampilkan error field.
- Detail menampilkan data ID yang dipilih.
- Update memperbarui baris tanpa refresh.
- Akun sendiri tidak dapat dinonaktifkan atau dihapus.
- Delete menampilkan konfirmasi dan modal sukses.

### Warga

- Create tanpa NIK diperbolehkan.
- NIK duplikat ditolak.
- Detail dan Update memakai data terbaru.
- Warga tanpa pengaduan dapat dihapus.
- Warga dengan pengaduan ditolak oleh foreign key.

### Pengaduan

- Create tanpa foto berhasil.
- Create dengan JPEG/PNG/WebP maksimal 2 MB berhasil.
- File salah atau terlalu besar ditolak.
- Tanggal masa depan ditolak.
- Warga yang tidak ada ditolak.
- Edit mempertahankan, mengganti, dan menghapus foto sesuai pilihan.
- Semua perubahan status valid dapat disimpan.
- Detail menampilkan warga, isi, status, response, dan foto.
- Delete menghapus data dan mencoba membersihkan foto.

### Responsive dan error

- Sidebar desktop dan mobile bekerja.
- Escape dan overlay menutup sidebar/modal.
- Tabel mobile dapat digeser.
- Matikan MySQL: pengguna mendapat pesan koneksi umum.
- Hapus session saat halaman terbuka lalu lakukan CRUD: respons `401` mengarah ke
  login.
- Ubah token CSRF melalui DevTools: request POST harus mendapat `403`.

## Pengujian yang belum tersedia

Project belum mempunyai automated test, test runner, atau mocking. Seluruh uji saat
ini manual. Pengembangan berikutnya dapat menambah PHPUnit untuk fungsi server dan
Playwright/Cypress untuk alur browser.

# Bab 16 - Simulasi presentasi dan pertanyaan asesor

## Naskah presentasi singkat

Gunakan struktur ini, jangan menghafal kata per kata:

> WargaLapor adalah aplikasi procedural monolith menggunakan PHP 8.3, MySQL,
> HTML, CSS, dan JavaScript native. PDO menghubungkan PHP ke MySQL menggunakan
> prepared statement. Aplikasi mempunyai autentikasi berbasis session, dashboard,
> CRUD pengguna, warga, dan pengaduan. Data awal halaman disimpan dalam array
> hasil `fetchAll()` lalu dirender dengan `foreach`. Create, Update, dan Delete
> menggunakan `fetch()` dan JSON sehingga halaman tidak refresh. Keamanan utamanya
> meliputi validasi server, CSRF, password hashing, session regeneration,
> prepared statement, output escaping, constraint database, dan validasi upload.

## Demo yang disarankan

1. Tunjukkan schema dan relasi tiga tabel.
2. Jalankan seed dan jelaskan sifat idempotent.
3. Login salah lalu login benar.
4. Tunjukkan dashboard dan jelaskan `COUNT`, `GROUP BY`, serta JOIN.
5. Tambah warga tanpa refresh.
6. Tambah pengaduan untuk warga tersebut.
7. Coba hapus warga itu dan jelaskan `ON DELETE RESTRICT`.
8. Update status pengaduan tanpa refresh.
9. Detail pengaduan dan foto.
10. Delete pengaduan, lalu delete warga.
11. Logout dan coba akses dashboard langsung.
12. Ubah viewport untuk menunjukkan responsive sidebar.

## Pertanyaan dan poin jawaban

### Mengapa memakai PDO?

PDO menyediakan interface koneksi database dan prepared statement. Pada project
ini parameter seperti email dan ID dipisahkan dari SQL sehingga lebih aman dari
SQL injection.

### Mengapa project ini monolith?

Semua modul memakai satu codebase, satu session, satu database, dan satu server
PHP. Tidak ada service terpisah yang berkomunikasi melalui jaringan.

### Bagaimana data disimpan dalam array sebelum ditampilkan?

Query dijalankan dengan PDO, lalu `fetchAll(PDO::FETCH_ASSOC)` menghasilkan array
baris. PHP melakukan `foreach` terhadap array itu untuk membangun tabel.

### Mengapa CRUD tidak me-refresh halaman?

JavaScript mencegah submit normal, mengirim `fetch()`, menerima JSON, lalu hanya
mengubah baris DOM yang berkaitan.

### Apa perbedaan session dan cookie?

Data session berada di server. Cookie browser membawa ID yang menghubungkan
request dengan session tersebut.

### Apa fungsi CSRF?

Token membuktikan bahwa request perubahan data berasal dari form yang dibuat dalam
session aplikasi, bukan request lintas situs yang memanfaatkan cookie korban.

### Apa bedanya validasi dan sanitasi output?

Validasi memutuskan apakah input memenuhi aturan bisnis. Output escaping seperti
`htmlspecialchars()` mengubah karakter khusus agar data aman ketika ditempatkan
dalam HTML.

### Mengapa validasi dilakukan di server jika HTML sudah `required`?

Aturan browser dapat dilewati melalui DevTools atau request langsung. Server adalah
batas kepercayaan sebelum data menyentuh database.

### Apa fungsi foreign key?

Foreign key memastikan `citizen_id` pada pengaduan selalu menunjuk warga yang ada.
`ON DELETE RESTRICT` menjaga pengaduan tidak kehilangan pemilik.

### Mengapa memakai transaction pada pengaduan?

Create, Update, dan Delete pengaduan memiliki beberapa langkah yang harus konsisten.
Transaction memastikan perubahan database di-commit sebagai satu kesatuan atau
dibatalkan dengan rollback.

### Mengapa menggunakan event delegation?

Satu listener pada `<tbody>` dapat menangani semua tombol, termasuk tombol yang
baru dibuat setelah Create. Ini menghindari pemasangan ulang listener per baris.

### Apa kelemahan project saat ini?

Belum ada automated test, rate limiting, role/permission, environment variables,
dan CSRF untuk login/logout. File JavaScript utama juga dapat dipecah agar lebih
mudah dirawat.

## Checklist persyaratan BNSP

| Persyaratan | Implementasi |
|---|---|
| Halaman login | `login.php` dan `auth/login-process.php` |
| Daftar data pengguna | `users.php` |
| Tambah tanpa refresh | `app.js` → `api/users/create.php` |
| Ubah tanpa refresh | `app.js` → `api/users/update.php` |
| Hapus tanpa refresh | `app.js` → `api/users/delete.php` |
| Database pengguna | tabel `users` |
| Data dalam array | `$users = fetchAll(PDO::FETCH_ASSOC)` |
| Stylesheet | `assets/css/style.css` |
| JavaScript | `assets/js/app.js` dan `complaints.js` |
| Server script PHP | halaman, auth, config, dan API PHP |

## Glosarium ringkas

- Associative array: array dengan key bernama seperti `name` dan `email`.
- Callback: fungsi yang dijalankan nanti ketika event terjadi.
- Constraint: aturan database yang wajib dipenuhi.
- DOM: representasi object dari HTML di browser.
- Endpoint: penerima request dengan kontrak input dan output tertentu.
- Foreign key: kolom yang menunjuk primary key tabel lain.
- Hash: hasil satu arah untuk memverifikasi password tanpa menyimpan password asli.
- Idempotent: dijalankan berulang kali menghasilkan keadaan akhir sama.
- Index: struktur bantu database untuk mempercepat pencarian.
- JSON: format pertukaran data antara API PHP dan JavaScript.
- Normalisasi input: merapikan nilai, misalnya `trim()` dan email lowercase.
- Prepared statement: SQL dengan placeholder dan nilai yang dikirim terpisah.
- Promise: representasi hasil operasi asynchronous yang belum selesai.
- Rendering: proses membentuk tampilan HTML atau DOM.
- Rollback: membatalkan perubahan transaction yang belum commit.
- Session: state pengguna yang disimpan server antar-request.
- Transaction: kelompok operasi database yang berhasil atau gagal sebagai satu unit.

## Cara belajar menggunakan dokumen ini

Untuk setiap bab:

1. Baca konsepnya.
2. Buka file yang disebut dan cari baris terkait.
3. Jelaskan ulang flow tanpa melihat dokumen.
4. Uji happy path dan minimal satu error path.
5. Ubah satu data melalui UI dan telusuri perubahan sampai database.
6. Kembalikan fokus ke alasan teknis, bukan hanya menghafal syntax.

Jika kamu mampu menjelaskan setiap panah pada flow dan alasan setiap lapisan
validasi, berarti kamu tidak hanya dapat menjalankan aplikasi tetapi memahami cara
kerjanya.







