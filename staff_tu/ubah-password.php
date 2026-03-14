<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff_tu') {
    header("Location: ../auth/login.php");
    exit;
}

include "../config/koneksi.php";

$current_page = basename($_SERVER['PHP_SELF']);
$id_user = $_SESSION['id_user'];

/* ── DATA STAFF TU ── */
$query   = mysqli_query($koneksi, "SELECT p.*, u.username FROM pegawai p JOIN users u ON p.id_user=u.id_user WHERE p.id_user='$id_user' LIMIT 1");
$staff_tu = mysqli_fetch_assoc($query);

$nama        = $staff_tu['nama_lengkap'] ?? 'Staff TU';
$jabatan     = $staff_tu['jabatan']      ?? 'Staff Tata Usaha';

$foto_file   = $staff_tu['foto'] ?? '';
$foto_profil = "../assets/img/profile-img.jpg";
if (!empty($foto_file)) {
    $full_path = "../assets/img/profile/" . $foto_file;
    if (file_exists($full_path)) $foto_profil = $full_path;
}

/* ── PROSES UBAH PASSWORD ── */
$pesan_sukses = '';
$pesan_error  = '';

if (isset($_POST['ubah_password'])) {
    $password_lama    = $_POST['password_lama']    ?? '';
    $password_baru    = $_POST['password_baru']    ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';

    if (empty($password_lama) || empty($password_baru) || empty($password_confirm)) {
        $pesan_error = "Semua field password harus diisi!";
    } elseif (strlen($password_baru) < 3) {
        $pesan_error = "Password baru minimal 3 karakter!";
    } elseif ($password_baru !== $password_confirm) {
        $pesan_error = "Password baru dan konfirmasi tidak cocok!";
    } else {
        $qUser = mysqli_query($koneksi, "SELECT password FROM users WHERE id_user='$id_user'");
        $user  = mysqli_fetch_assoc($qUser);
        if ($password_lama !== $user['password']) {
            $pesan_error = "Password lama tidak sesuai!";
        } else {
            $upd = mysqli_query($koneksi, "UPDATE users SET password='$password_baru' WHERE id_user='$id_user'");
            if ($upd) $pesan_sukses = "Password berhasil diubah!";
            else      $pesan_error  = "Gagal mengubah password.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Ubah Password | SPP MA Ma'arif</title>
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

    /* ── MAIN & FOOTER ── */
    #main { transition: margin-left .28s cubic-bezier(.4,0,.2,1); margin-left: 0; padding: 76px 14px 28px; min-height: 100vh; }
    @media (min-width: 769px) { #main { margin-left: var(--sidebar-w) !important; padding: 80px 26px 28px; } }

    #footer { transition: margin-left .28s cubic-bezier(.4,0,.2,1); margin-left: 0; padding: 13px 14px; border-top: 1px solid var(--border); text-align: center; font-size: .75rem; color: var(--text-muted); background: var(--card-bg); }
    #footer strong { color: var(--primary); }
    @media (min-width: 769px) { #footer { margin-left: var(--sidebar-w) !important; padding: 15px 26px; } }

    /* ── PAGE TITLE ── */
    .pg-header { margin-bottom: 20px; }
    .pg-header h1 { font-family: 'Playfair Display', serif; font-size: 1.55rem; font-weight: 700; color: var(--primary); margin-bottom: 4px; }
    .breadcrumb { background: none; padding: 0; margin: 0; }
    .breadcrumb-item, .breadcrumb-item a { font-size: .77rem; color: var(--text-muted); text-decoration: none; }
    .breadcrumb-item a:hover { color: var(--accent); }
    .breadcrumb-item.active { color: var(--accent); font-weight: 600; }
    .breadcrumb-item + .breadcrumb-item::before { color: var(--border); }

    /* ── ANIMATIONS ── */
    @keyframes fadeUp { from { opacity:0; transform:translateY(12px); } to { opacity:1; transform:translateY(0); } }

    /* ── MOBILE ── */
    @media (max-width: 768px) {
        #header { height: 56px; padding: 0 13px; }
        #sidebar { top: 56px; }
        #main { padding: 68px 12px 24px; }
        .hd-pname, .hd-prole, .hd-profile .bi-chevron-down { display: none; }
        .hd-profile { padding: 4px; gap: 0; }
        .hd-profile img { width: 31px; height: 31px; }
        .pg-header h1 { font-size: 1.3rem; }
    }

    /* ════════════════════════════
       PASSWORD SPECIFIC
    ════════════════════════════ */
    .pw-wrapper { max-width: 560px; margin: 0 auto; }

    .pw-card { background: var(--card-bg); border: 1px solid var(--border); border-radius: 14px; box-shadow: 0 2px 14px rgba(26,46,74,.06); overflow: hidden; margin-bottom: 16px; animation: fadeUp .4s ease both; }
    .pw-card-header { background: linear-gradient(135deg, var(--primary), var(--primary-light)); padding: 24px 28px; position: relative; overflow: hidden; }
    .pw-card-header::before { content: ''; position: absolute; top: -30px; right: -30px; width: 120px; height: 120px; border-radius: 50%; background: rgba(201,168,76,.1); pointer-events: none; }
    .pw-header-icon { width: 46px; height: 46px; border-radius: 12px; background: rgba(201,168,76,.2); border: 1.5px solid rgba(201,168,76,.3); display: flex; align-items: center; justify-content: center; font-size: 1.3rem; color: var(--accent); margin-bottom: 12px; }
    .pw-card-header h2 { font-family: 'Playfair Display', serif; font-size: 1.2rem; font-weight: 700; color: #fff; margin-bottom: 3px; }
    .pw-card-header p { font-size: .79rem; color: rgba(255,255,255,.5); margin: 0; }
    .pw-card-body { padding: 24px 28px; }

    .pw-alert { display: flex; align-items: flex-start; gap: 10px; padding: 12px 15px; border-radius: 10px; margin-bottom: 20px; font-size: .82rem; animation: fadeUp .3s ease both; }
    .pw-alert.success { background: #edfaf4; border: 1px solid #86efac; color: #166534; }
    .pw-alert.error   { background: #fce7e7; border: 1px solid #fca5a5; color: #991b1b; }
    .pw-alert i { font-size: 1rem; flex-shrink: 0; margin-top: 1px; }
    .pw-alert span { font-weight: 700; }

    .pw-field { margin-bottom: 18px; }
    .pw-label { display: block; font-size: .73rem; font-weight: 700; color: var(--text-muted); margin-bottom: 6px; text-transform: uppercase; letter-spacing: .3px; }
    .pw-input-wrap { display: flex; border: 1.5px solid var(--border); border-radius: 9px; overflow: hidden; transition: border-color .18s, box-shadow .18s; background: #fff; }
    .pw-input-wrap:focus-within { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(26,46,74,.08); }
    .pw-input-prefix { display: flex; align-items: center; padding: 0 12px; background: var(--surface); border-right: 1.5px solid var(--border); color: var(--text-muted); font-size: .95rem; flex-shrink: 0; }
    .pw-input { flex: 1; border: none; outline: none; padding: 10px 12px; font-size: .85rem; font-family: 'Plus Jakarta Sans', sans-serif; color: var(--text-main); background: transparent; min-width: 0; }
    .pw-toggle { display: flex; align-items: center; padding: 0 12px; background: transparent; border: none; cursor: pointer; color: var(--text-muted); font-size: .9rem; transition: color .15s; flex-shrink: 0; }
    .pw-toggle:hover { color: var(--primary); }

    .strength-wrap { margin-top: 7px; }
    .strength-bar { height: 4px; background: var(--border); border-radius: 4px; overflow: hidden; margin-bottom: 4px; }
    .strength-fill { height: 100%; width: 0; border-radius: 4px; transition: width .3s, background-color .3s; }
    .strength-label { font-size: .72rem; font-weight: 600; }

    .pw-divider { height: 1px; background: var(--border); margin: 20px 0; }
    .pw-actions { display: flex; gap: 10px; flex-wrap: wrap; }
    .btn-save { flex: 1; display: inline-flex; align-items: center; justify-content: center; gap: 7px; padding: 10px 18px; border-radius: 9px; background: var(--primary); color: #fff; font-weight: 700; font-size: .83rem; border: none; cursor: pointer; transition: all .2s; box-shadow: 0 4px 14px rgba(26,46,74,.22); font-family: 'Plus Jakarta Sans', sans-serif; }
    .btn-save:hover { background: var(--primary-light); box-shadow: 0 6px 20px rgba(26,46,74,.32); }
    .btn-back { display: inline-flex; align-items: center; gap: 7px; padding: 10px 18px; border-radius: 9px; background: var(--surface); color: var(--text-muted); border: 1.5px solid var(--border); font-weight: 600; font-size: .83rem; text-decoration: none; transition: all .2s; font-family: 'Plus Jakarta Sans', sans-serif; }
    .btn-back:hover { border-color: var(--primary); color: var(--primary); background: #fff; }

    .tips-card { background: linear-gradient(135deg, #eff6ff, #f0fdf4); border: 1px solid #bfdbfe; border-radius: 12px; padding: 16px 18px; animation: fadeUp .4s .08s ease both; }
    .tips-title { display: flex; align-items: center; gap: 7px; font-size: .8rem; font-weight: 700; color: #1d4ed8; margin-bottom: 10px; }
    .tips-list { list-style: none; }
    .tips-list li { display: flex; align-items: flex-start; gap: 7px; font-size: .78rem; color: #374151; margin-bottom: 6px; line-height: 1.55; }
    .tips-list li:last-child { margin-bottom: 0; }
    .tips-list li::before { content: ''; width: 5px; height: 5px; border-radius: 50%; background: #3b82f6; flex-shrink: 0; margin-top: 6px; }

    @media (max-width: 768px) {
        .pw-card-body { padding: 18px; }
        .pw-card-header { padding: 20px 18px; }
        .pw-actions { flex-direction: column-reverse; }
        .btn-save, .btn-back { flex: none; width: 100%; justify-content: center; }
    }
    </style>
</head>
<body>

<!-- HEADER -->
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
                <img src="<?= $foto_profil ?>" alt="<?= htmlspecialchars($nama) ?>">
                <div>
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

<!-- OVERLAY -->
<div class="sb-overlay" id="sidebarOverlay"></div>

<!-- SIDEBAR -->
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
            <?php $mMaster = in_array($current_page,['data_siswa.php','data_pegawai.php','data_bank.php','notifikasi.php']); ?>
            <a class="sb-link <?= $mMaster?'open':'' ?>" data-bs-toggle="collapse" data-bs-target="#sub-master" aria-expanded="<?= $mMaster?'true':'false' ?>">
                <i class="bi bi-database"></i> Master Data <i class="bi bi-chevron-down chev"></i>
            </a>
            <ul class="sb-sub collapse <?= $mMaster?'show':'' ?>" id="sub-master">
                <li><a href="data_siswa.php"   class="sb-sub-item <?= $current_page=='data_siswa.php'?'active':'' ?>">Data Siswa</a></li>
                <li><a href="data_pegawai.php" class="sb-sub-item <?= $current_page=='data_pegawai.php'?'active':'' ?>">Data Pegawai</a></li>
                <li><a href="data_bank.php"    class="sb-sub-item <?= $current_page=='data_bank.php'?'active':'' ?>">Data Bank</a></li>
                <li><a href="notifikasi.php"   class="sb-sub-item <?= $current_page=='notifikasi.php'?'active':'' ?>">Notifikasi</a></li>
            </ul>
        </li>
        <li>
            <?php $mTrx = ($current_page=='pembayaran_tunai.php'); ?>
            <a class="sb-link <?= $mTrx?'open':'' ?>" data-bs-toggle="collapse" data-bs-target="#sub-trx" aria-expanded="<?= $mTrx?'true':'false' ?>">
                <i class="bi bi-wallet2"></i> Transaksi <i class="bi bi-chevron-down chev"></i>
            </a>
            <ul class="sb-sub collapse <?= $mTrx?'show':'' ?>" id="sub-trx">
                <li><a href="pembayaran_tunai.php" class="sb-sub-item <?= $current_page=='pembayaran_tunai.php'?'active':'' ?>">Pembayaran Tunai</a></li>
            </ul>
        </li>
        <li>
            <?php $mLap = in_array($current_page,['rekapitulasi.php','laporan_spp.php']); ?>
            <a class="sb-link <?= $mLap?'open':'' ?>" data-bs-toggle="collapse" data-bs-target="#sub-laporan" aria-expanded="<?= $mLap?'true':'false' ?>">
                <i class="bi bi-file-earmark-text"></i> Laporan <i class="bi bi-chevron-down chev"></i>
            </a>
            <ul class="sb-sub collapse <?= $mLap?'show':'' ?>" id="sub-laporan">
                <li><a href="rekapitulasi.php" class="sb-sub-item <?= $current_page=='rekapitulasi.php'?'active':'' ?>">Rekap SPP</a></li>
            </ul>
        </li>
    </ul>
</aside>

<!-- MAIN -->
<main id="main">
    <div class="pg-header">
        <h1>Ubah Password</h1>
        <nav><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="dashboard.php"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item active">Ubah Password</li>
        </ol></nav>
    </div>

    <div class="pw-wrapper">

        <?php if (!empty($pesan_sukses)): ?>
        <div class="pw-alert success">
            <i class="bi bi-check-circle-fill"></i>
            <div><span>Berhasil!</span> <?= htmlspecialchars($pesan_sukses) ?></div>
        </div>
        <?php endif; ?>
        <?php if (!empty($pesan_error)): ?>
        <div class="pw-alert error">
            <i class="bi bi-exclamation-circle-fill"></i>
            <div><span>Gagal!</span> <?= htmlspecialchars($pesan_error) ?></div>
        </div>
        <?php endif; ?>

        <div class="pw-card">
            <div class="pw-card-header">
                <div class="pw-header-icon"><i class="bi bi-shield-lock-fill"></i></div>
                <h2>Keamanan Akun</h2>
                <p>Perbarui password Anda secara berkala untuk menjaga keamanan akun</p>
            </div>
            <div class="pw-card-body">
                <form method="POST" id="formPassword">

                    <div class="pw-field">
                        <label class="pw-label">Password Lama</label>
                        <div class="pw-input-wrap">
                            <span class="pw-input-prefix"><i class="bi bi-lock"></i></span>
                            <input type="password" name="password_lama" class="pw-input" placeholder="Masukkan password lama" required autocomplete="current-password">
                            <button type="button" class="pw-toggle" onclick="togglePw(this)"><i class="bi bi-eye"></i></button>
                        </div>
                    </div>

                    <div class="pw-field">
                        <label class="pw-label">Password Baru</label>
                        <div class="pw-input-wrap">
                            <span class="pw-input-prefix"><i class="bi bi-key"></i></span>
                            <input type="password" name="password_baru" id="passwordBaru" class="pw-input" placeholder="Masukkan password baru" required autocomplete="new-password" oninput="checkStrength(this.value)">
                            <button type="button" class="pw-toggle" onclick="togglePw(this)"><i class="bi bi-eye"></i></button>
                        </div>
                        <div class="strength-wrap">
                            <div class="strength-bar"><div class="strength-fill" id="strengthFill"></div></div>
                            <div class="strength-label" id="strengthLabel"></div>
                        </div>
                    </div>

                    <div class="pw-field">
                        <label class="pw-label">Konfirmasi Password Baru</label>
                        <div class="pw-input-wrap" id="confirmWrap">
                            <span class="pw-input-prefix"><i class="bi bi-key-fill"></i></span>
                            <input type="password" name="password_confirm" id="passwordConfirm" class="pw-input" placeholder="Ulangi password baru" required autocomplete="new-password" oninput="checkMatch()">
                            <button type="button" class="pw-toggle" onclick="togglePw(this)"><i class="bi bi-eye"></i></button>
                        </div>
                        <div style="font-size:.73rem; margin-top:5px; font-weight:600;" id="matchLabel"></div>
                    </div>

                    <div class="pw-divider"></div>

                    <div class="pw-actions">
                        <a href="dashboard.php" class="btn-back"><i class="bi bi-arrow-left"></i> Kembali</a>
                        <button type="submit" name="ubah_password" class="btn-save"><i class="bi bi-shield-check"></i> Simpan Password</button>
                    </div>

                </form>
            </div>
        </div>

        <div class="tips-card">
            <div class="tips-title"><i class="bi bi-lightbulb-fill"></i> Tips Keamanan Password</div>
            <ul class="tips-list">
                <li>Gunakan kombinasi huruf besar, kecil, angka, dan simbol</li>
                <li>Hindari menggunakan informasi pribadi seperti tanggal lahir atau nama</li>
                <li>Jangan gunakan password yang sama untuk banyak akun</li>
                <li>Ubah password secara berkala setiap 1–3 bulan sekali</li>
            </ul>
        </div>

    </div>
</main>

<footer id="footer">
    &copy; <?= date('Y') ?> &nbsp;&mdash;&nbsp; <strong>MA Ma'arif Cilageni Kadungora</strong>. All Rights Reserved.
</footer>

<script src="../assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/main.js"></script>
<script>
// ── SIDEBAR TOGGLE ──
const toggleBtn = document.getElementById('toggleSidebar');
const overlay   = document.getElementById('sidebarOverlay');
const MOBILE    = () => window.innerWidth <= 768;

(function initSidebar() {
    if (!MOBILE() && localStorage.getItem('sb_closed') === '1') {
        document.body.classList.add('sb-closed');
    }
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

// ── PASSWORD ──
function togglePw(btn) {
    const input = btn.closest('.pw-input-wrap').querySelector('.pw-input');
    const icon  = btn.querySelector('i');
    input.type === 'password'
        ? (input.type = 'text',     icon.classList.replace('bi-eye','bi-eye-slash'))
        : (input.type = 'password', icon.classList.replace('bi-eye-slash','bi-eye'));
}

function checkStrength(val) {
    const fill  = document.getElementById('strengthFill');
    const label = document.getElementById('strengthLabel');
    let s = 0;
    if (val.length >= 3) s += 25;
    if (val.length >= 6) s += 25;
    if (/[a-z]/.test(val) && /[A-Z]/.test(val)) s += 25;
    if (/[0-9]/.test(val)) s += 25;
    const map = { 0:['',''], 25:['Sangat Lemah','#e74c6b'], 50:['Lemah','#f59e0b'], 75:['Sedang','#3b9ede'], 100:['Kuat','#2dbd6e'] };
    const [txt, clr] = map[s] || ['',''];
    fill.style.width = s + '%';
    fill.style.backgroundColor = clr;
    label.textContent = txt;
    label.style.color = clr;
    checkMatch();
}

function checkMatch() {
    const baru    = document.getElementById('passwordBaru').value;
    const confirm = document.getElementById('passwordConfirm').value;
    const wrap    = document.getElementById('confirmWrap');
    const label   = document.getElementById('matchLabel');
    if (!confirm) { wrap.style.borderColor = ''; label.textContent = ''; return; }
    if (baru === confirm) {
        wrap.style.borderColor = '#2dbd6e'; label.style.color = '#166534'; label.textContent = '✓ Password cocok';
    } else {
        wrap.style.borderColor = '#e74c6b'; label.style.color = '#991b1b'; label.textContent = '✗ Password tidak cocok';
    }
}
</script>
</body>
</html>