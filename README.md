# 📱 Müşteri Takip Sistemi

Operatör bayiliği için geliştirilmiş kapsamlı PHP web uygulaması.

## 🚀 Özellikler

| Modül | Açıklama |
|-------|----------|
| 👤 **Müşteri Yönetimi** | Müşteri kaydı, düzenleme, silme, arama |
| 📅 **Taahhüt Takibi** | Hat taahhütleri, bitiş tarihi takibi, uyarılar |
| 💸 **Veresiye Takibi** | Borç/ödeme işlemleri, hesap bazlı takip |
| 📦 **Ürün & Barkod** | Barkodlu ürün yönetimi, hızlı arama |
| 📱 **İkinci El Telefon** | Alım/satım kaydı, IMEI takibi, kâr/zarar |
| 🔔 **Bildirimler** | Yaklaşan taahhüt uyarıları otomatik oluşturulur |

## ⚙️ Kurulum

### Gereksinimler
- PHP 8.0+
- MySQL 5.7+ veya MariaDB 10.3+
- Apache/Nginx (XAMPP, WAMP, MAMP veya hosting)

### Adımlar

1. **Proje klasörünü kopyala**
   ```
   /htdocs/musteri_takip/   (XAMPP için)
   ```

2. **Veritabanı oluştur**
   - phpMyAdmin aç
   - `db/musteri_takip.sql` dosyasını import et

3. **Config dosyasını düzenle**
   `config/config.php` içindeki bilgileri güncelleyin:
   ```php
   define('DB_USER', 'root');     // MySQL kullanıcı adı
   define('DB_PASS', '');         // MySQL şifresi
   define('APP_URL', 'http://localhost/musteri_takip');
   ```

4. **Tarayıcıda aç**
   ```
   http://localhost/musteri_takip/
   ```

### Varsayılan Giriş
| Kullanıcı Adı | Şifre |
|--------------|-------|
| `admin`      | `password` |

> ⚠️ Giriş yaptıktan sonra **Profil** sayfasından şifrenizi değiştirin!

## 📁 Klasör Yapısı

```
musteri_takip/
├── config/
│   └── config.php          # Veritabanı & uygulama ayarları
├── includes/
│   ├── header.php           # Üst menü
│   └── footer.php           # Alt kısım
├── assets/
│   ├── css/style.css        # Özel stiller
│   └── js/app.js            # JavaScript
├── db/
│   └── musteri_takip.sql    # Veritabanı şeması
├── musteriler/              # Müşteri CRUD
├── taahhutler/              # Taahhüt CRUD
├── veresiye/                # Veresiye modülü
├── urunler/                 # Ürün & barkod modülü
├── ikinci_el/               # İkinci el telefon modülü
├── index.php                # Dashboard
├── giris.php                # Giriş sayfası
├── cikis.php                # Çıkış
├── bildirimler.php          # Bildirimler
└── profil.php               # Profil & şifre
```

## 📌 Kullanım Notları

- **Taahhüt uyarısı:** Varsayılan 30 gün öncesinden uyarı verir. `config.php` içindeki `UYARI_GUN` sabitiyle değiştirilir.
- **Barkod okuma:** Barkod alanı aktif olduğunda barkod okuyucuyla otomatik tarama yapılır.
- **Veresiye:** Müşteriye borç eklendiğinde veya ödeme alındığında otomatik hesap güncellenir.
- **İkinci El Satış:** Veresiye ile satışta tutar otomatik veresiye hesabına borç olarak işlenir.
