<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'kepsek') {
  header("Location: ../auth/login.php");
  exit;
}

include "../config/koneksi.php";

/* ===== PROFIL PEGAWAI ===== */
$nama_user    = 'Kepala Sekolah';
$jabatan_user = 'Kepala Sekolah';
$foto_profil  = "../assets/img/profile-img.jpg";
$id_user      = $_SESSION['id_user'] ?? null;

if ($id_user) {
  $pgw = mysqli_query($koneksi, "SELECT nama_lengkap, jabatan, foto FROM pegawai WHERE id_user='$id_user'");
  if ($pgw && mysqli_num_rows($pgw) > 0) {
    $d = mysqli_fetch_assoc($pgw);
    $nama_user    = $d['nama_lengkap'];
    $jabatan_user = $d['jabatan'];
    if (!empty($d['foto']) && file_exists("../assets/img/profile/" . $d['foto']))
      $foto_profil = "../assets/img/profile/" . $d['foto'];
  }
}

/* ===== PERIODE ===== */
$bulanAngka = date('n');
$tahun      = date('Y');
$bulanIndo  = [
  1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',
  5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',
  9=>'September',10=>'Oktober',11=>'November',12=>'Desember'
];
$namaBulan = $bulanIndo[$bulanAngka];

if ($bulanAngka >= 7) { $tahunAjaranMulai = $tahun; $tahunAjaranAkhir = $tahun + 1; }
else                  { $tahunAjaranMulai = $tahun - 1; $tahunAjaranAkhir = $tahun; }
$tahunAjaran = $tahunAjaranMulai . '/' . $tahunAjaranAkhir;

/* ===== GRAFIK BULANAN ===== */
$grafikBulanan = mysqli_query($koneksi, "
  SELECT DAY(tanggal) AS hari, SUM(jumlah_bayar) AS total, COUNT(*) AS jumlah_transaksi
  FROM pembayaran WHERE status='LUNAS'
  AND MONTH(tanggal)='$bulanAngka' AND YEAR(tanggal)='$tahun'
  GROUP BY DAY(tanggal) ORDER BY DAY(tanggal)
");
$jumlahHari         = cal_days_in_month(CAL_GREGORIAN, $bulanAngka, $tahun);
$data_per_hari      = array_fill(1, $jumlahHari, 0);
$transaksi_per_hari = array_fill(1, $jumlahHari, 0);
while ($gb = mysqli_fetch_assoc($grafikBulanan)) {
  $data_per_hari[$gb['hari']]      = (int)$gb['total'];
  $transaksi_per_hari[$gb['hari']] = (int)$gb['jumlah_transaksi'];
}
$chart_data_bulanan  = array_values($data_per_hari);
$chart_label_bulanan = range(1, $jumlahHari);

/* ===== GRAFIK TAHUNAN ===== */
$grafikTahunan = mysqli_query($koneksi, "
  SELECT MONTH(tanggal) AS bulan, YEAR(tanggal) AS tahun_data,
         SUM(jumlah_bayar) AS total, COUNT(*) AS jumlah_transaksi
  FROM pembayaran WHERE status='LUNAS'
  AND ((YEAR(tanggal)='$tahunAjaranMulai' AND MONTH(tanggal)>=7)
    OR (YEAR(tanggal)='$tahunAjaranAkhir' AND MONTH(tanggal)<=6))
  GROUP BY YEAR(tanggal), MONTH(tanggal) ORDER BY YEAR(tanggal), MONTH(tanggal)
");
$bulan_tahun_ajaran = ['Jul','Agu','Sep','Okt','Nov','Des','Jan','Feb','Mar','Apr','Mei','Jun'];
$data_tahun_ajaran  = array_fill(0, 12, 0);
while ($gt = mysqli_fetch_assoc($grafikTahunan)) {
  $bd = (int)$gt['bulan']; $td = (int)$gt['tahun_data'];
  if ($bd >= 7 && $td == $tahunAjaranMulai)      $index = $bd - 7;
  elseif ($bd <= 6 && $td == $tahunAjaranAkhir)  $index = $bd + 5;
  else continue;
  $data_tahun_ajaran[$index] = (int)$gt['total'];
}
$chart_data_tahunan  = $data_tahun_ajaran;
$chart_label_tahunan = $bulan_tahun_ajaran;

/* ===== REKAP ===== */
$rekap = mysqli_fetch_assoc(mysqli_query($koneksi,
  "SELECT COUNT(*) AS total_transaksi, SUM(jumlah_bayar) AS total_pemasukan FROM pembayaran WHERE status='LUNAS'"));
$totalTransaksi = $rekap['total_transaksi'] ?? 0;
$totalPemasukan = $rekap['total_pemasukan'] ?? 0;

$rekapBulan = mysqli_fetch_assoc(mysqli_query($koneksi,
  "SELECT COUNT(*) AS transaksi_bulan, SUM(jumlah_bayar) AS total_bulan FROM pembayaran
   WHERE status='LUNAS' AND MONTH(tanggal)='$bulanAngka' AND YEAR(tanggal)='$tahun'"));
$transaksiBulanIni = $rekapBulan['transaksi_bulan'] ?? 0;
$totalBulanIni     = $rekapBulan['total_bulan'] ?? 0;

$rekapTA = mysqli_fetch_assoc(mysqli_query($koneksi,
  "SELECT SUM(jumlah_bayar) AS total_ta FROM pembayaran WHERE status='LUNAS'
   AND ((YEAR(tanggal)='$tahunAjaranMulai' AND MONTH(tanggal)>=7)
     OR (YEAR(tanggal)='$tahunAjaranAkhir' AND MONTH(tanggal)<=6))"));
$totalTahunAjaran = $rekapTA['total_ta'] ?? 0;

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard - Kepala Sekolah | SPP MA Ma'arif</title>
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
      --sidebar-w:258px; --header-h:62px;
    }
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--surface); color: var(--text-main); }

    /* ──────────── HEADER ──────────── */
    #header {
      background: var(--primary) !important;
      border-bottom: 1px solid rgba(201,168,76,.2);
      box-shadow: 0 2px 18px rgba(10,20,40,.4);
      height: var(--header-h); padding: 0 16px;
      position: fixed; top:0; left:0; right:0; z-index:1000;
      display:flex; align-items:center; justify-content:space-between; gap:8px;
    }
    .hd-left { display:flex; align-items:center; gap:8px; min-width:0; flex-shrink:0; }
    .hd-toggle { color:rgba(255,255,255,.65); font-size:1.4rem; cursor:pointer; transition:color .2s; flex-shrink:0; padding:4px; }
    .hd-toggle:hover { color:var(--accent); }
    .hd-right { display:flex; align-items:center; gap:6px; flex-shrink:0; }

    .hd-notif {
      position:relative; width:36px; height:36px;
      display:flex; align-items:center; justify-content:center;
      color:rgba(255,255,255,.7); font-size:1.2rem; text-decoration:none;
      flex-shrink:0; border-radius:8px; background:none; border:none; transition:all .2s;
    }
    .hd-notif:hover { color:var(--accent); background:rgba(255,255,255,.06); }

    .hd-profile {
      display:flex; align-items:center; gap:8px;
      padding:4px 8px 4px 4px; border-radius:10px;
      background:none; border:none;
      cursor:pointer; text-decoration:none; transition:all .2s; flex-shrink:0;
    }
    .hd-profile:hover { background:rgba(255,255,255,.07); }
    .hd-profile img { width:30px; height:30px; border-radius:8px; object-fit:cover; border:1.5px solid var(--accent); flex-shrink:0; }
    .hd-pinfo { display:flex; flex-direction:column; min-width:0; }
    .hd-pname { font-size:.79rem; font-weight:600; color:#fff; line-height:1.3; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; max-width:110px; }
    .hd-prole { font-size:.68rem; color:rgba(255,255,255,.5); display:block; }
    .hd-profile .bi-chevron-down { color:rgba(255,255,255,.4); font-size:.72rem; }

    .dd-profile-menu {
      min-width:210px; border:1px solid var(--border); border-radius:13px;
      box-shadow:0 10px 36px rgba(26,46,74,.16); padding:8px; margin-top:8px !important;
    }
    .dd-profile-menu .dd-head { padding:10px 11px 13px; border-bottom:1px solid var(--border); margin-bottom:5px; }
    .dd-profile-menu .dd-head h6 { font-size:.87rem; font-weight:700; color:var(--primary); margin-bottom:2px; }
    .dd-profile-menu .dd-head span { font-size:.74rem; color:var(--text-muted); }
    .dd-profile-menu .dropdown-item { border-radius:8px; padding:8px 11px; font-size:.82rem; font-weight:500; color:var(--text-main); display:flex; align-items:center; gap:9px; transition:all .15s; }
    .dd-profile-menu .dropdown-item:hover { background:var(--surface); }
    .dd-profile-menu .dropdown-item.dd-danger { color:var(--danger); }
    .dd-profile-menu .dropdown-item.dd-danger:hover { background:#fff0f3; }

    /* ──────────── SIDEBAR ──────────── */
    #sidebar {
      width:var(--sidebar-w); position:fixed; top:var(--header-h); left:0; bottom:0;
      background:var(--card-bg); border-right:1px solid var(--border);
      overflow-y:auto; padding:18px 11px; transition:transform .3s ease; z-index:900;
    }
    #sidebar::-webkit-scrollbar { width:3px; }
    #sidebar::-webkit-scrollbar-thumb { background:var(--border); border-radius:4px; }

    .sb-logo { display:flex; flex-direction:column; align-items:center; justify-content:center; text-align:center; text-decoration:none; padding:20px 11px 14px; width:100%; }
    .sb-logo img { width:80px; height:auto; margin-bottom:10px; }
    .sb-logo-text span { display:block; font-family:'Playfair Display',serif; font-size:.95rem; font-weight:700; color:var(--primary); white-space:nowrap; line-height:1.3; }
    .sb-logo-text em { color:var(--accent); font-style:normal; }
    .sb-logo-text small { font-size:.67rem; color:var(--text-muted); font-weight:500; display:block; margin-top:1px; }

    .sb-label { font-size:.67rem; font-weight:700; letter-spacing:1.3px; text-transform:uppercase; color:var(--text-muted); padding:13px 10px 5px; }
    .sb-nav { list-style:none; }
    .sb-link { display:flex; align-items:center; gap:9px; padding:9px 11px; border-radius:10px; font-size:.83rem; font-weight:500; color:var(--text-muted); text-decoration:none; transition:all .2s; margin-bottom:2px; cursor:pointer; }
    .sb-link i { font-size:1.05rem; min-width:19px; }
    .sb-link:hover { background:var(--surface); color:var(--primary); }
    .sb-link.active { background:linear-gradient(135deg,var(--primary),var(--primary-light)); color:#fff !important; box-shadow:0 4px 14px rgba(26,46,74,.22); }

    /* ──────────── OVERLAY ──────────── */
    .sb-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,.5); z-index:850; backdrop-filter:blur(2px); }
    body.sb-open .sb-overlay { display:block; }

    /* ──────────── MAIN ──────────── */
    #main { margin-left:var(--sidebar-w); padding:calc(var(--header-h) + 24px) 26px 28px; min-height:100vh; transition:margin-left .3s ease; }
    #footer { margin-left:var(--sidebar-w); padding:14px 26px; border-top:1px solid var(--border); text-align:center; font-size:.77rem; color:var(--text-muted); background:var(--card-bg); transition:margin-left .3s ease; }
    #footer strong { color:var(--primary); }

    /* Sidebar closed on desktop */
    body.sb-closed #sidebar { transform:translateX(-100%); }
    body.sb-closed #main, body.sb-closed #footer { margin-left:0; }

    /* ──────────── PAGE HEADER ──────────── */
    .pg-header { margin-bottom:24px; }
    .pg-header .greet-time { font-size:.75rem; font-weight:600; color:var(--accent); text-transform:uppercase; letter-spacing:1px; margin-bottom:4px; }
    .pg-header h1 { font-family:'Playfair Display',serif; font-size:1.65rem; font-weight:700; color:var(--primary); margin-bottom:4px; }
    .pg-header .greet-sub { font-size:.82rem; color:var(--text-muted); }
    .breadcrumb { background:none; padding:0; margin:6px 0 0; }
    .breadcrumb-item, .breadcrumb-item a { font-size:.78rem; color:var(--text-muted); text-decoration:none; }
    .breadcrumb-item a:hover { color:var(--accent); }
    .breadcrumb-item.active { color:var(--accent); font-weight:600; }
    .breadcrumb-item+.breadcrumb-item::before { color:var(--border); }

    /* ──────────── STAT CARDS ──────────── */
    .stats-row { display:grid; grid-template-columns:repeat(3,1fr); gap:16px; margin-bottom:22px; }
    /* Mobile: 1 row — 3 cards side by side, or wrap to 2+1 */
    @media (max-width: 600px) {
      .stats-row { grid-template-columns: repeat(2, 1fr); gap: 10px; }
      .stats-row .stat-card:last-child { grid-column: 1 / -1; } /* full width for 3rd card */
    }
    .stat-card { background:var(--card-bg); border:1px solid var(--border); border-radius:14px; padding:18px 20px; display:flex; align-items:center; gap:14px; box-shadow:0 2px 10px rgba(26,46,74,.05); transition:all .2s; animation:fadeUp .4s ease both; }
    .stat-card:hover { transform:translateY(-2px); box-shadow:0 8px 24px rgba(26,46,74,.11); }
    .stat-card:nth-child(2) { animation-delay:.07s; }
    .stat-card:nth-child(3) { animation-delay:.14s; }
    .st-icon { width:46px; height:46px; border-radius:12px; display:flex; align-items:center; justify-content:center; font-size:1.2rem; flex-shrink:0; }
    .st-icon.blue   { background:#eef2ff; color:#4361ee; }
    .st-icon.green  { background:#edfaf4; color:var(--success); }
    .st-icon.purple { background:#f3eeff; color:#7c3aed; }
    .st-val  { font-size:1.35rem; font-weight:700; color:var(--primary); line-height:1; margin-bottom:3px; }
    .st-name { font-size:.69rem; font-weight:700; letter-spacing:.5px; text-transform:uppercase; color:var(--text-muted); margin-bottom:2px; }
    .st-sub  { font-size:.69rem; color:var(--text-muted); }

    /* ──────────── CHART CARDS ──────────── */
    .chart-grid { display:grid; grid-template-columns:1fr 1fr; gap:18px; margin-bottom:18px; }
    .chart-card { background:var(--card-bg); border:1px solid var(--border); border-radius:14px; padding:20px 22px; box-shadow:0 2px 10px rgba(26,46,74,.05); animation:fadeUp .4s .1s ease both; }
    .chart-card-title { font-family:'Playfair Display',serif; font-size:1rem; font-weight:700; color:var(--primary); margin-bottom:2px; }
    .chart-card-sub { font-size:.74rem; color:var(--text-muted); margin-bottom:14px; }

    /* ──────────── SUMMARY CARD ──────────── */
    .summary-card { background:var(--card-bg); border:1px solid var(--border); border-radius:14px; padding:20px 22px; box-shadow:0 2px 10px rgba(26,46,74,.05); animation:fadeUp .4s .15s ease both; margin-bottom:22px; }
    .summary-card-title { font-family:'Playfair Display',serif; font-size:1rem; font-weight:700; color:var(--primary); margin-bottom:16px; padding-bottom:12px; border-bottom:1px solid var(--border); }
    .summary-item { display:flex; align-items:center; gap:14px; padding:12px 0; border-bottom:1px solid var(--border); }
    .summary-item:last-child { border-bottom:none; padding-bottom:0; }
    .summary-icon { width:42px; height:42px; border-radius:11px; display:flex; align-items:center; justify-content:center; font-size:1.15rem; flex-shrink:0; }
    .summary-icon.blue   { background:#eef2ff; color:#4361ee; }
    .summary-icon.green  { background:#edfaf4; color:var(--success); }
    .summary-icon.teal   { background:#e0f7fa; color:#00897b; }
    .summary-label  { font-size:.78rem; color:var(--text-muted); font-weight:500; margin-bottom:2px; }
    .summary-amount { font-size:1.05rem; font-weight:700; color:var(--primary); line-height:1.2; }
    .summary-sub    { font-size:.71rem; color:var(--text-muted); margin-top:2px; }

    /* ──────────── FOOTER ──────────── */
    @keyframes fadeUp { from { opacity:0; transform:translateY(14px); } to { opacity:1; transform:translateY(0); } }

    /* ══════════════════════════════════
       MOBILE RESPONSIVE
    ══════════════════════════════════ */
    @media (max-width: 991px) {
      .chart-grid { grid-template-columns: 1fr; }
    }

    @media (max-width: 768px) {
      :root { --header-h: 58px; --sidebar-w: 258px; }

      /* Header */
      .hd-pinfo { display: none !important; }
      .hd-profile .bi-chevron-down { display: none; }
      .hd-profile { padding: 4px; gap: 0; }

      /* Sidebar: hidden by default on mobile, slides in */
      #sidebar {
        transform: translateX(-100%);
        z-index: 960;
        top: 0;
        padding-top: calc(var(--header-h) + 10px);
        box-shadow: 4px 0 24px rgba(0,0,0,.18);
      }
      body.sb-open #sidebar { transform: translateX(0); }

      /* Main: full width on mobile */
      #main, #footer {
        margin-left: 0 !important;
        padding-left: 14px;
        padding-right: 14px;
      }

      /* Stats: 2 columns on mobile (3rd card spans full width via rule above) */

      /* Charts: single column */
      .chart-grid { grid-template-columns: 1fr; gap: 12px; }

      /* Page header */
      .pg-header h1 { font-size: 1.3rem; }

      /* Summary items: stack on very small screens */
      .summary-item { flex-wrap: wrap; gap: 10px; }
      .summary-amount { font-size: .95rem; }

      /* Stat card compact */
      .stat-card { padding: 12px 14px; gap: 10px; }
      .st-icon { width: 38px; height: 38px; font-size: .95rem; border-radius: 10px; }
      .st-val { font-size: 1rem; }
      .st-name { font-size: .62rem; }
      .st-sub  { font-size: .62rem; }
    }

    @media (max-width: 480px) {
      .pg-header h1 { font-size: 1.15rem; }
      .chart-card { padding: 14px 14px; }
      .summary-card { padding: 14px 16px; }
      .stat-card { gap: 10px; }
      .st-icon { width: 40px; height: 40px; font-size: 1rem; }
    }
  </style>
</head>
<body>

<!-- ╔══════ HEADER ══════╗ -->
<header id="header">
  <div class="hd-left">
    <i class="bi bi-list hd-toggle" id="toggleSidebar"></i>
  </div>
  <div class="hd-right">
    <a href="pages-error-404.php" class="hd-notif" title="Notifikasi">
      <i class="bi bi-bell"></i>
    </a>
    <div class="dropdown">
      <a class="hd-profile" href="#" data-bs-toggle="dropdown" aria-expanded="false">
        <img src="<?= $foto_profil ?>" alt="">
        <div class="hd-pinfo">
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

<!-- Overlay mobile -->
<div class="sb-overlay" id="sbOverlay"></div>

<!-- ╔══════ SIDEBAR ══════╗ -->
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
    <li>
      <a href="dashboard.php" class="sb-link <?= $current_page=='dashboard.php'?'active':'' ?>">
        <i class="bi bi-grid-1x2"></i> Dashboard
      </a>
    </li>
    <li>
      <a href="laporan.php" class="sb-link <?= $current_page=='laporan.php'?'active':'' ?>">
        <i class="bi bi-file-earmark-bar-graph"></i> Laporan SPP
      </a>
    </li>
  </ul>
</aside>

<!-- ╔══════ MAIN ══════╗ -->
<main id="main">

  <div class="pg-header">
    <div class="greet-time" id="greetTime"></div>
    <h1>Dashboard</h1>
    <p class="greet-sub">Selamat datang, <strong><?= htmlspecialchars($nama_user) ?></strong>. Berikut ringkasan pemasukan SPP.</p>
    <nav><ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="dashboard.php"><i class="bi bi-house-door"></i> Home</a></li>
      <li class="breadcrumb-item active">Dashboard</li>
    </ol></nav>
  </div>

  <!-- Stat Cards -->
  <div class="stats-row">

    <div class="stat-card">
      <div class="st-icon blue"><i class="bi bi-receipt"></i></div>
      <div>
        <div class="st-name">Transaksi Bulan Ini</div>
        <div class="st-val"><?= number_format($transaksiBulanIni) ?></div>
        <div class="st-sub"><?= $namaBulan ?> <?= $tahun ?></div>
      </div>
    </div>

    <div class="stat-card">
      <div class="st-icon green"><i class="bi bi-cash-stack"></i></div>
      <div>
        <div class="st-name">Pemasukan Bulan Ini</div>
        <div class="st-val" style="font-size:1.1rem;">Rp <?= number_format($totalBulanIni, 0, ',', '.') ?></div>
        <div class="st-sub"><?= $namaBulan ?> <?= $tahun ?></div>
      </div>
    </div>

    <div class="stat-card">
      <div class="st-icon purple"><i class="bi bi-currency-dollar"></i></div>
      <div>
        <div class="st-name">Pemasukan TA <?= $tahunAjaran ?></div>
        <div class="st-val" style="font-size:1.1rem;">Rp <?= number_format($totalTahunAjaran, 0, ',', '.') ?></div>
        <div class="st-sub">Juli – Juni</div>
      </div>
    </div>

  </div>

  <!-- Charts -->
  <div class="chart-grid">

    <div class="chart-card">
      <div class="chart-card-title">Pemasukan Harian</div>
      <div class="chart-card-sub"><i class="bi bi-info-circle"></i> Per hari — <?= $namaBulan ?> <?= $tahun ?></div>
      <div id="chartBulanan" style="min-height:280px;"></div>
    </div>

    <div class="chart-card">
      <div class="chart-card-title">Pemasukan per Bulan</div>
      <div class="chart-card-sub"><i class="bi bi-info-circle"></i> Tahun Ajaran <?= $tahunAjaran ?> (Jul–Jun)</div>
      <div id="chartTahunan" style="min-height:280px;"></div>
    </div>

  </div>

  <!-- Summary -->
  <div class="summary-card">
    <div class="summary-card-title">Ringkasan Pemasukan</div>
    <div class="row g-0">

      <div class="col-12 col-md-4">
        <div class="summary-item">
          <div class="summary-icon blue"><i class="bi bi-calendar-month"></i></div>
          <div>
            <div class="summary-label">Bulan Ini (<?= $namaBulan ?>)</div>
            <div class="summary-amount">Rp <?= number_format($totalBulanIni, 0, ',', '.') ?></div>
            <div class="summary-sub"><?= $transaksiBulanIni ?> transaksi</div>
          </div>
        </div>
      </div>

      <div class="col-12 col-md-4">
        <div class="summary-item">
          <div class="summary-icon green"><i class="bi bi-calendar-range"></i></div>
          <div>
            <div class="summary-label">Tahun Ajaran <?= $tahunAjaran ?></div>
            <div class="summary-amount">Rp <?= number_format($totalTahunAjaran, 0, ',', '.') ?></div>
            <div class="summary-sub">Juli – Juni</div>
          </div>
        </div>
      </div>

      <div class="col-12 col-md-4">
        <div class="summary-item">
          <div class="summary-icon teal"><i class="bi bi-graph-up-arrow"></i></div>
          <div>
            <div class="summary-label">Total Keseluruhan</div>
            <div class="summary-amount">Rp <?= number_format($totalPemasukan, 0, ',', '.') ?></div>
            <div class="summary-sub"><?= number_format($totalTransaksi) ?> transaksi</div>
          </div>
        </div>
      </div>

    </div>
  </div>

</main>

<footer id="footer">
  &copy; <?= date('Y') ?> &nbsp;&mdash;&nbsp; <strong>MA Ma'arif Cilageni Kadungora</strong>. All Rights Reserved.
</footer>

<script src="../assets/vendor/apexcharts/apexcharts.min.js"></script>
<script src="../assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/main.js"></script>
<script>
  /* ── SIDEBAR TOGGLE ── */
  const sidebar   = document.getElementById('sidebar');
  const overlay   = document.getElementById('sbOverlay');
  const toggleBtn = document.getElementById('toggleSidebar');

  function isMobile() { return window.innerWidth <= 768; }

  toggleBtn.addEventListener('click', () => {
    if (isMobile()) {
      // Mobile: slide in/out over content
      document.body.classList.toggle('sb-open');
      document.body.classList.remove('sb-closed');
    } else {
      // Desktop: push/collapse layout
      document.body.classList.toggle('sb-closed');
      document.body.classList.remove('sb-open');
    }
  });

  overlay.addEventListener('click', () => {
    document.body.classList.remove('sb-open');
  });

  // Close sidebar when nav link clicked on mobile
  sidebar.querySelectorAll('a[href]').forEach(link => {
    link.addEventListener('click', () => {
      if (isMobile()) document.body.classList.remove('sb-open');
    });
  });

  // Recheck on resize
  window.addEventListener('resize', () => {
    if (!isMobile()) {
      document.body.classList.remove('sb-open');
      overlay.style.display = '';
    }
  });

  /* ── GREETING ── */
  const hour  = new Date().getHours();
  const greet = hour < 11 ? '🌤 Selamat Pagi'
              : hour < 15 ? '☀️ Selamat Siang'
              : hour < 18 ? '🌤 Selamat Sore'
              : '🌙 Selamat Malam';
  document.getElementById('greetTime').textContent = greet;

  /* ── CHARTS ── */
  document.addEventListener("DOMContentLoaded", () => {
    // Chart Bulanan
    new ApexCharts(document.querySelector("#chartBulanan"), {
      series: [{ name: 'Pemasukan', data: <?= json_encode($chart_data_bulanan) ?> }],
      chart: {
        height: 280, type: 'bar', toolbar: { show: false },
        fontFamily: 'Plus Jakarta Sans, sans-serif',
        animations: { enabled: true, easing: 'easeinout', speed: 600 }
      },
      plotOptions: { bar: { borderRadius: 5, columnWidth: '60%' } },
      dataLabels: { enabled: false },
      colors: ['#2dbd6e'],
      xaxis: {
        categories: <?= json_encode($chart_label_bulanan) ?>,
        labels: { style: { fontSize: '10px' }, rotate: -45, rotateAlways: true },
        title: { text: 'Tanggal', style: { fontSize: '11px', fontWeight: 600 } }
      },
      yaxis: {
        labels: {
          formatter: v => v >= 1e6 ? 'Rp '+(v/1e6).toFixed(1)+'jt'
                       : v >= 1000 ? 'Rp '+(v/1000).toFixed(0)+'k'
                       : 'Rp '+v
        }
      },
      tooltip: {
        y: { formatter: v => 'Rp ' + v.toLocaleString('id-ID') },
        x: { formatter: v => 'Tanggal ' + v + ' <?= $namaBulan ?>' }
      },
      grid: { borderColor: '#f1f1f1' },
      responsive: [{ breakpoint: 480, options: { chart: { height: 220 } } }]
    }).render();

    // Chart Tahunan
    new ApexCharts(document.querySelector("#chartTahunan"), {
      series: [{ name: 'Pemasukan', data: <?= json_encode($chart_data_tahunan) ?> }],
      chart: {
        height: 280, type: 'area', toolbar: { show: false }, zoom: { enabled: false },
        fontFamily: 'Plus Jakarta Sans, sans-serif',
        animations: { enabled: true, easing: 'easeinout', speed: 600 }
      },
      markers: { size: 5, colors: ['#4154f1'], strokeColors: '#fff', strokeWidth: 2, hover: { size: 7 } },
      colors: ['#4154f1'],
      fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.4, opacityTo: 0.1, stops: [0,90,100] } },
      dataLabels: { enabled: false },
      stroke: { curve: 'smooth', width: 3 },
      xaxis: {
        categories: <?= json_encode($chart_label_tahunan) ?>,
        labels: { style: { fontSize: '11px', fontWeight: 600 } },
        title: { text: 'Bulan (Tahun Ajaran)', style: { fontSize: '11px', fontWeight: 600 } }
      },
      yaxis: {
        labels: {
          formatter: v => v >= 1e6 ? 'Rp '+(v/1e6).toFixed(1)+'jt'
                       : v >= 1000 ? 'Rp '+(v/1000).toFixed(0)+'k'
                       : 'Rp '+v
        }
      },
      tooltip: { y: { formatter: v => 'Rp ' + v.toLocaleString('id-ID') } },
      grid: { borderColor: '#f1f1f1' },
      responsive: [{ breakpoint: 480, options: { chart: { height: 220 } } }]
    }).render();
  });
</script>
</body>
</html>