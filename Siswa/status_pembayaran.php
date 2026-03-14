<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'siswa') {
    header("Location: ../auth/login.php");
    exit;
}

include "../config/koneksi.php";

function formatTanggalIndonesia($datetime) {
    if (!$datetime || $datetime == '0000-00-00 00:00:00') return '-';
    try {
        $dt = new DateTime($datetime, new DateTimeZone('UTC'));
        $dt->setTimezone(new DateTimeZone('Asia/Jakarta'));
    } catch (Exception $e) { return '-'; }
    $hari  = ['Sunday'=>'Minggu','Monday'=>'Senin','Tuesday'=>'Selasa','Wednesday'=>'Rabu','Thursday'=>'Kamis','Friday'=>'Jumat','Saturday'=>'Sabtu'];
    $bulan = ['January'=>'Januari','February'=>'Februari','March'=>'Maret','April'=>'April','May'=>'Mei','June'=>'Juni','July'=>'Juli','August'=>'Agustus','September'=>'September','October'=>'Oktober','November'=>'November','December'=>'Desember'];
    return $hari[$dt->format('l')] . ', ' . $dt->format('d') . ' ' . $bulan[$dt->format('F')] . ' ' . $dt->format('Y, H:i') . ' WIB';
}

$current_page = basename($_SERVER['PHP_SELF']);
$id_user  = $_SESSION['id_user'];
$siswa    = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM siswa WHERE id_user='$id_user' LIMIT 1"));
if (!$siswa) die("Data siswa tidak ditemukan");

$nama        = $siswa['nama_lengkap'];
$id_siswa    = $siswa['id_siswa'];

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

$ta = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM tahun_ajaran WHERE status='aktif' LIMIT 1"));
if (!$ta) die("Tahun ajaran aktif tidak ditemukan");
$id_tahun          = $ta['id_tahun'];
$nama_tahun_ajaran = $ta['tahun_ajaran'];

$bulanList = ["Juli","Agustus","September","Oktober","November","Desember","Januari","Februari","Maret","April","Mei","Juni"];
$qCek      = mysqli_query($koneksi, "SELECT bulan, status FROM pembayaran WHERE id_siswa='$id_siswa' AND id_tahun='$id_tahun'");
$dataBayarCek = [];
while ($rCek = mysqli_fetch_assoc($qCek)) $dataBayarCek[$rCek['bulan']] = $rCek;

$mapBulanKeIndex    = [7=>0,8=>1,9=>2,10=>3,11=>4,12=>5,1=>6,2=>7,3=>8,4=>9,5=>10,6=>11];
$bulanSekarangAngka = (int)date('n');
$indexBulanSekarang = $mapBulanKeIndex[$bulanSekarangAngka] ?? 11;
$bulanIniStr        = $bulanList[$indexBulanSekarang];

$rawStatusBulanIni = $dataBayarCek[$bulanIniStr]['status'] ?? 'BELUM';
$statusBulanIni    = strtoupper(trim($rawStatusBulanIni));

/* ── NOTIFIKASI (sama dengan dashboard) ── */
$pesanKunciMasaDepan = false;
$bulanWajibBayar     = "";
foreach ($bulanList as $key => $b) {
    $st = strtoupper(trim($dataBayarCek[$b]['status'] ?? 'BELUM'));
    if ($bulanWajibBayar === "" && $st !== 'LUNAS' && $st !== 'MENUNGGU') {
        if ($key <= $indexBulanSekarang) $bulanWajibBayar = $b;
        else $pesanKunciMasaDepan = true;
    }
}

$hariIni    = (int)date('d');
$jatuhTempo = 10;

$notifSiswa = [];
if ($statusBulanIni === 'LUNAS') {
    $notifSiswa[] = ['icon'=>'bi-check-circle-fill','color'=>'ok','judul'=>'SPP Lunas','pesan'=>"SPP bulan $bulanIniStr sudah lunas."];
    if ($pesanKunciMasaDepan) $notifSiswa[] = ['icon'=>'bi-lock-fill','color'=>'lock','judul'=>'Belum Dibuka','pesan'=>"Pembayaran bulan depan belum dibuka."];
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

/* ── RINGKASAN ── */
$qStat = mysqli_query($koneksi, "SELECT status, COUNT(*) AS c, SUM(jumlah_bayar) AS s FROM pembayaran WHERE id_siswa='$id_siswa' AND id_tahun='$id_tahun' GROUP BY status");
$statMap = ['LUNAS'=>['c'=>0,'s'=>0],'MENUNGGU'=>['c'=>0,'s'=>0],'DITOLAK'=>['c'=>0,'s'=>0]];
while ($rs = mysqli_fetch_assoc($qStat)) $statMap[strtoupper($rs['status'])] = ['c'=>$rs['c'],'s'=>$rs['s']];

/* ── FILTER & QUERY RIWAYAT ── */
$search       = $_GET['q']     ?? '';
$filter_tahun = $_GET['tahun'] ?? 'all';
$where = "p.id_siswa='$id_siswa'";
if ($filter_tahun !== 'all') $where .= " AND p.id_tahun='" . intval($filter_tahun) . "'";
if ($search !== '') { $safe = mysqli_real_escape_string($koneksi, $search); $where .= " AND (p.bulan LIKE '%$safe%' OR p.status LIKE '%$safe%')"; }

$q = mysqli_query($koneksi,
    "SELECT p.*, ta.tahun_ajaran, pg.nama_lengkap AS nama_verifikator, p.jumlah_bayar AS jumlah
     FROM pembayaran p
     JOIN tahun_ajaran ta ON p.id_tahun = ta.id_tahun
     LEFT JOIN pegawai pg ON p.approved_by = pg.id_user
     WHERE $where ORDER BY p.tanggal DESC"
);
$jumlah_data = $q ? mysqli_num_rows($q) : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Riwayat Pembayaran | SPP MA Ma'arif</title>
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
        display: flex; flex-direction: column;
        align-items: center; justify-content: center;
        text-align: center; text-decoration: none;
        padding: 20px; width: 100%;
    }
    .sb-logo img { width: 90px; height: auto; margin-bottom: 10px; }
    .sb-logo-text { min-width: 0; }
    .sb-logo-text span {
        display: block;
        font-family: 'Playfair Display', serif;
        font-size: .95rem; font-weight: 700; color: var(--primary);
        white-space: nowrap; overflow: hidden; text-overflow: ellipsis; line-height: 1.3;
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

    /* === SUMMARY STRIP === */
    .summary-strip { display: flex; gap: 14px; margin-bottom: 22px; flex-wrap: wrap; }
    .sum-pill {
        flex: 1; min-width: 150px;
        background: var(--card-bg); border: 1px solid var(--border);
        border-radius: 14px; padding: 16px 18px;
        display: flex; align-items: center; gap: 13px;
        box-shadow: 0 2px 8px rgba(26,46,74,.05); animation: fadeUp .4s ease both;
    }
    .sum-pill:nth-child(2) { animation-delay: .06s; }
    .sum-pill:nth-child(3) { animation-delay: .12s; }
    .sum-pill:nth-child(4) { animation-delay: .18s; }
    .sum-icon { width: 42px; height: 42px; border-radius: 11px; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; flex-shrink: 0; }
    .sum-icon.green  { background: #edfaf4; color: var(--success); }
    .sum-icon.yellow { background: #fff8e6; color: var(--warning); }
    .sum-icon.red    { background: #fff0f3; color: var(--danger); }
    .sum-icon.blue   { background: #eff6ff; color: var(--info); }
    .sum-num { font-size: 1.3rem; font-weight: 800; color: var(--primary); line-height: 1; }
    .sum-lbl { font-size: .72rem; color: var(--text-muted); margin-top: 2px; }

    /* === STATUS BANNER === */
    .status-banner {
        border-radius: 14px; padding: 16px 20px; margin-bottom: 18px;
        display: flex; align-items: center; gap: 14px;
        animation: fadeUp .4s .06s ease both; flex-wrap: wrap;
    }
    .status-banner.lunas   { background: #edfaf4; border: 1.5px solid #86efac; }
    .status-banner.menunggu{ background: #eff6ff; border: 1.5px solid #93c5fd; }
    .status-banner.ditolak { background: #fff0f3; border: 1.5px solid #fca5a5; }
    .status-banner.belum   { background: #fef3c7; border: 1.5px solid #fcd34d; }
    .sb-icon { width: 44px; height: 44px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; flex-shrink: 0; }
    .sb-icon.lunas   { background: #dcfce7; color: #166534; }
    .sb-icon.menunggu{ background: #dbeafe; color: #1d4ed8; }
    .sb-icon.ditolak { background: #fce7e7; color: #991b1b; }
    .sb-icon.belum   { background: #fef9ec; color: #92400e; }
    .sb-text h5 { font-size: .9rem; font-weight: 700; margin-bottom: 2px; }
    .sb-text p  { font-size: .8rem; margin: 0; color: var(--text-muted); }

    /* === FILTER CARD === */
    .filter-card {
        background: var(--card-bg); border: 1px solid var(--border);
        border-radius: 14px; padding: 18px 22px; margin-bottom: 18px;
        animation: fadeUp .4s .1s ease both;
        box-shadow: 0 2px 8px rgba(26,46,74,.05);
    }
    .fc-label { font-size: .74rem; font-weight: 700; color: var(--text-muted); margin-bottom: 6px; text-transform: uppercase; letter-spacing: .6px; display: block; }
    .fc-search-wrap { display: flex; border: 1.5px solid var(--border); border-radius: 9px; overflow: hidden; transition: border-color .18s; }
    .fc-search-wrap:focus-within { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(26,46,74,.1); }
    .fc-search-wrap input { border: none !important; box-shadow: none !important; padding: 0 12px; height: 40px; font-size: .83rem; flex: 1; font-family: 'Plus Jakarta Sans', sans-serif; color: var(--text-main); }
    .fc-search-btn { background: var(--primary); border: none; color: #fff; padding: 0 16px; cursor: pointer; transition: background .2s; font-size: .85rem; }
    .fc-search-btn:hover { background: var(--primary-light); }
    .fc-control { border: 1.5px solid var(--border); border-radius: 9px; height: 40px; font-size: .83rem; color: var(--text-main); padding: 0 12px; font-family: 'Plus Jakarta Sans', sans-serif; background: #fff; transition: border-color .18s; width: 100%; }
    .fc-control:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(26,46,74,.1); outline: none; }
    .fc-reset { display: inline-flex; align-items: center; gap: 7px; height: 40px; padding: 0 18px; border-radius: 9px; background: var(--surface); border: 1.5px solid var(--border); color: var(--text-muted); font-size: .82rem; font-weight: 600; text-decoration: none; cursor: pointer; transition: all .2s; white-space: nowrap; }
    .fc-reset:hover { border-color: var(--primary); color: var(--primary); background: #fff; }

    /* === TABLE CARD === */
    .table-card {
        background: var(--card-bg); border: 1px solid var(--border);
        border-radius: 16px; box-shadow: 0 2px 14px rgba(26,46,74,.06);
        overflow: hidden; animation: fadeUp .4s .14s ease both;
    }
    .tc-header {
        padding: 16px 20px 14px; border-bottom: 1px solid var(--border);
        background: var(--surface); display: flex; align-items: center;
        justify-content: space-between; flex-wrap: wrap; gap: 10px;
    }
    .tc-title { font-family: 'Playfair Display', serif; font-size: .95rem; font-weight: 700; color: var(--primary); display: flex; align-items: center; gap: 9px; }
    .tc-count { font-size: .72rem; background: #dbeafe; color: #1d4ed8; padding: 2px 9px; border-radius: 20px; font-weight: 700; }

    table.rtbl { width: 100%; border-collapse: collapse; }
    table.rtbl thead tr { background: var(--surface); }
    table.rtbl thead th { padding: 11px 16px; font-size: .71rem; font-weight: 700; letter-spacing: .8px; text-transform: uppercase; color: var(--text-muted); border-bottom: 1.5px solid var(--border); white-space: nowrap; }
    table.rtbl thead th.tc { text-align: center; }
    table.rtbl tbody tr { border-bottom: 1px solid var(--border); transition: background .12s; }
    table.rtbl tbody tr:last-child { border-bottom: none; }
    table.rtbl tbody tr:hover { background: #f8f9fd; }
    table.rtbl tbody td { padding: 13px 16px; font-size: .84rem; color: var(--text-main); vertical-align: middle; }
    table.rtbl tbody td.tc { text-align: center; }
    .t-num { font-size: .76rem; font-weight: 600; color: var(--text-muted); }

    .badge-lunas    { display: inline-flex; align-items: center; gap: 4px; background: #dcfce7; color: #166534; border: 1px solid #86efac; border-radius: 6px; padding: 3px 10px; font-size: .74rem; font-weight: 700; white-space: nowrap; line-height: 1.5; }
    .badge-menunggu { display: inline-flex; align-items: center; gap: 4px; background: #fef3c7; color: #92400e; border: 1px solid #fcd34d; border-radius: 6px; padding: 3px 10px; font-size: .74rem; font-weight: 700; white-space: nowrap; line-height: 1.5; }
    .badge-ditolak  { display: inline-flex; align-items: center; gap: 4px; background: #fce7e7; color: #991b1b; border: 1px solid #fca5a5; border-radius: 6px; padding: 3px 10px; font-size: .74rem; font-weight: 700; white-space: nowrap; line-height: 1.5; }

    .aksi-dropdown .dropdown-toggle { background: var(--surface); border: 1.5px solid var(--border); color: var(--text-muted); border-radius: 8px; font-size: .79rem; font-weight: 600; padding: 6px 14px; transition: all .2s; }
    .aksi-dropdown .dropdown-toggle:hover { border-color: var(--primary); color: var(--primary); }
    .aksi-dropdown .dropdown-menu { min-width: 270px; border: 1px solid var(--border); border-radius: 12px; box-shadow: 0 10px 30px rgba(26,46,74,.14); padding: 8px; }
    .detail-table { width: 100%; border-collapse: collapse; font-size: .81rem; margin-top: 8px; }
    .detail-table th { background: var(--surface); padding: 7px 10px; font-size: .69rem; font-weight: 700; letter-spacing: .6px; text-transform: uppercase; color: var(--text-muted); border-bottom: 1px solid var(--border); }
    .detail-table td { padding: 8px 10px; border-bottom: 1px solid var(--border); }
    .detail-table tr:last-child td { border-bottom: none; font-weight: 800; color: var(--success); }
    .btn-kwitansi { display: flex; align-items: center; gap: 7px; width: 100%; padding: 9px 12px; border-radius: 8px; background: #f0fdf4; border: 1px solid #86efac; color: #166534; font-size: .81rem; font-weight: 700; text-decoration: none; margin-top: 6px; transition: all .2s; }
    .btn-kwitansi:hover { background: #dcfce7; color: #166534; }

    /* === EMPTY STATE === */
    .empty-state { text-align: center; padding: 60px 24px; color: var(--text-muted); }
    .empty-state i { font-size: 3rem; display: block; margin-bottom: 12px; opacity: .25; }
    .empty-state h5 { font-size: .95rem; font-weight: 700; color: var(--primary); margin-bottom: 5px; }
    .empty-state p { font-size: .82rem; margin: 0; }

    /* === MOBILE CARDS === */
    .m-card-wrap { display: none; }
    .m-card { background: #fff; border: 1px solid var(--border); border-radius: 13px; padding: 15px; margin: 10px 16px; box-shadow: 0 2px 6px rgba(26,46,74,.05); }
    .m-card-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 11px; padding-bottom: 10px; border-bottom: 1px solid var(--border); }
    .m-card-bulan { font-weight: 800; font-size: .95rem; color: var(--primary); }
    .m-info-row { display: flex; justify-content: space-between; align-items: center; margin-bottom: 7px; font-size: .83rem; }
    .m-info-label { color: var(--text-muted); font-weight: 500; }
    .m-card-foot { padding-top: 10px; border-top: 1px solid var(--border); }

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

    /* ================================================
       TABLET: 769px – 991px
       ================================================ */
    @media (min-width: 769px) and (max-width: 991px) {
        :root { --sidebar-w: 220px; }
        .summary-strip { gap: 10px; }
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
        .summary-strip { gap: 8px; }
        .sum-pill { min-width: 130px; padding: 12px 13px; }
        .sum-num { font-size: 1.1rem; }
        table.rtbl { display: none; }
        .m-card-wrap { display: block; }
        .status-banner { padding: 13px 14px; gap: 11px; }
        .filter-card { padding: 14px 16px; }
    }

    /* ================================================
       SMALL MOBILE: ≤ 420px
       ================================================ */
    @media (max-width: 420px) {
        #main { padding-left: 10px; padding-right: 10px; }
        .pg-header h1 { font-size: 1.15rem; }
        .sum-pill { min-width: 110px; }
        #footer { font-size: .7rem; padding: 10px; }
    }
    </style>
</head>
<body>

<!-- HEADER (tanpa logo — sama dengan dashboard) -->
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

<!-- SIDEBAR (logo ada di sini — sama dengan dashboard) -->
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
        <h1>Riwayat Pembayaran</h1>
        <nav><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="dashboard.php"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item">SPP</li>
            <li class="breadcrumb-item active">Riwayat Pembayaran</li>
        </ol></nav>
    </div>

    <!-- Summary Strip -->
    <div class="summary-strip">
        <div class="sum-pill">
            <div class="sum-icon green"><i class="bi bi-check-circle-fill"></i></div>
            <div><div class="sum-num"><?= $statMap['LUNAS']['c'] ?></div><div class="sum-lbl">Bulan Lunas</div></div>
        </div>
        <div class="sum-pill">
            <div class="sum-icon yellow"><i class="bi bi-hourglass-split"></i></div>
            <div><div class="sum-num"><?= $statMap['MENUNGGU']['c'] ?></div><div class="sum-lbl">Menunggu</div></div>
        </div>
        <div class="sum-pill">
            <div class="sum-icon red"><i class="bi bi-x-circle-fill"></i></div>
            <div><div class="sum-num"><?= $statMap['DITOLAK']['c'] ?></div><div class="sum-lbl">Ditolak</div></div>
        </div>
        <div class="sum-pill">
            <div class="sum-icon blue"><i class="bi bi-cash-stack"></i></div>
            <div>
                <div class="sum-num" style="font-size:1rem;">Rp <?= number_format($statMap['LUNAS']['s'],0,',','.') ?></div>
                <div class="sum-lbl">Total Terbayar</div>
            </div>
        </div>
    </div>

    <!-- Status Banner bulan ini -->
    <?php
    $bc   = ($statusBulanIni === 'BELUM') ? 'belum' : strtolower($statusBulanIni);
    $bMsg = ['lunas'=>'SPP sudah dibayar dan terverifikasi.','menunggu'=>'Pembayaran sedang diverifikasi oleh admin.','ditolak'=>'Pembayaran ditolak. Silakan lakukan pembayaran ulang.','belum'=>'Belum ada pembayaran untuk bulan ini.'];
    $bIco = ['lunas'=>'bi-check-circle-fill','menunggu'=>'bi-hourglass-split','ditolak'=>'bi-x-circle-fill','belum'=>'bi-exclamation-triangle-fill'];
    $bLbl = ['lunas'=>'Lunas','menunggu'=>'Menunggu Verifikasi','ditolak'=>'Ditolak','belum'=>'Belum Dibayar'];
    ?>
    <div class="status-banner <?= $bc ?>">
        <div class="sb-icon <?= $bc ?>"><i class="bi <?= $bIco[$bc] ?>"></i></div>
        <div class="sb-text">
            <h5>SPP Bulan <?= $bulanIniStr ?> &mdash; <?= $bLbl[$bc] ?></h5>
            <p><?= $bMsg[$bc] ?> TA <?= htmlspecialchars($nama_tahun_ajaran) ?>.</p>
        </div>
        <?php if ($bc !== 'lunas'): ?>
        <a href="bayar_spp.php" style="margin-left:auto;display:inline-flex;align-items:center;gap:7px;padding:8px 18px;border-radius:9px;background:var(--primary);color:#fff;font-size:.81rem;font-weight:700;text-decoration:none;white-space:nowrap;flex-shrink:0;">
            <i class="bi bi-credit-card"></i> Bayar Sekarang
        </a>
        <?php endif; ?>
    </div>

    <!-- Filter -->
    <div class="filter-card">
        <form method="GET" action="" class="row g-3 align-items-end">
            <div class="col-12 col-md-5">
                <label class="fc-label">Cari Pembayaran</label>
                <div class="fc-search-wrap">
                    <input type="text" name="q" placeholder="Cari bulan atau status..." value="<?= htmlspecialchars($search) ?>">
                    <button type="submit" class="fc-search-btn"><i class="bi bi-search"></i></button>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <label class="fc-label">Tahun Ajaran</label>
                <select name="tahun" class="fc-control" onchange="this.form.submit()">
                    <option value="all">Semua Tahun Ajaran</option>
                    <?php $qTA = mysqli_query($koneksi, "SELECT id_tahun, tahun_ajaran FROM tahun_ajaran ORDER BY tahun_ajaran DESC");
                    while ($taItem = mysqli_fetch_assoc($qTA)): ?>
                    <option value="<?= $taItem['id_tahun'] ?>" <?= ($filter_tahun==$taItem['id_tahun'])?'selected':'' ?>>
                        <?= htmlspecialchars($taItem['tahun_ajaran']) ?>
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-12 col-md-3 d-flex align-items-end">
                <a href="status_pembayaran.php" class="fc-reset w-100 justify-content-center">
                    <i class="bi bi-arrow-clockwise"></i> Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Table Card -->
    <div class="table-card">
        <div class="tc-header">
            <div class="tc-title">
                <i class="bi bi-clock-history" style="color:var(--info);font-size:.95rem;"></i>
                Riwayat Pembayaran
                <span class="tc-count"><?= $jumlah_data ?> data</span>
            </div>
        </div>

        <!-- Desktop Table -->
        <div style="overflow-x:auto;">
            <table class="rtbl">
                <thead>
                    <tr>
                        <th class="tc" style="width:46px;">No</th>
                        <th class="tc">Status</th>
                        <th>Bulan</th>
                        <th class="tc">Tahun Ajaran</th>
                        <th>Tanggal Bayar</th>
                        <th>Verifikator</th>
                        <th class="tc" style="width:100px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                if ($q && mysqli_num_rows($q) > 0):
                    $no = 1; while ($r = mysqli_fetch_assoc($q)):
                        $st = strtoupper(trim($r['status']));
                        if ($st==='LUNAS')        $bs = '<span class="badge-lunas"><i class="bi bi-check-lg"></i> LUNAS</span>';
                        elseif ($st==='MENUNGGU') $bs = '<span class="badge-menunggu"><i class="bi bi-hourglass-split"></i> MENUNGGU</span>';
                        else                      $bs = '<span class="badge-ditolak"><i class="bi bi-x-lg"></i> DITOLAK</span>';
                ?>
                <tr>
                    <td class="tc t-num"><?= $no++ ?></td>
                    <td class="tc"><?= $bs ?></td>
                    <td style="font-weight:700;color:var(--info);"><?= htmlspecialchars($r['bulan']) ?></td>
                    <td class="tc" style="font-size:.78rem;color:var(--text-muted);"><?= htmlspecialchars($r['tahun_ajaran']) ?></td>
                    <td style="font-size:.79rem;color:var(--text-muted);"><?= formatTanggalIndonesia($r['tanggal']) ?></td>
                    <td style="font-size:.82rem;color:var(--text-muted);"><?= htmlspecialchars($r['nama_verifikator'] ?? '-') ?></td>
                    <td class="tc">
                        <div class="dropdown aksi-dropdown">
                            <button class="btn dropdown-toggle dropdown-toggle-split" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside">
                                <i class="bi bi-three-dots-vertical"></i>
                            </button>
                            <div class="dropdown-menu p-2 shadow">
                                <div style="font-size:.73rem;font-weight:700;color:var(--text-muted);padding:4px 8px 6px;text-transform:uppercase;letter-spacing:.6px;">Rincian</div>
                                <table class="detail-table">
                                    <thead><tr><th>Keterangan</th><th style="text-align:right;">Nominal</th></tr></thead>
                                    <tbody>
                                        <tr><td>SPP <?= htmlspecialchars($r['bulan']) ?></td><td style="text-align:right;">Rp <?= number_format($r['jumlah'],0,',','.') ?></td></tr>
                                        <tr><td>Total Bayar</td><td style="text-align:right;">Rp <?= number_format($r['jumlah'],0,',','.') ?></td></tr>
                                    </tbody>
                                </table>
                                <?php if ($st === 'LUNAS'): ?>
                                <a class="btn-kwitansi" href="cetak_kwitansi.php?id=<?= $r['id_pembayaran'] ?>" target="_blank">
                                    <i class="bi bi-printer"></i> Cetak Kwitansi
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </td>
                </tr>
                <?php endwhile; else: ?>
                <tr><td colspan="7">
                    <div class="empty-state">
                        <i class="bi bi-inbox"></i>
                        <h5>Tidak Ada Data</h5>
                        <p>Belum ada riwayat pembayaran<?= ($search||$filter_tahun!=='all') ? ' yang sesuai filter' : '' ?>.</p>
                    </div>
                </td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Mobile Cards -->
        <div class="m-card-wrap">
            <?php
            if ($q && mysqli_num_rows($q) > 0):
                mysqli_data_seek($q, 0);
                while ($r = mysqli_fetch_assoc($q)):
                    $st = strtoupper(trim($r['status']));
                    if ($st==='LUNAS')        $bs = '<span class="badge-lunas"><i class="bi bi-check-lg"></i> LUNAS</span>';
                    elseif ($st==='MENUNGGU') $bs = '<span class="badge-menunggu"><i class="bi bi-hourglass-split"></i> MENUNGGU</span>';
                    else                      $bs = '<span class="badge-ditolak"><i class="bi bi-x-lg"></i> DITOLAK</span>';
            ?>
            <div class="m-card">
                <div class="m-card-head">
                    <div class="m-card-bulan"><?= htmlspecialchars($r['bulan']) ?> <span style="font-size:.76rem;color:var(--text-muted);font-weight:500;"><?= htmlspecialchars($r['tahun_ajaran']) ?></span></div>
                    <?= $bs ?>
                </div>
                <div class="m-info-row"><span class="m-info-label">Tanggal Bayar</span><span style="font-size:.79rem;color:var(--text-muted);"><?= date('d/m/Y H:i', strtotime($r['tanggal'])) ?></span></div>
                <div class="m-info-row"><span class="m-info-label">Nominal</span><span style="font-weight:700;color:var(--primary);">Rp <?= number_format($r['jumlah'],0,',','.') ?></span></div>
                <div class="m-info-row"><span class="m-info-label">Verifikator</span><span style="font-size:.8rem;color:var(--text-muted);"><?= htmlspecialchars($r['nama_verifikator'] ?? '-') ?></span></div>
                <?php if ($st === 'LUNAS'): ?>
                <div class="m-card-foot">
                    <a href="cetak_kwitansi.php?id=<?= $r['id_pembayaran'] ?>" target="_blank" class="btn-kwitansi" style="justify-content:center;">
                        <i class="bi bi-printer"></i> Cetak Kwitansi
                    </a>
                </div>
                <?php endif; ?>
            </div>
            <?php endwhile; else: ?>
            <div class="empty-state" style="margin:16px;">
                <i class="bi bi-inbox"></i>
                <h5>Tidak Ada Data</h5>
                <p>Belum ada riwayat pembayaran.</p>
            </div>
            <?php endif; ?>
        </div>

    </div><!-- end table-card -->

</main>

<footer id="footer">
    &copy; <?= date('Y') ?> &nbsp;&mdash;&nbsp; <strong>MA Ma'arif Cilageni Kadungora</strong>. All Rights Reserved.
</footer>

<script src="../assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/main.js"></script>
<script>
// ── SIDEBAR TOGGLE ──
const toggleBtn = document.getElementById('toggleSidebar');
const overlay   = document.getElementById('sidebarOverlay');
const MOBILE    = () => window.innerWidth <= 768;

// Restore sidebar state from localStorage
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
</script>
</body>
</html>