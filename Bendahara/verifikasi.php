<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'bendahara') {
    header("Location: ../auth/login.php");
    exit;
}

include "../config/koneksi.php";

$current_page   = basename($_SERVER['PHP_SELF']);
$aktifTransaksi = in_array($current_page, ['pembayaran_tunai.php', 'verifikasi.php']);
$aktifLaporan   = in_array($current_page, ['monitoring_pembayaran.php', 'laporan_spp.php', 'lapTunggakan.php']);

$id_user     = $_SESSION['id_user'] ?? null;
$nama        = $_SESSION['nama_lengkap'] ?? 'Bendahara';
$jabatan     = 'Bendahara';
$foto_profil = "../assets/img/profile-img.jpg";

if ($id_user) {
    $pegawai = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM pegawai WHERE id_user='$id_user'"));
    if ($pegawai) {
        $nama    = $pegawai['nama_lengkap'];
        $jabatan = $pegawai['jabatan'];
        if (!empty($pegawai['foto'])) $foto_profil = "../assets/img/profile/" . $pegawai['foto'];
    }
}

$jumlahNotif        = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS jumlah FROM pembayaran WHERE status='MENUNGGU'"))['jumlah'] ?? 0;
$jumlahLunasHariIni = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS jumlah FROM pembayaran WHERE status='LUNAS' AND DATE(tanggal)=CURDATE()"))['jumlah'] ?? 0;
$totalNotifikasi    = $jumlahNotif + $jumlahLunasHariIni;
$countBayar         = $jumlahNotif;

if (isset($_GET['setujui'])) {
    $id  = intval($_GET['setujui']);
    $uid = intval($_SESSION['id_user']);
    mysqli_query($koneksi, "UPDATE pembayaran SET status='LUNAS', approved_by='$uid', approved_at=NOW() WHERE id_pembayaran=$id AND status='MENUNGGU'");
    $_SESSION['notif'] = ['type'=>'success','title'=>'Berhasil!','message'=>'Pembayaran telah disetujui.'];
    header("Location: verifikasi.php"); exit;
}

if (isset($_GET['tolak'])) {
    $id  = intval($_GET['tolak']);
    $uid = intval($_SESSION['id_user']);
    mysqli_query($koneksi, "UPDATE pembayaran SET status='DITOLAK', approved_by='$uid', approved_at=NOW() WHERE id_pembayaran=$id AND status='MENUNGGU'");
    $_SESSION['notif'] = ['type'=>'warning','title'=>'Ditolak','message'=>'Pembayaran telah ditolak.'];
    header("Location: verifikasi.php"); exit;
}

$arrPending = [];
$qPending = mysqli_query($koneksi,
    "SELECT p.*, s.nama_lengkap AS nama_siswa, s.kelas
     FROM pembayaran p LEFT JOIN siswa s ON p.id_siswa=s.id_siswa
     WHERE p.status='MENUNGGU' ORDER BY p.tanggal ASC"
);
if ($qPending) while ($row = mysqli_fetch_assoc($qPending)) $arrPending[] = $row;

$arrRiwayat = [];
$qRiwayat = mysqli_query($koneksi,
    "SELECT p.*, s.nama_lengkap AS nama_siswa, s.kelas, peg.nama_lengkap AS nama_bendahara
     FROM pembayaran p
     LEFT JOIN siswa s ON p.id_siswa=s.id_siswa
     LEFT JOIN pegawai peg ON p.approved_by=peg.id_user
     WHERE p.status IN ('LUNAS','DITOLAK')
     ORDER BY p.approved_at DESC"
);
if ($qRiwayat) while ($row = mysqli_fetch_assoc($qRiwayat)) $arrRiwayat[] = $row;

$jumlah_pending = count($arrPending);
$jumlah_riwayat = count($arrRiwayat);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Pembayaran | Bendahara</title>
    <link href="../assets/img/apple-touch-icon.png" rel="icon">
    <link href="../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">

    <style>
    :root {
        --primary:       #1a2e4a;
        --primary-light: #243d61;
        --accent:        #c9a84c;
        --surface:       #f4f6fb;
        --card-bg:       #ffffff;
        --border:        #e5e8f0;
        --text-main:     #1a2033;
        --text-muted:    #7a84a0;
        --success:       #2dbd6e;
        --danger:        #e74c6b;
        --info:          #3b9ede;
        --warning:       #f59e0b;
        --sidebar-w:     258px;
        --header-h:      62px;
    }
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    html, body { overflow-x: hidden; max-width: 100%; }
    body { font-family:'Plus Jakarta Sans',sans-serif; background:var(--surface); color:var(--text-main); }

    /* ══════ HEADER ══════ */
    #header {
        background: var(--primary) !important;
        border-bottom: 1px solid rgba(201,168,76,.2);
        box-shadow: 0 2px 18px rgba(10,20,40,.4);
        height: var(--header-h);
        padding: 0 14px;
        position: fixed; top:0; left:0; right:0; z-index:1000;
        display: flex; align-items: center; justify-content: space-between;
        width: 100%;
        overflow: visible;
    }
    .hd-left { display:flex; align-items:center; gap:10px; flex-shrink:0; }
    .hd-toggle { color:rgba(255,255,255,.65); font-size:1.35rem; cursor:pointer; transition:color .2s; padding:6px; border-radius:6px; }
    .hd-toggle:hover { color:var(--accent); }
    .hd-right {
        display:flex; align-items:center; gap:10px; flex-shrink:0;
        position: relative; z-index: 1010;
    }

    /* Bell */
    .hd-notif-btn {
        position:relative; display:flex; align-items:center; justify-content:center;
        color:rgba(255,255,255,.8); font-size:1.25rem; cursor:pointer; transition:color .2s;
        padding:8px; border-radius:8px;
        min-width:44px; min-height:44px;
    }
    .hd-notif-btn:hover { color:var(--accent); }
    .hd-notif-count {
        position:absolute; top:2px; right:2px;
        min-width:18px; height:18px; border-radius:9px;
        background: var(--accent);
        color:#1a2e4a; font-size:.64rem; font-weight:800;
        display:flex; align-items:center; justify-content:center;
        padding:0 4px; border:2px solid var(--primary);
        pointer-events: none;
    }
    .hd-notif-count.warning { background: var(--accent); }
    .hd-notif-count.danger  { background: var(--accent); }

    .notif-dropdown {
        min-width:290px; max-width:calc(100vw - 20px);
        border:1px solid var(--border); border-radius:13px;
        box-shadow:0 10px 36px rgba(26,46,74,.16);
        padding:0; margin-top:6px !important; overflow:hidden;
        right:0 !important; left:auto !important;
    }
    .notif-dd-head { padding:12px 16px; border-bottom:1px solid var(--border); font-size:.82rem; font-weight:700; color:var(--primary); background:var(--surface); display:flex; align-items:center; justify-content:space-between; }
    .notif-dd-head a { font-size:.75rem; color:var(--info); text-decoration:none; font-weight:600; }
    .notif-item { display:flex; align-items:flex-start; gap:11px; padding:11px 16px; border-bottom:1px solid var(--border); transition:background .15s; }
    .notif-item:hover { background:var(--surface); }
    .notif-item-icon { width:34px; height:34px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:.95rem; flex-shrink:0; }
    .notif-item-icon.warn { background:#fef9ec; color:var(--accent); }
    .notif-item-icon.ok   { background:#edfaf4; color:var(--success); }
    .notif-item-text h5 { font-size:.82rem; font-weight:700; color:var(--text-main); margin-bottom:2px; }
    .notif-item-text p  { font-size:.75rem; color:var(--text-muted); margin:0; }
    .notif-dd-footer { padding:10px 16px; border-top:1px solid var(--border); text-align:center; background:var(--surface); }
    .notif-dd-footer a { font-size:.79rem; color:var(--info); text-decoration:none; font-weight:600; }
    .notif-empty { padding:20px 16px; text-align:center; font-size:.82rem; color:var(--text-muted); }

    /* Profil */
    .hd-profile {
        display:flex; align-items:center; gap:8px;
        cursor:pointer; text-decoration:none; transition:opacity .2s;
        padding:6px; border-radius:8px;
        min-height:44px;
    }
    .hd-profile:hover { opacity:.8; }
    .hd-profile img {
        width:34px; height:34px;
        border-radius: 8px;
        object-fit:cover; border:1.5px solid var(--accent); flex-shrink:0;
    }
    .hd-pinfo { display:flex; flex-direction:column; min-width:0; }
    .hd-pname { font-size:.81rem; font-weight:600; color:#fff; line-height:1.3; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; max-width:130px; }
    .hd-prole { font-size:.7rem; color:rgba(255,255,255,.5); }
    .hd-profile .bi-chevron-down { color:rgba(255,255,255,.4); font-size:.72rem; }

    .dd-profile-menu {
        min-width:210px; max-width:calc(100vw - 20px);
        border:1px solid var(--border); border-radius:13px;
        box-shadow:0 10px 36px rgba(26,46,74,.16);
        padding:8px; margin-top:6px !important;
        right:0 !important; left:auto !important;
    }
    .dd-profile-menu .dd-head { padding:10px 11px 13px; border-bottom:1px solid var(--border); margin-bottom:5px; }
    .dd-profile-menu .dd-head h6 { font-size:.87rem; font-weight:700; color:var(--primary); margin-bottom:2px; }
    .dd-profile-menu .dd-head span { font-size:.74rem; color:var(--text-muted); }
    .dd-profile-menu .dropdown-item { border-radius:8px; padding:9px 11px; font-size:.82rem; font-weight:500; color:var(--text-main); display:flex; align-items:center; gap:9px; transition:all .15s; }
    .dd-profile-menu .dropdown-item:hover { background:var(--surface); }
    .dd-profile-menu .dropdown-item.dd-danger { color:var(--danger); }
    .dd-profile-menu .dropdown-item.dd-danger:hover { background:#fff0f3; }

    /* ══════ SIDEBAR ══════ */
    #sidebar {
        width:var(--sidebar-w); position:fixed; top:var(--header-h); left:0; bottom:0;
        background:var(--card-bg); border-right:1px solid var(--border);
        overflow-y:auto; padding:18px 11px; transition:transform .3s ease; z-index:900;
    }
    #sidebar::-webkit-scrollbar { width:3px; }
    #sidebar::-webkit-scrollbar-thumb { background:var(--border); border-radius:4px; }
    .sb-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,.45); z-index:850; backdrop-filter:blur(2px); }
    .sb-logo { display:flex; flex-direction:column; align-items:center; text-align:center; text-decoration:none; padding:20px 11px 16px; margin-bottom:6px; }
    .sb-logo img { width:72px; height:auto; margin-bottom:10px; }
    .sb-logo-text span { display:block; font-family:'Playfair Display',serif; font-size:.95rem; font-weight:700; color:var(--primary); line-height:1.3; }
    .sb-logo-text em { color:var(--accent); font-style:normal; }
    .sb-logo-text small { font-size:.67rem; color:var(--text-muted); font-weight:500; display:block; margin-top:2px; }
    .sb-label { font-size:.67rem; font-weight:700; letter-spacing:1.3px; text-transform:uppercase; color:var(--text-muted); padding:13px 10px 5px; }
    .sb-nav { list-style:none; }
    .sb-link { display:flex; align-items:center; gap:9px; padding:10px 11px; border-radius:10px; font-size:.83rem; font-weight:500; color:var(--text-muted); text-decoration:none; transition:all .2s; margin-bottom:2px; cursor:pointer; }
    .sb-link i { font-size:1.05rem; min-width:19px; }
    .sb-link:hover { background:var(--surface); color:var(--primary); }
    .sb-link.active, .sb-link.open { background:linear-gradient(135deg,var(--primary),var(--primary-light)); color:#fff !important; box-shadow:0 4px 14px rgba(26,46,74,.22); }
    .sb-link .chev { margin-left:auto; font-size:.72rem; transition:transform .2s; }
    .sb-link[aria-expanded="true"] .chev { transform:rotate(180deg); }
    .sb-sub { list-style:none; padding:3px 0 3px 31px; }

    /* ── FIX UTAMA: white-space:nowrap agar teks tidak turun ke baris kedua ── */
    .sb-sub-item { display:flex; align-items:center; gap:7px; padding:8px 11px; border-radius:8px; font-size:.79rem; font-weight:500; color:var(--text-muted); text-decoration:none; transition:all .15s; margin-bottom:1px; white-space:nowrap; }
    .sb-sub-item::before { content:''; width:5px; height:5px; border-radius:50%; background:var(--border); flex-shrink:0; transition:background .15s; }
    .sb-sub-item:hover { color:var(--primary); background:var(--surface); }
    .sb-sub-item:hover::before { background:var(--primary); }
    .sb-sub-item.active { color:var(--accent); font-weight:700; }
    .sb-sub-item.active::before { background:var(--accent); }
    .sb-badge { margin-left:auto; background:var(--accent); color:#1a2e4a; font-size:.65rem; font-weight:800; padding:1px 6px; border-radius:10px; flex-shrink:0; }

    /* ══════ MAIN ══════ */
    #main {
        margin-left: var(--sidebar-w);
        padding: calc(var(--header-h) + 20px) 24px 28px;
        min-height: 100vh;
        overflow-x: hidden;
        box-sizing: border-box;
    }
    .pg-header { margin-bottom:24px; }
    .pg-header h1 { font-family:'Playfair Display',serif; font-size:1.7rem; font-weight:700; color:var(--primary); margin-bottom:4px; }
    .breadcrumb { background:none; padding:0; margin:0; }
    .breadcrumb-item, .breadcrumb-item a { font-size:.79rem; color:var(--text-muted); text-decoration:none; }
    .breadcrumb-item a:hover { color:var(--accent); }
    .breadcrumb-item.active { color:var(--accent); font-weight:600; }
    .breadcrumb-item+.breadcrumb-item::before { color:var(--border); }

    .stats-strip { display:flex; gap:14px; margin-bottom:22px; flex-wrap:wrap; }
    .stat-pill { display:flex; align-items:center; gap:10px; background:var(--card-bg); border:1px solid var(--border); border-radius:12px; padding:12px 18px; flex:1; min-width:160px; box-shadow:0 2px 8px rgba(26,46,74,.05); animation:fadeUp .4s ease both; }
    .stat-pill:nth-child(2) { animation-delay:.06s; }
    .stat-pill:nth-child(3) { animation-delay:.12s; }
    .stat-icon { width:38px; height:38px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:1.05rem; flex-shrink:0; }
    .stat-icon.warn { background:#fff8e6; color:var(--warning); }
    .stat-icon.ok   { background:#edfaf4; color:var(--success); }
    .stat-icon.info { background:#eff6ff; color:var(--info); }
    .stat-num { font-size:1.4rem; font-weight:800; color:var(--primary); line-height:1; }
    .stat-lbl { font-size:.73rem; color:var(--text-muted); margin-top:2px; }

    .main-card { background:var(--card-bg); border:1px solid var(--border); border-radius:16px; box-shadow:0 2px 14px rgba(26,46,74,.06); overflow:hidden; animation:fadeUp .4s .08s ease both; }
    .tab-bar { display:flex; align-items:center; justify-content:space-between; padding:0 24px; border-bottom:1px solid var(--border); background:var(--surface); flex-wrap:wrap; gap:8px; min-height:56px; }
    .tab-list { display:flex; gap:2px; }
    .tab-btn { display:flex; align-items:center; gap:7px; padding:16px 18px; font-size:.85rem; font-weight:600; color:var(--text-muted); border:none; background:transparent; cursor:pointer; position:relative; transition:color .2s; white-space:nowrap; }
    .tab-btn::after { content:''; position:absolute; bottom:0; left:0; right:0; height:2.5px; background:var(--primary); border-radius:2px 2px 0 0; transform:scaleX(0); transition:transform .2s; }
    .tab-btn:hover { color:var(--primary); }
    .tab-btn.active { color:var(--primary); }
    .tab-btn.active::after { transform:scaleX(1); }
    .tab-count { font-size:.65rem; font-weight:800; padding:2px 7px; border-radius:20px; line-height:1.4; }
    .tab-count.warn-c  { background:#fef3c7; color:#92400e; }
    .tab-count.muted-c { background:var(--surface); color:var(--text-muted); border:1px solid var(--border); }
    .btn-refresh { display:inline-flex; align-items:center; gap:7px; padding:8px 16px; border-radius:9px; background:var(--card-bg); border:1.5px solid var(--border); color:var(--text-muted); font-size:.81rem; font-weight:600; cursor:pointer; transition:all .2s; text-decoration:none; }
    .btn-refresh:hover { border-color:var(--primary); color:var(--primary); }
    .tab-pane { display:none; }
    .tab-pane.active { display:block; }

    table.vtbl { width:100%; border-collapse:collapse; }
    table.vtbl thead tr { background:var(--surface); }
    table.vtbl thead th { padding:11px 16px; font-size:.71rem; font-weight:700; letter-spacing:.8px; text-transform:uppercase; color:var(--text-muted); border-bottom:1.5px solid var(--border); white-space:nowrap; }
    table.vtbl thead th.tc { text-align:center; }
    table.vtbl thead th.tr { text-align:right; }
    table.vtbl tbody tr { border-bottom:1px solid var(--border); transition:background .12s; }
    table.vtbl tbody tr:last-child { border-bottom:none; }
    table.vtbl tbody tr:hover { background:#f8f9fd; }
    table.vtbl tbody td { padding:13px 16px; font-size:.84rem; color:var(--text-main); vertical-align:middle; }
    table.vtbl tbody td.tc { text-align:center; }
    table.vtbl tbody td.tr { text-align:right; }
    .t-num  { font-size:.76rem; font-weight:600; color:var(--text-muted); }
    .t-nama { font-weight:700; }
    .t-kelas span { background:#eef2ff; color:#3b52c4; border:1px solid #c7d2fe; border-radius:6px; padding:3px 10px; font-size:.74rem; font-weight:700; white-space:nowrap; }
    .t-nominal { font-weight:800; color:var(--primary); }
    .badge-bulan   { background:#dbeafe; color:#1d4ed8; border:1px solid #93c5fd; border-radius:6px; padding:3px 10px; font-size:.76rem; font-weight:700; }
    .badge-lunas   { display:inline-flex; align-items:center; gap:4px; background:#dcfce7; color:#166534; border:1px solid #86efac; border-radius:6px; padding:3px 9px; font-size:.74rem; font-weight:700; white-space:nowrap; line-height:1.4; }
    .badge-ditolak { display:inline-flex; align-items:center; gap:4px; background:#fce7e7; color:#991b1b; border:1px solid #fca5a5; border-radius:6px; padding:3px 9px; font-size:.74rem; font-weight:700; white-space:nowrap; line-height:1.4; }
    .bukti-thumb { width:54px; height:54px; object-fit:cover; border-radius:9px; border:1.5px solid var(--border); cursor:zoom-in; transition:all .2s; }
    .bukti-thumb:hover { transform:scale(1.08); box-shadow:0 4px 14px rgba(26,46,74,.15); }
    .no-bukti { font-size:.75rem; color:var(--text-muted); font-style:italic; }
    .act-wrap { display:flex; align-items:center; gap:6px; justify-content:center; }
    .btn-terima { display:inline-flex; align-items:center; gap:6px; padding:7px 14px; border-radius:8px; background:transparent; border:1.5px solid var(--success); color:var(--success); font-size:.79rem; font-weight:700; cursor:pointer; transition:all .2s; white-space:nowrap; }
    .btn-terima:hover { background:var(--success); color:#fff; box-shadow:0 3px 10px rgba(45,189,110,.3); }
    .btn-tolak { display:inline-flex; align-items:center; gap:6px; padding:7px 14px; border-radius:8px; background:transparent; border:1.5px solid var(--danger); color:var(--danger); font-size:.79rem; font-weight:700; cursor:pointer; transition:all .2s; white-space:nowrap; }
    .btn-tolak:hover { background:var(--danger); color:#fff; box-shadow:0 3px 10px rgba(231,76,107,.3); }
    .empty-state { text-align:center; padding:60px 24px; color:var(--text-muted); }
    .empty-state i  { font-size:3rem; display:block; margin-bottom:12px; opacity:.25; }
    .empty-state h5 { font-size:.95rem; font-weight:700; color:var(--primary); margin-bottom:5px; }
    .empty-state p  { font-size:.82rem; margin:0; }
    .modal-content { border:none; border-radius:16px; overflow:hidden; box-shadow:0 20px 60px rgba(26,46,74,.2); }
    .modal-header  { background:var(--surface); border-bottom:1px solid var(--border); padding:14px 20px; }
    .modal-title   { font-size:.9rem; font-weight:700; color:var(--primary); }
    .modal-body    { padding:20px; }
    .m-card-wrap { display:none; }
    .m-card { background:#fff; border:1px solid var(--border); border-radius:14px; padding:16px; margin:12px 16px; box-shadow:0 2px 8px rgba(26,46,74,.05); animation:fadeUp .3s ease both; }
    .m-card-head  { display:flex; align-items:flex-start; justify-content:space-between; margin-bottom:12px; padding-bottom:11px; border-bottom:1px solid var(--border); }
    .m-card-name  { font-weight:700; font-size:.9rem; color:var(--primary); margin-bottom:3px; }
    .m-card-kelas { font-size:.78rem; color:var(--text-muted); }
    .m-card-body  { margin-bottom:12px; }
    .m-info-row   { display:flex; justify-content:space-between; align-items:center; margin-bottom:7px; font-size:.84rem; }
    .m-info-label { color:var(--text-muted); font-weight:500; }
    .m-info-value { font-weight:700; color:var(--primary); }
    .m-card-foot  { display:flex; gap:8px; padding-top:12px; border-top:1px solid var(--border); }
    .m-card-foot .btn-terima, .m-card-foot .btn-tolak { flex:1; justify-content:center; }
    .m-bukti { width:54px; height:54px; object-fit:cover; border-radius:8px; border:1.5px solid var(--border); cursor:zoom-in; }

    /* ══════ FOOTER ══════ */
    #footer {
        margin-left: var(--sidebar-w);
        padding:16px 28px; border-top:1px solid var(--border);
        text-align:center; font-size:.77rem; color:var(--text-muted); background:var(--card-bg);
        box-sizing: border-box;
    }
    #footer strong { color:var(--primary); }
    body.sb-closed #sidebar { transform:translateX(-100%); }
    body.sb-closed #main, body.sb-closed #footer { margin-left:0; width:100%; }

    /* ══════ RESPONSIVE ══════ */
    @media(max-width:768px) {
        :root { --header-h: 56px; --sidebar-w: 240px; }

        #sidebar { transform:translateX(-100%); z-index:950; top:var(--header-h); }
        body.sb-open #sidebar { transform:translateX(0); box-shadow:4px 0 24px rgba(0,0,0,.18); }
        body.sb-open .sb-overlay { display:block; }

        #main {
            margin-left: 0 !important;
            width: 100% !important;
            padding: calc(var(--header-h) + 14px) 12px 20px !important;
        }
        #footer {
            margin-left: 0 !important;
            width: 100% !important;
            font-size:.72rem; padding:12px 14px;
        }

        #header { padding: 0 10px; overflow: visible !important; }

        .hd-pinfo { display:none !important; }
        .hd-profile .bi-chevron-down { display:none !important; }
        .hd-profile { gap:0; padding:5px; min-height:44px; }
        .hd-profile img { width:34px; height:34px; }
        .hd-right { gap:4px; }

        .notif-dropdown,
        .dd-profile-menu {
            max-width: calc(100vw - 20px);
            right: 0 !important;
            left: auto !important;
        }

        .sb-logo img { width:60px; }
        .sb-logo { padding:14px 11px 10px; }

        .pg-header { margin-bottom:14px; }
        .pg-header h1 { font-size:1.2rem; }

        .stats-strip { gap:10px; }
        .stat-pill { min-width:140px; padding:10px 14px; }

        table.vtbl { display:none; }
        .m-card-wrap { display:block; }

        .tab-btn { padding:14px 12px; font-size:.8rem; }
        .tab-btn i { display:none; }
    }

    @media(max-width:360px) {
        :root { --header-h: 52px; }
        #main { padding: calc(var(--header-h) + 10px) 9px 14px !important; }
        .hd-toggle { font-size:1.15rem; }
    }

    @keyframes fadeUp { from{opacity:0;transform:translateY(14px)} to{opacity:1;transform:translateY(0)} }
    @keyframes pulse  { 0%,100%{transform:scale(1)} 50%{transform:scale(1.15)} }
    .pulse-anim { animation:pulse 1.5s infinite; }
    </style>
</head>
<body>

<header id="header">
    <div class="hd-left">
        <i class="bi bi-list hd-toggle" id="toggleSidebar"></i>
    </div>
    <div class="hd-right">

        <!-- Bell -->
        <div class="dropdown">
            <div class="hd-notif-btn" data-bs-toggle="dropdown" aria-expanded="false" role="button">
                <i class="bi bi-bell<?= $jumlahNotif > 0 ? '-fill' : '' ?>"></i>
                <?php if ($totalNotifikasi > 0): ?>
                    <span class="hd-notif-count warning<?= $jumlahNotif > 0 ? ' pulse-anim' : '' ?>">
                        <?= $totalNotifikasi ?>
                    </span>
                <?php endif; ?>
            </div>
            <ul class="dropdown-menu dropdown-menu-end notif-dropdown">
                <li>
                    <div class="notif-dd-head">
                        <span><?= $jumlahNotif > 0 ? $jumlahNotif.' permintaan baru' : 'Notifikasi' ?></span>
                        <?php if ($jumlahNotif > 0): ?><a href="verifikasi.php">Lihat Semua</a><?php endif; ?>
                    </div>
                </li>
                <?php
                if ($jumlahNotif > 0) {
                    $q3 = mysqli_query($koneksi, "SELECT p.*,s.nama_lengkap FROM pembayaran p JOIN siswa s ON p.id_siswa=s.id_siswa WHERE p.status='MENUNGGU' ORDER BY p.tanggal DESC LIMIT 3");
                    while ($n = mysqli_fetch_assoc($q3)): ?>
                <li><div class="notif-item">
                    <div class="notif-item-icon warn"><i class="bi bi-clock-fill"></i></div>
                    <div class="notif-item-text">
                        <h5><?= htmlspecialchars($n['nama_lengkap']) ?></h5>
                        <p>Menunggu verifikasi &mdash; <?= date('d M H:i', strtotime($n['tanggal'])) ?></p>
                    </div>
                </div></li>
                    <?php endwhile;
                }
                if ($jumlahLunasHariIni > 0) {
                    $q4 = mysqli_query($koneksi, "SELECT p.*,s.nama_lengkap FROM pembayaran p JOIN siswa s ON p.id_siswa=s.id_siswa WHERE p.status='LUNAS' AND DATE(p.tanggal)=CURDATE() ORDER BY p.tanggal DESC LIMIT 3");
                    while ($l = mysqli_fetch_assoc($q4)): ?>
                <li><div class="notif-item">
                    <div class="notif-item-icon ok"><i class="bi bi-check-circle-fill"></i></div>
                    <div class="notif-item-text">
                        <h5><?= htmlspecialchars($l['nama_lengkap']) ?></h5>
                        <p>Lunas Rp <?= number_format($l['jumlah_bayar'],0,',','.') ?> &mdash; <?= date('d M H:i', strtotime($l['tanggal'])) ?></p>
                    </div>
                </div></li>
                    <?php endwhile;
                }
                if ($jumlahNotif == 0 && $jumlahLunasHariIni == 0): ?>
                <li><div class="notif-empty">
                    <i class="bi bi-bell-slash" style="font-size:1.4rem;display:block;margin-bottom:6px;"></i>
                    Tidak ada notifikasi
                </div></li>
                <?php endif; ?>
                <li><div class="notif-dd-footer"><a href="verifikasi.php">Tampilkan semua permintaan</a></div></li>
            </ul>
        </div>

        <!-- Profil -->
        <div class="dropdown">
            <a class="hd-profile" href="#" data-bs-toggle="dropdown" aria-expanded="false">
                <img src="<?= $foto_profil ?>" alt="Profil">
                <div class="hd-pinfo">
                    <div class="hd-pname"><?= htmlspecialchars($nama) ?></div>
                    <div class="hd-prole"><?= htmlspecialchars($jabatan) ?></div>
                </div>
                <i class="bi bi-chevron-down"></i>
            </a>
            <ul class="dropdown-menu dropdown-menu-end dd-profile-menu">
                <li><div class="dd-head"><h6><?= htmlspecialchars($nama) ?></h6><span><?= htmlspecialchars($jabatan) ?></span></div></li>
                <li><a class="dropdown-item" href="biodata.php"><i class="bi bi-person-circle"></i> Profil Saya</a></li>
                <li><a class="dropdown-item" href="ubah-password.php"><i class="bi bi-shield-lock"></i> Ubah Password</a></li>
                <li><hr style="margin:5px 0;border-color:var(--border);"></li>
                <li><a class="dropdown-item dd-danger" href="../auth/logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
            </ul>
        </div>
    </div>
</header>

<div class="sb-overlay" id="sbOverlay"></div>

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
        <li>
            <a class="sb-link <?= $aktifTransaksi?'open':'' ?>" data-bs-toggle="collapse" data-bs-target="#sub-trx" aria-expanded="<?= $aktifTransaksi?'true':'false' ?>">
                <i class="bi bi-wallet2"></i> Transaksi <i class="bi bi-chevron-down chev"></i>
            </a>
            <ul class="sb-sub collapse <?= $aktifTransaksi?'show':'' ?>" id="sub-trx">
                <li><a href="pembayaran_tunai.php" class="sb-sub-item <?= $current_page=='pembayaran_tunai.php'?'active':'' ?>">Pembayaran Tunai</a></li>
                <li>
                    <a href="verifikasi.php" class="sb-sub-item <?= $current_page=='verifikasi.php'?'active':'' ?>" style="justify-content:space-between;">
                        <span>Verifikasi Pembayaran</span>
                        <?php if ($countBayar > 0): ?><span class="sb-badge"><?= $countBayar ?></span><?php endif; ?>
                    </a>
                </li>
            </ul>
        </li>
        <li>
            <a class="sb-link <?= $aktifLaporan?'open':'' ?>" data-bs-toggle="collapse" data-bs-target="#sub-lap" aria-expanded="<?= $aktifLaporan?'true':'false' ?>">
                <i class="bi bi-file-earmark-bar-graph"></i> Laporan <i class="bi bi-chevron-down chev"></i>
            </a>
            <ul class="sb-sub collapse <?= $aktifLaporan?'show':'' ?>" id="sub-lap">
                <li><a href="monitoring_pembayaran.php" class="sb-sub-item <?= $current_page=='monitoring_pembayaran.php'?'active':'' ?>">Rekap Pembayaran</a></li>
                <li><a href="laporan_spp.php"           class="sb-sub-item <?= $current_page=='laporan_spp.php'?'active':'' ?>">Laporan Lunas</a></li>
                <li><a href="lapTunggakan.php"          class="sb-sub-item <?= $current_page=='lapTunggakan.php'?'active':'' ?>">Laporan Tunggakan</a></li>
            </ul>
        </li>
    </ul>
</aside>

<main id="main">
    <div class="pg-header">
        <h1>Verifikasi Pembayaran</h1>
        <nav><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="dashboard.php"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item">Transaksi</li>
            <li class="breadcrumb-item active">Verifikasi Pembayaran</li>
        </ol></nav>
    </div>

    <div class="stats-strip">
        <div class="stat-pill">
            <div class="stat-icon warn"><i class="bi bi-hourglass-split"></i></div>
            <div><div class="stat-num"><?= $jumlah_pending ?></div><div class="stat-lbl">Menunggu Verifikasi</div></div>
        </div>
        <div class="stat-pill">
            <div class="stat-icon ok"><i class="bi bi-check-circle-fill"></i></div>
            <div><div class="stat-num"><?= $jumlahLunasHariIni ?></div><div class="stat-lbl">Lunas Hari Ini</div></div>
        </div>
        <div class="stat-pill">
            <div class="stat-icon info"><i class="bi bi-clock-history"></i></div>
            <div><div class="stat-num"><?= $jumlah_riwayat ?></div><div class="stat-lbl">Total Riwayat</div></div>
        </div>
    </div>

    <div class="main-card">
        <div class="tab-bar">
            <div class="tab-list">
                <button class="tab-btn active" data-tab="pending">
                    <i class="bi bi-hourglass-split"></i> Menunggu
                    <?php if ($jumlah_pending > 0): ?><span class="tab-count warn-c"><?= $jumlah_pending ?></span><?php endif; ?>
                </button>
                <button class="tab-btn" data-tab="riwayat">
                    <i class="bi bi-clock-history"></i> Riwayat
                    <?php if ($jumlah_riwayat > 0): ?><span class="tab-count muted-c"><?= $jumlah_riwayat ?></span><?php endif; ?>
                </button>
            </div>
            <button class="btn-refresh" onclick="location.reload()">
                <i class="bi bi-arrow-clockwise"></i>
                <span class="d-none d-sm-inline">Refresh</span>
            </button>
        </div>

        <!-- TAB MENUNGGU -->
        <div class="tab-pane active" id="tab-pending">
            <div style="overflow-x:auto;">
                <table class="vtbl">
                    <thead><tr>
                        <th class="tc" style="width:46px;">No</th>
                        <th>Nama Siswa</th>
                        <th class="tc">Kelas</th>
                        <th class="tc">Bulan</th>
                        <th class="tr">Jumlah</th>
                        <th class="tc">Bukti</th>
                        <th class="tc">Tanggal</th>
                        <th class="tc" style="width:180px;">Aksi</th>
                    </tr></thead>
                    <tbody>
                    <?php if (!empty($arrPending)): $no = 1; foreach ($arrPending as $d):
                        $ns = htmlspecialchars($d['nama_siswa'] ?? 'Siswa Tidak Dikenal'); ?>
                    <tr>
                        <td class="tc t-num"><?= $no++ ?></td>
                        <td class="t-nama"><?= $ns ?></td>
                        <td class="tc t-kelas"><span><?= htmlspecialchars($d['kelas'] ?? '-') ?></span></td>
                        <td class="tc"><span class="badge-bulan"><?= htmlspecialchars($d['bulan']) ?></span></td>
                        <td class="tr t-nominal">Rp <?= number_format($d['jumlah_bayar'], 0, ',', '.') ?></td>
                        <td class="tc">
                            <?php if (!empty($d['bukti_transfer'])): ?>
                                <img src="../assets/img/bukti/<?= $d['bukti_transfer'] ?>" class="bukti-thumb"
                                     data-bs-toggle="modal" data-bs-target="#mB<?= $d['id_pembayaran'] ?>">
                                <div class="modal fade" id="mB<?= $d['id_pembayaran'] ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
                                        <div class="modal-header">
                                            <h6 class="modal-title"><i class="bi bi-image me-2" style="color:var(--info);"></i>Bukti — <?= $ns ?></h6>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <img src="../assets/img/bukti/<?= $d['bukti_transfer'] ?>" class="img-fluid rounded-3 shadow-sm" style="width:100%;">
                                        </div>
                                    </div></div>
                                </div>
                            <?php else: ?>
                                <span class="no-bukti">Tanpa Bukti</span>
                            <?php endif; ?>
                        </td>
                        <td class="tc" style="font-size:.78rem;color:var(--text-muted);white-space:nowrap;">
                            <?= date('d/m/Y', strtotime($d['tanggal'])) ?><br>
                            <span style="font-size:.71rem;"><?= date('H:i', strtotime($d['tanggal'])) ?></span>
                        </td>
                        <td class="tc">
                            <div class="act-wrap">
                                <button class="btn-terima" onclick="konfirmasiTerima(<?= $d['id_pembayaran'] ?>,'<?= addslashes($ns) ?>')">
                                    <i class="bi bi-check-lg"></i> Terima
                                </button>
                                <button class="btn-tolak" onclick="konfirmasiTolak(<?= $d['id_pembayaran'] ?>,'<?= addslashes($ns) ?>')">
                                    <i class="bi bi-x-lg"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; else: ?>
                    <tr><td colspan="8">
                        <div class="empty-state">
                            <i class="bi bi-inbox"></i>
                            <h5>Tidak Ada Antrean</h5>
                            <p>Semua pembayaran sudah diproses.</p>
                        </div>
                    </td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Mobile Cards -->
            <div class="m-card-wrap">
                <?php if (!empty($arrPending)): foreach ($arrPending as $d):
                    $ns = htmlspecialchars($d['nama_siswa'] ?? 'Siswa Tidak Dikenal'); ?>
                <div class="m-card">
                    <div class="m-card-head">
                        <div>
                            <div class="m-card-name"><?= $ns ?></div>
                            <div class="m-card-kelas">Kelas <?= htmlspecialchars($d['kelas'] ?? '-') ?></div>
                        </div>
                        <?php if (!empty($d['bukti_transfer'])): ?>
                        <img src="../assets/img/bukti/<?= $d['bukti_transfer'] ?>" class="m-bukti"
                             data-bs-toggle="modal" data-bs-target="#mBM<?= $d['id_pembayaran'] ?>">
                        <div class="modal fade" id="mBM<?= $d['id_pembayaran'] ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
                                <div class="modal-header">
                                    <h6 class="modal-title">Bukti Transfer</h6>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <img src="../assets/img/bukti/<?= $d['bukti_transfer'] ?>" class="img-fluid rounded-3">
                                </div>
                            </div></div>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="m-card-body">
                        <div class="m-info-row"><span class="m-info-label">Bulan</span><span class="badge-bulan"><?= htmlspecialchars($d['bulan']) ?></span></div>
                        <div class="m-info-row"><span class="m-info-label">Jumlah</span><span class="m-info-value">Rp <?= number_format($d['jumlah_bayar'], 0, ',', '.') ?></span></div>
                        <div class="m-info-row"><span class="m-info-label">Tanggal</span><span style="font-size:.8rem;color:var(--text-muted);"><?= date('d/m/Y H:i', strtotime($d['tanggal'])) ?></span></div>
                    </div>
                    <div class="m-card-foot">
                        <button class="btn-terima" onclick="konfirmasiTerima(<?= $d['id_pembayaran'] ?>,'<?= addslashes($ns) ?>')">
                            <i class="bi bi-check-lg"></i> Terima
                        </button>
                        <button class="btn-tolak" onclick="konfirmasiTolak(<?= $d['id_pembayaran'] ?>,'<?= addslashes($ns) ?>')">
                            <i class="bi bi-x-lg"></i> Tolak
                        </button>
                    </div>
                </div>
                <?php endforeach; else: ?>
                <div class="empty-state" style="margin:16px;">
                    <i class="bi bi-inbox"></i>
                    <h5>Tidak Ada Antrean</h5>
                    <p>Tidak ada pembayaran yang menunggu verifikasi.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- TAB RIWAYAT -->
        <div class="tab-pane" id="tab-riwayat">
            <div style="overflow-x:auto;">
                <table class="vtbl">
                    <thead><tr>
                        <th class="tc" style="width:46px;">No</th>
                        <th>Nama Siswa</th>
                        <th class="tc">Kelas</th>
                        <th class="tc">Bulan</th>
                        <th class="tr">Jumlah</th>
                        <th class="tc">Status</th>
                        <th>Diverifikasi Oleh</th>
                        <th class="tc">Waktu</th>
                    </tr></thead>
                    <tbody>
                    <?php if (!empty($arrRiwayat)): $no = 1; foreach ($arrRiwayat as $r):
                        $ns = htmlspecialchars($r['nama_siswa'] ?? 'Siswa Tidak Dikenal'); ?>
                    <tr>
                        <td class="tc t-num"><?= $no++ ?></td>
                        <td class="t-nama"><?= $ns ?></td>
                        <td class="tc t-kelas"><span><?= htmlspecialchars($r['kelas'] ?? '-') ?></span></td>
                        <td class="tc"><span class="badge-bulan"><?= htmlspecialchars($r['bulan']) ?></span></td>
                        <td class="tr t-nominal">Rp <?= number_format($r['jumlah_bayar'], 0, ',', '.') ?></td>
                        <td class="tc">
                            <?php if ($r['status'] == 'LUNAS'): ?>
                                <span class="badge-lunas">&#10003; LUNAS</span>
                            <?php else: ?>
                                <span class="badge-ditolak">&#10005; DITOLAK</span>
                            <?php endif; ?>
                        </td>
                        <td style="font-size:.82rem;color:var(--text-muted);"><?= htmlspecialchars($r['nama_bendahara'] ?? '-') ?></td>
                        <td class="tc" style="font-size:.78rem;color:var(--text-muted);white-space:nowrap;">
                            <?= $r['approved_at'] ? date('d/m/Y', strtotime($r['approved_at'])) : '-' ?><br>
                            <?= $r['approved_at'] ? '<span style="font-size:.71rem;">'.date('H:i', strtotime($r['approved_at'])).'</span>' : '' ?>
                        </td>
                    </tr>
                    <?php endforeach; else: ?>
                    <tr><td colspan="8">
                        <div class="empty-state">
                            <i class="bi bi-archive"></i>
                            <h5>Belum Ada Riwayat</h5>
                            <p>Riwayat verifikasi pembayaran akan muncul di sini.</p>
                        </div>
                    </td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Mobile Cards Riwayat -->
            <div class="m-card-wrap">
                <?php if (!empty($arrRiwayat)): foreach ($arrRiwayat as $r):
                    $ns = htmlspecialchars($r['nama_siswa'] ?? 'Siswa Tidak Dikenal'); ?>
                <div class="m-card">
                    <div class="m-card-head">
                        <div>
                            <div class="m-card-name"><?= $ns ?></div>
                            <div class="m-card-kelas">Kelas <?= htmlspecialchars($r['kelas'] ?? '-') ?></div>
                        </div>
                        <?php if ($r['status'] == 'LUNAS'): ?>
                            <span class="badge-lunas">&#10003; LUNAS</span>
                        <?php else: ?>
                            <span class="badge-ditolak">&#10005; DITOLAK</span>
                        <?php endif; ?>
                    </div>
                    <div class="m-card-body">
                        <div class="m-info-row"><span class="m-info-label">Bulan</span><span class="badge-bulan"><?= htmlspecialchars($r['bulan']) ?></span></div>
                        <div class="m-info-row"><span class="m-info-label">Jumlah</span><span class="m-info-value">Rp <?= number_format($r['jumlah_bayar'], 0, ',', '.') ?></span></div>
                        <div class="m-info-row"><span class="m-info-label">Diverifikasi</span><span style="font-size:.8rem;color:var(--text-muted);"><?= htmlspecialchars($r['nama_bendahara'] ?? '-') ?></span></div>
                        <div class="m-info-row"><span class="m-info-label">Waktu</span><span style="font-size:.8rem;color:var(--text-muted);"><?= $r['approved_at'] ? date('d/m/Y H:i', strtotime($r['approved_at'])) : '-' ?></span></div>
                    </div>
                </div>
                <?php endforeach; else: ?>
                <div class="empty-state" style="margin:16px;">
                    <i class="bi bi-archive"></i>
                    <h5>Belum Ada Riwayat</h5>
                    <p>Riwayat verifikasi akan muncul di sini.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>

    </div>
</main>

<footer id="footer">
    &copy; <?= date('Y') ?> &nbsp;&mdash;&nbsp; <strong>MA Ma'arif Cilageni Kadungora</strong>. All Rights Reserved.
</footer>

<script src="../assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/main.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
const toggleBtn = document.getElementById('toggleSidebar');
const overlay   = document.getElementById('sbOverlay');

toggleBtn.addEventListener('click', () => {
    if (window.innerWidth <= 768) {
        document.body.classList.toggle('sb-open');
        document.body.classList.remove('sb-closed');
    } else {
        document.body.classList.toggle('sb-closed');
        document.body.classList.remove('sb-open');
    }
});
overlay.addEventListener('click', () => document.body.classList.remove('sb-open'));
document.querySelectorAll('#sidebar a[href]').forEach(l => l.addEventListener('click', () => {
    if (window.innerWidth <= 768) document.body.classList.remove('sb-open');
}));
window.addEventListener('resize', () => {
    if (window.innerWidth > 768) document.body.classList.remove('sb-open');
    else document.body.classList.remove('sb-closed');
});

document.querySelectorAll('.tab-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        const target = btn.dataset.tab;
        document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
        document.querySelectorAll('.tab-pane').forEach(p => p.classList.remove('active'));
        btn.classList.add('active');
        document.getElementById('tab-' + target).classList.add('active');
    });
});

function konfirmasiTerima(id, nama) {
    Swal.fire({
        title: 'Setujui Pembayaran?',
        html: 'Terima pembayaran dari <strong>' + nama + '</strong>?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#2dbd6e',
        cancelButtonColor: '#7a84a0',
        confirmButtonText: '<i class="bi bi-check-lg me-1"></i> Ya, Terima!',
        cancelButtonText: 'Batal'
    }).then(r => { if (r.isConfirmed) location.href = '?setujui=' + id; });
}

function konfirmasiTolak(id, nama) {
    Swal.fire({
        title: 'Tolak Pembayaran?',
        html: 'Tolak pembayaran dari <strong>' + nama + '</strong>?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#e74c6b',
        cancelButtonColor: '#7a84a0',
        confirmButtonText: '<i class="bi bi-x-lg me-1"></i> Ya, Tolak!',
        cancelButtonText: 'Batal'
    }).then(r => { if (r.isConfirmed) location.href = '?tolak=' + id; });
}

<?php if (isset($_SESSION['notif'])): ?>
Swal.fire({
    icon:  '<?= $_SESSION['notif']['type'] ?>',
    title: '<?= addslashes($_SESSION['notif']['title']) ?>',
    text:  '<?= addslashes($_SESSION['notif']['message']) ?>',
    timer: 2200,
    showConfirmButton: false
});
<?php unset($_SESSION['notif']); endif; ?>
</script>
</body>
</html>