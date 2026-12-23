<?php 
// Oturumu başlat
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$status = "";
$message = "";

// 1. ÇIKIŞ YAPMA MANTIĞI

if (isset($_POST['cikis1'])) {
    $_SESSION = array();
    session_destroy(); 
    header("Location: index.php"); 
    exit();
}

// 2. YETKİ KONTROLÜ (GÜVENLİK)

if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

$admin_adi = isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : 'Barış Arda Gündüz';

// Veritabanı bağlantısı
require "dbcon.php";
if (!$conn) {
    die("Bağlantı hatası: " . mysqli_connect_error());
}

// 3. ALBÜM SİLME İŞLEMİ (YENİ EKLENDİ)

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['islem']) && $_POST['islem'] == 'album_sil') {
    $silinecek_id = (int)$_POST['album_id'];
    
    // Albümü veritabanından sil
    $sil_sql = "DELETE FROM albumler WHERE album_id = ?";
    if ($stmt = mysqli_prepare($conn, $sil_sql)) {
        mysqli_stmt_bind_param($stmt, "i", $silinecek_id);
        if (mysqli_stmt_execute($stmt)) {
            $status = "success";
            $message = "Albüm sistemden başarıyla silindi.";
        } else {
            $status = "error";
            // Eğer albümün içinde şarkılar varsa ve veritabanı kuralları gereği silinemiyorsa bu hata çıkar
            $message = "Albüm silinirken hata oluştu. (İçinde şarkı bulunan albümleri silemiyor olabilirsiniz).";
        }
        mysqli_stmt_close($stmt);
    }
}

?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Albümler | Yönetici Paneli</title>
    <link rel="stylesheet" href="albumlerstil.css"> 
    <link rel="stylesheet" href="adminortakstil.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    
</head>
<body>

    <?php if ($status === "success"): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({ icon: 'success', title: 'Başarılı!', text: '<?php echo $message; ?>', confirmButtonColor: '#E5A93B' });
            });
        </script>
    <?php elseif ($status === "error"): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({ icon: 'error', title: 'Hata!', text: '<?php echo $message; ?>', confirmButtonColor: '#C62828' });
            });
        </script>
    <?php endif; ?>

    <nav class="admin-navbar">
        <div class="nav-sol">
            <a href="adminmain.php" class="logo-isim">YÖNETİCİ<span>PANELİ</span></a>
            <span class="hosgeldin-metni">Hoş geldin, <strong><?php echo $admin_adi; ?></strong></span>
        </div>
        
        <div class="nav-sag">
            <a href="adminmain.php" class="btn-geri">← Geri Dön</a>
            <form action="" method="post" style="margin:0;">
                <button type="submit" name="cikis1" class="cikis-btn">Çıkış Yap</button>
            </form>
        </div>
    </nav>

    <div class="sayfa-icerik">
        
        <div class="ust-baslik-alani">
            <h1 class="sayfa-baslik">Sistemdeki Albümler</h1>
            <a href="albumekle.php" class="btn-ekle">+ Yeni Albüm Ekle</a>
        </div>
        
        <?php 
        $sql = "SELECT album_id, album_adi, cikis_yili, sanatci_id, kapak_fotografi FROM albumler ORDER BY album_id DESC";
        $result = mysqli_query($conn, $sql);

        if (mysqli_num_rows($result) > 0) {
            
            echo "<div class='album-galerisi'>";

            while($row = mysqli_fetch_assoc($result)) {
                
                $album_id = htmlspecialchars($row["album_id"]);
                $album_adi = htmlspecialchars($row["album_adi"]);
                $kapak_yolu = htmlspecialchars($row["kapak_fotografi"]);
                if($kapak_yolu==""){
                    $kapak_yolu = "uploads/default.png";
                }
                $cikis_yili = htmlspecialchars($row["cikis_yili"]);

                echo "<div class='album-kart'>";
                
                // YENİ: Albüm Sil Butonu ve Formu
                echo "<form id='silForm_{$album_id}' method='POST' action='' style='margin:0;'>";
                echo "<input type='hidden' name='islem' value='album_sil'>";
                echo "<input type='hidden' name='album_id' value='{$album_id}'>";
                echo "<button type='button' class='btn-album-sil' onclick='albumSil(event, {$album_id})' title='Albümü Sil'>🗑 Sil</button>";
                echo "</form>";

                // Tıklanabilir alan (Şarkı Ekle'ye gider)
                echo "<a href='sarki_ekle.php?album_id={$album_id}' class='album-link' title='İncele ve Şarkı Ekle'>";
                    echo "<img src='{$kapak_yolu}' alt='{$album_adi} Kapak' class='album-kapak'>";
                    echo "<div class='album-icerik'>";
                        echo "<div class='album-isim'>{$album_adi}</div>";
                        echo "<div class='cikis-yili'>{$cikis_yili}</div>";
                    echo "</div>";
                echo "</a>";

                echo "</div>"; // .album-kart kapanışı
            }
            
            echo "</div>"; 
            
        } else {
            echo "<div class='bos-mesaj'>Sistemde henüz hiç albüm kaydı bulunmuyor. Yukarıdaki butonu kullanarak ilk albümü ekleyebilirsiniz.</div>";
        }

        mysqli_close($conn);
        ?>
    </div>

    <script>
        function albumSil(event, albumId) {
            // Butona tıklandığında alttaki a etiketinin (linkin) çalışmasını engeller
            event.preventDefault(); 
            event.stopPropagation();
            
            Swal.fire({
                title: 'Albüm Silinsin mi?',
                text: "Bu albümü veritabanından tamamen silmek istediğinize emin misiniz?",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#C62828',
                cancelButtonColor: '#666666',
                confirmButtonText: 'Evet, Sil!',
                cancelButtonText: 'İptal'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Onaylanırsa o albüme ait gizli formu submit et (gönder)
                    document.getElementById('silForm_' + albumId).submit();
                }
            })
        }
    </script>

</body>
</html>