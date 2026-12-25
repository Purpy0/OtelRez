# OtelRez – Otel Rezervasyon Sistemi

PHP 8 (PDO), MySQL (InnoDB) ve Bootstrap 5 ile geliştirilmiş web tabanlı otel arama, rezervasyon ve yönetim sistemi.

## Canlı Adres
- http://salimeneskocabas.com.tr/otel-rezervasyon/

## Özellikler
- **Otel Listeleme & Filtreleme (`index.php`):** Yıldız ve fiyata göre filtreleme / sıralama.
- **Oda Detay & Rezervasyon (`otel_detay.php`):** 6 haneli doğrulama kodu (OTP) ile demo onay akışı ve **tarih çakışma kontrolü** (aynı oda aynı tarihlerde iki kez rezerve edilemez).
- **Kayıt & Giriş Sistemi (`register.php`, `login.php`, `logout.php`):** `password_hash()` / `password_verify()` ile şifreli kayıt ve rol tabanlı (`musteri` / `admin`) session yönetimi.
- **Kullanıcı Rezervasyon Takibi (`rezervasyonlarim.php`):** Kullanıcının kendi rezervasyonlarını görüntüleyip **iptal edebilmesi** (giriş yapılmadıysa e-posta ile sorgulama).
- **Yönetici Paneli (`admin.php`):** Doluluk oranı, ciro istatistikleri, rezervasyon iptali, otel ve oda ekleme.

## Kurulum
1. `otel_rezervasyon.sql` dosyasını phpMyAdmin üzerinden MySQL veritabanınıza içe aktarın.
2. `db.example.php` dosyasının adını `db.php` olarak değiştirin ve veritabanı bilgilerinizi girin.
3. Proje klasörünü XAMPP `htdocs` dizinine (veya sunucunuzun `public_html` dizinine) atın.

## Test Admin Bilgileri
- **E-posta:** `admin@otelrez.com`
- **Şifre:** `123456` *(İlk girişte otomatik tanımlanır)*

## Kontrol Listesi
- [x] PHP 8 PDO & MySQL (InnoDB) bağlantısı
- [x] Listeleme, filtreleme ve sıralama
- [x] Rol tabanlı kayıt, giriş ve çıkış (`password_hash` / `password_verify`)
- [x] Tarih çakışma kontrolü ve OTP doğrulama akışı
- [x] Kullanıcı tarafından rezervasyon iptali
- [x] Admin paneli (doluluk, ciro, otel/oda yönetimi, iptal)
- [x] Veritabanı dışa aktarımı (`otel_rezervasyon.sql`)
- [x] Şifrelerin depodan gizlenmesi (`.gitignore` + `db.example.php`)
- [x] Düzenli ve anlamlı commit geçmişi
- [x] Canlı sunucu yayını