<?php
require_once __DIR__ . '/config/config.php';

if (isset($_SESSION['kullanici_id'])) {
    header('Location: ' . APP_URL . '/index.php');
    exit;
}

$hata = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kullanici_adi = trim($_POST['kullanici_adi'] ?? '');
    $sifre         = trim($_POST['sifre'] ?? '');

    $pdo = db_baglan();
    $stmt = $pdo->prepare("SELECT * FROM kullanicilar WHERE kullanici_adi=?");
    $stmt->execute([$kullanici_adi]);
    $kullanici = $stmt->fetch();

    if ($kullanici && password_verify($sifre, $kullanici['sifre'])) {
        $_SESSION['kullanici_id']  = $kullanici['id'];
        $_SESSION['kullanici_adi'] = $kullanici['kullanici_adi'];
        $_SESSION['ad_soyad']      = $kullanici['ad_soyad'];
        $_SESSION['rol']           = $kullanici['rol'];
        header('Location: ' . APP_URL . '/index.php');
        exit;
    } else {
        $hata = 'Kullanıcı adı veya şifre hatalı!';
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giriş - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; display: flex; align-items: center; }
        .login-card { border-radius: 20px; box-shadow: 0 20px 60px rgba(0,0,0,0.3); }
        .login-header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 20px 20px 0 0; }
    </style>
</head>
<body>
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-4 col-sm-8">
            <div class="card login-card border-0">
                <div class="login-header text-white text-center py-4">
                    <i class="bi bi-phone display-4"></i>
                    <h4 class="mt-2 mb-0"><?= APP_NAME ?></h4>
                    <small>Operatör Bayiliği Sistemi</small>
                </div>
                <div class="card-body p-4">
                    <?php if ($hata): ?>
                    <div class="alert alert-danger">
                        <i class="bi bi-exclamation-triangle me-2"></i><?= htmlspecialchars($hata) ?>
                    </div>
                    <?php endif; ?>
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Kullanıcı Adı</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-person"></i></span>
                                <input type="text" name="kullanici_adi" class="form-control"
                                       placeholder="Kullanıcı adı" required autofocus>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Şifre</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                <input type="password" name="sifre" class="form-control"
                                       placeholder="Şifre" required>
                                <button class="btn btn-outline-secondary" type="button" id="sifregoster">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-box-arrow-in-right me-2"></i>Giriş Yap
                        </button>
                    </form>
                    <div class="text-center mt-3">
                        <small class="text-muted">
                            Varsayılan: <code>admin</code> / <code>password</code>
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('sifregoster').addEventListener('click', function(){
    const input = document.querySelector('input[name="sifre"]');
    const icon = this.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'bi bi-eye-slash';
    } else {
        input.type = 'password';
        icon.className = 'bi bi-eye';
    }
});
</script>
</body>
</html>
