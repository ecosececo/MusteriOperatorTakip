<?php
require_once __DIR__ . '/../config/config.php';
$sayfa_basligi = 'Müşteri Listesi';
giris_kontrol();
$pdo = db_baglan();

// Arama
$arama = isset($_GET['q']) ? trim($_GET['q']) : '';
if ($arama) {
    $stmt = $pdo->prepare("
        SELECT m.*,
               COUNT(DISTINCT t.id) AS taahhut_sayisi,
               COALESCE((
                   SELECT (toplam_borc - odenen_toplam) FROM veresiye_hesaplari
                   WHERE musteri_id = m.id AND durum='açık'
                   ORDER BY id DESC LIMIT 1
               ), 0) AS veresiye_borc
        FROM musteriler m
        LEFT JOIN taahhutler t ON t.musteri_id = m.id AND t.durum='aktif'
        WHERE m.ad LIKE :q OR m.soyad LIKE :q OR m.telefon LIKE :q OR m.tc_kimlik LIKE :q
        GROUP BY m.id
        ORDER BY m.ad
    ");
    $stmt->execute([':q' => '%' . $arama . '%']);
} else {
    $stmt = $pdo->query("
        SELECT m.*,
               COUNT(DISTINCT t.id) AS taahhut_sayisi,
               COALESCE((
                   SELECT (toplam_borc - odenen_toplam) FROM veresiye_hesaplari
                   WHERE musteri_id = m.id AND durum='açık'
                   ORDER BY id DESC LIMIT 1
               ), 0) AS veresiye_borc
        FROM musteriler m
        LEFT JOIN taahhutler t ON t.musteri_id = m.id AND t.durum='aktif'
        GROUP BY m.id
        ORDER BY m.olusturma_tarihi DESC
    ");
}
$musteriler = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="bi bi-people me-2"></i>Müşteriler</h4>
    <a href="<?= APP_URL ?>/musteriler/ekle.php" class="btn btn-primary btn-sm">
        <i class="bi bi-person-plus me-1"></i>Yeni Müşteri
    </a>
</div>

<?php flash_goster(); ?>

<!-- Arama -->
<div class="card mb-3">
    <div class="card-body py-2">
        <form method="GET" class="row g-2">
            <div class="col-md-6">
                <input type="text" name="q" class="form-control form-control-sm"
                       placeholder="Ad, soyad, telefon veya TC ile ara..."
                       value="<?= temizle($arama) ?>">
            </div>
            <div class="col-auto">
                <button class="btn btn-sm btn-outline-primary" type="submit">
                    <i class="bi bi-search me-1"></i>Ara
                </button>
                <?php if ($arama): ?>
                <a href="liste.php" class="btn btn-sm btn-outline-secondary">Temizle</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover arama-tablosu paginated-table mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Ad Soyad</th>
                        <th>TC Kimlik</th>
                        <th>Telefon</th>
                        <th>Şehir</th>
                        <th>Aktif Taahhüt</th>
                        <th>Veresiye</th>
                        <th>Kayıt</th>
                        <th>İşlem</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($musteriler)): ?>
                    <tr><td colspan="9" class="text-center text-muted py-4">Kayıt bulunamadı</td></tr>
                <?php else: ?>
                    <?php foreach ($musteriler as $i => $m): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td>
                            <a href="<?= APP_URL ?>/musteriler/detay.php?id=<?= $m['id'] ?>" class="fw-semibold text-decoration-none">
                                <?= temizle($m['ad'] . ' ' . $m['soyad']) ?>
                            </a>
                        </td>
                        <td><?= temizle($m['tc_kimlik'] ?? '-') ?></td>
                        <td><a href="tel:<?= temizle($m['telefon']) ?>"><?= temizle($m['telefon']) ?></a></td>
                        <td><?= temizle($m['sehir'] ?? '-') ?></td>
                        <td>
                            <?php if ($m['taahhut_sayisi'] > 0): ?>
                                <span class="badge bg-success"><?= $m['taahhut_sayisi'] ?> adet</span>
                            <?php else: ?>
                                <span class="text-muted small">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($m['veresiye_borc'] > 0): ?>
                                <span class="badge bg-danger"><?= para_format($m['veresiye_borc']) ?></span>
                            <?php else: ?>
                                <span class="text-muted small">-</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-muted small"><?= tarih_format($m['olusturma_tarihi']) ?></td>
                        <td>
                            <a href="<?= APP_URL ?>/musteriler/detay.php?id=<?= $m['id'] ?>"
                               class="btn btn-xs btn-outline-info" data-bs-toggle="tooltip" title="Detay">
                                <i class="bi bi-eye"></i>
                            </a>
                            <a href="<?= APP_URL ?>/musteriler/duzenle.php?id=<?= $m['id'] ?>"
                               class="btn btn-xs btn-outline-warning" data-bs-toggle="tooltip" title="Düzenle">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <a href="<?= APP_URL ?>/musteriler/sil.php?id=<?= $m['id'] ?>"
                               class="btn btn-xs btn-outline-danger silme-onay" data-bs-toggle="tooltip" title="Sil">
                                <i class="bi bi-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
.btn-xs { padding: 2px 6px; font-size: 0.75rem; }
</style>

<?php include __DIR__ . '/../includes/footer.php'; ?>
