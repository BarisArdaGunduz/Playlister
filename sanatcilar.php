<?php
// Oturumu başlat
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Hata raporlamayı açıyoruz
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require "dbcon.php";

// Yetki Kontrolü
if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

$admin_adi = isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : 'Barış Arda Gündüz';
$status = "";
$message = "";

// 1. ÇIKIŞ YAPMA

if (isset($_POST['cikis1'])) {
    $_SESSION = array();
    session_destroy(); 
    header("Location: index.php"); 
    exit();
}

// 2. POST İŞLEMLERİ (SİLME VE GÜNCELLEME)

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // --- SANATÇI SİLME ---
    if (isset($_POST['islem']) && $_POST['islem'] == 'sanatci_sil') {
        $silinecek_id = (int)$_POST['sanatci_id'];
        
        $sil_sql = "DELETE FROM sanatcilar WHERE sanatci_id = ?";
        if ($stmt = mysqli_prepare($conn, $sil_sql)) {
            mysqli_stmt_bind_param($stmt, "i", $silinecek_id);
            if (mysqli_stmt_execute($stmt)) {
                $status = "success";
                $message = "Sanatçı başarıyla silindi.";
            } else {
                $status = "error";
                $message = "Sanatçı silinemedi. (Bu sanatçıya ait albümler olabilir, önce onları silmelisiniz).";
            }
            mysqli_stmt_close($stmt);
        }
    }
    
    // --- SANATÇI DÜZENLEME ---
    elseif (isset($_POST['islem']) && $_POST['islem'] == 'sanatci_duzenle') {
        $guncellenecek_id = (int)$_POST['sanatci_id'];
        $yeni_ad = trim($_POST['sanatci_adi']);
        $yeni_biyo = trim($_POST['biyografi']);
        
        if(!empty($yeni_ad)) {
            $foto_sql_ek = ""; // Eğer fotoğraf yüklenmezse boş kalacak
            $param_tipleri = "ss";
            $param_degerleri = [$yeni_ad, $yeni_biyo];
            
        
            if (isset($_FILES['sanatci_fotograf']) && $_FILES['sanatci_fotograf']['error'] === UPLOAD_ERR_OK) {
                $upload_dir = "uploads/";
                if (!is_dir($upload_dir)) { mkdir($upload_dir, 0777, true); }

                $dosya_adi = basename($_FILES["sanatci_fotograf"]["name"]);
                $dosya_uzantisi = strtolower(pathinfo($dosya_adi, PATHINFO_EXTENSION));
                $yeni_dosya_adi = uniqid("sanatci_") . "." . $dosya_uzantisi;
                $hedef_dosya = $upload_dir . $yeni_dosya_adi;

                $izin_verilenler = array("jpg", "jpeg", "png", "gif", "webp");

                if (in_array($dosya_uzantisi, $izin_verilenler)) {
                    if (move_uploaded_file($_FILES["sanatci_fotograf"]["tmp_name"], $hedef_dosya)) {
                        $foto_sql_ek = ", sanatci_yolu = ?"; // Sorguya fotoğraf sütununu da ekle
                        $param_tipleri .= "s";
                        $param_degerleri[] = $hedef_dosya;
                    } else {
                        $status = "error";
                        $message = "Fotoğraf yüklenirken sistemsel bir hata oluştu.";
                    }
                } else {
                    $status = "error";
                    $message = "Sadece JPG, JPEG, PNG, GIF ve WEBP formatında görsel yükleyebilirsiniz.";
                }
            }

            // Eğer fotoğraf yüklemesinde bir hata çıkmadıysa veritabanını güncelle
            if ($status !== "error") {
                $guncelle_sql = "UPDATE sanatcilar SET sanatci_adi = ?, biyografi = ? {$foto_sql_ek} WHERE sanatci_id = ?";
                $param_tipleri .= "i";
                $param_degerleri[] = $guncellenecek_id;
                
                if ($stmt = mysqli_prepare($conn, $guncelle_sql)) {
                    // Dinamik olarak değişkenleri bağlıyoruz (... spread operatörü ile)
                    mysqli_stmt_bind_param($stmt, $param_tipleri, ...$param_degerleri);
                    
                    if (mysqli_stmt_execute($stmt)) {
                        $status = "success";
                        $message = "Sanatçı bilgileri başarıyla güncellendi.";
                    } else {
                        $status = "error";
                        $message = "Güncelleme sırasında bir hata oluştu.";
                    }
                    mysqli_stmt_close($stmt);
                }
            }
        } else {
            $status = "error";
            $message = "Sanatçı adı boş bırakılamaz.";
        }
    }
}

// 3. GET İŞLEMİ (ARAMA YAPMA VE LİSTELEME)

$arama_metni = isset($_GET['arama']) ? trim($_GET['arama']) : '';

if (!empty($arama_metni)) {
    // Arama yapıldıysa LIKE ile filtrele
    $sql = "SELECT sanatci_id, sanatci_adi, biyografi, eklenme_tarihi FROM sanatcilar WHERE sanatci_adi LIKE ? ORDER BY eklenme_tarihi DESC";
    $stmt = $conn->prepare($sql);
    $like_arama = "%" . $arama_metni . "%";
    $stmt->bind_param("s", $like_arama);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    // Arama yoksa hepsini getir
    $sql = "SELECT sanatci_id, sanatci_adi, biyografi, eklenme_tarihi FROM sanatcilar ORDER BY eklenme_tarihi DESC";
    $result = mysqli_query($conn, $sql);
}

?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sanatçılar | Yönetici Paneli</title>
    <link rel="stylesheet" href="sanatcilarstil.css">
    <link rel="stylesheet" href="adminortakstil.css">
     <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>

    <?php if ($status === "success"): ?>
        <script> document.addEventListener('DOMContentLoaded', function() { Swal.fire({ icon: 'success', title: 'Başarılı!', text: '<?php echo $message; ?>', confirmButtonColor: '#E5A93B' }); }); </script>
    <?php elseif ($status === "error"): ?>
        <script> document.addEventListener('DOMContentLoaded', function() { Swal.fire({ icon: 'error', title: 'Hata!', text: '<?php echo $message; ?>', confirmButtonColor: '#C62828' }); }); </script>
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
        
        <div class="ust-kontrol-alani">
            <h1 class="sayfa-baslik">Kayıtlı Sanatçılar</h1>
            
            <form action="" method="GET" class="arama-formu">
                <input type="text" name="arama" class="arama-input" placeholder="Sanatçı adı ara..." value="<?php echo htmlspecialchars($arama_metni); ?>">
                <button type="submit" class="btn-ara"> Ara</button>
                
            </form>

            <a href="sanatciekle.php" class="btn-ekle">+ Yeni Sanatçı</a>
        </div>

        <div class="tablo-kapsayici">
            <table>
                <thead>
                    <tr>
                        <th style="width: 50px;">ID</th>
                        <th style="width: 250px;">Sanatçı Adı</th>
                        <th>Biyografi</th>
                        <th style="width: 150px;">Kayıt Tarihi</th>
                        <th style="width: 180px;">İşlemler</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if (mysqli_num_rows($result) > 0) {
                        while ($row = mysqli_fetch_assoc($result)) {
                            $s_id = htmlspecialchars($row['sanatci_id']);
                            $s_ad = htmlspecialchars($row['sanatci_adi']);
                            $s_biyo_tam = !empty($row['biyografi']) ? htmlspecialchars($row['biyografi']) : "";
                            $s_biyo_kisa = !empty($row['biyografi']) ? htmlspecialchars($row['biyografi']) : "<em>Belirtilmemiş</em>";
                            $tarih = date("d.m.Y H:i", strtotime($row['eklenme_tarihi']));
                            
                            echo "<tr>";
                            echo "<td><strong>#{$s_id}</strong></td>";
                            echo "<td><strong>{$s_ad}</strong></td>";
                            echo "<td class='biyo-metni' title='{$s_biyo_tam}'>{$s_biyo_kisa}</td>";
                            echo "<td><span style='font-size:13px; color:#888;'>{$tarih}</span></td>";
                            
                            // İŞLEM BUTONLARI (Düzenle ve Sil)
                            // Verileri tırnak krizine karşı HTML için %100 güvenli hale getiriyoruz
                            $guvenli_ad = htmlspecialchars($row['sanatci_adi'], ENT_QUOTES);
                            $guvenli_biyo = htmlspecialchars($row['biyografi'], ENT_QUOTES);

                            echo "<td>
                                <div class='aksiyon-alani'>
                                    <button class='btn-duzenle' data-id='{$s_id}' data-ad='{$guvenli_ad}' data-biyo='{$guvenli_biyo}' onclick='modalAc(this)'>✎ Düzenle</button>
                                    
                                    <form id='silForm_{$s_id}' method='POST' action='' style='margin:0;'>
                                        <input type='hidden' name='islem' value='sanatci_sil'>
                                        <input type='hidden' name='sanatci_id' value='{$s_id}'>
                                        <button type='button' class='btn-sil' onclick='sanatciSil({$s_id})'>🗑 Sil</button>
                                    </form>
                                </div>
                            </td>";
                            echo "</tr>";
                        }
                    } else {
                        echo "<tr><td colspan='5' style='text-align:center; padding:30px; color:#888; font-style:italic;'>Aramanıza veya sisteme uygun sanatçı bulunamadı.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>

    </div>

    <div id="duzenleModal" class="modal-arkaplan">
        <div class="modal-kutu">
            <span class="kapat-btn" onclick="modalKapat()">&times;</span>
            <h2 style="margin-top:0; color:var(--classic-text); font-family:'Georgia', serif;">Sanatçıyı Düzenle</h2>
            
            <form action="" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="islem" value="sanatci_duzenle">
                <input type="hidden" name="sanatci_id" id="modal_sanatci_id" value="">
                
                <div class="form-grup">
                    <label>Sanatçı Adı</label>
                    <input type="text" name="sanatci_adi" id="modal_sanatci_adi" required>
                </div>

                <div class="form-grup">
                    <label>Biyografi</label>
                    <textarea name="biyografi" id="modal_biyografi" rows="5" placeholder="Sanatçı hakkında bilgiler..."></textarea>
                </div>
                <div class="form-grup">
                    <label>Sanatçı Fotoğrafı (Değiştirmek istemiyorsanız boş bırakın)</label>
                    <input type="file" name="sanatci_fotograf" accept="image/*" style="font-size: 14px; padding: 5px 0; color: var(--classic-text); cursor: pointer;">
                </div>

                <button type="submit" class="btn-kaydet">Değişiklikleri Kaydet</button>
            </form>
        </div>
    </div>

    <script>
        // Modal İşlemleri
        const modal = document.getElementById('duzenleModal');

      function modalAc(buton) {
            // Verileri butonun 'data-' etiketlerinden güvenli bir şekilde al
            document.getElementById('modal_sanatci_id').value = buton.getAttribute('data-id');
            document.getElementById('modal_sanatci_adi').value = buton.getAttribute('data-ad');
            document.getElementById('modal_biyografi').value = buton.getAttribute('data-biyo');
            modal.style.display = 'flex';
        }

        function modalKapat() {
            modal.style.display = 'none';
        }

        // Modal dışına tıklayınca kapanma
        window.onclick = function(event) {
            if (event.target == modal) { modalKapat(); }
        }

        // SweetAlert ile Silme Onayı
        function sanatciSil(id) {
            Swal.fire({
                title: 'Emin misiniz?',
                text: "Bu sanatçıyı silmek üzeresiniz. İşlem geri alınamaz!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#C62828',
                cancelButtonColor: '#666666',
                confirmButtonText: 'Evet, Sil!',
                cancelButtonText: 'İptal'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('silForm_' + id).submit();
                }
            })
        }
    </script>

</body>
</html>

<?php
if(isset($result) && $result instanceof mysqli_result) {
    mysqli_free_result($result);
}
mysqli_close($conn);
?>