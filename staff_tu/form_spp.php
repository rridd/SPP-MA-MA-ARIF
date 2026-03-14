<?php
session_start();
include "../config/koneksi.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff_tu') {
    header("Location: ../auth/login.php"); exit;
}

$daftar_kelas = ['X.1','X.2','X.3','XI IPA1','XI IPA2','XI IPS1','XI IPS2','XII IPA 1','XII IPA 2','XII IPS 1','XII IPS 2'];
$tahun_list   = mysqli_query($koneksi, "SELECT * FROM tahun_ajaran ORDER BY id_tahun DESC");

$edit_mode = false;
$data_edit = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['id_spp'])) {
    $id_edit   = mysqli_real_escape_string($koneksi, $_POST['id_spp']);
    $data_edit = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM spp WHERE id_spp='$id_edit'"));
    if ($data_edit) $edit_mode = true;
} elseif (isset($_GET['edit'])) {
    $id_edit   = mysqli_real_escape_string($koneksi, $_GET['edit']);
    $data_edit = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM spp WHERE id_spp='$id_edit'"));
    if ($data_edit) $edit_mode = true;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_tahun            = mysqli_real_escape_string($koneksi, $_POST['id_tahun']);
    $nominal             = mysqli_real_escape_string($koneksi, preg_replace('/[^0-9]/', '', $_POST['nominal']));
    $tanggal_jatuh_tempo = mysqli_real_escape_string($koneksi, $_POST['tanggal_jatuh_tempo']);

    if ($edit_mode && $data_edit) {
        $id_spp = mysqli_real_escape_string($koneksi, $data_edit['id_spp']);
        $kelas  = mysqli_real_escape_string($koneksi, $data_edit['kelas']);
        mysqli_query($koneksi,
            "UPDATE spp SET id_tahun='$id_tahun', kelas='$kelas', nominal='$nominal',
             tanggal_jatuh_tempo='$tanggal_jatuh_tempo' WHERE id_spp='$id_spp'"
        );
        header("Location: data_spp.php?notif=edit"); exit;
    } else {
        $kelas_list = $_POST['kelas'] ?? [];
        foreach ($kelas_list as $kelas) {
            $kelas = mysqli_real_escape_string($koneksi, $kelas);
            $cek   = mysqli_query($koneksi,
                "SELECT id_spp FROM spp WHERE id_tahun='$id_tahun' AND kelas='$kelas'"
            );
            if (mysqli_num_rows($cek) > 0) continue;
            mysqli_query($koneksi,
                "INSERT INTO spp (id_tahun, kelas, nominal, tanggal_jatuh_tempo)
                 VALUES ('$id_tahun', '$kelas', '$nominal', '$tanggal_jatuh_tempo')"
            );
        }
        header("Location: data_spp.php?notif=tambah"); exit;
    }
}

$id_user_login = $_SESSION['id_user'] ?? null;
$nama_user     = "Staff TU";
$jabatan_user  = "Staff Tata Usaha";
$foto_profil   = "../assets/img/profile-img.jpg";
if ($id_user_login) {
    $qp = mysqli_query($koneksi, "SELECT nama_lengkap, jabatan, foto FROM pegawai WHERE id_user='$id_user_login'");
    if ($qp && mysqli_num_rows($qp) > 0) {
        $dp = mysqli_fetch_assoc($qp);
        $nama_user    = $dp['nama_lengkap'];
        $jabatan_user = $dp['jabatan'];
        if (!empty($dp['foto']) && file_exists("../assets/img/profile/" . $dp['foto']))
            $foto_profil = "../assets/img/profile/" . $dp['foto'];
    }
}

$jumlahNotif = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS t FROM pembayaran WHERE status='MENUNGGU'"))['t'] ?? 0;

$current_page = basename($_SERVER['PHP_SELF']);
$isMaster    = in_array($current_page, ['data_siswa.php','data_pegawai.php','data_bank.php','tambah_pegawai.php','notifikasi.php','data_spp.php','form_spp.php','biodata.php','siswa_tambah.php','edit_siswa.php','siswa_view.php']);
$isTransaksi = in_array($current_page, ['pembayaran_tunai.php']);
$isLaporan   = in_array($current_page, ['rekapitulasi.php','rekap_detail.php']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <title><?= $edit_mode ? 'Edit' : 'Tambah' ?> SPP | Sistem SPP</title>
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

    /* ══════════════════════════════════
       HEADER
    ══════════════════════════════════ */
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
    .hd-notif-count {
      position: absolute; top: -4px; right: -4px;
      min-width: 17px; height: 17px; border-radius: 9px;
      color: #fff; font-size: .62rem; font-weight: 800;
      display: flex; align-items: center; justify-content: center;
      padding: 0 3px; border: 2px solid var(--primary); background: var(--warning);
    }

    .hd-profile {
      display: flex; align-items: center; gap: 8px;
      padding: 4px 6px 4px 4px; background: transparent; border: none;
      cursor: pointer; text-decoration: none; transition: background .2s; flex-shrink: 0; border-radius: 9px;
    }
    .hd-profile:hover { background: rgba(255,255,255,.1); }
    .hd-profile img { width: 29px; height: 29px; border-radius: 7px; object-fit: cover; border: 1.5px solid var(--accent); }
    .hd-pinfo { display: flex; flex-direction: column; }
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

    /* ══════════════════════════════════
       SIDEBAR
    ══════════════════════════════════ */
    #sidebar {
      width: var(--sidebar-w); position: fixed; top: 60px; left: 0; bottom: 0;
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

    .sb-overlay { display: none; position: fixed; inset: 0; background: rgba(10,20,40,.48); z-index: 850; backdrop-filter: blur(2px); }
    body.sb-open .sb-overlay { display: block; }
    @media (max-width: 768px) { body.sb-open #sidebar { transform: translateX(0); } }
    @media (min-width: 769px) {
      body.sb-closed #sidebar { transform: translateX(-100%); }
      body.sb-closed #main    { margin-left: 0 !important; }
      body.sb-closed #footer  { margin-left: 0 !important; }
    }

    /* ══════════════════════════════════
       MAIN & LAYOUT
    ══════════════════════════════════ */
    @keyframes fadeUp { from { opacity:0; transform:translateY(12px); } to { opacity:1; transform:translateY(0); } }

    #main { transition: margin-left .28s cubic-bezier(.4,0,.2,1); margin-left: 0; padding: 76px 14px 28px; min-height: 100vh; }
    @media (min-width: 769px) { #main { margin-left: var(--sidebar-w) !important; padding: 80px 26px 28px; } }

    #footer { transition: margin-left .28s cubic-bezier(.4,0,.2,1); margin-left: 0; padding: 13px 14px; border-top: 1px solid var(--border); text-align: center; font-size: .75rem; color: var(--text-muted); background: var(--card-bg); }
    #footer strong { color: var(--primary); }
    @media (min-width: 769px) { #footer { margin-left: var(--sidebar-w) !important; padding: 15px 26px; } }

    .pg-header { margin-bottom: 24px; }
    .pg-header h1 { font-family: 'Playfair Display', serif; font-size: 1.55rem; font-weight: 700; color: var(--primary); margin-bottom: 4px; }
    .breadcrumb { background: none; padding: 0; margin: 0; }
    .breadcrumb-item, .breadcrumb-item a { font-size: .77rem; color: var(--text-muted); text-decoration: none; }
    .breadcrumb-item a:hover { color: var(--accent); }
    .breadcrumb-item.active { color: var(--accent); font-weight: 600; }
    .breadcrumb-item + .breadcrumb-item::before { color: var(--border); }

    /* ── Mobile header tweaks ── */
    @media (max-width: 768px) {
      #header { height: 56px; padding: 0 13px; }
      #sidebar { top: 56px; width: 240px; }
      #main { padding: 68px 12px 24px; }
      .hd-pinfo { display: none !important; }
      .hd-profile .bi-chevron-down { display: none; }
      .hd-profile { padding: 4px; gap: 0; }
      .hd-profile img { width: 31px; height: 31px; }
      .pg-header h1 { font-size: 1.3rem; }
    }

    /* ══════════════════════════════════
       FORM CARD
    ══════════════════════════════════ */
    .data-card { background: var(--card-bg); border: 1px solid var(--border); border-radius: 16px; box-shadow: 0 2px 14px rgba(26,46,74,.06); overflow: hidden; animation: fadeUp .4s .1s ease both; }
    .dc-header { padding: 20px 24px 17px; border-bottom: 1px solid var(--border); display: flex; align-items: center; gap: 14px; background: var(--surface); }
    .dc-icon { width: 44px; height: 44px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.15rem; flex-shrink: 0; }
    .dc-icon.blue  { background: #eef2ff; color: #4361ee; }
    .dc-icon.green { background: #edfaf4; color: var(--success); }
    .dc-title { font-family: 'Playfair Display', serif; font-size: 1.08rem; font-weight: 700; color: var(--primary); margin: 0; }
    .dc-sub   { font-size: .76rem; color: var(--text-muted); margin: 3px 0 0; }
    .dc-body  { padding: 26px 26px; }

    .f-label { font-size: .8rem; font-weight: 700; color: var(--primary); margin-bottom: 7px; display: flex; align-items: center; gap: 6px; }
    .form-control, .form-select {
      border: 1.5px solid var(--border); border-radius: 9px; height: 44px;
      font-size: .86rem; color: var(--text-main); padding: 0 13px;
      font-family: 'Plus Jakarta Sans', sans-serif;
      transition: border-color .18s, box-shadow .18s; background: #fff; width: 100%;
    }
    .form-control:focus, .form-select:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(26,46,74,.1); outline: none; }
    .f-hint { font-size: .74rem; color: var(--text-muted); margin-top: 5px; display: flex; align-items: center; gap: 5px; }

    .nominal-wrap { display: flex; border: 1.5px solid var(--border); border-radius: 9px; overflow: hidden; transition: border-color .18s; }
    .nominal-wrap:focus-within { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(26,46,74,.1); }
    .nominal-prefix { background: var(--surface); padding: 0 14px; display: flex; align-items: center; font-weight: 700; color: var(--text-muted); font-size: .86rem; border-right: 1.5px solid var(--border); white-space: nowrap; }
    .nominal-input { border: none !important; box-shadow: none !important; font-weight: 700; font-size: .95rem; border-radius: 0 !important; }

    .info-box { display: flex; align-items: flex-start; gap: 10px; background: #fffbeb; border: 1.5px solid #fcd34d; border-radius: 11px; padding: 13px 16px; font-size: .82rem; color: #78350f; margin-bottom: 24px; }
    .info-box i { font-size: 1rem; color: #d97706; flex-shrink: 0; margin-top: 1px; }

    .kelas-select-bar { display: flex; gap: 8px; margin-bottom: 11px; }
    .btn-toggle-all { display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px; border-radius: 8px; font-size: .77rem; font-weight: 600; border: 1.5px solid var(--border); background: var(--surface); color: var(--text-muted); cursor: pointer; transition: all .18s; }
    .btn-toggle-all:hover { border-color: var(--primary); color: var(--primary); background: #f0f4ff; }

    .kelas-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 9px; }
    .kelas-item { display: flex; align-items: center; gap: 8px; border: 1.5px solid var(--border); border-radius: 10px; padding: 10px 12px; cursor: pointer; transition: all .18s; font-size: .82rem; font-weight: 500; color: var(--text-muted); user-select: none; background: #fff; }
    .kelas-item:hover:not(.readonly) { border-color: var(--primary); background: #f0f4ff; color: var(--primary); }
    .kelas-item.selected { border-color: var(--primary); background: #eef2ff; color: #3b52c4; font-weight: 600; }
    .kelas-item.readonly { cursor: default; background: var(--surface); }
    .kelas-item.readonly.selected { border-color: #86efac; background: #f0fdf4; color: #166534; }
    .kelas-item input[type="checkbox"] { accent-color: var(--primary); width: 15px; height: 15px; flex-shrink: 0; }

    .lock-note { display: flex; align-items: center; gap: 7px; font-size: .76rem; color: var(--text-muted); margin-top: 10px; background: var(--surface); border: 1px solid var(--border); border-radius: 8px; padding: 8px 12px; }

    .f-divider { height: 1px; background: var(--border); margin: 24px 0; }

    .btn-save { display: inline-flex; align-items: center; gap: 8px; padding: 11px 26px; border-radius: 10px; background: linear-gradient(135deg, var(--primary), var(--primary-light)); color: #fff; font-weight: 700; font-size: .86rem; border: none; cursor: pointer; transition: all .2s; box-shadow: 0 4px 14px rgba(26,46,74,.22); font-family: 'Plus Jakarta Sans', sans-serif; }
    .btn-save:hover { transform: translateY(-1px); box-shadow: 0 8px 22px rgba(26,46,74,.35); }
    .btn-back { display: inline-flex; align-items: center; gap: 8px; padding: 11px 22px; border-radius: 10px; background: var(--surface); color: var(--text-muted); border: 1.5px solid var(--border); font-weight: 600; font-size: .86rem; text-decoration: none; transition: all .2s; }
    .btn-back:hover { border-color: var(--primary); color: var(--primary); background: #fff; }

    @media (max-width: 992px) { .kelas-grid { grid-template-columns: repeat(3, 1fr); } }
    @media (max-width: 768px) {
      .kelas-grid { grid-template-columns: repeat(2, 1fr); }
      .btn-save, .btn-back { width: 100%; justify-content: center; }
      .action-row { flex-direction: column; }
      .dc-body { padding: 18px 16px; }
    }
  </style>
</head>
<body>

<!-- ══════ HEADER ══════ -->
<header id="header">
  <div class="hd-left">
    <i class="bi bi-list hd-toggle" id="toggleSidebar"></i>
  </div>
  <div class="hd-right">
    <a href="pages-error-404.php" class="hd-notif-btn" title="Notifikasi">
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

<!-- ══════ SIDEBAR OVERLAY ══════ -->
<div class="sb-overlay" id="sidebarOverlay"></div>

<!-- ══════ SIDEBAR ══════ -->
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

<!-- ══════ MAIN ══════ -->
<main id="main">

  <div class="pg-header">
    <h1><?= $edit_mode ? 'Edit Data SPP' : 'Tambah Data SPP' ?></h1>
    <nav><ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="dashboard.php"><i class="bi bi-house-door"></i> Home</a></li>
      <li class="breadcrumb-item"><a href="data_spp.php">Data SPP</a></li>
      <li class="breadcrumb-item active"><?= $edit_mode ? 'Edit' : 'Tambah' ?></li>
    </ol></nav>
  </div>

  <div class="row justify-content-center">
    <div class="col-12 col-xl-8">

      <div class="data-card">
        <div class="dc-header">
          <div class="dc-icon <?= $edit_mode ? 'blue' : 'green' ?>">
            <i class="bi bi-<?= $edit_mode ? 'pencil-square' : 'plus-circle-fill' ?>"></i>
          </div>
          <div>
            <p class="dc-title"><?= $edit_mode ? 'Edit Data SPP' : 'Tambah Data SPP' ?></p>
            <p class="dc-sub"><?= $edit_mode
              ? 'Perbarui nominal dan tanggal jatuh tempo SPP'
              : 'Tambahkan nominal SPP untuk satu atau lebih kelas sekaligus' ?></p>
          </div>
        </div>
        <div class="dc-body">

          <?php if (!$edit_mode): ?>
          <div class="info-box">
            <i class="bi bi-info-circle-fill"></i>
            <span>Anda bisa memilih <strong>lebih dari satu kelas</strong> sekaligus jika nominalnya sama.
            Kelas yang sudah memiliki data SPP di tahun yang dipilih akan dilewati otomatis.</span>
          </div>
          <?php endif; ?>

          <form method="POST">
            <?php if ($edit_mode): ?>
              <input type="hidden" name="id_spp" value="<?= $data_edit['id_spp'] ?>">
            <?php endif; ?>

            <!-- Tahun Ajaran -->
            <div style="margin-bottom:20px;">
              <div class="f-label"><i class="bi bi-calendar3"></i> Tahun Ajaran</div>
              <select name="id_tahun" class="form-select" required>
                <option value="">-- Pilih Tahun Ajaran --</option>
                <?php mysqli_data_seek($tahun_list, 0);
                while ($t = mysqli_fetch_assoc($tahun_list)): ?>
                  <option value="<?= $t['id_tahun'] ?>"
                    <?= ($edit_mode && $data_edit['id_tahun'] == $t['id_tahun']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($t['tahun_ajaran']) ?>
                  </option>
                <?php endwhile; ?>
              </select>
            </div>

            <!-- Pilih Kelas -->
            <div style="margin-bottom:20px;">
              <div class="f-label">
                <i class="bi bi-people-fill"></i>
                <?= $edit_mode ? 'Kelas (tidak dapat diubah)' : 'Pilih Kelas' ?>
              </div>

              <?php if (!$edit_mode): ?>
              <div class="kelas-select-bar">
                <button type="button" class="btn-toggle-all" onclick="toggleAll(true)">
                  <i class="bi bi-check-all"></i> Pilih Semua
                </button>
                <button type="button" class="btn-toggle-all" onclick="toggleAll(false)">
                  <i class="bi bi-x-lg"></i> Batal Semua
                </button>
              </div>
              <?php endif; ?>

              <div class="kelas-grid">
                <?php foreach ($daftar_kelas as $kls):
                  $isSelected = $edit_mode && $data_edit['kelas'] === $kls;
                ?>
                <label class="kelas-item <?= $isSelected ? 'selected' : '' ?> <?= $edit_mode ? 'readonly' : '' ?>">
                  <input type="checkbox"
                         name="kelas[]"
                         value="<?= $kls ?>"
                         <?= $isSelected ? 'checked' : '' ?>
                         <?= $edit_mode ? 'disabled' : '' ?>
                         <?= !$edit_mode ? 'onchange="toggleSelected(this)"' : '' ?>>
                  <?= $kls ?>
                </label>
                <?php endforeach; ?>
              </div>

              <?php if ($edit_mode): ?>
              <div class="lock-note">
                <i class="bi bi-lock-fill" style="color:var(--text-muted);"></i>
                Kelas tidak bisa diubah. Hapus data lama lalu buat baru jika perlu mengganti kelas.
              </div>
              <?php endif; ?>
            </div>

            <!-- Nominal -->
            <div style="margin-bottom:20px;">
              <div class="f-label"><i class="bi bi-cash-stack"></i> Nominal SPP / Bulan</div>
              <div class="nominal-wrap">
                <span class="nominal-prefix">Rp</span>
                <input type="text"
                       name="nominal"
                       class="form-control nominal-input"
                       placeholder="Contoh: 75.000"
                       value="<?= $edit_mode ? number_format($data_edit['nominal'], 0, ',', '.') : '' ?>"
                       oninput="formatNominal(this)"
                       required>
              </div>
            </div>

            <!-- Tanggal Jatuh Tempo -->
            <div style="margin-bottom:4px;">
              <div class="f-label"><i class="bi bi-calendar-event"></i> Tanggal Jatuh Tempo</div>
              <input type="date"
                     name="tanggal_jatuh_tempo"
                     class="form-control"
                     value="<?= $edit_mode ? $data_edit['tanggal_jatuh_tempo'] : '' ?>"
                     required>
              <div class="f-hint"><i class="bi bi-info-circle"></i> Batas akhir pembayaran SPP per bulan</div>
            </div>

            <div class="f-divider"></div>

            <div class="d-flex gap-3 flex-wrap action-row">
              <button type="submit" class="btn-save">
                <i class="bi bi-check-lg"></i>
                <?= $edit_mode ? 'Simpan Perubahan' : 'Simpan Data' ?>
              </button>
              <a href="data_spp.php" class="btn-back">
                <i class="bi bi-arrow-left"></i> Batal
              </a>
            </div>
          </form>

        </div>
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
  else document.body.classList.remove('sb-closed');
});

function toggleSelected(cb) {
  cb.closest('.kelas-item').classList.toggle('selected', cb.checked);
}
function toggleAll(state) {
  document.querySelectorAll('.kelas-item:not(.readonly) input[type="checkbox"]').forEach(cb => {
    cb.checked = state;
    toggleSelected(cb);
  });
}
function formatNominal(input) {
  let val = input.value.replace(/\D/g, '');
  input.value = val.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}
</script>
</body>
</html>