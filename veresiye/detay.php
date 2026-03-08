<?php
require_once __DIR__ . '/../config/config.php';
$sayfa_basligi = 'Veresiye Detay';
giris_kontrol();
$pdo = db_baglan();

$id = intval($_GET['id'] ?? 0);
$hesap = $pdo->prepare("
    SELECT v.id, v.musteri_id, v.toplam_borc, v.odenen_toplam,
           (v.toplam_borc - v.odenen_toplam) AS kalan_borc,
           v.durum, v.acilis_tarihi,
           m.ad, m.soyad, m.telefon, m.id AS musteri_id
    FROM veresiye_hesaplari v
    JOIN musteriler m ON v.musteri_id = m.id
    WHERE v.id=?
");
$hesap->execute([$id]);
$hesap = $hesap->fetch();
if (!$hesap) { flash_mesaj('error','Hesap bulunamadı.'); header('Location: liste.php'); exit; }

$islemler = $pdo->prepare("
    SELECT i.*, u.urun_adi
    FROM veresiye_islemleri i
    LEFT JOIN urunler u ON i.urun_id = u.id
    WHERE i.hesap_id=?
    ORDER BY i.islem_tarihi DESC
");
$islemler->execute([$id]);
$islemler = $islemler->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<?php flash_goster(); ?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">
        <i class="bi bi-credit-card me-2"></i>
        <?= temizle($hesap['ad'] . ' ' . $hesap['soyad']) ?> — Veresiye Hesabı
    </h4>
    <div>
        <a href="islem.php?musteri_id=<?= $hesap['musteri_id'] ?>" class="btn btn-success btn-sm">
            <i class="bi bi-plus me-1"></i>Yeni İşlem
        </a>
        <a href="<?= APP_URL ?>/musteriler/detay.php?id=<?= $hesap['musteri_id'] ?>" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-person me-1"></i>Müşteri
        </a>
        <a href="liste.php" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Geri
        </a>
    </div>
</div>

<!-- Özet kartlar -->
<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="card text-center border-danger">
            <div class="card-body">
                <div class="text-muted small">Toplam Borç</div>
                <div class="fs-3 fw-bold text-danger"><?= para_format($hesap['toplam_borc']) ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card text-center border-success">
            <div class="card-body">
                <div class="text-muted small">Toplam Ödeme</div>
                <div class="fs-3 fw-bold text-success"><?= para_format($hesap['odenen_toplam']) ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card text-center <?= $hesap['kalan_borc'] > 0 ? 'border-danger' : 'border-success' ?>">
            <div class="card-body">
                <div class="text-muted small">Kalan Borç</div>
                <div class="fs-3 fw-bold <?= $hesap['kalan_borc'] > 0 ? 'text-danger' : 'text-success' ?>">
                    <?= para_format($hesap['kalan_borc']) ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- İşlem geçmişi -->
<div class="card">
    <div class="card-header">
        <i class="bi bi-clock-history me-2"></i>İşlem Geçmişi
    </div>
    <div class="card-body p-0">
        <?php if (empty($islemler)): ?>
            <p class="text-muted text-center py-4">İşlem kaydı yok</p>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr><th>Tarih</th><th>Tür</th><th>Açıklama</th><th>Barkod</th><th>Tutar</th></tr>
                </thead>
                <tbody>
                <?php foreach ($islemler as $i): ?>
                <tr class="<?= $i['islem_turu']==='borç'?'table-danger':'table-success' ?>">
                    <td><?= tarih_format($i['islem_tarihi']) ?></td>
                    <td>
                        <span class="badge <?= $i['islem_turu']==='borç'?'bg-danger':'bg-success' ?>">
                            <?= $i['islem_turu']==='borç'?'+ Borç':'- Ödeme' ?>
                        </span>
                    </td>
                    <td><?= temizle($i['aciklama'] ?? ($i['urun_adi'] ?? '-')) ?></td>
                    <td><small class="text-muted"><?= temizle($i['barkod'] ?? '-') ?></small></td>
                    <td class="fw-bold <?= $i['islem_turu']==='borç'?'text-danger':'text-success' ?>">
                        <?= $i['islem_turu']==='borç'?'+':'-' ?><?= para_format($i['tutar']) ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
