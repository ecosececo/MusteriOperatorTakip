<?php
require_once __DIR__ . '/../config/config.php';
$sayfa_basligi = 'Cihaz Detay';
giris_kontrol();
$pdo = db_baglan();

$id = intval($_GET['id'] ?? 0);
$stmt = $pdo->prepare("
    SELECT t.*, m.ad AS alis_musteri_adi, m.soyad AS alis_musteri_soyadi
    FROM ikinci_el_telefonlar t
    LEFT JOIN musteriler m ON t.alis_musteri_id = m.id
    WHERE t.id=?
");
$stmt->execute([$id]);
$telefon = $stmt->fetch();
if (!$telefon) { flash_mesaj('error','Cihaz bulunamadı.'); header('Location: liste.php'); exit; }

// Satış bilgisi
$satis = $pdo->prepare("
    SELECT s.*, m.ad, m.soyad, m.telefon AS musteri_tel
    FROM ikinci_el_satislar s
    JOIN musteriler m ON s.musteri_id = m.id
    WHERE s.telefon_id=?
    ORDER BY s.satis_tarihi DESC
    LIMIT 1
");
$satis->execute([$id]);
$satis = $satis->fetch();

include __DIR__ . '/../includes/header.php';
?>

<?php flash_goster(); ?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">
        <i class="bi bi-phone me-2"></i>
        <?= temizle($telefon['marka'] . ' ' . $telefon['model']) ?>
    </h4>
    <div>
        <?php if ($telefon['durum'] === 'satışta'): ?>
        <a href="sat.php?id=<?= $id ?>" class="btn btn-success btn-sm">
            <i class="bi bi-bag-check me-1"></i>Sat
        </a>
        <?php endif; ?>
        <a href="duzenle.php?id=<?= $id ?>" class="btn btn-warning btn-sm">
            <i class="bi bi-pencil me-1"></i>Düzenle
        </a>
        <a href="liste.php" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Geri
        </a>
    </div>
</div>

<div class="row g-3">
    <div class="col-md-5">
        <div class="card">
            <div class="card-header">Cihaz Bilgileri</div>
            <div class="card-body">
                <table class="table table-sm table-borderless mb-0">
                    <tr><th>Marka</th><td><?= temizle($telefon['marka']) ?></td></tr>
                    <tr><th>Model</th><td><?= temizle($telefon['model']) ?></td></tr>
                    <tr><th>IMEI</th><td><code><?= temizle($telefon['imei'] ?? '-') ?></code></td></tr>
                    <tr><th>Renk</th><td><?= temizle($telefon['renk'] ?? '-') ?></td></tr>
                    <tr><th>RAM</th><td><?= temizle($telefon['hafiza'] ?? '-') ?></td></tr>
                    <tr><th>Depolama</th><td><?= temizle($telefon['depolama'] ?? '-') ?></td></tr>
                    <tr><th>Durum</th><td>
                        <span class="badge bg-<?= $telefon['durum']==='satışta'?'success':($telefon['durum']==='satıldı'?'secondary':'warning') ?>">
                            <?= $telefon['durum'] ?>
                        </span>
                    </td></tr>
                    <tr><th>Alış Tarihi</th><td><?= tarih_format($telefon['alis_tarihi']) ?></td></tr>
                    <tr><th>Alış Fiyatı</th><td><?= para_format($telefon['alis_fiyati']) ?></td></tr>
                    <tr><th>Satış Fiyatı</th><td class="fw-bold text-success fs-5"><?= para_format($telefon['satis_fiyati']) ?></td></tr>
                    <?php if ($telefon['alis_musteri_adi']): ?>
                    <tr><th>Alındığı Kişi</th><td><?= temizle($telefon['alis_musteri_adi'].' '.$telefon['alis_musteri_soyadi']) ?></td></tr>
                    <?php endif; ?>
                    <?php if ($telefon['aciklama']): ?>
                    <tr><th>Açıklama</th><td><?= temizle($telefon['aciklama']) ?></td></tr>
                    <?php endif; ?>
                </table>
            </div>
        </div>
    </div>

    <div class="col-md-7">
        <?php if ($satis): ?>
        <div class="card border-success">
            <div class="card-header bg-success text-white">
                <i class="bi bi-check-circle me-2"></i>Satış Bilgisi
            </div>
            <div class="card-body">
                <table class="table table-sm table-borderless mb-0">
                    <tr><th>Alıcı</th>
                        <td><a href="<?= APP_URL ?>/musteriler/detay.php?id=<?= $satis['musteri_id'] ?>">
                            <?= temizle($satis['ad'].' '.$satis['soyad']) ?>
                        </a></td></tr>
                    <tr><th>Telefon</th><td><?= temizle($satis['musteri_tel']) ?></td></tr>
                    <tr><th>Satış Fiyatı</th><td class="fw-bold text-success"><?= para_format($satis['satis_fiyati']) ?></td></tr>
                    <tr><th>Ödeme</th><td><span class="badge bg-info"><?= temizle($satis['odeme_turu']) ?></span></td></tr>
                    <tr><th>Garanti</th><td><?= $satis['garanti_ay'] > 0 ? $satis['garanti_ay'].' ay' : '-' ?></td></tr>
                    <tr><th>Satış Tarihi</th><td><?= tarih_format($satis['satis_tarihi']) ?></td></tr>
                    <?php if ($satis['notlar']): ?>
                    <tr><th>Notlar</th><td><?= temizle($satis['notlar']) ?></td></tr>
                    <?php endif; ?>
                </table>
                <?php
                $kar = $satis['satis_fiyati'] - $telefon['alis_fiyati'];
                ?>
                <div class="mt-3 p-3 <?= $kar >= 0 ? 'bg-success' : 'bg-danger' ?> bg-opacity-10 rounded">
                    <strong>Kâr/Zarar:</strong>
                    <span class="<?= $kar >= 0 ? 'text-success' : 'text-danger' ?> fw-bold">
                        <?= $kar >= 0 ? '+' : '' ?><?= para_format($kar) ?>
                    </span>
                </div>
            </div>
        </div>
        <?php else: ?>
        <div class="card">
            <div class="card-body text-center py-5">
                <i class="bi bi-bag-x fs-1 text-muted"></i>
                <p class="text-muted mt-2">Bu cihaz henüz satılmadı</p>
                <?php if ($telefon['durum'] === 'satışta'): ?>
                <a href="sat.php?id=<?= $id ?>" class="btn btn-success">
                    <i class="bi bi-bag-check me-1"></i>Şimdi Sat
                </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
