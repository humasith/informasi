<?php
// 1. SET ZONA WAKTU SERVER KE WITA (PAREPARE)
date_default_timezone_set('Asia/Makassar');

// --- ENDPOINT API TERSEMBUNYI UNTUK CEK UPDATE REALTIME ---
if (isset($_GET['cek_update_realtime'])) {
    include 'config.php';
    $q_api = mysqli_query($conn, "SELECT nilai FROM settings WHERE nama_setting='last_update'");
    $d_api = mysqli_fetch_assoc($q_api);
    echo $d_api ? $d_api['nilai'] : '0';
    exit; 
}

include 'config.php';

// Ambil Status Waktu Update Terakhir
$q_upd = mysqli_query($conn, "SELECT nilai FROM settings WHERE nama_setting='last_update'");
$d_upd = mysqli_fetch_assoc($q_upd);
$waktu_update_awal = $d_upd ? $d_upd['nilai'] : '0';

// Ambil Pengaturan Adzan & Musik Latar
$q_set = mysqli_query($conn, "SELECT * FROM settings");
$settings = [];
while($row = mysqli_fetch_assoc($q_set)) { $settings[$row['nama_setting']] = $row['nilai']; }
$is_adzan_active = $settings['auto_adzan'] ?? '1'; 
$is_bgm_active = $settings['bgm_active'] ?? '1'; 

// Ambil Playlist Musik Latar (BGM)
$q_bgm = mysqli_query($conn, "SELECT file_name FROM bgm_playlist ORDER BY id ASC");
$bgm_list = [];
while($r = mysqli_fetch_assoc($q_bgm)) { $bgm_list[] = $r['file_name']; }
$bgm_json = json_encode($bgm_list); 

// Ambil Media
$result_media = mysqli_query($conn, "SELECT * FROM media ORDER BY id DESC");
$media_items = [];
while($row = mysqli_fetch_assoc($result_media)) { $media_items[] = $row; }

// Ambil Semua Running Text
$q_text = mysqli_query($conn, "SELECT text FROM running_text ORDER BY id ASC");
$pengumuman_array = [];
while($row = mysqli_fetch_assoc($q_text)) { $pengumuman_array[] = $row['text']; }
if(empty($pengumuman_array)) {
    $pengumuman_gabung = "Selamat Datang di Institut Teknologi B.J. Habibie (ITH).";
    $durasi_animasi = 25; 
} else {
    $pengumuman_gabung = implode(" &nbsp;&nbsp; <span style='color:var(--ith-orange)'>•</span> &nbsp;&nbsp; ", $pengumuman_array);
    $durasi_animasi = max(120, count($pengumuman_array) * 15); 
}

// Ambil Agenda
$result_agenda = mysqli_query($conn, "SELECT * FROM agenda ORDER BY id DESC LIMIT 15");
$agenda_items = [];
while($row = mysqli_fetch_assoc($result_agenda)) { $agenda_items[] = $row; }

// API Jadwal Sholat (Termasuk Imsyak)
$api_url = "https://api.aladhan.com/v1/timings/" . date('d-m-Y') . "?latitude=-4.0166&longitude=119.6235&method=20";
$json_data = @file_get_contents($api_url);
$data = json_decode($json_data, true);

$jadwal = $data['data']['timings'] ?? ['Imsak'=>'04:30', 'Fajr'=>'04:40', 'Dhuhr'=>'12:10', 'Asr'=>'15:30', 'Maghrib'=>'18:15', 'Isha'=>'19:30'];

$hijri = $data['data']['date']['hijri'] ?? ['day'=>'-', 'month'=>['en'=>'-'], 'year'=>'-'];
$hijri_date = $hijri['day'] . " " . $hijri['month']['en'] . " " . $hijri['year'] . " H";
$masehi_date = date('l, d F Y');
$masehi_date = str_replace(['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'], ['Ahad', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'], $masehi_date);

// 2. SIMPAN WAKTU SERVER SAAT INI UNTUK JAVASCRIPT
$server_time_ms = time() * 1000;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Informasi ITH Parepare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <style>
        :root { --ith-orange: #ea580c; --bg-light: #f8fafc; --text-dark: #0f172a; }
        body { background-color: var(--bg-light); font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; margin: 0; display: flex; flex-direction: column; height: 100vh; overflow: hidden; }
        .main-wrapper { flex: 1; display: flex; height: 78vh; }
        
        /* SIDEBAR */
        .sidebar-info { width: 30%; background: #ffffff; border-right: 1px solid #e2e8f0; display: flex; flex-direction: column; padding: 25px; z-index: 10; box-shadow: 4px 0 20px rgba(0,0,0,0.03); }
        .header-group { display: flex; align-items: center; gap: 15px; margin-bottom: 25px; padding-bottom: 10px; border-bottom: 2px solid #ea580c; }
        .logo-box { width: 100px; height: 100px; flex-shrink: 0; display: flex; align-items: center; justify-content: center; }
        .logo-box img { max-width: 100%; max-height: 100%; object-fit: contain; filter: drop-shadow(0 4px 4px rgba(0,0,0,0.1)); }
        .date-box { display: flex; flex-direction: column; }
        .date-masehi { font-size: 1.8rem; font-weight: 700; color: var(--text-dark); line-height: 1; }
        .date-hijri { font-size: 1.2rem; color: var(--ith-orange); font-weight: 600; margin-top: 3px; line-height: 1; }
        .location-badge { font-size: 1rem; color: #64748b; margin-top: 5px; font-weight: 500; display: flex; align-items: center; gap: 5px; line-height: 1; }

        .clock-section { text-align: center; margin-bottom: 30px; }
        .big-clock { font-size: 4.5rem; font-weight: 800; color: var(--text-dark); line-height: 1; letter-spacing: -2px; }
        .clock-label { font-size: 0.9rem; color: #94a3b8; letter-spacing: 2px; text-transform: uppercase; margin-top: 5px; }

        /* AGENDA */
        .agenda-container { flex: 1; background: #f8fafc; border-radius: 12px; padding: 15px; border: 1px solid #e2e8f0; display: flex; flex-direction: column; overflow: hidden; }
        .agenda-header { font-size: 1.5rem; font-weight: 700; color: var(--ith-orange); margin-bottom: 12px; display: flex; align-items: center; gap: 8px; text-transform: uppercase; z-index: 2; background: #f8fafc; }
        .agenda-scroll-wrapper { flex: 1; position: relative; overflow: hidden; }
        .agenda-scroll-content { position: absolute; width: 100%; animation: scroll-vertical 15s linear infinite; }
        @keyframes scroll-vertical { 0% { top: 100%; transform: translateY(0); } 100% { top: 0; transform: translateY(-100%); } }
        .agenda-item { background: white; padding: 12px; border-radius: 8px; margin-bottom: 10px; border-left: 3px solid var(--ith-orange); box-shadow: 0 2px 4px rgba(0,0,0,0.02); }
        .agenda-title { font-weight: 600; font-size: 1.3rem; color: var(--text-dark); margin-bottom: 4px; }
        .agenda-time { font-size: 1.1rem; color: #64748b; }

        /* MEDIA */
        .media-content { width: 70%; position: relative; background: #000; }
        .carousel-item, .carousel-item img, .carousel-item video { width: 100%; height: 82vh; object-fit: contain; background: #fefefe; }

        /* BAR SHOLAT */
        .prayer-bar { height: 12vh; background: #ffffff; display: flex; padding: 0; border-top: 4px solid var(--ith-orange); }
        .prayer-card { flex: 1; display: flex; flex-direction: column; justify-content: center; align-items: center; border-right: 1px solid #f1f5f9; transition: all 0.3s; }
        .prayer-name { font-size: 1.5rem; color: #64748b; font-weight: 600; text-transform: uppercase; margin-bottom: 5px; }
        .prayer-time { font-size: 2.2rem; font-weight: 800; color: var(--text-dark); }
        .prayer-card.active { background: var(--ith-orange); color: white; border-top: none; }
        .prayer-card.active .prayer-name { color: rgba(255,255,255,0.8); }
        .prayer-card.active .prayer-time { color: white; }

        /* FOOTER RUNNING TEXT */
        .footer-ticker { border-top: 2px solid #fffffe; height: 6vh; background: #ea580c; color: white; display: flex; align-items: center; overflow: hidden; }
        .ticker-text { white-space: nowrap; padding-left: 100%; font-size: 1.5rem; font-weight: 500; animation: ticker <?= $durasi_animasi ?>s linear infinite; }
        @keyframes ticker { 0% { transform: translate(0, 0); } 100% { transform: translate(-100%, 0); } }

        /* OVERLAY ADZAN FULLSCREEN (LOKAL) */
        #azan-overlay { display: none; position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background: #000; z-index: 9999; flex-direction: column; justify-content: center; align-items: center; }
        #local-azan-player { width: 100vw; height: 100vh; object-fit: cover; pointer-events: none; }
        .btn-close-azan { position: absolute; top: 20px; right: 20px; z-index: 10000; opacity: 0.5; transition: 0.3s; }
        .btn-close-azan:hover { opacity: 1; }

        /* START OVERLAY */
        #start-overlay { position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background: var(--ith-orange); z-index: 100000; display: flex; flex-direction: column; justify-content: center; align-items: center; color: white; cursor: pointer; text-align: center; }
    </style>
</head>
<body>

    <div id="start-overlay" onclick="startDisplay()">
        <h1><i class="fas fa-play-circle mb-3"></i><br>KLIK UNTUK MEMULAI DISPLAY</h1>
        <p>Interaksi diperlukan agar suara otomatis bisa diputar.</p>
    </div>

    <div id="azan-overlay">
        <video id="local-azan-player" playsinline><source src="The Adhan.mp4" type="video/mp4"></video>
        <button onclick="tutupAdzan()" class="btn btn-outline-light btn-close-azan"><i class="fas fa-times"></i> Tutup Adzan</button>
    </div>

    <div class="main-wrapper">
        <div class="sidebar-info">
            <div class="header-group">
                <div class="logo-box"><img src="ith.jpg" alt="Logo ITH"></div>
                <div class="date-box">
                    <div class="date-masehi" id="tanggal">Institut Teknologi Bacharuddin Jusuf Habibie</div>
                    <div class="date-hijri"><?= $masehi_date ?></div>
                    <div class="location-badge"><?= $hijri_date ?></div>
                </div>
            </div>

            <div class="clock-section">
                <div class="big-clock" id="jam">00:00</div>
                <div class="clock-label">Waktu Indonesia Tengah</div>
            </div>

            <div class="agenda-container">
                <div class="agenda-header"><i class="fas fa-bullhorn"></i> Informasi Kampus</div>
                <div class="agenda-scroll-wrapper">
                    <div class="agenda-scroll-content">
                        <?php if(empty($agenda_items)): ?>
                            <p class="text-muted small px-2"><em>Belum ada agenda/informasi.</em></p>
                        <?php else: ?>
                            <?php foreach($agenda_items as $agenda): ?>
                            <div class="agenda-item">
                                <div class="agenda-title"><?= htmlspecialchars($agenda['judul']) ?></div>
                                <div class="agenda-time"><i class="far fa-clock"></i> <?= htmlspecialchars($agenda['waktu_tempat']) ?></div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="media-content">
            <div id="mediaCarousel" class="carousel slide carousel-fade" data-bs-ride="carousel">
                <div class="carousel-inner">
                    <?php if(empty($media_items)): ?>
                        <div class="carousel-item active">
                            <div class="d-flex justify-content-center align-items-center h-100 bg-secondary text-white">
                                <h3>Belum ada media.</h3>
                            </div>
                        </div>
                    <?php else: ?>
                        <?php foreach($media_items as $index => $item): ?>
                            
                            <?php if($item['file_type'] == 'image'): ?>
                                <div class="carousel-item <?= $index === 0 ? 'active' : '' ?>" data-bs-interval="10000">
                                    <img src="uploads/<?= $item['file_name'] ?>" alt="Slide">
                                </div>
                            
                            <?php else: ?>
                                <div class="carousel-item <?= $index === 0 ? 'active' : '' ?>" data-bs-interval="9999999">
                                    <video class="slide-video" width="100%" height="100%" style="object-fit: contain;" muted playsinline>
                                        <source src="uploads/<?= $item['file_name'] ?>" type="video/mp4">
                                    </video>
                                </div>
                            <?php endif; ?>

                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="prayer-bar">
        <?php 
        $sholat_list = [
            'Imsyak' => $jadwal['Imsak'],
            'Subuh' => $jadwal['Fajr'], 
            'Dzuhur' => $jadwal['Dhuhr'], 
            'Ashar' => $jadwal['Asr'], 
            'Maghrib' => $jadwal['Maghrib'], 
            'Isya' => $jadwal['Isha']
        ];
        foreach($sholat_list as $nama => $waktu): 
        ?>
        <div class="prayer-card">
            <span class="prayer-name"><?= $nama ?></span>
            <span class="prayer-time"><?= $waktu ?></span>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="footer-ticker">
        <span class="ticker-text"><?= $pengumuman_gabung ?> &nbsp;&nbsp; <span style='color:var(--white)'>•</span> &nbsp;&nbsp; <?= $pengumuman_gabung ?></span>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // ================= KUMPULAN VARIABEL UTAMA =================
        const isAdzanEnabled = <?= $is_adzan_active ?>;
        const waktuUpdateAwal = "<?= $waktu_update_awal ?>"; 
        
        // --- LOGIKA WAKTU SERVER ANTI-ZONA TV ---
        const serverTimeInitMs = <?= $server_time_ms ?>; 
        const clientTimeInitMs = Date.now(); 
        const WITA_OFFSET_MS = 8 * 60 * 60 * 1000; // Offset +8 Jam (WITA)

        // --- SISTEM MUSIK LATAR (BGM) ---
        const isBgmEnabled = <?= $is_bgm_active ?>;
        const playlist = <?= $bgm_json ?>;
        let currentBgmIndex = 0;
        let bgmPlayer = new Audio();
        let defaultVolume = 0.3; 
        let fadeInterval;

        var azanPlayer; 
        var lastAdzanPlayed = ""; 
        var carousel;

        // ================= FUNGSI MUSIK BGM =================
        function playNextBGM() {
            if (playlist.length === 0 || isBgmEnabled !== 1) return;
            bgmPlayer.src = 'uploads/' + playlist[currentBgmIndex];
            bgmPlayer.volume = defaultVolume;
            bgmPlayer.play().catch(e => console.log("BGM diblokir TV: ", e));
        }

        bgmPlayer.addEventListener('ended', function() {
            currentBgmIndex++;
            if(currentBgmIndex >= playlist.length) currentBgmIndex = 0;
            playNextBGM();
        });

        function fadeOutBGM() {
            if (bgmPlayer.paused) return;
            clearInterval(fadeInterval);
            fadeInterval = setInterval(() => {
                if (bgmPlayer.volume > 0.05) { bgmPlayer.volume -= 0.05; } 
                else { bgmPlayer.volume = 0; bgmPlayer.pause(); clearInterval(fadeInterval); }
            }, 150); 
        }

        function fadeInBGM() {
            if (playlist.length === 0 || isBgmEnabled !== 1) return;
            if (bgmPlayer.paused) bgmPlayer.play().catch(e=>console.log(e));
            clearInterval(fadeInterval);
            fadeInterval = setInterval(() => {
                if (bgmPlayer.volume < defaultVolume) {
                    let nextVol = bgmPlayer.volume + 0.05;
                    bgmPlayer.volume = nextVol > defaultVolume ? defaultVolume : nextVol;
                } else { clearInterval(fadeInterval); }
            }, 150);
        }

        // ================= AJAX REALTIME UPDATE =================
        setInterval(function() {
            fetch('index.php?cek_update_realtime=1').then(res => res.text()).then(serverTime => {
                if (serverTime.trim() !== "0" && serverTime.trim() !== waktuUpdateAwal) { location.reload(); }
            }).catch(err => console.log(err));
        }, 5000); 

        // ================= KETIKA HALAMAN PERTAMA KALI DIMUAT =================
        document.addEventListener("DOMContentLoaded", function() {
            azanPlayer = document.getElementById('local-azan-player');
            if (azanPlayer) { azanPlayer.addEventListener('ended', function() { tutupAdzan(); }); }

            // Jika sebelumnya sudah diklik "Mulai", hilangkan layar oren
            if (sessionStorage.getItem("displayAktif") === "ya") {
                document.getElementById('start-overlay').style.display = 'none';
                
                playNextBGM(); 

                var firstSlideVideo = document.querySelector('.carousel-item.active video.slide-video');
                if(firstSlideVideo) { putarVideoAman(firstSlideVideo); }
            }
        });

        // ================= SAAT LAYAR OREN DIKLIK (START DISPLAY) =================
        function startDisplay() {
            document.getElementById('start-overlay').style.display = 'none';
            sessionStorage.setItem("displayAktif", "ya");
            
            // Pancing Adzan
            if (azanPlayer) {
                azanPlayer.muted = true;
                azanPlayer.play().then(() => {
                    setTimeout(function() { azanPlayer.pause(); azanPlayer.muted = false; azanPlayer.currentTime = 0; }, 500);
                }).catch(e => console.log("Adzan pancingan ditolak TV"));
            }

            playNextBGM();

            var firstSlideVideo = document.querySelector('.carousel-item.active video.slide-video');
            if(firstSlideVideo) { putarVideoAman(firstSlideVideo); }
        }

        // ================= PEMUTAR VIDEO ADZAN =================
        function putarAdzan() {
            document.getElementById('azan-overlay').style.display = 'flex';
            
            fadeOutBGM();

            if (azanPlayer) {
                azanPlayer.currentTime = 0;
                azanPlayer.muted = false; 
                let playPromise = azanPlayer.play();
                if (playPromise !== undefined) {
                    playPromise.catch(error => { azanPlayer.muted = true; azanPlayer.play(); });
                }
            }
            if(carousel) { carousel.pause(); }
            var localVideos = document.querySelectorAll('.slide-video');
            localVideos.forEach(vid => vid.pause());
        }

        function tutupAdzan() {
            document.getElementById('azan-overlay').style.display = 'none';
            if (azanPlayer) { azanPlayer.pause(); azanPlayer.currentTime = 0; }
            if(carousel) { carousel.cycle(); }
            
            fadeInBGM();
        }

        // ================= JAM & ZONA WAKTU SERVER (WITA) =================
        function updateClock() {
            const elapsedMs = Date.now() - clientTimeInitMs;
            
            // Murni ambil Server (UTC) + 8 Jam WITA. Mengabaikan 100% jam di TV Samsung!
            const nowWITA = new Date(serverTimeInitMs + elapsedMs + WITA_OFFSET_MS);
            
            const hours = String(nowWITA.getUTCHours()).padStart(2, '0');
            const minutes = String(nowWITA.getUTCMinutes()).padStart(2, '0');
            const seconds = String(nowWITA.getUTCSeconds()).padStart(2, '0');
            const currentTimeStr = `${hours}:${minutes}`;
            
            document.getElementById('jam').innerText = currentTimeStr;
            highlightNextPrayer(nowWITA.getUTCHours(), nowWITA.getUTCMinutes(), currentTimeStr);

            if (hours === '00' && minutes === '01' && seconds === '00') { location.reload(); }
        }

        function highlightNextPrayer(currentHour, currentMinute, currentTimeStr) {
            const currentTimeTotal = (currentHour * 60) + currentMinute; 
            const cards = document.querySelectorAll('.prayer-card');
            let foundNext = false;

            cards.forEach(card => card.classList.remove('active'));

            for (let i = 0; i < cards.length; i++) {
                const timeStr = cards[i].querySelector('.prayer-time').innerText;
                const namaSholat = cards[i].querySelector('.prayer-name').innerText.trim().toUpperCase();
                const [jamSholat, menitSholat] = timeStr.split(':').map(Number);
                const prayerTimeTotal = (jamSholat * 60) + menitSholat;

                if (!foundNext && prayerTimeTotal > currentTimeTotal) { cards[i].classList.add('active'); foundNext = true; }
                
                if (timeStr === currentTimeStr && lastAdzanPlayed !== currentTimeStr) {
                    lastAdzanPlayed = currentTimeStr; 
                    if (isAdzanEnabled === 1 && namaSholat !== 'IMSYAK') { putarAdzan(); }
                }
            }
            if (!foundNext && cards.length > 0) cards[0].classList.add('active');
        }

        // ================= KONTROL VIDEO SLIDER KAMPUS =================
        function putarVideoAman(videoElement) {
            videoElement.currentTime = 0;
            videoElement.muted = false;
            let playPromise = videoElement.play();
            
            if (playPromise !== undefined) {
                playPromise.then(() => {
                    fadeOutBGM(); // Redupkan BGM jika video kampus punya suara
                }).catch(error => {
                    videoElement.muted = true;
                    videoElement.play(); // Putar tanpa suara jika ditolak TV
                });
            }
        }

        document.addEventListener("DOMContentLoaded", function() {
            var myCarouselEl = document.getElementById('mediaCarousel');
            carousel = new bootstrap.Carousel(myCarouselEl, { pause: false });

            myCarouselEl.addEventListener('slide.bs.carousel', function (e) {
                var leavingSlide = myCarouselEl.querySelectorAll('.carousel-item')[e.from];
                var videoLeaving = leavingSlide.querySelector('video.slide-video');
                if (videoLeaving) { 
                    videoLeaving.pause(); 
                    videoLeaving.currentTime = 0; 
                }
            });

            myCarouselEl.addEventListener('slid.bs.carousel', function (e) {
                var enteringSlide = myCarouselEl.querySelectorAll('.carousel-item')[e.to];
                var videoEntering = enteringSlide.querySelector('video.slide-video');
                
                if (videoEntering) {
                    carousel.pause(); 
                    putarVideoAman(videoEntering); 
                } else {
                    carousel.cycle(); 
                    fadeInBGM(); // Kembalikan BGM jika slide adalah foto
                }
            });

            var allVideos = document.querySelectorAll('.slide-video');
            allVideos.forEach(function(vid) {
                vid.addEventListener('ended', function() { 
                    carousel.next(); 
                    fadeInBGM(); 
                });
            });
        });

        // Jalankan Jam
        setInterval(updateClock, 1000);
        updateClock();
    </script>
</body>
</html>