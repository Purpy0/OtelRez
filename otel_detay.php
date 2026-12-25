<?php
session_start();
require_once 'db.php';

$otel_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$stmt =$db->prepare("SELECT * FROM oteller WHERE id = ?");
$stmt->execute([$otel_id]);
$otel =$stmt->fetch(PDO::FETCH_ASSOC);

if (!$otel) {
    die("Otel bulunamadı. <a href='index.php'>Ana sayfaya dön</a>");
}

$odalar_stmt =$db->prepare("SELECT * FROM odalar WHERE otel_id = ? ORDER BY fiyat ASC");
$odalar_stmt->execute([$otel_id]);
$odalar =$odalar_stmt->fetchAll(PDO::FETCH_ASSOC);

$mesaj = '';
$mesaj_tur = 'danger';$bekleyen_rez_id = null;
$uretlen_kod = null;

// OTP Doğrulama işlemi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['otp_dogrula'])) {
    $rez_id = (int)($_POST['rez_id'] ?? 0);
    $girilen_kod = trim($_POST['dogrulama_kodu'] ?? '');

    $kontrol =$db->prepare("SELECT id, dogrulama_kodu FROM rezervasyonlar WHERE id = ? AND durum = 'beklemede'");
    $kontrol->execute([$rez_id]);
    $rez =$kontrol->fetch(PDO::FETCH_ASSOC);

    if ($rez && $rez['dogrulama_kodu'] ===$girilen_kod) {
        $guncelle =$db->prepare("UPDATE rezervasyonlar SET durum = 'onayli' WHERE id = ?");
        $guncelle->execute([$rez_id]);$mesaj = "Rezervasyonunuz başarıyla onaylandı!";
        $mesaj_tur = "success";
    } else {
        $mesaj = "Doğrulama kodu hatalı. Lütfen tekrar deneyin.";
        $mesaj_tur = "danger";
        $bekleyen_rez_id =$rez_id;
    }
}

// Yeni Rezervasyon oluşturma
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['rezervasyon_yap'])) {
    $oda_id = (int)($_POST['oda_id'] ?? 0);
    $musteri_ad = trim($_POST['musteri_ad'] ?? '');
    $musteri_email = trim($_POST['musteri_email'] ?? '');
    $giris_tarihi =$_POST['giris_tarihi'] ?? '';
    $cikis_tarihi =$_POST['cikis_tarihi'] ?? '';

    $oda_stmt =$db->prepare("SELECT * FROM odalar WHERE id = ? AND otel_id = ?");
    $oda_stmt->execute([$oda_id,$otel_id]);
    $oda =$oda_stmt->fetch(PDO::FETCH_ASSOC);

    if (!$oda) {$mesaj = "Geçersiz oda seçimi.";
    } elseif ($musteri_ad === '' || !filter_var($musteri_email, FILTER_VALIDATE_EMAIL)) {$mesaj = "Lütfen ad soyad ve geçerli bir e-posta adresi girin.";
    } elseif ($giris_tarihi === '' || $cikis_tarihi === '' \vert{}\vert{}$giris_tarihi >= $cikis_tarihi) {$mesaj = "Çıkış tarihi, giriş tarihinden sonra olmalıdır.";
    } else {
        // Tarih çakışma kontrolü
        $cakisma =$db->prepare("
            SELECT COUNT(*) FROM rezervasyonlar
            WHERE oda_id = ?
              AND durum != 'iptal'
              AND (giris_tarihi < ? AND cikis_tarihi > ?)
        ");
        $cakisma->execute([$oda_id, $cikis_tarihi,$giris_tarihi]);

        if ($cakisma->fetchColumn() > 0) {$mesaj = "Bu oda seçtiğiniz tarih aralığında dolu. Lütfen farklı bir tarih veya oda seçin.";
        } else {
            $gece = (new DateTime($giris_tarihi))->diff(new DateTime($cikis_tarihi))->days;
            $toplam_fiyat =$gece * $oda['fiyat'];$kod = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);

            $ekle =$db->prepare("
                INSERT INTO rezervasyonlar
                (oda_id, musteri_ad, musteri_email, giris_tarihi, cikis_tarihi, toplam_fiyat, durum, dogrulama_kodu)
                VALUES (?, ?, ?, ?, ?, ?, 'beklemede', ?)
            ");
            $ekle->execute([$oda_id, $musteri_ad,$musteri_email, $giris_tarihi,$cikis_tarihi, $toplam_fiyat,$kod]);

            $bekleyen_rez_id =$db->lastInsertId();
            $uretlen_kod =$kod;
            $mesaj = "Rezervasyon oluşturuldu ({$gece} gece - " . number_format($toplam_fiyat, 2, ',', '.') . " TL). Onaylamak için doğrulama kodunu girin.";
            $mesaj_tur = "info";
        }
    }
}

$varsayilan_ad =$_SESSION['kullanici_ad'] ?? '';
$varsayilan_email =$_SESSION['kullanici_email'] ?? '';
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($otel['ad']) ?> - OtelRez</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">OtelRez</a>
        <div class="d-flex gap-2">
            <a href="rezervasyonlarim.php" class="btn btn-outline-light btn-sm">Rezervasyonlarım</a>
            <?php if (isset($_SESSION['kullanici_id']) \vert{}\vert{} isset($_SESSION['admin_id'])): ?>
                <a href="logout.php" class="btn btn-warning btn-sm">Çıkış</a>
            <?php else: ?>
                <a href="login.php" class="btn btn-light btn-sm">Giriş Yap</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<div class="container mb-5">
    <a href="index.php" class="btn btn-link text-decoration-none px-0 mb-2">← Otellere Dön</a>

    <div class="card shadow-sm border-0 mb-4 overflow-hidden">
        <div class="row g-0">
            <div class="col-md-5">
                <img src="<?= htmlspecialchars($otel['gorsel_url'] ?: 'https://picsum.photos/600/400') ?>"
                     class="img-fluid h-100 w-100 object-fit-cover" alt="<?= htmlspecialchars($otel['ad']) ?>">
            </div>
            <div class="col-md-7">
                <div class="card-body p-4">
                    <span class="badge bg-primary mb-2"><?= htmlspecialchars($otel['sehir']) ?></span>
                    <h2 class="fw-bold mb-1"><?= htmlspecialchars($otel['ad']) ?></h2>
                    <div class="text-warning mb-3"><?= str_repeat('★', (int)$otel['yildiz']) ?></div>
                    <p class="text-muted mb-0"><?= nl2br(htmlspecialchars($otel['aciklama'])) ?></p>
                </div>
            </div>
        </div>
    </div>

    <?php if ($mesaj !== ''): ?>
        <div class="alert alert-<?= $mesaj_tur ?>">
            <?= htmlspecialchars($mesaj) ?>
            <?php if ($uretlen_kod !== null): ?>
                <div class="mt-2">
                    <strong>Demo Doğrulama Kodu (OTP):</strong>
                    <span class="badge bg-dark fs-6"><?= htmlspecialchars($uretlen_kod) ?></span>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if ($bekleyen_rez_id !== null): ?>
        <div class="card shadow-sm border-primary mb-4">
            <div class="card-body">
                <h5 class="card-title">Rezervasyon Doğrulama</h5>
                <form method="POST" class="row g-2 align-items-end">
                    <input type="hidden" name="rez_id" value="<?= (int)$bekleyen_rez_id ?>">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">6 Haneli Kod</label>
                        <input type="text" name="dogrulama_kodu" class="form-control" maxlength="6" placeholder="123456" required>
                    </div>
                    <div class="col-md-3">
                        <button type="submit" name="otp_dogrula" class="btn btn-success w-100">Onayla</button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-7">
            <h4 class="fw-bold mb-3">Odalar</h4>
            <div class="d-flex flex-column gap-3">
                <?php foreach ($odalar as$oda): ?>
                    <div class="card shadow-sm border-0">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div>
                                <h5 class="mb-1"><?= htmlspecialchars($oda['oda_tipi']) ?></h5>
                                <small class="text-muted">Kapasite: <?= (int)$oda['kapasite'] ?> kişi</small>
                            </div>
                            <div class="text-end">
                                <div class="fw-bold fs-5 text-primary"><?= number_format($oda['fiyat'], 0, ',', '.') ?> TL</div>
                                <small class="text-muted">/ gece</small>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <h4 class="fw-bold mb-3">Rezervasyon Yap</h4>
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Oda Seçimi</label>
                            <select name="oda_id" class="form-select" required>
                                <option value="">Oda seçin...</option>
                                <?php foreach ($odalar as$oda): ?>
                                    <option value="<?= (int)$oda['id'] ?>">
                                        <?= htmlspecialchars($oda['oda_tipi']) ?> (<?= number_format($oda['fiyat'], 0, ',', '.') ?> TL/gece)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Ad Soyad</label>
                            <input type="text" name="musteri_ad" class="form-control" value="<?= htmlspecialchars($varsayilan_ad) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">E-posta</label>
                            <input type="email" name="musteri_email" class="form-control" value="<?= htmlspecialchars($varsayilan_email) ?>" required>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Giriş Tarihi</label>
                                <input type="date" name="giris_tarihi" class="form-control" min="<?= date('Y-m-d') ?>" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Çıkış Tarihi</label>
                                <input type="date" name="cikis_tarihi" class="form-control" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" required>
                            </div>
                        </div>
                        <button type="submit" name="rezervasyon_yap" class="btn btn-dark w-100">Rezervasyon Oluştur</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>