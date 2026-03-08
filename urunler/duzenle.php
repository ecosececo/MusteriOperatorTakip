<?php
require_once __DIR__ . '/../config/config.php';
giris_kontrol();
$pdo = db_baglan();

$id = intval($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM urunler WHERE id=?");
$stmt->execute([$id]);
$urun = $stmt->fetch();
if (!$urun) { flash_mesaj('error','Ürün bulunamadı.'); header('Location: liste.php'); exit; }

$sayfa_basligi = 'Ürün Düzenle';
$hatalar = [];
$form = $urun;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form = [
        'barkod'       => trim($_POST['barkod'] ?? ''),
        'urun_adi'     => trim($_POST['urun_adi'] ?? ''),
        'kategori'     => trim($_POST['kategori'] ?? ''),
        'birim'        => trim($_POST['birim'] ?? 'adet'),
        'alis_fiyati'  => floatval(str_replace(',','.',$_POST['alis_fiyati'] ?? 0)),
        'satis_fiyati' => floatval(str_replace(',','.',$_POST['satis_fiyati'] ?? 0)),
        'stok_adedi'   => intval($_POST['stok_adedi'] ?? 0),
        'notlar'       => trim($_POST['notlar'] ?? ''),
    ];
    if (empty($form['urun_adi'])) $hatalar[] = 'Ürün adı zorunludur.';

    if (empty($hatalar)) {
        $stmt = $pdo->prepare("UPDATE urunler SET barkod=?,urun_adi=?,kategori=?,birim=?,alis_fiyati=?,satis_fiyati=?,stok_adedi=?,notlar=? WHERE id=?");
        $stmt->execute([...array_values($form), $id]);
        flash_mesaj('success','Ürün güncellendi.');
        header('Location: liste.php');
        exit;
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="bi bi-pencil me-2"></i>Ürün Düzenle</h4>
    <a href="liste.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Geri</a>
</div>

<?php if (!empty($hatalar)): ?>
<div class="alert alert-danger"><ul class="mb-0"><?php foreach ($hatalar as $h) echo '<li>'.temizle($h).'</li>'; ?></ul></div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <form method="POST">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Barkod</label>
                    <input type="text" name="barkod" id="barkodInput" class="form-control" value="<?= temizle($form['barkod'] ?? '') ?>">
                </div>
                <div class="col-md-8">
                    <label class="form-label">Ürün Adı <span class="text-danger">*</span></label>
                    <input type="text" name="urun_adi" class="form-control" required value="<?= temizle($form['urun_adi']) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Kategori</label>
                    <input type="text" name="kategori" class="form-control" value="<?= temizle($form['kategori'] ?? '') ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Birim</label>
                    <select name="birim" class="form-select">
                        <?php foreach (['adet','kutu','paket','kg','lt'] as $b): ?>
                        <option value="<?= $b ?>" <?= $form['birim']===$b?'selected':'' ?>><?= $b ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Stok</label>
                    <input type="number" name="stok_adedi" class="form-control" value="<?= $form['stok_adedi'] ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Alış (₺)</label>
                    <input type="number" step="0.01" name="alis_fiyati" class="form-control para-input" value="<?= $form['alis_fiyati'] ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Satış (₺)</label>
                    <input type="number" step="0.01" name="satis_fiyati" class="form-control para-input" value="<?= $form['satis_fiyati'] ?>">
                </div>
                <div class="col-12">
                    <label class="form-label">Notlar</label>
                    <textarea name="notlar" class="form-control" rows="2"><?= temizle($form['notlar'] ?? '') ?></textarea>
                </div>
            </div>
            <div class="mt-3">
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Güncelle</button>
                <a href="liste.php" class="btn btn-secondary ms-2">İptal</a>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
