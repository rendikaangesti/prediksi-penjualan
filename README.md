# Panduan Instalasi Natasya Dashboard

Berikut adalah langkah-langkah untuk menginstal dan menjalankan proyek ini di komputer baru.

## Persyaratan Sistem (Requirements)
Pastikan komputer Anda sudah terinstal perangkat lunak berikut:
1. **Web Server Lokal**: Laragon, XAMPP, atau aplikasi sejenis (sudah termasuk Apache/Nginx, PHP, dan MySQL).
2. **Python**: Diperlukan untuk memproses data dari Excel ke Database dan untuk modul prediksi.
3. **Library Python**: `pandas`, `numpy`, `mysql-connector-python`, `openpyxl`, `scikit-learn`, dan `tensorflow`.
4. **Composer**: (Opsional, jika ada library PHP tambahan, walaupun proyek ini sepertinya murni PHP Native).

---

## Langkah-langkah Instalasi

### 1. Pindahkan Proyek ke Folder Web Server
- Salin folder proyek `natasya-dashboard` ke direktori root dari web server Anda.
  - **Laragon**: Pindahkan ke `C:\laragon\www\`
  - **XAMPP**: Pindahkan ke `C:\xampp\htdocs\`

### 2. Setup Konfigurasi Database (MySQL)
1. Buka pengelola database Anda (seperti HeidiSQL, phpMyAdmin, atau DBeaver).
2. Buat database baru dengan nama: **`db_prediksi_penjualan`**.
3. **Penting:** Pastikan pengaturan user dan password database di komputer baru sesuai dengan konfigurasi proyek.
   - Buka file `config/database.php`
   - Buka juga file `import_excel_ke_db.py`
   - Default yang digunakan proyek saat ini adalah:
     - Username: `root`
     - Password: `bayu123#`
     *(Ubah bagian password tersebut sesuai dengan password MySQL di komputer lokal Anda, biarkan kosong `""` jika Anda menggunakan XAMPP secara default tanpa password).*

### 3. Setup Struktur Tabel dan Import Data
Karena proyek ini membutuhkan data training dari Excel:
1. Buat tabel yang dibutuhkan (seperti tabel `users` untuk login dan `data_penjualan` untuk data Excel). *Catatan: Jika ada file `.sql` bawaan, silakan import file tersebut ke database.*
2. Untuk memasukkan data penjualan secara otomatis dari file Excel (`Data_Training_Natasya__1_.xlsx`), buka **Command Prompt** atau **Terminal** di dalam folder proyek.
3. Instal dependencies Python yang dibutuhkan terlebih dahulu:
   ```bash
   pip install pandas numpy mysql-connector-python openpyxl scikit-learn tensorflow
   ```
4. Jalankan script import Python:
   ```bash
   python import_excel_ke_db.py
   ```
   *Script ini akan secara otomatis membersihkan (truncate) tabel `data_penjualan` dan memasukkan data baru dari Excel ke database MySQL.*

### 4. Menjalankan Aplikasi
1. Pastikan Web Server dan Database (Apache & MySQL) di Laragon/XAMPP dalam status berjalan (Start).
2. Buka browser (Chrome, Firefox, dsb).
3. Akses URL proyek: 
   ```text
   http://localhost/natasya-dashboard/
   ```
4. Anda akan diarahkan ke halaman login. Masukkan username dan password yang ada di tabel `users` untuk mengakses Dashboard.

---
**Catatan Tambahan:**
Pastikan module Python dapat diakses dengan baik di Command Prompt, dan periksa kembali konfigurasi database jika terjadi _error connection refused_.
