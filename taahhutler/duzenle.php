<?php
require_once __DIR__ . '/../config/config.php';
giris_kontrol();
$pdo = db_baglan();

$id = intval($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM taahhutler WHERE id=?");
$stmt->execute([$id]);
$taahhut = $stmt->fetch();
if (!$taahhut) { flash_mesaj('error','Taahhüt bulunamadı.'); header('Location: liste.php'); exit; }

$sayfa_basligi = 'Taahhüt Düzenle';
$hatalar = [];
$form = $taahhut;
$musteriler = $pdo->query("SELECT id, ad, soyad, telefon FROM musteriler ORDER BY ad")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form = [
        'musteri_id'        => intval($_POST['musteri_id'] ?? 0),
        'operator_adi'      => trim($_POST['operator_adi'] ?? ''),
        'hat_numarasi'      => trim($_POST['hat_numarasi'] ?? ''),
        'paket_adi'         => trim($_POST['paket_adi'] ?? ''),
        'baslangic_tarihi'  => $_POST['baslangic_tarihi'] ?? '',
        'bitis_tarihi'      => $_POST['bitis_tarihi'] ?? '',
        'taahhut_suresi_ay' => intval($_POST['taahhut_suresi_ay'] ?? 12),
        'ucret'             => $_POST['ucret'] ?? 0,
        'durum'             => $_POST['durum'] ?? 'aktif',
        'notlar'            => trim($_POST['notlar'] ?? ''),
    ];
    if (!$form['musteri_id']) $hatalar[] = 'Müşteri seçiniz.';
    if (empty($form['operator_adi'])) $hatalar[] = 'Operatör adı zorunludur.';

    if (empty($hatalar)) {
        $stmt = $pdo->prepare("
            UPDATE taahhutler SET musteri_id=?,operator_adi=?,hat_numarasi=?,paket_adi=?,
            baslangic_tarihi=?,bitis_tarihi=?,taahhut_suresi_ay=?,ucret=?,durum=?,notlar=? WHERE id=?
        ");
        $stmt->execute([
            $form['musteri_id'],$form['operator_adi'],$form['hat_numarasi'],$form['paket_adi'],
            $form['baslangic_tarihi'],$form['bitis_tarihi'],$form['taahhut_suresi_ay'],
            $form['ucret'],$form['durum'],$form['notlar'],$id
        ]);
        flash_mesaj('success','Taahhüt güncellendi.');
        header('Location: ' . APP_URL . '/musteriler/detay.php?id='.$form['musteri_id']);
        exit;
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="bi bi-pencil me-2"></i>Taahhüt Düzenle</h4>
    <a href="liste.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Geri</a>
</div>

<?php if (!empty($hatalar)): ?>
<div class="alert alert-danger">
    <ul class="mb-0"><?php foreach ($hatalar as $h) echo '<li>'.temizle($h).'</li>'; ?></ul>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header">Taahhüt Bilgileri</div>
    <div class="card-body">
        <form method="POST">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Müşteri</label>
                    <select name="musteri_id" class="form-select" required>
                        <?php foreach ($musteriler as $m): ?>
                        <option value="<?= $m['id'] ?>" <?= $form['musteri_id']==$m['id']?'selected':'' ?>>
                            <?= temizle($m['ad'].' '.$m['soyad']) ?> <?= $m['telefon']?' - '.$m['telefon']:'' ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Operatör</label>
                    <select name="operator_adi" class="form-select" required>
                        <?php foreach (['Turkcell','Vodafone','Türk Telekom','Netgsm','Lifecell','Diğer'] as $op): ?>
                        <option value="<?= $op ?>" <?= $form['operator_adi']===$op?'selected':'' ?>><?= $op ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Durum</label>
                    <select name="durum" class="form-select">
                        <?php foreach (['aktif','bitti','iptal'] as $d): ?>
                        <option value="<?= $d ?>" <?= $form['durum']===$d?'selected':'' ?>><?= ucfirst($d) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Hat Numarası</label>
                    <input type="text" name="hat_numarasi" class="form-control" value="<?= temizle($form['hat_numarasi']) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Paket Adı</label>
                    <input type="text" name="paket_adi" class="form-control" value="<?= temizle($form['paket_adi'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Süre (Ay)</label>
                    <select name="taahhut_suresi_ay" class="form-select">
                        <?php foreach ([6,12,18,24,36] as $ay): ?>
                        <option value="<?= $ay ?>" <?= $form['taahhut_suresi_ay']==$ay?'selected':'' ?>><?= $ay ?> Ay</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Başlangıç</label>
                    <input type="date" name="baslangic_tarihi" class="form-control" value="<?= $form['baslangic_tarihi'] ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Bitiş</label>
                    <input type="date" name="bitis_tarihi" class="form-control" value="<?= $form['bitis_tarihi'] ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Aylık Ücret (₺)</label>
                    <input type="number" step="0.01" name="ucret" class="form-control para-input" value="<?= temizle($form['ucret']) ?>">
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
