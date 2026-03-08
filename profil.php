<?php
require_once __DIR__ . '/config/config.php';
$sayfa_basligi = 'Profil';
giris_kontrol();
$pdo = db_baglan();

$hatalar = [];
$mesaj = '';

$kullanici = $pdo->prepare("SELECT * FROM kullanicilar WHERE id=?");
$kullanici->execute([$_SESSION['kullanici_id']]);
$kullanici = $kullanici->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ad_soyad       = trim($_POST['ad_soyad'] ?? '');
    $sifre_yeni     = trim($_POST['sifre_yeni'] ?? '');
    $sifre_tekrar   = trim($_POST['sifre_tekrar'] ?? '');
    $sifre_mevcut   = trim($_POST['sifre_mevcut'] ?? '');

    if (!password_verify($sifre_mevcut, $kullanici['sifre'])) {
        $hatalar[] = 'Mevcut şifre hatalı.';
    }

    if (!empty($sifre_yeni)) {
        if (strlen($sifre_yeni) < 6) $hatalar[] = 'Yeni şifre en az 6 karakter olmalı.';
        if ($sifre_yeni !== $sifre_tekrar) $hatalar[] = 'Yeni şifreler eşleşmiyor.';
    }

    if (empty($hatalar)) {
        if (!empty($sifre_yeni)) {
            $hash = password_hash($sifre_yeni, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE kullanicilar SET ad_soyad=?, sifre=? WHERE id=?")
                ->execute([$ad_soyad, $hash, $_SESSION['kullanici_id']]);
        } else {
            $pdo->prepare("UPDATE kullanicilar SET ad_soyad=? WHERE id=?")
                ->execute([$ad_soyad, $_SESSION['kullanici_id']]);
        }
        $_SESSION['ad_soyad'] = $ad_soyad;
        flash_mesaj('success','Profil güncellendi.');
        header('Location: profil.php');
        exit;
    }
}

include __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header"><i class="bi bi-person-gear me-2"></i>Profil Ayarları</div>
            <div class="card-body">
                <?php if (!empty($hatalar)): ?>
                <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($hatalar as $h) echo '<li>'.temizle($h).'</li>'; ?></ul></div>
                <?php endif; ?>
                <?php flash_goster(); ?>
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Kullanıcı Adı</label>
                        <input type="text" class="form-control" value="<?= temizle($kullanici['kullanici_adi']) ?>" disabled>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Ad Soyad</label>
                        <input type="text" name="ad_soyad" class="form-control"
                               value="<?= temizle($kullanici['ad_soyad'] ?? '') ?>">
                    </div>
                    <hr>
                    <h6>Şifre Değiştir</h6>
                    <div class="mb-3">
                        <label class="form-label">Mevcut Şifre <span class="text-danger">*</span></label>
                        <input type="password" name="sifre_mevcut" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Yeni Şifre (boş bırakılırsa değişmez)</label>
                        <input type="password" name="sifre_yeni" class="form-control" minlength="6">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Yeni Şifre Tekrar</label>
                        <input type="password" name="sifre_tekrar" class="form-control">
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg me-1"></i>Güncelle
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
