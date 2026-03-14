<?php
session_start();
include "../config/koneksi.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff_tu') {
    header("Location: ../auth/login.php");
    exit;
}

$current_page  = basename($_SERVER['PHP_SELF']);
$id_user_login = $_SESSION['id_user'] ?? null;
$nama_user     = "Staff TU";
$jabatan_user  = "Staff Tata Usaha";
$foto_profil   = "../assets/img/profile-img.jpg";

if ($id_user_login) {
    $q_pegawai = mysqli_query($koneksi, "SELECT nama_lengkap, jabatan, foto FROM pegawai WHERE id_user='$id_user_login'");
    if ($q_pegawai && mysqli_num_rows($q_pegawai) > 0) {
        $d            = mysqli_fetch_assoc($q_pegawai);
        $nama_user    = $d['nama_lengkap'];
        $jabatan_user = $d['jabatan'];
        if (!empty($d['foto']) && file_exists("../assets/img/profile/" . $d['foto']))
            $foto_profil = "../assets/img/profile/" . $d['foto'];
    }
}

$bulanIndo = [
    'January'=>'Januari','February'=>'Februari','March'=>'Maret',
    'April'=>'April','May'=>'Mei','June'=>'Juni',
    'July'=>'Juli','August'=>'Agustus','September'=>'September',
    'October'=>'Oktober','November'=>'November','December'=>'Desember'
];
$bulanSekarang = $bulanIndo[date('F')];

$qTahun     = mysqli_query($koneksi, "SELECT id_tahun FROM tahun_ajaran WHERE status = 'aktif' LIMIT 1");
$tahunAktif = mysqli_fetch_assoc($qTahun);
$idTahun    = $tahunAktif['id_tahun'] ?? null;

$notif      = [];
$jmlBisaWA  = 0;
$jmlTanpaHp = 0;

if ($idTahun) {
    $qBisaWA = mysqli_query($koneksi, "
        SELECT COUNT(*) AS total FROM siswa s
        WHERE NOT EXISTS (
            SELECT 1 FROM pembayaran p
            WHERE p.id_siswa = s.id_siswa
            AND p.bulan = '$bulanSekarang'
            AND p.id_tahun = '$idTahun'
            AND p.status = 'LUNAS'
        )
        AND s.no_telp_ortu IS NOT NULL
        AND s.no_telp_ortu != '' AND s.no_telp_ortu != '-'
    ");
    $jmlBisaWA = mysqli_fetch_assoc($qBisaWA)['total'];

    $qTanpaHp = mysqli_query($koneksi, "
        SELECT COUNT(*) AS total FROM siswa s
        WHERE NOT EXISTS (
            SELECT 1 FROM pembayaran p
            WHERE p.id_siswa = s.id_siswa
            AND p.bulan = '$bulanSekarang'
            AND p.id_tahun = '$idTahun'
            AND p.status = 'LUNAS'
        )
        AND (s.no_telp_ortu IS NULL OR s.no_telp_ortu = '' OR s.no_telp_ortu = '-')
    ");
    $jmlTanpaHp = mysqli_fetch_assoc($qTanpaHp)['total'];

    if ($jmlBisaWA > 0) {
        $notif[] = [
            'type'   => 'wa',
            'judul'  => 'Tunggakan SPP — Dapat Dihubungi',
            'pesan'  => "Ada <strong>$jmlBisaWA siswa</strong> belum melunasi SPP bulan <strong>$bulanSekarang</strong> yang dapat dihubungi via WhatsApp.",
            'icon'   => 'bi-exclamation-circle',
            'jumlah' => $jmlBisaWA,
        ];
    }
}

$totalTunggakan = $jmlBisaWA + $jmlTanpaHp;

$isMaster    = in_array($current_page, ['data_siswa.php','data_pegawai.php','data_bank.php','tambah_pegawai.php','notifikasi.php','data_spp.php','form_spp.php','biodata.php']);
$isTransaksi = in_array($current_page, ['pembayaran_tunai.php']);
$isLaporan   = in_array($current_page, ['rekapitulasi.php']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <title>Notifikasi  | Sistem SPP</title>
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
      padding: 4px 6px 4px 4px;
      background: transparent; border: none;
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

    .sb-logo {
      display: flex; flex-direction: column; align-items: center; justify-content: center;
      text-align: center; text-decoration: none; padding: 20px; width: 100%;
    }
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
      body.sb-closed #main    { margin-left: 0 !important; }
      body.sb-closed #footer  { margin-left: 0 !important; }
    }

    /* ── ANIMATIONS ── */
    @keyframes fadeUp { from { opacity:0; transform:translateY(12px); } to { opacity:1; transform:translateY(0); } }

    /* ── MAIN & FOOTER ── */
    #main { transition: margin-left .28s cubic-bezier(.4,0,.2,1); margin-left: 0; padding: 76px 14px 28px; min-height: 100vh; }
    @media (min-width: 769px) { #main { margin-left: var(--sidebar-w) !important; padding: 80px 26px 28px; } }

    #footer { transition: margin-left .28s cubic-bezier(.4,0,.2,1); margin-left: 0; padding: 13px 14px; border-top: 1px solid var(--border); text-align: center; font-size: .75rem; color: var(--text-muted); background: var(--card-bg); }
    #footer strong { color: var(--primary); }
    @media (min-width: 769px) { #footer { margin-left: var(--sidebar-w) !important; padding: 15px 26px; } }

    /* ── PAGE TITLE ── */
    .pg-header { margin-bottom: 24px; }
    .pg-header h1 { font-family: 'Playfair Display', serif; font-size: 1.55rem; font-weight: 700; color: var(--primary); margin-bottom: 4px; }
    .breadcrumb { background: none; padding: 0; margin: 0; }
    .breadcrumb-item, .breadcrumb-item a { font-size: .77rem; color: var(--text-muted); text-decoration: none; }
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
      .pg-header h1 { font-size: 1.3rem; }
    }

    /* ════════════════════════
       NOTIFIKASI SPECIFIC
    ════════════════════════ */

    /* ── STATS ── */
    .stats-row {
      display: grid;
      grid-template-columns: repeat(2, 1fr); /* selalu 2 kolom berdampingan */
      gap: 14px;
      margin-bottom: 22px;
    }
    .stat-card { background: var(--card-bg); border: 1px solid var(--border); border-radius: 14px; padding: 16px 18px; display: flex; align-items: center; gap: 13px; box-shadow: 0 2px 10px rgba(26,46,74,.05); transition: all .2s; animation: fadeUp .4s ease both; }
    .stat-card:hover { transform: translateY(-2px); box-shadow: 0 7px 22px rgba(26,46,74,.09); }
    .stat-card:nth-child(2) { animation-delay: .07s; }
    .st-icon { width: 42px; height: 42px; border-radius: 11px; display: flex; align-items: center; justify-content: center; font-size: 1.15rem; flex-shrink: 0; }
    .st-icon.blue  { background: #eef2ff; color: #4361ee; }
    .st-icon.green { background: #edfaf4; color: var(--success); }
    .st-val { font-size: 1.38rem; font-weight: 700; color: var(--primary); line-height: 1; margin-bottom: 3px; }
    .st-lbl { font-size: .74rem; color: var(--text-muted); font-weight: 500; }

    /* Responsif untuk HP sangat kecil */
    @media (max-width: 400px) {
      .stat-card { padding: 12px 10px; gap: 9px; }
      .st-icon { width: 36px; height: 36px; font-size: 1rem; }
      .st-val { font-size: 1.15rem; }
      .st-lbl { font-size: .68rem; }
    }

    /* ── DATA CARD ── */
    .data-card { background: var(--card-bg); border: 1px solid var(--border); border-radius: 16px; box-shadow: 0 2px 14px rgba(26,46,74,.06); overflow: hidden; animation: fadeUp .4s .1s ease both; }
    .dc-header { padding: 20px 22px 17px; border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 11px; }
    .dc-title { font-family: 'Playfair Display', serif; font-size: 1.1rem; font-weight: 700; color: var(--primary); margin: 0; }
    .dc-sub { font-size: .77rem; color: var(--text-muted); margin: 2px 0 0; }
    .period-pill { display: inline-flex; align-items: center; gap: 7px; background: #eef2ff; border: 1px solid #c7d2fe; color: #3b52c4; padding: 5px 14px; border-radius: 20px; font-size: .79rem; font-weight: 600; }
    .btn-refresh { width: 38px; height: 38px; border-radius: 10px; border: 1.5px solid var(--border); background: var(--surface); display: flex; align-items: center; justify-content: center; color: var(--text-muted); font-size: 1rem; text-decoration: none; transition: all .2s; }
    .btn-refresh:hover { border-color: var(--primary); color: var(--primary); background: #fff; }

    /* ── NOTIF LIST ── */
    .notif-list { padding: 0; }
    .notif-item { display: flex; align-items: flex-start; gap: 16px; padding: 22px; border-bottom: 1px solid var(--border); transition: background .12s; animation: fadeUp .35s ease both; }
    .notif-item:last-child { border-bottom: none; }
    .notif-item:hover { background: #f8f9fd; }
    .notif-accent { width: 3px; border-radius: 3px; flex-shrink: 0; align-self: stretch; }
    .notif-icon { width: 46px; height: 46px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; flex-shrink: 0; }
    .notif-icon.green { background: #edfaf4; color: var(--success); border: 1px solid #a7f3d0; }
    .notif-icon.amber { background: #fef9ec; color: #b07d10; border: 1px solid #f0d98c; }
    .notif-content { flex: 1; min-width: 0; }
    .notif-top { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; margin-bottom: 7px; }
    .notif-title { font-size: .92rem; font-weight: 700; color: var(--primary); }
    .notif-text { font-size: .84rem; color: var(--text-muted); line-height: 1.65; margin: 0; }
    .count-pill { display: inline-flex; align-items: center; gap: 5px; padding: 4px 11px; border-radius: 20px; font-size: .75rem; font-weight: 700; }
    .count-pill.green { background: #edfaf4; color: #166534; border: 1px solid #a7f3d0; }
    .count-pill.amber { background: #fef9ec; color: #b07d10; border: 1px solid #f0d98c; }
    .btn-send-wa { display: inline-flex; align-items: center; gap: 7px; padding: 8px 18px; border-radius: 9px; background: linear-gradient(135deg, var(--primary), var(--primary-light)); color: #fff; font-size: .82rem; font-weight: 600; border: none; cursor: pointer; margin-top: 13px; transition: all .2s; box-shadow: 0 3px 10px rgba(26,46,74,.2); font-family: 'Plus Jakarta Sans', sans-serif; }
    .btn-send-wa:hover { transform: translateY(-1px); box-shadow: 0 6px 16px rgba(26,46,74,.28); }
    .manual-note { display: inline-flex; align-items: center; gap: 6px; margin-top: 12px; padding: 7px 13px; border-radius: 9px; background: var(--surface); border: 1px solid var(--border); font-size: .79rem; color: var(--text-muted); }

    /* ── EMPTY STATE ── */
    .empty-state { text-align: center; padding: 60px 20px; }
    .empty-ring { width: 80px; height: 80px; border-radius: 50%; background: #edfaf4; border: 2px solid #a7f3d0; display: flex; align-items: center; justify-content: center; margin: 0 auto 18px; font-size: 2rem; color: var(--success); }
    .empty-title { font-family: 'Playfair Display', serif; font-size: 1.25rem; font-weight: 700; color: var(--primary); margin-bottom: 7px; }
    .empty-sub { font-size: .85rem; color: var(--text-muted); line-height: 1.65; }

    @media (max-width: 768px) {
      .notif-item { flex-wrap: wrap; }
      .btn-send-wa { width: 100%; justify-content: center; }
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
        <li><a href="data_siswa.php"   class="sb-sub-item <?= in_array($current_page,['data_siswa.php','siswa_tambah.php','edit_siswa.php'])?'active':'' ?>">Data Siswa</a></li>
        <li><a href="data_pegawai.php" class="sb-sub-item <?= in_array($current_page,['data_pegawai.php','tambah_pegawai.php'])?'active':'' ?>">Data Pegawai</a></li>
        <li><a href="data_bank.php"    class="sb-sub-item <?= $current_page=='data_bank.php'?'active':'' ?>">Data Bank</a></li>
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
        <i class="bi bi-file-earmark-text"></i> Laporan <i class="bi bi-chevron-down chev"></i>
      </a>
      <ul class="sb-sub collapse <?= $isLaporan?'show':'' ?>" id="sub-laporan">
        <li><a href="rekapitulasi.php" class="sb-sub-item <?= $current_page=='rekapitulasi.php'?'active':'' ?>">Rekap SPP</a></li>
      </ul>
    </li>
  </ul>
</aside>

<!-- ══════════ MAIN ══════════ -->
<main id="main">

  <div class="pg-header">
    <h1>Notifikasi</h1>
    <nav><ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="dashboard.php"><i class="bi bi-house-door"></i> Home</a></li>
      <li class="breadcrumb-item">Master Data</li>
      <li class="breadcrumb-item active">Notifikasi</li>
    </ol></nav>
  </div>

  <!-- Stats — selalu 2 kolom berdampingan -->
  <div class="stats-row">
    <div class="stat-card">
      <div class="st-icon blue"><i class="bi bi-bell-fill"></i></div>
      <div><div class="st-val"><?= $totalTunggakan ?></div><div class="st-lbl">Total Tunggakan</div></div>
    </div>
    <div class="stat-card">
      <div class="st-icon green"><i class="bi bi-whatsapp"></i></div>
      <div><div class="st-val"><?= $jmlBisaWA ?></div><div class="st-lbl">Via WhatsApp</div></div>
    </div>
  </div>

  <!-- Data Card -->
  <div class="data-card">
    <div class="dc-header">
      <div>
        <p class="dc-title">Daftar Notifikasi Tunggakan</p>
        <p class="dc-sub" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
          <span class="period-pill"><i class="bi bi-calendar3"></i> <?= $bulanSekarang ?> <?= date('Y') ?></span>
          <?php if ($totalTunggakan > 0): ?>
            &mdash; <strong><?= $totalTunggakan ?></strong> siswa belum melunasi SPP
          <?php else: ?>
            &mdash; Semua pembayaran telah lunas
          <?php endif; ?>
        </p>
      </div>
      <a href="notifikasi.php" class="btn-refresh" title="Refresh"><i class="bi bi-arrow-clockwise"></i></a>
    </div>

    <?php if (empty($notif)): ?>
    <div class="empty-state">
      <div class="empty-ring"><i class="bi bi-check-circle-fill"></i></div>
      <div class="empty-title">Semua Pembayaran Lancar!</div>
      <p class="empty-sub">
        Seluruh siswa telah melunasi SPP bulan <strong><?= $bulanSekarang ?></strong>.<br>
        Tidak ada tunggakan yang perlu ditindaklanjuti saat ini.
      </p>
    </div>
    <?php else: ?>
    <div class="notif-list">
      <?php
        $delay = 0;
        foreach ($notif as $n):
          $isWa        = $n['type'] === 'wa';
          $iconClass   = $isWa ? 'green' : 'amber';
          $pillClass   = $isWa ? 'green' : 'amber';
          $accentColor = $isWa ? 'var(--success)' : '#d4920e';
          $delay      += 0.07;
      ?>
      <div class="notif-item" style="animation-delay:<?= $delay ?>s;">
        <div class="notif-accent" style="background:<?= $accentColor ?>;"></div>
        <div class="notif-icon <?= $iconClass ?>">
          <i class="bi <?= $n['icon'] ?>"></i>
        </div>
        <div class="notif-content">
          <div class="notif-top">
            <span class="notif-title"><?= $n['judul'] ?></span>
            <span class="count-pill <?= $pillClass ?>">
              <i class="bi bi-people-fill"></i> <?= $n['jumlah'] ?> Siswa
            </span>
          </div>
          <p class="notif-text"><?= $n['pesan'] ?></p>
          <?php if ($isWa): ?>
            <button class="btn-send-wa"
                    data-jumlah="<?= $n['jumlah'] ?>"
                    data-bulan="<?= $bulanSekarang ?>"
                    data-tahun="<?= $idTahun ?>">
              <i class="bi bi-send-fill"></i> Kirim Pengingat WhatsApp
            </button>
          <?php else: ?>
            <div class="manual-note">
              <i class="bi bi-info-circle"></i>
              Perlu ditindaklanjuti secara langsung oleh pihak sekolah.
            </div>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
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
  else document.body.classList.remove('sb-closed');
});

document.querySelectorAll('.btn-send-wa').forEach(btn => {
  btn.addEventListener('click', function () {
    const jumlah = this.dataset.jumlah;
    const bulan  = this.dataset.bulan;
    const tahun  = this.dataset.tahun;

    Swal.fire({
      icon: 'question',
      title: 'Konfirmasi Pengiriman',
      html: `
        <p style="font-size:.88rem;color:var(--text-muted,#7a84a0);">
          Sistem akan mengirim pengingat WhatsApp kepada
          <strong>${jumlah} siswa</strong> yang belum melunasi
          SPP bulan <strong>${bulan}</strong>.
        </p>
        <p style="font-size:.78rem;color:#aaa;margin-top:8px;">
          <i class="bi bi-info-circle me-1"></i>Pastikan koneksi internet stabil sebelum melanjutkan.
        </p>
      `,
      showCancelButton: true,
      confirmButtonText: '<i class="bi bi-send-fill me-1"></i> Kirim Sekarang',
      cancelButtonText: 'Batal',
      confirmButtonColor: '#1a2e4a',
      cancelButtonColor: '#6b7280',
      reverseButtons: true
    }).then(result => {
      if (result.isConfirmed) {
        Swal.fire({
          title: 'Memproses Pengiriman…',
          html: '<span style="font-size:.88rem;color:#7a84a0;">Mohon tunggu, sistem sedang mengirimkan pesan.</span>',
          allowOutsideClick: false,
          allowEscapeKey: false,
          showConfirmButton: false,
          didOpen: () => Swal.showLoading()
        });
        window.location.href = `proses_kirim_wa.php?bulan=${bulan}&id_tahun=${tahun}`;
      } else {
        Swal.fire({
          icon: 'info', title: 'Dibatalkan',
          text: 'Pengiriman pesan WhatsApp dibatalkan.',
          timer: 1200, timerProgressBar: true, showConfirmButton: false
        });
      }
    });
  });
});
</script>
</body>
</html>