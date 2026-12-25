<?php
session_start();
require_once 'db.php';

$mesaj = '';
$tur = 'danger';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ad_soyad = trim($_POST['ad_soyad'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $sifre = $_POST['sifre'] ?? '';
    $sifre_tekrar = $_POST['sifre_tekrar'] ?? '';

    if ($ad_soyad === '' || $email === '' || $sifre === '') {
        $mesaj = 'Lütfen tüm alanları doldurun.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mesaj = 'Geçerli bir e-posta adresi girin.';
    } elseif (strlen($sifre) < 6) {
        $mesaj = 'Şifre en az 6 karakter olmalıdır.';
    } elseif ($sifre !== $sifre_tekrar) {
        $mesaj = 'Şifreler birbiriyle eşleşmiyor.';
    } else {
        $kontrol = $db->prepare("SELECT id FROM kullanicilar WHERE email = ?");
        $kontrol->execute([$email]);

        if ($kontrol->fetch()) {
            $mesaj = 'Bu e-posta adresi zaten kayıtlı.';
        } else {
            $hash = password_hash($sifre, PASSWORD_DEFAULT);
            $ekle = $db->prepare("INSERT INTO kullanicilar (ad_soyad, email, sifre, rol) VALUES (?, ?, ?, 'musteri')");
            $ekle->execute([$ad_soyad, $email, $hash]);
            $tur = 'success';
            $mesaj = 'Kayıt başarılı! Giriş sayfasından oturum açabilirsiniz.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kayıt Ol – OtelRez</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center min-vh-100">
<div class="container" style="max-width: 440px;">
    <div class="card shadow-sm border-0">
        <div class="card-body p-4">
            <h3 class="text-center mb-3">OtelRez – Kayıt Ol</h3>
            <?php if ($mesaj !== ''): ?>
                <div class="alert alert-<?= $tur ?>"><?= htmlspecialchars($mesaj) ?></div>
            <?php endif; ?>
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Ad Soyad</label>
                    <input type="text" name="ad_soyad" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">E-posta</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Şifre</label>
                    <input type="password" name="sifre" class="form-control" minlength="6" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Şifre (Tekrar)</label>
                    <input type="password" name="sifre_tekrar" class="form-control" minlength="6" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">Kayıt Ol</button>
            </form>
            <div class="text-center mt-3">
                <a href="login.php" class="text-decoration-none">Zaten hesabınız var mı? Giriş Yap</a>
            </div>
        </div>
    </div>
</div>
</body>
</html>