<?php
require_once 'db.php';

$sehir = isset($_GET['sehir']) ? trim($_GET['sehir']) : '';
$giris = isset($_GET['giris']) && !empty($_GET['giris']) ? $_GET['giris'] : '2026-12-01';
$cikis = isset($_GET['cikis']) && !empty($_GET['cikis']) ? $_GET['cikis'] : '2026-12-05';
$sirala = isset($_GET['sirala']) ? $_GET['sirala'] : 'yildiz_desc';

$sehirler = $db->query("SELECT DISTINCT sehir FROM oteller ORDER BY sehir ASC")->fetchAll(PDO::FETCH_COLUMN);

$sql = "SELECT o.*,
        (SELECT MIN(od.fiyat) FROM odalar od WHERE od.otel_id = o.id) AS min_fiyat,
        (SELECT COUNT(*) FROM odalar od WHERE od.otel_id = o.id) AS toplam_oda,
        (SELECT COUNT(DISTINCT r.oda_id) FROM rezervasyonlar r
         JOIN odalar od ON r.oda_id = od.id
         WHERE od.otel_id = o.id
           AND r.durum = 'onayli'
           AND r.giris_tarihi < :cikis
           AND r.cikis_tarihi > :giris) AS dolu_oda
        FROM oteller o";

$params = [
    ':giris' => $giris,
    ':cikis' => $cikis
];

if ($sehir !== '') {
    $sql .= " WHERE o.sehir = :sehir";
    $params[':sehir'] = $sehir;
}

// siralama secenegi
if ($sirala === 'fiyat_asc') {
    $sql .= " ORDER BY min_fiyat ASC";
} elseif ($sirala === 'fiyat_desc') {
    $sql .= " ORDER BY min_fiyat DESC";
} else {
    $sql .= " ORDER BY o.yildiz DESC, o.ad ASC";
}

$stmt = $db->prepare($sql);
$stmt->execute($params);
$oteller = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Otel Rezervasyon Sistemi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">OtelRez</a>
        <div class="navbar-nav ms-auto">
            <a class="nav-link active fw-bold" href="index.php">Ana Sayfa</a>
            <a class="nav-link" href="rezervasyonlarim.php">Rezervasyonlarım</a>
            <a class="nav-link" href="admin.php">Admin Paneli</a>
        </div>
    </div>
</nav>

<div class="container pb-5">
    <!-- arama ve siralama formu -->
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" action="index.php" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Şehir</label>
                    <select name="sehir" class="form-select form-select-sm">
                        <option value="">Tüm Şehirler</option>
                        <?php foreach ($sehirler as $s): ?>
                            <option value="<?= htmlspecialchars($s) ?>" <?= ($sehir === $s) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($s) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Giriş</label>
                    <input type="date" name="giris" class="form-control form-control-sm" value="<?= htmlspecialchars($giris) ?>" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Çıkış</label>
                    <input type="date" name="cikis" class="form-control form-control-sm" value="<?= htmlspecialchars($cikis) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Sıralama</label>
                    <select name="sirala" class="form-select form-select-sm">
                        <option value="yildiz_desc" <?= ($sirala === 'yildiz_desc') ? 'selected' : '' ?>>Yıldıza Göre (Yüksekten Düşüğe)</option>
                        <option value="fiyat_asc" <?= ($sirala === 'fiyat_asc') ? 'selected' : '' ?>>Fiyata Göre (En Ucuz)</option>
                        <option value="fiyat_desc" <?= ($sirala === 'fiyat_desc') ? 'selected' : '' ?>>Fiyata Göre (En Pahalı)</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary btn-sm w-100">Filtrele</button>
                </div>
            </form>
        </div>
    </div>

    <!-- otel listesi -->
    <div class="row g-4">
        <?php foreach ($oteller as $otel): ?>
            <?php
                $toplam = (int)$otel['toplam_oda'];
                $dolu = (int)$otel['dolu_oda'];
                $bos = $toplam - $dolu;
                $doluluk_orani = ($toplam > 0) ? round(($dolu / $toplam) * 100) : 0;
            ?>
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 shadow-sm">
                    <img src="<?= htmlspecialchars($otel['gorsel_url']) ?>" class="card-img-top" alt="<?= htmlspecialchars($otel['ad']) ?>" style="height: 200px; object-fit: cover;">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start mb-1">
                            <h5 class="card-title mb-0"><?= htmlspecialchars($otel['ad']) ?></h5>
                            <span class="badge bg-warning text-dark"><?= $otel['yildiz'] ?> ★</span>
                        </div>
                        <p class="text-muted small mb-2">
                            <?= htmlspecialchars($otel['sehir']) ?>
                            <?php if ($otel['min_fiyat']): ?>
                                · <strong><?= number_format($otel['min_fiyat'], 0, ',', '.') ?> TL</strong>'den başlayan
                            <?php endif; ?>
                        </p>
                        <p class="card-text small flex-grow-1"><?= htmlspecialchars($otel['aciklama']) ?></p>

                        <div class="mb-3">
                            <?php if ($bos <= 0): ?>
                                <span class="badge bg-danger">Bu Tarihlerde Dolu (%100)</span>
                            <?php elseif ($doluluk_orani >= 80): ?>
                                <span class="badge bg-danger">Son <?= $bos ?> Oda! Yoğun Talep (+%15)</span>
                            <?php else: ?>
                                <span class="badge bg-success">Müsait (<?= $bos ?> Oda Boş)</span>
                            <?php endif; ?>
                            <small class="text-muted ms-1">Doluluk: %<?= $doluluk_orani ?></small>
                        </div>

                        <a href="otel_detay.php?id=<?= $otel['id'] ?>&giris=<?= urlencode($giris) ?>&cikis=<?= urlencode($cikis) ?>"
                           class="btn <?= ($bos <= 0) ? 'btn-outline-danger' : 'btn-primary' ?> w-100">
                            <?= ($bos <= 0) ? 'Alternatif Otelleri Gör' : 'Odaları İncele' ?>
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

</body>
</html>