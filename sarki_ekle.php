<?php
// Oturumu başlat ve yetki kontrolü yap
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'admin') {
    header("Location: kullanicigiris.php");
    exit();
}

// Çıkış Yapma Mantığı
if (isset($_POST['cikis1'])) {
    $_SESSION = array();
    session_destroy(); 
    header("Location: admingiris.php"); 
    exit();
}

$admin_adi = isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : 'Barış Arda Gündüz';

// Hata gösterimini açalım
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Veritabanı bağlantısını dahil et
require "dbcon.php";
if (!$conn) {
    die("Bağlantı hatası: " . mysqli_connect_error());
}

$status = "";
$message = "";

// 1. ADIM: Albüm ID'sini güvenli bir şekilde alalım
$album_id = 0;
if (isset($_GET['album_id'])) {
    $album_id = (int)$_GET['album_id'];
} elseif (isset($_POST['album_id'])) {
    $album_id = (int)$_POST['album_id'];
}

if ($album_id === 0) {
    die("<h2 style='text-align:center; color:#C62828; margin-top:50px; font-family:sans-serif;'>Hata: Herhangi bir albüm seçilmedi! Lütfen albümler sayfasına dönün.</h2>");
}

// FORM İŞLEMLERİ (ŞARKI EKLEME VE SİLME)

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // --- ŞARKI SİLME İŞLEMİ ---
    if (isset($_POST['islem']) && $_POST['islem'] == 'sarki_sil') {
        $silinecek_sarki_id = (int)$_POST['sarki_id'];
        
        // Önce şarkının dosya yolunu bulup sunucudan fiziksel olarak silelim
        $yol_sorgu = mysqli_query($conn, "SELECT sarki_yolu FROM sarkilar WHERE sarki_id = $silinecek_sarki_id");
        if($yol_bilgi = mysqli_fetch_assoc($yol_sorgu)) {
            if(file_exists($yol_bilgi['sarki_yolu'])) {
                unlink($yol_bilgi['sarki_yolu']); // Dosyayı sil
            }
        }

        // Veritabanından sil
        $sil_sql = "DELETE FROM sarkilar WHERE sarki_id = ?";
        if ($stmt_sil = mysqli_prepare($conn, $sil_sql)) {
            mysqli_stmt_bind_param($stmt_sil, "i", $silinecek_sarki_id);
            if (mysqli_stmt_execute($stmt_sil)) {
                $status = "success";
                $message = "Şarkı albümden başarıyla silindi.";
            } else {
                $status = "error";
                $message = "Şarkı silinirken bir hata oluştu.";
            }
            mysqli_stmt_close($stmt_sil);
        }
    }
    
    // --- ŞARKI EKLEME İŞLEMİ ---
    elseif (isset($_POST['sarki_adi']) && isset($_POST['sure_saniye']) && isset($_FILES['sarki_dosyasi'])) {
        $sarki_adi = trim($_POST['sarki_adi']);
        $sure_saniye = (int)$_POST['sure_saniye'];

        if (!empty($sarki_adi) && $sure_saniye > 0) {
            $dosya_adi = $_FILES['sarki_dosyasi']['name'];
            $dosya_gecici_yol = $_FILES['sarki_dosyasi']['tmp_name'];
            $dosya_hata = $_FILES['sarki_dosyasi']['error'];
            
            $yukleme_klasoru = "uploads/sarkilar/";
            if (!is_dir($yukleme_klasoru)) { mkdir($yukleme_klasoru, 0755, true); }

            $izin_verilen_uzantilar = ['mp3', 'mpeg'];
            $dosya_uzantisi = strtolower(pathinfo($dosya_adi, PATHINFO_EXTENSION));
            
            if ($dosya_hata === UPLOAD_ERR_OK && in_array($dosya_uzantisi, $izin_verilen_uzantilar)) {
                $yeni_dosya_adi = uniqid("sarki_", true) . "." . $dosya_uzantisi;
                $hedef_yol = $yukleme_klasoru . $yeni_dosya_adi;

                if (move_uploaded_file($dosya_gecici_yol, $hedef_yol)) {
                    $sql = "INSERT INTO sarkilar (album_id, sarki_adi, sure_saniye, sarki_yolu) VALUES (?, ?, ?, ?)";
                    if ($stmt = mysqli_prepare($conn, $sql)) {
                        mysqli_stmt_bind_param($stmt, "isis", $album_id, $sarki_adi, $sure_saniye, $hedef_yol);
                        if (mysqli_stmt_execute($stmt)) {
                            $status = "success";
                            $message = "Şarkı başarıyla eklendi!";
                        } else {
                            $status = "error";
                            $message = "Veritabanı hatası: " . mysqli_error($conn);
                            unlink($hedef_yol); 
                        }
                        mysqli_stmt_close($stmt);
                    }
                } else {
                    $status = "error";
                    $message = "Dosya sunucuya yüklenemedi. Klasör izinlerini kontrol edin.";
                }
            } else {
                $status = "error";
                $message = "Lütfen geçerli bir MP3 veya MPEG dosyası seçin.";
            }
        } else {
            $status = "error";
            $message = "Lütfen geçerli bir şarkı adı girin ve sürenin hesaplanmasını bekleyin.";
        }
    }
}




// 1. Albüm Bilgilerini Çek
// 1. Albüm ve Sanatçı Bilgilerini Çek (JOIN kullanarak sanatçı adını da alıyoruz)
$album_sorgu = mysqli_query($conn, "
    SELECT a.album_adi, a.cikis_yili, a.kapak_fotografi, s.sanatci_adi 
    FROM albumler a 
    LEFT JOIN sanatcilar s ON a.sanatci_id = s.sanatci_id 
    WHERE a.album_id = $album_id
");
$album_bilgi = mysqli_fetch_assoc($album_sorgu);

$secilen_album_adi = $album_bilgi ? htmlspecialchars($album_bilgi['album_adi']) : "Bilinmeyen Albüm";
$secilen_album_yili = $album_bilgi ? htmlspecialchars($album_bilgi['cikis_yili']) : "";
// YENİ EKLENDİ: Sanatçı Adı
$secilen_sanatci_adi = ($album_bilgi && !empty($album_bilgi['sanatci_adi'])) ? htmlspecialchars($album_bilgi['sanatci_adi']) : "Bilinmeyen Sanatçı";
// Kapak fotoğrafı kontrolü (yoksa varsayılan resim koyar)
if($album_bilgi && !empty($album_bilgi['kapak_fotografi'])) {
    $kapak_yolu =htmlspecialchars($album_bilgi['kapak_fotografi']);
} else {
    $kapak_yolu = "uploads/default.png";
}

// 2. Bu Albüme Ait Şarkıları Çek
$sarkilar_sorgu = mysqli_query($conn, "SELECT sarki_id, sarki_adi, sure_saniye FROM sarkilar WHERE album_id = $album_id ORDER BY sarki_id ASC");

?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $secilen_album_adi; ?> - Şarkı Yönetimi | Yönetici Paneli</title>
    <link rel="stylesheet" href="sarkieklestil.css">    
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
            <a href="albumler.php" class="btn-geri">← Albümlere Dön</a>
            <form action="" method="post" style="margin:0;">
                <button type="submit" name="cikis1" class="cikis-btn">Çıkış Yap</button>
            </form>
        </div>
    </nav>

    <div class="sayfa-icerik">
        
        <div class="onizleme-karti">
            
            <div class="onizleme-ust">
                <img src="<?php echo $kapak_yolu; ?>" alt="Albüm Kapak" class="onizleme-kapak">
                <div class="onizleme-bilgi">
                <h2><?php echo $secilen_album_adi; ?></h2>   
               <h4>Sanatçı: <?php echo $secilen_sanatci_adi; ?></h4>
                    <p>Çıkış Yılı: <?php echo $secilen_album_yili; ?></p>
                </div>
            </div>

            <div class="sarki-listesi">
                <h3>Kayıtlı Şarkılar</h3>
                
                <?php if(mysqli_num_rows($sarkilar_sorgu) > 0): ?>
                    <?php 
                    $sira = 1;
                    while($s = mysqli_fetch_assoc($sarkilar_sorgu)): 
                        // Süreyi dakika:saniye formatına çevir
                        $dk = floor($s['sure_saniye'] / 60);
                        $sn = str_pad($s['sure_saniye'] % 60, 2, '0', STR_PAD_LEFT);
                    ?>
                        <div class="sarki-satir">
                            <div>
                                <span style="color:#E5A93B; font-weight:bold; margin-right:10px;"><?php echo $sira; ?>.</span>
                                <span class="sarki-isim"><?php echo htmlspecialchars($s['sarki_adi']); ?></span>
                                <span class="sarki-sure">(<?php echo $dk . ':' . $sn; ?>)</span>
                            </div>
                            
                            <form method="POST" id="silForm_<?php echo $s['sarki_id']; ?>" style="margin:0;">
                                <input type="hidden" name="islem" value="sarki_sil">
                                <input type="hidden" name="sarki_id" value="<?php echo $s['sarki_id']; ?>">
                                <input type="hidden" name="album_id" value="<?php echo $album_id; ?>">
                                <button type="button" class="btn-kucuk-sil" onclick="sarkiSil(<?php echo $s['sarki_id']; ?>)">Sil</button>
                            </form>
                        </div>
                    <?php $sira++; endwhile; ?>
                <?php else: ?>
                    <div class="bos-liste">Bu albüme henüz hiç şarkı eklenmemiş. Sağdaki formu kullanarak ilk şarkıyı ekleyebilirsiniz.</div>
                <?php endif; ?>

            </div>

        </div>

        <div class="form-karti">
            <h2 class="form-baslik">Albüme Yeni Bir Parça Ekle</h2>
                    
            <form action="" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="album_id" value="<?php echo htmlspecialchars($album_id); ?>">

                <div class="form-grup">
                    <label for="sarki_adi">Şarkı Adı</label>
                    <input type="text" name="sarki_adi" id="sarki_adi" placeholder="Şarkının adını giriniz..." required>
                </div>

                <div class="form-grup">
                    <label for="sarki_dosyasi">Müzik Dosyası Yükle (MP3 / MPEG)</label>
                    <input type="file" name="sarki_dosyasi" id="sarki_dosyasi" accept=".mp3, .mpeg, audio/mpeg" required>
                </div>

                <div class="form-grup">
                    <label for="sure_saniye">Şarkı Süresi (Saniye)</label>
                    <input type="number" name="sure_saniye" id="sure_saniye" min="1" placeholder="Dosya seçildiğinde hesaplanacak..." readonly required>
                </div>

                <button type="submit" class="btn-kaydet">Şarkıyı Kaydet</button>
            </form>
        </div>

    </div>

    <script>
    // SÜRE HESAPLAMA
    document.getElementById('sarki_dosyasi').addEventListener('change', function(event) {
        const dosya = event.target.files[0];
        const sureInput = document.getElementById('sure_saniye');
        
        if (dosya) {
            const nesneURL = URL.createObjectURL(dosya);
            const ses = new Audio();
            ses.src = nesneURL;
            
            ses.addEventListener('loadedmetadata', function() {
                const sure = Math.round(ses.duration);
                sureInput.value = sure;
                URL.revokeObjectURL(nesneURL);
            });

            ses.addEventListener('error', function() {
                Swal.fire({ icon: 'error', title: 'Hata!', text: 'Ses dosyasının süresi hesaplanamadı.', confirmButtonColor: '#C62828' });
                sureInput.value = '';
                URL.revokeObjectURL(nesneURL);
            });
        } else {
            sureInput.value = '';
        }
    });

    // ŞARKI SİLME ONAYI
    function sarkiSil(sarkiId) {
        Swal.fire({
            title: 'Emin misiniz?',
            text: "Bu şarkı albümden tamamen silinecek!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#C62828',
            cancelButtonColor: '#666666',
            confirmButtonText: 'Evet, Sil!',
            cancelButtonText: 'İptal'
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('silForm_' + sarkiId).submit();
            }
        })
    }
    </script>

</body>
</html>