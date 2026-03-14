<?php
/**
 * Halaman Detail Laporan Pembayaran SPP Per Kelas
 * Role: Kepala Sekolah
 */

session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'kepsek') {
    header("Location: ../auth/login.php");
    exit;
}

require_once "../config/koneksi.php";

// ── PROFIL ──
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

// ── TAHUN AJARAN ──
$list_tahun_ajaran = mysqli_query($koneksi, "SELECT * FROM tahun_ajaran ORDER BY tahun_ajaran DESC");

function getTahunAjaranDefault($koneksi) {
    $r = mysqli_query($koneksi, "SELECT * FROM tahun_ajaran WHERE status='aktif' LIMIT 1");
    $t = mysqli_fetch_assoc($r);
    if (!$t) { $r = mysqli_query($koneksi, "SELECT * FROM tahun_ajaran ORDER BY tahun_ajaran DESC LIMIT 1"); $t = mysqli_fetch_assoc($r); }
    return $t;
}
function getNamaTahunAjaran($koneksi, $id_tahun) {
    if (!$id_tahun) return '';
    $stmt = mysqli_prepare($koneksi, "SELECT tahun_ajaran FROM tahun_ajaran WHERE id_tahun = ?");
    mysqli_stmt_bind_param($stmt, "s", $id_tahun);
    mysqli_stmt_execute($stmt);
    $r = mysqli_stmt_get_result($stmt);
    $d = mysqli_fetch_assoc($r);
    mysqli_stmt_close($stmt);
    return $d['tahun_ajaran'] ?? '';
}

$tahun_ajaran_default = getTahunAjaranDefault($koneksi);

// ── FILTER INPUT ──
$kelasDetail  = trim($_GET['kelas'] ?? '');
$id_tahun     = trim($_GET['id_tahun'] ?? ($tahun_ajaran_default['id_tahun'] ?? ''));

if (empty($kelasDetail)) { header("Location: laporan.php"); exit; }

$bulan_input  = isset($_GET['bulan']) ? $_GET['bulan'] : '';
$bulan_filter = $bulan_input !== '' ? (int)$bulan_input : '';

$nama_bulan = [
    '01'=>'Januari','02'=>'Februari','03'=>'Maret','04'=>'April',
    '05'=>'Mei','06'=>'Juni','07'=>'Juli','08'=>'Agustus',
    '09'=>'September','10'=>'Oktober','11'=>'November','12'=>'Desember'
];
$bulan_display = $bulan_filter !== '' ? str_pad($bulan_filter, 2, '0', STR_PAD_LEFT) : '';

// ── WHERE CLAUSE ──
$where = "WHERE p.status = 'LUNAS'";
if (!empty($id_tahun)) {
    $id_tahun_safe = mysqli_real_escape_string($koneksi, $id_tahun);
    $where .= " AND p.id_tahun = '$id_tahun_safe'";
}
if ($bulan_filter !== '') {
    $bulan_nama = $nama_bulan[$bulan_display] ?? '';
    if ($bulan_nama) {
        $bulan_safe = mysqli_real_escape_string($koneksi, $bulan_nama);
        $where .= " AND p.bulan = '$bulan_safe'";
    }
}
$kelas_safe = mysqli_real_escape_string($koneksi, $kelasDetail);
if ($kelasDetail == 'X')
    $where .= " AND (s.kelas='X' OR (s.kelas LIKE 'X %' OR s.kelas LIKE 'X.%' OR s.kelas LIKE 'X-%') AND s.kelas NOT LIKE 'XI%' AND s.kelas NOT LIKE 'XII%')";
elseif ($kelasDetail == 'XI')
    $where .= " AND (s.kelas='XI' OR (s.kelas LIKE 'XI %' OR s.kelas LIKE 'XI.%' OR s.kelas LIKE 'XI-%') AND s.kelas NOT LIKE 'XII%')";
elseif ($kelasDetail == 'XII')
    $where .= " AND (s.kelas='XII' OR s.kelas LIKE 'XII %' OR s.kelas LIKE 'XII.%' OR s.kelas LIKE 'XII-%')";
else
    $where .= " AND (s.kelas='$kelas_safe' OR s.kelas LIKE '$kelas_safe %' OR s.kelas LIKE '$kelas_safe.%' OR s.kelas LIKE '$kelas_safe-%')";

// ── QUERY ──
$data = mysqli_query($koneksi, "SELECT p.jumlah_bayar FROM pembayaran p JOIN siswa s ON p.id_siswa=s.id_siswa $where ORDER BY p.tanggal DESC");
if (!$data) die("Error Query: " . mysqli_error($koneksi));

$result_total    = mysqli_query($koneksi, "SELECT SUM(p.jumlah_bayar) as total, COUNT(*) as jumlah FROM pembayaran p JOIN siswa s ON p.id_siswa=s.id_siswa $where");
$totals          = mysqli_fetch_assoc($result_total);
$totalBayar      = $totals['total'] ?? 0;
$jumlahTransaksi = $totals['jumlah'] ?? 0;

$tahun_ajaran_terpilih = getNamaTahunAjaran($koneksi, $id_tahun);
$title_periode = ($bulan_display !== '' ? ($nama_bulan[$bulan_display] ?? '').' ' : 'Semua Bulan ') . $tahun_ajaran_terpilih;

$current_page = basename($_SERVER['PHP_SELF']);

// ── PAGINATION ──
$per_page    = 15;
$total_rows  = mysqli_num_rows($data);
$total_pages = max(1, ceil($total_rows / $per_page));
$pg          = max(1, min((int)($_GET['page'] ?? 1), $total_pages));
$offset      = ($pg - 1) * $per_page;
if ($total_rows > 0) mysqli_data_seek($data, $offset);

// Build base URL for pagination (preserve all GET params except page)
$base_params = $_GET;
unset($base_params['page']);
$base_url = '?' . http_build_query($base_params) . '&page=';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Detail Laporan Kelas <?= htmlspecialchars($kelasDetail) ?> | Kepala Sekolah</title>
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
    *, *::before, *::after { box-sizing:border-box; margin:0; padding:0; }
    body { font-family:'Plus Jakarta Sans',sans-serif; background:var(--surface); color:var(--text-main); }

    /* ── HEADER ── */
    #header {
      background:var(--primary) !important; border-bottom:1px solid rgba(201,168,76,.2);
      box-shadow:0 2px 18px rgba(10,20,40,.4); height:var(--header-h); padding:0 16px;
      position:fixed; top:0; left:0; right:0; z-index:1000;
      display:flex; align-items:center; justify-content:space-between;
    }
    .hd-left { display:flex; align-items:center; gap:8px; flex-shrink:0; }
    .hd-toggle { color:rgba(255,255,255,.65); font-size:1.4rem; cursor:pointer; transition:color .2s; padding:4px; }
    .hd-toggle:hover { color:var(--accent); }
    .hd-right { display:flex; align-items:center; gap:6px; flex-shrink:0; }
    .hd-notif { position:relative; width:36px; height:36px; display:flex; align-items:center; justify-content:center; color:rgba(255,255,255,.7); font-size:1.2rem; text-decoration:none; border-radius:8px; transition:all .2s; }
    .hd-notif:hover { color:var(--accent); background:rgba(255,255,255,.06); }
    .hd-profile { display:flex; align-items:center; gap:8px; padding:4px 8px 4px 4px; border-radius:10px; background:none; border:none; cursor:pointer; text-decoration:none; transition:all .2s; flex-shrink:0; }
    .hd-profile:hover { background:rgba(255,255,255,.07); }
    .hd-profile img { width:30px; height:30px; border-radius:8px; object-fit:cover; border:1.5px solid var(--accent); }
    .hd-pinfo { display:flex; flex-direction:column; min-width:0; }
    .hd-pname { font-size:.79rem; font-weight:600; color:#fff; line-height:1.3; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; max-width:110px; }
    .hd-prole { font-size:.68rem; color:rgba(255,255,255,.5); }
    .hd-profile .bi-chevron-down { color:rgba(255,255,255,.4); font-size:.72rem; }
    .dd-profile-menu { min-width:210px; border:1px solid var(--border); border-radius:13px; box-shadow:0 10px 36px rgba(26,46,74,.16); padding:8px; margin-top:8px !important; }
    .dd-profile-menu .dd-head { padding:10px 11px 13px; border-bottom:1px solid var(--border); margin-bottom:5px; }
    .dd-profile-menu .dd-head h6 { font-size:.87rem; font-weight:700; color:var(--primary); margin-bottom:2px; }
    .dd-profile-menu .dd-head span { font-size:.74rem; color:var(--text-muted); }
    .dd-profile-menu .dropdown-item { border-radius:8px; padding:8px 11px; font-size:.82rem; font-weight:500; color:var(--text-main); display:flex; align-items:center; gap:9px; transition:all .15s; }
    .dd-profile-menu .dropdown-item:hover { background:var(--surface); }
    .dd-profile-menu .dropdown-item.dd-danger { color:var(--danger); }
    .dd-profile-menu .dropdown-item.dd-danger:hover { background:#fff0f3; }

    /* ── SIDEBAR ── */
    #sidebar { width:var(--sidebar-w); position:fixed; top:var(--header-h); left:0; bottom:0; background:var(--card-bg); border-right:1px solid var(--border); overflow-y:auto; padding:18px 11px; transition:transform .3s ease; z-index:900; }
    #sidebar::-webkit-scrollbar { width:3px; }
    #sidebar::-webkit-scrollbar-thumb { background:var(--border); border-radius:4px; }
    .sb-logo { display:flex; flex-direction:column; align-items:center; text-align:center; text-decoration:none; padding:20px 11px 14px; width:100%; }
    .sb-logo img { width:80px; height:auto; margin-bottom:10px; }
    .sb-logo-text span { display:block; font-family:'Playfair Display',serif; font-size:.95rem; font-weight:700; color:var(--primary); line-height:1.3; }
    .sb-logo-text em { color:var(--accent); font-style:normal; }
    .sb-logo-text small { font-size:.67rem; color:var(--text-muted); font-weight:500; display:block; margin-top:1px; }
    .sb-label { font-size:.67rem; font-weight:700; letter-spacing:1.3px; text-transform:uppercase; color:var(--text-muted); padding:13px 10px 5px; }
    .sb-nav { list-style:none; }
    .sb-link { display:flex; align-items:center; gap:9px; padding:9px 11px; border-radius:10px; font-size:.83rem; font-weight:500; color:var(--text-muted); text-decoration:none; transition:all .2s; margin-bottom:2px; }
    .sb-link i { font-size:1.05rem; min-width:19px; }
    .sb-link:hover { background:var(--surface); color:var(--primary); }
    .sb-link.active { background:linear-gradient(135deg,var(--primary),var(--primary-light)); color:#fff !important; box-shadow:0 4px 14px rgba(26,46,74,.22); }

    /* ── OVERLAY ── */
    .sb-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,.5); z-index:850; backdrop-filter:blur(2px); }
    body.sb-open .sb-overlay { display:block; }

    /* ── MAIN ── */
    #main { margin-left:var(--sidebar-w); padding:calc(var(--header-h)+22px) 26px 28px; min-height:100vh; transition:margin-left .3s ease; }
    #footer { margin-left:var(--sidebar-w); padding:14px 26px; border-top:1px solid var(--border); text-align:center; font-size:.77rem; color:var(--text-muted); background:var(--card-bg); transition:margin-left .3s ease; }
    #footer strong { color:var(--primary); }
    body.sb-closed #sidebar { transform:translateX(-100%); }
    body.sb-closed #main, body.sb-closed #footer { margin-left:0; }

    .pg-header { margin-bottom:22px; }
    .pg-header h1 { font-family:'Playfair Display',serif; font-size:1.45rem; font-weight:700; color:var(--primary); margin-bottom:4px; }
    .breadcrumb { background:none; padding:0; margin:0; }
    .breadcrumb-item, .breadcrumb-item a { font-size:.77rem; color:var(--text-muted); text-decoration:none; }
    .breadcrumb-item a:hover { color:var(--accent); }
    .breadcrumb-item.active { color:var(--accent); font-weight:600; }
    .breadcrumb-item+.breadcrumb-item::before { color:var(--border); }

    /* ── INFO BOX ── */
    .info-box {
      background:linear-gradient(135deg,var(--primary),var(--primary-light));
      color:#fff; padding:24px 28px; border-radius:14px; margin-bottom:20px;
      box-shadow:0 6px 20px rgba(26,46,74,.28);
    }
    .info-box h4 { font-family:'Playfair Display',serif; font-weight:700; margin-bottom:6px; font-size:1.2rem; }
    .info-box .period { font-size:.82rem; color:rgba(255,255,255,.7); display:flex; align-items:center; gap:6px; }
    .info-box .total-amount { font-size:1.9rem; font-weight:800; margin-bottom:3px; }
    .info-box .trx-info { font-size:.8rem; color:rgba(255,255,255,.7); }

    /* ── FILTER CARD ── */
    .filter-card { background:var(--card-bg); border:1px solid var(--border); border-radius:14px; box-shadow:0 2px 10px rgba(26,46,74,.05); padding:18px 22px; margin-bottom:20px; }
    .filter-title { display:flex; align-items:center; gap:8px; font-family:'Playfair Display',serif; font-size:.93rem; font-weight:700; color:var(--primary); margin-bottom:14px; padding-bottom:11px; border-bottom:1px solid var(--border); }
    .filter-title i { color:var(--accent); }
    .fld label { font-size:.77rem; font-weight:600; color:var(--text-muted); display:flex; align-items:center; gap:5px; margin-bottom:6px; }
    .fld .form-select { border:1.5px solid var(--border); border-radius:9px; padding:8px 12px; font-size:.83rem; font-family:'Plus Jakarta Sans',sans-serif; color:var(--text-main); background:var(--surface); height:38px; transition:all .2s; outline:none; }
    .fld .form-select:focus { border-color:var(--primary); background:#fff; box-shadow:0 0 0 3px rgba(26,46,74,.08); }
    .filter-actions { display:flex; gap:7px; }
    .btn-filt {
      display:inline-flex; align-items:center; justify-content:center;
      width:38px; height:38px; border-radius:9px; border:1.5px solid var(--border);
      background:var(--surface); color:var(--text-muted); text-decoration:none;
      font-size:1rem; cursor:pointer; transition:all .2s;
    }
    .btn-filt:hover { border-color:var(--primary); color:var(--primary); background:#fff; }
    .btn-filt.primary { background:linear-gradient(135deg,var(--primary),var(--primary-light)); border-color:transparent; color:#fff; }
    .btn-filt.primary:hover { transform:translateY(-1px); box-shadow:0 5px 14px rgba(26,46,74,.25); }
    .btn-filt.success { background:#edfaf4; border-color:var(--success); color:var(--success); }
    .btn-filt.success:hover { background:var(--success); color:#fff; }

    /* ── TABLE CARD ── */
    .table-card { background:var(--card-bg); border:1px solid var(--border); border-radius:14px; box-shadow:0 2px 10px rgba(26,46,74,.05); overflow:hidden; }
    /* Anchor target so pagination scroll lands at table top */
    #table-anchor { display:block; position:relative; top:calc(-1 * (var(--header-h) + 12px)); visibility:hidden; }

    .tc-header { padding:16px 22px 14px; border-bottom:1px solid var(--border); display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; }
    .tc-title { font-family:'Playfair Display',serif; font-size:1rem; font-weight:700; color:var(--primary); margin:0; }
    .tc-sub { font-size:.74rem; color:var(--text-muted); margin-top:2px; }
    .data-count { display:inline-flex; align-items:center; gap:5px; padding:4px 11px; background:#eef2ff; color:#3b52c4; border-radius:7px; font-size:.75rem; font-weight:700; }

    table.dt { width:100%; border-collapse:collapse; }
    table.dt thead tr { background:var(--surface); }
    table.dt thead th { padding:11px 18px; font-size:.72rem; font-weight:700; letter-spacing:.9px; text-transform:uppercase; color:var(--text-muted); border-bottom:1px solid var(--border); white-space:nowrap; }
    table.dt thead th.tr { text-align:right; }
    table.dt tbody tr { border-bottom:1px solid var(--border); transition:background .12s; }
    table.dt tbody tr:last-child { border-bottom:none; }
    table.dt tbody tr:hover { background:#f8f9fd; }
    table.dt tbody td { padding:13px 18px; font-size:.84rem; vertical-align:middle; color:var(--text-main); }
    table.dt tbody td.tr { text-align:right; }
    table.dt tfoot tr { background:var(--surface); }
    table.dt tfoot th { padding:13px 18px; font-size:.84rem; border-top:2px solid var(--border); }
    table.dt tfoot th.tr { text-align:right; }
    .t-num { font-size:.76rem; font-weight:600; color:var(--text-muted); display:inline-flex; align-items:center; justify-content:center; width:28px; height:28px; background:var(--surface); border-radius:7px; }

    /* ── PAGINATION ── */
    .pagi-wrap { padding:12px 20px; border-top:1px solid var(--border); display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:8px; }
    .pagi-info { font-size:.78rem; color:var(--text-muted); }
    .pagination { margin:0; }
    .pagination .page-link { border-radius:8px !important; border:1.5px solid var(--border); color:var(--primary); font-size:.8rem; padding:5px 10px; margin:0 2px; transition:all .15s; }
    .pagination .page-item.active .page-link { background:var(--primary); border-color:var(--primary); color:#fff; }
    .pagination .page-item.disabled .page-link { color:var(--text-muted); }

    .empty-state { padding:60px 20px; text-align:center; color:var(--text-muted); }
    .empty-state i { font-size:2.8rem; opacity:.25; display:block; margin-bottom:10px; }
    .empty-state p { font-size:.86rem; }

    /* ── MOBILE ── */
    @media(max-width:768px) {
      :root { --header-h:58px; }
      .hd-pinfo { display:none !important; }
      .hd-profile .bi-chevron-down { display:none; }
      .hd-profile { padding:4px; gap:0; }
      #sidebar {
        transform:translateX(-100%); z-index:960;
        top:0; padding-top:calc(var(--header-h) + 10px);
        box-shadow:4px 0 24px rgba(0,0,0,.18);
      }
      body.sb-open #sidebar { transform:translateX(0); }
      #main, #footer { margin-left:0 !important; padding-left:14px; padding-right:14px; }
      .pg-header h1 { font-size:1.2rem; }
      .info-box { padding:18px 18px; }
      .info-box .total-amount { font-size:1.4rem; }
      .filter-card { padding:14px; }
      table.dt thead th, table.dt tbody td { padding:10px 12px; }
      .pagi-wrap { padding:10px 14px; flex-direction:column; align-items:flex-start; gap:8px; }
    }
  </style>
</head>
<body>

<!-- HEADER -->
<header id="header">
  <div class="hd-left"><i class="bi bi-list hd-toggle" id="toggleSidebar"></i></div>
  <div class="hd-right">
    <a href="pages-error-404.php" class="hd-notif" title="Notifikasi"><i class="bi bi-bell"></i></a>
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
        <li><div class="dd-head"><h6><?= htmlspecialchars($nama_user) ?></h6><span><?= htmlspecialchars($jabatan_user) ?></span></div></li>
        <li><a class="dropdown-item" href="biodata.php"><i class="bi bi-person-circle"></i> Profil Saya</a></li>
        <li><a class="dropdown-item" href="ubah-password.php"><i class="bi bi-shield-lock"></i> Ubah Password</a></li>
        <li><hr style="margin:5px 0;border-color:var(--border);"></li>
        <li><a class="dropdown-item dd-danger" href="../auth/logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
      </ul>
    </div>
  </div>
</header>

<div class="sb-overlay" id="sbOverlay"></div>

<!-- SIDEBAR -->
<aside id="sidebar">
  <a href="dashboard.php" class="sb-logo">
    <img src="../assets/img/logo-ma.png" alt="Logo MA Ma'arif">
    <div class="sb-logo-text"><span>SPP <em>MA Ma'arif</em></span><small>Sistem Pembayaran SPP</small></div>
  </a>
  <ul class="sb-nav">
    <li class="sb-label">Menu Utama</li>
    <li><a href="dashboard.php" class="sb-link <?= $current_page=='dashboard.php'?'active':'' ?>"><i class="bi bi-grid-1x2"></i> Dashboard</a></li>
    <li><a href="laporan.php"   class="sb-link <?= in_array($current_page,['laporan.php','laporan_detail.php'])?'active':'' ?>"><i class="bi bi-file-earmark-bar-graph"></i> Laporan SPP</a></li>
  </ul>
</aside>

<!-- MAIN -->
<main id="main">
  <div class="pg-header">
    <h1><i class="bi bi-file-earmark-text-fill me-2" style="color:var(--accent);"></i>Detail Laporan Kelas <?= htmlspecialchars($kelasDetail) ?></h1>
    <nav><ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="dashboard.php"><i class="bi bi-house-door"></i> Home</a></li>
      <li class="breadcrumb-item"><a href="laporan.php">Laporan SPP</a></li>
      <li class="breadcrumb-item active">Kelas <?= htmlspecialchars($kelasDetail) ?></li>
    </ol></nav>
  </div>

  <!-- Info Box -->
  <div class="info-box">
    <div class="row align-items-center">
      <div class="col-md-7">
        <h4><i class="bi bi-collection-fill me-2"></i>Kelas <?= htmlspecialchars($kelasDetail) ?></h4>
        <div class="period"><i class="bi bi-calendar-range"></i> <?= htmlspecialchars($title_periode) ?></div>
      </div>
      <div class="col-md-5 text-md-end mt-3 mt-md-0">
        <div class="total-amount">Rp <?= number_format($totalBayar, 0, ',', '.') ?></div>
        <div class="trx-info"><i class="bi bi-receipt me-1"></i><?= $jumlahTransaksi ?> Transaksi</div>
      </div>
    </div>
  </div>

  <!-- Filter -->
  <div class="filter-card">
    <div class="filter-title"><i class="bi bi-funnel-fill"></i> Filter Data</div>
    <form method="GET" action="#table-anchor">
      <input type="hidden" name="kelas" value="<?= htmlspecialchars($kelasDetail) ?>">
      <div class="row g-3 align-items-end">
        <div class="col-md-3 fld">
          <label><i class="bi bi-calendar-range"></i> Tahun Ajaran</label>
          <select name="id_tahun" class="form-select">
            <option value="">-- Pilih Tahun Ajaran --</option>
            <?php mysqli_data_seek($list_tahun_ajaran, 0); while ($ta = mysqli_fetch_assoc($list_tahun_ajaran)): ?>
              <option value="<?= $ta['id_tahun'] ?>" <?= $id_tahun == $ta['id_tahun'] ? 'selected' : '' ?>><?= htmlspecialchars($ta['tahun_ajaran']) ?></option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="col-md-3 fld">
          <label><i class="bi bi-calendar-month"></i> Bulan</label>
          <select name="bulan" class="form-select">
            <option value="">Semua Bulan</option>
            <?php foreach ($nama_bulan as $key => $value): ?>
              <option value="<?= ltrim($key,'0') ?>" <?= $bulan_display === $key ? 'selected' : '' ?>><?= $value ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-auto fld">
          <label>&nbsp;</label>
          <div class="filter-actions">
            <button type="submit" class="btn-filt primary" title="Tampilkan"><i class="bi bi-search"></i></button>
            <a href="laporan_detail.php?kelas=<?= urlencode($kelasDetail) ?>&id_tahun=<?= urlencode($id_tahun) ?>&bulan=<?= urlencode($bulan_input) ?>#table-anchor" class="btn-filt" title="Refresh"><i class="bi bi-arrow-clockwise"></i></a>
            <a href="laporan.php?id_tahun=<?= urlencode($id_tahun) ?>&bulan=<?= urlencode($bulan_input) ?>" class="btn-filt" title="Kembali"><i class="bi bi-arrow-left"></i></a>
            <a href="cetak_detail.php?<?= http_build_query($_GET) ?>" target="_blank" class="btn-filt success" title="Cetak"><i class="bi bi-printer"></i></a>
          </div>
        </div>
      </div>
    </form>
  </div>

  <!-- Anchor point: pagination will scroll here, offset accounts for fixed header -->
  <span id="table-anchor" style="display:block; position:relative; top:calc(-1 * (var(--header-h) + 16px)); visibility:hidden;"></span>

  <!-- Table -->
  <div class="table-card">
    <div class="tc-header">
      <div>
        <p class="tc-title">Data Pembayaran SPP</p>
        <p class="tc-sub"><?= htmlspecialchars($title_periode) ?></p>
      </div>
      <?php if ($jumlahTransaksi > 0): ?>
        <span class="data-count"><i class="bi bi-receipt"></i> <?= $jumlahTransaksi ?> data</span>
      <?php endif; ?>
    </div>

    <div style="overflow-x:auto;">
      <table class="dt">
        <thead>
          <tr>
            <th style="width:54px;">No</th>
            <th>Keterangan</th>
            <th class="tr" style="width:200px;">Jumlah Bayar</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($total_rows == 0): ?>
          <tr><td colspan="3"><div class="empty-state"><i class="bi bi-inbox"></i><p>Tidak ada data ditemukan. Coba ubah filter.</p></div></td></tr>
          <?php else:
            $no_start = $offset + 1; $shown = 0;
            while ($shown < $per_page && ($d = mysqli_fetch_assoc($data))): $shown++; ?>
          <tr>
            <td><span class="t-num"><?= str_pad($no_start++,2,'0',STR_PAD_LEFT) ?></span></td>
            <td>
              <span style="font-weight:600;">Pembayaran SPP</span>
              <span style="color:var(--text-muted);font-size:.8rem;margin-left:6px;">Kelas <?= htmlspecialchars($kelasDetail) ?></span>
            </td>
            <td class="tr" style="font-weight:700;">Rp <?= number_format($d['jumlah_bayar'],0,',','.') ?></td>
          </tr>
          <?php endwhile; endif; ?>
        </tbody>
        <?php if ($totalBayar > 0): ?>
        <tfoot>
          <tr>
            <th colspan="2" style="text-align:right; color:var(--text-muted); font-size:.78rem; letter-spacing:.5px;">
              <i class="bi bi-calculator me-2"></i>TOTAL KESELURUHAN
            </th>
            <th class="tr" style="font-size:.95rem; color:var(--primary);">Rp <?= number_format($totalBayar,0,',','.') ?></th>
          </tr>
        </tfoot>
        <?php endif; ?>
      </table>
    </div>

    <?php if ($total_pages > 1): ?>
    <div class="pagi-wrap">
      <span class="pagi-info">Menampilkan <?= $offset+1 ?>–<?= min($offset+$per_page,$total_rows) ?> dari <?= $total_rows ?> data</span>
      <nav>
        <ul class="pagination">
          <!-- Prev -->
          <li class="page-item <?= $pg<=1?'disabled':'' ?>">
            <a class="page-link" href="<?= $pg>1 ? $base_url.($pg-1).'#table-anchor' : '#' ?>"><i class="bi bi-chevron-left"></i></a>
          </li>
          <?php
            $s = max(1, $pg-2); $e = min($total_pages, $pg+2);
            if ($s > 1) {
              echo '<li class="page-item"><a class="page-link" href="'.$base_url.'1#table-anchor">1</a></li>';
              if ($s > 2) echo '<li class="page-item disabled"><span class="page-link">…</span></li>';
            }
            for ($i = $s; $i <= $e; $i++) {
              echo '<li class="page-item '.($i==$pg?'active':'').'"><a class="page-link" href="'.$base_url.$i.'#table-anchor">'.$i.'</a></li>';
            }
            if ($e < $total_pages) {
              if ($e < $total_pages - 1) echo '<li class="page-item disabled"><span class="page-link">…</span></li>';
              echo '<li class="page-item"><a class="page-link" href="'.$base_url.$total_pages.'#table-anchor">'.$total_pages.'</a></li>';
            }
          ?>
          <!-- Next -->
          <li class="page-item <?= $pg>=$total_pages?'disabled':'' ?>">
            <a class="page-link" href="<?= $pg<$total_pages ? $base_url.($pg+1).'#table-anchor' : '#' ?>"><i class="bi bi-chevron-right"></i></a>
          </li>
        </ul>
      </nav>
    </div>
    <?php endif; ?>
  </div>
</main>

<footer id="footer">
  &copy; <?= date('Y') ?> &nbsp;&mdash;&nbsp; <strong>MA Ma'arif Cilageni Kadungora</strong>. All Rights Reserved.
</footer>

<script src="../assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/main.js"></script>
<script>
  const toggleBtn = document.getElementById('toggleSidebar');
  const overlay   = document.getElementById('sbOverlay');
  function isMobile() { return window.innerWidth <= 768; }

  toggleBtn.addEventListener('click', () => {
    if (isMobile()) {
      document.body.classList.toggle('sb-open');
      document.body.classList.remove('sb-closed');
    } else {
      document.body.classList.toggle('sb-closed');
      document.body.classList.remove('sb-open');
    }
  });
  overlay.addEventListener('click', () => document.body.classList.remove('sb-open'));
  document.querySelectorAll('#sidebar a[href]').forEach(link => {
    link.addEventListener('click', () => { if (isMobile()) document.body.classList.remove('sb-open'); });
  });
  window.addEventListener('resize', () => { if (!isMobile()) document.body.classList.remove('sb-open'); });

  /* ── Smooth scroll to table after page load if anchor present ── */
  document.addEventListener('DOMContentLoaded', () => {
    if (window.location.hash === '#table-anchor') {
      const el = document.getElementById('table-anchor');
      if (el) {
        setTimeout(() => {
          const headerH = parseInt(getComputedStyle(document.documentElement).getPropertyValue('--header-h')) || 62;
          const top = el.getBoundingClientRect().top + window.scrollY - headerH - 16;
          window.scrollTo({ top: Math.max(0, top), behavior: 'smooth' });
        }, 50);
      }
    }
  });
</script>
</body>
</html>
<?php mysqli_close($koneksi); ?>