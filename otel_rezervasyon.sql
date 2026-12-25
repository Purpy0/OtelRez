-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Anamakine: 127.0.0.1
-- Üretim Zamanı: 25 Ara 2026, 01:12:39
-- Sunucu sürümü: 10.4.32-MariaDB
-- PHP Sürümü: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Veritabanı: `otel_rezervasyon`
--

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `kullanicilar`
--

CREATE TABLE `kullanicilar` (
  `id` int(11) NOT NULL,
  `ad_soyad` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `sifre` varchar(255) NOT NULL,
  `rol` enum('musteri','admin') DEFAULT 'musteri'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `kullanicilar`
--

INSERT INTO `kullanicilar` (`id`, `ad_soyad`, `email`, `sifre`, `rol`) VALUES
(1, 'Sistem Yöneticisi', 'admin@otelrez.com', '$2y$10$p.FodeiSUmxukwP4VQoW2.0vywL0pAqHqesG3E7O0nNEkp8KMGjBK', 'admin');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `odalar`
--

CREATE TABLE `odalar` (
  `id` int(11) NOT NULL,
  `otel_id` int(11) NOT NULL,
  `oda_tipi` varchar(50) NOT NULL,
  `kapasite` tinyint(4) NOT NULL,
  `fiyat` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `odalar`
--

INSERT INTO `odalar` (`id`, `otel_id`, `oda_tipi`, `kapasite`, `fiyat`) VALUES
(1, 1, 'Deluxe Oda', 2, 3500.00),
(2, 1, 'Kral Dairesi', 4, 6000.00),
(3, 2, 'Standart Oda 101', 2, 3200.00),
(4, 2, 'Standart Oda 102', 2, 3200.00),
(5, 2, 'Deluxe Oda 201', 2, 3800.00),
(6, 2, 'Deluxe Oda 202', 3, 4100.00),
(7, 2, 'Panoramik Süit 301', 2, 4500.00),
(8, 3, 'Ekonomik Oda', 2, 1500.00),
(9, 3, 'Aile Odası', 4, 2200.00),
(10, 4, 'Deniz Manzaralı Oda', 2, 4000.00),
(11, 4, 'Villa Süit', 4, 7500.00);

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `oteller`
--

CREATE TABLE `oteller` (
  `id` int(11) NOT NULL,
  `ad` varchar(100) NOT NULL,
  `sehir` varchar(50) NOT NULL,
  `yildiz` tinyint(4) NOT NULL,
  `aciklama` text DEFAULT NULL,
  `gorsel_url` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `oteller`
--

INSERT INTO `oteller` (`id`, `ad`, `sehir`, `yildiz`, `aciklama`, `gorsel_url`) VALUES
(1, 'Grand Bursa Palace', 'Bursa', 5, 'Şehir merkezinde spa ve panoramik manzaralı lüks konaklama.', 'https://picsum.photos/seed/bursa1/600/400'),
(2, 'Uludağ Crown Hotel', 'Bursa', 5, 'Dağ manzaralı, termal havuzlu 5 yıldızlı konfor.', 'https://picsum.photos/seed/bursa2/600/400'),
(3, 'Yeşil Şehir Butik', 'Bursa', 3, 'Tarihi dokuya yakın, ekonomik ve sıcak aile oteli.', 'https://picsum.photos/seed/bursa3/600/400'),
(4, 'Ege Sahil Resort', 'İzmir', 5, 'Denize sıfır, her şey dahil tatil köyü.', 'https://picsum.photos/seed/izmir1/600/400');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `rezervasyonlar`
--

CREATE TABLE `rezervasyonlar` (
  `id` int(11) NOT NULL,
  `oda_id` int(11) NOT NULL,
  `musteri_ad` varchar(100) NOT NULL,
  `musteri_email` varchar(100) NOT NULL,
  `giris_tarihi` date NOT NULL,
  `cikis_tarihi` date NOT NULL,
  `toplam_fiyat` decimal(10,2) NOT NULL,
  `durum` enum('beklemede','onayli','iptal') DEFAULT 'beklemede',
  `dogrulama_kodu` varchar(6) DEFAULT NULL,
  `olusturma_tarihi` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `rezervasyonlar`
--

INSERT INTO `rezervasyonlar` (`id`, `oda_id`, `musteri_ad`, `musteri_email`, `giris_tarihi`, `cikis_tarihi`, `toplam_fiyat`, `durum`, `dogrulama_kodu`, `olusturma_tarihi`) VALUES
(1, 1, 'Ahmet Yılmaz', 'ahmet@test.com', '2026-12-01', '2026-12-05', 14000.00, 'onayli', NULL, '2026-11-24 23:16:49'),
(2, 2, 'Ayşe Demir', 'ayse@test.com', '2026-12-01', '2026-12-05', 24000.00, 'iptal', NULL, '2026-11-24 23:16:49'),
(3, 3, 'Mehmet Kaya', 'mehmet@test.com', '2026-12-01', '2026-12-05', 12800.00, 'onayli', NULL, '2026-11-24 23:16:49'),
(4, 4, 'Zeynep Çelik', 'zeynep@test.com', '2026-12-01', '2026-12-05', 12800.00, 'onayli', NULL, '2026-11-24 23:16:49'),
(5, 5, 'Caner Şahin', 'caner@test.com', '2026-12-01', '2026-12-05', 15200.00, 'onayli', NULL, '2026-11-24 23:16:49'),
(6, 6, 'Elif Arslan', 'elif@test.com', '2026-12-01', '2026-12-05', 16400.00, 'onayli', NULL, '2026-11-24 23:16:49'),
(7, 7, 'Salim Enes Kocabaş', 'ajdadakda@gmail.com', '2026-12-01', '2026-12-05', 20700.00, 'iptal', NULL, '2026-11-24 23:35:38'),
(8, 10, 'Ahmet Sert', 'ahmetsert@gmail.com', '2026-12-01', '2026-12-05', 16000.00, 'onayli', '350523', '2026-11-24 23:53:49'),
(9, 11, 'Salim Enes Kocabaş', 'salim@gmail.com', '2026-12-01', '2026-12-05', 30000.00, 'iptal', '207713', '2026-11-25 10:41:27'),
(10, 2, 'Salim Enes Kocabaş', 'salim@gmail.com', '2026-12-01', '2026-12-05', 24000.00, 'onayli', '420574', '2026-11-25 10:44:21'),
(11, 8, 'Salim Enes Kocabaş', 'salim@gmail.com', '2026-12-01', '2026-12-05', 6000.00, 'onayli', '090981', '2026-11-25 10:44:44'),
(12, 9, 'Salim Enes Kocabaş', 'salim@gmail.com', '2026-12-01', '2026-12-05', 8800.00, 'onayli', '324078', '2026-11-25 10:45:05');

--
-- Dökümü yapılmış tablolar için indeksler
--

--
-- Tablo için indeksler `kullanicilar`
--
ALTER TABLE `kullanicilar`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Tablo için indeksler `odalar`
--
ALTER TABLE `odalar`
  ADD PRIMARY KEY (`id`),
  ADD KEY `otel_id` (`otel_id`);

--
-- Tablo için indeksler `oteller`
--
ALTER TABLE `oteller`
  ADD PRIMARY KEY (`id`);

--
-- Tablo için indeksler `rezervasyonlar`
--
ALTER TABLE `rezervasyonlar`
  ADD PRIMARY KEY (`id`),
  ADD KEY `oda_id` (`oda_id`);

--
-- Dökümü yapılmış tablolar için AUTO_INCREMENT değeri
--

--
-- Tablo için AUTO_INCREMENT değeri `kullanicilar`
--
ALTER TABLE `kullanicilar`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Tablo için AUTO_INCREMENT değeri `odalar`
--
ALTER TABLE `odalar`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- Tablo için AUTO_INCREMENT değeri `oteller`
--
ALTER TABLE `oteller`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Tablo için AUTO_INCREMENT değeri `rezervasyonlar`
--
ALTER TABLE `rezervasyonlar`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- Dökümü yapılmış tablolar için kısıtlamalar
--

--
-- Tablo kısıtlamaları `odalar`
--
ALTER TABLE `odalar`
  ADD CONSTRAINT `odalar_ibfk_1` FOREIGN KEY (`otel_id`) REFERENCES `oteller` (`id`) ON DELETE CASCADE;

--
-- Tablo kısıtlamaları `rezervasyonlar`
--
ALTER TABLE `rezervasyonlar`
  ADD CONSTRAINT `rezervasyonlar_ibfk_1` FOREIGN KEY (`oda_id`) REFERENCES `odalar` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
