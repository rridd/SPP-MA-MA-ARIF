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

$totalSiswa   = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) total FROM siswa"))['total'];
$totalPegawai = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) total FROM pegawai"))['total'];
$totalBank    = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) total FROM rekening_sekolah"))['total'];
$lunas        = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) total FROM pembayaran WHERE status='LUNAS'"))['total'];
$belum        = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) total FROM pembayaran WHERE status='BELUM'"))['total'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard - Staff TU | SPP MA Ma'arif</title>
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
      --sidebar-w:     258px;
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
    .pg-header { margin-bottom: 22px; }
    .pg-header .greet-time { font-size: .75rem; font-weight: 600; color: var(--accent); text-transform: uppercase; letter-spacing: 1px; margin-bottom: 4px; }
    .pg-header h1 { font-family: 'Playfair Display', serif; font-size: 1.65rem; font-weight: 700; color: var(--primary); margin-bottom: 4px; }
    .pg-header .greet-sub { font-size: .82rem; color: var(--text-muted); }
    .breadcrumb { background: none; padding: 0; margin: 6px 0 0; }
    .breadcrumb-item, .breadcrumb-item a { font-size: .78rem; color: var(--text-muted); text-decoration: none; }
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
      .pg-header .greet-sub { font-size: .78rem; }
      #footer { font-size: .72rem; padding: 12px 14px; }
    }

    /* ── SECTION LABEL ── */
    .section-label { display: flex; align-items: center; gap: 10px; margin-bottom: 12px; }
    .section-label span { font-size: .68rem; font-weight: 700; letter-spacing: 1.2px; text-transform: uppercase; color: var(--text-muted); white-space: nowrap; }
    .section-label::after { content: ''; flex: 1; height: 1px; background: var(--border); }

    /* ── STAT CARDS ── */
    .stat-card {
      background: var(--card-bg); border: 1px solid var(--border); border-radius: 13px;
      padding: 14px 16px; display: flex; align-items: center; gap: 12px;
      box-shadow: 0 2px 10px rgba(26,46,74,.05);
      cursor: pointer; transition: all .2s; text-decoration: none;
      animation: fadeUp .4s ease both;
    }
    .stat-card:hover { transform: translateY(-3px); box-shadow: 0 8px 24px rgba(26,46,74,.11); }
    .st-icon { width: 42px; height: 42px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.15rem; flex-shrink: 0; }
    .st-val  { font-size: 1.4rem; font-weight: 700; color: var(--primary); line-height: 1; margin-bottom: 3px; }
    .st-name { font-size: .69rem; font-weight: 700; letter-spacing: .5px; text-transform: uppercase; color: var(--text-muted); margin-bottom: 2px; }
    .st-sub  { font-size: .69rem; color: var(--text-muted); }

    .theme-blue  .st-icon { background: #eef2ff; color: #4361ee; }
    .theme-blue  .st-val  { color: #1a4fba; }
    .theme-blue            { border-top: 3px solid #4361ee; }
    .theme-cyan  .st-icon { background: #e0f7fa; color: #00acc1; }
    .theme-cyan  .st-val  { color: #006978; }
    .theme-cyan            { border-top: 3px solid #00acc1; }
    .theme-amber .st-icon { background: #fff8e1; color: #f59e0b; }
    .theme-amber .st-val  { color: #b45309; }
    .theme-amber           { border-top: 3px solid #f59e0b; }
    .theme-green .st-icon { background: #edfaf4; color: var(--success); }
    .theme-green .st-val  { color: #166534; }
    .theme-green           { border-top: 3px solid var(--success); }
    .theme-red   .st-icon { background: #fff0f3; color: var(--danger); }
    .theme-red   .st-val  { color: #9f1239; }
    .theme-red             { border-top: 3px solid var(--danger); }

    /* ── GRID ── */
    .cards-grid   { display: grid; grid-template-columns: repeat(3,1fr); gap: 14px; margin-bottom: 20px; }
    .cards-grid-2 { display: grid; grid-template-columns: repeat(2,1fr); gap: 14px; }

    .stat-card:nth-child(1) { animation-delay: .05s; }
    .stat-card:nth-child(2) { animation-delay: .10s; }
    .stat-card:nth-child(3) { animation-delay: .15s; }
    .cards-grid-2 .stat-card:nth-child(1) { animation-delay: .20s; }
    .cards-grid-2 .stat-card:nth-child(2) { animation-delay: .25s; }

    /* Progress bar */
    .pay-progress-wrap { margin-top: 8px; }
    .pay-progress-bar-bg { height: 4px; background: var(--border); border-radius: 4px; overflow: hidden; }
    .pay-progress-bar-fill { height: 100%; border-radius: 4px; transition: width .6s ease; }
    .pay-progress-label { font-size: .67rem; color: var(--text-muted); margin-top: 4px; }

    /* Welcome banner */
    .welcome-banner {
      background: linear-gradient(135deg, var(--primary) 0%, #2a4a7f 100%);
      border-radius: 14px; padding: 20px 22px; margin-bottom: 22px;
      display: flex; align-items: center; justify-content: space-between;
      box-shadow: 0 4px 20px rgba(26,46,74,.2);
      animation: fadeUp .35s ease both;
      position: relative; overflow: hidden;
    }
    .welcome-banner::before { content: ''; position: absolute; top: -30px; right: -30px; width: 180px; height: 180px; border-radius: 50%; background: rgba(201,168,76,.1); }
    .welcome-banner::after  { content: ''; position: absolute; bottom: -50px; right: 80px; width: 120px; height: 120px; border-radius: 50%; background: rgba(201,168,76,.07); }
    .wb-text h2 { font-family: 'Playfair Display', serif; font-size: 1.25rem; font-weight: 700; color: #fff; margin-bottom: 5px; }
    .wb-text p  { font-size: .79rem; color: rgba(255,255,255,.65); margin: 0; max-width: 380px; line-height: 1.6; }
    .wb-badge { background: rgba(201,168,76,.2); border: 1px solid rgba(201,168,76,.4); border-radius: 10px; padding: 10px 16px; text-align: center; flex-shrink: 0; position: relative; z-index: 1; }
    .wb-badge .wb-date  { font-size: 1.5rem; font-weight: 700; color: var(--accent); line-height: 1; }
    .wb-badge .wb-month { font-size: .68rem; color: rgba(255,255,255,.65); text-transform: uppercase; letter-spacing: 1px; }

    @media (max-width: 991px) {
      .cards-grid { grid-template-columns: repeat(2,1fr); }
      .wb-badge { display: none; }
    }
    @media (max-width: 768px) {
      .cards-grid, .cards-grid-2 { gap: 10px; }
      .cards-grid { margin-bottom: 14px; }
      .stat-card { padding: 12px; gap: 9px; border-radius: 11px; flex-direction: column; align-items: flex-start; }
      .st-icon { width: 36px; height: 36px; border-radius: 10px; font-size: 1rem; }
      .st-val  { font-size: 1.25rem; }
      .st-name, .st-sub { font-size: .65rem; }
      .welcome-banner { padding: 16px; border-radius: 12px; margin-bottom: 16px; }
      .wb-text h2 { font-size: 1.05rem; }
      .wb-text p  { font-size: .74rem; }
      .wb-badge { display: none; }
    }
    @media (max-width: 480px) {
      .cards-grid, .cards-grid-2 { grid-template-columns: repeat(2,1fr); gap: 8px; }
      .stat-card { padding: 10px; gap: 7px; }
      .st-icon { width: 32px; height: 32px; font-size: .9rem; }
      .st-val  { font-size: 1.1rem; }
    }
  </style>
</head>
<body>

<!-- ══════════ HEADER ══════════ -->
<header id="header">
  <div class="hd-left">
    <i class="bi bi-list hd-toggle" id="toggleSidebar"></i>
  </div>
  <div class="hd-right">
    <!-- Bell → pages-error-404.php tanpa badge -->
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
    $isMaster    = in_array($page, ['data_siswa.php','data_pegawai.php','data_bank.php','tambah_pegawai.php','tambah_rekening.php','notifikasi.php','data_spp.php','form_spp.php','biodata.php']);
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
    <li>
      <a href="dashboard.php" class="sb-link <?= $page=='dashboard.php' ? 'active' : '' ?>">
        <i class="bi bi-grid-1x2"></i> Dashboard
      </a>
    </li>
    <li>
      <a class="sb-link <?= $isMaster ? 'open' : '' ?>"
         data-bs-toggle="collapse" data-bs-target="#sub-master"
         aria-expanded="<?= $isMaster ? 'true' : 'false' ?>">
        <i class="bi bi-database"></i> Master Data
        <i class="bi bi-chevron-down chev"></i>
      </a>
      <ul class="sb-sub collapse <?= $isMaster ? 'show' : '' ?>" id="sub-master">
        <li><a href="data_siswa.php"   class="sb-sub-item <?= $page=='data_siswa.php' ? 'active' : '' ?>">Data Siswa</a></li>
        <li><a href="data_pegawai.php" class="sb-sub-item <?= ($page=='data_pegawai.php'||$page=='tambah_pegawai.php') ? 'active' : '' ?>">Data Pegawai</a></li>
        <li><a href="data_bank.php"    class="sb-sub-item <?= $page=='data_bank.php' ? 'active' : '' ?>">Data Bank</a></li>
        <li><a href="data_spp.php"     class="sb-sub-item <?= in_array($page,['data_spp.php','form_spp.php']) ? 'active' : '' ?>">Data SPP</a></li>
        <li><a href="notifikasi.php"   class="sb-sub-item <?= $page=='notifikasi.php' ? 'active' : '' ?>">Notifikasi</a></li>
      </ul>
    </li>
    <li>
      <a class="sb-link <?= $isTransaksi ? 'open' : '' ?>"
         data-bs-toggle="collapse" data-bs-target="#sub-trx"
         aria-expanded="<?= $isTransaksi ? 'true' : 'false' ?>">
        <i class="bi bi-wallet2"></i> Transaksi
        <i class="bi bi-chevron-down chev"></i>
      </a>
      <ul class="sb-sub collapse <?= $isTransaksi ? 'show' : '' ?>" id="sub-trx">
        <li><a href="pembayaran_tunai.php" class="sb-sub-item <?= $page=='pembayaran_tunai.php' ? 'active' : '' ?>">Pembayaran Tunai</a></li>
      </ul>
    </li>
    <li>
      <a class="sb-link <?= $isLaporan ? 'open' : '' ?>"
         data-bs-toggle="collapse" data-bs-target="#sub-lap"
         aria-expanded="<?= $isLaporan ? 'true' : 'false' ?>">
        <i class="bi bi-file-earmark-bar-graph"></i> Laporan
        <i class="bi bi-chevron-down chev"></i>
      </a>
      <ul class="sb-sub collapse <?= $isLaporan ? 'show' : '' ?>" id="sub-lap">
        <li><a href="rekapitulasi.php" class="sb-sub-item <?= $page=='rekapitulasi.php' ? 'active' : '' ?>">Rekap SPP</a></li>
      </ul>
    </li>
  </ul>
</aside>

<!-- ══════════ MAIN ══════════ -->
<main id="main">

  <div class="pg-header">
    <div class="greet-time" id="greetTime"></div>
    <h1>Dashboard</h1>
    <p class="greet-sub">Selamat datang, <strong><?= htmlspecialchars($nama_user) ?></strong>. Berikut ringkasan data sistem.</p>
    <nav><ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="dashboard.php"><i class="bi bi-house-door"></i> Home</a></li>
      <li class="breadcrumb-item active">Dashboard</li>
    </ol></nav>
  </div>

  <!-- Welcome Banner -->
  <div class="welcome-banner">
    <div class="wb-text">
      <h2>Sistem Informasi SPP</h2>
      <p>MA Ma'arif Cilageni Kadungora — Kelola pembayaran SPP siswa.</p>
    </div>
    <div class="wb-badge">
      <div class="wb-date" id="bannerDate"></div>
      <div class="wb-month" id="bannerMonth"></div>
    </div>
  </div>

  <!-- Master Data -->
  <div class="section-label"><span>Master Data</span></div>
  <div class="cards-grid">
    <a href="data_siswa.php" class="stat-card theme-blue" style="text-decoration:none;">
      <div class="st-icon"><i class="bi bi-people-fill"></i></div>
      <div>
        <div class="st-name">Total Siswa</div>
        <div class="st-val"><?= number_format($totalSiswa) ?></div>
        <div class="st-sub">Siswa terdaftar</div>
      </div>
    </a>
    <a href="data_pegawai.php" class="stat-card theme-cyan" style="text-decoration:none;">
      <div class="st-icon"><i class="bi bi-person-badge-fill"></i></div>
      <div>
        <div class="st-name">Total Pegawai</div>
        <div class="st-val"><?= number_format($totalPegawai) ?></div>
        <div class="st-sub">Pegawai aktif</div>
      </div>
    </a>
    <a href="data_bank.php" class="stat-card theme-amber" style="text-decoration:none;">
      <div class="st-icon"><i class="bi bi-bank2"></i></div>
      <div>
        <div class="st-name">Rekening</div>
        <div class="st-val"><?= number_format($totalBank) ?></div>
        <div class="st-sub">Rekening sekolah</div>
      </div>
    </a>
  </div>

  <!-- Status Pembayaran -->
  <div class="section-label"><span>Status Pembayaran</span></div>
  <?php
    $totalPay = $lunas + $belum;
    $pctLunas = $totalPay > 0 ? round(($lunas / $totalPay) * 100) : 0;
    $pctBelum = 100 - $pctLunas;
  ?>
  <div class="cards-grid-2">
    <a href="rekapitulasi.php" class="stat-card theme-green" style="text-decoration:none;">
      <div class="st-icon"><i class="bi bi-check-circle-fill"></i></div>
      <div style="flex:1; min-width:0;">
        <div class="st-name">Lunas</div>
        <div class="st-val"><?= number_format($lunas) ?></div>
        <div class="st-sub">Pembayaran selesai</div>
        <div class="pay-progress-wrap">
          <div class="pay-progress-bar-bg">
            <div class="pay-progress-bar-fill" style="width:<?= $pctLunas ?>%;background:var(--success);"></div>
          </div>
          <div class="pay-progress-label"><?= $pctLunas ?>% dari total</div>
        </div>
      </div>
    </a>
    <a href="rekapitulasi.php" class="stat-card theme-red" style="text-decoration:none;">
      <div class="st-icon"><i class="bi bi-exclamation-circle-fill"></i></div>
      <div style="flex:1; min-width:0;">
        <div class="st-name">Belum Lunas</div>
        <div class="st-val"><?= number_format($belum) ?></div>
        <div class="st-sub">Pembayaran tertunda</div>
        <div class="pay-progress-wrap">
          <div class="pay-progress-bar-bg">
            <div class="pay-progress-bar-fill" style="width:<?= $pctBelum ?>%;background:var(--danger);"></div>
          </div>
          <div class="pay-progress-label"><?= $pctBelum ?>% dari total</div>
        </div>
      </div>
    </a>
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

// Greeting time
const now  = new Date();
const hour = now.getHours();
let greet  = hour < 11 ? '🌤 Selamat Pagi' : hour < 15 ? '☀️ Selamat Siang' : hour < 18 ? '🌤 Selamat Sore' : '🌙 Selamat Malam';
document.getElementById('greetTime').textContent = greet;

const days   = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
const months = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Ags','Sep','Okt','Nov','Des'];
document.getElementById('bannerDate').textContent  = now.getDate();
document.getElementById('bannerMonth').textContent = days[now.getDay()] + ', ' + months[now.getMonth()] + ' ' + now.getFullYear();
</script>
</body>
</html>