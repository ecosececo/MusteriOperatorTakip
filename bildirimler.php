<?php
require_once __DIR__ . '/config/config.php';
$sayfa_basligi = 'Bildirimler';
giris_kontrol();
$pdo = db_baglan();

// Tüm bildirimleri okundu yap
$pdo->query("UPDATE bildirimler SET okundu=1");

// Otomatik bildirim oluştur (taahhütler)
$pdo->query("DELETE FROM bildirimler WHERE tip='taahhüt'");

$yaklasanlar = $pdo->query("
    SELECT t.id, m.ad, m.soyad, t.operator_adi, t.bitis_tarihi,
           DATEDIFF(t.bitis_tarihi, CURDATE()) AS kalan
    FROM taahhutler t
    JOIN musteriler m ON t.musteri_id = m.id
    WHERE t.durum='aktif'
      AND t.bitis_tarihi BETWEEN DATE_SUB(CURDATE(), INTERVAL 7 DAY) AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
")->fetchAll();

foreach ($yaklasanlar as $y) {
    $kalan = $y['kalan'];
    if ($kalan < 0) {
        $mesaj = "{$y['ad']} {$y['soyad']} - {$y['operator_adi']} hattı " . abs($kalan) . " gün önce doldu!";
        $tip = 'taahhüt';
        $baslik = '⚠️ Süresi Doldu';
    } elseif ($kalan <= 7) {
        $mesaj = "{$y['ad']} {$y['soyad']} - {$y['operator_adi']} hattı $kalan gün içinde bitiyor!";
        $baslik = '🔴 Kritik Uyarı';
        $tip = 'taahhüt';
    } else {
        $mesaj = "{$y['ad']} {$y['soyad']} - {$y['operator_adi']} hattı $kalan gün içinde bitiyor.";
        $baslik = '🟡 Yaklaşan Bitiş';
        $tip = 'taahhüt';
    }
    $pdo->prepare("INSERT INTO bildirimler (tip,baslik,mesaj,ilgili_id,okundu) VALUES (?,?,?,?,0)")
        ->execute([$tip, $baslik, $mesaj, $y['id']]);
}

$bildirimler = $pdo->query("SELECT * FROM bildirimler ORDER BY olusturma_tarihi DESC LIMIT 50")->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="bi bi-bell me-2"></i>Bildirimler</h4>
    <a href="index.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-house me-1"></i>Ana Sayfa</a>
</div>

<?php if (empty($bildirimler)): ?>
<div class="card">
    <div class="card-body text-center py-5">
        <i class="bi bi-bell-slash fs-1 text-muted"></i>
        <p class="text-muted mt-2">Bildirim yok</p>
    </div>
</div>
<?php else: ?>
<div class="list-group">
    <?php foreach ($bildirimler as $b): ?>
    <div class="list-group-item <?= !$b['okundu'] ? 'list-group-item-warning' : '' ?>">
        <div class="d-flex justify-content-between">
            <strong><?= temizle($b['baslik']) ?></strong>
            <small class="text-muted"><?= tarih_format($b['olusturma_tarihi']) ?></small>
        </div>
        <p class="mb-0"><?= temizle($b['mesaj']) ?></p>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
