<?php
require_once __DIR__ . '/../config/config.php';
$sayfa_basligi = 'Barkod ile Ürün Ara';
giris_kontrol();
$pdo = db_baglan();

$urun = null;
$barkod = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' || isset($_GET['barkod'])) {
    $barkod = trim($_POST['barkod'] ?? $_GET['barkod'] ?? '');
    if ($barkod) {
        $stmt = $pdo->prepare("SELECT * FROM urunler WHERE barkod=?");
        $stmt->execute([$barkod]);
        $urun = $stmt->fetch();
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="bi bi-upc-scan me-2"></i>Barkod ile Ürün Ara</h4>
    <a href="liste.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Geri</a>
</div>

<?php flash_goster(); ?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-upc me-2"></i>Barkod Okut</div>
            <div class="card-body">
                <form method="POST" id="barkodForm">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Barkod</label>
                        <input type="text" name="barkod" id="barkodInput" class="form-control form-control-lg"
                               value="<?= temizle($barkod) ?>"
                               placeholder="Barkod okutun veya girin..."
                               autocomplete="off">
                        <div class="form-text">Barkod okuyucuyu kullanın veya manuel girin, Enter'a basın.</div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-search me-1"></i>Ara
                    </button>
                </form>
            </div>
        </div>

        <?php if ($barkod && $urun): ?>
        <!-- Ürün bulundu -->
        <div class="card border-success">
            <div class="card-header bg-success text-white">
                <i class="bi bi-check-circle me-2"></i>Ürün Bulundu
            </div>
            <div class="card-body">
                <table class="table table-borderless mb-3">
                    <tr><th>Barkod</th><td><code><?= temizle($urun['barkod']) ?></code></td></tr>
                    <tr><th>Ürün Adı</th><td><strong><?= temizle($urun['urun_adi']) ?></strong></td></tr>
                    <tr><th>Kategori</th><td><?= temizle($urun['kategori'] ?? '-') ?></td></tr>
                    <tr><th>Stok</th><td>
                        <span class="badge <?= $urun['stok_adedi'] > 0 ? 'bg-success' : 'bg-danger' ?>">
                            <?= $urun['stok_adedi'] ?> <?= $urun['birim'] ?>
                        </span>
                    </td></tr>
                    <tr><th>Alış Fiyatı</th><td><?= para_format($urun['alis_fiyati']) ?></td></tr>
                    <tr><th>Satış Fiyatı</th><td class="fw-bold text-primary fs-5"><?= para_format($urun['satis_fiyati']) ?></td></tr>
                </table>
                <div class="d-grid gap-2">
                    <a href="<?= APP_URL ?>/veresiye/islem.php?barkod=<?= urlencode($urun['barkod']) ?>" class="btn btn-warning">
                        <i class="bi bi-credit-card me-1"></i>Veresiyeye Ekle
                    </a>
                    <a href="duzenle.php?id=<?= $urun['id'] ?>" class="btn btn-outline-secondary">
                        <i class="bi bi-pencil me-1"></i>Ürünü Düzenle
                    </a>
                </div>
            </div>
        </div>

        <?php elseif ($barkod && !$urun): ?>
        <!-- Ürün bulunamadı -->
        <div class="card border-warning">
            <div class="card-header bg-warning">
                <i class="bi bi-exclamation-triangle me-2"></i>Ürün Bulunamadı
            </div>
            <div class="card-body text-center">
                <p>Barkod "<code><?= temizle($barkod) ?></code>" için ürün kaydı bulunamadı.</p>
                <a href="ekle.php?barkod=<?= urlencode($barkod) ?>" class="btn btn-primary">
                    <i class="bi bi-plus me-1"></i>Bu Barkodla Yeni Ürün Ekle
                </a>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
