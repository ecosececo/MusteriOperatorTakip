<?php
require_once __DIR__ . '/../config/config.php';
$sayfa_basligi = 'Müşteri Detay';
giris_kontrol();
$pdo = db_baglan();

$id = intval($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM musteriler WHERE id=?");
$stmt->execute([$id]);
$musteri = $stmt->fetch();
if (!$musteri) { flash_mesaj('error','Müşteri bulunamadı.'); header('Location: liste.php'); exit; }

// Taahhütler
$taahhutler = $pdo->prepare("SELECT * FROM taahhutler WHERE musteri_id=? ORDER BY bitis_tarihi ASC");
$taahhutler->execute([$id]);
$taahhutler = $taahhutler->fetchAll();

// Veresiye hesabı
$veresiye = $pdo->prepare("
    SELECT v.id, v.musteri_id, v.toplam_borc, v.odenen_toplam,
           (v.toplam_borc - v.odenen_toplam) AS kalan_borc,
           v.durum, v.acilis_tarihi
    FROM veresiye_hesaplari v
    WHERE v.musteri_id=? ORDER BY v.id DESC LIMIT 1
");
$veresiye->execute([$id]);
$veresiye = $veresiye->fetch();

// Son veresiye işlemleri
$ver_islem = $pdo->prepare("SELECT * FROM veresiye_islemleri WHERE musteri_id=? ORDER BY islem_tarihi DESC LIMIT 10");
$ver_islem->execute([$id]);
$ver_islem = $ver_islem->fetchAll();

// İkinci el satışlar
$satislar = $pdo->prepare("
    SELECT s.*, t.marka, t.model, t.imei
    FROM ikinci_el_satislar s
    JOIN ikinci_el_telefonlar t ON s.telefon_id = t.id
    WHERE s.musteri_id=?
    ORDER BY s.satis_tarihi DESC
");
$satislar->execute([$id]);
$satislar = $satislar->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<?php flash_goster(); ?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">
        <i class="bi bi-person-circle me-2"></i>
        <?= temizle($musteri['ad'] . ' ' . $musteri['soyad']) ?>
    </h4>
    <div>
        <a href="duzenle.php?id=<?= $id ?>" class="btn btn-warning btn-sm">
            <i class="bi bi-pencil me-1"></i>Düzenle
        </a>
        <a href="<?= APP_URL ?>/taahhutler/ekle.php?musteri_id=<?= $id ?>" class="btn btn-success btn-sm">
            <i class="bi bi-plus me-1"></i>Taahhüt Ekle
        </a>
        <a href="<?= APP_URL ?>/veresiye/islem.php?musteri_id=<?= $id ?>" class="btn btn-outline-danger btn-sm">
            <i class="bi bi-cash me-1"></i>Veresiye
        </a>
        <a href="liste.php" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Geri
        </a>
    </div>
</div>

<div class="row g-3">
    <!-- Kişisel bilgiler -->
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-info-circle me-2"></i>Kişisel Bilgiler</div>
            <div class="card-body">
                <table class="table table-sm table-borderless mb-0">
                    <tr><th>TC Kimlik</th><td><?= temizle($musteri['tc_kimlik'] ?? '-') ?></td></tr>
                    <tr><th>Ad Soyad</th><td><?= temizle($musteri['ad'] . ' ' . $musteri['soyad']) ?></td></tr>
                    <tr><th>Telefon</th><td><a href="tel:<?= temizle($musteri['telefon']) ?>"><?= temizle($musteri['telefon'] ?? '-') ?></a></td></tr>
                    <tr><th>Telefon 2</th><td><?= temizle($musteri['telefon2'] ?? '-') ?></td></tr>
                    <tr><th>E-posta</th><td><?= temizle($musteri['email'] ?? '-') ?></td></tr>
                    <tr><th>Şehir</th><td><?= temizle($musteri['sehir'] ?? '-') ?></td></tr>
                    <tr><th>Adres</th><td><?= temizle($musteri['adres'] ?? '-') ?></td></tr>
                    <tr><th>Notlar</th><td><?= temizle($musteri['not_alan'] ?? '-') ?></td></tr>
                    <tr><th>Kayıt</th><td><?= tarih_format($musteri['olusturma_tarihi']) ?></td></tr>
                </table>
            </div>
        </div>
    </div>

    <!-- Taahhütler -->
    <div class="col-md-8">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between">
                <span><i class="bi bi-calendar-check me-2"></i>Taahhütler</span>
                <a href="<?= APP_URL ?>/taahhutler/ekle.php?musteri_id=<?= $id ?>" class="btn btn-xs btn-success">
                    <i class="bi bi-plus"></i> Ekle
                </a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($taahhutler)): ?>
                    <p class="text-muted text-center py-3 mb-0">Taahhüt kaydı yok</p>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead><tr>
                            <th>Operatör</th><th>Hat No</th><th>Paket</th>
                            <th>Başlangıç</th><th>Bitiş</th><th>Kalan</th><th>Durum</th>
                            <th></th>
                        </tr></thead>
                        <tbody>
                        <?php foreach ($taahhutler as $t): ?>
                        <tr>
                            <td><?= temizle($t['operator_adi']) ?></td>
                            <td><?= temizle($t['hat_numarasi']) ?></td>
                            <td><?= temizle($t['paket_adi'] ?? '-') ?></td>
                            <td><?= tarih_format($t['baslangic_tarihi']) ?></td>
                            <td><?= tarih_format($t['bitis_tarihi']) ?></td>
                            <td data-bitis="<?= $t['bitis_tarihi'] ?>"></td>
                            <td>
                                <span class="badge bg-<?= $t['durum']==='aktif'?'success':($t['durum']==='bitti'?'secondary':'danger') ?>">
                                    <?= $t['durum'] ?>
                                </span>
                            </td>
                            <td>
                                <a href="<?= APP_URL ?>/taahhutler/duzenle.php?id=<?= $t['id'] ?>"
                                   class="btn btn-xs btn-outline-warning"><i class="bi bi-pencil"></i></a>
                                <a href="<?= APP_URL ?>/taahhutler/sil.php?id=<?= $t['id'] ?>&musteri_id=<?= $id ?>"
                                   class="btn btn-xs btn-outline-danger silme-onay"><i class="bi bi-trash"></i></a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Veresiye Özeti -->
        <?php if ($veresiye): ?>
        <div class="card mb-3 veresiye-kart <?= $veresiye['kalan_borc'] <= 0 ? 'odendi' : '' ?>">
            <div class="card-header d-flex justify-content-between">
                <span><i class="bi bi-credit-card me-2"></i>Veresiye Hesabı</span>
                <a href="<?= APP_URL ?>/veresiye/detay.php?id=<?= $veresiye['id'] ?>" class="btn btn-xs btn-outline-primary">Detay</a>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-4">
                        <div class="text-danger fw-bold"><?= para_format($veresiye['toplam_borc']) ?></div>
                        <small class="text-muted">Toplam Borç</small>
                    </div>
                    <div class="col-4">
                        <div class="text-success fw-bold"><?= para_format($veresiye['odenen_toplam']) ?></div>
                        <small class="text-muted">Ödenen</small>
                    </div>
                    <div class="col-4">
                        <div class="fw-bold <?= $veresiye['kalan_borc'] > 0 ? 'text-danger' : 'text-success' ?>">
                            <?= para_format($veresiye['kalan_borc']) ?>
                        </div>
                        <small class="text-muted">Kalan</small>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- İkinci el satışlar -->
        <?php if (!empty($satislar)): ?>
        <div class="card">
            <div class="card-header"><i class="bi bi-phone me-2"></i>İkinci El Telefon Satışları</div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Marka/Model</th><th>IMEI</th><th>Satış Fiyatı</th><th>Ödeme</th><th>Tarih</th></tr></thead>
                    <tbody>
                    <?php foreach ($satislar as $s): ?>
                    <tr>
                        <td><?= temizle($s['marka'] . ' ' . $s['model']) ?></td>
                        <td><?= temizle($s['imei'] ?? '-') ?></td>
                        <td><?= para_format($s['satis_fiyati']) ?></td>
                        <td><span class="badge bg-info"><?= temizle($s['odeme_turu']) ?></span></td>
                        <td><?= tarih_format($s['satis_tarihi']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<style>.btn-xs{padding:2px 6px;font-size:.75rem;}</style>
<?php include __DIR__ . '/../includes/footer.php'; ?>
