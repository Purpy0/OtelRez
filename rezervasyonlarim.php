<?php
session_start();
require_once 'db.php';

$mesaj = '';
$mesaj_tur = 'success';
$email = $_SESSION['kullanici_email'] ?? trim($_GET['email'] ?? '');

// İptal işlemi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['iptal_id'])) {
    $iptal_id = (int)$_POST['iptal_id'];
    $iptal_email = $_SESSION['kullanici_email'] ?? trim($_POST['musteri_email'] ?? '');

    if ($iptal_email !== '') {
        $iptal = $db->prepare("
            UPDATE rezervasyonlar
            SET durum = 'iptal'
            WHERE id = ? AND musteri_email = ? AND durum != 'iptal'
        ");
        $iptal->execute([$iptal_id, $iptal_email]);
        if ($iptal->rowCount() > 0) {
            $mesaj = "Rezervasyon iptal edildi.";
        } else {
            $mesaj = "Rezervasyon iptal edilemedi.";
            $mesaj_tur = "danger";
        }
        $email = $iptal_email;
    }
}

$rezervasyonlar = [];
if ($email !== '') {
    $stmt = $db->prepare("
        SELECT r.*, od.oda_tipi, ot.ad AS otel_ad, ot.sehir
        FROM rezervasyonlar r
        INNER JOIN odalar od ON r.oda_id = od.id
        INNER JOIN oteller ot ON od.otel_id = ot.id
        WHERE r.musteri_email = ?
        ORDER BY r.olusturma_tarihi DESC
    ");
    $stmt->execute([$email]);
    $rezervasyonlar = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rezervasyonlarım - OtelRez</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">OtelRez</a>
        <div class="d-flex gap-2">
            <a href="index.php" class="btn btn-outline-light btn-sm">Oteller</a>
            <?php if (isset($_SESSION['kullanici_id']) || isset($_SESSION['admin_id'])): ?>
                <a href="logout.php" class="btn btn-warning btn-sm">Çıkış</a>
            <?php else: ?>
                <a href="login.php" class="btn btn-light btn-sm">Giriş Yap</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<div class="container mb-5">
    <h3 class="fw-bold mb-3">Rezervasyonlarım</h3>

    <?php if ($mesaj !== ''): ?>
        <div class="alert alert-<?= $mesaj_tur ?>"><?= htmlspecialchars($mesaj) ?></div>
    <?php endif; ?>

    <?php if (!isset($_SESSION['kullanici_email'])): ?>
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body">
                <form method="GET" class="row g-2 align-items-end">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">E-posta ile sorgula</label>
                        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($email) ?>" placeholder="ornek@mail.com" required>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-dark w-100">Listele</button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($email !== '' && empty($rezervasyonlar)): ?>
        <div class="alert alert-secondary">Bu e-posta adresine ait rezervasyon bulunamadı.</div>
    <?php elseif (!empty($rezervasyonlar)): ?>
        <div class="table-responsive shadow-sm bg-white rounded">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Otel</th>
                        <th>Oda</th>
                        <th>Tarihler</th>
                        <th>Tutar</th>
                        <th>Durum</th>
                        <th class="text-end">İşlem</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rezervasyonlar as $rez): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= htmlspecialchars($rez['otel_ad']) ?></div>
                                <small class="text-muted"><?= htmlspecialchars($rez['sehir']) ?></small>
                            </td>
                            <td><?= htmlspecialchars($rez['oda_tipi']) ?></td>
                            <td>
                                <?= htmlspecialchars($rez['giris_tarihi']) ?> →
                                <?= htmlspecialchars($rez['cikis_tarihi']) ?>
                            </td>
                            <td class="fw-semibold"><?= number_format($rez['toplam_fiyat'], 2, ',', '.') ?> TL</td>
                            <td>
                                <?php if ($rez['durum'] === 'onayli'): ?>
                                    <span class="badge bg-success">Onaylı</span>
                                <?php elseif ($rez['durum'] === 'beklemede'): ?>
                                    <span class="badge bg-warning text-dark">Beklemede</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">İptal</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <?php if ($rez['durum'] !== 'iptal'): ?>
                                    <form method="POST" onsubmit="return confirm('Rezervasyonu iptal etmek istediğinize emin misiniz?');">
                                        <input type="hidden" name="iptal_id" value="<?= (int)$rez['id'] ?>">
                                        <input type="hidden" name="musteri_email" value="<?= htmlspecialchars($email) ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">İptal Et</button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-muted small">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

</body>
</html>