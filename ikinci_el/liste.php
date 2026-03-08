<?php
require_once __DIR__ . '/../config/config.php';
$sayfa_basligi = 'İkinci El Telefonlar';
giris_kontrol();
$pdo = db_baglan();

$filtre = $_GET['filtre'] ?? 'satışta';
$where = ($filtre !== 'hepsi') ? "WHERE t.durum='$filtre'" : '';

$telefonlar = $pdo->query("
    SELECT t.*, m.ad, m.soyad
    FROM ikinci_el_telefonlar t
    LEFT JOIN musteriler m ON t.alis_musteri_id = m.id
    $where
    ORDER BY t.olusturma_tarihi DESC
")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="bi bi-phone me-2"></i>İkinci El Telefonlar</h4>
    <a href="ekle.php" class="btn btn-primary btn-sm">
        <i class="bi bi-plus me-1"></i>Yeni Cihaz Ekle
    </a>
</div>

<?php flash_goster(); ?>

<!-- Filtreler -->
<div class="btn-group mb-3">
    <?php foreach (['satışta'=>'Satışta','satıldı'=>'Satıldı','tamir'=>'Tamirde','beklemede'=>'Beklemede','hepsi'=>'Tümü'] as $k=>$v): ?>
    <a href="?filtre=<?= $k ?>" class="btn btn-sm <?= $filtre===$k?'btn-primary':'btn-outline-primary' ?>">
        <?= $v ?>
    </a>
    <?php endforeach; ?>
</div>

<!-- Arama -->
<div class="card mb-3">
    <div class="card-body py-2">
        <input type="text" id="aramaInput" class="form-control form-control-sm"
               placeholder="Marka, model, IMEI ile ara...">
    </div>
</div>

<div class="row g-3 arama-tablosu">
    <?php if (empty($telefonlar)): ?>
    <div class="col-12">
        <div class="card">
            <div class="card-body text-center text-muted py-5">
                <i class="bi bi-phone-slash fs-1"></i>
                <p class="mt-2">Bu kategoride cihaz bulunamadı</p>
            </div>
        </div>
    </div>
    <?php else: ?>
    <?php foreach ($telefonlar as $t): ?>
    <div class="col-md-4 col-lg-3">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center p-2">
                <strong><?= temizle($t['marka'] . ' ' . $t['model']) ?></strong>
                <span class="badge bg-<?= $t['durum']==='satışta'?'success':($t['durum']==='satıldı'?'secondary':'warning') ?>">
                    <?= $t['durum'] ?>
                </span>
            </div>
            <div class="card-body p-2">
                <small class="text-muted d-block">IMEI: <?= temizle($t['imei'] ?? '-') ?></small>
                <small class="text-muted d-block">
                    <?= temizle($t['renk'] ?? '') ?>
                    <?= $t['hafiza'] ? ' / '.$t['hafiza'] : '' ?>
                    <?= $t['depolama'] ? ' / '.$t['depolama'] : '' ?>
                </small>
                <?php if ($t['ad']): ?>
                <small class="text-muted d-block">Alındı: <?= temizle($t['ad'].' '.$t['soyad']) ?></small>
                <?php endif; ?>
                <div class="mt-2">
                    <?php if ($t['alis_fiyati'] > 0): ?>
                    <small class="text-muted">Alış: <?= para_format($t['alis_fiyati']) ?></small><br>
                    <?php endif; ?>
                    <span class="text-success fw-bold"><?= para_format($t['satis_fiyati']) ?></span>
                </div>
            </div>
            <div class="card-footer p-2">
                <div class="btn-group w-100" role="group">
                    <a href="detay.php?id=<?= $t['id'] ?>" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-eye"></i>
                    </a>
                    <?php if ($t['durum'] === 'satışta'): ?>
                    <a href="sat.php?id=<?= $t['id'] ?>" class="btn btn-sm btn-success">
                        <i class="bi bi-bag-check me-1"></i>Sat
                    </a>
                    <?php endif; ?>
                    <a href="duzenle.php?id=<?= $t['id'] ?>" class="btn btn-sm btn-outline-warning">
                        <i class="bi bi-pencil"></i>
                    </a>
                    <a href="sil.php?id=<?= $t['id'] ?>" class="btn btn-sm btn-outline-danger silme-onay">
                        <i class="bi bi-trash"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
