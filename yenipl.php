<?php
// Oturumu başlatıyoruz (Sayfanın en başında)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Tüm hataları ekranda göstermeyi açar (Geliştirme aşamasında)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// dbcon.php dosyasını dahil ediyoruz
require 'dbcon.php';

// Güvenlik: Giriş yapmamışsa giriş sayfasına at
if (!isset($_SESSION['user_id']) && !isset($_SESSION['aktif_kullanici_id'])) {
    header("Location: kullanicigiris.php");
    exit();
}

// Oturum değişkenini güvenli hale getiriyoruz (user_id veya aktif_kullanici_id ikisini de destekler)
$kullanici_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : $_SESSION['aktif_kullanici_id'];


// KULLANICI BİLGİLERİNİ ÇEK (Navbar İçin)

$kullanici_sql = "SELECT kullanici_adi, profil_fotografi FROM kullanicilar WHERE kullanici_id = $kullanici_id";
$kullanici_result = mysqli_query($conn, $kullanici_sql);
$kullanici_bilgi = mysqli_fetch_assoc($kullanici_result);

$aktif_kullanici_adi = $kullanici_bilgi ? htmlspecialchars($kullanici_bilgi['kullanici_adi']) : 'Barış Arda Gündüz';
$profil_foto = $kullanici_bilgi && !empty($kullanici_bilgi['profil_fotografi']) ? $kullanici_bilgi['profil_fotografi'] : 'default_avatar.png'; 
$profil_foto_yolu = "uploads/profil/" . $profil_foto;


$status = "";
$message = "";

// POST İŞLEMİ (PLAYLIST KAYDETME)

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Formdan gelen verileri alıyoruz
    $playlist_adi = trim($_POST['playlist_adi']);
    $gizlilik_durumu = strtolower(trim($_POST['gizlilik_durumu']));
    $kapak_fotografi = "default.png"; // Varsayılan resim

    // --- DOSYA YÜKLEME İŞLEMİ ---
    if (isset($_FILES['kapak_fotografi']) && $_FILES['kapak_fotografi']['error'] === UPLOAD_ERR_OK) {
        
        // Fotoğrafların yükleneceği klasör
        $hedef_klasor = "uploads/";
        
        if (!is_dir($hedef_klasor)) {
            mkdir($hedef_klasor, 0777, true);
        }
     
        $dosya_adi = $_FILES['kapak_fotografi']['name'];
        $gecici_yol = $_FILES['kapak_fotografi']['tmp_name'];
        
        $uzanti = strtolower(pathinfo($dosya_adi, PATHINFO_EXTENSION));
        $izin_verilen_uzantilar = array("jpg", "jpeg", "png", "gif", "webp");

        if (in_array($uzanti, $izin_verilen_uzantilar)) {
            // Çakışmayı önlemek için benzersiz bir isim üretiyoruz
            $yeni_dosya_adi = uniqid('cover_') . '.' . $uzanti;
            $hedef_dosya = $hedef_klasor . $yeni_dosya_adi;

            if (move_uploaded_file($gecici_yol, $hedef_dosya)) {
                $kapak_fotografi = $yeni_dosya_adi; 
            } else {
                $status = "error";
                $message = "Dosya klasöre taşınırken bir hata oluştu.";
            }
        } else {
            $status = "error";
            $message = "Lütfen sadece JPG, PNG, GIF veya WEBP formatında resim yükleyin.";
        }
    }

    // Eğer temel bilgiler boş değilse ve hata oluşmadıysa kaydet
    if (!empty($playlist_adi) && !empty($gizlilik_durumu) && $status !== "error") {
        
        $sql = "INSERT INTO playlistler (playlist_adi, kullanici_id, kapak_fotografi, gizlilik_durumu) VALUES (?, ?, ?, ?)";
        
        if ($stmt = mysqli_prepare($conn, $sql)) {
            
            mysqli_stmt_bind_param($stmt, "siss", $playlist_adi, $kullanici_id, $kapak_fotografi, $gizlilik_durumu);
            
            if (mysqli_stmt_execute($stmt)) {
                $status = "success";
                $message = "Çalma listeniz başarıyla oluşturuldu!";
            } else {
                $status = "error";
                $message = "Veritabanı hatası: " . mysqli_error($conn);
            }
            mysqli_stmt_close($stmt);
        }
    } elseif (empty($message) && $status !== "error") {
        $status = "error";
        $message = "Lütfen çalma listesi adını boş bırakmayın.";
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Yeni Çalma Listesi Oluştur | Playlister</title>
    <link rel="stylesheet" href="yeniplstil.css">
     <link rel="stylesheet" href="kullaniciortakstil.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>

    <?php if ($status === "success"): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: 'success', title: 'Başarılı!', text: '<?php echo $message; ?>',
                    confirmButtonColor: '#025b02', background: '#cec0a4', color: '#1c1a17'
                }).then((result) => {
                    window.location.href = 'dashboard.php';
                });
            });
        </script>
    <?php elseif ($status === "error"): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({ icon: 'error', title: 'Hata!', text: '<?php echo $message; ?>', confirmButtonColor: '#740101', background: '#cec0a4', color: '#1c1a17' });
            });
        </script>
    <?php endif; ?>

    <nav class="navbar">
        <a href="dashboard.php" class="logo-isim">Play<span>lister</span></a>
        
        <div class="sag-menu">
            <a href="dashboard.php" class="btn-geri">← İptal Et ve Dön</a>
            
            <a href="profil.php" class="kullanici-profil">
                <span class="kullanici-adi"><?php echo $aktif_kullanici_adi; ?></span>
                <img src="<?php echo $profil_foto_yolu; ?>" alt="Profil" class="profil-foto">
            </a>
        </div>
    </nav>

    <div class="sayfa-icerik">
        <div class="form-karti">
            <h2>Yeni Çalma Listesi</h2>
            
            <form action="" method="POST" enctype="multipart/form-data">
                
                <div class="input-grubu">
                    <label for="playlist_adi">Çalma Listesi Adı</label>
                    <input type="text" id="playlist_adi" name="playlist_adi" placeholder="Çalma listesi adı girin" required>
                </div>

                <div class="input-grubu">
                    <label for="kapak_fotografi">Kapak Fotoğrafı (İsteğe Bağlı)</label>
                    <input type="file" id="kapak_fotografi" name="kapak_fotografi" accept="image/*">
                </div>

                <div class="input-grubu">
                    <label>Görünürlük Ayarı</label>
                    <div class="radio-alani">
                    <label for="acik" class="radio-label">
                            <input type="radio" id="acik" name="gizlilik_durumu" value="acik" required checked>
                            Herkese Açık
                        </label>

                        <label for="gizli" class="radio-label">
                            <input type="radio" id="gizli" name="gizlilik_durumu" value="gizli" required>
                            Gizli (Sadece Ben)
                        </label>
                    </div>
                </div>

                <button type="submit" class="btn-olustur">Listeyi Oluştur</button>
            </form>
        </div>
    </div>

</body>
</html>
<?php mysqli_close($conn); ?>