<?php
session_start();
require_once 'db.php';

// zaten giris yaptiysa rolune gore yonlendir
if (isset($_SESSION['admin_id'])) {
    header("Location: admin.php");
    exit;
}
if (isset($_SESSION['kullanici_id'])) {
    header("Location: index.php");
    exit;
}

// tabloda hic admin yoksa varsayilan admini otomatik ekle (admin@otelrez.com / 123456)
$admin_var_mi = $db->query("SELECT COUNT(*) FROM kullanicilar WHERE rol = 'admin'")->fetchColumn();
if ($admin_var_mi == 0) {
    $hash = password_hash('123456', PASSWORD_DEFAULT);
    $ekle = $db->prepare("INSERT INTO kullanicilar (ad_soyad, email, sifre, rol) VALUES ('Sistem Yöneticisi', 'admin@otelrez.com', ?, 'admin')");
    $ekle->execute([$hash]);
}

$hata = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $sifre = $_POST['sifre'] ?? '';

    $stmt = $db->prepare("SELECT * FROM kullanicilar WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    $kullanici = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($kullanici && password_verify($sifre, $kullanici['sifre'])) {
        $_SESSION['kullanici_id'] = $kullanici['id'];
        $_SESSION['kullanici_ad'] = $kullanici['ad_soyad'];
        $_SESSION['kullanici_email'] = $kullanici['email'];
        $_SESSION['rol'] = $kullanici['rol'];

        if ($kullanici['rol'] === 'admin') {
            $_SESSION['admin_id'] = $kullanici['id'];
            $_SESSION['admin_ad'] = $kullanici['ad_soyad'];
            header("Location: admin.php");
        } else {
            header("Location: index.php");
        }
        exit;
    } else {
        $hata = "E-posta veya şifre hatalı!";
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giriş Yap - OtelRez</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center" style="min-height: 100vh;">

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-4">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h4 class="text-center fw-bold mb-1">OtelRez Giriş</h4>
                    <p class="text-center text-muted small mb-4">Hesabınızla oturum açın</p>

                    <?php if ($hata): ?>
                        <div class="alert alert-danger py-2 small"><?= htmlspecialchars($hata) ?></div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">E-posta</label>
                            <input type="email" name="email" class="form-control" placeholder="ornek@otelrez.com" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Şifre</label>
                            <input type="password" name="sifre" class="form-control" placeholder="••••••" required>
                        </div>
                        <button type="submit" class="btn btn-dark w-100">Giriş Yap</button>
                    </form>

                    <div class="text-center mt-3">
                        <a href="register.php" class="text-decoration-none small">Hesabın yok mu? Kayıt Ol</a>
                    </div>
                    <div class="text-center mt-2">
                        <a href="index.php" class="text-decoration-none small text-muted">← Ana Sayfaya Dön</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>