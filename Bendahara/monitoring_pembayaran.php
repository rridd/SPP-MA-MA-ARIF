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

$filter_nama   = $_GET['nama']   ?? '';
$filter_status = $_GET['status'] ?? '';

$where = [];
if ($filter_nama !== '') {
    $ns = mysqli_real_escape_string($koneksi, $filter_nama);
    $where[] = "s.nama_lengkap LIKE '%$ns%'";
}
if ($filter_status !== '') {
    $ss = mysqli_real_escape_string($koneksi, $filter_status);
    $where[] = "p.status = '$ss'";
}
$where_sql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

/* ── PAGINATION ── */
$per_page    = (int)($_GET['per_page'] ?? 15);
$allowed_pp  = [10, 15, 25, 50];
if (!in_array($per_page, $allowed_pp)) $per_page = 15;

$count_res   = mysqli_query($koneksi,
    "SELECT COUNT(*) AS total
     FROM pembayaran p
     JOIN siswa s ON p.id_siswa = s.id_siswa
     $where_sql"
);
$jumlah_data = mysqli_fetch_assoc($count_res)['total'] ?? 0;
$total_pages = max(1, (int)ceil($jumlah_data / $per_page));

$page_now    = max(1, min((int)($_GET['page'] ?? 1), $total_pages));
$offset      = ($page_now - 1) * $per_page;

$data = mysqli_query($koneksi,
    "SELECT p.*, s.nama_lengkap, s.kelas, p.tahun_ajaran,
            pg.nama_lengkap AS verifikator_nama, pg.jabatan AS verifikator_jabatan
     FROM pembayaran p
     JOIN siswa s ON p.id_siswa = s.id_siswa
     LEFT JOIN pegawai pg ON p.approved_by = pg.id_user
     $where_sql
     ORDER BY p.tanggal DESC
     LIMIT $per_page OFFSET $offset"
) or die(mysqli_error($koneksi));

$total_lunas    = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS c FROM pembayaran WHERE status='LUNAS'"))['c'] ?? 0;
$total_menunggu = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS c FROM pembayaran WHERE status='MENUNGGU'"))['c'] ?? 0;
$total_ditolak  = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS c FROM pembayaran WHERE status='DITOLAK'"))['c'] ?? 0;
$total_nominal  = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT SUM(jumlah_bayar) AS s FROM pembayaran WHERE status='LUNAS'"))['s'] ?? 0;

/* helper: build URL dengan param tertentu */
function page_url($p, $filter_nama, $filter_status, $per_page) {
    $q = http_build_query(array_filter([
        'nama'     => $filter_nama,
        'status'   => $filter_status,
        'per_page' => $per_page != 15 ? $per_page : '',
        'page'     => $p,
    ], fn($v) => $v !== '' && $v !== null));
    return '?' . $q;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap Pembayaran | Bendahara</title>
    <link href="../assets/img/apple-touch-icon.png" rel="icon">
    <link href="../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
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
    *, *::before, *::after { box-sizing:border-box; margin:0; padding:0; }
    html, body { overflow-x:hidden; max-width:100%; }
    body { font-family:'Plus Jakarta Sans',sans-serif; background:var(--surface); color:var(--text-main); }

    /* ══ HEADER ══ */
    #header {
        background:var(--primary) !important;
        border-bottom:1px solid rgba(201,168,76,.2);
        box-shadow:0 2px 18px rgba(10,20,40,.4);
        height:var(--header-h); padding:0 14px;
        position:fixed; top:0; left:0; right:0; z-index:1000;
        display:flex; align-items:center; justify-content:space-between;
        width:100%; overflow:visible;
    }
    .hd-left { display:flex; align-items:center; gap:10px; flex-shrink:0; }
    .hd-toggle { color:rgba(255,255,255,.65); font-size:1.35rem; cursor:pointer; transition:color .2s; padding:6px; border-radius:6px; }
    .hd-toggle:hover { color:var(--accent); }
    .hd-right { display:flex; align-items:center; gap:10px; flex-shrink:0; position:relative; z-index:1010; }

    .hd-notif-btn {
        position:relative; display:flex; align-items:center; justify-content:center;
        color:rgba(255,255,255,.8); font-size:1.25rem; cursor:pointer; transition:color .2s;
        padding:8px; border-radius:8px; min-width:44px; min-height:44px;
    }
    .hd-notif-btn:hover { color:var(--accent); }
    .hd-notif-count {
        position:absolute; top:2px; right:2px;
        min-width:18px; height:18px; border-radius:9px;
        background:var(--accent); color:#1a2e4a;
        font-size:.64rem; font-weight:800;
        display:flex; align-items:center; justify-content:center;
        padding:0 4px; border:2px solid var(--primary); pointer-events:none;
    }
    .hd-notif-count.warning { background:var(--accent); }
    .hd-notif-count.danger  { background:var(--accent); }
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

    .hd-profile { display:flex; align-items:center; gap:8px; cursor:pointer; text-decoration:none; transition:opacity .2s; padding:5px; border-radius:8px; min-height:44px; }
    .hd-profile:hover { opacity:.8; }
    .hd-profile img { width:34px; height:34px; border-radius:8px; object-fit:cover; border:1.5px solid var(--accent); flex-shrink:0; }
    .hd-pinfo { display:flex; flex-direction:column; min-width:0; }
    .hd-pname { font-size:.81rem; font-weight:600; color:#fff; line-height:1.3; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; max-width:130px; }
    .hd-prole { font-size:.7rem; color:rgba(255,255,255,.55); }
    .hd-profile .bi-chevron-down { color:rgba(255,255,255,.5); font-size:.72rem; }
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

    /* ══ SIDEBAR ══ */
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
    .sb-sub-item { display:flex; align-items:center; gap:7px; padding:8px 11px; border-radius:8px; font-size:.79rem; font-weight:500; color:var(--text-muted); text-decoration:none; transition:all .15s; margin-bottom:1px; white-space:nowrap; }
    .sb-sub-item::before { content:''; width:5px; height:5px; border-radius:50%; background:var(--border); flex-shrink:0; transition:background .15s; }
    .sb-sub-item:hover { color:var(--primary); background:var(--surface); }
    .sb-sub-item:hover::before { background:var(--primary); }
    .sb-sub-item.active { color:var(--accent); font-weight:700; }
    .sb-sub-item.active::before { background:var(--accent); }
    .sb-badge { margin-left:auto; background:var(--accent); color:#1a2e4a; font-size:.65rem; font-weight:800; padding:1px 6px; border-radius:10px; flex-shrink:0; }

    /* ══ MAIN ══ */
    #main { margin-left:var(--sidebar-w); padding:calc(var(--header-h) + 20px) 24px 28px; min-height:100vh; overflow-x:hidden; box-sizing:border-box; }
    .pg-header { margin-bottom:24px; }
    .pg-header h1 { font-family:'Playfair Display',serif; font-size:1.7rem; font-weight:700; color:var(--primary); margin-bottom:4px; }
    .breadcrumb { background:none; padding:0; margin:0; }
    .breadcrumb-item, .breadcrumb-item a { font-size:.79rem; color:var(--text-muted); text-decoration:none; }
    .breadcrumb-item a:hover { color:var(--accent); }
    .breadcrumb-item.active { color:var(--accent); font-weight:600; }
    .breadcrumb-item+.breadcrumb-item::before { color:var(--border); }

    .summary-grid { display:grid; grid-template-columns:repeat(4,1fr); gap:14px; margin-bottom:22px; }
    .sum-card { background:var(--card-bg); border:1px solid var(--border); border-radius:14px; padding:18px 20px; display:flex; align-items:center; gap:14px; box-shadow:0 2px 8px rgba(26,46,74,.05); animation:fadeUp .4s ease both; }
    .sum-card:nth-child(2) { animation-delay:.06s; }
    .sum-card:nth-child(3) { animation-delay:.12s; }
    .sum-card:nth-child(4) { animation-delay:.18s; }
    .sum-icon { width:44px; height:44px; border-radius:12px; display:flex; align-items:center; justify-content:center; font-size:1.15rem; flex-shrink:0; }
    .sum-icon.green  { background:#edfaf4; color:var(--success); }
    .sum-icon.yellow { background:#fff8e6; color:var(--warning); }
    .sum-icon.red    { background:#fff0f3; color:var(--danger); }
    .sum-icon.blue   { background:#eff6ff; color:var(--info); }
    .sum-num { font-size:1.35rem; font-weight:800; color:var(--primary); line-height:1; }
    .sum-lbl { font-size:.73rem; color:var(--text-muted); margin-top:3px; }

    .filter-card { background:var(--card-bg); border:1px solid var(--border); border-radius:14px; padding:18px 22px; margin-bottom:18px; animation:fadeUp .4s .1s ease both; box-shadow:0 2px 8px rgba(26,46,74,.05); }
    .filter-card .fc-label { font-size:.74rem; font-weight:700; color:var(--text-muted); margin-bottom:6px; text-transform:uppercase; letter-spacing:.6px; }
    .fc-control { border:1.5px solid var(--border); border-radius:9px; height:40px; font-size:.83rem; color:var(--text-main); padding:0 12px; font-family:'Plus Jakarta Sans',sans-serif; background:#fff; transition:border-color .18s; width:100%; }
    .fc-control:focus { border-color:var(--primary); box-shadow:0 0 0 3px rgba(26,46,74,.1); outline:none; }
    .fc-search-wrap { display:flex; border:1.5px solid var(--border); border-radius:9px; overflow:hidden; transition:border-color .18s; }
    .fc-search-wrap:focus-within { border-color:var(--primary); box-shadow:0 0 0 3px rgba(26,46,74,.1); }
    .fc-search-wrap input { border:none !important; box-shadow:none !important; border-radius:0; }
    .fc-search-btn { background:var(--primary); border:none; color:#fff; padding:0 16px; font-size:.85rem; cursor:pointer; transition:background .2s; flex-shrink:0; }
    .fc-search-btn:hover { background:var(--primary-light); }
    .fc-reset { display:inline-flex; align-items:center; gap:7px; height:40px; padding:0 18px; border-radius:9px; background:var(--surface); border:1.5px solid var(--border); color:var(--text-muted); font-size:.82rem; font-weight:600; text-decoration:none; cursor:pointer; transition:all .2s; white-space:nowrap; }
    .fc-reset:hover { border-color:var(--primary); color:var(--primary); background:#fff; }

    /* ══ TABLE CARD ══ */
    .table-card { background:var(--card-bg); border:1px solid var(--border); border-radius:16px; box-shadow:0 2px 14px rgba(26,46,74,.06); overflow:hidden; animation:fadeUp .4s .14s ease both; }
    .tc-header { padding:15px 22px; border-bottom:1px solid var(--border); background:var(--surface); display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; }
    .tc-title { font-family:'Playfair Display',serif; font-size:1rem; font-weight:700; color:var(--primary); display:flex; align-items:center; gap:9px; }
    .tc-count { font-size:.72rem; background:#dbeafe; color:#1d4ed8; padding:2px 9px; border-radius:20px; font-weight:700; }
    .tc-pp { display:flex; align-items:center; gap:8px; font-size:.78rem; color:var(--text-muted); }
    .tc-pp select { border:1.5px solid var(--border); border-radius:7px; height:32px; font-size:.78rem; padding:0 8px; color:var(--text-main); background:#fff; cursor:pointer; font-family:'Plus Jakarta Sans',sans-serif; }
    .tc-pp select:focus { outline:none; border-color:var(--primary); }

    table.dtbl { width:100%; border-collapse:collapse; }
    table.dtbl thead tr { background:var(--surface); }
    table.dtbl thead th { padding:11px 14px; font-size:.71rem; font-weight:700; letter-spacing:.8px; text-transform:uppercase; color:var(--text-muted); border-bottom:1.5px solid var(--border); white-space:nowrap; }
    table.dtbl thead th.tc { text-align:center; }
    table.dtbl thead th.tr { text-align:right; }
    table.dtbl tbody tr { border-bottom:1px solid var(--border); transition:background .12s; }
    table.dtbl tbody tr:last-child { border-bottom:none; }
    table.dtbl tbody tr:hover { background:#f8f9fd; }
    table.dtbl tbody td { padding:12px 14px; font-size:.83rem; color:var(--text-main); vertical-align:middle; }
    table.dtbl tbody td.tc { text-align:center; }
    table.dtbl tbody td.tr { text-align:right; }
    .t-num  { font-size:.76rem; font-weight:600; color:var(--text-muted); }
    .t-nama { font-weight:700; }
    .t-kelas span { background:#eef2ff; color:#3b52c4; border:1px solid #c7d2fe; border-radius:6px; padding:2px 9px; font-size:.73rem; font-weight:700; white-space:nowrap; }
    .t-nominal { font-weight:800; color:var(--primary); white-space:nowrap; }
    .badge-transfer { display:inline-flex; align-items:center; gap:4px; background:#eff6ff; color:#1d4ed8; border:1px solid #93c5fd; border-radius:6px; padding:3px 9px; font-size:.72rem; font-weight:700; white-space:nowrap; }
    .badge-cash     { display:inline-flex; align-items:center; gap:4px; background:#f0fdf4; color:#166534; border:1px solid #86efac; border-radius:6px; padding:3px 9px; font-size:.72rem; font-weight:700; white-space:nowrap; }
    .badge-manual   { display:inline-flex; align-items:center; gap:4px; background:#f0f9ff; color:#0369a1; border:1px solid #7dd3fc; border-radius:6px; padding:3px 9px; font-size:.72rem; font-weight:700; white-space:nowrap; }
    .badge-lunas    { display:inline-flex; align-items:center; gap:4px; background:#dcfce7; color:#166534; border:1px solid #86efac; border-radius:6px; padding:3px 10px; font-size:.74rem; font-weight:700; white-space:nowrap; line-height:1.5; }
    .badge-menunggu { display:inline-flex; align-items:center; gap:4px; background:#fef3c7; color:#92400e; border:1px solid #fcd34d; border-radius:6px; padding:3px 10px; font-size:.74rem; font-weight:700; white-space:nowrap; line-height:1.5; }
    .badge-ditolak  { display:inline-flex; align-items:center; gap:4px; background:#fce7e7; color:#991b1b; border:1px solid #fca5a5; border-radius:6px; padding:3px 10px; font-size:.74rem; font-weight:700; white-space:nowrap; line-height:1.5; }
    .verif-name { font-weight:600; font-size:.82rem; color:var(--text-main); }
    .verif-role { display:inline-block; margin-top:3px; font-size:.67rem; padding:2px 7px; border-radius:20px; font-weight:700; }
    .verif-role.bendahara { background:#eff6ff; color:#1d4ed8; }
    .verif-role.staff     { background:#f4f4f5; color:#52525b; }
    .empty-state { text-align:center; padding:60px 24px; color:var(--text-muted); }
    .empty-state i { font-size:3rem; display:block; margin-bottom:12px; opacity:.25; }
    .empty-state h5 { font-size:.95rem; font-weight:700; color:var(--primary); margin-bottom:5px; }
    .empty-state p  { font-size:.82rem; margin:0; }

    /* ══ PAGINATION ══ */
    .pg-footer {
        display:flex; align-items:center; justify-content:space-between;
        padding:14px 22px; border-top:1px solid var(--border);
        background:var(--surface); flex-wrap:wrap; gap:10px;
    }
    .pg-info { font-size:.78rem; color:var(--text-muted); }
    .pg-info strong { color:var(--primary); }
    .pg-nav { display:flex; align-items:center; gap:4px; flex-wrap:wrap; }
    .pg-btn {
        display:inline-flex; align-items:center; justify-content:center;
        min-width:34px; height:34px; padding:0 10px;
        border-radius:8px; font-size:.8rem; font-weight:600;
        text-decoration:none; transition:all .18s;
        border:1.5px solid var(--border); color:var(--text-muted); background:#fff;
    }
    .pg-btn:hover:not(.disabled) { border-color:var(--primary); color:var(--primary); background:var(--surface); }
    .pg-btn.active { background:var(--primary); border-color:var(--primary); color:#fff; box-shadow:0 2px 8px rgba(26,46,74,.25); }
    .pg-btn.disabled { opacity:.4; pointer-events:none; }
    .pg-ellipsis { display:inline-flex; align-items:center; justify-content:center; min-width:34px; height:34px; font-size:.82rem; color:var(--text-muted); }

    /* ══ MOBILE CARDS ══ */
    .m-card-wrap { display:none; }
    .m-card { background:#fff; border:1px solid var(--border); border-radius:13px; padding:15px; margin:10px 16px; box-shadow:0 2px 6px rgba(26,46,74,.05); }
    .m-card-head { display:flex; align-items:flex-start; justify-content:space-between; margin-bottom:11px; padding-bottom:10px; border-bottom:1px solid var(--border); gap:10px; }
    .m-card-name { font-weight:700; font-size:.9rem; color:var(--primary); margin-bottom:3px; }
    .m-card-kelas { font-size:.77rem; color:var(--text-muted); }
    .m-card-body  { margin-bottom:10px; }
    .m-info-row { display:flex; justify-content:space-between; align-items:center; margin-bottom:7px; font-size:.83rem; }
    .m-info-label { color:var(--text-muted); font-weight:500; }
    .m-info-value { font-weight:700; color:var(--primary); }
    .m-verif-box { background:var(--surface); border-radius:9px; padding:10px 12px; margin-top:10px; }
    .m-verif-box .lbl { font-size:.72rem; color:var(--text-muted); margin-bottom:3px; }
    .m-verif-box .val { font-size:.84rem; font-weight:700; color:var(--text-main); }

    #footer { margin-left:var(--sidebar-w); padding:16px 28px; border-top:1px solid var(--border); text-align:center; font-size:.77rem; color:var(--text-muted); background:var(--card-bg); box-sizing:border-box; }
    #footer strong { color:var(--primary); }
    body.sb-closed #sidebar { transform:translateX(-100%); }
    body.sb-closed #main, body.sb-closed #footer { margin-left:0; width:100%; }

    @media(max-width:1200px) { .summary-grid { grid-template-columns:repeat(2,1fr); } }
    @media(max-width:768px) {
        :root { --header-h:56px; --sidebar-w:240px; }
        #sidebar { transform:translateX(-100%); z-index:950; top:var(--header-h); }
        body.sb-open #sidebar { transform:translateX(0); box-shadow:4px 0 24px rgba(0,0,0,.18); }
        body.sb-open .sb-overlay { display:block; }
        #main { margin-left:0 !important; width:100% !important; padding:calc(var(--header-h) + 14px) 12px 20px !important; }
        #footer { margin-left:0 !important; width:100% !important; font-size:.72rem; padding:12px 14px; }
        #header { padding:0 10px; overflow:visible !important; }
        .hd-pinfo { display:none !important; }
        .hd-profile .bi-chevron-down { display:none !important; }
        .hd-profile { gap:0; padding:5px; }
        .hd-right { gap:4px; }
        .notif-dropdown, .dd-profile-menu { max-width:calc(100vw - 20px); right:0 !important; left:auto !important; }
        .summary-grid { grid-template-columns:repeat(2,1fr); gap:10px; }
        table.dtbl { display:none; }
        .m-card-wrap { display:block; }
        .pg-footer { padding:12px 14px; }
        .pg-info { font-size:.73rem; }
        .pg-btn { min-width:30px; height:30px; font-size:.75rem; padding:0 8px; border-radius:7px; }
    }
    @media(max-width:480px) { .summary-grid { grid-template-columns:1fr 1fr; } }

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
        <div class="dropdown">
            <div class="hd-notif-btn" data-bs-toggle="dropdown" aria-expanded="false" role="button">
                <i class="bi bi-bell<?= $jumlahNotif > 0 ? '-fill' : '' ?>"></i>
                <?php if ($totalNotifikasi > 0): ?>
                    <span class="hd-notif-count <?= $jumlahNotif > 5 ? 'pulse-anim danger' : ($jumlahNotif > 0 ? 'warning' : '') ?>">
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
                    $qln = mysqli_query($koneksi, "SELECT p.*, s.nama_lengkap FROM pembayaran p JOIN siswa s ON p.id_siswa=s.id_siswa WHERE p.status='MENUNGGU' ORDER BY p.tanggal DESC LIMIT 3");
                    while ($notif = mysqli_fetch_assoc($qln)): ?>
                <li><div class="notif-item">
                    <div class="notif-item-icon warn"><i class="bi bi-clock-fill"></i></div>
                    <div class="notif-item-text">
                        <h5><?= htmlspecialchars($notif['nama_lengkap']) ?></h5>
                        <p>Menunggu verifikasi &mdash; <?= date('d M H:i', strtotime($notif['tanggal'])) ?></p>
                    </div>
                </div></li>
                    <?php endwhile;
                }
                if ($jumlahLunasHariIni > 0) {
                    $qll = mysqli_query($koneksi, "SELECT p.*, s.nama_lengkap FROM pembayaran p JOIN siswa s ON p.id_siswa=s.id_siswa WHERE p.status='LUNAS' AND DATE(p.tanggal)=CURDATE() ORDER BY p.tanggal DESC LIMIT 3");
                    while ($lunas = mysqli_fetch_assoc($qll)): ?>
                <li><div class="notif-item">
                    <div class="notif-item-icon ok"><i class="bi bi-check-circle-fill"></i></div>
                    <div class="notif-item-text">
                        <h5><?= htmlspecialchars($lunas['nama_lengkap']) ?></h5>
                        <p>Lunas Rp <?= number_format($lunas['jumlah_bayar'],0,',','.') ?> &mdash; <?= date('d M H:i', strtotime($lunas['tanggal'])) ?></p>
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

        <div class="dropdown">
            <a class="hd-profile" href="#" data-bs-toggle="dropdown" aria-expanded="false">
                <img src="<?= $foto_profil ?>" alt="">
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
        <h1>Rekap Pembayaran</h1>
        <nav><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="dashboard.php"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item">Laporan</li>
            <li class="breadcrumb-item active">Rekap Pembayaran</li>
        </ol></nav>
    </div>

    <div class="summary-grid">
        <div class="sum-card">
            <div class="sum-icon green"><i class="bi bi-check-circle-fill"></i></div>
            <div><div class="sum-num"><?= number_format($total_lunas) ?></div><div class="sum-lbl">Total Lunas</div></div>
        </div>
        <div class="sum-card">
            <div class="sum-icon yellow"><i class="bi bi-hourglass-split"></i></div>
            <div><div class="sum-num"><?= number_format($total_menunggu) ?></div><div class="sum-lbl">Menunggu Verifikasi</div></div>
        </div>
        <div class="sum-card">
            <div class="sum-icon red"><i class="bi bi-x-circle-fill"></i></div>
            <div><div class="sum-num"><?= number_format($total_ditolak) ?></div><div class="sum-lbl">Ditolak</div></div>
        </div>
        <div class="sum-card">
            <div class="sum-icon blue"><i class="bi bi-cash-stack"></i></div>
            <div><div class="sum-num" style="font-size:1.05rem;">Rp <?= number_format($total_nominal,0,',','.') ?></div><div class="sum-lbl">Total Dana Lunas</div></div>
        </div>
    </div>

    <div class="filter-card">
        <form method="get" class="row g-3 align-items-end">
            <div class="col-12 col-md-5">
                <div class="fc-label">Cari Nama Siswa</div>
                <div class="fc-search-wrap">
                    <input type="text" name="nama" class="fc-control" style="border:none;border-radius:0;"
                           placeholder="Ketik nama siswa..." value="<?= htmlspecialchars($filter_nama) ?>">
                    <button type="submit" class="fc-search-btn"><i class="bi bi-search"></i></button>
                </div>
            </div>
            <div class="col-12 col-md-3">
                <div class="fc-label">Filter Status</div>
                <select name="status" class="fc-control" onchange="this.form.submit()">
                    <option value="">-- Semua Status --</option>
                    <option value="LUNAS"    <?= $filter_status==='LUNAS'    ?'selected':'' ?>>Lunas</option>
                    <option value="MENUNGGU" <?= $filter_status==='MENUNGGU' ?'selected':'' ?>>Menunggu</option>
                    <option value="DITOLAK"  <?= $filter_status==='DITOLAK'  ?'selected':'' ?>>Ditolak</option>
                </select>
            </div>
            <div class="col-12 col-md-4 d-flex align-items-end gap-2 flex-wrap">
                <a href="monitoring_pembayaran.php" class="fc-reset">
                    <i class="bi bi-arrow-clockwise"></i> Reset
                </a>
                <?php if ($filter_nama || $filter_status): ?>
                <span style="font-size:.78rem; color:var(--text-muted); align-self:center;">
                    <strong style="color:var(--primary);"><?= $jumlah_data ?></strong> hasil
                </span>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="table-card">
        <div class="tc-header">
            <div class="tc-title">
                <i class="bi bi-table" style="color:var(--info);"></i>
                Data Pembayaran
                <span class="tc-count"><?= $jumlah_data ?> data</span>
            </div>
            <!-- Pilih jumlah per halaman -->
            <div class="tc-pp">
                <span>Tampilkan</span>
                <select onchange="changePP(this.value)">
                    <?php foreach ($allowed_pp as $pp): ?>
                    <option value="<?= $pp ?>" <?= $pp==$per_page?'selected':'' ?>><?= $pp ?></option>
                    <?php endforeach; ?>
                </select>
                <span>data</span>
            </div>
        </div>

        <div style="overflow-x:auto;">
            <table class="dtbl">
                <thead>
                    <tr>
                        <th class="tc" style="width:46px;">No</th>
                        <th>Nama Siswa</th>
                        <th class="tc">Kelas</th>
                        <th class="tc">Bulan</th>
                        <th class="tc">Metode</th>
                        <th class="tr">Jumlah</th>
                        <th class="tc">Status</th>
                        <th class="tc">Tahun Ajaran</th>
                        <th class="tc">Tanggal</th>
                        <th class="tc">Verifikator</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $no_start = $offset + 1;
                $no = $no_start;
                if ($data && mysqli_num_rows($data) > 0):
                    while ($d = mysqli_fetch_assoc($data)):
                        $metode = strtoupper($d['metode'] ?? 'MANUAL');
                        if ($metode === 'TRANSFER')
                            $bm = '<span class="badge-transfer"><i class="bi bi-bank" style="font-size:.7rem;"></i> Transfer</span>';
                        elseif ($metode === 'CASH')
                            $bm = '<span class="badge-cash"><i class="bi bi-cash" style="font-size:.7rem;"></i> Tunai</span>';
                        else
                            $bm = '<span class="badge-manual"><i class="bi bi-pencil" style="font-size:.7rem;"></i> Manual</span>';

                        if ($d['status'] === 'LUNAS')
                            $bs = '<span class="badge-lunas">&#10003; LUNAS</span>';
                        elseif ($d['status'] === 'MENUNGGU')
                            $bs = '<span class="badge-menunggu">&#8987; MENUNGGU</span>';
                        else
                            $bs = '<span class="badge-ditolak">&#10005; DITOLAK</span>';

                        if (!empty($d['verifikator_nama'])) {
                            $jl = strtolower(trim($d['verifikator_jabatan'] ?? ''));
                            $rc = ($jl === 'bendahara') ? 'bendahara' : 'staff';
                            $rl = ucfirst($jl ?: 'Staf');
                            $vf = '<div class="verif-name">'.htmlspecialchars($d['verifikator_nama']).'</div>'
                                . '<span class="verif-role '.$rc.'">'.$rl.'</span>';
                        } elseif ($d['status'] === 'MENUNGGU') {
                            $vf = '<span class="badge-menunggu" style="font-size:.69rem;">Menunggu</span>';
                        } else {
                            $vf = '<span style="color:var(--text-muted);font-size:.8rem;">—</span>';
                        }
                ?>
                <tr>
                    <td class="tc t-num"><?= $no++ ?></td>
                    <td class="t-nama"><?= htmlspecialchars($d['nama_lengkap']) ?></td>
                    <td class="tc t-kelas"><span><?= htmlspecialchars($d['kelas'] ?? '-') ?></span></td>
                    <td class="tc" style="font-weight:600; color:var(--info);"><?= htmlspecialchars($d['bulan'] ?? '-') ?></td>
                    <td class="tc"><?= $bm ?></td>
                    <td class="tr t-nominal">Rp <?= number_format($d['jumlah_bayar'],0,',','.') ?></td>
                    <td class="tc"><?= $bs ?></td>
                    <td class="tc" style="font-size:.78rem; color:var(--text-muted);"><?= htmlspecialchars($d['tahun_ajaran'] ?? '-') ?></td>
                    <td class="tc" style="font-size:.77rem; color:var(--text-muted); white-space:nowrap;">
                        <?= date('d/m/Y', strtotime($d['tanggal'])) ?><br>
                        <span style="font-size:.71rem;"><?= date('H:i', strtotime($d['tanggal'])) ?></span>
                    </td>
                    <td class="tc"><?= $vf ?></td>
                </tr>
                <?php endwhile; else: ?>
                <tr><td colspan="10">
                    <div class="empty-state">
                        <i class="bi bi-inbox"></i>
                        <h5>Tidak Ada Data</h5>
                        <p>Belum ada data pembayaran<?= ($filter_nama || $filter_status) ? ' yang sesuai filter' : '' ?>.</p>
                    </div>
                </td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Mobile cards -->
        <div class="m-card-wrap">
            <?php
            mysqli_data_seek($data, 0);
            if ($data && mysqli_num_rows($data) > 0):
                while ($d = mysqli_fetch_assoc($data)):
                    $metode = strtoupper($d['metode'] ?? 'MANUAL');
                    if ($metode === 'TRANSFER') $bm = '<span class="badge-transfer">Transfer</span>';
                    elseif ($metode === 'CASH')  $bm = '<span class="badge-cash">Tunai</span>';
                    else                         $bm = '<span class="badge-manual">Manual</span>';
                    if ($d['status'] === 'LUNAS')        $bs = '<span class="badge-lunas">&#10003; LUNAS</span>';
                    elseif ($d['status'] === 'MENUNGGU') $bs = '<span class="badge-menunggu">&#8987; MENUNGGU</span>';
                    else                                 $bs = '<span class="badge-ditolak">&#10005; DITOLAK</span>';
            ?>
            <div class="m-card">
                <div class="m-card-head">
                    <div>
                        <div class="m-card-name"><?= htmlspecialchars($d['nama_lengkap']) ?></div>
                        <div class="m-card-kelas">Kelas <?= htmlspecialchars($d['kelas'] ?? '-') ?></div>
                    </div>
                    <?= $bs ?>
                </div>
                <div class="m-card-body">
                    <div class="m-info-row"><span class="m-info-label">Bulan</span><span style="font-weight:600;color:var(--info);"><?= htmlspecialchars($d['bulan'] ?? '-') ?></span></div>
                    <div class="m-info-row"><span class="m-info-label">Jumlah</span><span class="m-info-value">Rp <?= number_format($d['jumlah_bayar'],0,',','.') ?></span></div>
                    <div class="m-info-row"><span class="m-info-label">Metode</span><?= $bm ?></div>
                    <div class="m-info-row"><span class="m-info-label">Tanggal</span><span style="font-size:.79rem;color:var(--text-muted);"><?= date('d/m/Y H:i', strtotime($d['tanggal'])) ?></span></div>
                </div>
                <?php if (!empty($d['verifikator_nama'])): ?>
                <div class="m-verif-box">
                    <div class="lbl">Diverifikasi oleh</div>
                    <div class="val"><?= htmlspecialchars($d['verifikator_nama']) ?></div>
                    <?php if (!empty($d['verifikator_jabatan'])): ?>
                        <span class="verif-role <?= strtolower(trim($d['verifikator_jabatan']))==='bendahara'?'bendahara':'staff' ?>" style="margin-top:4px;"><?= htmlspecialchars($d['verifikator_jabatan']) ?></span>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
            <?php endwhile; else: ?>
            <div class="empty-state" style="margin:16px;">
                <i class="bi bi-inbox"></i><h5>Tidak Ada Data</h5>
                <p>Belum ada data pembayaran yang ditemukan.</p>
            </div>
            <?php endif; ?>
        </div>

        <!-- ══ PAGINATION FOOTER ══ -->
        <?php if ($jumlah_data > 0): ?>
        <div class="pg-footer">
            <div class="pg-info">
                Menampilkan <strong><?= $offset + 1 ?></strong>–<strong><?= min($offset + $per_page, $jumlah_data) ?></strong>
                dari <strong><?= $jumlah_data ?></strong> data
            </div>
            <nav class="pg-nav">
                <!-- Prev -->
                <a class="pg-btn <?= $page_now <= 1 ? 'disabled' : '' ?>"
                   href="<?= page_url($page_now - 1, $filter_nama, $filter_status, $per_page) ?>">
                    <i class="bi bi-chevron-left" style="font-size:.72rem;"></i>
                </a>

                <?php
                /* tampilkan nomor halaman dengan ellipsis */
                $window = 2; // halaman di kiri & kanan halaman aktif
                $pages_shown = [];
                for ($i = 1; $i <= $total_pages; $i++) {
                    if ($i == 1 || $i == $total_pages
                        || ($i >= $page_now - $window && $i <= $page_now + $window)) {
                        $pages_shown[] = $i;
                    }
                }
                $prev = null;
                foreach ($pages_shown as $p):
                    if ($prev !== null && $p - $prev > 1): ?>
                        <span class="pg-ellipsis">…</span>
                    <?php endif; ?>
                    <a class="pg-btn <?= $p == $page_now ? 'active' : '' ?>"
                       href="<?= page_url($p, $filter_nama, $filter_status, $per_page) ?>">
                        <?= $p ?>
                    </a>
                <?php $prev = $p; endforeach; ?>

                <!-- Next -->
                <a class="pg-btn <?= $page_now >= $total_pages ? 'disabled' : '' ?>"
                   href="<?= page_url($page_now + 1, $filter_nama, $filter_status, $per_page) ?>">
                    <i class="bi bi-chevron-right" style="font-size:.72rem;"></i>
                </a>
            </nav>
        </div>
        <?php endif; ?>

    </div><!-- .table-card -->
</main>

<footer id="footer">
    &copy; <?= date('Y') ?> &nbsp;&mdash;&nbsp; <strong>MA Ma'arif Cilageni Kadungora</strong>. All Rights Reserved.
</footer>

<script src="../assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/main.js"></script>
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

/* Ubah per_page, reset ke halaman 1 */
function changePP(val) {
    const url = new URL(window.location.href);
    url.searchParams.set('per_page', val);
    url.searchParams.set('page', 1);
    window.location.href = url.toString();
}
</script>
</body>
</html>