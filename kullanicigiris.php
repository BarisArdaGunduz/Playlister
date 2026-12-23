<?php 
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
// 1. Her şeyden önce oturumu başlatıyoruz
session_start();
require "dbcon.php";

if($_SERVER["REQUEST_METHOD"] == "POST"){
    $inputPassword = $_POST["password"];
    $username = $_POST["username"];

    // 'id', 'sifre' ve 'rol' bilgilerini çekiyoruz
    $stmt = $conn->prepare("SELECT kullanici_id, kullanici_adi, sifre, rol FROM kullanicilar WHERE kullanici_adi = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if($row = $result->fetch_assoc()){
        if(password_verify($inputPassword, $row['sifre'])){
            // 2. Bilgileri session'a kaydediyoruz
            $_SESSION['user_id'] = $row['kullanici_id']; 
            $_SESSION['username'] = $row['kullanici_adi'];
            $_SESSION['role'] = $row['rol']; 
            $_SESSION['logged_in'] = true;

            // 3. HTML çıktısı vermeden yönlendiriyoruz
            header("Location: dashboard.php");
            exit(); // Yönlendirmeden sonra kodun devam etmemesi için şarttır
        } else {
            $error_message = "Hatalı şifre!";
        }
    } else {
        $error_message = "Kullanıcı bulunamadı!";
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giriş Yap | Playlister</title>
    <link rel="stylesheet" href="kullanicistil.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

</head>
<body>
<?php 
    // HATA MESAJI VARSA SWEETALERT İLE GÖSTER
    if(isset($error_message)){
        echo "<script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Giriş Başarısız!',
                    text: '$error_message',
                    confirmButtonColor: '#740101', 
                    background: '#cec0a4', 
                    color: '#1c1a17',
                    heightAuto: false /* Sayfa kaymasını önleyen kod */
                });
            });
        </script>";
    }
    ?>

    <div class="kapsayici">
        
        <div class="sol-taraf">
            <div class="giris-kutusu">
                
                <h2>Giriş Yap</h2>
                <form action="" method="POST">
                    <div class="form-grup">
                        <input type="text" name="username" placeholder="Kullanıcı Adı" required>
                    </div>
                    <div class="form-grup">
                        <input type="password" name="password" placeholder="Şifre" required>
                    </div>
                    <button type="submit" class="btn-giris">Giriş Yap</button>
                </form>

                <div class="alt-linkler">
                    <p>Hesabın yok mu? <a href="register.php">Kayıt Ol!</a></p>
                    <hr class="cizgi">
                    <p style="font-size: 15px; opacity: 0.9;">Admin misin? &nbsp;<a href="admingiris.php" class="admin-link">Giriş Yap</a></p>
                </div>
            </div>
        </div>


    </div>

</body>
</html>