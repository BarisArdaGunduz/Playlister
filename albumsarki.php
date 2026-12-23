<?php
// Oturumu başlatıyoruz
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Hata gösterimi
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Gerekli bağlantılar
require "dbcon.php";

// Kullanıcı oturum kontrolü (kreq.php yerine manuel kontrol)
if(!isset($_SESSION['user_id'])) {
    header("Location: kullanicigiris.php");
    exit();
}

$aktif_kullanici_id = $_SESSION['user_id']; 
$status = "";
$message = "";

// 1. KULLANICI BİLGİLERİNİ ÇEK (Navbar İçin)

$kullanici_sql = "SELECT kullanici_adi, profil_fotografi FROM kullanicilar WHERE kullanici_id = $aktif_kullanici_id";
$kullanici_result = mysqli_query($conn, $kullanici_sql);
$kullanici_bilgi = mysqli_fetch_assoc($kullanici_result);

$aktif_kullanici_adi = htmlspecialchars($kullanici_bilgi['kullanici_adi']);
$profil_foto = !empty($kullanici_bilgi['profil_fotografi']) ? $kullanici_bilgi['profil_fotografi'] : 'default_avatar.png'; 
$profil_foto_yolu = "uploads/profil/" . htmlspecialchars($profil_foto);

// 2. PLAYLİST'E EKLEME İŞLEMİ

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['playliste_ekle'])) {
    $secilen_sarki_id = (int)$_POST['sarki_id'];
    $secilen_playlist_id = (int)$_POST['playlist_id'];

    if ($secilen_playlist_id > 0) {
        // IGNORE kullandığımız için aynı şarkı aynı listeye 2. kez eklenirse hata vermez, sadece atlar.
        $sql_ekle = "INSERT IGNORE INTO playlist_sarki (playlist_id, sarki_id) VALUES (?, ?)";
        $stmt = $conn->prepare($sql_ekle);
        if ($stmt) {
            $stmt->bind_param("ii", $secilen_playlist_id, $secilen_sarki_id);
            if ($stmt->execute()) {
                // Ekleme başarılı mı yoksa zaten var mıydı kontrolü
                if($stmt->affected_rows > 0) {
                    $status = "success";
                    $message = "Şarkı başarıyla çalma listene eklendi!";
                } else {
                    $status = "info"; // Zaten ekliyse uyarı ver
                    $message = "Bu şarkı seçtiğin listede zaten mevcut.";
                }
            } else {
                $status = "error";
                $message = "Eklenirken bir hata oluştu.";
            }
            $stmt->close();
        }
    } else {
        $status = "error";
        $message = "Lütfen geçerli bir çalma listesi seçin.";
    }
}

// 3. URL'DEN ALBÜM ID ALMA VE BİLGİLERİ ÇEKME
$album_id = isset($_GET['album_id']) ? (int)$_GET['album_id'] : 0;

if ($album_id === 0) {
    die("<h2 style='text-align:center; color:#740101; margin-top:50px; font-family:sans-serif;'>Geçersiz albüm! Lütfen geri dönün.</h2>");
}

$album_adi = "Bilinmeyen Albüm";
$album_sanatci_id = 0;
$album_sanatci_adi = "Bilinmeyen Sanatçı";
$album_cikis_yili = "";
$kapak_yolu = "assets/plak.jpg";

// Albüm bilgilerini ve kapak fotoğrafını çekiyoruz
$sql_album = "
    SELECT a.album_adi, a.cikis_yili, a.kapak_fotografi, a.sanatci_id, snt.sanatci_adi 
    FROM albumler a
    LEFT JOIN sanatcilar snt ON a.sanatci_id = snt.sanatci_id
    WHERE a.album_id = $album_id
";
$result_album = mysqli_query($conn, $sql_album);

if ($row_album = mysqli_fetch_assoc($result_album)) {
    $album_adi = htmlspecialchars($row_album['album_adi']);
    $album_cikis_yili = htmlspecialchars($row_album['cikis_yili']);
    $album_sanatci_id = (int)$row_album['sanatci_id'];
    $album_sanatci_adi = !empty($row_album['sanatci_adi']) ? htmlspecialchars($row_album['sanatci_adi']) : "Bilinmeyen Sanatçı";
    if(!empty($row_album['kapak_fotografi'])){
        $kapak_yolu =  htmlspecialchars($row_album['kapak_fotografi']);
    }
} else {
    // Albüm veritabanında yoksa
    header("Location: dashboard.php");
    exit();
}

// --- 4. ŞARKILARI ÇEKME ---
$sql_sarkilar = "SELECT sarki_id, sarki_adi, sure_saniye, sarki_yolu FROM sarkilar WHERE album_id = $album_id ORDER BY sarki_id ASC";
$result_sarkilar = mysqli_query($conn, $sql_sarkilar);

// --- 5. KULLANICININ PLAYLİSTLERİNİ ÇEKME ---
$kullanici_playlistleri = "";
$sql_pl = "SELECT playlist_id, playlist_adi FROM playlistler WHERE kullanici_id = $aktif_kullanici_id ORDER BY olusturulma_tarihi DESC";
$result_pl = mysqli_query($conn, $sql_pl);

if (mysqli_num_rows($result_pl) > 0) {
    while ($pl = mysqli_fetch_assoc($result_pl)) {
        $kullanici_playlistleri .= "<option value='" . $pl['playlist_id'] . "'>" . htmlspecialchars($pl['playlist_adi']) . "</option>";
    }
} else {
    $kullanici_playlistleri = "<option value='' disabled>Hiç Playlistiniz Yok</option>";
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $album_adi; ?> | Playlister</title>
    <link rel="stylesheet" href="albumsarkistil.css">
     <link rel="stylesheet" href="kullaniciortakstil.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

</head>
<body>

    <?php if ($status === "success"): ?>
        <script> document.addEventListener('DOMContentLoaded', function() { Swal.fire({ icon: 'success', title: 'Eklendi!', text: '<?php echo $message; ?>', confirmButtonColor: '#1db954', background: '#181818', color: '#ffffff', timer: 2000, showConfirmButton: false }); }); </script>
    <?php elseif ($status === "info"): ?>
        <script> document.addEventListener('DOMContentLoaded', function() { Swal.fire({ icon: 'info', title: 'Zaten Var!', text: '<?php echo $message; ?>', confirmButtonColor: '#1db954', background: '#181818', color: '#ffffff' }); }); </script>
    <?php elseif ($status === "error"): ?>
        <script> document.addEventListener('DOMContentLoaded', function() { Swal.fire({ icon: 'error', title: 'Hata!', text: '<?php echo $message; ?>', confirmButtonColor: '#1db954', background: '#181818', color: '#ffffff' }); }); </script>
    <?php endif; ?>

    <nav class="navbar">
        <a href="dashboard.php" class="logo-isim">Play<span>lister</span></a>
        
        <div class="sag-menu">
            <a href="dashboard.php" class="btn-geri">← Albümlere Dön</a>
            
            <a href="profil.php" class="kullanici-profil">
                <span class="kullanici-adi"><?php echo $aktif_kullanici_adi; ?></span>
                <img src="<?php echo $profil_foto_yolu; ?>" alt="Profil" class="profil-foto">
            </a>
        </div>
    </nav>

    <div class="sayfa-icerik">

        <div class="album-baslik-alani">
            <img src="<?php echo $kapak_yolu; ?>" alt="Kapak" class="album-kapak-buyuk">
            
            <div class="album-bilgi-metni">
                <span class="tur-etiket">Albüm</span>
                <h1 class="album-isim"><?php echo $album_adi; ?></h1>
                
                <div class="album-ek-bilgi">
                    <?php if($album_sanatci_id > 0): ?>
                        <a href="sanatcidetay.php?sanatci_id=<?php echo $album_sanatci_id; ?>" class="album-sanatci-link"> <?php echo $album_sanatci_adi; ?></a>
                    <?php else: ?>
                        <span style="color: var(--caz-yesili);">🎤 <?php echo $album_sanatci_adi; ?></span>
                    <?php endif; ?>
                    
                    <span style="color: var(--vintage-krem);">•</span>
                    <span class="album-yil"><?php echo $album_cikis_yili; ?></span>
                </div>
            </div>
        </div>

        <h3 class="sarkilar-baslik">Albümdeki Şarkılar</h3>
        
        <?php if (mysqli_num_rows($result_sarkilar) > 0): ?>
        <div class="sarki-tablo-baslik">
            <div>#</div>
            <div></div> <div>Şarkı Adı</div>
            <div>Süre</div>
            <div style="text-align: right;">Listeye Ekle</div>
        </div>
        <?php endif; ?>

        <div>
            <?php 
            if (mysqli_num_rows($result_sarkilar) > 0) {
                $sira_no = 1;
                while ($sarki = mysqli_fetch_assoc($result_sarkilar)) {
                    $dakika = floor($sarki['sure_saniye'] / 60);
                    $saniye = $sarki['sure_saniye'] % 60;
                    $formatli_sure = $dakika . ":" . str_pad($saniye, 2, "0", STR_PAD_LEFT);
                    $ses_yolu = htmlspecialchars($sarki['sarki_yolu']);

                    echo "<div class='sarki-satiri'>";
                    
                    echo "<div class='sarki-no'>{$sira_no}</div>";
                    
                    // Oynat Tuşu ve Audio Nesnesi
                    if (!empty($ses_yolu)) {
                        echo "<div>";
                        echo "<audio id='audio_{$sarki['sarki_id']}' src='{$ses_yolu}' preload='none'></audio>";
                        echo "<button type='button' class='btn-oynat' id='btn_{$sarki['sarki_id']}' onclick='sarkiOynatDurdur(\"{$sarki['sarki_id']}\")' title='Oynat/Durdur'>▶</button>";
                        echo "</div>";
                    } else {
                        echo "<div><span class='hata-mesaji'>Yok</span></div>";
                    }
                    
                    echo "<div class='sarki-adi'>" . htmlspecialchars($sarki['sarki_adi']) . "</div>";
                    echo "<div class='sarki-sure'>⏱ {$formatli_sure}</div>";
                    
                    // Ekleme Formu
                    echo "<div>";
                    echo "<form method='POST' action='' class='ekleme-formu'>";
                    echo "<input type='hidden' name='sarki_id' value='{$sarki['sarki_id']}'>";
                    echo "<select name='playlist_id' class='playlist-secim' required>";
                    echo "<option value=''>Liste Seç...</option>";
                    echo $kullanici_playlistleri;
                    echo "</select>";
                    echo "<button type='submit' name='playliste_ekle' class='btn-ekle'>Ekle</button>";
                    echo "</form>";
                    echo "</div>";

                    echo "</div>";
                    $sira_no++;
                }
            } else {
                echo "<div class='bos-durum'>Sanatçı bu albüme henüz hiç şarkı eklememiş.</div>";
            }
            ?>
        </div>

    </div>

    <script>
        let aktifSes = null;
        let aktifButon = null;

        function sarkiOynatDurdur(sarkiId) {
            let audioNesnesi = document.getElementById('audio_' + sarkiId);
            let butonNesnesi = document.getElementById('btn_' + sarkiId);

            // Aynı butona basıldıysa
            if (audioNesnesi === aktifSes) {
                if (audioNesnesi.paused) {
                    audioNesnesi.play();
                    butonNesnesi.innerHTML = '⏸'; // Pause ikonu
                } else {
                    audioNesnesi.pause();
                    butonNesnesi.innerHTML = '▶'; // Play ikonu
                }
                return;
            }

            // Eğer başka bir şarkı çalıyorsa onu durdur ve ikonunu sıfırla
            if (aktifSes) {
                aktifSes.pause();
                aktifSes.currentTime = 0; 
                if (aktifButon) aktifButon.innerHTML = '▶';
            }

            // Yeni şarkıyı oynat
            audioNesnesi.play();
            butonNesnesi.innerHTML = '⏸';
            
            aktifSes = audioNesnesi;
            aktifButon = butonNesnesi;

            // Şarkı bitince ikonu sıfırla
            audioNesnesi.onended = function() {
                butonNesnesi.innerHTML = '▶';
                aktifSes = null;
                aktifButon = null;
            };
        }
    </script>

</body>
</html>