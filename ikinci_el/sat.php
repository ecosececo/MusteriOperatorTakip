<?php
require_once __DIR__ . '/../config/config.php';
$sayfa_basligi = 'Telefon Sat';
giris_kontrol();
$pdo = db_baglan();

$id = intval($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM ikinci_el_telefonlar WHERE id=? AND durum='satışta'");
$stmt->execute([$id]);
$telefon = $stmt->fetch();
if (!$telefon) { flash_mesaj('error','Cihaz bulunamadı veya zaten satıldı.'); header('Location: liste.php'); exit; }

$musteriler = $pdo->query("SELECT id, ad, soyad, telefon FROM musteriler ORDER BY ad")->fetchAll();
$hatalar = [];
$form = ['musteri_id'=>'','satis_fiyati'=>$telefon['satis_fiyati'],'odeme_turu'=>'nakit','garanti_ay'=>0,'notlar'=>''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form = [
        'musteri_id'   => intval($_POST['musteri_id'] ?? 0),
        'satis_fiyati' => floatval(str_replace(',','.',$_POST['satis_fiyati'] ?? 0)),
        'odeme_turu'   => $_POST['odeme_turu'] ?? 'nakit',
        'garanti_ay'   => intval($_POST['garanti_ay'] ?? 0),
        'notlar'       => trim($_POST['notlar'] ?? ''),
    ];
    if (!$form['musteri_id'])      $hatalar[] = 'Müşteri seçiniz.';
    if ($form['satis_fiyati'] <= 0) $hatalar[] = 'Geçerli bir satış fiyatı girin.';

    if (empty($hatalar)) {
        // Satışı kaydet
        $pdo->prepare("
            INSERT INTO ikinci_el_satislar (telefon_id, musteri_id, satis_fiyati, odeme_turu, garanti_ay, notlar)
            VALUES (?,?,?,?,?,?)
        ")->execute([$id, $form['musteri_id'], $form['satis_fiyati'], $form['odeme_turu'], $form['garanti_ay'], $form['notlar']]);

        // Telefon durumunu güncelle
        $pdo->prepare("UPDATE ikinci_el_telefonlar SET durum='satıldı', satis_fiyati=? WHERE id=?")
            ->execute([$form['satis_fiyati'], $id]);

        // Veresiye ise borç ekle
        if ($form['odeme_turu'] === 'veresiye') {
            $hesap = $pdo->prepare("SELECT id FROM veresiye_hesaplari WHERE musteri_id=? AND durum='açık'");
            $hesap->execute([$form['musteri_id']]);
            $hesap = $hesap->fetch();
            if (!$hesap) {
                $pdo->prepare("INSERT INTO veresiye_hesaplari (musteri_id,toplam_borc,odenen_toplam) VALUES (?,0,0)")
                    ->execute([$form['musteri_id']]);
                $hesap_id = $pdo->lastInsertId();
            } else {
                $hesap_id = $hesap['id'];
            }
            $aciklama = $telefon['marka'].' '.$telefon['model'].' satışı';
            $pdo->prepare("INSERT INTO veresiye_islemleri (hesap_id,musteri_id,islem_turu,tutar,aciklama) VALUES (?,?,'borç',?,?)")
                ->execute([$hesap_id, $form['musteri_id'], $form['satis_fiyati'], $aciklama]);
            $pdo->prepare("UPDATE veresiye_hesaplari SET toplam_borc=toplam_borc+? WHERE id=?")
                ->execute([$form['satis_fiyati'], $hesap_id]);
        }

        flash_mesaj('success', 'Satış başarıyla kaydedildi!');
        header('Location: detay.php?id=' . $id);
        exit;
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="bi bi-bag-check me-2"></i>Telefon Sat</h4>
    <a href="liste.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Geri</a>
</div>

<?php if (!empty($hatalar)): ?>
<div class="alert alert-danger"><ul class="mb-0"><?php foreach ($hatalar as $h) echo '<li>'.temizle($h).'</li>'; ?></ul></div>
<?php endif; ?>

<div class="row g-3">
    <!-- Cihaz bilgisi -->
    <div class="col-md-4">
        <div class="card">
            <div class="card-header"><i class="bi bi-phone me-2"></i>Cihaz Bilgisi</div>
            <div class="card-body">
                <h5><?= temizle($telefon['marka'] . ' ' . $telefon['model']) ?></h5>
                <table class="table table-sm table-borderless">
                    <tr><th>IMEI</th><td><?= temizle($telefon['imei'] ?? '-') ?></td></tr>
                    <tr><th>Renk</th><td><?= temizle($telefon['renk'] ?? '-') ?></td></tr>
                    <tr><th>RAM</th><td><?= temizle($telefon['hafiza'] ?? '-') ?></td></tr>
                    <tr><th>Depolama</th><td><?= temizle($telefon['depolama'] ?? '-') ?></td></tr>
                    <tr><th>Alış Fiyatı</th><td><?= para_format($telefon['alis_fiyati']) ?></td></tr>
                    <tr><th>Liste Fiyatı</th><td class="fw-bold text-success"><?= para_format($telefon['satis_fiyati']) ?></td></tr>
                </table>
            </div>
        </div>
    </div>

    <!-- Satış formu -->
    <div class="col-md-8">
        <div class="card">
            <div class="card-header"><i class="bi bi-receipt me-2"></i>Satış Bilgileri</div>
            <div class="card-body">
                <form method="POST">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Alıcı Müşteri <span class="text-danger">*</span></label>
                            <select name="musteri_id" class="form-select" required>
                                <option value="">-- Müşteri Seçin --</option>
                                <?php foreach ($musteriler as $m): ?>
                                <option value="<?= $m['id'] ?>" <?= $form['musteri_id']==$m['id']?'selected':'' ?>>
                                    <?= temizle($m['ad'].' '.$m['soyad'].' - '.$m['telefon']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Satış Fiyatı (₺) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="satis_fiyati" class="form-control form-control-lg para-input"
                                   value="<?= $form['satis_fiyati'] ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Ödeme Türü</label>
                            <select name="odeme_turu" class="form-select" id="odemeTuru">
                                <?php foreach (['nakit'=>'Nakit','kredi kartı'=>'Kredi Kartı','veresiye'=>'Veresiye','havale'=>'Havale/EFT'] as $k=>$v): ?>
                                <option value="<?= $k ?>" <?= $form['odeme_turu']===$k?'selected':'' ?>><?= $v ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div id="veresiyeUyari" class="col-12" style="display:none">
                            <div class="alert alert-warning mb-0">
                                <i class="bi bi-exclamation-triangle me-2"></i>
                                Veresiye seçildi. Satış tutarı müşterinin veresiye hesabına borç olarak eklenecek.
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Garanti (Ay)</label>
                            <select name="garanti_ay" class="form-select">
                                <?php foreach ([0=>'-',1=>'1 Ay',3=>'3 Ay',6=>'6 Ay',12=>'12 Ay'] as $k=>$v): ?>
                                <option value="<?= $k ?>" <?= $form['garanti_ay']==$k?'selected':'' ?>><?= $v ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Notlar</label>
                            <textarea name="notlar" class="form-control" rows="2"><?= temizle($form['notlar']) ?></textarea>
                        </div>
                    </div>
                    <div class="mt-3">
                        <button type="submit" class="btn btn-success btn-lg w-100">
                            <i class="bi bi-bag-check me-2"></i>SATIŞ TAMAMLA
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('odemeTuru').addEventListener('change', function() {
    document.getElementById('veresiyeUyari').style.display = this.value === 'veresiye' ? '' : 'none';
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
