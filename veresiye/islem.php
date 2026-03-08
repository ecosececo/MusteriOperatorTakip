<?php
require_once __DIR__ . '/../config/config.php';
$sayfa_basligi = 'Veresiye İşlem';
giris_kontrol();
$pdo = db_baglan();

$musteri_id_default = intval($_GET['musteri_id'] ?? 0);
$musteriler = $pdo->query("SELECT id, ad, soyad, telefon FROM musteriler ORDER BY ad")->fetchAll();

$hatalar = [];
$form = ['musteri_id' => $musteri_id_default, 'islem_turu' => 'borç', 'tutar' => '', 'aciklama' => '', 'barkod' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form = [
        'musteri_id'  => intval($_POST['musteri_id'] ?? 0),
        'islem_turu'  => $_POST['islem_turu'] ?? 'borç',
        'tutar'       => floatval(str_replace(',', '.', $_POST['tutar'] ?? 0)),
        'aciklama'    => trim($_POST['aciklama'] ?? ''),
        'barkod'      => trim($_POST['barkod'] ?? ''),
    ];

    if (!$form['musteri_id']) $hatalar[] = 'Müşteri seçiniz.';
    if ($form['tutar'] <= 0)  $hatalar[] = 'Tutar 0\'dan büyük olmalıdır.';
    if (!in_array($form['islem_turu'], ['borç','ödeme'])) $hatalar[] = 'Geçersiz işlem türü.';

    if (empty($hatalar)) {
        // Barkodlu ürün ara
        $urun_id = null;
        if (!empty($form['barkod'])) {
            $urun = $pdo->prepare("SELECT * FROM urunler WHERE barkod=?");
            $urun->execute([$form['barkod']]);
            $urun = $urun->fetch();
            if ($urun) {
                $urun_id = $urun['id'];
                if (empty($form['aciklama'])) $form['aciklama'] = $urun['urun_adi'];
                if ($form['tutar'] == 0) $form['tutar'] = $urun['satis_fiyati'];
            }
        }

        // Hesap var mı?
        $hesap = $pdo->prepare("SELECT * FROM veresiye_hesaplari WHERE musteri_id=? AND durum='açık'");
        $hesap->execute([$form['musteri_id']]);
        $hesap = $hesap->fetch();

        if (!$hesap) {
            // Yeni hesap aç
            $pdo->prepare("INSERT INTO veresiye_hesaplari (musteri_id, toplam_borc, odenen_toplam) VALUES (?,0,0)")
                ->execute([$form['musteri_id']]);
            $hesap_id = $pdo->lastInsertId();
        } else {
            $hesap_id = $hesap['id'];
        }

        // İşlemi kaydet
        $pdo->prepare("
            INSERT INTO veresiye_islemleri (hesap_id, musteri_id, islem_turu, tutar, aciklama, barkod, urun_id)
            VALUES (?,?,?,?,?,?,?)
        ")->execute([$hesap_id, $form['musteri_id'], $form['islem_turu'], $form['tutar'], $form['aciklama'], $form['barkod'], $urun_id]);

        // Hesabı güncelle
        if ($form['islem_turu'] === 'borç') {
            $pdo->prepare("UPDATE veresiye_hesaplari SET toplam_borc = toplam_borc + ? WHERE id=?")
                ->execute([$form['tutar'], $hesap_id]);
        } else {
            $pdo->prepare("UPDATE veresiye_hesaplari SET odenen_toplam = odenen_toplam + ? WHERE id=?")
                ->execute([$form['tutar'], $hesap_id]);
        }

        flash_mesaj('success', 'İşlem kaydedildi. (' . ($form['islem_turu']==='borç'?'+':'-') . para_format($form['tutar']) . ')');
        header('Location: detay.php?id=' . $hesap_id);
        exit;
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="bi bi-cash me-2"></i>Veresiye İşlemi</h4>
    <a href="liste.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Geri</a>
</div>

<?php if (!empty($hatalar)): ?>
<div class="alert alert-danger"><ul class="mb-0"><?php foreach ($hatalar as $h) echo '<li>'.temizle($h).'</li>'; ?></ul></div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">İşlem Bilgileri</div>
            <div class="card-body">
                <form method="POST" id="barkodForm">
                    <div class="mb-3">
                        <label class="form-label">Müşteri <span class="text-danger">*</span></label>
                        <select name="musteri_id" class="form-select" required>
                            <option value="">-- Müşteri Seçin --</option>
                            <?php foreach ($musteriler as $m): ?>
                            <option value="<?= $m['id'] ?>" <?= $form['musteri_id']==$m['id']?'selected':'' ?>>
                                <?= temizle($m['ad'].' '.$m['soyad'].' - '.$m['telefon']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">İşlem Türü <span class="text-danger">*</span></label>
                        <div class="btn-group w-100">
                            <input type="radio" class="btn-check" name="islem_turu" id="borc" value="borç"
                                   <?= $form['islem_turu']==='borç'?'checked':'' ?>>
                            <label class="btn btn-outline-danger" for="borc">
                                <i class="bi bi-plus-circle me-1"></i>Borç Ekle
                            </label>
                            <input type="radio" class="btn-check" name="islem_turu" id="odeme" value="ödeme"
                                   <?= $form['islem_turu']==='ödeme'?'checked':'' ?>>
                            <label class="btn btn-outline-success" for="odeme">
                                <i class="bi bi-check-circle me-1"></i>Ödeme Al
                            </label>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Barkod (Opsiyonel)</label>
                        <input type="text" name="barkod" id="barkodInput" class="form-control"
                               value="<?= temizle($form['barkod']) ?>"
                               placeholder="Barkod okutun veya girin...">
                        <small class="text-muted">Barkod tarandığında ürün adı ve fiyat otomatik gelir</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tutar (₺) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" name="tutar" class="form-control para-input"
                               value="<?= temizle($form['tutar']) ?>" required placeholder="0.00">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Açıklama</label>
                        <input type="text" name="aciklama" class="form-control"
                               value="<?= temizle($form['aciklama']) ?>"
                               placeholder="Ürün/hizmet açıklaması">
                    </div>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-save me-1"></i>İşlemi Kaydet
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card">
            <div class="card-header"><i class="bi bi-upc-scan me-2"></i>Barkod ile Hızlı Ekle</div>
            <div class="card-body text-center py-5">
                <i class="bi bi-upc-scan display-1 text-muted"></i>
                <p class="text-muted mt-3">Barkod alanına tıklayın ve ürün barkoduunuzu okutun.<br>
                Ürün bilgileri ve fiyatı otomatik doldurulacaktır.</p>
                <a href="<?= APP_URL ?>/urunler/barkod.php" class="btn btn-outline-info">
                    <i class="bi bi-box-seam me-1"></i>Ürün Yönetimi
                </a>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
