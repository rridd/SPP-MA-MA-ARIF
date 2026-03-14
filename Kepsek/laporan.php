<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'kepsek') {
  header("Location: ../auth/login.php");
  exit;
}

include "../config/koneksi.php";

/* ================= PROFIL ================= */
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

/* ================= AMBIL DAFTAR TAHUN AJARAN ================= */
$list_tahun_ajaran = mysqli_query($koneksi, "SELECT * FROM tahun_ajaran ORDER BY tahun_ajaran DESC");

$tahun_ajaran_default = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM tahun_ajaran WHERE status='aktif' LIMIT 1"));
if (!$tahun_ajaran_default)
  $tahun_ajaran_default = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM tahun_ajaran ORDER BY tahun_ajaran DESC LIMIT 1"));

/* ================= FILTER ================= */
$bulan_input     = isset($_GET['bulan']) ? $_GET['bulan'] : '';
$id_tahun_filter = isset($_GET['id_tahun']) ? $_GET['id_tahun'] : ($tahun_ajaran_default['id_tahun'] ?? '');
$kelas_pilihan   = isset($_GET['kelas']) ? $_GET['kelas'] : '';

$bulan_filter  = $bulan_input !== '' ? (int)$bulan_input : '';
$bulan_display = $bulan_filter !== '' ? str_pad($bulan_filter, 2, '0', STR_PAD_LEFT) : '';

$nama_bulan = [
  '01'=>'Januari','02'=>'Februari','03'=>'Maret','04'=>'April',
  '05'=>'Mei','06'=>'Juni','07'=>'Juli','08'=>'Agustus',
  '09'=>'September','10'=>'Oktober','11'=>'November','12'=>'Desember'
];

$tahun_ajaran_terpilih = '';
mysqli_data_seek($list_tahun_ajaran, 0);
while ($ta = mysqli_fetch_assoc($list_tahun_ajaran)) {
  if ($ta['id_tahun'] == $id_tahun_filter) { $tahun_ajaran_terpilih = $ta['tahun_ajaran']; break; }
}

$title_periode = ($bulan_display !== '' ? $nama_bulan[$bulan_display].' ' : 'Semua Bulan ') . $tahun_ajaran_terpilih;

/* ================= WHERE CLAUSE ================= */
$where = "WHERE 1=1";
if ($id_tahun_filter) {
  $id_tahun_safe = mysqli_real_escape_string($koneksi, $id_tahun_filter);
  $where .= " AND p.id_tahun = '$id_tahun_safe'";
}
if ($bulan_filter !== '') {
  $bulan_nama = $nama_bulan[$bulan_display];
  $bulan_safe = mysqli_real_escape_string($koneksi, $bulan_nama);
  $where .= " AND p.bulan = '$bulan_safe'";
}
if ($kelas_pilihan) {
  $kelas_safe = mysqli_real_escape_string($koneksi, $kelas_pilihan);
  $where .= " AND (s.kelas = '$kelas_safe' OR s.kelas LIKE '$kelas_safe %' OR s.kelas LIKE '$kelas_safe.%' OR s.kelas LIKE '$kelas_safe-%')";
}

/* ================= QUERY ================= */
$query = "SELECT 
            CASE 
              WHEN s.kelas LIKE 'X%' AND s.kelas NOT LIKE 'XI%' AND s.kelas NOT LIKE 'XII%' THEN 'X'
              WHEN s.kelas LIKE 'XI%' AND s.kelas NOT LIKE 'XII%' THEN 'XI'
              WHEN s.kelas LIKE 'XII%' THEN 'XII'
              ELSE 'Lainnya'
            END as tingkat_kelas,
            COUNT(DISTINCT p.id_pembayaran) as jumlah_transaksi,
            SUM(p.jumlah_bayar) as total_bayar
          FROM pembayaran p 
          JOIN siswa s ON p.id_siswa = s.id_siswa 
          $where 
          GROUP BY tingkat_kelas
          ORDER BY CASE tingkat_kelas WHEN 'X' THEN 1 WHEN 'XI' THEN 2 WHEN 'XII' THEN 3 ELSE 4 END";

$data = mysqli_query($koneksi, $query);
if (!$data) die("Error Query: " . mysqli_error($koneksi));

function getBadgeColor($kelas) {
  if (strpos($kelas,'XII') !== false) return 'bk-xii';
  if (strpos($kelas,'XI')  !== false) return 'bk-xi';
  if (strpos($kelas,'X')   !== false) return 'bk-x';
  return 'bk-def';
}

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Laporan SPP | Kepala Sekolah</title>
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

    /* ── HEADER ── */
    #header {
      background: var(--primary) !important;
      border-bottom: 1px solid rgba(201,168,76,.2);
      box-shadow: 0 2px 18px rgba(10,20,40,.4);
      height: var(--header-h); padding: 0 16px;
      position: fixed; top:0; left:0; right:0; z-index:1000;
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

    .sb-logo { display:flex; flex-direction:column; align-items:center; justify-content:center; text-align:center; text-decoration:none; padding:20px 11px 14px; width:100%; }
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
    #main { margin-left:var(--sidebar-w); padding:calc(var(--header-h) + 22px) 26px 28px; min-height:100vh; transition:margin-left .3s ease; }
    #footer { margin-left:var(--sidebar-w); padding:14px 26px; border-top:1px solid var(--border); text-align:center; font-size:.77rem; color:var(--text-muted); background:var(--card-bg); transition:margin-left .3s ease; }
    #footer strong { color:var(--primary); }

    body.sb-closed #sidebar  { transform:translateX(-100%); }
    body.sb-closed #main, body.sb-closed #footer { margin-left:0; }

    /* ── PAGE TITLE ── */
    .pg-header { margin-bottom:22px; }
    .pg-header h1 { font-family:'Playfair Display',serif; font-size:1.55rem; font-weight:700; color:var(--primary); margin-bottom:4px; }
    .breadcrumb { background:none; padding:0; margin:0; }
    .breadcrumb-item, .breadcrumb-item a { font-size:.77rem; color:var(--text-muted); text-decoration:none; }
    .breadcrumb-item a:hover { color:var(--accent); }
    .breadcrumb-item.active { color:var(--accent); font-weight:600; }
    .breadcrumb-item+.breadcrumb-item::before { color:var(--border); }

    /* ── FILTER CARD ── */
    .filter-card { background:var(--card-bg); border:1px solid var(--border); border-radius:14px; box-shadow:0 2px 10px rgba(26,46,74,.05); padding:20px 22px; margin-bottom:20px; }
    .filter-title { display:flex; align-items:center; gap:8px; font-family:'Playfair Display',serif; font-size:.95rem; font-weight:700; color:var(--primary); margin-bottom:16px; padding-bottom:12px; border-bottom:1px solid var(--border); }
    .filter-title i { color:var(--accent); }
    .filter-row { display:grid; grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:14px; align-items:end; }
    .fld label { font-size:.77rem; font-weight:600; color:var(--text-muted); display:flex; align-items:center; gap:5px; margin-bottom:6px; }
    .fld .form-select { border:1.5px solid var(--border); border-radius:9px; padding:8px 12px; font-size:.83rem; font-family:'Plus Jakarta Sans',sans-serif; color:var(--text-main); background:var(--surface); height:38px; transition:all .2s; outline:none; }
    .fld .form-select:focus { border-color:var(--primary); background:#fff; box-shadow:0 0 0 3px rgba(26,46,74,.08); }
    .filter-actions { display:flex; gap:8px; }
    .btn-filter-submit { display:inline-flex; align-items:center; gap:6px; padding:8px 18px; border-radius:9px; height:38px; background:linear-gradient(135deg,var(--primary),var(--primary-light)); color:#fff; border:none; font-size:.82rem; font-weight:600; font-family:'Plus Jakarta Sans',sans-serif; cursor:pointer; transition:all .2s; white-space:nowrap; }
    .btn-filter-submit:hover { transform:translateY(-1px); box-shadow:0 6px 16px rgba(26,46,74,.25); }
    .btn-filter-reset { display:inline-flex; align-items:center; justify-content:center; width:38px; height:38px; border-radius:9px; border:1.5px solid var(--border); background:var(--surface); color:var(--text-muted); font-size:1rem; text-decoration:none; transition:all .2s; flex-shrink:0; }
    .btn-filter-reset:hover { border-color:var(--primary); color:var(--primary); background:#fff; }

    /* ── TABLE CARD ── */
    .table-card { background:var(--card-bg); border:1px solid var(--border); border-radius:14px; box-shadow:0 2px 10px rgba(26,46,74,.05); overflow:hidden; }
    .tc-header { padding:18px 22px 15px; border-bottom:1px solid var(--border); display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; }
    .tc-title { font-family:'Playfair Display',serif; font-size:1rem; font-weight:700; color:var(--primary); margin:0; }
    .tc-sub { font-size:.75rem; color:var(--text-muted); margin-top:2px; }
    .period-badge { display:inline-flex; align-items:center; gap:5px; padding:5px 12px; background:#fef9ec; color:#a07010; border:1px solid #f0d98c; border-radius:7px; font-size:.76rem; font-weight:700; white-space:nowrap; }

    table.rpt-table { width:100%; border-collapse:collapse; }
    table.rpt-table thead tr { background:var(--surface); }
    table.rpt-table thead th { padding:12px 18px; font-size:.72rem; font-weight:700; letter-spacing:.9px; text-transform:uppercase; color:var(--text-muted); border-bottom:1px solid var(--border); white-space:nowrap; }
    table.rpt-table thead th.tr { text-align:right; }
    table.rpt-table thead th.tc { text-align:center; }
    table.rpt-table tbody tr { border-bottom:1px solid var(--border); transition:background .12s; }
    table.rpt-table tbody tr:last-child { border-bottom:none; }
    table.rpt-table tbody tr:hover { background:#f8f9fd; }
    table.rpt-table tbody td { padding:16px 18px; vertical-align:middle; font-size:.84rem; color:var(--text-main); }
    table.rpt-table tbody td.tr { text-align:right; }
    table.rpt-table tbody td.tc { text-align:center; }
    .t-num { font-size:.77rem; font-weight:600; color:var(--text-muted); display:inline-flex; align-items:center; justify-content:center; width:30px; height:30px; background:var(--surface); border-radius:7px; }

    .bk { display:inline-flex; align-items:center; gap:6px; padding:6px 14px; border-radius:8px; font-weight:700; font-size:.84rem; border:2px solid; }
    .bk-x   { background:rgba(74,144,226,.1);  color:#4a90e2; border-color:#4a90e2; }
    .bk-xi  { background:rgba(92,184,92,.1);   color:#3e9c3e; border-color:#3e9c3e; }
    .bk-xii { background:rgba(240,173,78,.1);  color:#c47c0a; border-color:#c47c0a; }
    .bk-def { background:rgba(108,117,125,.1); color:#6c757d; border-color:#6c757d; }

    .trx-badge { display:inline-flex; align-items:center; gap:5px; padding:5px 12px; background:rgba(59,158,222,.1); color:var(--info); border-radius:7px; font-weight:600; font-size:.8rem; white-space:nowrap; }
    .total-val { font-size:1rem; font-weight:700; color:var(--text-main); }

    .btn-detail { display:inline-flex; align-items:center; gap:5px; padding:7px 16px; background:#fff; border:1.5px solid var(--primary); color:var(--primary); border-radius:8px; font-weight:600; font-size:.8rem; text-decoration:none; transition:all .2s; white-space:nowrap; }
    .btn-detail:hover { background:var(--primary); color:#fff; transform:translateY(-1px); box-shadow:0 4px 12px rgba(26,46,74,.2); }

    .grand-total-bar { padding:16px 22px; background:var(--surface); border-top:2px solid var(--border); display:flex; align-items:center; gap:16px; flex-wrap:wrap; }
    .gt-label { font-weight:700; color:var(--primary); font-size:.88rem; display:flex; align-items:center; gap:7px; }
    .gt-trx { display:inline-flex; align-items:center; padding:4px 12px; background:#e9ecef; color:var(--text-muted); border-radius:6px; font-weight:600; font-size:.82rem; }
    .gt-amount { font-size:1.2rem; font-weight:800; color:var(--primary); margin-left:auto; }

    .info-bar { padding:12px 22px; border-top:1px solid var(--border); display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:8px; font-size:.77rem; color:var(--text-muted); }
    .info-bar span { display:flex; align-items:center; gap:5px; }
    .info-bar .ok i { color:var(--success); }
    .info-bar .up i { color:var(--info); }

    .empty-state { padding:70px 20px; text-align:center; color:var(--text-muted); }
    .empty-state i { font-size:3rem; opacity:.25; display:block; margin-bottom:10px; }
    .empty-state p { font-size:.86rem; }

    /* ══════════════════════════════════
       MOBILE RESPONSIVE
    ══════════════════════════════════ */
    @media (max-width: 768px) {
      :root { --header-h: 58px; }

      .hd-pinfo { display: none !important; }
      .hd-profile .bi-chevron-down { display: none; }
      .hd-profile { padding: 4px; gap: 0; }

      #sidebar {
        transform: translateX(-100%);
        z-index: 960;
        top: 0;
        padding-top: calc(var(--header-h) + 10px);
        box-shadow: 4px 0 24px rgba(0,0,0,.18);
      }
      body.sb-open #sidebar { transform: translateX(0); }

      #main, #footer {
        margin-left: 0 !important;
        padding-left: 12px;
        padding-right: 12px;
      }

      .pg-header h1 { font-size: 1.3rem; }
      .filter-row { grid-template-columns: 1fr; gap: 10px; }
      .filter-card { padding: 14px; }
      .tc-header { flex-direction: column; align-items: flex-start; gap: 8px; padding: 14px; }
      .period-badge { font-size: .72rem; }

      /* ── TABLE: ubah jadi card per baris ── */
      table.rpt-table thead { display: none; }

      table.rpt-table tbody tr {
        display: block;
        border: 1px solid var(--border);
        border-radius: 12px;
        margin: 0 14px 10px;
        padding: 12px 14px;
        background: #fff;
        box-shadow: 0 1px 6px rgba(26,46,74,.05);
      }

      table.rpt-table tbody td {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 5px 0;
        border: none;
        font-size: .82rem;
        text-align: right;
      }

      /* Sembunyikan kolom No */
      table.rpt-table tbody td:first-child { display: none; }

      /* Label pseudo-element di kiri */
      table.rpt-table tbody td:nth-child(2)::before { content: "Kelas"; font-size:.68rem; font-weight:700; color:var(--text-muted); text-transform:uppercase; letter-spacing:.5px; }
      table.rpt-table tbody td:nth-child(3)::before { content: "Transaksi"; font-size:.68rem; font-weight:700; color:var(--text-muted); text-transform:uppercase; letter-spacing:.5px; }
      table.rpt-table tbody td:nth-child(4)::before { content: "Total"; font-size:.68rem; font-weight:700; color:var(--text-muted); text-transform:uppercase; letter-spacing:.5px; }
      table.rpt-table tbody td:nth-child(5) { padding-top: 10px; border-top: 1px solid var(--border); margin-top: 4px; justify-content: flex-end; }

      /* Tombol Detail full width */
      .btn-detail { width: 100%; justify-content: center; padding: 8px; font-size: .8rem; }

      /* Grand total & info bar */
      .grand-total-bar { padding: 12px 14px; }
      .gt-amount { margin-left: 0; font-size: 1.05rem; width: 100%; }
      .info-bar { padding: 10px 14px; flex-direction: column; align-items: flex-start; gap: 4px; }

      .bk { padding: 4px 10px; font-size: .78rem; }
      .trx-badge { padding: 4px 8px; font-size: .75rem; }
      .total-val { font-size: .9rem; }
    }

    @media (max-width: 480px) {
      .filter-card { padding: 12px; }
    }

    @keyframes fadeUp { from { opacity:0; transform:translateY(12px); } to { opacity:1; transform:translateY(0); } }
  </style>
</head>
<body>

<!-- ── HEADER ── -->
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

<div class="sb-overlay" id="sbOverlay"></div>

<!-- ── SIDEBAR ── -->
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
    <li><a href="laporan.php"   class="sb-link <?= $current_page=='laporan.php'?'active':'' ?>"><i class="bi bi-file-earmark-bar-graph"></i> Laporan SPP</a></li>
  </ul>
</aside>

<!-- ── MAIN ── -->
<main id="main">

  <div class="pg-header">
    <h1>Laporan SPP</h1>
    <nav><ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="dashboard.php"><i class="bi bi-house-door"></i> Home</a></li>
      <li class="breadcrumb-item active">Laporan SPP</li>
    </ol></nav>
  </div>

  <!-- Filter -->
  <div class="filter-card">
    <div class="filter-title"><i class="bi bi-funnel-fill"></i> Filter Periode</div>
    <form method="GET" action="">
      <div class="filter-row">

        <div class="fld">
          <label><i class="bi bi-calendar-range"></i> Tahun Ajaran</label>
          <select name="id_tahun" class="form-select" required>
            <option value="">-- Pilih Tahun Ajaran --</option>
            <?php mysqli_data_seek($list_tahun_ajaran, 0); while ($ta = mysqli_fetch_assoc($list_tahun_ajaran)): ?>
              <option value="<?= $ta['id_tahun'] ?>" <?= $id_tahun_filter == $ta['id_tahun'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($ta['tahun_ajaran']) ?>
              </option>
            <?php endwhile; ?>
          </select>
        </div>

        <div class="fld">
          <label><i class="bi bi-calendar-month"></i> Bulan</label>
          <select name="bulan" class="form-select">
            <option value="">Semua Bulan</option>
            <?php foreach ($nama_bulan as $key => $value): ?>
              <option value="<?= ltrim($key,'0') ?>" <?= $bulan_display == $key ? 'selected' : '' ?>>
                <?= $value ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="fld">
          <label><i class="bi bi-mortarboard"></i> Kelas</label>
          <select name="kelas" class="form-select">
            <option value="">Semua Tingkat</option>
            <option value="X"   <?= $kelas_pilihan=='X'   ? 'selected' : '' ?>>Kelas X</option>
            <option value="XI"  <?= $kelas_pilihan=='XI'  ? 'selected' : '' ?>>Kelas XI</option>
            <option value="XII" <?= $kelas_pilihan=='XII' ? 'selected' : '' ?>>Kelas XII</option>
          </select>
        </div>

        <div class="fld">
          <label>&nbsp;</label>
          <div class="filter-actions">
            <button type="submit" class="btn-filter-submit"><i class="bi bi-search"></i> Tampilkan</button>
            <a href="laporan.php" class="btn-filter-reset" title="Reset"><i class="bi bi-arrow-clockwise"></i></a>
          </div>
        </div>

      </div>
    </form>
  </div>

  <!-- Table -->
  <div class="table-card">
    <div class="tc-header">
      <div>
        <p class="tc-title">Rekap Pembayaran SPP</p>
        <p class="tc-sub">Dikelompokkan per tingkat kelas</p>
      </div>
      <span class="period-badge"><i class="bi bi-calendar3"></i> <?= htmlspecialchars($title_periode) ?></span>
    </div>

    <div style="overflow-x:auto;">
      <table class="rpt-table">
        <thead>
          <tr>
            <th style="width:54px;">No</th>
            <th>Kelas</th>
            <th>Transaksi</th>
            <th class="tr">Total Pembayaran</th>
            <th class="tc" style="width:130px;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (mysqli_num_rows($data) == 0): ?>
          <tr><td colspan="5">
            <div class="empty-state">
              <i class="bi bi-inbox"></i>
              <p>Tidak ada data untuk filter yang dipilih.</p>
            </div>
          </td></tr>
          <?php else:
            $no = 1; mysqli_data_seek($data, 0);
            while ($d = mysqli_fetch_assoc($data)):
          ?>
          <tr>
            <td><span class="t-num"><?= str_pad($no++,2,'0',STR_PAD_LEFT) ?></span></td>
            <td>
              <span class="bk <?= getBadgeColor($d['tingkat_kelas']) ?>">
                <i class="bi bi-mortarboard"></i> Kelas <?= htmlspecialchars($d['tingkat_kelas']) ?>
              </span>
            </td>
            <td>
              <span class="trx-badge"><i class="bi bi-receipt"></i> <?= $d['jumlah_transaksi'] ?> transaksi</span>
            </td>
            <td class="tr">
              <span class="total-val">Rp <?= number_format($d['total_bayar'],0,',','.') ?></span>
            </td>
            <td class="tc">
              <a href="laporan_detail.php?kelas=<?= urlencode($d['tingkat_kelas']) ?>&id_tahun=<?= $id_tahun_filter ?>&bulan=<?= $bulan_input ?>"
                 class="btn-detail"><i class="bi bi-eye"></i> Detail</a>
            </td>
          </tr>
          <?php endwhile; endif; ?>
        </tbody>
      </table>
    </div>

    <?php
      mysqli_data_seek($data, 0);
      $grand_total = 0; $total_trx = 0;
      while ($d = mysqli_fetch_assoc($data)) { $grand_total += $d['total_bayar']; $total_trx += $d['jumlah_transaksi']; }
      if ($grand_total > 0):
    ?>
    <div class="grand-total-bar">
      <div class="gt-label"><i class="bi bi-calculator"></i> Total Keseluruhan</div>
      <span class="gt-trx"><?= $total_trx ?> transaksi</span>
      <div class="gt-amount">Rp <?= number_format($grand_total,0,',','.') ?></div>
    </div>
    <?php endif; ?>

    <div class="info-bar">
      <span class="up"><i class="bi bi-info-circle-fill"></i> Diperbarui: <strong><?= date('d/m/Y H:i') ?></strong></span>
      <span class="ok"><i class="bi bi-check-circle-fill"></i> Data Terverifikasi</span>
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

  // Close sidebar when nav link clicked on mobile
  document.querySelectorAll('#sidebar a[href]').forEach(link => {
    link.addEventListener('click', () => {
      if (isMobile()) document.body.classList.remove('sb-open');
    });
  });

  window.addEventListener('resize', () => {
    if (!isMobile()) document.body.classList.remove('sb-open');
  });
</script>
</body>
</html>