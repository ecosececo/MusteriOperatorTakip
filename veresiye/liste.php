<?php
require_once __DIR__ . '/../config/config.php';
$sayfa_basligi = 'Veresiye Takibi';
giris_kontrol();
$pdo = db_baglan();

$hesaplar = $pdo->query("
    SELECT v.id, v.musteri_id, v.toplam_borc, v.odenen_toplam,
           (v.toplam_borc - v.odenen_toplam) AS kalan_borc,
           v.durum, v.acilis_tarihi,
           m.ad, m.soyad, m.telefon
    FROM veresiye_hesaplari v
    JOIN musteriler m ON v.musteri_id = m.id
    WHERE v.durum='açık'
    ORDER BY (v.toplam_borc - v.odenen_toplam) DESC
")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="bi bi-credit-card me-2"></i>Veresiye Takibi</h4>
    <a href="islem.php" class="btn btn-primary btn-sm">
        <i class="bi bi-plus me-1"></i>Yeni İşlem
    </a>
</div>

<?php flash_goster(); ?>

<!-- Özet -->
<?php
$toplam = array_sum(array_column($hesaplar, 'kalan_borc'));
?>
<div class="alert alert-warning d-flex align-items-center mb-3">
    <i class="bi bi-info-circle-fill me-2 fs-5"></i>
    <div>
        Toplam açık veresiye borcu: <strong><?= para_format($toplam) ?></strong>
        — <?= count($hesaplar) ?> müşteri
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover paginated-table mb-0">
                <thead>
                    <tr>
                        <th>Müşteri</th><th>Telefon</th><th>Toplam Borç</th>
                        <th>Ödenen</th><th>Kalan Borç</th><th>Açılış</th><th>İşlem</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($hesaplar)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">
                        <i class="bi bi-check-circle fs-2 text-success"></i>
                        <p class="mt-2">Açık veresiye hesabı yok!</p>
                    </td></tr>
                <?php else: ?>
                    <?php foreach ($hesaplar as $h): ?>
                    <tr>
                        <td>
                            <a href="<?= APP_URL ?>/musteriler/detay.php?id=<?= $h['musteri_id'] ?>" class="fw-semibold text-decoration-none">
                                <?= temizle($h['ad'] . ' ' . $h['soyad']) ?>
                            </a>
                        </td>
                        <td><?= temizle($h['telefon']) ?></td>
                        <td class="text-danger fw-semibold"><?= para_format($h['toplam_borc']) ?></td>
                        <td class="text-success"><?= para_format($h['odenen_toplam']) ?></td>
                        <td>
                            <span class="badge <?= $h['kalan_borc'] > 0 ? 'bg-danger' : 'bg-success' ?> fs-6">
                                <?= para_format($h['kalan_borc']) ?>
                            </span>
                        </td>
                        <td><?= tarih_format($h['acilis_tarihi']) ?></td>
                        <td>
                            <a href="detay.php?id=<?= $h['id'] ?>" class="btn btn-xs btn-outline-primary">
                                <i class="bi bi-eye"></i> Detay
                            </a>
                            <a href="islem.php?musteri_id=<?= $h['musteri_id'] ?>" class="btn btn-xs btn-outline-success">
                                <i class="bi bi-cash"></i> İşlem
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

<style>.btn-xs{padding:2px 6px;font-size:.75rem;}</style>
<?php include __DIR__ . '/../includes/footer.php'; ?>
