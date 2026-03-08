-- Müşteri Takip Sistemi Veritabanı
-- Oluşturma Tarihi: 2026

CREATE DATABASE IF NOT EXISTS musteri_takip CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci;
USE musteri_takip;

-- Kullanıcılar (admin paneli girişi)
CREATE TABLE IF NOT EXISTS kullanicilar (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kullanici_adi VARCHAR(50) NOT NULL UNIQUE,
    sifre VARCHAR(255) NOT NULL,
    ad_soyad VARCHAR(100),
    rol ENUM('admin','operatör') DEFAULT 'operatör',
    olusturma_tarihi DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Müşteriler
CREATE TABLE IF NOT EXISTS musteriler (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tc_kimlik VARCHAR(11),
    ad VARCHAR(50) NOT NULL,
    soyad VARCHAR(50) NOT NULL,
    telefon VARCHAR(20),
    telefon2 VARCHAR(20),
    email VARCHAR(100),
    adres TEXT,
    sehir VARCHAR(50),
    not_alan TEXT,
    olusturma_tarihi DATETIME DEFAULT CURRENT_TIMESTAMP,
    guncelleme_tarihi DATETIME ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Operatör Hat Taahhütleri
CREATE TABLE IF NOT EXISTS taahhutler (
    id INT AUTO_INCREMENT PRIMARY KEY,
    musteri_id INT NOT NULL,
    operator_adi VARCHAR(100) NOT NULL,
    hat_numarasi VARCHAR(20),
    paket_adi VARCHAR(100),
    baslangic_tarihi DATE NOT NULL,
    bitis_tarihi DATE NOT NULL,
    taahhut_suresi_ay INT DEFAULT 12,
    ucret DECIMAL(10,2) DEFAULT 0.00,
    durum ENUM('aktif','bitti','iptal') DEFAULT 'aktif',
    notlar TEXT,
    olusturma_tarihi DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (musteri_id) REFERENCES musteriler(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Ürünler (barkodlu)
CREATE TABLE IF NOT EXISTS urunler (
    id INT AUTO_INCREMENT PRIMARY KEY,
    barkod VARCHAR(50) UNIQUE,
    urun_adi VARCHAR(200) NOT NULL,
    kategori VARCHAR(100),
    birim VARCHAR(20) DEFAULT 'adet',
    alis_fiyati DECIMAL(10,2) DEFAULT 0.00,
    satis_fiyati DECIMAL(10,2) DEFAULT 0.00,
    stok_adedi INT DEFAULT 0,
    notlar TEXT,
    olusturma_tarihi DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Veresiye Hesapları
CREATE TABLE IF NOT EXISTS veresiye_hesaplari (
    id INT AUTO_INCREMENT PRIMARY KEY,
    musteri_id INT NOT NULL,
    toplam_borc DECIMAL(10,2) DEFAULT 0.00,
    odenen_toplam DECIMAL(10,2) DEFAULT 0.00,
    kalan_borc DECIMAL(10,2) GENERATED ALWAYS AS (toplam_borc - odenen_toplam) STORED,
    durum ENUM('açık','kapalı') DEFAULT 'açık',
    acilis_tarihi DATETIME DEFAULT CURRENT_TIMESTAMP,
    guncelleme_tarihi DATETIME ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (musteri_id) REFERENCES musteriler(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Veresiye İşlemleri (borç ve ödeme detayları)
CREATE TABLE IF NOT EXISTS veresiye_islemleri (
    id INT AUTO_INCREMENT PRIMARY KEY,
    hesap_id INT NOT NULL,
    musteri_id INT NOT NULL,
    islem_turu ENUM('borç','ödeme') NOT NULL,
    tutar DECIMAL(10,2) NOT NULL,
    aciklama TEXT,
    barkod VARCHAR(50),
    urun_id INT,
    islem_tarihi DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (hesap_id) REFERENCES veresiye_hesaplari(id) ON DELETE CASCADE,
    FOREIGN KEY (musteri_id) REFERENCES musteriler(id) ON DELETE CASCADE,
    FOREIGN KEY (urun_id) REFERENCES urunler(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- İkinci El Telefonlar
CREATE TABLE IF NOT EXISTS ikinci_el_telefonlar (
    id INT AUTO_INCREMENT PRIMARY KEY,
    marka VARCHAR(50) NOT NULL,
    model VARCHAR(100) NOT NULL,
    imei VARCHAR(20) UNIQUE,
    renk VARCHAR(30),
    hafiza VARCHAR(30),
    depolama VARCHAR(30),
    durum ENUM('satışta','satıldı','tamir','beklemede') DEFAULT 'satışta',
    alis_fiyati DECIMAL(10,2) DEFAULT 0.00,
    satis_fiyati DECIMAL(10,2) DEFAULT 0.00,
    alis_tarihi DATE,
    alis_musteri_id INT,
    aciklama TEXT,
    fotograflar TEXT,
    olusturma_tarihi DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (alis_musteri_id) REFERENCES musteriler(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- İkinci El Telefon Satışları
CREATE TABLE IF NOT EXISTS ikinci_el_satislar (
    id INT AUTO_INCREMENT PRIMARY KEY,
    telefon_id INT NOT NULL,
    musteri_id INT NOT NULL,
    satis_fiyati DECIMAL(10,2) NOT NULL,
    odeme_turu ENUM('nakit','kredi kartı','veresiye','havale') DEFAULT 'nakit',
    satis_tarihi DATETIME DEFAULT CURRENT_TIMESTAMP,
    garanti_ay INT DEFAULT 0,
    notlar TEXT,
    FOREIGN KEY (telefon_id) REFERENCES ikinci_el_telefonlar(id),
    FOREIGN KEY (musteri_id) REFERENCES musteriler(id)
) ENGINE=InnoDB;

-- Bildirimler/Uyarılar
CREATE TABLE IF NOT EXISTS bildirimler (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tip ENUM('taahhüt','veresiye','stok','genel') NOT NULL,
    baslik VARCHAR(200) NOT NULL,
    mesaj TEXT,
    ilgili_id INT,
    okundu TINYINT(1) DEFAULT 0,
    olusturma_tarihi DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Varsayılan admin kullanıcısı (şifre: password)
INSERT INTO kullanicilar (kullanici_adi, sifre, ad_soyad, rol) VALUES
('admin', '$2y$10$EhCu4TDJw.QaCVkn4gA9Q.n2xoxKeopfqVPVI.hXXxt/FGrU8By9S', 'Sistem Yöneticisi', 'admin');
