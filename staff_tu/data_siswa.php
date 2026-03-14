<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff_tu') {
    header("Location: ../auth/login.php");
    exit;
}

include "../config/koneksi.php";

$id_user_login = $_SESSION['id_user'] ?? null;
$nama_user    = "Staff TU";
$jabatan_user = "Staff Tata Usaha";
$foto_profil  = "../assets/img/profile-img.jpg"; 

if ($id_user_login) {
    $q_pegawai = mysqli_query($koneksi, "SELECT nama_lengkap, jabatan, foto FROM pegawai WHERE id_user='$id_user_login'");
    if ($q_pegawai && mysqli_num_rows($q_pegawai) > 0) {
        $d_pegawai = mysqli_fetch_assoc($q_pegawai);
        $nama_user    = $d_pegawai['nama_lengkap'];
        $jabatan_user = $d_pegawai['jabatan'];
        if (!empty($d_pegawai['foto']) && file_exists("../assets/img/profile/" . $d_pegawai['foto'])) {
            $foto_profil = "../assets/img/profile/" . $d_pegawai['foto'];
        }
    }
}

$keyword = "";
if (isset($_GET['search'])) {
    $keyword = mysqli_real_escape_string($koneksi, $_GET['search']);
    $querySiswa = "SELECT id_siswa, nisn, nama_lengkap, kelas FROM siswa WHERE nama_lengkap LIKE '%$keyword%' OR nisn LIKE '%$keyword%' ORDER BY kelas ASC, nama_lengkap ASC";
} else {
    $querySiswa = "SELECT id_siswa, nisn, nama_lengkap, kelas FROM siswa ORDER BY kelas ASC, nama_lengkap ASC";
}
$siswa = mysqli_query($koneksi, $querySiswa);

$totalSiswa  = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) total FROM siswa"))['total'];
$qKelas      = mysqli_query($koneksi, "SELECT COUNT(DISTINCT kelas) total FROM siswa");
$totalKelas  = mysqli_fetch_assoc($qKelas)['total'];
$totalLaki   = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) total FROM siswa WHERE jk='L'"))['total'];
$totalPerem  = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) total FROM siswa WHERE jk='P'"))['total'];

$allRows = [];
while ($r = mysqli_fetch_assoc($siswa)) $allRows[] = $r;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <title>Data Siswa | Sistem SPP</title>
  <link href="../assets/img/apple-touch-icon.png" rel="icon">
  <link href="../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="../assets/css/style.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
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
    .hd-left { display: flex; align-items: center; gap: 10px; min-width: 0; flex: 1; }
    .hd-toggle { color: rgba(255,255,255,.65); font-size: 1.3rem; cursor: pointer; transition: color .2s; flex-shrink: 0; padding: 4px; }
    .hd-toggle:hover { color: var(--accent); }
    .hd-right { display: flex; align-items: center; gap: 6px; flex-shrink: 0; }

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
    .sb-nav { list-style: none; }
    .sb-link { display: flex; align-items: center; gap: 9px; padding: 9px 11px; border-radius: 10px; font-size: .82rem; font-weight: 500; color: var(--text-muted); text-decoration: none; transition: all .2s; margin-bottom: 2px; cursor: pointer; }
    .sb-link i { font-size: 1rem; min-width: 18px; }
    .sb-link:hover { background: var(--surface); color: var(--primary); }
    .sb-link.active, .sb-link.open { background: linear-gradient(135deg, var(--primary), var(--primary-light)); color: #fff !important; box-shadow: 0 4px 14px rgba(26,46,74,.22); }
    .sb-link .chev { margin-left: auto; font-size: .7rem; transition: transform .2s; }
    .sb-link[aria-expanded="true"] .chev { transform: rotate(180deg); }
    .sb-sub { list-style: none; padding: 3px 0 3px 30px; }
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
      .search-input { width: 140px; }
    }

    /* ── STATS ── */
    .stats-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px,1fr)); gap: 14px; margin-bottom: 22px; }
    .stat-card { background: var(--card-bg); border: 1px solid var(--border); border-radius: 14px; padding: 16px 18px; display: flex; align-items: center; gap: 13px; box-shadow: 0 2px 10px rgba(26,46,74,.05); transition: all .2s; animation: fadeUp .4s ease both; }
    .stat-card:hover { transform: translateY(-2px); box-shadow: 0 7px 22px rgba(26,46,74,.09); }
    .stat-card:nth-child(2) { animation-delay: .07s; }
    .stat-card:nth-child(3) { animation-delay: .14s; }
    .st-icon { width: 42px; height: 42px; border-radius: 11px; display: flex; align-items: center; justify-content: center; font-size: 1.15rem; flex-shrink: 0; }
    .st-icon.blue { background: #eef2ff; color: #4361ee; }
    .st-icon.teal { background: #e0f2f1; color: #00897b; }
    .st-icon.gold { background: #fef9ec; color: #d4920e; }
    .st-icon.green { background: #edfaf4; color: var(--success); }
    .st-icon.pink  { background: #fff0f8; color: #d63b8a; }
    .st-val { font-size: 1.38rem; font-weight: 700; color: var(--primary); line-height: 1; margin-bottom: 3px; }
    .st-lbl { font-size: .74rem; color: var(--text-muted); font-weight: 500; }

    /* Stats mobile: kotak persegi */
    @media (max-width: 768px) {
      .stats-row { grid-template-columns: repeat(4, 1fr); gap: 8px; }
      .stat-card { flex-direction: column; align-items: center; justify-content: center; text-align: center; gap: 5px; padding: 10px 4px; aspect-ratio: 1 / 1; }
      .st-icon { width: 28px; height: 28px; font-size: .8rem; border-radius: 8px; }
      .st-val  { font-size: .95rem; margin-bottom: 0; }
      .st-lbl  { font-size: .57rem; line-height: 1.2; }
    }

    /* ── DATA CARD ── */
    .data-card { background: var(--card-bg); border: 1px solid var(--border); border-radius: 16px; box-shadow: 0 2px 14px rgba(26,46,74,.06); overflow: hidden; animation: fadeUp .4s .1s ease both; }
    .dc-header { padding: 20px 22px 17px; border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 11px; }
    .dc-title { font-family: 'Playfair Display', serif; font-size: 1.1rem; font-weight: 700; color: var(--primary); margin: 0; }
    .dc-sub { font-size: .77rem; color: var(--text-muted); margin: 2px 0 0; }
    .toolbar { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }

    .btn-add-s { display: inline-flex; align-items: center; gap: 7px; padding: 9px 17px; border-radius: 10px; background: linear-gradient(135deg, var(--primary), var(--primary-light)); color: #fff; font-size: .83rem; font-weight: 600; text-decoration: none; border: none; cursor: pointer; transition: all .2s; box-shadow: 0 4px 12px rgba(26,46,74,.22); white-space: nowrap; }
    .btn-add-s:hover { transform: translateY(-1px); box-shadow: 0 8px 20px rgba(26,46,74,.3); color: #fff; }

    .btn-refresh { width: 38px; height: 38px; border-radius: 10px; border: 1.5px solid var(--border); background: var(--surface); display: flex; align-items: center; justify-content: center; color: var(--text-muted); font-size: 1rem; cursor: pointer; transition: all .2s; text-decoration: none; }
    .btn-refresh:hover { border-color: var(--primary); color: var(--primary); background: #fff; }

    .search-form { display: flex; align-items: center; }
    .search-wrap { position: relative; }
    .search-wrap .bi-search { position: absolute; left: 11px; top: 50%; transform: translateY(-50%); color: var(--text-muted); font-size: .88rem; pointer-events: none; }
    .search-input { border: 1.5px solid var(--border); border-right: none; border-radius: 10px 0 0 10px; padding: 8px 12px 8px 32px; font-size: .82rem; font-family: 'Plus Jakarta Sans', sans-serif; color: var(--text-main); background: var(--surface); outline: none; width: 210px; transition: all .2s; }
    .search-input:focus { border-color: var(--primary); background: #fff; }
    .btn-search { padding: 8px 14px; border-radius: 0 10px 10px 0; background: var(--primary); color: #fff; border: 1.5px solid var(--primary); font-size: .83rem; cursor: pointer; transition: all .2s; }
    .btn-search:hover { background: var(--primary-light); }
    .btn-clear { display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 38px; border-radius: 10px; margin-left: 6px; border: 1.5px solid var(--border); background: var(--surface); color: var(--text-muted); text-decoration: none; transition: all .2s; }
    .btn-clear:hover { border-color: var(--danger); color: var(--danger); background: #fff0f3; }
    .search-tag { display: inline-flex; align-items: center; gap: 5px; padding: 3px 9px; background: #eef2ff; color: #3b52c4; border-radius: 20px; font-size: .75rem; font-weight: 600; }

    /* ── TABLE ── */
    table.siswa-table { width: 100%; border-collapse: collapse; }
    table.siswa-table thead tr { background: var(--surface); }
    table.siswa-table thead th { padding: 12px 17px; font-size: .73rem; font-weight: 700; letter-spacing: .9px; text-transform: uppercase; color: var(--text-muted); border-bottom: 1px solid var(--border); white-space: nowrap; }
    table.siswa-table thead th.tc { text-align: center; }
    table.siswa-table tbody tr { border-bottom: 1px solid var(--border); transition: background .12s; }
    table.siswa-table tbody tr:last-child { border-bottom: none; }
    table.siswa-table tbody tr:hover { background: #f8f9fd; }
    table.siswa-table tbody td { padding: 13px 17px; font-size: .84rem; color: var(--text-main); vertical-align: middle; }
    table.siswa-table tbody td.tc { text-align: center; }
    .t-num { font-size: .77rem; font-weight: 600; color: var(--text-muted); }
    .nisn-tag { font-family: 'Courier New', monospace; font-size: .79rem; font-weight: 700; color: var(--primary); background: var(--surface); border: 1px solid var(--border); padding: 3px 9px; border-radius: 6px; letter-spacing: .5px; }
    .siswa-fullname { font-weight: 600; }
    .kelas-pill { display: inline-block; padding: 4px 11px; border-radius: 6px; font-size: .77rem; font-weight: 700; background: #eef2ff; color: #3b52c4; border: 1px solid #c7d2fe; }
    .act-group { display: flex; align-items: center; gap: 5px; justify-content: center; }
    .btn-act { width: 32px; height: 32px; border-radius: 9px; border: 1.5px solid; display: flex; align-items: center; justify-content: center; font-size: .84rem; text-decoration: none; cursor: pointer; transition: all .2s; background: transparent; }
    .btn-view    { border-color: var(--info);    color: var(--info); }
    .btn-view:hover    { background: var(--info);    color: #fff; box-shadow: 0 3px 10px rgba(59,158,222,.35);  transform: translateY(-1px); }
    .btn-edit-r  { border-color: var(--warning); color: var(--warning); }
    .btn-edit-r:hover  { background: var(--warning); color: #fff; box-shadow: 0 3px 10px rgba(245,158,11,.35);  transform: translateY(-1px); }
    .btn-del-r   { border-color: var(--danger);  color: var(--danger); }
    .btn-del-r:hover   { background: var(--danger);  color: #fff; box-shadow: 0 3px 10px rgba(231,76,107,.35); transform: translateY(-1px); }
    .empty-state { text-align: center; padding: 55px 20px; color: var(--text-muted); }
    .empty-state i { font-size: 2.8rem; margin-bottom: 10px; opacity: .35; display: block; }
    .empty-state p { font-size: .86rem; }
    .table-footer { padding: 12px 18px; border-top: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; }
    .table-footer .tf-count { font-size: .79rem; color: var(--text-muted); }
    .table-footer .tf-count strong { color: var(--primary); }
  </style>
</head>
<body>

<!-- ══════════ HEADER ══════════ -->
<header id="header">
  <div class="hd-left">
    <i class="bi bi-list hd-toggle" id="toggleSidebar"></i>
  </div>
  <div class="hd-right">
    <a class="hd-notif-btn" href="pages-error-404.php" title="Notifikasi">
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
        <li>
          <div class="dd-head">
            <h6><?= htmlspecialchars($nama_user) ?></h6>
            <span><?= htmlspecialchars($jabatan_user) ?></span>
          </div>
        </li>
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
  <?php
    $page        = basename($_SERVER['PHP_SELF']);
    $isMaster    = in_array($page, ['data_siswa.php','data_pegawai.php','data_bank.php','tambah_pegawai.php','tambah_rekening.php','notifikasi.php','data_spp.php','form_spp.php','siswa_tambah.php','edit_siswa.php','siswa_view.php','biodata.php']);
    $isTransaksi = in_array($page, ['pembayaran_tunai.php']);
    $isLaporan   = in_array($page, ['rekapitulasi.php']);
  ?>
  <a href="dashboard.php" class="sb-logo">
    <img src="../assets/img/logo-ma.png" alt="Logo MA Ma'arif">
    <div class="sb-logo-text">
      <span>SPP <em>MA Ma'arif</em></span>
      <small>Sistem Pembayaran SPP</small>
    </div>
  </a>
  <ul class="sb-nav">
    <li class="sb-label">Menu Utama</li>
    <li><a href="dashboard.php" class="sb-link <?= $page=='dashboard.php'?'active':'' ?>"><i class="bi bi-grid-1x2"></i> Dashboard</a></li>
    <li>
      <a class="sb-link <?= $isMaster?'open':'' ?>" data-bs-toggle="collapse" data-bs-target="#sub-master" aria-expanded="<?= $isMaster?'true':'false' ?>">
        <i class="bi bi-database"></i> Master Data <i class="bi bi-chevron-down chev"></i>
      </a>
      <ul class="sb-sub collapse <?= $isMaster?'show':'' ?>" id="sub-master">
        <li><a href="data_siswa.php"   class="sb-sub-item <?= in_array($page,['data_siswa.php','siswa_tambah.php','edit_siswa.php','siswa_view.php'])?'active':'' ?>">Data Siswa</a></li>
        <li><a href="data_pegawai.php" class="sb-sub-item <?= ($page=='data_pegawai.php'||$page=='tambah_pegawai.php')?'active':'' ?>">Data Pegawai</a></li>
        <li><a href="data_bank.php"    class="sb-sub-item <?= $page=='data_bank.php'?'active':'' ?>">Data Bank</a></li>
        <li><a href="data_spp.php"     class="sb-sub-item <?= in_array($page,['data_spp.php','form_spp.php'])?'active':'' ?>">Data SPP</a></li>
        <li><a href="notifikasi.php"   class="sb-sub-item <?= $page=='notifikasi.php'?'active':'' ?>">Notifikasi </a></li>
      </ul>
    </li>
    <li>
      <a class="sb-link <?= $isTransaksi?'open':'' ?>" data-bs-toggle="collapse" data-bs-target="#sub-trx" aria-expanded="<?= $isTransaksi?'true':'false' ?>">
        <i class="bi bi-wallet2"></i> Transaksi <i class="bi bi-chevron-down chev"></i>
      </a>
      <ul class="sb-sub collapse <?= $isTransaksi?'show':'' ?>" id="sub-trx">
        <li><a href="pembayaran_tunai.php" class="sb-sub-item <?= $page=='pembayaran_tunai.php'?'active':'' ?>">Pembayaran Tunai</a></li>
      </ul>
    </li>
    <li>
      <a class="sb-link <?= $isLaporan?'open':'' ?>" data-bs-toggle="collapse" data-bs-target="#sub-lap" aria-expanded="<?= $isLaporan?'true':'false' ?>">
        <i class="bi bi-file-earmark-bar-graph"></i> Laporan <i class="bi bi-chevron-down chev"></i>
      </a>
      <ul class="sb-sub collapse <?= $isLaporan?'show':'' ?>" id="sub-lap">
        <li><a href="rekapitulasi.php" class="sb-sub-item <?= $page=='rekapitulasi.php'?'active':'' ?>">Rekap SPP</a></li>
      </ul>
    </li>
  </ul>
</aside>

<!-- ══════════ MAIN ══════════ -->
<main id="main">

  <div class="pg-header">
    <h1>Data Siswa</h1>
    <nav><ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="dashboard.php"><i class="bi bi-house-door"></i> Home</a></li>
      <li class="breadcrumb-item">Master Data</li>
      <li class="breadcrumb-item active">Data Siswa</li>
    </ol></nav>
  </div>

  <!-- Stats -->
  <div class="stats-row">
    <div class="stat-card">
      <div class="st-icon blue"><i class="bi bi-people-fill"></i></div>
      <div><div class="st-val"><?= number_format($totalSiswa) ?></div><div class="st-lbl">Total Siswa</div></div>
    </div>
    <div class="stat-card">
      <div class="st-icon teal"><i class="bi bi-diagram-3-fill"></i></div>
      <div><div class="st-val"><?= $totalKelas ?></div><div class="st-lbl">Jumlah Kelas</div></div>
    </div>
    <div class="stat-card">
      <div class="st-icon green"><i class="bi bi-gender-male"></i></div>
      <div><div class="st-val"><?= $totalLaki ?></div><div class="st-lbl">Laki-laki</div></div>
    </div>
    <div class="stat-card">
      <div class="st-icon pink"><i class="bi bi-gender-female"></i></div>
      <div><div class="st-val"><?= $totalPerem ?></div><div class="st-lbl">Perempuan</div></div>
    </div>
    <?php if (!empty($keyword)): ?>
    <div class="stat-card">
      <div class="st-icon gold"><i class="bi bi-search"></i></div>
      <div><div class="st-val"><?= count($allRows) ?></div><div class="st-lbl">Hasil Pencarian</div></div>
    </div>
    <?php endif; ?>
  </div>

  <!-- Table Card -->
  <div class="data-card">
    <div class="dc-header">
      <div>
        <p class="dc-title">Daftar Siswa</p>
        <p class="dc-sub">
          Kelola data seluruh siswa sekolah
          <?php if (!empty($keyword)): ?>
            &mdash; <span class="search-tag"><i class="bi bi-search"></i> "<?= htmlspecialchars($keyword) ?>"</span>
          <?php endif; ?>
        </p>
      </div>
      <div class="toolbar">
        <form method="GET" class="search-form">
          <div class="search-wrap">
            <i class="bi bi-search"></i>
            <input type="text" name="search" class="search-input" placeholder="Cari nama / NISN..." value="<?= htmlspecialchars($keyword) ?>">
          </div>
          <button type="submit" class="btn-search"><i class="bi bi-search"></i></button>
        </form>
        <?php if (!empty($keyword)): ?>
          <a href="data_siswa.php" class="btn-clear" title="Hapus pencarian"><i class="bi bi-x-lg"></i></a>
        <?php endif; ?>
        <a href="data_siswa.php" class="btn-refresh" title="Refresh"><i class="bi bi-arrow-clockwise"></i></a>
        <a href="siswa_tambah.php" class="btn-add-s"><i class="bi bi-plus-lg"></i> Tambah Siswa</a>
      </div>
    </div>

    <div style="overflow-x:auto;">
      <table class="siswa-table">
        <thead>
          <tr>
            <th class="tc" style="width:50px;">No</th>
            <th>NISN</th>
            <th>Nama Siswa</th>
            <th class="tc" style="width:100px;">Kelas</th>
            <th class="tc" style="width:110px;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!empty($allRows)): ?>
            <?php $no=1; foreach ($allRows as $s): ?>
            <tr>
              <td class="tc t-num"><?= $no++ ?></td>
              <td><span class="nisn-tag"><?= htmlspecialchars($s['nisn']) ?></span></td>
              <td><span class="siswa-fullname"><?= htmlspecialchars($s['nama_lengkap']) ?></span></td>
              <td class="tc"><span class="kelas-pill"><?= htmlspecialchars($s['kelas']) ?></span></td>
              <td class="tc">
                <div class="act-group">
                  <a href="siswa_view.php?id=<?= $s['id_siswa'] ?>" class="btn-act btn-view" title="Lihat Detail"><i class="bi bi-eye"></i></a>
                  <a href="edit_siswa.php?id=<?= $s['id_siswa'] ?>" class="btn-act btn-edit-r" title="Edit"><i class="bi bi-pencil"></i></a>
                  <a href="hapus_siswa.php?id=<?= $s['id_siswa'] ?>" class="btn-act btn-del-r btn-hapus" title="Hapus"><i class="bi bi-trash3"></i></a>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          <?php else: ?>
          <tr><td colspan="5">
            <div class="empty-state">
              <i class="bi bi-inbox"></i>
              <p><?= !empty($keyword) ? 'Tidak ditemukan hasil untuk "'.htmlspecialchars($keyword).'"' : 'Belum ada data siswa.' ?></p>
            </div>
          </td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <?php if (!empty($allRows)): ?>
    <div class="table-footer">
      <div class="tf-count">
        Menampilkan <strong><?= count($allRows) ?></strong> dari <strong><?= number_format($totalSiswa) ?></strong> siswa
        <?php if (!empty($keyword)): ?> &mdash; hasil untuk <strong>"<?= htmlspecialchars($keyword) ?>"</strong><?php endif; ?>
      </div>
    </div>
    <?php endif; ?>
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

document.querySelectorAll('.btn-hapus').forEach(btn => {
    btn.addEventListener('click', function (e) {
        e.preventDefault();
        const href = this.getAttribute('href');
        Swal.fire({
            title: 'Hapus Data Siswa?',
            text: 'Data yang dihapus tidak dapat dikembalikan.',
            icon: 'warning', iconColor: '#e74c6b',
            showCancelButton: true,
            confirmButtonColor: '#e74c6b', cancelButtonColor: '#6b7280',
            confirmButtonText: 'Ya, Hapus', cancelButtonText: 'Batal'
        }).then(result => { if (result.isConfirmed) document.location.href = href; });
    });
});

const sp = new URLSearchParams(window.location.search).get('status');
if (sp === 'sukses_hapus') {
    Swal.fire({ icon:'success', title:'Terhapus!', text:'Data siswa berhasil dihapus.', timer:2200, showConfirmButton:false });
    window.history.replaceState(null, null, window.location.pathname);
}
</script>
</body>
</html>