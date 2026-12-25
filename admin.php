<?php
session_start();
require_once 'db.php';

// giris yapmadiysa login sayfasina at
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$mesaj = '';

// rezervasyon iptal islemi
if (isset($_GET['iptal_id'])) {
    $iptal_id = (int)$_GET['iptal_id'];
    $stmt = $db->prepare("UPDATE rezervasyonlar SET durum = 'iptal' WHERE id = ?");
    $stmt->execute([$iptal_id]);
    $mesaj = "Rezervasyon #$iptal_id iptal edildi. Oda tekrar müsait duruma geçti.";
}

// yeni otel ekleme
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['otel_ekle'])) {
    $ad = trim($_POST['ad']);
    $sehir = trim($_POST['sehir']);
    $yildiz = (int)$_POST['yildiz'];
    $aciklama = trim($_POST['aciklama']);
    $gorsel = "https://picsum.photos/seed/" . rand(100, 999) . "/600/400";

    $ekle = $db->prepare("INSERT INTO oteller (ad, sehir, yildiz, aciklama, gorsel_url) VALUES (?, ?, ?, ?, ?)");
    $ekle->execute([$ad, $sehir, $yildiz, $aciklama, $gorsel]);
    $mesaj = "Yeni otel eklendi: " . htmlspecialchars($ad);
}

// yeni oda ekleme
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['oda_ekle'])) {
    $otel_id = (int)$_POST['otel_id'];
    $oda_tipi = trim($_POST['oda_tipi']);
    $kapasite = (int)$_POST['kapasite'];
    $fiyat = (float)$_POST['fiyat'];

    $ekle = $db->prepare("INSERT INTO odalar (otel_id, oda_tipi, kapasite, fiyat) VALUES (?, ?, ?, ?)");
    $ekle->execute([$otel_id, $oda_tipi, $kapasite, $fiyat]);
    $mesaj = "Oda başarıyla eklendi.";
}

// ozet istatistikler
$toplam_otel = $db->query("SELECT COUNT(*) FROM oteller")->fetchColumn();
$aktif_rez = $db->query("SELECT COUNT(*) FROM rezervasyonlar WHERE durum = 'onayli'")->fetchColumn();
$toplam_ciro = $db->query("SELECT COALESCE(SUM(toplam_fiyat), 0) FROM rezervasyonlar WHERE durum = 'onayli'")->fetchColumn();

// oteller ve test tarihlerindeki (1-5 aralik) doluluk oranlari
$oteller = $db->query("
    SELECT o.id, o.ad, o.sehir, o.yildiz,
           (SELECT COUNT(*) FROM odalar od WHERE od.otel_id = o.id) AS toplam_oda,
           (SELECT COUNT(DISTINCT r.oda_id) FROM rezervasyonlar r
            JOIN odalar od ON r.oda_id = od.id
            WHERE od.otel_id = o.id AND r.durum = 'onayli'
              AND r.giris_tarihi < '2026-12-05' AND r.cikis_tarihi > '2026-12-01') AS dolu_oda
    FROM oteller o ORDER BY o.id ASC
")->fetchAll(PDO::FETCH_ASSOC);

// tum rezervasyonlar
$rezervasyonlar = $db->query("
    SELECT r.*, o.ad AS otel_ad, od.oda_tipi
    FROM rezervasyonlar r
    JOIN odalar od ON r.oda_id = od.id
    JOIN oteller o ON od.otel_id = o.id
    ORDER BY r.id DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Paneli - OtelRez</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">OtelRez</a>
        <div class="navbar-nav ms-auto">
            <a class="nav-link" href="index.php">Ana Sayfa</a>
            <a class="nav-link" href="rezervasyonlarim.php">Rezervasyonlarım</a>
            <a class="nav-link active fw-bold" href="admin.php">Admin Paneli</a>
            <a class="nav-link text-danger ms-2" href="logout.php">Çıkış Yap</a>
        </div>
    </div>
</nav>

<div class="container pb-5">

    <?php if ($mesaj): ?>
        <div class="alert alert-success"><?= $mesaj ?></div>
    <?php endif; ?>

    <!-- ust istatistik kartlari -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card text-bg-primary shadow-sm">
                <div class="card-body">
                    <h6 class="card-title">Toplam Otel</h6>
                    <h2 class="mb-0"><?= $toplam_otel ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-bg-success shadow-sm">
                <div class="card-body">
                    <h6 class="card-title">Onaylı Rezervasyon</h6>
                    <h2 class="mb-0"><?= $aktif_rez ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-bg-dark shadow-sm">
                <div class="card-body">
                    <h6 class="card-title">Toplam Ciro</h6>
                    <h2 class="mb-0"><?= number_format($toplam_ciro, 2, ',', '.') ?> TL</h2>
                </div>
            </div>
        </div>
    </div>

    <!-- otel doluluk barlari -->
    <div class="card shadow-sm mb-4">
        <div class="card-header fw-bold">Anlık Otel Doluluk Oranları (1–5 Aralık 2026)</div>
        <div class="card-body">
            <?php foreach ($oteller as $ot): ?>
                <?php
                    $oran = ($ot['toplam_oda'] > 0) ? round(($ot['dolu_oda'] / $ot['toplam_oda']) * 100) : 0;
                    $renk = ($oran >= 80) ? 'bg-danger' : (($oran >= 50) ? 'bg-warning' : 'bg-success');
                ?>
                <div class="mb-3">
                    <div class="d-flex justify-content-between small mb-1">
                        <span><strong><?= htmlspecialchars($ot['ad']) ?></strong> (<?= htmlspecialchars($ot['sehir']) ?> - <?= $ot['yildiz'] ?>★)</span>
                        <span><?= $ot['dolu_oda'] ?> / <?= $ot['toplam_oda'] ?> Oda (%<?= $oran ?>)</span>
                    </div>
                    <div class="progress" style="height: 18px;">
                        <div class="progress-bar <?= $renk ?>" style="width: <?= $oran ?>%;">%<?= $oran ?></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- rezervasyon listesi -->
    <div class="card shadow-sm mb-4">
        <div class="card-header fw-bold">Son Rezervasyonlar</div>
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Müşteri</th>
                        <th>Otel / Oda</th>
                        <th>Tarih</th>
                        <th>Tutar</th>
                        <th>Durum</th>
                        <th>İşlem</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rezervasyonlar as $r): ?>
                        <tr>
                            <td><?= $r['id'] ?></td>
                            <td>
                                <?= htmlspecialchars($r['musteri_ad']) ?><br>
                                <small class="text-muted"><?= htmlspecialchars($r['musteri_email']) ?></small>
                            </td>
                            <td>
                                <strong><?= htmlspecialchars($r['otel_ad']) ?></strong><br>
                                <small><?= htmlspecialchars($r['oda_tipi']) ?></small>
                            </td>
                            <td class="small"><?= $r['giris_tarihi'] ?> / <?= $r['cikis_tarihi'] ?></td>
                            <td><?= number_format($r['toplam_fiyat'], 2, ',', '.') ?> TL</td>
                            <td>
                                <?php if ($r['durum'] === 'onayli'): ?>
                                    <span class="badge bg-success">Onaylı</span>
                                <?php elseif ($r['durum'] === 'iptal'): ?>
                                    <span class="badge bg-secondary">İptal</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark">Doğrulama Bekliyor</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($r['durum'] !== 'iptal'): ?>
                                    <a href="admin.php?iptal_id=<?= $r['id'] ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('İptal edilsin mi?')">İptal Et</a>
                                <?php else: ?>
                                    <span class="text-muted small">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- hizli otel ve oda ekleme -->
    <div class="row g-4">
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header fw-bold">Yeni Otel Ekle</div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="otel_ekle" value="1">
                        <div class="mb-2">
                            <input type="text" name="ad" class="form-control form-control-sm" placeholder="Otel Adı" required>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-8">
                                <input type="text" name="sehir" class="form-control form-control-sm" placeholder="Şehir (Örn: Bursa)" required>
                            </div>
                            <div class="col-4">
                                <select name="yildiz" class="form-select form-select-sm">
                                    <option value="5">5 Yıldız</option>
                                    <option value="4">4 Yıldız</option>
                                    <option value="3">3 Yıldız</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-2">
                            <textarea name="aciklama" class="form-control form-control-sm" rows="2" placeholder="Kısa açıklama" required></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm w-100">Oteli Kaydet</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header fw-bold">Otele Yeni Oda Ekle</div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="oda_ekle" value="1">
                        <div class="mb-2">
                            <select name="otel_id" class="form-select form-select-sm" required>
                                <?php foreach ($oteller as $ot): ?>
                                    <option value="<?= $ot['id'] ?>"><?= htmlspecialchars($ot['ad']) ?> (<?= htmlspecialchars($ot['sehir']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-2">
                            <input type="text" name="oda_tipi" class="form-control form-control-sm" placeholder="Oda Tipi (Örn: Süit Oda)" required>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <input type="number" name="kapasite" class="form-control form-control-sm" placeholder="Kapasite (Kişi)" min="1" max="10" required>
                            </div>
                            <div class="col-6">
                                <input type="number" name="fiyat" class="form-control form-control-sm" placeholder="Gecelik Fiyat (TL)" step="0.01" required>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-success btn-sm w-100">Odayı Kaydet</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

</div>
</body>
</html>