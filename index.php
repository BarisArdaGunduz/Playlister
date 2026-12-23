<?php
require "dbcon.php";
$sql = "SELECT COUNT(*) AS toplam_sanatci_sayisi FROM sanatcilar";

// 2. Sorguyu Çalıştır
$result = mysqli_query($conn, $sql);

// 3. Veriyi Al ve Ekrana Yazdır
if ($result) {
    $row = mysqli_fetch_assoc($result);
    $toplamSanatci = $row['toplam_sanatci_sayisi'];
}
$sql ="SELECT COUNT(*) AS toplam_sarki_sayisi FROM sarkilar";
$result=mysqli_query($conn,$sql);


if ($result) {
    $row = mysqli_fetch_assoc($result);
    $toplamSarki = $row['toplam_sarki_sayisi'];
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Playlister</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="indexstil.css"> </head>
<body>

    <nav class="navbar">
        <div class="logo">
            <i class="fa-solid fa-music"></i> 
            <span class="site-adi">Playlister</span>
        </div>
        <div class="nav-linkler">
            <a href="kullanicigiris.php" class="btn-nav btn-giris">Giriş Yap</a>
            <a href="register.php" class="btn-nav btn-kayit">Kayıt Ol</a>
        </div>
    </nav>

    <header class="hero-bolumu">
        <h1 id="daktilo-baslik"></h1>
        <p>Playlist oluşturarak organize bir dinleme deneyimine hazırlanın. Kendi müzik zevkinizi özgürce ifade edin.</p>
    </header>

    <section class="ozellikler-bolumu">
        
        <div class="kart gizli">
            <div class="kart-resim playlist-resmi"></div>
            <div class="kart-icerik">
                <i class="fa-solid fa-list-ul kart-ikon"></i>
                <h3>Kendi Playlistini Oluştur</h3>
                <p>En sevdiğiniz şarkıları bir araya getirin. Ruh halinize, anılarınıza veya aktivitelerinize özel çalma listeleri hazırlayarak müzik deneyiminizi kişiselleştirin.</p>
            </div>
        </div>

        <div class="kart gizli">
            <div class="kart-resim sanatci-resmi"></div>
            <div class="kart-icerik">
                <i class="fa-solid fa-microphone-lines kart-ikon"></i>
                <h3>Sanatçıları Keşfet</h3>
                <p>Dünyanın dört bir yanından sanatçıların profillerini inceleyin. Yeni çıkan albümleri, popüler parçaları ve gizli kalmış yetenekleri ilk siz keşfedin.</p>
            </div>
        </div>

        <div class="kart gizli">
            <div class="kart-resim cihazlar-resmi"></div>
            <div class="kart-icerik">
                <i class="fa-solid fa-headphones kart-ikon"></i>
                <h3>Sınırsız Dinleme Deneyimi</h3>
                <p>İster telefonda, ister bilgisayarda, isterseniz tablette. Müziğiniz her an her yerde, en yüksek ses kalitesiyle kesintisiz sizinle.</p>
            </div>
        </div>
    </section> <section class="istatistikler gizli">
   <div class="istatistik-kutu">
            <h2><?php echo "$toplamSarki";?></h2>
            <p>Şarkı</p>
        </div>
        <div class="istatistik-kutu">
            <h2><?php echo"$toplamSanatci"; ?></h2>
            <p>Aktif Sanatçı</p>
        </div>
        <div class="istatistik-kutu">
            <h2>%100</h2>
            <p>Sınırsız Müzik</p>
        </div>
    </section>

    <footer class="site-altbilgi">
        <p>&copy; 2026 Barış Arda Gündüz. Tüm hakları saklıdır.</p>
    </footer>
    </section>
    
    <script src="indexjs.js"></script>
    
</body>
</html>