-- ============================================
-- DATABASE: F&R Laundry Management System
-- ============================================
-- ============================================
-- TABLE: users (Admin & Karyawan)
-- ============================================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE,
    no_hp VARCHAR(20) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','karyawan') NOT NULL DEFAULT 'karyawan',
    is_active TINYINT(1) DEFAULT 1,
    remember_token VARCHAR(255) NULL,
    token_expires_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================
-- TABLE: pelanggan (Customers)
-- ============================================
CREATE TABLE pelanggan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    no_hp VARCHAR(20),
    alamat TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================
-- TABLE: layanan (Services)
-- ============================================
CREATE TABLE layanan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_layanan VARCHAR(100) NOT NULL,
    tipe ENUM('satuan','kiloan','meteran') NOT NULL DEFAULT 'kiloan',
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================
-- TABLE: harga_layanan (Service Prices per Duration)
-- ============================================
CREATE TABLE harga_layanan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    layanan_id INT NOT NULL,
    label_durasi VARCHAR(50) NOT NULL COMMENT 'e.g. Express 6 Jam, 1 Hari, 2 Hari',
    jam_estimasi INT NOT NULL COMMENT 'duration in hours',
    harga DECIMAL(12,2) NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (layanan_id) REFERENCES layanan(id) ON DELETE CASCADE
);

-- ============================================
-- TABLE: orders
-- ============================================
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    no_order VARCHAR(20) NOT NULL UNIQUE COMMENT 'e.g. ML4444/260530/001',
    pelanggan_id INT NOT NULL,
    user_id INT NOT NULL COMMENT 'karyawan yang input',
    status ENUM('dicuci','selesai','diambil','batal') DEFAULT 'dicuci',
    estimasi_selesai DATETIME,
    catatan TEXT,
    subtotal DECIMAL(12,2) DEFAULT 0,
    diskon DECIMAL(12,2) DEFAULT 0,
    total DECIMAL(12,2) DEFAULT 0,
    status_bayar ENUM('lunas','piutang') DEFAULT 'piutang',
    metode_bayar ENUM('tunai','qris','transfer','debit','kredit') DEFAULT 'tunai',
    nominal_bayar DECIMAL(12,2) DEFAULT 0,
    kembalian DECIMAL(12,2) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (pelanggan_id) REFERENCES pelanggan(id),
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- ============================================
-- TABLE: order_items
-- ============================================
CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    layanan_id INT NOT NULL,
    harga_layanan_id INT NOT NULL,
    nama_layanan VARCHAR(100),
    label_durasi VARCHAR(50),
    tipe VARCHAR(20),
    jumlah DECIMAL(8,2) NOT NULL COMMENT 'kg or pcs',
    harga_satuan DECIMAL(12,2) NOT NULL,
    subtotal DECIMAL(12,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (layanan_id) REFERENCES layanan(id),
    FOREIGN KEY (harga_layanan_id) REFERENCES harga_layanan(id)
);

-- ============================================
-- TABLE: order_counter (for auto-numbering)
-- ============================================
CREATE TABLE order_counter (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tanggal DATE NOT NULL UNIQUE,
    counter INT DEFAULT 0
);

-- ============================================
-- TABLE: notifikasi_log
-- ============================================
CREATE TABLE notifikasi_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    jenis ENUM('order_baru','selesai') NOT NULL,
    status ENUM('terkirim','gagal') DEFAULT 'terkirim',
    pesan TEXT,
    sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id)
);

-- ============================================
-- TABLE: printer_settings
-- ============================================
CREATE TABLE printer_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    tipe ENUM('bluetooth','pdf') DEFAULT 'bluetooth',
    device_name VARCHAR(100),
    device_address VARCHAR(50),
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- ============================================
-- SEED DATA
-- ============================================

-- Admin default
INSERT INTO users (nama, email, no_hp, password, role) VALUES
('Admin F&R', 'admin@fnrlaundry.com', '08111111111', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Annisa', 'annisa@fnrlaundry.com', '08222222222', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'karyawan');
-- Password: password

-- Sample customers
INSERT INTO pelanggan (nama, no_hp, alamat) VALUES
('Gesang', '082123940090', 'Blok C2 No 37'),
('Dina', '08829054456', 'Rawa Bebek'),
('Indah', '081287198844', 'Rawa Bebek'),
('Ade Rizki Amelia', '08562085271', 'Jl Pala 3 No 3'),
('Bpk. Ags', '081384777992', 'Rawa Bebek');

-- Layanan
INSERT INTO layanan (nama_layanan, tipe) VALUES
('Cuci + Setrika', 'kiloan'),
('Setrika Saja', 'kiloan'),
('Cuci Saja', 'kiloan'),
('Bed Cover', 'satuan'),
('Sepatu', 'satuan'),
('Karpet', 'meteran');

-- Harga Layanan - Cuci + Setrika (id=1)
INSERT INTO harga_layanan (layanan_id, label_durasi, jam_estimasi, harga) VALUES
(1, 'Express 6 Jam', 6, 10000),
(1, '1 Hari Selesai', 24, 8000),
(1, '2 Hari Selesai', 48, 7000),
(1, '3 Hari Selesai', 72, 6000);

-- Harga Layanan - Setrika Saja (id=2)
INSERT INTO harga_layanan (layanan_id, label_durasi, jam_estimasi, harga) VALUES
(2, 'Express 6 Jam', 6, 8000),
(2, '1 Hari Selesai', 24, 6000),
(2, '2 Hari Selesai', 48, 5000);

-- Harga Layanan - Cuci Saja (id=3)
INSERT INTO harga_layanan (layanan_id, label_durasi, jam_estimasi, harga) VALUES
(3, 'Express 6 Jam', 6, 7000),
(3, '1 Hari Selesai', 24, 5000),
(3, '2 Hari Selesai', 48, 4000);

-- Harga Layanan - Bed Cover (id=4)
INSERT INTO harga_layanan (layanan_id, label_durasi, jam_estimasi, harga) VALUES
(4, 'Express 6 Jam', 6, 50000),
(4, '2 Hari Selesai', 48, 35000);

-- Harga Layanan - Sepatu (id=5)
INSERT INTO harga_layanan (layanan_id, label_durasi, jam_estimasi, harga) VALUES
(5, '2 Hari Selesai', 48, 20000),
(5, '3 Hari Selesai', 72, 15000);

-- Harga Layanan - Karpet (id=6)
INSERT INTO harga_layanan (layanan_id, label_durasi, jam_estimasi, harga) VALUES
(6, '3 Hari Selesai', 72, 15000);