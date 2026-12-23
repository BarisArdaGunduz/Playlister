# Playlister

PHP, HTML/CSS ve JavaScript tabanlı bir müzik ve çalma listesi (playlist) yönetim uygulaması.

## Genel Bakış

Projede hem son kullanıcılar hem de yöneticiler için ayrı ekranlar bulunuyor. Veritabanı bağlantısı `dbcon.php` üzerinden sağlanıyor; ayrıca `proje_raporu/Muzikk_veritabanı.pdf` altında bir proje raporu yer alıyor.

## Dizin ve Dosya Yapısı

- `index.php`, `indexstil.css`, `indexjs.js` — Giriş/karşılama ekranı
- `kullanicigiris.php`, `register.php` — Kullanıcı giriş ve kayıt işlemleri
- `admingiris.php`, `adminmain.php`, `adminmainstil.css`, `adminortakstil.css` — Yönetici paneli
- `dashboard.php`, `dashstil.css` — Kullanıcı ana paneli
- `profil.php`, `profilstil.css` — Kullanıcı profili
- `yenipl.php`, `playlistdetay.php` — Çalma listesi oluşturma ve detay görüntüleme
- `sanatcilar.php`, `sanatcidetay.php`, `sanatciekle.php` — Sanatçı yönetimi
- `albumler.php`, `albumekle.php`, `albumsarki.php` — Albüm ve albüm şarkı yönetimi
- `sarki_ekle.php` — Şarkı ekleme
- `kullanicilar.php` — Kullanıcı listeleme/yönetimi
- `dbcon.php`, `areq.php`, `kreq.php` — Veritabanı bağlantısı ve istek dosyaları
- `uploads/` — Yüklenen dosyalar için klasör
- `proje_raporu/Muzikk_veritabanı.pdf` — Proje dokümantasyonu

## Kurulum ve Çalıştırma

1. ZIP arşivini açın ve `Playlister/Playlister/` klasörünü PHP destekleyen bir web sunucusuna (ör. Apache/PHP veya XAMPP/Laragon) taşıyın.
2. `proje_raporu/Muzikk_veritabanı.pdf` içeriğine göre veritabanı tablolarını oluşturun.
3. `dbcon.php` dosyasındaki veritabanı bağlantı bilgilerini kendi ortamınıza göre güncelleyin.
4. Tarayıcıdan `index.php` adresine gidin.

## Notlar

- `uploads/` klasörünün web sunucusu tarafından yazılabilir olduğundan emin olun.
- Proje dosyaları doğrudan kopyalanarak Git deposuna ekleniyorsa hassas bağlantı bilgilerini ortam değişkenlerine taşımanız önerilir.