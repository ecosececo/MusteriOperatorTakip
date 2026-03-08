<?php
// Veritabanı bağlantı ayarları
define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // MySQL kullanıcı adınızı girin
define('DB_PASS', '');           // MySQL şifrenizi girin
define('DB_NAME', 'musteri_takip');
define('DB_CHARSET', 'utf8mb4');

// Uygulama ayarları
define('APP_NAME', 'Müşteri Takip Sistemi');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'http://localhost:8080');

// Uyarı gün eşiği (kaç gün kala uyarı verilsin)
define('UYARI_GUN', 30);

// Zaman dilimi
date_default_timezone_set('Europe/Istanbul');

// Oturum başlat
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Veritabanı bağlantısı
function db_baglan() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            die('<div style="padding:20px;background:#f8d7da;color:#721c24;border-radius:5px;margin:20px;">
                <strong>Veritabanı bağlantı hatası!</strong><br>
                ' . htmlspecialchars($e->getMessage()) . '<br><br>
                Lütfen <code>config/config.php</code> dosyasındaki veritabanı ayarlarını kontrol edin.
            </div>');
        }
    }
    return $pdo;
}

// Giriş kontrolü
function giris_kontrol() {
    if (!isset($_SESSION['kullanici_id'])) {
        header('Location: ' . APP_URL . '/giris.php');
        exit;
    }
}

// XSS temizleme
function temizle($veri) {
    return htmlspecialchars(strip_tags(trim($veri)), ENT_QUOTES, 'UTF-8');
}

// Tarih formatla (Y-m-d → d.m.Y)
function tarih_format($tarih) {
    if (empty($tarih)) return '-';
    return date('d.m.Y', strtotime($tarih));
}

// Para formatla
function para_format($tutar) {
    return number_format((float)$tutar, 2, ',', '.') . ' ₺';
}

// Flash mesaj oluştur
function flash_mesaj($tip, $mesaj) {
    $_SESSION['flash'] = ['tip' => $tip, 'mesaj' => $mesaj];
}

// Flash mesaj göster
function flash_goster() {
    if (isset($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        $renk = ['success' => 'success', 'error' => 'danger', 'warning' => 'warning', 'info' => 'info'];
        $r = $renk[$f['tip']] ?? 'info';
        echo '<div class="alert alert-' . $r . ' alert-dismissible fade show" role="alert">
            ' . htmlspecialchars($f['mesaj']) . '
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>';
        unset($_SESSION['flash']);
    }
}
?>
