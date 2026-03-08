<?php
require_once __DIR__ . '/../config/config.php';
$sayfa_basligi = 'İkinci El Cihaz Ekle';
giris_kontrol();
$pdo = db_baglan();

$musteriler = $pdo->query("SELECT id, ad, soyad, telefon FROM musteriler ORDER BY ad")->fetchAll();
$hatalar = [];
$form = ['marka'=>'','model'=>'','imei'=>'','renk'=>'','hafiza'=>'','depolama'=>'','alis_fiyati'=>'','satis_fiyati'=>'','alis_tarihi'=>date('Y-m-d'),'alis_musteri_id'=>'','aciklama'=>'','durum'=>'satışta'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form = [
        'marka'           => trim($_POST['marka'] ?? ''),
        'model'           => trim($_POST['model'] ?? ''),
        'imei'            => trim($_POST['imei'] ?? ''),
        'renk'            => trim($_POST['renk'] ?? ''),
        'hafiza'          => trim($_POST['hafiza'] ?? ''),
        'depolama'        => trim($_POST['depolama'] ?? ''),
        'alis_fiyati'     => floatval(str_replace(',','.',$_POST['alis_fiyati'] ?? 0)),
        'satis_fiyati'    => floatval(str_replace(',','.',$_POST['satis_fiyati'] ?? 0)),
        'alis_tarihi'     => $_POST['alis_tarihi'] ?? date('Y-m-d'),
        'alis_musteri_id' => intval($_POST['alis_musteri_id'] ?? 0) ?: null,
        'aciklama'        => trim($_POST['aciklama'] ?? ''),
        'durum'           => $_POST['durum'] ?? 'satışta',
    ];
    if (empty($form['marka'])) $hatalar[] = 'Marka zorunludur.';
    if (empty($form['model'])) $hatalar[] = 'Model zorunludur.';

    if (empty($hatalar)) {
        $stmt = $pdo->prepare("INSERT INTO ikinci_el_telefonlar (marka,model,imei,renk,hafiza,depolama,alis_fiyati,satis_fiyati,alis_tarihi,alis_musteri_id,aciklama,durum) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->execute(array_values($form));
        flash_mesaj('success','Cihaz eklendi.');
        header('Location: liste.php');
        exit;
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="bi bi-phone-plus me-2"></i>İkinci El Cihaz Ekle</h4>
    <a href="liste.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Geri</a>
</div>

<?php if (!empty($hatalar)): ?>
<div class="alert alert-danger"><ul class="mb-0"><?php foreach ($hatalar as $h) echo '<li>'.temizle($h).'</li>'; ?></ul></div>
<?php endif; ?>

<div class="card">
    <div class="card-header">Cihaz Bilgileri</div>
    <div class="card-body">
        <form method="POST">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Marka <span class="text-danger">*</span></label>
                    <input type="text" name="marka" class="form-control" required
                           value="<?= temizle($form['marka']) ?>" list="markalar">
                    <datalist id="markalar">
                        <?php foreach (['Apple','Samsung','Xiaomi','Huawei','Oppo','Vivo','Realme','OnePlus','Sony','Nokia','LG','Motorola'] as $m): ?>
                        <option value="<?= $m ?>">
                        <?php endforeach; ?>
                    </datalist>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Model <span class="text-danger">*</span></label>
                    <input type="text" name="model" class="form-control" required value="<?= temizle($form['model']) ?>">
                </div>
                <div class="col-md-5">
                    <label class="form-label">IMEI</label>
                    <input type="text" name="imei" class="form-control" maxlength="20"
                           value="<?= temizle($form['imei']) ?>" placeholder="15 haneli IMEI">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Renk</label>
                    <input type="text" name="renk" class="form-control" value="<?= temizle($form['renk']) ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">RAM</label>
                    <select name="hafiza" class="form-select">
                        <option value="">-</option>
                        <?php foreach (['2GB','3GB','4GB','6GB','8GB','12GB','16GB'] as $h): ?>
                        <option value="<?= $h ?>" <?= $form['hafiza']===$h?'selected':'' ?>><?= $h ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Depolama</label>
                    <select name="depolama" class="form-select">
                        <option value="">-</option>
                        <?php foreach (['16GB','32GB','64GB','128GB','256GB','512GB','1TB'] as $d): ?>
                        <option value="<?= $d ?>" <?= $form['depolama']===$d?'selected':'' ?>><?= $d ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Durum</label>
                    <select name="durum" class="form-select">
                        <?php foreach (['satışta','beklemede','tamir'] as $d): ?>
                        <option value="<?= $d ?>" <?= $form['durum']===$d?'selected':'' ?>><?= ucfirst($d) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Alış Fiyatı (₺)</label>
                    <input type="number" step="0.01" name="alis_fiyati" class="form-control para-input"
                           value="<?= $form['alis_fiyati'] ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Satış Fiyatı (₺)</label>
                    <input type="number" step="0.01" name="satis_fiyati" class="form-control para-input"
                           value="<?= $form['satis_fiyati'] ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Alış Tarihi</label>
                    <input type="date" name="alis_tarihi" class="form-control" value="<?= $form['alis_tarihi'] ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Alındığı Müşteri</label>
                    <select name="alis_musteri_id" class="form-select">
                        <option value="">-- Müşteri Seçin (opsiyonel) --</option>
                        <?php foreach ($musteriler as $m): ?>
                        <option value="<?= $m['id'] ?>" <?= $form['alis_musteri_id']==$m['id']?'selected':'' ?>>
                            <?= temizle($m['ad'].' '.$m['soyad'].' - '.$m['telefon']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label">Açıklama / Notlar</label>
                    <textarea name="aciklama" class="form-control" rows="2"><?= temizle($form['aciklama']) ?></textarea>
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
