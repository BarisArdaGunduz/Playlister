<?php
// Oturum başlatma
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require "dbcon.php";

// Oturum kontrolü
if(!isset($_SESSION['user_id'])) {
    header("Location: kullanicigiris.php");
    exit();
}
$user_id = $_SESSION['user_id'];
$status = ""; 
$message = "";

// PROFIL GÜNCELLEME İŞLEMİ (FORM GÖNDERİLDİYSE)

if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['profil_guncelle'])) {
    $yeni_ad = trim($_POST['kullanici_adi']);
    
    // 1. Kullanıcı Adını Güncelle (Eğer boş bırakılmadıysa)
    if(!empty($yeni_ad)) {
        $stmt = $conn->prepare("UPDATE kullanicilar SET kullanici_adi = ? WHERE kullanici_id = ?");
        $stmt->bind_param("si", $yeni_ad, $user_id);
        $stmt->execute();
        $_SESSION['username'] = $yeni_ad; // Session'ı da güncelleyelim
    }

    // 2. Profil Fotoğrafını Yükle ve Güncelle
    if(isset($_FILES['profil_foto']) && $_FILES['profil_foto']['error'] == 0) {
        $izin_verilen_uzantilar = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $dosya_uzantisi = strtolower(pathinfo($_FILES['profil_foto']['name'], PATHINFO_EXTENSION));
        
        if(in_array($dosya_uzantisi, $izin_verilen_uzantilar)) {
            // Benzersiz bir dosya adı oluştur
            $yeni_foto_adi = "profil_" . $user_id . "_" . time() . "." . $dosya_uzantisi;
            $hedef_klasor = "uploads/profil/";
            
            // Klasör yoksa oluştur
            if(!is_dir($hedef_klasor)) {
                mkdir($hedef_klasor, 0777, true);
            }

            // Dosyayı klasöre taşı
            if(move_uploaded_file($_FILES['profil_foto']['tmp_name'], $hedef_klasor . $yeni_foto_adi)) {
                // Veritabanını güncelle
                $stmt = $conn->prepare("UPDATE kullanicilar SET profil_fotografi = ? WHERE kullanici_id = ?");
                $stmt->bind_param("si", $yeni_foto_adi, $user_id);
                $stmt->execute();
            } else {
                $status = "error";
                $message = "Fotoğraf yüklenirken bir sorun oluştu.";
            }
        } else {
            $status = "error";
            $message = "Lütfen sadece JPG, PNG, GIF veya WEBP formatında görsel yükleyin.";
        }
    }

    if($status !== "error") {
        $status = "success";
        $message = "Profiliniz başarıyla güncellendi!";
    }
}

// KULLANICI BİLGİLERİNİ ÇEKME

$stmt = $conn->prepare("SELECT kullanici_adi, profil_fotografi FROM kullanicilar WHERE kullanici_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_data = $stmt->get_result()->fetch_assoc();

$aktif_kullanici_adi = htmlspecialchars($user_data['kullanici_adi']);
$profil_foto = !empty($user_data['profil_fotografi']) ? $user_data['profil_fotografi'] : 'default_avatar.png'; 
$profil_foto_yolu = "uploads/profil/" . htmlspecialchars($profil_foto);


// HERKESE AÇIK ÇALMA LİSTELERİNİ ÇEKME
$pl_sql = "SELECT playlist_id, playlist_adi, kapak_fotografi FROM playlistler 
           WHERE kullanici_id = $user_id AND gizlilik_durumu = 'acik' 
           ORDER BY olusturulma_tarihi DESC";
$pl_result = mysqli_query($conn, $pl_sql);
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title><?php echo $aktif_kullanici_adi; ?> | Profil</title>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="profilstil.css">
     <link rel="stylesheet" href="kullaniciortakstil.css">
</head>
<body>

    <?php if ($status === "success"): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({ icon: 'success', title: 'Başarılı!', text: '<?php echo $message; ?>', confirmButtonColor: '#025b02', background: '#cec0a4', color: '#1c1a17', heightAuto: false });
            });
        </script>
    <?php elseif ($status === "error"): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({ icon: 'error', title: 'Hata!', text: '<?php echo $message; ?>', confirmButtonColor: '#740101', background: '#cec0a4', color: '#1c1a17', heightAuto: false });
            });
        </script>
    <?php endif; ?>

    <nav class="navbar">
        <a href="dashboard.php" class="logo-isim">Play<span>lister</span></a>
        <a href="dashboard.php" style="color: var(--vintage-krem); text-decoration:none;">← Kontrol Paneline Dön</a>
    </nav>

    <div class="sayfa-icerik">
        
        <div class="profil-ust-kisim">
            <div class="profil-bilgi">
                <img src="<?php echo $profil_foto_yolu; ?>" alt="Profil Fotoğrafı" class="profil-buyuk-foto">
                <h1 class="profil-ad"><?php echo $aktif_kullanici_adi; ?></h1>
            </div>
            
            <button class="duzenle-btn" id="duzenleBtn">
                ✎ Profili Düzenle
            </button>
        </div>

        <h2>Herkese Açık Çalma Listeleri</h2>
        <div class="album-container">
            <?php if (mysqli_num_rows($pl_result) > 0): ?>
                <?php while ($pl = mysqli_fetch_assoc($pl_result)): ?>
                    <?php 
                        $pl_kapak = !empty($pl['kapak_fotografi']) ? $pl['kapak_fotografi'] : 'default.png';
                        $pl_foto_yolu = "uploads/" . htmlspecialchars($pl_kapak); 
                    ?>
                    <a href="playlistdetay.php?playlist_id=<?php echo $pl['playlist_id']; ?>" class="album-kart">
                        <img src="<?php echo $pl_foto_yolu; ?>" alt="<?php echo htmlspecialchars($pl['playlist_adi']); ?>">
                        <div class="album-isim"><?php echo htmlspecialchars($pl['playlist_adi']); ?></div>
                    </a>
                <?php endwhile; ?>
            <?php else: ?>
                <p style="color: var(--vintage-krem); opacity: 0.6; font-style: italic;">Herkese açık bir çalma listeniz bulunmuyor.</p>
            <?php endif; ?>
        </div>

    </div>

    <div id="duzenleModal" class="modal-arkaplan">
        <div class="modal-kutu">
            <span class="kapat-btn" id="modalKapat">&times;</span>
            <h2 style="margin-top:0; border-bottom: none; color: var(--caz-yesili);">Profili Düzenle</h2>
            
            <form action="" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="profil_guncelle" value="1">

                <div class="form-grup">
                    <label>Yeni Kullanıcı Adı (İsteğe Bağlı)</label>
                    <input type="text" name="kullanici_adi" placeholder="Mevcut: <?php echo $aktif_kullanici_adi; ?>">
                </div>

                <div class="form-grup">
                    <label>Yeni Profil Fotoğrafı (İsteğe Bağlı)</label>
                    <input type="file" name="profil_foto" accept="image/*">
                </div>

                <button type="submit" class="btn-kaydet">Değişiklikleri Kaydet</button>
            </form>
        </div>
    </div>

    <script>
        const modal = document.getElementById("duzenleModal");
        const btn = document.getElementById("duzenleBtn");
        const span = document.getElementById("modalKapat");

        btn.onclick = function() { modal.style.display = "flex"; }
        span.onclick = function() { modal.style.display = "none"; }
        window.onclick = function(event) {
            if (event.target == modal) { modal.style.display = "none"; }
        }
    </script>

</body>
</html>