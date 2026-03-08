<?php
require_once __DIR__ . '/../config/config.php';
$sayfa_basligi = 'Yeni Ürün Ekle';
giris_kontrol();
$pdo = db_baglan();

$hatalar = [];
$form = ['barkod'=>'','urun_adi'=>'','kategori'=>'','birim'=>'adet','alis_fiyati'=>'','satis_fiyati'=>'','stok_adedi'=>0,'notlar'=>''];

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
        $stmt = $pdo->prepare("INSERT INTO urunler (barkod,urun_adi,kategori,birim,alis_fiyati,satis_fiyati,stok_adedi,notlar) VALUES (?,?,?,?,?,?,?,?)");
        $stmt->execute(array_values($form));
        flash_mesaj('success','Ürün eklendi.');
        header('Location: liste.php');
        exit;
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="bi bi-plus-circle me-2"></i>Yeni Ürün Ekle</h4>
    <a href="liste.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Geri</a>
</div>

<?php if (!empty($hatalar)): ?>
<div class="alert alert-danger"><ul class="mb-0"><?php foreach ($hatalar as $h) echo '<li>'.temizle($h).'</li>'; ?></ul></div>
<?php endif; ?>

<div class="card">
    <div class="card-header">Ürün Bilgileri</div>
    <div class="card-body">
        <form method="POST">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Barkod</label>
                    <input type="text" name="barkod" id="barkodInput" class="form-control"
                           value="<?= temizle($form['barkod']) ?>" placeholder="Barkod okutun...">
                </div>
                <div class="col-md-8">
                    <label class="form-label">Ürün Adı <span class="text-danger">*</span></label>
                    <input type="text" name="urun_adi" class="form-control" required value="<?= temizle($form['urun_adi']) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Kategori</label>
                    <input type="text" name="kategori" class="form-control" value="<?= temizle($form['kategori']) ?>"
                           placeholder="Aksesuar, SIM, Tarife...">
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
                    <input type="number" name="stok_adedi" class="form-control" value="<?= $form['stok_adedi'] ?>" min="0">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Alış Fiyatı (₺)</label>
                    <input type="number" step="0.01" name="alis_fiyati" class="form-control para-input"
                           value="<?= $form['alis_fiyati'] ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Satış Fiyatı (₺)</label>
                    <input type="number" step="0.01" name="satis_fiyati" class="form-control para-input"
                           value="<?= $form['satis_fiyati'] ?>">
                </div>
                <div class="col-12">
                    <label class="form-label">Notlar</label>
                    <textarea name="notlar" class="form-control" rows="2"><?= temizle($form['notlar']) ?></textarea>
                </div>
            </div>
            <div class="mt-3">
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Kaydet</button>
                <a href="liste.php" class="btn btn-secondary ms-2">İptal</a>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
