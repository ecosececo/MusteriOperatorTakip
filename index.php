<?php
require_once __DIR__ . '/config/config.php';

// Giriş yoksa yönlendir
if (!isset($_SESSION['kullanici_id'])) {
    header('Location: ' . APP_URL . '/giris.php');
    exit;
}

$pdo = db_baglan();
$sayfa_basligi = 'Dashboard';

// --- İstatistikler ---
$toplam_musteri    = $pdo->query("SELECT COUNT(*) FROM musteriler")->fetchColumn();
$aktif_taahhut     = $pdo->query("SELECT COUNT(*) FROM taahhutler WHERE durum='aktif'")->fetchColumn();
$veresiye_toplam   = $pdo->query("SELECT COALESCE(SUM(toplam_borc - odenen_toplam),0) FROM veresiye_hesaplari WHERE durum='açık'")->fetchColumn();
$satista_telefon   = $pdo->query("SELECT COUNT(*) FROM ikinci_el_telefonlar WHERE durum='satışta'")->fetchColumn();

// Yaklaşan taahhütler (30 gün içinde biten)
$uyari_stmt = $pdo->query("
    SELECT t.*, m.ad, m.soyad, m.telefon,
           DATEDIFF(t.bitis_tarihi, CURDATE()) AS kalan_gun
    FROM taahhutler t
    JOIN musteriler m ON t.musteri_id = m.id
    WHERE t.durum='aktif'
      AND t.bitis_tarihi BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL " . UYARI_GUN . " DAY)
    ORDER BY t.bitis_tarihi ASC
    LIMIT 10
");
$uyarilar = $uyari_stmt->fetchAll();

// Süresi dolmuş taahhütler
$dolmus_stmt = $pdo->query("
    SELECT t.*, m.ad, m.soyad,
           DATEDIFF(CURDATE(), t.bitis_tarihi) AS gecen_gun
    FROM taahhutler t
    JOIN musteriler m ON t.musteri_id = m.id
    WHERE t.durum='aktif' AND t.bitis_tarihi < CURDATE()
    ORDER BY t.bitis_tarihi ASC
    LIMIT 5
");
$dolmuslar = $dolmus_stmt->fetchAll();

// Son eklenen müşteriler
$son_musteriler = $pdo->query("SELECT * FROM musteriler ORDER BY olusturma_tarihi DESC LIMIT 5")->fetchAll();

// Yüksek veresiye borçlular
$yuksek_veresiye = $pdo->query("
    SELECT v.id, v.musteri_id, v.toplam_borc, v.odenen_toplam,
           (v.toplam_borc - v.odenen_toplam) AS kalan_borc,
           m.ad, m.soyad, m.telefon
    FROM veresiye_hesaplari v
    JOIN musteriler m ON v.musteri_id = m.id
    WHERE v.durum='açık' AND (v.toplam_borc - v.odenen_toplam) > 0
    ORDER BY (v.toplam_borc - v.odenen_toplam) DESC
    LIMIT 5
")->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<div class="row g-3 mb-4 fade-in">
    <!-- Stat kartları -->
    <div class="col-6 col-md-3">
        <a href="<?= APP_URL ?>/musteriler/liste.php" class="text-decoration-none">
            <div class="stat-card bg-gradient-primary">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="label">Toplam Müşteri</div>
                        <div class="value"><?= $toplam_musteri ?></div>
                    </div>
                    <i class="bi bi-people icon"></i>
                </div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-3">
        <a href="<?= APP_URL ?>/taahhutler/liste.php" class="text-decoration-none">
            <div class="stat-card bg-gradient-success">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="label">Aktif Taahhüt</div>
                        <div class="value"><?= $aktif_taahhut ?></div>
                    </div>
                    <i class="bi bi-calendar-check icon"></i>
                </div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-3">
        <a href="<?= APP_URL ?>/veresiye/liste.php" class="text-decoration-none">
            <div class="stat-card bg-gradient-warning">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="label">Toplam Veresiye</div>
                        <div class="value"><?= para_format($veresiye_toplam) ?></div>
                    </div>
                    <i class="bi bi-credit-card icon"></i>
                </div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-3">
        <a href="<?= APP_URL ?>/ikinci_el/liste.php" class="text-decoration-none">
            <div class="stat-card bg-gradient-dark">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="label">Satışta Telefon</div>
                        <div class="value"><?= $satista_telefon ?></div>
                    </div>
                    <i class="bi bi-phone icon"></i>
                </div>
            </div>
        </a>
    </div>
</div>

<div class="row g-3">
    <!-- Uyarılar -->
    <div class="col-12 col-lg-7">
        <?php if (!empty($dolmuslar)): ?>
        <div class="card mb-3">
            <div class="card-header text-danger">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                Süresi Dolmuş Taahhütler (<?= count($dolmuslar) ?>)
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead><tr>
                            <th>Müşteri</th><th>Operatör</th><th>Hat No</th><th>Bitiş</th><th>Durum</th>
                        </tr></thead>
                        <tbody>
                        <?php foreach ($dolmuslar as $d): ?>
                            <tr>
                                <td><a href="<?= APP_URL ?>/musteriler/detay.php?id=<?= $d['musteri_id'] ?>">
                                    <?= temizle($d['ad'] . ' ' . $d['soyad']) ?></a></td>
                                <td><?= temizle($d['operator_adi']) ?></td>
                                <td><?= temizle($d['hat_numarasi']) ?></td>
                                <td><?= tarih_format($d['bitis_tarihi']) ?></td>
                                <td><span class="badge bg-danger"><?= $d['gecen_gun'] ?> gün önce doldu</span></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header text-warning">
                <i class="bi bi-clock-history me-2"></i>
                Yaklaşan Bitiş Tarihleri (<?= count($uyarilar) ?> - <?= UYARI_GUN ?> gün içinde)
            </div>
            <div class="card-body p-0">
                <?php if (empty($uyarilar)): ?>
                    <div class="text-center text-muted py-4">
                        <i class="bi bi-check-circle fs-2 text-success"></i>
                        <p class="mt-2 mb-0">Yaklaşan taahhüt yok</p>
                    </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead><tr>
                            <th>Müşteri</th><th>Telefon</th><th>Operatör</th><th>Hat No</th><th>Bitiş</th><th>Kalan</th>
                        </tr></thead>
                        <tbody>
                        <?php foreach ($uyarilar as $u): ?>
                            <tr>
                                <td><a href="<?= APP_URL ?>/musteriler/detay.php?id=<?= $u['musteri_id'] ?>">
                                    <?= temizle($u['ad'] . ' ' . $u['soyad']) ?></a></td>
                                <td><?= temizle($u['telefon']) ?></td>
                                <td><?= temizle($u['operator_adi']) ?></td>
                                <td><?= temizle($u['hat_numarasi']) ?></td>
                                <td><?= tarih_format($u['bitis_tarihi']) ?></td>
                                <td data-bitis="<?= $u['bitis_tarihi'] ?>"></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Sağ panel -->
    <div class="col-12 col-lg-5">
        <!-- Hızlı işlemler -->
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-lightning me-2"></i>Hızlı İşlemler</div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="<?= APP_URL ?>/musteriler/ekle.php" class="btn btn-outline-primary btn-sm">
                        <i class="bi bi-person-plus me-2"></i>Yeni Müşteri Ekle
                    </a>
                    <a href="<?= APP_URL ?>/taahhutler/ekle.php" class="btn btn-outline-success btn-sm">
                        <i class="bi bi-plus-circle me-2"></i>Yeni Taahhüt Ekle
                    </a>
                    <a href="<?= APP_URL ?>/veresiye/islem.php" class="btn btn-outline-warning btn-sm">
                        <i class="bi bi-cash me-2"></i>Veresiye İşlemi
                    </a>
                    <a href="<?= APP_URL ?>/urunler/barkod.php" class="btn btn-outline-info btn-sm">
                        <i class="bi bi-upc-scan me-2"></i>Barkod Okut
                    </a>
                    <a href="<?= APP_URL ?>/ikinci_el/ekle.php" class="btn btn-outline-dark btn-sm">
                        <i class="bi bi-phone-plus me-2"></i>İkinci El Telefon Ekle
                    </a>
                </div>
            </div>
        </div>

        <!-- Yüksek veresiye -->
        <?php if (!empty($yuksek_veresiye)): ?>
        <div class="card mb-3">
            <div class="card-header text-danger">
                <i class="bi bi-exclamation-circle me-2"></i>En Yüksek Veresiye
            </div>
            <div class="list-group list-group-flush">
                <?php foreach ($yuksek_veresiye as $v): ?>
                <a href="<?= APP_URL ?>/veresiye/detay.php?id=<?= $v['id'] ?>"
                   class="list-group-item list-group-item-action d-flex justify-content-between">
                    <div>
                        <strong><?= temizle($v['ad'] . ' ' . $v['soyad']) ?></strong>
                        <small class="d-block text-muted"><?= temizle($v['telefon']) ?></small>
                    </div>
                    <span class="badge bg-danger align-self-center"><?= para_format($v['kalan_borc']) ?></span>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Son müşteriler -->
        <div class="card">
            <div class="card-header"><i class="bi bi-clock me-2"></i>Son Eklenen Müşteriler</div>
            <div class="list-group list-group-flush">
                <?php foreach ($son_musteriler as $m): ?>
                <a href="<?= APP_URL ?>/musteriler/detay.php?id=<?= $m['id'] ?>"
                   class="list-group-item list-group-item-action d-flex justify-content-between">
                    <div>
                        <strong><?= temizle($m['ad'] . ' ' . $m['soyad']) ?></strong>
                        <small class="d-block text-muted"><?= temizle($m['telefon']) ?></small>
                    </div>
                    <small class="text-muted align-self-center"><?= tarih_format($m['olusturma_tarihi']) ?></small>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
