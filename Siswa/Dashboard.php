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
$siswa = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM siswa WHERE id_user='$id_user'"));
if (!$siswa) die("Data siswa tidak ditemukan");

$id_siswa = $siswa['id_siswa'];
$nama     = $siswa['nama_lengkap'];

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

/* ── TAHUN AJARAN AKTIF ── */
$ta = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM tahun_ajaran WHERE status='aktif' LIMIT 1"));
if (!$ta) die("Tahun ajaran aktif tidak ditemukan");
$id_tahun          = $ta['id_tahun'];
$nama_tahun_ajaran = $ta['tahun_ajaran'];

/* ── DATA PEMBAYARAN ── */
$bulanList = ["Juli","Agustus","September","Oktober","November","Desember","Januari","Februari","Maret","April","Mei","Juni"];
$q = mysqli_query($koneksi, "SELECT bulan, status, jumlah_bayar FROM pembayaran WHERE id_siswa='$id_siswa' AND id_tahun='$id_tahun'");

$dataBayar       = [];
$totalBayar      = 0;
$jumlahTransaksi = 0;

while ($r = mysqli_fetch_assoc($q)) {
    $dataBayar[$r['bulan']] = $r;
    if (strtoupper(trim($r['status'])) === 'LUNAS') $totalBayar += $r['jumlah_bayar'];
    $jumlahTransaksi++;
}

/* ── LOGIKA NOTIFIKASI ── */
$mapBulan            = [7=>0,8=>1,9=>2,10=>3,11=>4,12=>5,1=>6,2=>7,3=>8,4=>9,5=>10,6=>11];
$bulanSekarangAngka  = (int)date('n');
$indexBulanSekarang  = $mapBulan[$bulanSekarangAngka] ?? 11;
$bulanIniStr         = $bulanList[$indexBulanSekarang];

$bulanWajibBayar     = "";
$pesanKunciMasaDepan = false;
foreach ($bulanList as $key => $b) {
    $st = strtoupper(trim($dataBayar[$b]['status'] ?? 'BELUM'));
    if ($bulanWajibBayar === "" && $st !== 'LUNAS' && $st !== 'MENUNGGU') {
        if ($key <= $indexBulanSekarang) $bulanWajibBayar = $b;
        else $pesanKunciMasaDepan = true;
    }
}

$hariIni        = (int)date('d');
$jatuhTempo     = 10;
$statusBulanIni = strtoupper(trim($dataBayar[$bulanIniStr]['status'] ?? 'BELUM'));

$notifSiswa = [];
if ($statusBulanIni === 'LUNAS') {
    $notifSiswa[] = ['icon'=>'bi-check-circle-fill','color'=>'ok','judul'=>'SPP Lunas','pesan'=>"SPP bulan $bulanIniStr sudah lunas."];
    if ($pesanKunciMasaDepan)
        $notifSiswa[] = ['icon'=>'bi-lock-fill','color'=>'lock','judul'=>'Belum Dibuka','pesan'=>"Pembayaran bulan depan belum dibuka."];
} elseif ($statusBulanIni === 'MENUNGGU') {
    $notifSiswa[] = ['icon'=>'bi-hourglass-split','color'=>'info','judul'=>'Menunggu Verifikasi','pesan'=>"Pembayaran sedang diproses admin."];
} elseif ($statusBulanIni === 'DITOLAK') {
    $notifSiswa[] = ['icon'=>'bi-x-circle-fill','color'=>'danger','judul'=>'Pembayaran Ditolak','pesan'=>"Upload ulang bukti pembayaran."];
} else {
    if ($hariIni > $jatuhTempo)
        $notifSiswa[] = ['icon'=>'bi-exclamation-triangle-fill','color'=>'danger','judul'=>'Jatuh Tempo!','pesan'=>"Segera bayar SPP $bulanIniStr."];
    else
        $notifSiswa[] = ['icon'=>'bi-info-circle-fill','color'=>'warn','judul'=>'Tagihan SPP','pesan'=>"SPP bulan $bulanIniStr belum dibayar."];
}
$jumlahNotif = count($notifSiswa);

/* Hitung lunas & tunggakan untuk summary */
$jumlahLunas    = count(array_filter($dataBayar, fn($r) => strtoupper(trim($r['status'])) === 'LUNAS'));
$jumlahTunggak  = count(array_filter($bulanList, function($b) use ($dataBayar, $bulanList, $indexBulanSekarang) {
    $idx = array_search($b, $bulanList);
    if ($idx > $indexBulanSekarang) return false;
    $st  = strtoupper(trim($dataBayar[$b]['status'] ?? 'BELUM'));
    return $st !== 'LUNAS' && $st !== 'MENUNGGU';
}));

/* ── CEK APAKAH HALAMAN SPP AKTIF ── */
$sppPages = ['bayar_spp.php', 'status_pembayaran.php'];
$isSppActive = in_array($current_page, $sppPages);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Dashboard Siswa | SPP MA Ma'arif</title>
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
    html { overflow-x: hidden; -webkit-text-size-adjust: 100%; }
    body {
        font-family: 'Plus Jakarta Sans', sans-serif;
        background: var(--surface);
        color: var(--text-main);
        overflow-x: hidden;
        width: 100%;
        max-width: 100vw;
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
        body.sb-closed #main { margin-left: 0; }
        body.sb-closed #footer { margin-left: 0; }
    }

    /* === MAIN === */
    #main {
        margin-left: 0;
        padding: 76px 14px 28px;
        min-height: 100vh;
        width: 100%;
        max-width: 100%;
        overflow-x: hidden;
    }
    @media (min-width: 769px) {
        #main { margin-left: var(--sidebar-w); padding: 80px 26px 28px; }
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

    /* === ALERT BANNER === */
    .dash-alert {
        display: flex; align-items: flex-start; gap: 11px;
        padding: 12px 15px; border-radius: 11px; margin-bottom: 18px;
        font-size: .83rem; font-weight: 500;
        animation: fadeUp .35s ease both;
        width: 100%; word-break: break-word; line-height: 1.5;
    }
    .dash-alert i { font-size: 1.1rem; flex-shrink: 0; margin-top: 1px; }
    .dash-alert.danger { background: #fff0f3; border: 1px solid #fca5bc; color: #9b1c3a; }
    .dash-alert.warning { background: #fef9ec; border: 1px solid #fcd34d; color: #92600a; }

    /* === SUMMARY GRID === */
    .summary-grid {
        display: flex;
        flex-wrap: nowrap;
        gap: 12px;
        margin-bottom: 20px;
        width: 100%;
        align-items: stretch;
        overflow: visible;
    }
    .sum-card {
        background: var(--card-bg); border: 1px solid var(--border);
        border-radius: 13px; padding: 16px 18px;
        display: flex; align-items: center; gap: 11px;
        box-shadow: 0 2px 8px rgba(26,46,74,.05);
        animation: fadeUp .4s ease both;
        transition: transform .2s, box-shadow .2s;
        overflow: hidden;
        white-space: nowrap;
        flex: 0 0 auto;
    }
    .sum-card:nth-child(3) { animation-delay: .12s; }
    .sum-card:hover { transform: translateY(-2px); box-shadow: 0 5px 18px rgba(26,46,74,.1); }
    .sum-icon {
        width: 42px; height: 42px; border-radius: 12px;
        display: flex; align-items: center; justify-content: center;
        font-size: 1.1rem; flex-shrink: 0;
    }
    .sum-icon.green { background: #edfaf4; color: var(--success); }
    .sum-icon.gold { background: #fef9ec; color: var(--accent); }
    .sum-icon.blue { background: #eff6ff; color: var(--info); }
    .sum-icon.red { background: #fff0f3; color: var(--danger); }
    .sum-icon.orange { background: #fff7ed; color: #f97316; }
    .sum-info { min-width: 0; }
    .sum-num { font-size: 1rem; font-weight: 800; color: var(--primary); line-height: 1.2; word-break: break-word; }
    .sum-lbl { font-size: .67rem; color: var(--text-muted); margin-top: 3px; line-height: 1.3; }

    /* === STATUS CARD === */
    .status-section { margin-bottom: 20px; }
    .status-card {
        background: var(--card-bg); border: 1px solid var(--border);
        border-radius: 14px; box-shadow: 0 2px 14px rgba(26,46,74,.06);
        overflow: hidden; animation: fadeUp .4s .1s ease both; width: 100%;
    }
    .status-card-header {
        padding: 14px 18px; border-bottom: 1px solid var(--border);
        background: var(--surface); display: flex; align-items: center; gap: 8px;
        font-family: 'Playfair Display', serif; font-size: .9rem; font-weight: 700;
        color: var(--primary); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
    }
    .status-grid {
        display: grid;
        grid-template-columns: repeat(6, 1fr);
        gap: 0; width: 100%;
        overflow: hidden;
    }
    .bulan-cell {
        padding: 14px 6px; text-align: center;
        border-right: 1px solid var(--border);
        border-bottom: 1px solid var(--border);
        transition: background .15s; min-width: 0;
    }
    .bulan-cell:hover { background: var(--surface); }
    .bulan-cell:nth-child(6n) { border-right: none; }
    .bulan-cell:nth-child(n+7) { border-bottom: none; }
    .bulan-name {
        font-size: .67rem; font-weight: 700; color: var(--text-muted);
        text-transform: uppercase; letter-spacing: .3px; margin-bottom: 6px;
    }
    .bulan-status {
        width: 30px; height: 30px; border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        margin: 0 auto 4px; font-size: .8rem;
    }
    .bulan-status.lunas { background: #edfaf4; color: var(--success); }
    .bulan-status.menunggu { background: #eff6ff; color: var(--info); }
    .bulan-status.ditolak { background: #fff0f3; color: var(--danger); }
    .bulan-status.belum { background: var(--surface); color: var(--border); }
    .bulan-status.belum-aktif { background: #fef9ec; color: var(--warning); }
    .bulan-label { font-size: .62rem; font-weight: 700; }
    .bulan-label.lunas { color: var(--success); }
    .bulan-label.menunggu { color: var(--info); }
    .bulan-label.ditolak { color: var(--danger); }
    .bulan-label.belum { color: var(--border); }
    .bulan-label.belum-aktif { color: var(--warning); }

    /* === FOOTER === */
    #footer {
        margin-left: 0; padding: 13px 14px;
        border-top: 1px solid var(--border);
        text-align: center; font-size: .75rem; color: var(--text-muted);
        background: var(--card-bg);
    }
    #footer strong { color: var(--primary); }
    @media (min-width: 769px) {
        #footer { margin-left: var(--sidebar-w); padding: 15px 26px; }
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
        .summary-grid { grid-template-columns: minmax(140px, 170px) 1fr minmax(140px, 170px); gap: 10px; }
        .status-grid { grid-template-columns: repeat(6, 1fr); }
    }

    /* ================================================
       MOBILE: ≤ 768px
       ================================================ */
    @media (max-width: 768px) {
        #header { height: 56px; padding: 0 13px; }
        #sidebar { top: 56px; }
        #main { padding: 68px 12px 24px; }
        .sb-logo img {
            width: 90px;
            height: auto;
            object-fit: contain;
            display: block;
            margin: 0 auto 10px;
        }
        .hd-title { display: none; }
        .hd-pname, .hd-prole, .hd-profile .bi-chevron-down { display: none; }
        .hd-profile { padding: 4px; background: transparent; border-color: transparent; gap: 0; }
        .hd-profile img { width: 31px; height: 31px; }
        .pg-header { margin-bottom: 14px; }
        .pg-header h1 { font-size: 1.3rem; }
        .dash-alert { padding: 10px 13px; font-size: .79rem; gap: 9px; }
        .summary-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 9px; margin-bottom: 16px;
        }
        .sum-card { flex: none; width: 100%; padding: 13px 11px; gap: 10px; border-radius: 11px; flex-shrink: 1; }
        .sum-card:nth-child(2) { flex: none; }
        .sum-card:last-child { grid-column: 1 / -1; }
        .sum-icon { width: 38px; height: 38px; border-radius: 10px; font-size: 1rem; }
        .sum-num { font-size: .92rem !important; }
        .sum-lbl { font-size: .65rem; }
        .status-grid { grid-template-columns: repeat(4, 1fr) !important; }
        .bulan-cell { border-right: 1px solid var(--border); border-bottom: 1px solid var(--border); }
        .bulan-cell:nth-child(4n) { border-right: none; }
        .bulan-cell:nth-child(n+9) { border-bottom: none; }
        .bulan-cell { padding: 9px 3px; }
        .bulan-name { font-size: .6rem; margin-bottom: 4px; letter-spacing: 0; }
        .bulan-status { width: 25px; height: 25px; font-size: .72rem; margin-bottom: 3px; }
        .bulan-label { font-size: .56rem; }
        .status-card-header { padding: 11px 13px; font-size: .83rem; }
        .action-card { padding: 15px; }
        .action-btn { padding: 11px 12px; gap: 10px; margin-bottom: 8px; }
        .action-btn-icon { width: 34px; height: 34px; font-size: .88rem; }
        .action-btn-title { font-size: .79rem; }
        .action-btn-sub { font-size: .68rem; }
        .content-grid { gap: 14px; }
    }

    /* ================================================
       SMALL MOBILE: ≤ 420px
       ================================================ */
    @media (max-width: 420px) {
        #main { padding-left: 10px; padding-right: 10px; }
        .pg-header h1 { font-size: 1.15rem; }
        .status-grid { grid-template-columns: repeat(3, 1fr) !important; }
        .bulan-cell { border-right: 1px solid var(--border); border-bottom: 1px solid var(--border); }
        .bulan-cell:nth-child(3n) { border-right: none; }
        .bulan-cell:nth-child(n+10) { border-bottom: none; }
        .bulan-cell { padding: 7px 2px; }
        .bulan-status { width: 22px; height: 22px; font-size: .65rem; }
        .bulan-name { font-size: .55rem; }
        .bulan-label { font-size: .5rem; }
        .action-btn { padding: 10px 10px; }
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
                <?php if ($jumlahNotif > 0):
                    $firstColor = $notifSiswa[0]['color']; ?>
                    <span class="hd-notif-count <?= $firstColor ?> <?= $firstColor==='danger'?'pulse-anim':'' ?>"><?= $jumlahNotif ?></span>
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

    <!-- LOGO -->
    <a href="dashboard.php" class="sb-logo">
        <img src="../assets/img/logo-ma.png" alt="Logo MA Ma'arif">
        <div class="sb-logo-text">
            <span>SPP <em>MA Ma'arif</em></span>
            <small>Sistem Pembayaran SPP</small>
        </div>
    </a>

    <ul class="sb-nav">
        <li class="sb-label">Menu Utama</li>
        <li><a href="dashboard.php" class="sb-link <?= $current_page === 'dashboard.php' ? 'active' : '' ?>"><i class="bi bi-grid-1x2"></i> Dashboard</a></li>
        <li class="sb-label">Pembayaran</li>
        <li>
            <!-- ★ FIX: open & show hanya aktif jika halaman adalah bayar_spp atau status_pembayaran ★ -->
            <a class="sb-link <?= $isSppActive ? 'open' : '' ?>"
               data-bs-toggle="collapse"
               data-bs-target="#sub-spp"
               aria-expanded="<?= $isSppActive ? 'true' : 'false' ?>">
                <i class="bi bi-wallet2"></i> SPP <i class="bi bi-chevron-down chev"></i>
            </a>
            <ul class="sb-sub collapse <?= $isSppActive ? 'show' : '' ?>" id="sub-spp">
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
        <h1>Dashboard Siswa</h1>
        <nav><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="dashboard.php"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item active">Ringkasan</li>
        </ol></nav>
    </div>

    <!-- Alert Banner -->
    <?php if ($statusBulanIni === 'DITOLAK'): ?>
    <div class="dash-alert danger">
        <i class="bi bi-exclamation-triangle-fill"></i>
        <span><strong>Perhatian!</strong> Pembayaran bulan ini ditolak. Segera upload ulang bukti pembayaran.</span>
    </div>
    <?php elseif (($statusBulanIni === 'BELUM' || $statusBulanIni === '') && $hariIni > $jatuhTempo): ?>
    <div class="dash-alert warning">
        <i class="bi bi-clock-fill"></i>
        <span><strong>Jatuh Tempo!</strong> SPP bulan <?= $bulanIniStr ?> sudah melewati tanggal <?= $jatuhTempo ?>.</span>
    </div>
    <?php endif; ?>

    <!-- Summary Cards -->
    <div class="summary-grid">
        <?php
        $statusIcon = [
            'LUNAS'    => ['bi-check-circle-fill','green','Lunas'],
            'MENUNGGU' => ['bi-hourglass-split','blue','Proses'],
            'DITOLAK'  => ['bi-x-circle-fill','red','Ditolak'],
            'BELUM'    => ['bi-exclamation-circle-fill','gold','Belum Bayar'],
            ''         => ['bi-exclamation-circle-fill','gold','Belum Bayar'],
        ];
        [$ic, $clr, $lbl] = $statusIcon[$statusBulanIni] ?? ['bi-exclamation-circle-fill','gold','Belum Bayar'];
        ?>
        <div class="sum-card">
            <div class="sum-icon <?= $clr ?>"><i class="bi <?= $ic ?>"></i></div>
            <div class="sum-info">
                <div class="sum-num"><?= $lbl ?></div>
                <div class="sum-lbl">Status <?= $bulanIniStr ?></div>
            </div>
        </div>
        <div class="sum-card">
            <div class="sum-icon green"><i class="bi bi-cash-stack"></i></div>
            <div class="sum-info">
                <div class="sum-num">Rp <?= number_format($totalBayar,0,',','.') ?></div>
                <div class="sum-lbl">Total Dibayar <?= $nama_tahun_ajaran ?></div>
            </div>
        </div>
        <div class="sum-card">
            <div class="sum-icon orange"><i class="bi bi-receipt"></i></div>
            <div class="sum-info">
                <div class="sum-num"><?= $jumlahTransaksi ?></div>
                <div class="sum-lbl">Transaksi</div>
            </div>
        </div>
    </div>

    <!-- Status Pembayaran Per Bulan -->
    <div class="status-card">
        <div class="status-card-header">
            <i class="bi bi-calendar3-fill" style="color:var(--info);font-size:.95rem;flex-shrink:0;"></i>
            Status Pembayaran SPP &mdash; TA <?= htmlspecialchars($nama_tahun_ajaran) ?>
        </div>
        <div class="status-grid">
            <?php foreach ($bulanList as $idx => $bulan):
                $st     = strtoupper(trim($dataBayar[$bulan]['status'] ?? 'BELUM'));
                $isSaat = ($idx === $indexBulanSekarang);

                if ($st === 'LUNAS')         { $cls = 'lunas';       $ico = 'bi-check-lg'; }
                elseif ($st === 'MENUNGGU')  { $cls = 'menunggu';    $ico = 'bi-hourglass-split'; }
                elseif ($st === 'DITOLAK')   { $cls = 'ditolak';     $ico = 'bi-x-lg'; }
                elseif ($isSaat)             { $cls = 'belum-aktif'; $ico = 'bi-circle-fill'; }
                else                         { $cls = 'belum';       $ico = 'bi-dash'; }

                $lblMap = ['lunas'=>'Lunas','menunggu'=>'Proses','ditolak'=>'Tolak','belum-aktif'=>'Aktif','belum'=>'-'];
            ?>
            <div class="bulan-cell" style="<?= $isSaat ? 'background:rgba(201,168,76,.06);' : '' ?>">
                <div class="bulan-name"><?= substr($bulan,0,3) ?></div>
                <div class="bulan-status <?= $cls ?>"><i class="bi <?= $ico ?>"></i></div>
                <div class="bulan-label <?= $cls ?>"><?= $lblMap[$cls] ?></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

</main>

<footer id="footer">
    &copy; <?= date('Y') ?> &nbsp;&mdash;&nbsp; <strong>MA Ma'arif Cilageni Kadungora</strong>. All Rights Reserved.
</footer>

<script src="../assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/main.js"></script>
<script>
const toggleBtn = document.getElementById('toggleSidebar');
const overlay   = document.getElementById('sidebarOverlay');
const MOBILE    = () => window.innerWidth <= 768;

toggleBtn.addEventListener('click', () => {
    if (MOBILE()) {
        document.body.classList.toggle('sb-open');
    } else {
        document.body.classList.toggle('sb-closed');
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
</script>
</body>
</html>