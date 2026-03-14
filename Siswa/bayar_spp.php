<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'siswa') {
    header("Location: ../auth/login.php");
    exit;
}

include "../config/koneksi.php";

$current_page = basename($_SERVER['PHP_SELF']);
$id_user = $_SESSION['id_user'];

/* ── DATA SISWA ── */
$siswa = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM siswa WHERE id_user='$id_user' LIMIT 1"));
if (!$siswa) { echo "<script>alert('Data tidak ditemukan');location='../auth/logout.php';</script>"; exit; }

$id_siswa    = $siswa['id_siswa'];
$nama        = $siswa['nama_lengkap'];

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

/* ── NOMINAL SPP ── */
$sppData    = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT s.nominal FROM spp s JOIN siswa si ON si.kelas=s.kelas WHERE si.id_siswa='$id_siswa' LIMIT 1"));
$nominalSPP = $sppData ? (int)$sppData['nominal'] : 75000;

/* ── TAHUN AJARAN ── */
$ta = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM tahun_ajaran WHERE status='aktif' LIMIT 1"));
if (!$ta) die("Tahun ajaran aktif tidak ditemukan");
$id_tahun          = $ta['id_tahun'];
$nama_tahun_ajaran = $ta['tahun_ajaran'];

/* ── DATA PEMBAYARAN ── */
$bulanList = ["Juli","Agustus","September","Oktober","November","Desember","Januari","Februari","Maret","April","Mei","Juni"];
$mapBulan  = [7=>0,8=>1,9=>2,10=>3,11=>4,12=>5,1=>6,2=>7,3=>8,4=>9,5=>10,6=>11];
$indexBulanSekarang = $mapBulan[(int)date('n')] ?? 11;

$q = mysqli_query($koneksi, "SELECT bulan, status, tanggal FROM pembayaran WHERE id_siswa='$id_siswa' AND id_tahun='$id_tahun' ORDER BY id_pembayaran ASC");
$dataBayar = [];
while ($r = mysqli_fetch_assoc($q)) $dataBayar[$r['bulan']] = $r;

/* ── LOGIKA LOCK ── */
$bulanWajibBayar = ""; $sedangProses = false; $pesanKunciMasaDepan = false;
foreach ($bulanList as $key => $b) {
    $st = strtoupper(trim($dataBayar[$b]['status'] ?? 'BELUM'));
    if ($st === 'MENUNGGU') $sedangProses = true;
    if ($bulanWajibBayar === "" && $st !== 'LUNAS' && $st !== 'MENUNGGU') {
        if ($key <= $indexBulanSekarang) $bulanWajibBayar = $b;
        else $pesanKunciMasaDepan = true;
    }
}

/* ── NOTIFIKASI ── */
$bulanIniStr    = $bulanList[$indexBulanSekarang];
$hariIni        = (int)date('d');
$jatuhTempo     = 10;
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

/* ── REKENING ── */
$rekening = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM rekening_sekolah LIMIT 1"));

/* ── BANK LOGO MAP ── */
$bankLogoMap = [
    'bri'       => ['domain'=>'bri.co.id',         'bg'=>'#003d8e', 'accent'=>'#f5a623'],
    'bni'       => ['domain'=>'bni.co.id',         'bg'=>'#f47920', 'accent'=>'#ffffff'],
    'bca'       => ['domain'=>'bca.co.id',         'bg'=>'#005baa', 'accent'=>'#ffffff'],
    'mandiri'   => ['domain'=>'bankmandiri.co.id', 'bg'=>'#003087', 'accent'=>'#fbbf00'],
    'bsi'       => ['domain'=>'bankbsi.co.id',     'bg'=>'#1d8348', 'accent'=>'#ffffff'],
    'btn'       => ['domain'=>'btn.co.id',         'bg'=>'#f7941d', 'accent'=>'#ffffff'],
    'permata'   => ['domain'=>'permatabank.com',   'bg'=>'#e31837', 'accent'=>'#ffffff'],
    'cimb'      => ['domain'=>'cimbniaga.co.id',   'bg'=>'#c8102e', 'accent'=>'#ffffff'],
    'danamon'   => ['domain'=>'danamon.co.id',     'bg'=>'#e31837', 'accent'=>'#ffffff'],
    'mega'      => ['domain'=>'bankmega.com',      'bg'=>'#003087', 'accent'=>'#ffffff'],
    'ocbc'      => ['domain'=>'ocbc.id',           'bg'=>'#e31837', 'accent'=>'#ffffff'],
    'muamalat'  => ['domain'=>'bankmuamalat.co.id','bg'=>'#00703c', 'accent'=>'#ffffff'],
];

$bankInfo = null;
if ($rekening) {
    $namaBankLower = strtolower($rekening['nama_bank']);
    foreach ($bankLogoMap as $key => $info) {
        if (str_contains($namaBankLower, $key)) {
            $bankInfo = $info;
            $bankInfo['logo_url'] = 'https://logo.clearbit.com/' . $info['domain'];
            break;
        }
    }
    if (!$bankInfo) {
        $bankInfo = ['bg'=>'#1a2e4a','accent'=>'#c9a84c','logo_url'=>''];
    }
}

/* ── PROSES BAYAR ── */
$swalType = ""; $swalTitle = ""; $swalText = "";
if (isset($_POST['bayar'])) {
    $bulanInput = $_POST['bulan'] ?? '';
    $indexInput = array_search($bulanInput, $bulanList);

    if ($sedangProses) {
        $swalType = "error"; $swalTitle = "Gagal!"; $swalText = "Masih ada pembayaran yang menunggu verifikasi.";
    } elseif ($bulanInput !== $bulanWajibBayar) {
        $swalType = ($indexInput > $indexBulanSekarang) ? "error" : "warning";
        $swalTitle = ($indexInput > $indexBulanSekarang) ? "Belum Dibuka!" : "Tidak Urut!";
        $swalText  = ($indexInput > $indexBulanSekarang) ? "Pembayaran bulan $bulanInput belum dibuka oleh Staff TU." : "Harap bayar bulan $bulanWajibBayar terlebih dahulu.";
    } elseif (!isset($_FILES['bukti']) || $_FILES['bukti']['error'] !== 0) {
        $swalType = "warning"; $swalTitle = "Bukti Gagal!"; $swalText = "File bukti rusak atau terlalu besar.";
    } else {
        $folder = "../assets/img/bukti/";
        if (!is_dir($folder)) mkdir($folder, 0777, true);
        $ext = strtolower(pathinfo($_FILES['bukti']['name'], PATHINFO_EXTENSION));
        $namaFile = time() . "_" . $id_siswa . "." . $ext;
        if (!in_array($ext, ['jpg','jpeg','png'])) {
            $swalType = "error"; $swalTitle = "Format Salah!"; $swalText = "Hanya JPG, JPEG, atau PNG.";
        } elseif (move_uploaded_file($_FILES['bukti']['tmp_name'], $folder . $namaFile)) {
            $stmt = $koneksi->prepare("INSERT INTO pembayaran (id_siswa, id_tahun, bulan, jumlah_bayar, bukti_transfer, status, tanggal) VALUES (?, ?, ?, ?, ?, 'MENUNGGU', NOW())");
            $stmt->bind_param("iisds", $id_siswa, $id_tahun, $bulanInput, $nominalSPP, $namaFile);
            if ($stmt->execute()) {
                $swalType = "success"; $swalTitle = "Berhasil!"; $swalText = "Bukti terkirim. Menunggu verifikasi admin.";
            } else {
                $swalType = "error"; $swalTitle = "Database Error!"; $swalText = "Gagal menyimpan data.";
            }
        } else {
            $swalType = "error"; $swalTitle = "Upload Gagal!"; $swalText = "Izin folder bermasalah.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Pembayaran SPP | SPP MA Ma'arif</title>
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
        --bank-bg:<?= $bankInfo['bg'] ?? '#1a2e4a' ?>;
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
        width: 100%;
    }
    .hd-left { display: flex; align-items: center; gap: 10px; min-width: 0; flex: 1; }
    .hd-toggle {
        color: rgba(255,255,255,.65); font-size: 1.3rem;
        cursor: pointer; transition: color .2s; flex-shrink: 0;
        padding: 4px;
    }
    .hd-toggle:hover { color: var(--accent); }
    .hd-title {
        font-family: 'Playfair Display', serif;
        font-size: .95rem; font-weight: 700; color: rgba(255,255,255,.75);
        white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
    }
    .hd-title em { color: var(--accent); font-style: normal; }

    .hd-right { display: flex; align-items: center; gap: 6px; flex-shrink: 0; }
    .hd-notif-btn {
        width: 36px; height: 36px; border-radius: 9px;
        background: transparent; border: none;
        display: flex; align-items: center; justify-content: center;
        color: rgba(255,255,255,.75); font-size: 1.1rem;
        cursor: pointer; transition: all .2s; position: relative;
        flex-shrink: 0;
    }
    .hd-notif-btn:hover { color: var(--accent); }
    .hd-notif-count {
        position: absolute; top: -4px; right: -4px;
        min-width: 17px; height: 17px; border-radius: 9px;
        color: #fff; font-size: .62rem; font-weight: 800;
        display: flex; align-items: center; justify-content: center;
        padding: 0 3px; border: 2px solid var(--primary);
    }
    .hd-notif-count.ok { background: var(--success); }
    .hd-notif-count.info { background: var(--info); }
    .hd-notif-count.warn { background: var(--warning); }
    .hd-notif-count.danger { background: var(--danger); }
    .hd-notif-count.lock { background: var(--text-muted); }

    .notif-dropdown {
        min-width: 290px; width: min(310px, calc(100vw - 20px));
        border: 1px solid var(--border); border-radius: 13px;
        box-shadow: 0 10px 36px rgba(26,46,74,.16);
        padding: 0; margin-top: 8px !important; overflow: hidden;
        right: 0 !important; left: auto !important;
    }
    .notif-dd-head {
        padding: 11px 15px; border-bottom: 1px solid var(--border);
        font-size: .8rem; font-weight: 700; color: var(--primary);
        background: var(--surface);
    }
    .notif-item {
        display: flex; align-items: flex-start; gap: 10px;
        padding: 11px 15px; border-bottom: 1px solid var(--border);
        transition: background .15s;
    }
    .notif-item:last-child { border-bottom: none; }
    .notif-item:hover { background: var(--surface); }
    .notif-item-icon {
        width: 34px; height: 34px; border-radius: 9px;
        display: flex; align-items: center; justify-content: center;
        font-size: .95rem; flex-shrink: 0;
    }
    .notif-item-icon.ok { background: #edfaf4; color: var(--success); }
    .notif-item-icon.info { background: #eff6ff; color: var(--info); }
    .notif-item-icon.warn { background: #fef9ec; color: var(--warning); }
    .notif-item-icon.danger { background: #fff0f3; color: var(--danger); }
    .notif-item-icon.lock { background: #f3f4f6; color: var(--text-muted); }
    .notif-item-text h5 { font-size: .8rem; font-weight: 700; color: var(--text-main); margin-bottom: 2px; }
    .notif-item-text p { font-size: .73rem; color: var(--text-muted); margin: 0; line-height: 1.4; }

    .hd-profile {
        display: flex; align-items: center; gap: 8px;
        padding: 4px 6px 4px 4px; border-radius: 9px;
        background: transparent; border: none;
        cursor: pointer; text-decoration: none; transition: all .2s;
        flex-shrink: 0;
    }
    .hd-profile:hover { background: rgba(255,255,255,.1); }
    .hd-profile img {
        width: 29px; height: 29px; border-radius: 7px;
        object-fit: cover; border: 1.5px solid var(--accent);
    }
    .hd-pname { font-size: .8rem; font-weight: 600; color: #fff; line-height: 1.2; }
    .hd-prole { font-size: .68rem; color: rgba(255,255,255,.5); }
    .hd-profile .bi-chevron-down { color: rgba(255,255,255,.4); font-size: .7rem; }

    .dd-profile-menu {
        min-width: 200px; border: 1px solid var(--border);
        border-radius: 13px; box-shadow: 0 10px 36px rgba(26,46,74,.16);
        padding: 8px; margin-top: 8px !important;
        right: 0 !important; left: auto !important;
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

    /* === LOGO DI SIDEBAR === */
    .sb-logo {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        text-decoration: none;
        padding: 20px;
        width: 100%;
    }
    .sb-logo img {
        width: 90px;
        height: auto;
        margin-bottom: 10px;
    }
    .sb-logo-text { min-width: 0; }
    .sb-logo-text span {
        display: block;
        font-family: 'Playfair Display', serif;
        font-size: .95rem; font-weight: 700;
        color: var(--primary);
        white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
        line-height: 1.3;
    }
    .sb-logo-text em { color: var(--accent); font-style: normal; }
    .sb-logo-text small {
        font-size: .67rem; color: var(--text-muted); font-weight: 500;
        display: block; margin-top: 1px;
    }

    .sb-label {
        font-size: .66rem; font-weight: 700; letter-spacing: 1.2px;
        text-transform: uppercase; color: var(--text-muted);
        padding: 12px 10px 5px;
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

    /* Sidebar overlay */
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
        body.sb-closed #sidebar { transform: translateX(-100%); }
        body.sb-closed #main { margin-left: 0 !important; }
        body.sb-closed #footer { margin-left: 0 !important; }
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
    .breadcrumb { background: none; padding: 0; margin: 0; flex-wrap: nowrap; }
    .breadcrumb-item, .breadcrumb-item a { font-size: .77rem; color: var(--text-muted); text-decoration: none; }
    .breadcrumb-item a:hover { color: var(--accent); }
    .breadcrumb-item.active { color: var(--accent); font-weight: 600; }
    .breadcrumb-item + .breadcrumb-item::before { color: var(--border); }

    /* === BANK CARD === */
    .bank-card-wrap { margin-bottom: 16px; perspective: 1000px; }
    .bank-card {
        background: linear-gradient(135deg, var(--bank-bg) 0%, color-mix(in srgb, var(--bank-bg) 70%, black) 100%);
        border-radius: 18px; padding: 22px 24px;
        box-shadow: 0 12px 32px rgba(0,0,0,.28);
        position: relative; overflow: hidden;
        animation: fadeUp .4s ease both;
    }
    .bank-card .bc-circle1 { position: absolute; width: 180px; height: 180px; border-radius: 50%; background: rgba(255,255,255,.06); top: -50px; right: -40px; pointer-events: none; }
    .bank-card .bc-circle2 { position: absolute; width: 110px; height: 110px; border-radius: 50%; background: rgba(255,255,255,.04); bottom: -30px; left: -20px; pointer-events: none; }
    .bank-card .bc-stripe { position: absolute; top: 0; left: 0; right: 0; height: 3px; background: linear-gradient(90deg,transparent,rgba(255,255,255,.3),transparent); pointer-events: none; }
    .bank-logo-wrap { display: flex; align-items: center; gap: 12px; margin-bottom: 18px; position: relative; z-index: 1; }
    .bank-logo-container { position: relative; width: 52px; height: 52px; flex-shrink: 0; }
    .bank-logo-img { width: 52px; height: 52px; border-radius: 12px; background: #fff; padding: 6px; object-fit: contain; box-shadow: 0 4px 14px rgba(0,0,0,.25); display: block; }
    .bank-logo-fallback {
        width: 52px; height: 52px; border-radius: 12px;
        background: rgba(255,255,255,.15); border: 1.5px solid rgba(255,255,255,.25);
        display: flex; align-items: center; justify-content: center;
        font-family: 'Playfair Display', serif; font-size: .75rem; font-weight: 700;
        color: #fff; letter-spacing: .5px; text-align: center; line-height: 1.2;
    }
    .bank-name-block .bc-label { font-size: .66rem; color: rgba(255,255,255,.55); letter-spacing: .8px; text-transform: uppercase; margin-bottom: 3px; }
    .bank-name-block .bc-name { font-family: 'Playfair Display', serif; font-size: 1.05rem; font-weight: 700; color: #fff; }
    .bc-chip { display: flex; align-items: center; gap: 10px; margin-bottom: 14px; position: relative; z-index: 1; }
    .bc-chip-icon { width: 36px; height: 28px; border-radius: 5px; background: linear-gradient(135deg,#d4ac0d,#f7dc6f); display: flex; align-items: center; justify-content: center; }
    .bc-chip-icon::before { content: ''; width: 24px; height: 18px; border-radius: 3px; border: 1.5px solid rgba(0,0,0,.15); background: linear-gradient(135deg,#e8c840,#f7dc6f); display: block; }
    .bc-norek { font-family: 'Courier New', monospace; font-size: 1.3rem; letter-spacing: 2.5px; font-weight: 800; color: #fff; text-shadow: 0 1px 3px rgba(0,0,0,.3); }
    .bc-footer { display: flex; align-items: center; justify-content: space-between; position: relative; z-index: 1; }
    .bc-an-label { font-size: .65rem; color: rgba(255,255,255,.5); margin-bottom: 2px; text-transform: uppercase; letter-spacing: .6px; }
    .bc-an-name { font-size: .87rem; font-weight: 700; color: #fff; }
    .btn-copy {
        background: rgba(255,255,255,.15); border: 1px solid rgba(255,255,255,.3);
        color: #fff; border-radius: 9px; padding: 7px 14px; font-size: .76rem; font-weight: 700;
        cursor: pointer; transition: all .2s; display: flex; align-items: center; gap: 6px;
        backdrop-filter: blur(6px);
    }
    .btn-copy:hover { background: rgba(255,255,255,.28); transform: translateY(-1px); }
    .btn-copy.copied { background: rgba(45,189,110,.35); border-color: rgba(45,189,110,.5); }

    /* === FORM CARD === */
    .form-card {
        background: var(--card-bg); border: 1px solid var(--border);
        border-radius: 14px; box-shadow: 0 2px 14px rgba(26,46,74,.06);
        padding: 22px; animation: fadeUp .4s ease both;
    }
    .form-card-title {
        font-family: 'Playfair Display', serif; font-size: .92rem; font-weight: 700;
        color: var(--primary); display: flex; align-items: center; gap: 8px;
        margin-bottom: 18px; padding-bottom: 14px; border-bottom: 1px solid var(--border);
    }
    .fc-label { font-size: .74rem; font-weight: 700; color: var(--text-muted); margin-bottom: 6px; text-transform: uppercase; letter-spacing: .5px; display: block; }
    .fc-select {
        border: 1.5px solid var(--border); border-radius: 9px; height: 42px;
        font-size: .84rem; color: var(--text-main); padding: 0 13px;
        font-family: 'Plus Jakarta Sans', sans-serif; background: #fff; width: 100%;
        transition: border-color .18s; appearance: none;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 16 16'%3E%3Cpath fill='%237a84a0' d='M7.247 11.14 2.451 5.658C1.885 5.013 2.345 4 3.204 4h9.592a1 1 0 0 1 .753 1.659l-4.796 5.48a1 1 0 0 1-1.506 0z'/%3E%3C/svg%3E");
        background-repeat: no-repeat; background-position: calc(100% - 13px) center; padding-right: 34px;
    }
    .fc-select:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(26,46,74,.1); outline: none; }
    .fc-select:disabled { background: var(--surface); color: var(--text-muted); cursor: not-allowed; }

    .nominal-card {
        display: flex; align-items: center; justify-content: space-between;
        background: linear-gradient(135deg,#eff6ff,#dbeafe); border: 1px solid #bfdbfe;
        border-radius: 11px; padding: 13px 16px; margin-top: 10px;
    }
    .nominal-label { font-size: .71rem; font-weight: 700; color: var(--info); text-transform: uppercase; letter-spacing: .5px; margin-bottom: 3px; }
    .nominal-amount { font-size: 1.25rem; font-weight: 800; color: var(--primary); }
    .nominal-sub { font-size: .69rem; color: var(--text-muted); margin-top: 2px; }
    .nominal-icon { font-size: 2.2rem; color: var(--info); opacity: .25; }

    .upload-area {
        border: 2px dashed var(--border); border-radius: 11px; padding: 22px 16px;
        text-align: center; background: var(--surface); cursor: pointer; transition: all .2s; position: relative;
    }
    .upload-area:hover { border-color: var(--primary); background: #f0f4ff; }
    .upload-area.has-file { border-color: var(--success); background: #edfaf4; }
    .upload-area i { font-size: 1.8rem; color: var(--text-muted); margin-bottom: 8px; }
    .upload-area p { font-size: .8rem; color: var(--text-muted); margin: 0; }
    .upload-area input { position: absolute; inset: 0; opacity: 0; cursor: pointer; width: 100%; height: 100%; }
    .upload-area.disabled { opacity: .5; cursor: not-allowed; pointer-events: none; }

    .form-alert { display: flex; align-items: flex-start; gap: 10px; padding: 12px 15px; border-radius: 10px; margin-bottom: 16px; font-size: .82rem; }
    .form-alert.warn { background: #fef9ec; border: 1px solid #fcd34d; color: #92600a; }
    .form-alert.success { background: #edfaf4; border: 1px solid #86efac; color: #166534; }
    .form-alert i { flex-shrink: 0; margin-top: 1px; font-size: .95rem; }

    .bulan-hint { font-size: .77rem; color: var(--info); margin-top: 6px; display: flex; align-items: center; gap: 5px; }

    .btn-row { display: flex; gap: 10px; margin-bottom: 10px; }
    .btn-action {
        display: inline-flex; align-items: center; justify-content: center; gap: 7px;
        height: 40px; padding: 0 18px; border-radius: 9px; font-size: .82rem; font-weight: 700;
        cursor: pointer; transition: all .2s; border: 1.5px solid var(--border);
        text-decoration: none; white-space: nowrap; flex: 1;
    }
    .btn-back { background: var(--surface); color: var(--text-muted); }
    .btn-back:hover { border-color: var(--primary); color: var(--primary); background: #fff; }
    .btn-reset { background: var(--surface); color: var(--danger); border-color: #fca5bc; }
    .btn-reset:hover { background: #fff0f3; border-color: var(--danger); }
    .btn-submit {
        width: 100%; height: 44px; border-radius: 10px; background: var(--primary);
        border: none; color: #fff; font-size: .88rem; font-weight: 700; cursor: pointer;
        transition: all .2s; display: flex; align-items: center; justify-content: center;
        gap: 8px; margin-top: 6px;
    }
    .btn-submit:hover { background: var(--primary-light); box-shadow: 0 4px 14px rgba(26,46,74,.28); }
    .btn-submit:disabled { background: var(--text-muted); cursor: not-allowed; box-shadow: none; }

    /* === STATUS CARD === */
    .status-card {
        background: var(--card-bg); border: 1px solid var(--border);
        border-radius: 14px; box-shadow: 0 2px 14px rgba(26,46,74,.06);
        overflow: hidden; animation: fadeUp .4s .08s ease both; height: 100%;
    }
    .status-card-header {
        padding: 14px 18px; border-bottom: 1px solid var(--border);
        background: var(--surface); display: flex; align-items: center; gap: 8px;
        font-family: 'Playfair Display', serif; font-size: .9rem; font-weight: 700;
        color: var(--primary); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
    }
    .bulan-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 0; }
    .bulan-cell {
        padding: 14px 8px; text-align: center;
        border-right: 1px solid var(--border); border-bottom: 1px solid var(--border);
        transition: background .15s; position: relative;
    }
    .bulan-cell:hover { background: var(--surface); }
    .bulan-cell:nth-child(4n) { border-right: none; }
    .bulan-cell:nth-last-child(-n+4) { border-bottom: none; }
    .bulan-cell.is-wajib { background: rgba(201,168,76,.06); outline: 2px solid var(--accent); outline-offset: -1px; z-index: 1; }
    .bulan-cell.is-locked { opacity: .45; }
    .b-name { font-size: .69rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: .5px; margin-bottom: 6px; }
    .b-icon { width: 30px; height: 30px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 5px; font-size: .8rem; }
    .b-icon.lunas { background: #edfaf4; color: var(--success); }
    .b-icon.menunggu { background: #eff6ff; color: var(--info); }
    .b-icon.ditolak { background: #fff0f3; color: var(--danger); }
    .b-icon.belum { background: var(--surface); color: var(--border); }
    .b-icon.aktif { background: #fef9ec; color: var(--warning); }
    .b-icon.locked { background: #f3f4f6; color: var(--text-muted); }
    .b-lbl { font-size: .63rem; font-weight: 700; }
    .b-lbl.lunas { color: var(--success); }
    .b-lbl.menunggu { color: var(--info); }
    .b-lbl.ditolak { color: var(--danger); }
    .b-lbl.belum { color: var(--border); }
    .b-lbl.aktif { color: var(--warning); }
    .b-lbl.locked { color: var(--text-muted); }
    .wajib-badge { position: absolute; top: 4px; right: 4px; width: 7px; height: 7px; border-radius: 50%; background: var(--accent); }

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
    @keyframes pulse { 0%,100% { transform: scale(1); } 50% { transform: scale(1.15); } }
    .pulse-anim { animation: pulse 1.5s infinite; }

    /* ================================================
       TABLET: 769px – 991px
       ================================================ */
    @media (min-width: 769px) and (max-width: 991px) {
        :root { --sidebar-w: 220px; }
    }

    /* ================================================
       MOBILE: ≤ 768px
       ================================================ */
    @media (max-width: 768px) {
        #header { height: 56px; padding: 0 13px; }
        #sidebar { top: 56px; }
        #main { padding: 68px 12px 24px; }
        .sb-logo img { width: 90px; height: auto; object-fit: contain; display: block; margin: 0 auto 10px; }
        .hd-title { display: none; }
        .hd-pname, .hd-prole, .hd-profile .bi-chevron-down { display: none; }
        .hd-profile { padding: 4px; background: transparent; border-color: transparent; gap: 0; }
        .hd-profile img { width: 31px; height: 31px; }
        .pg-header { margin-bottom: 14px; }
        .pg-header h1 { font-size: 1.3rem; }
        .bulan-grid { grid-template-columns: repeat(3, 1fr); }
        .bulan-cell:nth-child(4n) { border-right: 1px solid var(--border); }
        .bulan-cell:nth-child(3n) { border-right: none; }
        .bulan-cell:nth-last-child(-n+4) { border-bottom: 1px solid var(--border); }
        .bulan-cell:nth-last-child(-n+3) { border-bottom: none; }
        .bulan-cell { padding: 9px 3px; }
        .b-name { font-size: .6rem; }
        .b-icon { width: 25px; height: 25px; font-size: .72rem; }
        .b-lbl { font-size: .56rem; }
        .btn-row { gap: 8px; }
        .btn-action { padding: 0 12px; font-size: .79rem; }
    }

    /* ================================================
       SMALL MOBILE: ≤ 420px
       ================================================ */
    @media (max-width: 420px) {
        #main { padding-left: 10px; padding-right: 10px; }
        .pg-header h1 { font-size: 1.15rem; }
        .bulan-grid { grid-template-columns: repeat(3, 1fr) !important; }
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
                <li><div class="dd-head"><h6><?= htmlspecialchars($nama) ?></h6><span>Siswa &mdash; <?= htmlspecialchars($siswa['kelas'] ?? '') ?></span></div></li>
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

    <!-- LOGO DI SIDEBAR -->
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

    <!-- Page Header -->
    <div class="pg-header">
        <h1>Pembayaran SPP</h1>
        <nav><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="dashboard.php"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item active">Pembayaran SPP</li>
        </ol></nav>
    </div>

    <div class="row g-4">

        <!-- KOLOM KIRI -->
        <div class="col-lg-5">

            <!-- BANK CARD -->
            <?php if ($rekening): ?>
            <div class="bank-card-wrap">
                <div class="bank-card">
                    <div class="bc-circle1"></div>
                    <div class="bc-circle2"></div>
                    <div class="bc-stripe"></div>

                    <div class="bank-logo-wrap">
                        <div class="bank-logo-container" id="bankLogoContainer">
                            <div class="bank-logo-fallback" id="bankLogoFallback">
                                <?= strtoupper(substr($rekening['nama_bank'], 0, 3)) ?>
                            </div>
                        </div>
                        <div class="bank-name-block">
                            <div class="bc-label">Transfer ke</div>
                            <div class="bc-name"><?= htmlspecialchars($rekening['nama_bank']) ?></div>
                        </div>
                    </div>

                    <div class="bc-chip">
                        <div class="bc-chip-icon"></div>
                    </div>
                    <div class="bc-norek" id="textRek"><?= htmlspecialchars($rekening['no_rekening']) ?></div>
                    <div style="height:14px;"></div>

                    <div class="bc-footer">
                        <div>
                            <div class="bc-an-label">Atas Nama</div>
                            <div class="bc-an-name"><?= htmlspecialchars($rekening['atas_nama']) ?></div>
                        </div>
                        <button onclick="copyRek()" class="btn-copy" id="btnCopy">
                            <i class="bi bi-clipboard" id="copyIcon"></i>
                            <span id="copyText">Salin</span>
                        </button>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Form Card -->
            <div class="form-card">
                <div class="form-card-title">
                    <i class="bi bi-send-fill" style="color:var(--info);font-size:1rem;"></i>
                    Formulir Pembayaran
                </div>

                <?php if ($sedangProses): ?>
                <div class="form-alert warn"><i class="bi bi-info-circle-fill"></i>
                    <span>Ada pembayaran yang <strong>sedang diverifikasi</strong>. Anda tidak dapat mengirim bukti baru sementara.</span>
                </div>
                <?php elseif ($bulanWajibBayar === "" && !$sedangProses): ?>
                <div class="form-alert success"><i class="bi bi-check-circle-fill"></i>
                    <span><strong>Lunas!</strong> SPP sudah terbayar hingga bulan ini. Pembayaran selanjutnya menunggu jadwal dari TU.</span>
                </div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data" id="formBayar">
                    <div style="margin-bottom:16px;">
                        <label class="fc-label">Pilih Bulan</label>
                        <select name="bulan" id="bulan" class="fc-select" required <?= ($sedangProses || $bulanWajibBayar === "") ? 'disabled' : '' ?>>
                            <option value="">-- Pilih Bulan --</option>
                            <?php foreach ($bulanList as $key => $b):
                                $st = strtoupper(trim($dataBayar[$b]['status'] ?? 'BELUM'));
                                $isDisabled = 'disabled'; $suffix = '';
                                if ($st === 'LUNAS')        { $suffix = ' (Lunas)'; }
                                elseif ($st === 'MENUNGGU') { $suffix = ' (Sedang Proses)'; }
                                elseif ($st === 'DITOLAK')  { $suffix = ' (Ditolak – Upload Ulang)'; if ($b === $bulanWajibBayar) $isDisabled = ''; }
                                elseif ($b === $bulanWajibBayar) { $isDisabled = ''; }
                                else { if ($key > $indexBulanSekarang) $suffix = ' (Belum Dibuka)'; }
                            ?>
                            <option value="<?= $b ?>" <?= $isDisabled ?> <?= ($b === $bulanWajibBayar) ? 'selected' : '' ?>>
                                <?= $b . $suffix ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (!$sedangProses && $bulanWajibBayar !== ""): ?>
                        <div class="bulan-hint"><i class="bi bi-arrow-right-circle-fill"></i> Wajib dibayar: <strong><?= $bulanWajibBayar ?></strong></div>
                        <?php endif; ?>
                        <div class="nominal-card">
                            <div>
                                <div class="nominal-label"><i class="bi bi-tag-fill me-1"></i> Nominal SPP</div>
                                <div class="nominal-amount">Rp <?= number_format($nominalSPP,0,',','.') ?></div>
                                <div class="nominal-sub">per bulan &middot; disesuaikan dengan kelas Anda</div>
                            </div>
                            <i class="bi bi-cash-coin nominal-icon"></i>
                        </div>
                    </div>

                    <div style="margin-bottom:18px;">
                        <label class="fc-label">Bukti Transfer (JPG / PNG)</label>
                        <div class="upload-area <?= ($sedangProses || $bulanWajibBayar === "") ? 'disabled' : '' ?>" id="uploadArea">
                            <i class="bi bi-cloud-arrow-up"></i>
                            <p id="fileName">Klik untuk pilih file bukti transfer</p>
                            <input type="file" name="bukti" id="fileInput" accept="image/*" required
                                   onchange="onFileChange(this)"
                                   <?= ($sedangProses || $bulanWajibBayar === "") ? 'disabled' : '' ?>>
                        </div>
                    </div>

                    <div class="btn-row">
                        <button type="button" onclick="konfirmasiKeluar()" class="btn-action btn-back"><i class="bi bi-arrow-left"></i> Kembali</button>
                        <button type="button" onclick="konfirmasiReset()"  class="btn-action btn-reset"><i class="bi bi-arrow-counterclockwise"></i> Reset</button>
                    </div>
                    <button name="bayar" id="btnSubmit" type="submit" class="btn-submit" <?= ($sedangProses || $bulanWajibBayar === "") ? 'disabled' : '' ?>>
                        <?php if ($sedangProses): ?>
                            <i class="bi bi-lock-fill"></i> Verifikasi Sedang Berjalan
                        <?php else: ?>
                            <i class="bi bi-send-fill"></i> Kirim Konfirmasi Pembayaran
                        <?php endif; ?>
                    </button>
                </form>
            </div>
        </div>

        <!-- KOLOM KANAN: Status Grid -->
        <div class="col-lg-7">
            <div class="status-card">
                <div class="status-card-header">
                    <i class="bi bi-calendar3-fill" style="color:var(--info);font-size:.95rem;flex-shrink:0;"></i>
                    Status SPP TA <?= htmlspecialchars($nama_tahun_ajaran) ?>
                </div>
                <div class="bulan-grid">
                    <?php foreach ($bulanList as $idx => $b):
                        $st = strtoupper(trim($dataBayar[$b]['status'] ?? 'BELUM'));
                        $isWajib  = ($b === $bulanWajibBayar && !$sedangProses);
                        $isFuture = ($idx > $indexBulanSekarang && $st === 'BELUM');
                        $isAktif  = ($idx === $indexBulanSekarang && $st === 'BELUM');
                        if ($st === 'LUNAS')          { $cls='lunas';    $ico='bi-check-lg'; $lbl='Lunas'; }
                        elseif ($st === 'MENUNGGU')   { $cls='menunggu'; $ico='bi-hourglass-split'; $lbl='Proses'; }
                        elseif ($st === 'DITOLAK')    { $cls='ditolak';  $ico='bi-x-lg'; $lbl='Ditolak'; }
                        elseif ($isFuture)            { $cls='locked';   $ico='bi-lock-fill'; $lbl='Terkunci'; }
                        elseif ($isAktif)             { $cls='aktif';    $ico='bi-circle-fill'; $lbl='Berjalan'; }
                        else                          { $cls='belum';    $ico='bi-dash'; $lbl='-'; }
                    ?>
                    <div class="bulan-cell <?= $isWajib?'is-wajib':'' ?> <?= $isFuture?'is-locked':'' ?>">
                        <?php if ($isWajib): ?><div class="wajib-badge"></div><?php endif; ?>
                        <div class="b-name"><?= substr($b,0,3) ?></div>
                        <div class="b-icon <?= $cls ?>"><i class="bi <?= $ico ?>"></i></div>
                        <div class="b-lbl <?= $cls ?>"><?= $lbl ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div style="padding:14px 18px;border-top:1px solid var(--border);display:flex;flex-wrap:wrap;gap:12px;">
                    <?php foreach([['lunas','Lunas'],['menunggu','Proses'],['ditolak','Ditolak'],['aktif','Berjalan'],['locked','Terkunci']] as [$cls,$lbl]): ?>
                    <span style="display:inline-flex;align-items:center;gap:5px;font-size:.72rem;color:var(--text-muted);">
                        <span class="b-icon <?= $cls ?>" style="width:18px;height:18px;font-size:.6rem;"></span> <?= $lbl ?>
                    </span>
                    <?php endforeach; ?>
                    <span style="display:inline-flex;align-items:center;gap:5px;font-size:.72rem;color:var(--text-muted);">
                        <span style="width:7px;height:7px;border-radius:50%;background:var(--accent);display:inline-block;"></span> Wajib Bayar
                    </span>
                </div>
            </div>
        </div>

    </div>
</main>

<footer id="footer">
    &copy; <?= date('Y') ?> &nbsp;&mdash;&nbsp; <strong>MA Ma'arif Cilageni Kadungora</strong>. All Rights Reserved.
</footer>

<script src="../assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../assets/js/main.js"></script>
<script>
// ── BANK LOGO LOADER ──
(function() {
    const bankName = <?= json_encode(strtolower($rekening['nama_bank'] ?? '')) ?>;
    const domain   = <?= json_encode($bankInfo['domain'] ?? '') ?>;
    const fallback = document.getElementById('bankLogoFallback');
    const container = document.getElementById('bankLogoContainer');
    if (!container || !domain) return;

    const sources = [
        'https://logo.clearbit.com/' + domain,
        'https://api.brandfetch.io/v2/brands/' + domain + '/logo',
        'https://icons.bitwarden.net/' + domain + '/icon.png',
        'https://www.google.com/s2/favicons?sz=128&domain=' + domain,
    ];

    let idx = 0;
    function tryNext() {
        if (idx >= sources.length) { fallback.style.display = 'flex'; return; }
        const img = new Image();
        img.onload = function() {
            if (img.naturalWidth < 16 || img.naturalHeight < 16) { idx++; tryNext(); return; }
            img.className = 'bank-logo-img';
            img.alt = bankName;
            container.insertBefore(img, fallback);
            fallback.style.display = 'none';
        };
        img.onerror = function() { idx++; tryNext(); };
        img.src = sources[idx++];
    }
    tryNext();
})();

// ── SIDEBAR TOGGLE ──
const toggleBtn   = document.getElementById('toggleSidebar');
const overlay     = document.getElementById('sidebarOverlay');
const MOBILE      = () => window.innerWidth <= 768;

// Restore sidebar state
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

overlay.addEventListener('click', () => {
    document.body.classList.remove('sb-open');
});

window.addEventListener('resize', () => {
    if (!MOBILE()) {
        document.body.classList.remove('sb-open');
    } else {
        document.body.classList.remove('sb-closed');
    }
});

// ── SWEETALERT2 RESULT ──
<?php if ($swalType): ?>
Swal.fire({
    icon: '<?= $swalType ?>',
    title: '<?= addslashes($swalTitle) ?>',
    text: '<?= addslashes($swalText) ?>',
    confirmButtonColor: '#1a2e4a'
}).then(() => {
    if ('<?= $swalType ?>' === 'success') window.location.href = 'bayar_spp.php';
});
<?php endif; ?>

// ── COPY REKENING ──
function copyRek() {
    const text = document.getElementById('textRek').innerText;
    const btn  = document.getElementById('btnCopy');
    const icon = document.getElementById('copyIcon');
    const lbl  = document.getElementById('copyText');
    navigator.clipboard.writeText(text).then(() => {
        btn.classList.add('copied');
        icon.className = 'bi bi-clipboard-check';
        lbl.textContent = 'Tersalin!';
        setTimeout(() => {
            btn.classList.remove('copied');
            icon.className = 'bi bi-clipboard';
            lbl.textContent = 'Salin';
        }, 2000);
    });
}

// ── UPLOAD FILE ──
let isFormDirty = false;
function onFileChange(input) {
    if (input.files && input.files[0]) {
        document.getElementById('fileName').textContent = input.files[0].name;
        document.getElementById('uploadArea').classList.add('has-file');
        isFormDirty = true;
    }
}

// ── NAVIGASI KELUAR ──
function konfirmasiKeluar() {
    if (isFormDirty) {
        Swal.fire({
            title: 'Batalkan Pembayaran?', text: 'Data yang Anda isi akan hilang.',
            icon: 'warning', showCancelButton: true,
            confirmButtonText: 'Ya, Keluar', cancelButtonText: 'Batal',
            confirmButtonColor: '#e74c6b'
        }).then(r => { if (r.isConfirmed) window.location.href = 'dashboard.php'; });
    } else {
        window.location.href = 'dashboard.php';
    }
}

// ── RESET / REFRESH ──
function konfirmasiReset() {
    Swal.fire({
        title: 'Refresh Halaman?', text: 'Memuat ulang data terbaru dari server.',
        icon: 'info', showCancelButton: true,
        confirmButtonText: 'Ya, Refresh!', cancelButtonText: 'Batal',
        confirmButtonColor: '#1a2e4a'
    }).then(r => {
        if (r.isConfirmed) {
            Swal.fire({
                icon: 'success', title: 'Memperbarui...', timer: 700,
                showConfirmButton: false,
                didClose: () => { isFormDirty = false; window.location.href = 'bayar_spp.php'; }
            });
        }
    });
}

window.addEventListener('beforeunload', e => { if (isFormDirty) { e.preventDefault(); e.returnValue = ''; } });
document.getElementById('formBayar').addEventListener('submit', () => { isFormDirty = false; });
</script>
</body>
</html>