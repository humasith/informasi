<?php
include 'config.php';



// Fungsi untuk memberi sinyal ke index.php bahwa ada data baru
function update_trigger($conn) {
    $waktu_sekarang = time(); 
    $cek = mysqli_query($conn, "SELECT * FROM settings WHERE nama_setting='last_update'");
    if(mysqli_num_rows($cek) > 0) {
        mysqli_query($conn, "UPDATE settings SET nilai='$waktu_sekarang' WHERE nama_setting='last_update'");
    } else {
        mysqli_query($conn, "INSERT INTO settings (nama_setting, nilai) VALUES ('last_update', '$waktu_sekarang')");
    }
}

// --- LOGIKA PENGATURAN SISTEM ---
if (isset($_POST['update_setting'])) {
    // Setting Adzan
    $adzan_val = $_POST['auto_adzan']; 
    $cek_adzan = mysqli_query($conn, "SELECT * FROM settings WHERE nama_setting='auto_adzan'");
    if(mysqli_num_rows($cek_adzan) > 0) { mysqli_query($conn, "UPDATE settings SET nilai='$adzan_val' WHERE nama_setting='auto_adzan'"); } 
    else { mysqli_query($conn, "INSERT INTO settings (nama_setting, nilai) VALUES ('auto_adzan', '$adzan_val')"); }

    // Setting BGM
    $bgm_val = $_POST['bgm_active']; 
    $cek_bgm = mysqli_query($conn, "SELECT * FROM settings WHERE nama_setting='bgm_active'");
    if(mysqli_num_rows($cek_bgm) > 0) { mysqli_query($conn, "UPDATE settings SET nilai='$bgm_val' WHERE nama_setting='bgm_active'"); } 
    else { mysqli_query($conn, "INSERT INTO settings (nama_setting, nilai) VALUES ('bgm_active', '$bgm_val')"); }

    update_trigger($conn); 
    echo "<script>alert('Pengaturan diperbarui!'); window.location='admin.php';</script>";
}

// --- LOGIKA RUNNING TEXT ---
if (isset($_POST['tambah_text'])) {
    $text = mysqli_real_escape_string($conn, $_POST['text_content']);
    mysqli_query($conn, "INSERT INTO running_text (text) VALUES ('$text')");
    update_trigger($conn); header("Location: admin.php"); exit;
}
if (isset($_GET['hapus_text'])) {
    $id = $_GET['hapus_text'];
    mysqli_query($conn, "DELETE FROM running_text WHERE id='$id'");
    update_trigger($conn); header("Location: admin.php"); exit;
}

// --- LOGIKA AGENDA ---
if (isset($_POST['tambah_agenda'])) {
    $judul = mysqli_real_escape_string($conn, $_POST['judul']);
    $waktu = mysqli_real_escape_string($conn, $_POST['waktu_tempat']);
    mysqli_query($conn, "INSERT INTO agenda (judul, waktu_tempat) VALUES ('$judul', '$waktu')");
    update_trigger($conn); header("Location: admin.php"); exit;
}
if (isset($_GET['hapus_agenda'])) {
    $id = $_GET['hapus_agenda'];
    mysqli_query($conn, "DELETE FROM agenda WHERE id='$id'");
    update_trigger($conn); header("Location: admin.php"); exit;
}

// --- LOGIKA MEDIA (GAMBAR/VIDEO) ---
if (isset($_POST['upload_media'])) {
    $filename = $_FILES['file']['name'];
    $tmp_name = $_FILES['file']['tmp_name'];
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    $type = in_array($ext, ['jpg', 'jpeg', 'png']) ? 'image' : (in_array($ext, ['mp4']) ? 'video' : null);

    if ($type) {
        if (!file_exists('uploads')) { mkdir('uploads', 0777, true); }
        $new_name = uniqid() . "." . $ext;
        if(move_uploaded_file($tmp_name, "uploads/" . $new_name)){
            mysqli_query($conn, "INSERT INTO media (file_name, file_type) VALUES ('$new_name', '$type')");
            update_trigger($conn);
            echo "<script>alert('Berhasil upload media!'); window.location='admin.php';</script>";
        }
    }
}
if (isset($_GET['hapus_media'])) {
    $id = $_GET['hapus_media'];
    $q = mysqli_query($conn, "SELECT * FROM media WHERE id='$id'");
    if(mysqli_num_rows($q) > 0){
        $data = mysqli_fetch_assoc($q);
        unlink("uploads/" . $data['file_name']); 
        mysqli_query($conn, "DELETE FROM media WHERE id='$id'"); 
        update_trigger($conn);
    }
    header("Location: admin.php"); exit;
}

// --- LOGIKA MUSIK LATAR (BGM) ---
if (isset($_POST['upload_bgm'])) {
    $filename = $_FILES['bgm_file']['name'];
    $tmp_name = $_FILES['bgm_file']['tmp_name'];
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

    if (in_array($ext, ['mp3', 'wav'])) {
        if (!file_exists('uploads')) { mkdir('uploads', 0777, true); }
        $new_name = "bgm_" . uniqid() . "." . $ext;
        if(move_uploaded_file($tmp_name, "uploads/" . $new_name)){
            mysqli_query($conn, "INSERT INTO bgm_playlist (file_name) VALUES ('$new_name')");
            update_trigger($conn);
            echo "<script>alert('Berhasil menambah musik!'); window.location='admin.php';</script>";
        }
    } else {
        echo "<script>alert('Gagal! Format harus MP3 atau WAV.'); window.location='admin.php';</script>";
    }
}
if (isset($_GET['hapus_bgm'])) {
    $id = $_GET['hapus_bgm'];
    $q = mysqli_query($conn, "SELECT * FROM bgm_playlist WHERE id='$id'");
    if(mysqli_num_rows($q) > 0){
        $data = mysqli_fetch_assoc($q);
        unlink("uploads/" . $data['file_name']); 
        mysqli_query($conn, "DELETE FROM bgm_playlist WHERE id='$id'"); 
        update_trigger($conn);
    }
    header("Location: admin.php"); exit;
}

// Ambil Status Pengaturan Saat Ini
$q_adzan = mysqli_query($conn, "SELECT nilai FROM settings WHERE nama_setting='auto_adzan'");
$status_adzan = mysqli_fetch_assoc($q_adzan)['nilai'] ?? '1';

$q_bgm = mysqli_query($conn, "SELECT nilai FROM settings WHERE nama_setting='bgm_active'");
$status_bgm = mysqli_fetch_assoc($q_bgm)['nilai'] ?? '1';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Admin Panel - ITH</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-light">

<nav class="navbar navbar-dark bg-dark mb-4">
    <div class="container">
        <span class="navbar-brand">Administrator Display ITH</span>
        <div>
            <span class="text-white me-3">Halo,Humas</span>
            <a href="logout.php" class="btn btn-danger btn-sm">Logout</a>
        </div>
    </div>
</nav>

<div class="container">
    <div class="row">

        <div class="col-md-4 mb-4">
            <div class="card shadow-sm border-danger h-100">
                <div class="card-header bg-danger text-white fw-bold"><i class="fas fa-cog"></i> Pengaturan Sistem</div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label fw-bold small">Fitur Adzan Otomatis</label>
                            <select name="auto_adzan" class="form-select form-select-sm">
                                <option value="1" <?= $status_adzan == '1' ? 'selected' : '' ?>>🟢 AKTIF (Adzan Diputar)</option>
                                <option value="0" <?= $status_adzan == '0' ? 'selected' : '' ?>>🔴 NONAKTIF (Hanya Sorot Jadwal)</option>
                            </select>
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-bold small">Musik Latar (BGM Playlist)</label>
                            <select name="bgm_active" class="form-select form-select-sm">
                                <option value="1" <?= $status_bgm == '1' ? 'selected' : '' ?>>🔊 AKTIF (Musik Berjalan)</option>
                                <option value="0" <?= $status_bgm == '0' ? 'selected' : '' ?>>🔇 MUTE (Musik Dimatikan)</option>
                            </select>
                        </div>
                        <button type="submit" name="update_setting" class="btn btn-danger w-100"><i class="fas fa-save"></i> Simpan Pengaturan</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-8 mb-4">
            <div class="card shadow-sm border-primary h-100">
                <div class="card-header bg-primary text-white fw-bold"><i class="fas fa-text-width"></i> Kelola Teks Berjalan</div>
                <div class="card-body d-flex flex-column">
                    <form method="POST" class="mb-3 d-flex gap-2">
                        <input type="text" name="text_content" class="form-control" required placeholder="Ketik pengumuman baru...">
                        <button type="submit" name="tambah_text" class="btn btn-primary text-nowrap">Tambah Teks</button>
                    </form>
                    <div class="flex-grow-1" style="max-height: 120px; overflow-y: auto;">
                        <ul class="list-group list-group-flush">
                            <?php
                            $q_text = mysqli_query($conn, "SELECT * FROM running_text ORDER BY id DESC");
                            while($r = mysqli_fetch_assoc($q_text)):
                            ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center py-1 px-2">
                                <span class="small"><?= $r['text'] ?></span>
                                <a href="?hapus_text=<?= $r['id'] ?>" class="btn btn-sm btn-outline-danger py-0 px-2">X</a>
                            </li>
                            <?php endwhile; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-4">
            <div class="card shadow-sm border-warning h-100">
                <div class="card-header bg-warning text-dark fw-bold"><i class="far fa-calendar-alt"></i> Tambah Agenda</div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-2">
                            <label class="form-label small fw-bold">Judul Agenda</label>
                            <input type="text" name="judul" class="form-control form-control-sm" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Waktu & Tempat</label>
                            <input type="text" name="waktu_tempat" class="form-control form-control-sm" required>
                        </div>
                        <button type="submit" name="tambah_agenda" class="btn btn-warning btn-sm w-100">Tambah</button>
                    </form>
                    <hr>
                    <div style="max-height: 120px; overflow-y: auto;">
                        <ul class="list-group list-group-flush">
                            <?php
                            $q_agenda = mysqli_query($conn, "SELECT * FROM agenda ORDER BY id DESC");
                            while($r = mysqli_fetch_assoc($q_agenda)):
                            ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-1 py-1">
                                <div class="small lh-sm"><strong><?= $r['judul'] ?></strong><br><small class="text-muted"><?= $r['waktu_tempat'] ?></small></div>
                                <a href="?hapus_agenda=<?= $r['id'] ?>" class="btn btn-danger btn-sm py-0 px-1">X</a>
                            </li>
                            <?php endwhile; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-8 mb-4">
            <div class="row">
                <div class="col-md-12 mb-3">
                    <div class="card shadow-sm border-success">
                        <div class="card-header bg-success text-white fw-bold"><i class="fas fa-images"></i> Kelola Media (Gambar/Video)</div>
                        <div class="card-body">
                            <form method="POST" enctype="multipart/form-data" class="d-flex gap-2 mb-3">
                                <input type="file" name="file" class="form-control form-control-sm w-50" accept="image/*,video/mp4" required>
                                <button type="submit" name="upload_media" class="btn btn-success btn-sm">Upload Media</button>
                            </form>
                            <div class="d-flex flex-wrap gap-2" style="max-height: 120px; overflow-y: auto;">
                                <?php
                                $q_media = mysqli_query($conn, "SELECT * FROM media ORDER BY id DESC");
                                while($r = mysqli_fetch_assoc($q_media)):
                                ?>
                                <div class="position-relative border rounded p-1">
                                    <?php if($r['file_type'] == 'image'): ?>
                                        <img src="uploads/<?= $r['file_name'] ?>" width="80" height="50" class="rounded object-fit-cover">
                                    <?php else: ?>
                                        <video width="80" height="50" class="rounded object-fit-cover"><source src="uploads/<?= $r['file_name'] ?>"></video>
                                    <?php endif; ?>
                                    <a href="?hapus_media=<?= $r['id'] ?>" class="badge bg-danger position-absolute top-0 end-0 text-decoration-none translate-middle">X</a>
                                </div>
                                <?php endwhile; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-12">
                    <div class="card shadow-sm border-info">
                        <div class="card-header bg-info text-dark fw-bold"><i class="fas fa-music"></i> Kelola Musik Latar (Playlist)</div>
                        <div class="card-body">
                            <form method="POST" enctype="multipart/form-data" class="d-flex gap-2 mb-3">
                                <input type="file" name="bgm_file" class="form-control form-control-sm w-50" accept="audio/mpeg, audio/wav" required>
                                <button type="submit" name="upload_bgm" class="btn btn-info btn-sm">Upload MP3</button>
                            </form>
                            <div class="flex-grow-1" style="max-height: 100px; overflow-y: auto;">
                                <ul class="list-group list-group-flush">
                                    <?php
                                    $q_bgm_list = mysqli_query($conn, "SELECT * FROM bgm_playlist ORDER BY id ASC");
                                    while($r = mysqli_fetch_assoc($q_bgm_list)):
                                    ?>
                                    <li class="list-group-item d-flex justify-content-between align-items-center py-1 px-2">
                                        <span class="small"><i class="fas fa-headphones-alt text-secondary me-2"></i><?= $r['file_name'] ?></span>
                                        <a href="?hapus_bgm=<?= $r['id'] ?>" class="btn btn-sm btn-outline-danger py-0 px-2">X</a>
                                    </li>
                                    <?php endwhile; ?>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>

    </div>
</div>
</body>
</html>