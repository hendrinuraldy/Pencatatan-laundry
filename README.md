<img width="959" height="439" alt="image" src="https://github.com/user-attachments/assets/a63056f5-f624-4777-be44-e3be7ad546ea" />
<img width="959" height="437" alt="image" src="https://github.com/user-attachments/assets/7d408642-5ea6-4129-bc5e-390e64773f94" />



# 🧺 F&R Laundry - Sistem Pencatatan Laundry

F&R Laundry merupakan aplikasi berbasis web yang dibuat menggunakan **PHP Native** dan **MySQL** untuk membantu proses pencatatan dan pengelolaan usaha laundry. Sistem ini memudahkan admin dalam mengelola pelanggan, pesanan, transaksi, layanan, serta menghasilkan laporan secara lebih efisien.

---

## ✨ Fitur

- 🔐 Login dan Logout
- 👤 Registrasi Admin
- 📊 Dashboard
- 👥 Manajemen Pelanggan
- 📦 Manajemen Pesanan Laundry
- 💰 Manajemen Transaksi
- 🧺 Manajemen Layanan Laundry
- 📈 Laporan Transaksi
- ⚙️ Pengaturan Akun
- 👨‍💼 Kelola Admin
- 🤖 Integrasi AI (OpenRouter API) untuk fitur chatbot/asisten (opsional)

---

## 🛠️ Teknologi

- PHP Native
- MySQL
- HTML5
- CSS3
- JavaScript
- Bootstrap
- PDO (PHP Data Objects)

---

## 📁 Struktur Folder

```
fnr_laundry/
│
├── api/
├── assets/
│   └── css/
├── includes/
│   ├── auth.php
│   ├── config.php
│   ├── helpers.php
│   ├── header.php
│   └── footer.php
├── js/
├── pages/
│   ├── admin/
│   ├── dashboard.php
│   ├── pelanggan.php
│   ├── pesanan.php
│   ├── transaksi.php
│   ├── laporan.php
│   └── ...
├── database.sql
├── index.php
├── register.php
└── logout.php
```

---

## ⚙️ Instalasi

### 1. Clone Repository

```bash
git clone https://github.com/hendrinuraldy/Pencatatan-laundry.git
```

### 2. Pindahkan ke Folder XAMPP

```
xampp/htdocs/fnr_laundry
```

### 3. Import Database

Import file

```
database.sql
```

ke MySQL menggunakan phpMyAdmin.

### 4. Konfigurasi Database

Edit file

```
includes/config.php
```

Sesuaikan konfigurasi database.

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'fnr_laundry');
```

### 5. Jalankan Aplikasi

Buka browser

```
http://localhost/fnr_laundry
```

---

## 🤖 Konfigurasi OpenRouter (Opsional)

Jika ingin menggunakan fitur AI, isi API Key pada file:

```php
define("OPENROUTER_API_KEY", "YOUR_OPENROUTER_API_KEY");
```

**Jangan pernah mengunggah API Key ke GitHub.**

---

## 📸 Tampilan

Tambahkan screenshot aplikasi pada folder berikut.

```
screenshots/
```

Contoh:

- Login
- Dashboard
- Data Pelanggan
- Data Pesanan
- Laporan

---

## 📌 Fitur yang Tersedia

- Dashboard
- CRUD Pelanggan
- CRUD Layanan
- CRUD Pesanan
- CRUD Transaksi
- Status Laundry
- Laporan
- Profil Pengguna
- Kelola Admin
- Integrasi AI (Opsional)

---

## 👨‍💻 Developer

**Raldy Hendrianu**

GitHub:
https://github.com/hendrinuraldy

---

## 📄 Lisensi

Project ini dibuat untuk keperluan pembelajaran dan pengembangan sistem informasi laundry.
