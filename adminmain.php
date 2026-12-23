<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require "dbcon.php";

if (isset($_POST['cikis1'])) {
    $_SESSION = array();
    session_destroy();
    header("Location: index.php");
    exit();
}

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: kullanicigiris.php");
    exit();
}

$admin_adi = isset($_SESSION['username']) ? $_SESSION['username'] : 'Yönetici';
$search = isset($_GET['q']) ? trim($_GET['q']) : '';
$search_sql = mysqli_real_escape_string($conn, $search);

$count_result = mysqli_query($conn, "
    SELECT
        (SELECT COUNT(*) FROM sarkilar) AS toplam_sarki,
        (SELECT COUNT(*) FROM albumler) AS toplam_album,
        (SELECT COUNT(*) FROM sanatcilar) AS toplam_sanatci,
        (SELECT COUNT(*) FROM kullanicilar) AS toplam_kullanici
");
if (!$count_result) {
    die("İstatistikler alınamadı: " . htmlspecialchars(mysqli_error($conn)));
}
$counts = mysqli_fetch_assoc($count_result);

$sarki_sql = "
    SELECT s.sarki_id, s.sarki_adi, s.sure_saniye, s.album_id,
           a.album_adi, sn.sanatci_adi
    FROM sarkilar s
    LEFT JOIN albumler a ON s.album_id = a.album_id
    LEFT JOIN sanatcilar sn ON a.sanatci_id = sn.sanatci_id
";
if ($search !== '') {
    $sarki_sql .= " WHERE s.sarki_adi LIKE '%{$search_sql}%'
                    OR a.album_adi LIKE '%{$search_sql}%'
                    OR sn.sanatci_adi LIKE '%{$search_sql}%'";
}
$sarki_sql .= " ORDER BY s.sarki_id DESC LIMIT 8";
$sarki_result = mysqli_query($conn, $sarki_sql);
if (!$sarki_result) {
    die("Şarkılar alınamadı: " . htmlspecialchars(mysqli_error($conn)));
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Yönetim Paneli | Playlister</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="adminmainstil.css">
</head>
<body>
    <header class="ust-cubuk">
        <a href="adminmain.php" class="marka"><span class="marka-ikon"><i class="fa-solid fa-music"></i></span>Playlister <small>ADMIN PANEL</small></a>
        <form class="arama" method="get" action="adminmain.php">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="search" name="q" value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Şarkı, sanatçı veya albüm ara...">
        </form>
        <div class="ust-sag">
            <span class="yonetici-adi"><i class="fa-regular fa-bell"></i><span class="yonetici-avatar"><i class="fa-solid fa-user"></i></span><?php echo htmlspecialchars($admin_adi, ENT_QUOTES, 'UTF-8'); ?></span>
            <form method="post"><button class="cikis-btn" type="submit" name="cikis1" aria-label="Çıkış yap"><i class="fa-solid fa-arrow-right-from-bracket"></i></button></form>
        </div>
    </header>

    <aside class="yan-menu">
        <a class="menu-link secili" href="adminmain.php"><i class="fa-solid fa-table-columns"></i>Dashboard</a>
        <a class="menu-link" href="#sarkilar"><i class="fa-solid fa-music"></i>Şarkılar</a>
        <a class="menu-link" href="albumler.php"><i class="fa-solid fa-compact-disc"></i>Albümler</a>
        <a class="menu-link" href="sanatcilar.php"><i class="fa-solid fa-microphone-lines"></i>Sanatçılar</a>
        <a class="menu-link" href="kullanicilar.php"><i class="fa-solid fa-users"></i>Kullanıcılar</a>
        <a class="menu-link" href="#sistem"><i class="fa-solid fa-database"></i>Veritabanı Durumu</a>
        <a class="menu-link" href="adminmain.php"><i class="fa-solid fa-gear"></i>Ayarlar</a>
    </aside>

    <main class="ana-icerik">
        <div class="sayfa-baslik">
            <div>
                <h1>Yönetim Paneli</h1>
                <p>Müzik veritabanı, şarkı, albüm ve sanatçı yönetimi</p>
            </div>
            <a class="ana-buton" href="albumekle.php"><i class="fa-solid fa-plus"></i> Yeni Albüm Ekle</a>
        </div>

        <section class="istatistik-kartlari" aria-label="Genel istatistikler">
            <article class="istatistik-kart mor">
                <div><span>Toplam Şarkı</span><strong><?php echo number_format((int)$counts['toplam_sarki']); ?></strong><small>kütüphanedeki kayıtlar</small></div>
                <i class="fa-solid fa-music istatistik-ikon"></i>
            </article>
            <article class="istatistik-kart yesil">
                <div><span>Toplam Albüm</span><strong><?php echo number_format((int)$counts['toplam_album']); ?></strong><small>kütüphanedeki albümler</small></div>
                <i class="fa-solid fa-compact-disc istatistik-ikon"></i>
            </article>
            <article class="istatistik-kart sari">
                <div><span>Sanatçılar</span><strong><?php echo number_format((int)$counts['toplam_sanatci']); ?></strong><small>kayıtlı sanatçılar</small></div>
                <i class="fa-solid fa-microphone-lines istatistik-ikon"></i>
            </article>
            <article class="istatistik-kart mavi">
                <div><span>Kayıtlı Kullanıcılar</span><strong><?php echo number_format((int)$counts['toplam_kullanici']); ?></strong><small>toplam hesap</small></div>
                <i class="fa-solid fa-users istatistik-ikon"></i>
            </article>
        </section>

        <nav class="icerik-sekmeleri" aria-label="Yönetim bölümleri">
            <a class="aktif" href="adminmain.php">Dashboard</a>
            <a href="#sarkilar">Şarkılar</a>
            <a href="albumler.php">Albümler</a>
            <a href="sanatcilar.php">Sanatçılar</a>
            <a href="kullanicilar.php">Kullanıcılar</a>
            <a href="#sistem">Veritabanı Durumu</a>
        </nav>

        <div class="icerik-izgarasi">
            <section class="panel sarki-paneli" id="sarkilar">
                <div class="panel-baslik">
                    <h2>Şarkı &amp; İçerik Yönetimi</h2>
                    <div class="hizli-linkler">
                        <a href="albumler.php"><i class="fa-solid fa-music"></i> Şarkı Yönetimi</a>
                        <a href="albumekle.php"><i class="fa-solid fa-plus"></i> Albüm Ekle</a>
                        <a href="sanatciekle.php"><i class="fa-solid fa-plus"></i> Sanatçı Ekle</a>
                    </div>
                </div>
                <div class="tablo-kaydir">
                    <table>
                        <thead>
                            <tr><th>Şarkı</th><th>Sanatçı</th><th>Albüm</th><th>Süre</th><th>Durum</th><th>Aksiyon</th></tr>
                        </thead>
                        <tbody>
                        <?php if (mysqli_num_rows($sarki_result) > 0): ?>
                            <?php while ($sarki = mysqli_fetch_assoc($sarki_result)): ?>
                                <?php
                                $sure = (int)$sarki['sure_saniye'];
                                $formatli_sure = floor($sure / 60) . ':' . str_pad((string)($sure % 60), 2, '0', STR_PAD_LEFT);
                                ?>
                                <tr>
                                    <td class="sarki-adi"><span class="sarki-kapak"><i class="fa-solid fa-music"></i></span><?php echo htmlspecialchars($sarki['sarki_adi'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($sarki['sanatci_adi'] ?: 'Bilinmeyen sanatçı', ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($sarki['album_adi'] ?: 'Albüm yok', ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo $formatli_sure; ?></td>
                                    <td><span class="durum-etiketi">Kayıtlı</span></td>
                                    <td><a class="duzenle-btn" href="<?php echo (int)$sarki['album_id'] > 0 ? 'sarki_ekle.php?album_id=' . (int)$sarki['album_id'] : 'albumler.php'; ?>"><i class="fa-regular fa-pen-to-square"></i> Yönet</a></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td class="bos-satir" colspan="6"><?php echo $search !== '' ? 'Aramanızla eşleşen şarkı bulunamadı.' : 'Henüz şarkı kaydı bulunmuyor.'; ?></td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <div class="panel-alt"><span>Son eklenen şarkılar gösteriliyor</span><a href="albumler.php">Tüm içerikleri yönet <i class="fa-solid fa-arrow-right"></i></a></div>
            </section>

            <aside class="panel sistem-paneli" id="sistem">
                <h2>Veritabanı &amp; Sistem Durumu</h2>
                <div class="sistem-satiri"><span class="sistem-ikon yesil-ikon"><i class="fa-solid fa-wave-square"></i></span><div><strong>Veritabanı</strong><small>Bağlantı etkin</small></div><i class="durum-noktasi"></i></div>
                <div class="sistem-satiri"><span class="sistem-ikon mavi-ikon"><i class="fa-solid fa-database"></i></span><div><strong>MySQL</strong><small>İçerik veritabanı</small></div><i class="durum-noktasi"></i></div>
                <div class="sistem-bilgi"><i class="fa-solid fa-circle-info"></i> İstatistikler veritabanındaki güncel kayıtları gösterir.</div>
            </aside>
        </div>
    </main>
</body>
</html>
