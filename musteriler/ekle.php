<?php
require_once __DIR__ . '/../config/config.php';
$sayfa_basligi = 'Yeni Müşteri Ekle';
giris_kontrol();
$pdo = db_baglan();

$hatalar = [];
$form = ['tc_kimlik'=>'','ad'=>'','soyad'=>'','telefon'=>'','telefon2'=>'','email'=>'','adres'=>'','sehir'=>'','not_alan'=>''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form = [
        'tc_kimlik' => trim($_POST['tc_kimlik'] ?? ''),
        'ad'        => trim($_POST['ad'] ?? ''),
        'soyad'     => trim($_POST['soyad'] ?? ''),
        'telefon'   => trim($_POST['telefon'] ?? ''),
        'telefon2'  => trim($_POST['telefon2'] ?? ''),
        'email'     => trim($_POST['email'] ?? ''),
        'adres'     => trim($_POST['adres'] ?? ''),
        'sehir'     => trim($_POST['sehir'] ?? ''),
        'not_alan'  => trim($_POST['not_alan'] ?? ''),
    ];

    if (empty($form['ad']))   $hatalar[] = 'Ad zorunludur.';
    if (empty($form['soyad'])) $hatalar[] = 'Soyad zorunludur.';
    if (!empty($form['tc_kimlik']) && strlen($form['tc_kimlik']) !== 11)
        $hatalar[] = 'TC Kimlik 11 haneli olmalıdır.';

    if (empty($hatalar)) {
        $stmt = $pdo->prepare("INSERT INTO musteriler (tc_kimlik,ad,soyad,telefon,telefon2,email,adres,sehir,not_alan) VALUES (?,?,?,?,?,?,?,?,?)");
        $stmt->execute(array_values($form));
        $yeni_id = $pdo->lastInsertId();
        flash_mesaj('success', 'Müşteri başarıyla eklendi.');
        header('Location: ' . APP_URL . '/musteriler/detay.php?id=' . $yeni_id);
        exit;
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="bi bi-person-plus me-2"></i>Yeni Müşteri Ekle</h4>
    <a href="liste.php" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Geri
    </a>
</div>

<?php if (!empty($hatalar)): ?>
<div class="alert alert-danger">
    <ul class="mb-0"><?php foreach ($hatalar as $h) echo '<li>' . temizle($h) . '</li>'; ?></ul>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header"><i class="bi bi-person me-2"></i>Müşteri Bilgileri</div>
    <div class="card-body">
        <form method="POST">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">TC Kimlik No</label>
                    <input type="text" name="tc_kimlik" class="form-control" maxlength="11"
                           value="<?= temizle($form['tc_kimlik']) ?>" placeholder="11 haneli TC">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Ad <span class="text-danger">*</span></label>
                    <input type="text" name="ad" class="form-control" required
                           value="<?= temizle($form['ad']) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Soyad <span class="text-danger">*</span></label>
                    <input type="text" name="soyad" class="form-control" required
                           value="<?= temizle($form['soyad']) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Telefon</label>
                    <input type="tel" name="telefon" class="form-control"
                           value="<?= temizle($form['telefon']) ?>" placeholder="05xx xxx xx xx">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Telefon 2</label>
                    <input type="tel" name="telefon2" class="form-control"
                           value="<?= temizle($form['telefon2']) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">E-posta</label>
                    <input type="email" name="email" class="form-control"
                           value="<?= temizle($form['email']) ?>">
                </div>
                <div class="col-md-8">
                    <label class="form-label">Adres</label>
                    <textarea name="adres" class="form-control" rows="2"><?= temizle($form['adres']) ?></textarea>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Şehir</label>
                    <input type="text" name="sehir" class="form-control"
                           value="<?= temizle($form['sehir']) ?>">
                </div>
                <div class="col-12">
                    <label class="form-label">Notlar</label>
                    <textarea name="not_alan" class="form-control" rows="2"><?= temizle($form['not_alan']) ?></textarea>
                </div>
            </div>
            <div class="mt-3">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-lg me-1"></i>Kaydet
                </button>
                <a href="liste.php" class="btn btn-secondary ms-2">İptal</a>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
