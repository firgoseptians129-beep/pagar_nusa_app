# Pagar Nusa Temayang - Sistem Informasi Anggota

Sistem informasi manajemen anggota Pagar Nusa Kecamatan Temayang berbasis web menggunakan PHP Native dan MySQL.

## Fitur Utama

### Untuk User (Anggota):
- **Dashboard**: Ringkasan informasi akun dan status keanggotaan
- **Form Pendaftaran**: Isi data pribadi dan informasi keanggotaan
- **Data Saya**: Lihat dan edit data keanggotaan pribadi

### Untuk Admin:
- **Dashboard**: Statistik keseluruhan sistem
- **Kelola Anggota**: Verifikasi, tolak, atau hapus data anggota
- **Laporan**: Generate laporan dengan filter berdasarkan jenjang, desa, status
- **Kelola User**: Tambah, edit, hapus akun pengguna
- **Pengaturan**: Upload dan ganti logo organisasi

## Teknologi yang Digunakan

- **Backend**: PHP Native
- **Database**: MySQL
- **Frontend**: Bootstrap 5, Font Awesome 6, Inter Font
- **Authentication**: Session-based dengan password hashing

## Persyaratan Sistem

- PHP 7.4 atau lebih tinggi
- MySQL 5.7 atau lebih tinggi
- Web Server (Apache/Nginx)
- Browser modern dengan dukungan JavaScript

## Instalasi dan Setup

### 1. Clone atau Download Project

```bash
git clone https://github.com/username/pagar-nusa-app.git
cd pagar-nusa-app
```

### 2. Setup Database

1. Buat database baru di MySQL:
```sql
CREATE DATABASE pagar_nusa_temayang;
```

2. Import file `database.sql` ke database yang baru dibuat:
```bash
mysql -u username -p pagar_nusa_temayang < database.sql
```

### 3. Konfigurasi Database

Edit file `includes/db.php` dan sesuaikan dengan konfigurasi database Anda:

```php
<?php
$host = "localhost";
$username = "root";
$password = "";
$database = "pagar_nusa_temayang";

$conn = new mysqli($host, $username, $password, $database);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
```

### 4. Setup Direktori Upload

Buat direktori untuk upload file dan pastikan memiliki permission write:

```bash
mkdir uploads
chmod 755 uploads
```

### 5. Akses Aplikasi

Buka browser dan akses:
```
http://localhost/pagar-nusa-app/
```

## Akun Default

### Admin:
- **Username**: admin
- **Password**: admin123

### User:
- **Username**: user
- **Password**: user123

## Struktur Database

### Tabel `users`
- `id` (Primary Key)
- `name` (Nama lengkap)
- `username` (Username untuk login)
- `password` (Password ter-hash)
- `role` (admin/user)
- `created_at` (Timestamp)

### Tabel `anggota`
- `id` (Primary Key)
- `user_id` (Foreign Key ke users)
- `nama` (Nama lengkap anggota)
- `nik` (Nomor Induk Kependudukan)
- `tempat_lahir`, `tanggal_lahir`
- `alamat`, `desa`
- `jenjang` (Jenjang kepengurusan)
- `sabuk` (Tingkatan sabuk)
- `ranting` (Ranting/rayon)
- `no_hp` (Nomor HP/WhatsApp)
- `foto` (Nama file foto)
- `status_verifikasi` (pending/verified/rejected)
- `created_at` (Timestamp)

### Tabel `settings`
- `id` (Primary Key)
- `logo` (Nama file logo)
- `created_at` (Timestamp)

## Panduan Penggunaan

### Login
1. Buka halaman login
2. Masukkan username dan password
3. Sistem akan redirect sesuai role (admin/user)

### Untuk User:
1. **Dashboard**: Lihat status akun
2. **Form Pendataan**: Isi data lengkap (wajib upload foto)
3. **Data Saya**: Lihat data yang sudah diisi dan status verifikasi

### Untuk Admin:
1. **Dashboard**: Monitor statistik keseluruhan
2. **Data Anggota**: Kelola data anggota (verifikasi/tolak/hapus)
3. **Laporan**: Generate laporan dengan berbagai filter
4. **Kelola User**: Tambah/edit/hapus akun user
5. **Pengaturan**: Upload logo organisasi

## Keamanan

- Password menggunakan hashing dengan `password_hash()`
- Session management untuk autentikasi
- Input validation dan prepared statements
- File upload validation (hanya gambar, batas ukuran)
- Role-based access control

## Troubleshooting

### Error Database Connection
- Pastikan konfigurasi database di `includes/db.php` benar
- Pastikan MySQL service sedang berjalan
- Cek privilege user database

### Upload Foto Gagal
- Pastikan direktori `uploads/` memiliki permission write
- Cek ukuran file (maksimal 2MB)
- Pastikan format file (JPG, JPEG, PNG)

### Session Tidak Bekerja
- Pastikan PHP session sudah dikonfigurasi dengan benar
- Cek permission direktori session PHP

## Pengembangan

### Menambah Fitur Baru
1. Buat file PHP baru di direktori yang sesuai
2. Implementasikan logika di backend
3. Buat interface dengan Bootstrap
4. Update navigasi jika diperlukan

### Modifikasi Database
1. Update file `database.sql`
2. Update query di file PHP yang terkait
3. Test thoroughly sebelum production

## Lisensi

Project ini dibuat untuk keperluan internal Pagar Nusa Kecamatan Temayang.

## Kontak

Untuk pertanyaan atau dukungan teknis, hubungi tim pengembang.

---

**Versi**: 1.0.0
**Tanggal Rilis**: Desember 2024
**Developer**: Tim IT Pagar Nusa Temayang
