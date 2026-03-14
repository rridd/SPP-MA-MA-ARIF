<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'siswa') {
    header("Location: ../auth/login.php");
    exit;
}

include "../config/koneksi.php";

$current_page = basename($_SERVER['PHP_SELF']);
$id_user = $_SESSION['id_user'];
$status_update = "";

/* ── DATA SISWA & TAHUN AJARAN ── */
$query = mysqli_query($koneksi, "SELECT s.*, u.username FROM siswa s JOIN users u ON s.id_user = u.id_user WHERE s.id_user='$id_user' LIMIT 1");
if (!$query) die("Query error: " . mysqli_error($koneksi));
$siswa = mysqli_fetch_assoc($query);
if (!$siswa) die("Data siswa tidak ditemukan");

$id_siswa       = $siswa['id_siswa'];
$nama           = $siswa['nama_lengkap'] ?? 'Siswa';
$tampil_kelas   = $siswa['kelas'] ?? 'Belum ditentukan';
$nama_ayah      = $siswa['nama_ayah'] ?? '-';
$nama_ibu       = $siswa['nama_ibu'] ?? '-';
$nama_wali      = $siswa['nama_wali'] ?? '-';
$no_telp_ortu   = $siswa['no_telp_ortu'] ?? '-';
$pekerjaan_ayah = $siswa['pekerjaan_ayah'] ?? '-';
$pekerjaan_ibu  = $siswa['pekerjaan_ibu'] ?? '-';

$jenis_kelamin_tampil = '-';
if (isset($siswa['jk'])) {
    if ($siswa['jk'] == 'P') $jenis_kelamin_tampil = 'Perempuan';
    elseif ($siswa['jk'] == 'L') $jenis_kelamin_tampil = 'Laki-laki';
    else $jenis_kelamin_tampil = $siswa['jk'];
}

$ta = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM tahun_ajaran WHERE status='aktif' LIMIT 1"));
if (!$ta) die("Tahun ajaran aktif tidak ditemukan");
$id_tahun          = $ta['id_tahun'];
$nama_tahun_ajaran = $ta['tahun_ajaran'];

/* ── FOTO PROFIL ── */
$foto_file   = $siswa['foto'] ?? '';
$foto_profil = "../assets/img/profile/default.png";
if (!empty($foto_file)) {
    $full_path = "../assets/img/profile/" . $foto_file;
    if (file_exists($full_path)) {
        $foto_profil = $full_path . "?v=" . time();
    } else {
        mysqli_query($koneksi, "UPDATE siswa SET foto=NULL WHERE id_user='$id_user'");
    }
}

/* ── NOTIFIKASI ── */
$bulanList          = ["Juli","Agustus","September","Oktober","November","Desember","Januari","Februari","Maret","April","Mei","Juni"];
$mapBulan           = [7=>0,8=>1,9=>2,10=>3,11=>4,12=>5,1=>6,2=>7,3=>8,4=>9,5=>10,6=>11];
$indexBulanSekarang = $mapBulan[(int)date('n')] ?? 11;
$bulanIniStr        = $bulanList[$indexBulanSekarang];
$hariIni            = (int)date('d');
$jatuhTempo         = 10;

$q = mysqli_query($koneksi, "SELECT bulan, status FROM pembayaran WHERE id_siswa='$id_siswa' AND id_tahun='$id_tahun'");
$dataBayar = [];
while ($r = mysqli_fetch_assoc($q)) $dataBayar[$r['bulan']] = $r;

$pesanKunciMasaDepan = false;
$bulanWajibBayar     = "";
foreach ($bulanList as $key => $b) {
    $st = strtoupper(trim($dataBayar[$b]['status'] ?? 'BELUM'));
    if ($bulanWajibBayar === "" && $st !== 'LUNAS' && $st !== 'MENUNGGU') {
        if ($key <= $indexBulanSekarang) $bulanWajibBayar = $b;
        else $pesanKunciMasaDepan = true;
    }
}

$statusBulanIni = strtoupper(trim($dataBayar[$bulanIniStr]['status'] ?? 'BELUM'));
$notifSiswa = [];
if ($statusBulanIni === 'LUNAS') {
    $notifSiswa[] = ['icon'=>'bi-check-circle-fill','color'=>'ok','judul'=>'SPP Lunas','pesan'=>"SPP $bulanIniStr sudah lunas."];
    if ($pesanKunciMasaDepan) $notifSiswa[] = ['icon'=>'bi-lock-fill','color'=>'lock','judul'=>'Belum Dibuka','pesan'=>"Pembayaran bulan depan belum dibuka."];
} elseif ($statusBulanIni === 'MENUNGGU') {
    $notifSiswa[] = ['icon'=>'bi-hourglass-split','color'=>'info','judul'=>'Proses Verifikasi','pesan'=>"Bukti sedang dicek admin."];
} elseif ($statusBulanIni === 'DITOLAK') {
    $notifSiswa[] = ['icon'=>'bi-x-circle-fill','color'=>'danger','judul'=>'Pembayaran Ditolak','pesan'=>"Upload ulang bukti pembayaran."];
} else {
    $notifSiswa[] = ($hariIni > $jatuhTempo)
        ? ['icon'=>'bi-exclamation-triangle-fill','color'=>'danger','judul'=>'Jatuh Tempo!','pesan'=>"Segera bayar SPP $bulanIniStr."]
        : ['icon'=>'bi-info-circle-fill','color'=>'warn','judul'=>'Tagihan SPP','pesan'=>"SPP $bulanIniStr belum dibayar."];
}
$jumlahNotif = count($notifSiswa);

/* ── PROSES UPDATE PROFIL ── */
if (isset($_POST['update_profile'])) {
    $hp           = mysqli_real_escape_string($koneksi, $_POST['no_telp']);
    $alamat       = mysqli_real_escape_string($koneksi, $_POST['alamat']);
    $tempat_lahir = mysqli_real_escape_string($koneksi, $_POST['tempat_lahir']);
    $tgl_lahir    = mysqli_real_escape_string($koneksi, $_POST['tgl_lahir']);

    if (empty($tempat_lahir)) {
        $status_update = "error"; $error_msg = "Tempat Lahir wajib diisi!";
    } elseif (empty($tgl_lahir)) {
        $status_update = "error"; $error_msg = "Tanggal Lahir wajib diisi!";
    } else {
        $nama_file_baru = $siswa['foto'];
        $upload_success = true;

        if (isset($_FILES['foto']) && $_FILES['foto']['error'] === 0) {
            $file_size = $_FILES['foto']['size'];
            $file_type = $_FILES['foto']['type'];
            $file_tmp  = $_FILES['foto']['tmp_name'];
            $ext       = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));

            if ($file_size > 2 * 1024 * 1024) {
                $status_update = "error"; $error_msg = "Ukuran file maks 2MB!"; $upload_success = false;
            } elseif (!in_array($file_type, ['image/jpeg','image/jpg','image/png','image/gif','image/webp'])) {
                $status_update = "error"; $error_msg = "Tipe file tidak valid!"; $upload_success = false;
            } elseif (!in_array($ext, ['jpg','jpeg','png','gif','webp'])) {
                $status_update = "error"; $error_msg = "Ekstensi file tidak valid!"; $upload_success = false;
            } else {
                $folder = "../assets/img/profile/";
                $nama_file_baru = "IMG_" . $id_siswa . "_" . time() . "." . $ext;
                if (!empty($siswa['foto']) && file_exists($folder . $siswa['foto'])) @unlink($folder . $siswa['foto']);
                if (!move_uploaded_file($file_tmp, $folder . $nama_file_baru)) {
                    $status_update = "error"; $error_msg = "Gagal upload foto!"; $upload_success = false;
                }
            }
        }

        if ($upload_success) {
            $update = mysqli_query($koneksi, "UPDATE siswa SET tempat_lahir='$tempat_lahir', tgl_lahir='$tgl_lahir', no_telp='$hp', alamat='$alamat', foto='$nama_file_baru' WHERE id_user='$id_user'");
            if ($update) {
                $status_update = "success";
                $siswa['tempat_lahir'] = $tempat_lahir; $siswa['tgl_lahir'] = $tgl_lahir;
                $siswa['no_telp'] = $hp; $siswa['alamat'] = $alamat; $siswa['foto'] = $nama_file_baru;
                $foto_profil = "../assets/img/profile/" . $nama_file_baru . "?v=" . time();
            } else {
                $status_update = "error"; $error_msg = "Gagal menyimpan: " . mysqli_error($koneksi);
            }
        }
    }
}

$status_siswa_tampil = ucwords(strtolower($siswa['status_siswa'] ?? 'Aktif'));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Profil Siswa | SPP MA Ma'arif</title>
    <link href="../assets/img/apple-touch-icon.png" rel="icon">
    <link href="../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <style>
    :root {
        --primary:#1a2e4a; --primary-light:#243d61; --accent:#c9a84c;
        --surface:#f4f6fb; --card-bg:#ffffff; --border:#e5e8f0;
        --text-main:#1a2033; --text-muted:#7a84a0;
        --success:#2dbd6e; --danger:#e74c6b; --info:#3b9ede; --warning:#f59e0b;
        --sidebar-w:258px;
    }

    /* === RESET & BASE === */
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    html { -webkit-text-size-adjust: 100%; }
    body {
        font-family: 'Plus Jakarta Sans', sans-serif;
        background: var(--surface);
        color: var(--text-main);
        overflow-x: hidden;
    }

    /* === HEADER === */
    #header {
        background: var(--primary) !important;
        border-bottom: 1px solid rgba(201,168,76,.2);
        box-shadow: 0 2px 18px rgba(10,20,40,.4);
        height: 60px;
        padding: 0 16px;
        position: fixed;
        top: 0; left: 0; right: 0;
        z-index: 1000;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .hd-left { display: flex; align-items: center; gap: 10px; min-width: 0; flex: 1; }
    .hd-toggle {
        color: rgba(255,255,255,.65); font-size: 1.3rem;
        cursor: pointer; transition: color .2s; flex-shrink: 0; padding: 4px;
    }
    .hd-toggle:hover { color: var(--accent); }

    .hd-right { display: flex; align-items: center; gap: 6px; flex-shrink: 0; }
    .hd-notif-btn {
        width: 36px; height: 36px; border-radius: 9px;
        background: transparent; border: none;
        display: flex; align-items: center; justify-content: center;
        color: rgba(255,255,255,.75); font-size: 1.1rem;
        cursor: pointer; transition: all .2s; position: relative; flex-shrink: 0;
    }
    .hd-notif-btn:hover { color: var(--accent); }
    .hd-notif-count {
        position: absolute; top: -4px; right: -4px;
        min-width: 17px; height: 17px; border-radius: 9px;
        color: #fff; font-size: .62rem; font-weight: 800;
        display: flex; align-items: center; justify-content: center;
        padding: 0 3px; border: 2px solid var(--primary);
    }
    .hd-notif-count.ok     { background: var(--success); }
    .hd-notif-count.info   { background: var(--info); }
    .hd-notif-count.warn   { background: var(--warning); }
    .hd-notif-count.danger { background: var(--danger); }
    .hd-notif-count.lock   { background: var(--text-muted); }

    .notif-dropdown {
        min-width: 290px; width: min(310px, calc(100vw - 20px));
        border: 1px solid var(--border); border-radius: 13px;
        box-shadow: 0 10px 36px rgba(26,46,74,.16);
        padding: 0; margin-top: 8px !important; overflow: hidden;
        right: 0 !important; left: auto !important;
    }
    .notif-dd-head {
        padding: 11px 15px; border-bottom: 1px solid var(--border);
        font-size: .8rem; font-weight: 700; color: var(--primary); background: var(--surface);
    }
    .notif-item {
        display: flex; align-items: flex-start; gap: 10px;
        padding: 11px 15px; border-bottom: 1px solid var(--border); transition: background .15s;
    }
    .notif-item:last-child { border-bottom: none; }
    .notif-item:hover { background: var(--surface); }
    .notif-item-icon {
        width: 34px; height: 34px; border-radius: 9px;
        display: flex; align-items: center; justify-content: center;
        font-size: .95rem; flex-shrink: 0;
    }
    .notif-item-icon.ok     { background: #edfaf4; color: var(--success); }
    .notif-item-icon.info   { background: #eff6ff; color: var(--info); }
    .notif-item-icon.warn   { background: #fef9ec; color: var(--warning); }
    .notif-item-icon.danger { background: #fff0f3; color: var(--danger); }
    .notif-item-icon.lock   { background: #f3f4f6; color: var(--text-muted); }
    .notif-item-text h5 { font-size: .8rem; font-weight: 700; color: var(--text-main); margin-bottom: 2px; }
    .notif-item-text p  { font-size: .73rem; color: var(--text-muted); margin: 0; line-height: 1.4; }

    .hd-profile {
        display: flex; align-items: center; gap: 8px;
        padding: 4px 6px 4px 4px; border-radius: 9px;
        background: transparent; border: none;
        cursor: pointer; text-decoration: none; transition: all .2s; flex-shrink: 0;
    }
    .hd-profile:hover { background: rgba(255,255,255,.1); }
    .hd-profile img { width: 29px; height: 29px; border-radius: 7px; object-fit: cover; border: 1.5px solid var(--accent); }
    .hd-pname { font-size: .8rem; font-weight: 600; color: #fff; line-height: 1.2; }
    .hd-prole { font-size: .68rem; color: rgba(255,255,255,.5); }
    .hd-profile .bi-chevron-down { color: rgba(255,255,255,.4); font-size: .7rem; }

    .dd-profile-menu {
        min-width: 200px; border: 1px solid var(--border);
        border-radius: 13px; box-shadow: 0 10px 36px rgba(26,46,74,.16);
        padding: 8px; margin-top: 8px !important; right: 0 !important; left: auto !important;
    }
    .dd-profile-menu .dd-head { padding: 9px 10px 12px; border-bottom: 1px solid var(--border); margin-bottom: 5px; }
    .dd-profile-menu .dd-head h6 { font-size: .85rem; font-weight: 700; color: var(--primary); margin-bottom: 2px; }
    .dd-profile-menu .dd-head span { font-size: .72rem; color: var(--text-muted); }
    .dd-profile-menu .dropdown-item {
        border-radius: 8px; padding: 8px 10px;
        font-size: .81rem; font-weight: 500; color: var(--text-main);
        display: flex; align-items: center; gap: 8px; transition: all .15s;
    }
    .dd-profile-menu .dropdown-item:hover { background: var(--surface); }
    .dd-profile-menu .dropdown-item.dd-danger { color: var(--danger); }
    .dd-profile-menu .dropdown-item.dd-danger:hover { background: #fff0f3; }

    /* === SIDEBAR === */
    #sidebar {
        width: var(--sidebar-w);
        position: fixed;
        top: 60px; left: 0; bottom: 0;
        background: var(--card-bg);
        border-right: 1px solid var(--border);
        overflow-y: auto;
        padding: 0 10px 16px;
        transition: transform .28s cubic-bezier(.4,0,.2,1);
        z-index: 900;
        transform: translateX(-100%);
    }
    @media (min-width: 769px) {
        #sidebar { transform: translateX(0); }
    }
    #sidebar::-webkit-scrollbar { width: 3px; }
    #sidebar::-webkit-scrollbar-thumb { background: var(--border); border-radius: 4px; }

    .sb-logo {
        display: flex; flex-direction: column;
        align-items: center; justify-content: center;
        text-align: center; text-decoration: none;
        padding: 20px; width: 100%;
    }
    .sb-logo img { width: 90px; height: auto; margin-bottom: 10px; }
    .sb-logo-text { min-width: 0; }
    .sb-logo-text span {
        display: block; font-family: 'Playfair Display', serif;
        font-size: .95rem; font-weight: 700; color: var(--primary);
        white-space: nowrap; overflow: hidden; text-overflow: ellipsis; line-height: 1.3;
    }
    .sb-logo-text em { color: var(--accent); font-style: normal; }
    .sb-logo-text small { font-size: .67rem; color: var(--text-muted); font-weight: 500; display: block; margin-top: 1px; }

    .sb-label {
        font-size: .66rem; font-weight: 700; letter-spacing: 1.2px;
        text-transform: uppercase; color: var(--text-muted); padding: 12px 10px 5px;
    }
    .sb-nav { list-style: none; }
    .sb-link {
        display: flex; align-items: center; gap: 9px;
        padding: 9px 11px; border-radius: 10px;
        font-size: .82rem; font-weight: 500; color: var(--text-muted);
        text-decoration: none; transition: all .2s; margin-bottom: 2px; cursor: pointer;
    }
    .sb-link i { font-size: 1rem; min-width: 18px; }
    .sb-link:hover { background: var(--surface); color: var(--primary); }
    .sb-link.active, .sb-link.open {
        background: linear-gradient(135deg, var(--primary), var(--primary-light));
        color: #fff !important; box-shadow: 0 4px 14px rgba(26,46,74,.22);
    }
    .sb-link .chev { margin-left: auto; font-size: .7rem; transition: transform .2s; }
    .sb-link[aria-expanded="true"] .chev { transform: rotate(180deg); }
    .sb-sub { list-style: none; padding: 3px 0 3px 30px; }
    .sb-sub-item {
        display: flex; align-items: center; gap: 7px;
        padding: 6px 10px; border-radius: 8px;
        font-size: .8rem; font-weight: 500; color: var(--text-muted);
        text-decoration: none; transition: all .15s; margin-bottom: 1px;
    }
    .sb-sub-item::before {
        content: ''; width: 5px; height: 5px; border-radius: 50%;
        background: var(--border); flex-shrink: 0; transition: background .15s;
    }
    .sb-sub-item:hover { color: var(--primary); background: var(--surface); }
    .sb-sub-item:hover::before { background: var(--primary); }
    .sb-sub-item.active { color: var(--accent); font-weight: 700; }
    .sb-sub-item.active::before { background: var(--accent); }

    /* === OVERLAY === */
    .sb-overlay {
        display: none; position: fixed; inset: 0;
        background: rgba(10,20,40,.48); z-index: 850;
        backdrop-filter: blur(2px);
    }
    body.sb-open .sb-overlay { display: block; }
    @media (max-width: 768px) {
        body.sb-open #sidebar { transform: translateX(0); }
    }
    @media (min-width: 769px) {
        body.sb-closed #sidebar  { transform: translateX(-100%); }
        body.sb-closed #main     { margin-left: 0 !important; }
        body.sb-closed #footer   { margin-left: 0 !important; }
    }

    /* === MAIN === */
    #main {
        transition: margin-left .28s cubic-bezier(.4,0,.2,1);
        margin-left: 0;
        padding: 76px 14px 28px;
        min-height: 100vh;
    }
    @media (min-width: 769px) {
        #main { margin-left: var(--sidebar-w) !important; padding: 80px 26px 28px; }
    }

    /* === PAGE HEADER === */
    .pg-header { margin-bottom: 20px; }
    .pg-header h1 {
        font-family: 'Playfair Display', serif;
        font-size: 1.55rem; font-weight: 700; color: var(--primary); margin-bottom: 4px;
    }
    .breadcrumb { background: none; padding: 0; margin: 0; }
    .breadcrumb-item, .breadcrumb-item a { font-size: .77rem; color: var(--text-muted); text-decoration: none; }
    .breadcrumb-item a:hover { color: var(--accent); }
    .breadcrumb-item.active { color: var(--accent); font-weight: 600; }
    .breadcrumb-item + .breadcrumb-item::before { color: var(--border); }

    /* === PROFILE HERO CARD === */
    .profile-hero {
        background: linear-gradient(135deg, var(--primary) 0%, #243d61 60%, #1a3a5c 100%);
        border-radius: 16px;
        padding: 28px 24px;
        position: relative;
        overflow: hidden;
        margin-bottom: 20px;
        box-shadow: 0 8px 28px rgba(26,46,74,.22);
        animation: fadeUp .4s ease both;
    }
    .profile-hero::before {
        content: '';
        position: absolute; top: -60px; right: -60px;
        width: 220px; height: 220px; border-radius: 50%;
        background: rgba(201,168,76,.08);
        pointer-events: none;
    }
    .profile-hero::after {
        content: '';
        position: absolute; bottom: -40px; left: -40px;
        width: 160px; height: 160px; border-radius: 50%;
        background: rgba(255,255,255,.04);
        pointer-events: none;
    }
    .hero-inner { position: relative; z-index: 1; display: flex; align-items: center; gap: 20px; flex-wrap: wrap; }
    .hero-photo-wrap { position: relative; flex-shrink: 0; }
    .hero-photo {
        width: 90px; height: 90px; border-radius: 16px;
        object-fit: cover;
        border: 3px solid rgba(201,168,76,.5);
        box-shadow: 0 6px 20px rgba(0,0,0,.3);
        transition: transform .3s;
        display: block;
    }
    .hero-photo:hover { transform: scale(1.04); }
    .hero-photo-btn {
        position: absolute; bottom: -4px; right: -4px;
        width: 28px; height: 28px; border-radius: 8px;
        background: var(--accent); border: 2px solid var(--primary);
        display: flex; align-items: center; justify-content: center;
        font-size: .75rem; color: var(--primary); cursor: pointer;
        transition: all .2s; overflow: hidden;
    }
    .hero-photo-btn:hover { background: #e0c060; transform: scale(1.1); }
    .hero-photo-btn input { position: absolute; inset: 0; opacity: 0; cursor: pointer; }
    .hero-photo-btn.hidden { display: none; }

    .hero-info { flex: 1; min-width: 0; }
    .hero-name {
        font-family: 'Playfair Display', serif;
        font-size: 1.3rem; font-weight: 700; color: #fff;
        margin-bottom: 4px; line-height: 1.3;
    }
    .hero-meta { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 8px; }
    .hero-badge {
        display: inline-flex; align-items: center; gap: 5px;
        background: rgba(255,255,255,.1); border: 1px solid rgba(255,255,255,.15);
        border-radius: 20px; padding: 4px 11px;
        font-size: .73rem; color: rgba(255,255,255,.85); font-weight: 500;
        backdrop-filter: blur(4px);
    }
    .hero-badge i { font-size: .8rem; }
    .hero-badge.gold { background: rgba(201,168,76,.2); border-color: rgba(201,168,76,.3); color: var(--accent); }

    /* === CONTENT CARDS === */
    .bio-card {
        background: var(--card-bg); border: 1px solid var(--border);
        border-radius: 14px; box-shadow: 0 2px 14px rgba(26,46,74,.06);
        overflow: hidden; margin-bottom: 16px;
        animation: fadeUp .4s .05s ease both;
    }
    .bio-card-head {
        padding: 14px 20px; border-bottom: 1px solid var(--border);
        background: var(--surface);
        display: flex; align-items: center; justify-content: space-between;
        gap: 10px;
    }
    .bio-card-title {
        font-family: 'Playfair Display', serif;
        font-size: .9rem; font-weight: 700; color: var(--primary);
        display: flex; align-items: center; gap: 8px;
    }
    .bio-card-body { padding: 20px; }

    /* === CUSTOM TABS === */
    .bio-tabs { display: flex; gap: 0; border-bottom: 2px solid var(--border); padding: 0 20px; background: var(--card-bg); }
    .bio-tab {
        padding: 11px 20px; background: transparent; border: none;
        color: var(--text-muted); font-weight: 600; font-size: .82rem;
        cursor: pointer; border-bottom: 3px solid transparent;
        transition: all .25s; white-space: nowrap;
    }
    .bio-tab:hover { color: var(--primary); background: var(--surface); }
    .bio-tab.active { color: var(--primary); border-bottom-color: var(--primary); }
    .bio-tab-content { display: none; padding: 22px 20px; }
    .bio-tab-content.active { display: block; animation: fadeUp .25s ease both; }

    /* === FORM GRID === */
    .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
    .form-grid.full { grid-template-columns: 1fr; }
    .fg-item { display: flex; flex-direction: column; gap: 5px; }
    .fg-label {
        font-size: .73rem; font-weight: 700; color: var(--text-muted);
        text-transform: uppercase; letter-spacing: .4px;
        display: flex; align-items: center; gap: 5px;
    }
    .fg-label .req { color: var(--danger); }
    .fg-input {
        border: 1.5px solid var(--border); border-radius: 9px; height: 40px;
        font-size: .84rem; color: var(--text-main); padding: 0 12px;
        font-family: 'Plus Jakarta Sans', sans-serif;
        background: var(--surface); width: 100%;
        transition: border-color .18s, background .18s;
    }
    .fg-input:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(26,46,74,.08); outline: none; background: #fff; }
    .fg-input[readonly] { background: var(--surface); color: var(--text-muted); cursor: default; }
    .fg-input.editable { background: #fff; border-color: var(--primary); color: var(--text-main); }
    .fg-textarea {
        border: 1.5px solid var(--border); border-radius: 9px;
        font-size: .84rem; color: var(--text-main); padding: 10px 12px;
        font-family: 'Plus Jakarta Sans', sans-serif;
        background: var(--surface); width: 100%; resize: vertical;
        transition: border-color .18s, background .18s;
    }
    .fg-textarea:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(26,46,74,.08); outline: none; background: #fff; }
    .fg-textarea[readonly] { background: var(--surface); color: var(--text-muted); cursor: default; }
    .fg-textarea.editable { background: #fff; border-color: var(--primary); }

    .readonly-val {
        font-size: .84rem; color: var(--text-main); font-weight: 500;
        padding: 9px 12px; background: var(--surface);
        border: 1.5px solid var(--border); border-radius: 9px; min-height: 40px;
        display: flex; align-items: center;
    }

    /* === BUTTONS === */
    .btn-row { display: flex; gap: 10px; justify-content: flex-end; flex-wrap: wrap; padding: 16px 20px; border-top: 1px solid var(--border); background: var(--surface); }
    .btn-act {
        display: inline-flex; align-items: center; gap: 7px;
        height: 38px; padding: 0 18px; border-radius: 9px;
        font-size: .81rem; font-weight: 700; cursor: pointer;
        transition: all .2s; border: 1.5px solid var(--border);
        text-decoration: none; white-space: nowrap; background: var(--surface);
        color: var(--text-muted);
    }
    .btn-act:hover { border-color: var(--primary); color: var(--primary); background: #fff; }
    .btn-act.primary { background: var(--primary); color: #fff; border-color: var(--primary); }
    .btn-act.primary:hover { background: var(--primary-light); box-shadow: 0 4px 14px rgba(26,46,74,.28); }
    .btn-act.success { background: var(--success); color: #fff; border-color: var(--success); }
    .btn-act.success:hover { background: #26a860; box-shadow: 0 4px 14px rgba(45,189,110,.28); }
    .btn-act.danger { color: var(--danger); border-color: #fca5bc; }
    .btn-act.danger:hover { background: #fff0f3; border-color: var(--danger); }
    .btn-act.edit { background: var(--accent); color: var(--primary); border-color: var(--accent); }
    .btn-act.edit:hover { background: #d4ac50; box-shadow: 0 4px 14px rgba(201,168,76,.3); }

    .edit-only { display: none; }

    /* === FOOTER === */
    #footer {
        transition: margin-left .28s cubic-bezier(.4,0,.2,1);
        margin-left: 0; padding: 13px 14px;
        border-top: 1px solid var(--border);
        text-align: center; font-size: .75rem; color: var(--text-muted);
        background: var(--card-bg);
    }
    #footer strong { color: var(--primary); }
    @media (min-width: 769px) {
        #footer { margin-left: var(--sidebar-w) !important; padding: 15px 26px; }
    }

    /* === ANIMATIONS === */
    @keyframes fadeUp { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: translateY(0); } }
    @keyframes pulse  { 0%,100% { transform: scale(1); } 50% { transform: scale(1.15); } }
    .pulse-anim { animation: pulse 1.5s infinite; }

    /* === TABLET === */
    @media (min-width: 769px) and (max-width: 991px) {
        :root { --sidebar-w: 220px; }
    }

    /* === MOBILE === */
    @media (max-width: 768px) {
        #header { height: 56px; padding: 0 13px; }
        #sidebar { top: 56px; }
        #main { padding: 68px 12px 24px; }
        .hd-pname, .hd-prole, .hd-profile .bi-chevron-down { display: none; }
        .hd-profile { padding: 4px; gap: 0; }
        .hd-profile img { width: 31px; height: 31px; }
        .form-grid { grid-template-columns: 1fr; }
        .hero-name { font-size: 1.1rem; }
        .hero-photo { width: 72px; height: 72px; }
        .pg-header h1 { font-size: 1.3rem; }
        .btn-row { padding: 12px 14px; }
    }

    @media (max-width: 420px) {
        #main { padding-left: 10px; padding-right: 10px; }
        #footer { font-size: .7rem; padding: 10px; }
    }
    </style>
</head>
<body>

<!-- HEADER -->
<header id="header">
    <div class="hd-left">
        <i class="bi bi-list hd-toggle" id="toggleSidebar"></i>
    </div>
    <div class="hd-right">
        <!-- Notifikasi -->
        <div class="dropdown">
            <div class="hd-notif-btn" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="bi bi-bell<?= $jumlahNotif > 0 ? '-fill' : '' ?>"></i>
                <?php if ($jumlahNotif > 0): $fc = $notifSiswa[0]['color']; ?>
                    <span class="hd-notif-count <?= $fc ?> <?= $fc==='danger'?'pulse-anim':'' ?>"><?= $jumlahNotif ?></span>
                <?php endif; ?>
            </div>
            <ul class="dropdown-menu dropdown-menu-end notif-dropdown">
                <li><div class="notif-dd-head">Notifikasi &mdash; <?= $jumlahNotif ?> item</div></li>
                <?php foreach ($notifSiswa as $n): ?>
                <li><div class="notif-item">
                    <div class="notif-item-icon <?= $n['color'] ?>"><i class="bi <?= $n['icon'] ?>"></i></div>
                    <div class="notif-item-text"><h5><?= $n['judul'] ?></h5><p><?= $n['pesan'] ?></p></div>
                </div></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <!-- Profil -->
        <div class="dropdown">
            <a class="hd-profile" href="#" data-bs-toggle="dropdown" aria-expanded="false">
                <img src="<?= $foto_profil ?>" alt="<?= htmlspecialchars($nama) ?>">
                <div>
                    <div class="hd-pname"><?= htmlspecialchars($nama) ?></div>
                    <div class="hd-prole">Siswa</div>
                </div>
                <i class="bi bi-chevron-down"></i>
            </a>
            <ul class="dropdown-menu dropdown-menu-end dd-profile-menu">
                <li><div class="dd-head"><h6><?= htmlspecialchars($nama) ?></h6><span>Siswa &mdash; <?= htmlspecialchars($tampil_kelas) ?></span></div></li>
                <li><a class="dropdown-item" href="biodata.php"><i class="bi bi-person-circle"></i> Profil Saya</a></li>
                <li><a class="dropdown-item" href="ubah-password.php"><i class="bi bi-shield-lock"></i> Ubah Password</a></li>
                <li><hr style="margin:5px 0;border-color:var(--border);"></li>
                <li><a class="dropdown-item dd-danger" href="../auth/logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
            </ul>
        </div>
    </div>
</header>

<!-- SIDEBAR OVERLAY -->
<div class="sb-overlay" id="sidebarOverlay"></div>

<!-- SIDEBAR -->
<aside id="sidebar">
    <a href="dashboard.php" class="sb-logo">
        <img src="../assets/img/logo-ma.png" alt="Logo MA Ma'arif">
        <div class="sb-logo-text">
            <span>SPP <em>MA Ma'arif</em></span>
            <small>Sistem Pembayaran SPP</small>
        </div>
    </a>
    <ul class="sb-nav">
        <li class="sb-label">Menu Utama</li>
        <li><a href="dashboard.php" class="sb-link"><i class="bi bi-grid-1x2"></i> Dashboard</a></li>
        <li class="sb-label">Pembayaran</li>
        <li>
            <a class="sb-link open" data-bs-toggle="collapse" data-bs-target="#sub-spp" aria-expanded="true">
                <i class="bi bi-wallet2"></i> SPP <i class="bi bi-chevron-down chev"></i>
            </a>
            <ul class="sb-sub collapse show" id="sub-spp">
                <li><a href="bayar_spp.php"         class="sb-sub-item <?= $current_page=='bayar_spp.php'?'active':'' ?>">Pembayaran SPP</a></li>
                <li><a href="status_pembayaran.php" class="sb-sub-item <?= $current_page=='status_pembayaran.php'?'active':'' ?>">Riwayat Pembayaran</a></li>
            </ul>
        </li>
    </ul>
</aside>

<!-- MAIN -->
<main id="main">

    <div class="pg-header">
        <h1>Profil Saya</h1>
        <nav><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="dashboard.php"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item active">Profil</li>
        </ol></nav>
    </div>

    <form method="POST" enctype="multipart/form-data" id="formProfile" onsubmit="return validateForm()">

        <!-- HERO PROFILE CARD -->
        <div class="profile-hero">
            <div class="hero-inner">
                <div class="hero-photo-wrap">
                    <img src="<?= $foto_profil ?>" alt="<?= htmlspecialchars($nama) ?>" class="hero-photo" id="heroPhoto">
                    <div class="hero-photo-btn hidden" id="heroPhotoBtn" title="Ganti foto">
                        <i class="bi bi-camera"></i>
                        <input type="file" name="foto" id="inputFoto" accept="image/jpeg,image/jpg,image/png,image/gif,image/webp" onchange="previewImage(this)" disabled>
                    </div>
                </div>
                <div class="hero-info">
                    <div class="hero-name"><?= htmlspecialchars($nama) ?></div>
                    <div class="hero-meta">
                        <span class="hero-badge"><i class="bi bi-mortarboard-fill"></i> <?= htmlspecialchars($tampil_kelas) ?></span>
                        <span class="hero-badge"><i class="bi bi-person-badge"></i> <?= htmlspecialchars($siswa['nisn'] ?? '-') ?></span>
                        <span class="hero-badge gold"><i class="bi bi-patch-check-fill"></i> <?= $status_siswa_tampil ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- DATA SISWA CARD -->
        <div class="bio-card">
            <div class="bio-card-head">
                <div class="bio-card-title"><i class="bi bi-person-lines-fill" style="color:var(--info)"></i> Data Siswa</div>
            </div>
            <div class="bio-card-body">
                <div class="form-grid">
                    <div class="fg-item">
                        <div class="fg-label">Nama Lengkap</div>
                        <div class="readonly-val"><?= htmlspecialchars($nama) ?></div>
                    </div>
                    <div class="fg-item">
                        <div class="fg-label">Jenis Kelamin</div>
                        <div class="readonly-val"><?= $jenis_kelamin_tampil ?></div>
                    </div>
                    <div class="fg-item">
                        <div class="fg-label">NISN</div>
                        <div class="readonly-val"><?= htmlspecialchars($siswa['nisn'] ?? '-') ?></div>
                    </div>
                    <div class="fg-item">
                        <div class="fg-label">Kelas</div>
                        <div class="readonly-val"><?= htmlspecialchars($tampil_kelas) ?></div>
                    </div>
                    <div class="fg-item">
                        <div class="fg-label">Status Siswa</div>
                        <div class="readonly-val"><?= $status_siswa_tampil ?></div>
                    </div>
                    <div class="fg-item">
                        <div class="fg-label">Tahun Ajaran</div>
                        <div class="readonly-val"><?= htmlspecialchars($nama_tahun_ajaran) ?></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- DATA INFORMASI LENGKAP CARD -->
        <div class="bio-card">
            <div class="bio-card-head">
                <div class="bio-card-title"><i class="bi bi-journal-text" style="color:var(--accent)"></i> Data Informasi</div>
                <button type="button" class="btn-act edit" id="btnEdit" onclick="toggleEdit()">
                    <i class="bi bi-pencil-square"></i> Edit
                </button>
            </div>

            <!-- Tabs -->
            <div class="bio-tabs">
                <button type="button" class="bio-tab active" onclick="switchTab(event,'tab-biodata')">Biodata</button>
                <button type="button" class="bio-tab" onclick="switchTab(event,'tab-ortu')">Orang Tua & Wali</button>
            </div>

            <!-- Tab Biodata -->
            <div id="tab-biodata" class="bio-tab-content active">
                <div class="form-grid">

                    <div class="fg-item">
                        <div class="fg-label">Tempat Lahir <span class="req">*</span></div>
                        <input name="tempat_lahir" type="text" class="fg-input" id="inputTempatLahir"
                               value="<?= htmlspecialchars($siswa['tempat_lahir'] ?? '') ?>" readonly required>
                    </div>

                    <div class="fg-item">
                        <div class="fg-label">Tanggal Lahir <span class="req">*</span></div>
                        <input name="tgl_lahir" type="date" class="fg-input" id="inputTglLahir"
                               value="<?= htmlspecialchars($siswa['tgl_lahir'] ?? '') ?>" readonly required>
                    </div>

                    <div class="fg-item">
                        <div class="fg-label">No. WhatsApp Siswa</div>
                        <input name="no_telp" type="text" class="fg-input" id="inputNoTelp"
                               value="<?= htmlspecialchars($siswa['no_telp'] ?? '') ?>" readonly>
                    </div>

                    <div class="fg-item">
                        <div class="fg-label">Username</div>
                        <div class="readonly-val"><?= htmlspecialchars($siswa['username'] ?? '-') ?></div>
                    </div>

                </div>

                <div style="margin-top:16px;">
                    <div class="fg-item">
                        <div class="fg-label">Alamat</div>
                        <textarea name="alamat" class="fg-textarea" id="inputAlamat" rows="3" readonly><?= htmlspecialchars($siswa['alamat'] ?? '') ?></textarea>
                    </div>
                </div>
            </div>

            <!-- Tab Orang Tua -->
            <div id="tab-ortu" class="bio-tab-content">
                <div class="form-grid">
                    <div class="fg-item">
                        <div class="fg-label"><i class="bi bi-person" style="color:var(--info)"></i> Nama Ayah</div>
                        <div class="readonly-val"><?= htmlspecialchars($nama_ayah) ?></div>
                    </div>
                    <div class="fg-item">
                        <div class="fg-label"><i class="bi bi-person" style="color:var(--danger)"></i> Nama Ibu Kandung</div>
                        <div class="readonly-val"><?= htmlspecialchars($nama_ibu) ?></div>
                    </div>
                    <div class="fg-item">
                        <div class="fg-label">Pekerjaan Ayah</div>
                        <div class="readonly-val"><?= htmlspecialchars($pekerjaan_ayah) ?></div>
                    </div>
                    <div class="fg-item">
                        <div class="fg-label">Pekerjaan Ibu</div>
                        <div class="readonly-val"><?= htmlspecialchars($pekerjaan_ibu) ?></div>
                    </div>
                    <div class="fg-item">
                        <div class="fg-label"><i class="bi bi-person-check" style="color:var(--warning)"></i> Nama Wali</div>
                        <div class="readonly-val"><?= htmlspecialchars($nama_wali) ?></div>
                    </div>
                    <div class="fg-item">
                        <div class="fg-label"><i class="bi bi-telephone-fill" style="color:var(--success)"></i> No. WhatsApp Orang Tua</div>
                        <div class="readonly-val"><?= htmlspecialchars($no_telp_ortu) ?></div>
                    </div>
                </div>
            </div>

            <!-- Tombol Aksi -->
            <div class="btn-row">
                <a href="dashboard.php" class="btn-act"><i class="bi bi-arrow-left"></i> Kembali</a>
                <button type="button" class="btn-act danger edit-only" id="btnBatal" onclick="toggleEdit()">
                    <i class="bi bi-x-circle"></i> Batal
                </button>
                <button type="submit" name="update_profile" class="btn-act success edit-only" id="btnSimpan">
                    <i class="bi bi-save"></i> Simpan
                </button>
            </div>
        </div>

    </form>
</main>

<footer id="footer">
    &copy; <?= date('Y') ?> &nbsp;&mdash;&nbsp; <strong>MA Ma'arif Cilageni Kadungora</strong>. All Rights Reserved.
</footer>

<script src="../assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../assets/js/main.js"></script>
<script>
// ── SIDEBAR TOGGLE ──
const toggleBtn = document.getElementById('toggleSidebar');
const overlay   = document.getElementById('sidebarOverlay');
const MOBILE    = () => window.innerWidth <= 768;

(function initSidebar() {
    if (!MOBILE() && localStorage.getItem('sb_closed') === '1') {
        document.body.classList.add('sb-closed');
    }
})();

toggleBtn.addEventListener('click', () => {
    if (MOBILE()) {
        document.body.classList.toggle('sb-open');
    } else {
        document.body.classList.toggle('sb-closed');
        localStorage.setItem('sb_closed', document.body.classList.contains('sb-closed') ? '1' : '0');
    }
});
overlay.addEventListener('click', () => { document.body.classList.remove('sb-open'); });
window.addEventListener('resize', () => {
    if (!MOBILE()) document.body.classList.remove('sb-open');
    else document.body.classList.remove('sb-closed');
});

// ── TABS ──
function switchTab(event, tabId) {
    document.querySelectorAll('.bio-tab').forEach(t => t.classList.remove('active'));
    event.currentTarget.classList.add('active');
    document.querySelectorAll('.bio-tab-content').forEach(c => c.classList.remove('active'));
    document.getElementById(tabId).classList.add('active');
}

// ── EDIT MODE ──
let isEdit = false;
function toggleEdit() {
    isEdit = !isEdit;
    const inputs  = ['inputTempatLahir','inputTglLahir','inputNoTelp'];
    const textarea = document.getElementById('inputAlamat');
    const editEls = document.querySelectorAll('.edit-only');
    const btnEdit = document.getElementById('btnEdit');
    const heroBtn = document.getElementById('heroPhotoBtn');
    const fotoInput = document.getElementById('inputFoto');

    if (isEdit) {
        inputs.forEach(id => {
            const el = document.getElementById(id);
            el.removeAttribute('readonly');
            el.classList.add('editable');
        });
        textarea.removeAttribute('readonly');
        textarea.classList.add('editable');
        fotoInput.removeAttribute('disabled');
        heroBtn.classList.remove('hidden');
        editEls.forEach(el => el.style.display = 'inline-flex');
        btnEdit.innerHTML = '<i class="bi bi-pencil-square"></i> Mode Edit';
        btnEdit.style.opacity = '.5';
    } else {
        inputs.forEach(id => {
            const el = document.getElementById(id);
            el.setAttribute('readonly', true);
            el.classList.remove('editable');
        });
        textarea.setAttribute('readonly', true);
        textarea.classList.remove('editable');
        fotoInput.setAttribute('disabled', true);
        fotoInput.value = '';
        heroBtn.classList.add('hidden');
        editEls.forEach(el => el.style.display = 'none');
        btnEdit.innerHTML = '<i class="bi bi-pencil-square"></i> Edit';
        btnEdit.style.opacity = '1';
        document.getElementById('heroPhoto').src = '<?= addslashes($foto_profil) ?>';
    }
}

// ── PREVIEW FOTO ──
function formatSize(b) {
    const k = 1024, s = ['B','KB','MB'];
    const i = Math.floor(Math.log(b) / Math.log(k));
    return (b / Math.pow(k, i)).toFixed(1) + ' ' + s[i];
}

function previewImage(input) {
    if (!input.files || !input.files[0]) return;
    const file = input.files[0];
    if (file.size > 2 * 1024 * 1024) {
        Swal.fire({ icon:'error', title:'File terlalu besar!', text:'Maksimal 2MB. Ukuran file: ' + formatSize(file.size), confirmButtonColor:'#e74c6b' });
        input.value = ''; return;
    }
    const allowed = ['image/jpeg','image/jpg','image/png','image/gif','image/webp'];
    if (!allowed.includes(file.type)) {
        Swal.fire({ icon:'error', title:'Format tidak valid!', text:'Gunakan JPG, PNG, GIF, atau WebP.', confirmButtonColor:'#e74c6b' });
        input.value = ''; return;
    }
    const reader = new FileReader();
    reader.onload = e => {
        document.getElementById('heroPhoto').src = e.target.result;
        Swal.fire({ icon:'success', title:'Foto dipilih!', text:file.name + ' (' + formatSize(file.size) + ')', toast:true, position:'top-end', showConfirmButton:false, timer:2000 });
    };
    reader.readAsDataURL(file);
}

// ── VALIDATE ──
function validateForm() {
    const tl = document.getElementById('inputTempatLahir').value.trim();
    const td = document.getElementById('inputTglLahir').value.trim();
    if (!tl || !td) {
        Swal.fire({ icon:'warning', title:'Perhatian!', text:'Tempat Lahir dan Tanggal Lahir wajib diisi.', confirmButtonColor:'#1a2e4a' });
        return false;
    }
    const btn = document.getElementById('btnSimpan');
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Menyimpan...';
    btn.classList.add('disabled');
    return true;
}

// ── SWEETALERT RESULT ──
document.addEventListener('DOMContentLoaded', () => {
    <?php if ($status_update === 'success'): ?>
    Swal.fire({ icon:'success', title:'Berhasil!', text:'Data profil berhasil diperbarui.', showConfirmButton:false, timer:2000 })
        .then(() => window.location.href = 'biodata.php');
    <?php elseif ($status_update === 'error'): ?>
    Swal.fire({ icon:'error', title:'Gagal!', text:'<?= addslashes($error_msg ?? "Terjadi kesalahan.") ?>', confirmButtonColor:'#1a2e4a' });
    <?php endif; ?>
});
</script>
</body>
</html>