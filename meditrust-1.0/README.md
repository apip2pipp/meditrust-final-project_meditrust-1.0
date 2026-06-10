# MediTrust 1.0 - Audit Keamanan dan Patching

## 1. Deskripsi Project
MediTrust adalah aplikasi rekam medis sederhana berbasis PHP/MySQL untuk kebutuhan panel dokter. Aplikasi ini menyediakan login dokter, dashboard pasien, pencarian pasien, detail pasien, dan edit profil.

Audit ini fokus pada risiko keamanan web yang relevan dengan OWASP Testing Checklist, terutama autentikasi, kontrol akses, injeksi SQL, XSS, session management, dan perlindungan data sensitif.

## 2. Setup di Laragon
1. Pastikan Laragon sudah terpasang dan layanan Apache + MySQL aktif.
2. Simpan project di folder web root Laragon, misalnya:
   `c:\laragon\www\meditrust-final-project_meditrust-1.0\meditrust-1.0`
3. Buka project melalui browser:
   `http://localhost/meditrust-1.0/`
4. Jika database belum dibuat, import file `db/setup.sql` ke MySQL.

Catatan: jika Anda masih memakai database lama sebelum patch, jalankan migrasi berikut sekali saja agar kolom NIK cukup menampung ciphertext:
```sql
ALTER TABLE patients MODIFY nik VARCHAR(255) NOT NULL;
```

## 3. Cara Import Database
### Opsi phpMyAdmin
1. Buka `http://localhost/phpmyadmin`.
2. Buat database `meditrust_db` jika belum ada.
3. Pilih database tersebut.
4. Klik tab Import.
5. Pilih file `db/setup.sql`.
6. Jalankan import.

### Opsi CLI MySQL
```bash
mysql -u root -p meditrust_db < db/setup.sql
```

## 4. Struktur Folder Penting
- `login.php` - proses autentikasi dokter.
- `search.php` - pencarian pasien.
- `detail_pasien.php` - tampilan detail rekam medis.
- `edit_profil.php` - edit profil user aktif.
- `dashboard.php` - daftar pasien dan navigasi utama.
- `config/database.php` - koneksi database.
- `includes/security.php` - helper keamanan: session, escaping, enkripsi NIK.
- `includes/header.php` dan `includes/footer.php` - layout.
- `db/setup.sql` - skema dan seed data database.

## 5. Ringkasan Analisis OWASP Testing Checklist
Area yang diuji:
- Authentication Testing
- Session Management Testing
- Input Validation Testing
- Output Encoding / XSS Testing
- Access Control Testing
- Sensitive Data Exposure Testing
- Cryptography Testing

Hasil sebelum patch menunjukkan beberapa celah kritis pada autentikasi, query database, output HTML, dan penyimpanan data sensitif.

## 6. Vulnerability yang Ditemukan
### 1) SQL Injection pada login
File: `login.php`

Kode vulnerable sebelum patch:
```php
$password = md5($_POST['password']);
$sql = "SELECT * FROM users WHERE username='$username' AND password='$password'";
$result = mysqli_query($conn, $sql);
```

Masalah:
- Input user langsung digabung ke query.
- Password disimpan dengan MD5, mudah di-crack.

Dampak:
- Login bypass.
- Akses tidak sah ke dashboard dokter.

PoC payload:
```text
username: ' OR '1'='1' -- 
password: anything
```

### 2) SQL Injection pada pencarian pasien
File: `search.php`

Kode vulnerable sebelum patch:
```php
$name = $_GET['q'];
$query = "SELECT * FROM patients WHERE name LIKE '%$name%'";
$result = mysqli_query($conn, $query);
```

Masalah:
- Parameter pencarian disisipkan langsung ke query.

Dampak:
- Dump data pasien.
- Ekstraksi data sensitif melalui query manipulatif.

PoC payload:
```text
q=' OR '1'='1' -- 
```

### 3) SQL Injection pada detail pasien
File: `detail_pasien.php`

Kode vulnerable sebelum patch:
```php
$id = $_GET['id'];
$query = "SELECT * FROM patients WHERE id = $id";
$result = mysqli_query($conn, $query);
```

Masalah:
- `id` tidak divalidasi.
- Query menerima input mentah.

Dampak:
- Bypass filter data.
- Potensi union/error-based injection.

PoC payload:
```text
?id=1 OR 1=1
```

### 4) Stored XSS pada diagnosis pasien
File: `detail_pasien.php`

Kode vulnerable sebelum patch:
```php
<p>Diagnosis: <?php echo $row['diagnosis']; ?></p>
```

Masalah:
- Output HTML tidak di-escape.
- Field diagnosis dapat berisi HTML/JavaScript berbahaya.

Dampak:
- Session hijacking.
- Defacement halaman.
- Eksekusi JavaScript di browser dokter.

PoC payload:
```html
<script>alert(1)</script>
```

### 5) Sensitive Data Exposure pada NIK
File: `db/setup.sql` dan `search.php`

Kode vulnerable sebelum patch:
```sql
INSERT INTO patients (name, nik, diagnosis) VALUES ('Budi Santoso', '3515010101010001', 'Flu Burung');
```

Masalah:
- NIK disimpan plaintext.
- NIK ditampilkan langsung ke layar.

Dampak:
- Kebocoran data identitas pasien.
- Risiko pelanggaran privasi dan kepatuhan.

PoC:
- Buka pencarian pasien dan lihat NIK tampil langsung tanpa proteksi.

### 6) Broken Access Control / IDOR pada edit profil
File: `edit_profil.php`

Kode vulnerable sebelum patch:
```php
$user_id = $_GET['id'];
$update = "UPDATE users SET username = '$new_username' WHERE id = $user_id";
```

Masalah:
- ID profil dikendalikan lewat URL.
- User bisa mengubah profil user lain.

Dampak:
- Pengambilalihan akun.
- Perubahan data pengguna tanpa otorisasi.

PoC payload:
```text
/edit_profil.php?id=2
```

### 7) Weak Session Management
File: `login.php`, `dashboard.php`, `index.php`, `logout.php`

Masalah sebelum patch:
- Tidak ada `session_regenerate_id(true)`.
- Session cookie tidak dikonfigurasi `HttpOnly` / `SameSite`.
- Proteksi login tidak konsisten di halaman yang membutuhkan autentikasi.

Dampak:
- Session fixation.
- Pencurian session lebih mudah jika ada XSS atau malware browser.

## 7. Patch yang Dilakukan
### Autentikasi
- Mengganti MD5 dengan `password_hash()` dan `password_verify()`.
- Menambahkan `session_regenerate_id(true)` setelah login berhasil.
- Menambah helper session aman di `includes/security.php`.

### SQL Injection
- Semua query yang menerima input user dipindah ke prepared statement.
- Validasi input `id` dan `q` ditambahkan.

### XSS
- Output HTML yang berasal dari database atau input user sekarang dibungkus `htmlspecialchars()` melalui helper `mt_escape()`.
- Field diagnosis juga dirender aman dengan `nl2br(mt_escape(...))`.

### Sensitive Data
- Kolom `nik` sekarang disimpan dalam bentuk terenkripsi.
- Data dibuka kembali saat dibutuhkan dengan fungsi dekripsi.

### Proteksi Session / Auth
- `mt_require_login()` menolak akses jika session user tidak ada.
- Cookie session dikonfigurasi `HttpOnly`, `SameSite=Lax`, dan `Secure` saat HTTPS aktif.

## 8. Contoh Kode Before vs After
### Login
Before:
```php
$password = md5($_POST['password']);
$sql = "SELECT * FROM users WHERE username='$username' AND password='$password'";
```

After:
```php
$stmt = mysqli_prepare($conn, 'SELECT id, username, password, role FROM users WHERE username = ? LIMIT 1');
mysqli_stmt_bind_param($stmt, 's', $username);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if ($user && password_verify($password, $user['password'])) {
    session_regenerate_id(true);
}
```

### Output pasien
Before:
```php
<p>Diagnosis: <?php echo $row['diagnosis']; ?></p>
```

After:
```php
<p>Diagnosis: <?php echo nl2br(mt_escape($row['diagnosis'])); ?></p>
```

### NIK terenkripsi
Before:
```sql
nik VARCHAR(20)
```

After:
```sql
nik VARCHAR(255)
```

Alur enkripsi:
1. NIK plaintext masuk ke `mt_encrypt_nik()`.
2. Dibuat IV acak dengan `random_bytes(16)`.
3. Data dienkripsi dengan `openssl_encrypt(..., 'aes-256-cbc', ...)`.
4. IV dan ciphertext digabung lalu disimpan dalam bentuk base64.

Alur dekripsi:
1. Data base64 dibaca dari database.
2. IV dipisahkan dari ciphertext.
3. `openssl_decrypt()` mengembalikan NIK asli.
4. Nilai hasil dekripsi tetap di-escape sebelum ditampilkan.

Contoh helper:
```php
function mt_encrypt_nik(string $plainText): string
{
    $iv = random_bytes(16);
    $cipherText = openssl_encrypt($plainText, 'aes-256-cbc', MT_CRYPTO_KEY, OPENSSL_RAW_DATA, $iv);
    return base64_encode($iv . $cipherText);
}
```

## 9. Cara Testing Keamanan
### SQL Injection
- Login dengan payload:
  `username = ' OR '1'='1' -- `
- Pencarian pasien dengan payload:
  `q=' OR '1'='1' -- `
- Detail pasien dengan payload:
  `id=1 OR 1=1`

Hasil setelah patch:
- Query tidak bypass.
- Login gagal.
- Hasil pencarian tidak menampilkan data yang tidak semestinya.

### XSS
- Isi diagnosis dengan:
  `<script>alert(1)</script>`
- Buka halaman detail pasien.

Hasil setelah patch:
- Tag script tampil sebagai teks, bukan dieksekusi.

### Session
- Login dan lihat session berganti setelah autentikasi.
- Akses halaman protected tanpa login.

Hasil setelah patch:
- User diarahkan ke `login.php`.

## 10. Hasil Verifikasi Setelah Patch
Verifikasi lokal yang dijalankan pada server PHP built-in menunjukkan hasil berikut:
```text
LOGIN_OK
SQLI_LOGIN_BLOCKED
SEARCH_SQLI_BLOCKED
XSS_ESCAPED
```

Artinya:
- Login valid tetap berhasil.
- SQL Injection pada login diblokir.
- SQL Injection pada pencarian diblokir.
- Payload XSS tidak dieksekusi dan berhasil di-escape.

## 11. Kesimpulan Keamanan Aplikasi
Setelah patch, risiko utama pada MediTrust berkurang signifikan karena:
- autentikasi sudah memakai password hashing yang benar,
- query database sudah parameterized,
- output HTML aman dari XSS,
- session lebih kuat,
- NIK tidak lagi disimpan plaintext.

Aplikasi masih cocok untuk kebutuhan UAS / demonstrasi keamanan, tetapi untuk produksi tetap disarankan menambahkan:
- CSRF token,
- rate limiting login,
- audit logging,
- rotasi key enkripsi,
- dan role-based access control yang lebih tegas.
