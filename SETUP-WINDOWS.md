# Panduan Setup Pagar Nusa App - Windows

## Persyaratan Sistem

Sebelum memulai, pastikan komputer Anda memenuhi persyaratan minimum:
- Windows 10 atau lebih tinggi
- RAM minimal 4GB
- Ruang disk kosong minimal 2GB

## Langkah 1: Install XAMPP

XAMPP adalah paket lengkap yang berisi Apache, MySQL, dan PHP yang diperlukan untuk menjalankan aplikasi PHP.

### Download XAMPP:
1. Buka browser dan kunjungi: https://www.apachefriends.org/download.html
2. Download versi terbaru XAMPP untuk Windows
3. Pilih versi PHP 8.1 atau 8.2 (rekomendasi)

### Install XAMPP:
1. Jalankan file installer yang sudah didownload
2. Pilih bahasa English atau Indonesia
3. Klik "Next" untuk melanjutkan
4. Pilih komponen yang akan diinstall (pastikan Apache, MySQL, PHP, phpMyAdmin tercentang)
5. Pilih folder instalasi (default: `C:\xampp`)
6. Klik "Install" dan tunggu proses instalasi selesai

## Langkah 2: Menjalankan XAMPP

1. Buka XAMPP Control Panel dari desktop atau Start Menu
2. Klik "Start" pada modul Apache
3. Klik "Start" pada modul MySQL
4. Pastikan kedua modul berwarna hijau (menandakan sudah berjalan)

## Langkah 3: Setup Database

### Menggunakan phpMyAdmin:
1. Buka browser dan kunjungi: http://localhost/phpmyadmin
2. Login dengan username: `root` dan password: kosong (default)
3. Klik menu "Databases" di bagian atas
4. Di kolom "Create database", isi:
   - Database name: `pagar_nusa_temayang`
   - Collation: `utf8mb4_general_ci`
5. Klik "Create"

### Import Database Schema:
1. Di phpMyAdmin, klik database `pagar_nusa_temayang` yang baru dibuat
2. Klik menu "Import" di bagian atas
3. Klik "Choose File" dan pilih file `database.sql` dari folder project
4. Klik "Go" untuk mengimport database

## Langkah 4: Konfigurasi Project

### Pindahkan Project ke XAMPP:
1. Salin folder `pagar-nusa-app` ke `C:\xampp\htdocs\`
2. Pastikan struktur folder menjadi: `C:\xampp\htdocs\pagar-nusa-app\`

### Konfigurasi Database Connection:
1. Buka file `C:\xampp\htdocs\pagar-nusa-app\includes\db.php`
2. Pastikan konfigurasi sudah benar (default sudah sesuai untuk XAMPP):
```php
<?php
$host = "localhost";
$username = "root";
$password = "";
$database = "pagar_nusa_temayang";
?>
```

### Setup Folder Upload:
1. Pastikan folder `C:\xampp\htdocs\pagar-nusa-app\uploads\` sudah ada
2. Jika belum ada, buat folder tersebut
3. Upload logo organisasi ke folder uploads dan rename menjadi `default-logo.png`

## Langkah 5: Mengakses Aplikasi

1. Buka browser dan kunjungi: http://localhost/pagar-nusa-app/
2. Anda akan diarahkan ke halaman login

## Akun Default untuk Testing

### Admin Account:
- **Username**: admin
- **Password**: admin123

### User Account:
- **Username**: user
- **Password**: user123

## Troubleshooting

### Apache Tidak Bisa Start:
- Pastikan port 80 tidak digunakan aplikasi lain (seperti Skype)
- Coba ubah port Apache di XAMPP Control Panel > Config > Apache (httpd.conf)
- Cari `Listen 80` dan ubah menjadi `Listen 8080`
- Restart Apache dan akses dengan: http://localhost:8080/pagar-nusa-app/

### MySQL Tidak Bisa Start:
- Pastikan port 3306 tidak digunakan aplikasi lain
- Coba ubah port MySQL di XAMPP Control Panel > Config > my.ini
- Cari `port = 3306` dan ubah menjadi `port = 3307`
- Update konfigurasi database di `db.php` jika diperlukan

### Error Database Connection:
- Pastikan MySQL service sedang berjalan
- Cek username dan password di `db.php`
- Pastikan database `pagar_nusa_temayang` sudah dibuat

### Upload Foto Tidak Berfungsi:
- Pastikan folder `uploads/` memiliki permission write
- Cek ukuran file (maksimal 2MB)
- Pastikan format file (JPG, JPEG, PNG)

### Halaman Tidak Bisa Dibuka:
- Pastikan Apache service sedang berjalan
- Cek URL yang benar: http://localhost/pagar-nusa-app/
- Clear cache browser

## Tips Penggunaan

1. **Backup Database**: Secara berkala backup database melalui phpMyAdmin > Export
2. **Security**: Ubah password default admin setelah setup
3. **File Upload**: Monitor folder uploads untuk mengelola storage
4. **Logs**: Cek error logs di `C:\xampp\apache\logs\error.log` jika ada masalah

## Uninstall (Jika Diperlukan)

1. Stop semua service di XAMPP Control Panel
2. Uninstall XAMPP melalui Control Panel > Programs and Features
3. Hapus folder `C:\xampp` jika diperlukan

## Dukungan

Jika mengalami kesulitan, pastikan:
- Semua langkah instalasi diikuti dengan benar
- XAMPP versi terbaru digunakan
- Antivirus tidak memblokir XAMPP
- Firewall mengizinkan koneksi localhost

Untuk bantuan lebih lanjut, hubungi tim pengembang.
