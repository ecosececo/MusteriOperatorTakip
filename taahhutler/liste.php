<?php
require_once __DIR__ . '/../config/config.php';
$sayfa_basligi = 'Taahhüt Listesi';
giris_kontrol();
$pdo = db_baglan();

$filtre = $_GET['filtre'] ?? 'aktif';
$durum_map = ['aktif'=>'aktif','bitti'=>'bitti','iptal'=>'iptal','hepsi'=>null];
$durum = $durum_map[$filtre] ?? 'aktif';

if ($durum) {
    $stmt = $pdo->prepare("
        SELECT t.*, m.ad, m.soyad, m.telefon,
               DATEDIFF(t.bitis_tarihi, CURDATE()) AS kalan_gun
        FROM taahhutler t
        JOIN musteriler m ON t.musteri_id = m.id
        WHERE t.durum=?
        ORDER BY t.bitis_tarihi ASC
    ");
    $stmt->execute([$durum]);
} else {
    $stmt = $pdo->query("
        SELECT t.*, m.ad, m.soyad, m.telefon,
               DATEDIFF(t.bitis_tarihi, CURDATE()) AS kalan_gun
        FROM taahhutler t
        JOIN musteriler m ON t.musteri_id = m.id
        ORDER BY t.bitis_tarihi ASC
    ");
}
$taahhutler = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="bi bi-calendar-check me-2"></i>Taahhütler</h4>
    <a href="<?= APP_URL ?>/taahhutler/ekle.php" class="btn btn-primary btn-sm">
        <i class="bi bi-plus me-1"></i>Yeni Taahhüt
    </a>
</div>

<?php flash_goster(); ?>

<!-- Filtreler -->
<div class="btn-group mb-3" role="group">
    <?php foreach (['aktif'=>'Aktif','bitti'=>'Biten','iptal'=>'İptal','hepsi'=>'Tümü'] as $k=>$v): ?>
    <a href="?filtre=<?= $k ?>" class="btn btn-sm <?= $filtre===$k ? 'btn-primary' : 'btn-outline-primary' ?>">
        <?= $v ?>
    </a>
    <?php endforeach; ?>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover paginated-table mb-0">
                <thead>
                    <tr>
                        <th>Müşteri</th><th>Telefon</th><th>Operatör</th>
                        <th>Hat No</th><th>Paket</th><th>Başlangıç</th>
                        <th>Bitiş</th><th>Kalan</th><th>Durum</th><th>İşlem</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($taahhutler)): ?>
                    <tr><td colspan="10" class="text-center text-muted py-4">Kayıt bulunamadı</td></tr>
                <?php else: ?>
                    <?php foreach ($taahhutler as $t): ?>
                    <tr>
                        <td>
                            <a href="<?= APP_URL ?>/musteriler/detay.php?id=<?= $t['musteri_id'] ?>" class="fw-semibold text-decoration-none">
                                <?= temizle($t['ad'] . ' ' . $t['soyad']) ?>
                            </a>
                        </td>
                        <td><?= temizle($t['telefon']) ?></td>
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
                            <a href="duzenle.php?id=<?= $t['id'] ?>" class="btn btn-xs btn-outline-warning">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <a href="sil.php?id=<?= $t['id'] ?>" class="btn btn-xs btn-outline-danger silme-onay">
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
