<?php
// PHP kodlarını sayfanın en üstüne almak her zaman en sağlıklı yöntemdir.
require "dbcon.php";

if (!$conn) {
    die("Bağlantı hatası: " . mysqli_connect_error());
}

$status = "";
$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Verileri al
    $user_input = filter_input(INPUT_POST, 'username', FILTER_SANITIZE_SPECIAL_CHARS);
    $email      = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $password   = $_POST['password'] ?? '';
    $role       = "kullanici";

    // Boş alan ve format kontrollerini SweetAlert için değişkenlere atama
    if (empty($user_input) || empty($email) || empty($password)) {
        $status = "error";
        $message = "Lütfen tüm alanları doldurun.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $status = "error";
        $message = "Geçersiz email formatı.";
    } else {
        // Parolayı hashle
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        // SQL Injection'a karşı Prepared Statement kullanıyoruz
        $stmt = $conn->prepare("INSERT INTO kullanicilar (kullanici_adi, email, sifre, rol) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $user_input, $email, $hashedPassword, $role);

        if ($stmt->execute()) {
            $status = "success";
            $message = "Başarıyla kayıt olundu! Giriş sayfasına yönlendiriliyorsunuz.";
        } else {
            $status = "error";
            $message = "Hata oluştu: " . $stmt->error;
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kayıt Ol | Playlister</title>
    <link rel="stylesheet" href="registerstil.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    

</head>
<body>
    <?php if ($status === "success"): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: 'success',
                    title: 'Başarılı!',
                    text: '<?php echo $message; ?>',
                    confirmButtonColor: '#025b02', /* Caz yeşili */
                    background: '#cec0a4',
                    color: '#1c1a17',
                    heightAuto: false /* Sayfa kaymasını önleyen kod */
                }).then(function() {
                    window.location.href = 'kullanicigiris.php';
                });
            });
        </script>
    <?php elseif ($status === "error"): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Kayıt Başarısız!',
                    text: '<?php echo $message; ?>',
                    confirmButtonColor: '#740101', /* Mat kırmızı */
                    background: '#cec0a4',
                    color: '#1c1a17',
                    heightAuto: false /* Sayfa kaymasını önleyen kod */
                });
            });
        </script>
    <?php endif; ?>

    <div class="kapsayici">
        

        <div class="sag-taraf">
            <div class="kayit-kutusu">
                <h2>Kayıt Ol</h2>
                <form action="" method="POST">
                    <div class="form-grup">
                        <input type="text" name="username" placeholder="Kullanıcı Adı" required>
                    </div>
                    <div class="form-grup">
                        <input type="email" name="email" placeholder="Email Adresi" required>
                    </div>
                    <div class="form-grup">
                        <input type="password" name="password" placeholder="Şifre" required>
                    </div>
                    <button type="submit" class="btn-kayit">Kayıt Ol</button>
                </form>

                <div class="alt-linkler">
                    <p>Hesabınız var mı? <a href="kullanicigiris.php">Giriş Yapın.</a></p>
                </div>
            </div>
        </div>

    </div>

</body>
</html>