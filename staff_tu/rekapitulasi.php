<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff_tu') {
    header("Location: ../auth/login.php");
    exit;
}

include "../config/koneksi.php";

/* ── USER DATA ── */
$current_page  = basename($_SERVER['PHP_SELF']);
$id_user_login = $_SESSION['id_user'] ?? null;
$nama_user     = "Staff TU";
$jabatan_user  = "Staff Tata Usaha";
$foto_profil   = "../assets/img/profile-img.jpg";

if ($id_user_login) {
    $q_pegawai = mysqli_query($koneksi, "SELECT nama_lengkap, jabatan, foto FROM pegawai WHERE id_user='$id_user_login'");
    if ($q_pegawai && mysqli_num_rows($q_pegawai) > 0) {
        $d_pegawai    = mysqli_fetch_assoc($q_pegawai);
        $nama_user    = $d_pegawai['nama_lengkap'];
        $jabatan_user = $d_pegawai['jabatan'];
        if (!empty($d_pegawai['foto']) && file_exists("../assets/img/profile/" . $d_pegawai['foto']))
            $foto_profil = "../assets/img/profile/" . $d_pegawai['foto'];
    }
}

/* ── TAHUN AJARAN ── */
$result_tahun_ajaran = mysqli_query($koneksi, "SELECT id_tahun, tahun_ajaran FROM tahun_ajaran ORDER BY tahun_ajaran DESC");
$list_tahun_ajaran   = [];
while ($row = mysqli_fetch_assoc($result_tahun_ajaran)) $list_tahun_ajaran[] = $row;

$result_tahun_aktif   = mysqli_query($koneksi, "SELECT id_tahun, tahun_ajaran FROM tahun_ajaran WHERE status='aktif' LIMIT 1");
$tahun_ajaran_default = mysqli_fetch_assoc($result_tahun_aktif);

/* ── FILTER ── */
$bulan_input     = isset($_GET['bulan']) ? $_GET['bulan'] : 0;
$id_tahun_filter = isset($_GET['id_tahun']) ? $_GET['id_tahun'] : ($tahun_ajaran_default['id_tahun'] ?? '');
$bulan_filter    = (int)$bulan_input;
$bulan_display   = str_pad($bulan_filter, 2, '0', STR_PAD_LEFT);

$nama_bulan = [
    '01'=>'Januari','02'=>'Februari','03'=>'Maret','04'=>'April',
    '05'=>'Mei','06'=>'Juni','07'=>'Juli','08'=>'Agustus',
    '09'=>'September','10'=>'Oktober','11'=>'November','12'=>'Desember'
];

$tahun_ajaran_terpilih = '';
foreach ($list_tahun_ajaran as $ta) {
    if ($ta['id_tahun'] == $id_tahun_filter) { $tahun_ajaran_terpilih = $ta['tahun_ajaran']; break; }
}

/* ── WHERE FILTER ── */
$where_filter = "";
if ($id_tahun_filter) {
    $id_tahun_safe = mysqli_real_escape_string($koneksi, $id_tahun_filter);
    $filter_parts  = ["p.id_tahun = '$id_tahun_safe'"];
    if ($bulan_filter > 0) {
        $key_bulan = str_pad($bulan_filter, 2, '0', STR_PAD_LEFT);
        if (isset($nama_bulan[$key_bulan])) {
            $nama_bulan_safe = mysqli_real_escape_string($koneksi, $nama_bulan[$key_bulan]);
            $filter_parts[]  = "p.bulan = '$nama_bulan_safe'";
        }
    }
    $where_filter = " AND " . implode(" AND ", $filter_parts);
}

/* ── QUERY REKAP ── */
$query_rekap = "SELECT s.kelas,
        COUNT(*) AS total_transaksi,
        COUNT(DISTINCT p.id_siswa) AS total_siswa
    FROM pembayaran p
    INNER JOIN siswa s ON p.id_siswa = s.id_siswa
    LEFT JOIN tahun_ajaran t ON p.id_tahun = t.id_tahun
    WHERE (p.status='LUNAS' OR p.status='VERIFIED') $where_filter
    GROUP BY s.kelas
    ORDER BY
        CASE WHEN s.kelas LIKE 'X.%' OR s.kelas='X' THEN 1
             WHEN s.kelas LIKE 'XI%' THEN 2
             WHEN s.kelas LIKE 'XII%' THEN 3 ELSE 4 END ASC,
        s.kelas ASC";

$rekap       = mysqli_query($koneksi, $query_rekap) or die(mysqli_error($koneksi));
$total_kelas = mysqli_num_rows($rekap);

$rekap2                = mysqli_query($koneksi, $query_rekap);
$grand_total_transaksi = 0;
$grand_total_siswa     = 0;
while ($r = mysqli_fetch_assoc($rekap2)) {
    $grand_total_transaksi += $r['total_transaksi'];
    $grand_total_siswa     += $r['total_siswa'];
}

/* ── PAGE DETECTION ── */
$isMaster    = in_array($current_page, ['data_siswa.php','data_pegawai.php','data_bank.php','notifikasi.php','data_spp.php','form_spp.php','siswa_tambah.php','edit_siswa.php','siswa_view.php','tambah_pegawai.php','tambah_rekening.php','biodata.php']);
$isTransaksi = in_array($current_page, ['pembayaran_tunai.php']);
$isLaporan   = in_array($current_page, ['rekapitulasi.php','rekap_detail.php']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Rekapitulasi SPP | Staff TU</title>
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
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    html { -webkit-text-size-adjust: 100%; }
    body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--surface); color: var(--text-main); overflow-x: hidden; }

    /* ── HEADER ── */
    #header {
        background: var(--primary) !important;
        border-bottom: 1px solid rgba(201,168,76,.2);
        box-shadow: 0 2px 18px rgba(10,20,40,.4);
        height: 60px; padding: 0 16px;
        position: fixed; top: 0; left: 0; right: 0; z-index: 1000;
        display: flex; align-items: center; justify-content: space-between;
    }
    .hd-left   { display: flex; align-items: center; gap: 10px; min-width: 0; flex: 1; }
    .hd-toggle { color: rgba(255,255,255,.65); font-size: 1.3rem; cursor: pointer; transition: color .2s; flex-shrink: 0; padding: 4px; }
    .hd-toggle:hover { color: var(--accent); }
    .hd-right  { display: flex; align-items: center; gap: 6px; flex-shrink: 0; }

    .hd-notif-btn {
        width: 36px; height: 36px; background: transparent; border: none;
        display: flex; align-items: center; justify-content: center;
        color: rgba(255,255,255,.75); font-size: 1.1rem;
        cursor: pointer; transition: color .2s; position: relative; flex-shrink: 0; text-decoration: none;
    }
    .hd-notif-btn:hover { color: var(--accent); }

    .hd-profile {
        display: flex; align-items: center; gap: 8px;
        padding: 4px 6px 4px 4px; background: transparent; border: none;
        cursor: pointer; text-decoration: none; transition: background .2s; flex-shrink: 0; border-radius: 9px;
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
    .dd-profile-menu .dropdown-item { border-radius: 8px; padding: 8px 10px; font-size: .81rem; font-weight: 500; color: var(--text-main); display: flex; align-items: center; gap: 8px; transition: all .15s; }
    .dd-profile-menu .dropdown-item:hover { background: var(--surface); }
    .dd-profile-menu .dropdown-item.dd-danger { color: var(--danger); }
    .dd-profile-menu .dropdown-item.dd-danger:hover { background: #fff0f3; }

    /* ── SIDEBAR ── */
    #sidebar {
        width: var(--sidebar-w);
        position: fixed; top: 60px; left: 0; bottom: 0;
        background: var(--card-bg); border-right: 1px solid var(--border);
        overflow-y: auto; padding: 0 10px 16px;
        transition: transform .28s cubic-bezier(.4,0,.2,1);
        z-index: 900; transform: translateX(-100%);
    }
    @media (min-width: 769px) { #sidebar { transform: translateX(0); } }
    #sidebar::-webkit-scrollbar { width: 3px; }
    #sidebar::-webkit-scrollbar-thumb { background: var(--border); border-radius: 4px; }

    .sb-logo { display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; text-decoration: none; padding: 20px; width: 100%; }
    .sb-logo img { width: 90px; height: auto; margin-bottom: 10px; }
    .sb-logo-text span { display: block; font-family: 'Playfair Display', serif; font-size: .95rem; font-weight: 700; color: var(--primary); line-height: 1.3; }
    .sb-logo-text em { color: var(--accent); font-style: normal; }
    .sb-logo-text small { font-size: .67rem; color: var(--text-muted); font-weight: 500; display: block; margin-top: 1px; }

    .sb-label { font-size: .66rem; font-weight: 700; letter-spacing: 1.2px; text-transform: uppercase; color: var(--text-muted); padding: 12px 10px 5px; }
    .sb-nav   { list-style: none; }
    .sb-link  { display: flex; align-items: center; gap: 9px; padding: 9px 11px; border-radius: 10px; font-size: .82rem; font-weight: 500; color: var(--text-muted); text-decoration: none; transition: all .2s; margin-bottom: 2px; cursor: pointer; }
    .sb-link i { font-size: 1rem; min-width: 18px; }
    .sb-link:hover { background: var(--surface); color: var(--primary); }
    .sb-link.active, .sb-link.open { background: linear-gradient(135deg, var(--primary), var(--primary-light)); color: #fff !important; box-shadow: 0 4px 14px rgba(26,46,74,.22); }
    .sb-link .chev { margin-left: auto; font-size: .7rem; transition: transform .2s; }
    .sb-link[aria-expanded="true"] .chev { transform: rotate(180deg); }
    .sb-sub  { list-style: none; padding: 3px 0 3px 30px; }
    .sb-sub-item { display: flex; align-items: center; gap: 7px; padding: 6px 10px; border-radius: 8px; font-size: .8rem; font-weight: 500; color: var(--text-muted); text-decoration: none; transition: all .15s; margin-bottom: 1px; }
    .sb-sub-item::before { content: ''; width: 5px; height: 5px; border-radius: 50%; background: var(--border); flex-shrink: 0; transition: background .15s; }
    .sb-sub-item:hover { color: var(--primary); background: var(--surface); }
    .sb-sub-item:hover::before { background: var(--primary); }
    .sb-sub-item.active { color: var(--accent); font-weight: 700; }
    .sb-sub-item.active::before { background: var(--accent); }

    /* ── OVERLAY ── */
    .sb-overlay { display: none; position: fixed; inset: 0; background: rgba(10,20,40,.48); z-index: 850; backdrop-filter: blur(2px); }
    body.sb-open .sb-overlay { display: block; }
    @media (max-width: 768px) { body.sb-open #sidebar { transform: translateX(0); } }
    @media (min-width: 769px) {
        body.sb-closed #sidebar { transform: translateX(-100%); }
        body.sb-closed #main   { margin-left: 0 !important; }
        body.sb-closed #footer { margin-left: 0 !important; }
    }

    /* ── ANIMATIONS ── */
    @keyframes fadeUp { from { opacity:0; transform:translateY(12px); } to { opacity:1; transform:translateY(0); } }

    /* ── MAIN & FOOTER ── */
    #main { transition: margin-left .28s cubic-bezier(.4,0,.2,1); margin-left: 0; padding: 76px 14px 28px; min-height: 100vh; }
    @media (min-width: 769px) { #main { margin-left: var(--sidebar-w) !important; padding: 80px 28px 28px; } }

    #footer { transition: margin-left .28s cubic-bezier(.4,0,.2,1); margin-left: 0; padding: 13px 14px; border-top: 1px solid var(--border); text-align: center; font-size: .75rem; color: var(--text-muted); background: var(--card-bg); }
    #footer strong { color: var(--primary); }
    @media (min-width: 769px) { #footer { margin-left: var(--sidebar-w) !important; padding: 16px 28px; } }

    /* ── PAGE TITLE ── */
    .pg-header { margin-bottom: 24px; }
    .pg-header h1 { font-family: 'Playfair Display', serif; font-size: 1.7rem; font-weight: 700; color: var(--primary); margin-bottom: 4px; }
    .breadcrumb { background: none; padding: 0; margin: 0; }
    .breadcrumb-item, .breadcrumb-item a { font-size: .79rem; color: var(--text-muted); text-decoration: none; }
    .breadcrumb-item a:hover { color: var(--accent); }
    .breadcrumb-item.active { color: var(--accent); font-weight: 600; }
    .breadcrumb-item + .breadcrumb-item::before { color: var(--border); }

    /* ── MOBILE ── */
    @media (max-width: 768px) {
        #header { height: 56px; padding: 0 13px; }
        #sidebar { top: 56px; width: 240px; }
        #main { padding: 68px 12px 24px; }
        .hd-pname, .hd-prole, .hd-profile .bi-chevron-down { display: none; }
        .hd-profile { padding: 4px; gap: 0; }
        .hd-profile img { width: 31px; height: 31px; }
        .pg-header h1 { font-size: 1.45rem; }
    }

    /* ══════════════════════════
       REKAPITULASI SPECIFIC
    ══════════════════════════ */
    .section-label { display: flex; align-items: center; gap: 10px; margin-bottom: 14px; }
    .section-label span { font-size: .68rem; font-weight: 700; letter-spacing: 1.2px; text-transform: uppercase; color: var(--text-muted); white-space: nowrap; }
    .section-label::after { content: ''; flex: 1; height: 1px; background: var(--border); }

    /* ── STATS: selalu 3 kolom berdampingan ── */
    .stats-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; margin-bottom: 22px; }
    .stat-card { background: var(--card-bg); border: 1px solid var(--border); border-radius: 14px; padding: 18px 20px; display: flex; align-items: center; gap: 14px; box-shadow: 0 2px 10px rgba(26,46,74,.05); transition: all .2s; animation: fadeUp .4s ease both; }
    .stat-card:hover { transform: translateY(-2px); box-shadow: 0 7px 22px rgba(26,46,74,.09); }
    .stat-card:nth-child(2) { animation-delay: .07s; }
    .stat-card:nth-child(3) { animation-delay: .14s; }
    .st-icon { width: 46px; height: 46px; border-radius: 13px; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; flex-shrink: 0; }
    .st-icon.blue  { background: #eef2ff; color: #4361ee; }
    .st-icon.green { background: #edfaf4; color: var(--success); }
    .st-icon.amber { background: #fff8e1; color: var(--warning); }
    .st-val { font-size: 1.5rem; font-weight: 700; color: var(--primary); line-height: 1; margin-bottom: 3px; }
    .st-lbl { font-size: .73rem; color: var(--text-muted); font-weight: 600; text-transform: uppercase; letter-spacing: .4px; }

    /* Responsif HP kecil: tetap 3 kolom tapi lebih compact */
    @media (max-width: 480px) {
        .stats-row { gap: 8px; }
        .stat-card { padding: 12px 8px; gap: 8px; flex-direction: column; align-items: flex-start; }
        .st-icon { width: 34px; height: 34px; font-size: .9rem; }
        .st-val { font-size: 1.1rem; }
        .st-lbl { font-size: .58rem; letter-spacing: .1px; }
    }

    .filter-card { background: var(--card-bg); border: 1px solid var(--border); border-radius: 16px; box-shadow: 0 2px 14px rgba(26,46,74,.06); overflow: hidden; margin-bottom: 22px; animation: fadeUp .35s ease both; }
    .fc-header { padding: 16px 22px; border-bottom: 1px solid var(--border); background: var(--surface); display: flex; align-items: center; gap: 9px; }
    .fc-header h6 { font-family: 'Playfair Display', serif; font-size: .97rem; font-weight: 700; color: var(--primary); margin: 0; }
    .fc-body { padding: 20px 22px; }
    .f-label { font-size: .78rem; font-weight: 700; color: var(--text-main); margin-bottom: 6px; display: flex; align-items: center; gap: 5px; }
    .form-control, .form-select { border: 1.5px solid var(--border); border-radius: 9px; height: 42px; font-size: .85rem; color: var(--text-main); padding: 0 12px; font-family: 'Plus Jakarta Sans', sans-serif; transition: border-color .18s, box-shadow .18s; background: #fff; width: 100%; }
    .form-control:focus, .form-select:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(26,46,74,.1); outline: none; }
    .btn-filter-go { display: inline-flex; align-items: center; gap: 7px; padding: 0 22px; height: 42px; border-radius: 9px; background: linear-gradient(135deg, var(--primary), var(--primary-light)); color: #fff; font-weight: 700; font-size: .84rem; border: none; cursor: pointer; transition: all .2s; box-shadow: 0 4px 12px rgba(26,46,74,.22); white-space: nowrap; }
    .btn-filter-go:hover { transform: translateY(-1px); box-shadow: 0 8px 20px rgba(26,46,74,.3); }
    .btn-reset { display: inline-flex; align-items: center; justify-content: center; width: 42px; height: 42px; border-radius: 9px; border: 1.5px solid var(--border); background: var(--surface); color: var(--text-muted); text-decoration: none; transition: all .2s; }
    .btn-reset:hover { border-color: var(--primary); color: var(--primary); background: #fff; }

    .period-badge { display: inline-flex; align-items: center; gap: 8px; background: linear-gradient(135deg, var(--primary), var(--primary-light)); color: #fff; padding: 8px 16px; border-radius: 10px; font-size: .8rem; font-weight: 600; margin-bottom: 16px; }

    .data-card { background: var(--card-bg); border: 1px solid var(--border); border-radius: 16px; box-shadow: 0 2px 14px rgba(26,46,74,.06); overflow: hidden; animation: fadeUp .4s .1s ease both; }
    .dc-header { padding: 18px 22px 15px; border-bottom: 1px solid var(--border); background: var(--surface); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; }
    .dc-title { font-family: 'Playfair Display', serif; font-size: 1rem; font-weight: 700; color: var(--primary); margin: 0; display: flex; align-items: center; gap: 9px; }

    table.rekap-tbl { width: 100%; border-collapse: collapse; }
    table.rekap-tbl thead tr { background: var(--surface); }
    table.rekap-tbl thead th { padding: 12px 18px; font-size: .71rem; font-weight: 700; letter-spacing: .9px; text-transform: uppercase; color: var(--text-muted); border-bottom: 1.5px solid var(--border); white-space: nowrap; }
    table.rekap-tbl thead th.tc { text-align: center; }
    table.rekap-tbl tbody tr { border-bottom: 1px solid var(--border); transition: background .12s; }
    table.rekap-tbl tbody tr:last-child { border-bottom: none; }
    table.rekap-tbl tbody tr:hover { background: #f8f9fd; }
    table.rekap-tbl tbody td { padding: 13px 18px; font-size: .84rem; color: var(--text-main); vertical-align: middle; }
    table.rekap-tbl tbody td.tc { text-align: center; }
    .t-num { font-size: .76rem; font-weight: 600; color: var(--text-muted); width: 46px; }

    .kelas-pill  { display: inline-block; padding: 4px 13px; border-radius: 7px; font-size: .77rem; font-weight: 700; background: #eef2ff; color: #3b52c4; border: 1px solid #c7d2fe; }
    .badge-siswa { display: inline-flex; align-items: center; gap: 5px; background: #edfaf4; color: #166534; border: 1px solid #86efac; padding: 4px 12px; border-radius: 7px; font-size: .78rem; font-weight: 700; }
    .badge-trx   { display: inline-flex; align-items: center; gap: 5px; background: #fff8e1; color: #92400e; border: 1px solid #fcd34d; padding: 4px 12px; border-radius: 7px; font-size: .78rem; font-weight: 700; }

    .btn-detail { display: inline-flex; align-items: center; gap: 5px; width: 32px; height: 32px; border-radius: 9px; border: 1.5px solid var(--info); color: var(--info); justify-content: center; font-size: .84rem; text-decoration: none; transition: all .2s; background: transparent; }
    .btn-detail:hover { background: var(--info); color: #fff; box-shadow: 0 3px 10px rgba(59,158,222,.3); transform: translateY(-1px); }

    .empty-state { text-align: center; padding: 55px 20px; color: var(--text-muted); }
    .empty-state i { font-size: 2.8rem; display: block; margin-bottom: 10px; opacity: .3; }
    .empty-state p { font-size: .85rem; margin: 0; }

    .tbl-footer { padding: 12px 20px; border-top: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; background: var(--surface); border-radius: 0 0 16px 16px; }
    .tf-text { font-size: .78rem; color: var(--text-muted); display: flex; align-items: center; gap: 5px; }
    .tf-text strong { color: var(--primary); }
    </style>
</head>
<body>

<!-- ══════════ HEADER ══════════ -->
<header id="header">
    <div class="hd-left">
        <i class="bi bi-list hd-toggle" id="toggleSidebar"></i>
    </div>
    <div class="hd-right">
        <a class="hd-notif-btn" href="notifikasi.php" title="Notifikasi">
            <i class="bi bi-bell"></i>
        </a>
        <div class="dropdown">
            <a class="hd-profile" href="#" data-bs-toggle="dropdown" aria-expanded="false">
                <img src="<?= $foto_profil ?>" alt="<?= htmlspecialchars($nama_user) ?>">
                <div>
                    <div class="hd-pname"><?= htmlspecialchars($nama_user) ?></div>
                    <div class="hd-prole"><?= htmlspecialchars($jabatan_user) ?></div>
                </div>
                <i class="bi bi-chevron-down"></i>
            </a>
            <ul class="dropdown-menu dropdown-menu-end dd-profile-menu">
                <li><div class="dd-head"><h6><?= htmlspecialchars($nama_user) ?></h6><span><?= htmlspecialchars($jabatan_user) ?></span></div></li>
                <li><a class="dropdown-item" href="biodata.php"><i class="bi bi-person-circle"></i> Profil Saya</a></li>
                <li><a class="dropdown-item" href="ubah-password.php"><i class="bi bi-shield-lock"></i> Ubah Password</a></li>
                <li><hr style="margin:5px 0;border-color:var(--border);"></li>
                <li><a class="dropdown-item dd-danger" href="../auth/logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
            </ul>
        </div>
    </div>
</header>

<!-- OVERLAY -->
<div class="sb-overlay" id="sidebarOverlay"></div>

<!-- ══════════ SIDEBAR ══════════ -->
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
        <li><a href="dashboard.php" class="sb-link <?= $current_page=='dashboard.php'?'active':'' ?>"><i class="bi bi-grid-1x2"></i> Dashboard</a></li>
        <li>
            <a class="sb-link <?= $isMaster?'open':'' ?>" data-bs-toggle="collapse" data-bs-target="#sub-master" aria-expanded="<?= $isMaster?'true':'false' ?>">
                <i class="bi bi-database"></i> Master Data <i class="bi bi-chevron-down chev"></i>
            </a>
            <ul class="sb-sub collapse <?= $isMaster?'show':'' ?>" id="sub-master">
                <li><a href="data_siswa.php"   class="sb-sub-item <?= in_array($current_page,['data_siswa.php','siswa_tambah.php','edit_siswa.php','siswa_view.php'])?'active':'' ?>">Data Siswa</a></li>
                <li><a href="data_pegawai.php" class="sb-sub-item <?= in_array($current_page,['data_pegawai.php','tambah_pegawai.php'])?'active':'' ?>">Data Pegawai</a></li>
                <li><a href="data_bank.php"    class="sb-sub-item <?= in_array($current_page,['data_bank.php','tambah_rekening.php'])?'active':'' ?>">Data Bank</a></li>
                <li><a href="data_spp.php"     class="sb-sub-item <?= in_array($current_page,['data_spp.php','form_spp.php'])?'active':'' ?>">Data SPP</a></li>
                <li><a href="notifikasi.php"   class="sb-sub-item <?= $current_page=='notifikasi.php'?'active':'' ?>">Notifikasi</a></li>
            </ul>
        </li>
        <li>
            <a class="sb-link <?= $isTransaksi?'open':'' ?>" data-bs-toggle="collapse" data-bs-target="#sub-trx" aria-expanded="<?= $isTransaksi?'true':'false' ?>">
                <i class="bi bi-wallet2"></i> Transaksi <i class="bi bi-chevron-down chev"></i>
            </a>
            <ul class="sb-sub collapse <?= $isTransaksi?'show':'' ?>" id="sub-trx">
                <li><a href="pembayaran_tunai.php" class="sb-sub-item <?= $current_page=='pembayaran_tunai.php'?'active':'' ?>">Pembayaran Tunai</a></li>
            </ul>
        </li>
        <li>
            <a class="sb-link <?= $isLaporan?'open':'' ?>" data-bs-toggle="collapse" data-bs-target="#sub-laporan" aria-expanded="<?= $isLaporan?'true':'false' ?>">
                <i class="bi bi-file-earmark-bar-graph"></i> Laporan <i class="bi bi-chevron-down chev"></i>
            </a>
            <ul class="sb-sub collapse <?= $isLaporan?'show':'' ?>" id="sub-laporan">
                <li><a href="rekapitulasi.php" class="sb-sub-item <?= in_array($current_page,['rekapitulasi.php','rekap_detail.php'])?'active':'' ?>">Rekap SPP</a></li>
            </ul>
        </li>
    </ul>
</aside>

<!-- ══════════ MAIN ══════════ -->
<main id="main">

    <div class="pg-header">
        <h1>Rekapitulasi SPP</h1>
        <nav><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="dashboard.php"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item">Laporan</li>
            <li class="breadcrumb-item active">Rekapitulasi</li>
        </ol></nav>
    </div>

    <!-- Stat Cards — selalu 3 kolom berdampingan -->
    <div class="stats-row">
        <div class="stat-card">
            <div class="st-icon blue"><i class="bi bi-diagram-3-fill"></i></div>
            <div><div class="st-val"><?= $total_kelas ?></div><div class="st-lbl">Total Kelas</div></div>
        </div>
        <div class="stat-card">
            <div class="st-icon green"><i class="bi bi-people-fill"></i></div>
            <div><div class="st-val"><?= number_format($grand_total_siswa) ?></div><div class="st-lbl">Total Siswa Bayar</div></div>
        </div>
        <div class="stat-card">
            <div class="st-icon amber"><i class="bi bi-receipt-cutoff"></i></div>
            <div><div class="st-val"><?= number_format($grand_total_transaksi) ?></div><div class="st-lbl">Total Transaksi</div></div>
        </div>
    </div>

    <!-- Period Badge -->
    <div class="period-badge">
        <i class="bi bi-calendar-range-fill"></i>
        <?php if ($bulan_filter > 0): ?>
            Periode: <strong><?= $nama_bulan[$bulan_display] ?> &mdash; TA <?= htmlspecialchars($tahun_ajaran_terpilih) ?></strong>
        <?php else: ?>
            Periode: <strong>Semua Bulan &mdash; TA <?= htmlspecialchars($tahun_ajaran_terpilih) ?></strong>
        <?php endif; ?>
    </div>

    <!-- Filter Card -->
    <div class="filter-card">
        <div class="fc-header">
            <i class="bi bi-funnel-fill" style="color:var(--accent);font-size:1rem;"></i>
            <h6>Filter Periode</h6>
        </div>
        <div class="fc-body">
            <form method="GET" action="">
                <div class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <div class="f-label"><i class="bi bi-calendar-range"></i> Tahun Ajaran</div>
                        <select name="id_tahun" class="form-select" required>
                            <option value="">-- Pilih Tahun Ajaran --</option>
                            <?php foreach ($list_tahun_ajaran as $ta): ?>
                            <option value="<?= $ta['id_tahun'] ?>" <?= $id_tahun_filter == $ta['id_tahun'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($ta['tahun_ajaran']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <div class="f-label"><i class="bi bi-calendar-month"></i> Bulan</div>
                        <select name="bulan" class="form-select">
                            <option value="0" <?= $bulan_filter==0?'selected':'' ?>>Semua Bulan</option>
                            <?php foreach ($nama_bulan as $key => $value): ?>
                            <option value="<?= ltrim($key,'0') ?>" <?= $bulan_display==$key?'selected':'' ?>><?= $value ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn-filter-go flex-fill">
                                <i class="bi bi-search"></i> Tampilkan
                            </button>
                            <a href="rekapitulasi.php" class="btn-reset" title="Reset Filter">
                                <i class="bi bi-arrow-clockwise"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Data Table -->
    <div class="section-label"><span>Data Rekap Per Kelas</span></div>
    <div class="data-card">
        <div class="dc-header">
            <h5 class="dc-title">
                <i class="bi bi-bar-chart-line-fill" style="color:var(--info);"></i>
                Rekap Pembayaran SPP
            </h5>
            <span style="font-size:.77rem;color:var(--text-muted);">
                Diperbarui: <strong style="color:var(--primary);"><?= date('d/m/Y H:i') ?></strong>
            </span>
        </div>
        <div style="overflow-x:auto;">
            <table class="rekap-tbl">
                <thead>
                    <tr>
                        <th class="tc t-num">No</th>
                        <th class="tc">Kelas</th>
                        <th class="tc">Jumlah Siswa Bayar</th>
                        <th class="tc">Total Transaksi</th>
                        <th class="tc" style="width:90px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (mysqli_num_rows($rekap) == 0): ?>
                    <tr><td colspan="5">
                        <div class="empty-state">
                            <i class="bi bi-inbox"></i>
                            <p>
                                <?php if ($bulan_filter > 0): ?>
                                    Tidak ada data untuk <?= $nama_bulan[$bulan_display] ?> &mdash; TA <?= htmlspecialchars($tahun_ajaran_terpilih) ?>
                                <?php else: ?>
                                    Tidak ada data untuk Tahun Ajaran <?= htmlspecialchars($tahun_ajaran_terpilih) ?>
                                <?php endif; ?>
                            </p>
                        </div>
                    </td></tr>
                <?php else: ?>
                    <?php $no = 1; mysqli_data_seek($rekap, 0); while ($r = mysqli_fetch_assoc($rekap)): ?>
                    <tr>
                        <td class="tc t-num"><?= str_pad($no++, 2, '0', STR_PAD_LEFT) ?></td>
                        <td class="tc"><span class="kelas-pill"><?= htmlspecialchars($r['kelas']) ?></span></td>
                        <td class="tc">
                            <span class="badge-siswa">
                                <i class="bi bi-people-fill"></i>
                                <?= number_format($r['total_siswa'] ?? 0) ?> siswa
                            </span>
                        </td>
                        <td class="tc">
                            <span class="badge-trx">
                                <i class="bi bi-receipt"></i>
                                <?= number_format($r['total_transaksi'] ?? 0) ?> transaksi
                            </span>
                        </td>
                        <td class="tc">
                            <a href="rekap_detail.php?kelas=<?= urlencode($r['kelas']) ?>&bulan=<?= $bulan_filter ?>&id_tahun=<?= $id_tahun_filter ?>"
                               class="btn-detail" title="Lihat Detail Kelas <?= htmlspecialchars($r['kelas']) ?>">
                                <i class="bi bi-eye"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="tbl-footer">
            <div class="tf-text">
                <i class="bi bi-info-circle-fill" style="color:var(--info);"></i>
                Menampilkan <strong><?= $total_kelas ?> kelas</strong> dengan
                <strong><?= number_format($grand_total_siswa) ?> siswa</strong> dan
                <strong><?= number_format($grand_total_transaksi) ?> transaksi</strong>
            </div>
            <div class="tf-text">
                <i class="bi bi-check-circle-fill" style="color:var(--success);"></i>
                Status: <strong>Terverifikasi</strong>
            </div>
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

(function initSidebar() {
    if (!MOBILE() && localStorage.getItem('sb_closed') === '1')
        document.body.classList.add('sb-closed');
})();

toggleBtn.addEventListener('click', () => {
    if (MOBILE()) {
        document.body.classList.toggle('sb-open');
    } else {
        document.body.classList.toggle('sb-closed');
        localStorage.setItem('sb_closed', document.body.classList.contains('sb-closed') ? '1' : '0');
    }
});
overlay.addEventListener('click', () => document.body.classList.remove('sb-open'));
window.addEventListener('resize', () => {
    if (!MOBILE()) document.body.classList.remove('sb-open');
    else           document.body.classList.remove('sb-closed');
});
</script>

</body>
</html>