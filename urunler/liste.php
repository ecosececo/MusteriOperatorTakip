<?php
require_once __DIR__ . '/../config/config.php';
$sayfa_basligi = 'Ürün Yönetimi';
giris_kontrol();
$pdo = db_baglan();

$urunler = $pdo->query("SELECT * FROM urunler ORDER BY urun_adi")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="bi bi-box-seam me-2"></i>Ürün Yönetimi</h4>
    <div>
        <a href="barkod.php" class="btn btn-outline-info btn-sm me-2">
            <i class="bi bi-upc-scan me-1"></i>Barkod Okut
        </a>
        <a href="ekle.php" class="btn btn-primary btn-sm">
            <i class="bi bi-plus me-1"></i>Yeni Ürün
        </a>
    </div>
</div>

<?php flash_goster(); ?>

<!-- Arama -->
<div class="card mb-3">
    <div class="card-body py-2">
        <input type="text" id="aramaInput" class="form-control form-control-sm"
               placeholder="Ürün adı veya barkod ile ara...">
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover arama-tablosu paginated-table mb-0">
                <thead>
                    <tr>
                        <th>Barkod</th><th>Ürün Adı</th><th>Kategori</th>
                        <th>Alış</th><th>Satış</th><th>Stok</th><th>İşlem</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($urunler)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">Ürün kaydı bulunamadı</td></tr>
                <?php else: ?>
                    <?php foreach ($urunler as $u): ?>
                    <tr>
                        <td><code><?= temizle($u['barkod'] ?? '-') ?></code></td>
                        <td><strong><?= temizle($u['urun_adi']) ?></strong></td>
                        <td><?= temizle($u['kategori'] ?? '-') ?></td>
                        <td><?= para_format($u['alis_fiyati']) ?></td>
                        <td><?= para_format($u['satis_fiyati']) ?></td>
                        <td>
                            <span class="badge <?= $u['stok_adedi'] <= 0 ? 'bg-danger' : ($u['stok_adedi'] < 5 ? 'bg-warning' : 'bg-success') ?>">
                                <?= $u['stok_adedi'] ?> <?= $u['birim'] ?>
                            </span>
                        </td>
                        <td>
                            <a href="duzenle.php?id=<?= $u['id'] ?>" class="btn btn-xs btn-outline-warning">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <a href="sil.php?id=<?= $u['id'] ?>" class="btn btn-xs btn-outline-danger silme-onay">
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

<style>.btn-xs{padding:2px 6px;font-size:.75rem;}</style>
<?php include __DIR__ . '/../includes/footer.php'; ?>
