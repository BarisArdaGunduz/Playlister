<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require "dbcon.php";
require "kreq.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: kullanicigiris.php");
    exit();
}

$aktif_kullanici_id = (int)$_SESSION['user_id'];
$kullanici_result = mysqli_query($conn, "SELECT kullanici_adi, profil_fotografi FROM kullanicilar WHERE kullanici_id = {$aktif_kullanici_id}");
if (!$kullanici_result) {
    die("Kullanıcı bilgileri alınamadı: " . htmlspecialchars(mysqli_error($conn)));
}
$kullanici_bilgi = mysqli_fetch_assoc($kullanici_result);
if (!$kullanici_bilgi) {
    header("Location: kullanicigiris.php");
    exit();
}

$aktif_kullanici_adi = $kullanici_bilgi['kullanici_adi'];
$profil_foto = !empty($kullanici_bilgi['profil_fotografi']) ? $kullanici_bilgi['profil_fotografi'] : 'default_avatar.png';
$profil_foto_yolu = "uploads/profil/" . $profil_foto;
$search = isset($_GET['q']) ? trim($_GET['q']) : '';
$search_sql = mysqli_real_escape_string($conn, $search);
$secilen_sanatci_id = isset($_GET['sanatci_id']) ? (int)$_GET['sanatci_id'] : 0;

$playlist_sql = "
    SELECT p.playlist_id, p.playlist_adi, p.kapak_fotografi, p.gizlilik_durumu, p.olusturulma_tarihi,
           COUNT(ps.sarki_id) AS sarki_sayisi, COALESCE(SUM(s.sure_saniye), 0) AS toplam_sure
    FROM playlistler p
    LEFT JOIN playlist_sarki ps ON p.playlist_id = ps.playlist_id
    LEFT JOIN sarkilar s ON ps.sarki_id = s.sarki_id
    WHERE p.kullanici_id = {$aktif_kullanici_id}
    GROUP BY p.playlist_id, p.playlist_adi, p.kapak_fotografi, p.gizlilik_durumu, p.olusturulma_tarihi
    ORDER BY p.olusturulma_tarihi DESC
";
$playlist_result = mysqli_query($conn, $playlist_sql);
if (!$playlist_result) {
    die("Çalma listeleri alınamadı: " . htmlspecialchars(mysqli_error($conn)));
}

$album_sartlari = array();
if ($secilen_sanatci_id > 0) {
    $album_sartlari[] = "a.sanatci_id = {$secilen_sanatci_id}";
}
if ($search !== '') {
    $album_sartlari[] = "(a.album_adi LIKE '%{$search_sql}%'
                          OR s.sanatci_adi LIKE '%{$search_sql}%'
                          OR EXISTS (
                              SELECT 1 FROM sarkilar sr
                              WHERE sr.album_id = a.album_id
                                AND sr.sarki_adi LIKE '%{$search_sql}%'
                          ))";
}
$album_where = count($album_sartlari) ? "WHERE " . implode(" AND ", $album_sartlari) : "";
$album_sql = "
    SELECT a.album_id, a.album_adi, a.cikis_yili, a.kapak_fotografi, s.sanatci_adi
    FROM albumler a
    LEFT JOIN sanatcilar s ON a.sanatci_id = s.sanatci_id
    {$album_where}
    ORDER BY a.cikis_yili DESC, a.album_id DESC
    LIMIT 10
";
$album_result = mysqli_query($conn, $album_sql);
if (!$album_result) {
    die("Albümler alınamadı: " . htmlspecialchars(mysqli_error($conn)));
}

$sanatcilar_result = mysqli_query($conn, "SELECT sanatci_id, sanatci_adi FROM sanatcilar ORDER BY sanatci_adi ASC");
if (!$sanatcilar_result) {
    die("Sanatçılar alınamadı: " . htmlspecialchars(mysqli_error($conn)));
}

$oynatici_sql = "
    SELECT s.sarki_adi, s.sarki_yolu, p.playlist_adi, p.kapak_fotografi, sn.sanatci_adi
    FROM sarkilar s
    INNER JOIN playlist_sarki ps ON s.sarki_id = ps.sarki_id
    INNER JOIN playlistler p ON ps.playlist_id = p.playlist_id
    LEFT JOIN albumler a ON s.album_id = a.album_id
    LEFT JOIN sanatcilar sn ON a.sanatci_id = sn.sanatci_id
    WHERE p.kullanici_id = {$aktif_kullanici_id} AND s.sarki_yolu <> ''
    ORDER BY p.olusturulma_tarihi DESC, s.sarki_id DESC
    LIMIT 1
";
$oynatici_result = mysqli_query($conn, $oynatici_sql);
if (!$oynatici_result) {
    die("Oynatıcı içeriği alınamadı: " . htmlspecialchars(mysqli_error($conn)));
}
$oynatici_sarki = mysqli_fetch_assoc($oynatici_result);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ana Sayfa | Playlister</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="dashstil.css">
</head>
<body>
    <aside class="yan-menu">
        <a href="dashboard.php" class="marka"><i class="fa-solid fa-wave-square"></i><span>Playlister</span></a>
        <nav class="menu-linkler">
            <a class="menu-link aktif" href="dashboard.php"><i class="fa-solid fa-house"></i>Ana Sayfa</a>
            <a class="menu-link" href="#playlistler"><i class="fa-solid fa-list-ul"></i>Çalma Listelerim</a>
            <a class="menu-link" href="yenipl.php"><i class="fa-regular fa-circle-plus"></i>Yeni Playlist <i class="fa-solid fa-plus menu-arti"></i></a>
            <a class="menu-link" href="#albumler"><i class="fa-solid fa-compact-disc"></i>Albümler</a>
            <a class="menu-link" href="#albumler"><i class="fa-solid fa-microphone-lines"></i>Sanatçılar</a>
            <a class="menu-link" href="profil.php"><i class="fa-regular fa-user"></i>Profilim</a>
        </nav>
        <a class="premium-link" href="profil.php"><i class="fa-solid fa-sparkles"></i> Profilini Düzenle</a>
    </aside>

    <header class="ust-cubuk">
        <form class="arama" method="get" action="dashboard.php">
            <?php if ($secilen_sanatci_id > 0): ?><input type="hidden" name="sanatci_id" value="<?php echo $secilen_sanatci_id; ?>"><?php endif; ?>
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="search" name="q" value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Şarkı, sanatçı veya albüm ara...">
        </form>
        <div class="ust-sag">
            <a href="profil.php" class="profil-link">
                <img src="<?php echo htmlspecialchars($profil_foto_yolu, ENT_QUOTES, 'UTF-8'); ?>" alt="" class="profil-foto">
                <span><?php echo htmlspecialchars($aktif_kullanici_adi, ENT_QUOTES, 'UTF-8'); ?></span><i class="fa-solid fa-circle"></i>
            </a>
            <a class="ikon-link" href="profil.php" aria-label="Profil ayarları"><i class="fa-solid fa-gear"></i></a>
        </div>
    </header>

    <main class="ana-icerik">
        <section class="karsilama">
            <h1>Tekrar hoş geldin, <?php echo htmlspecialchars($aktif_kullanici_adi, ENT_QUOTES, 'UTF-8'); ?>! <span aria-hidden="true">👋</span></h1>
            <p>Müzik keşfetmeye devam et. Sana özel albümler ve çalma listelerin burada.</p>
        </section>

        <section class="album-bolumu" id="albumler">
            <div class="bolum-basligi">
                <div><h2>Öne Çıkan Albümler &amp; Keşifler</h2><p>Yeni müziklere göz at</p></div>
                <form method="get" action="dashboard.php" class="filtre-formu">
                    <?php if ($search !== ''): ?><input type="hidden" name="q" value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>"><?php endif; ?>
                    <select name="sanatci_id" aria-label="Sanatçıya göre filtrele" onchange="this.form.submit()">
                        <option value="0">Tüm Sanatçılar</option>
                        <?php while ($sanatci = mysqli_fetch_assoc($sanatcilar_result)): ?>
                            <option value="<?php echo (int)$sanatci['sanatci_id']; ?>" <?php echo $secilen_sanatci_id === (int)$sanatci['sanatci_id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($sanatci['sanatci_adi'], ENT_QUOTES, 'UTF-8'); ?></option>
                        <?php endwhile; ?>
                    </select>
                </form>
            </div>
            <div class="album-kartlari">
                <?php if (mysqli_num_rows($album_result) > 0): ?>
                    <?php while ($album = mysqli_fetch_assoc($album_result)): ?>
                        <?php $kapak = !empty($album['kapak_fotografi']) ? $album['kapak_fotografi'] : 'assets/plak.jpg'; ?>
                        <a class="album-kart" href="albumsarki.php?album_id=<?php echo (int)$album['album_id']; ?>">
                            <div class="album-kapak-alani"><img src="<?php echo htmlspecialchars($kapak, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($album['album_adi'], ENT_QUOTES, 'UTF-8'); ?>"><span class="oynat-ikon"><i class="fa-solid fa-play"></i></span></div>
                            <strong><?php echo htmlspecialchars($album['album_adi'], ENT_QUOTES, 'UTF-8'); ?></strong>
                            <span><?php echo htmlspecialchars($album['sanatci_adi'] ?: 'Bilinmeyen sanatçı', ENT_QUOTES, 'UTF-8'); ?></span>
                            <small><?php echo htmlspecialchars($album['cikis_yili'], ENT_QUOTES, 'UTF-8'); ?></small>
                        </a>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="bos-mesaj"><?php echo $search !== '' || $secilen_sanatci_id > 0 ? 'Bu aramayla eşleşen albüm bulunamadı.' : 'Henüz keşfedilecek albüm yok.'; ?></p>
                <?php endif; ?>
            </div>
        </section>

        <section class="playlist-bolumu" id="playlistler">
            <div class="bolum-basligi">
                <div><h2>Çalma Listelerim ve Parçalar</h2><p>Oluşturduğun listelere göz at</p></div>
                <a class="yeni-playlist" href="yenipl.php"><i class="fa-solid fa-plus"></i> Yeni Playlist</a>
            </div>
            <div class="playlist-tablo-kapsayici">
                <table class="playlist-tablosu">
                    <thead><tr><th>Kapak</th><th>Çalma Listesi İsmi</th><th>Parça Sayısı</th><th>Son Güncelleme</th><th>Süre</th><th>İşlem</th></tr></thead>
                    <tbody>
                    <?php if (mysqli_num_rows($playlist_result) > 0): ?>
                        <?php while ($playlist = mysqli_fetch_assoc($playlist_result)): ?>
                            <?php
                            $playlist_kapak = !empty($playlist['kapak_fotografi']) ? $playlist['kapak_fotografi'] : 'assets/plak.jpg';
                            $toplam_saniye = (int)$playlist['toplam_sure'];
                            $sure_yazi = floor($toplam_saniye / 3600) > 0
                                ? floor($toplam_saniye / 3600) . ' sa ' . floor(($toplam_saniye % 3600) / 60) . ' dk'
                                : floor($toplam_saniye / 60) . ' dk';
                            $guncelleme = !empty($playlist['olusturulma_tarihi']) ? date('d.m.Y', strtotime($playlist['olusturulma_tarihi'])) : '—';
                            ?>
                            <tr>
                                <td><img class="playlist-kapak" src="<?php echo htmlspecialchars($playlist_kapak, ENT_QUOTES, 'UTF-8'); ?>" alt=""></td>
                                <td><a class="playlist-adi" href="playlistdetay.php?playlist_id=<?php echo (int)$playlist['playlist_id']; ?>"><?php echo htmlspecialchars($playlist['playlist_adi'], ENT_QUOTES, 'UTF-8'); ?></a></td>
                                <td><?php echo (int)$playlist['sarki_sayisi']; ?> şarkı</td>
                                <td><?php echo htmlspecialchars($guncelleme, ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo $sure_yazi; ?></td>
                                <td><a class="dinle-buton" href="playlistdetay.php?playlist_id=<?php echo (int)$playlist['playlist_id']; ?>"><i class="fa-solid fa-play"></i> Dinle</a></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td class="tablo-bos" colspan="6">Henüz çalma listen yok. İlk listeni oluşturmak için <a href="yenipl.php">buraya tıkla</a>.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <footer class="muzik-cubugu">
        <?php if ($oynatici_sarki): ?>
            <audio id="audioPlayer" preload="none" src="<?php echo htmlspecialchars($oynatici_sarki['sarki_yolu'], ENT_QUOTES, 'UTF-8'); ?>"></audio>
            <div class="calan-parca">
                <img src="<?php echo htmlspecialchars(!empty($oynatici_sarki['kapak_fotografi']) ? $oynatici_sarki['kapak_fotografi'] : 'assets/plak.jpg', ENT_QUOTES, 'UTF-8'); ?>" alt="">
                <div><strong><?php echo htmlspecialchars($oynatici_sarki['sarki_adi'], ENT_QUOTES, 'UTF-8'); ?></strong><span><?php echo htmlspecialchars($oynatici_sarki['sanatci_adi'] ?: $oynatici_sarki['playlist_adi'], ENT_QUOTES, 'UTF-8'); ?></span></div>
                <i class="fa-solid fa-heart"></i>
            </div>
            <div class="oynatici-kontrolleri">
                <div class="kontrol-butonlari"><button type="button" class="oynat-dugmesi" id="playToggle" aria-label="Oynat"><i class="fa-solid fa-play"></i></button></div>
                <div class="ilerleme-alani"><span id="currentTime">0:00</span><input id="seekBar" type="range" min="0" max="100" value="0" aria-label="Şarkı ilerlemesi"><span id="duration">0:00</span></div>
            </div>
            <div class="ses-alani"><i class="fa-solid fa-volume-high"></i><input id="volumeBar" type="range" min="0" max="1" step="0.01" value="0.75" aria-label="Ses seviyesi"></div>
        <?php else: ?>
            <div class="calan-parca bos-player"><div class="player-placeholder"><i class="fa-solid fa-music"></i></div><div><strong>Henüz çalınan parça yok</strong><span>Playlistlerine şarkı ekleyerek dinlemeye başlayabilirsin.</span></div></div>
            <div class="oynatici-kontrolleri"><div class="kontrol-butonlari"><button class="oynat-dugmesi" type="button" disabled aria-label="Oynat"><i class="fa-solid fa-play"></i></button></div></div>
        <?php endif; ?>
    </footer>
    <?php if ($oynatici_sarki): ?>
    <script>
        const audio = document.getElementById('audioPlayer');
        const playToggle = document.getElementById('playToggle');
        const seekBar = document.getElementById('seekBar');
        const currentTime = document.getElementById('currentTime');
        const duration = document.getElementById('duration');
        const volumeBar = document.getElementById('volumeBar');
        const formatTime = (seconds) => {
            if (!Number.isFinite(seconds)) return '0:00';
            return Math.floor(seconds / 60) + ':' + String(Math.floor(seconds % 60)).padStart(2, '0');
        };
        playToggle.addEventListener('click', () => {
            if (audio.paused) {
                audio.play().catch(() => {
                    playToggle.innerHTML = '<i class="fa-solid fa-play"></i>';
                });
            } else {
                audio.pause();
            }
        });
        audio.addEventListener('play', () => { playToggle.innerHTML = '<i class="fa-solid fa-pause"></i>'; });
        audio.addEventListener('pause', () => { playToggle.innerHTML = '<i class="fa-solid fa-play"></i>'; });
        audio.addEventListener('loadedmetadata', () => {
            duration.textContent = formatTime(audio.duration);
            seekBar.max = audio.duration;
        });
        audio.addEventListener('timeupdate', () => {
            currentTime.textContent = formatTime(audio.currentTime);
            seekBar.value = audio.currentTime;
        });
        seekBar.addEventListener('input', () => { audio.currentTime = seekBar.value; });
        volumeBar.addEventListener('input', () => { audio.volume = volumeBar.value; });
        audio.volume = volumeBar.value;
    </script>
    <?php endif; ?>
</body>
</html>
