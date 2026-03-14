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

$popupStatus = "";
$popupMsg    = "";
$popupIcon   = "";

if (isset($_POST['simpan'])) {
    $peg_id         = mysqli_real_escape_string($koneksi, $_POST['peg_id']);
    $nama_p         = mysqli_real_escape_string($koneksi, $_POST['nama_lengkap']);
    $tempat_lahir   = mysqli_real_escape_string($koneksi, $_POST['tempat_lahir']);
    $tanggal_lahir  = mysqli_real_escape_string($koneksi, $_POST['tanggal_lahir']);
    $jk             = mysqli_real_escape_string($koneksi, $_POST['jk']);
    $jabatan        = mysqli_real_escape_string($koneksi, $_POST['jabatan']);
    $status_pegawai = mysqli_real_escape_string($koneksi, $_POST['status_pegawai']);
    $no_telp        = mysqli_real_escape_string($koneksi, $_POST['no_telp']);
    $alamat         = mysqli_real_escape_string($koneksi, $_POST['alamat']);
    $password       = mysqli_real_escape_string($koneksi, $_POST['password']);

    if (!empty($no_telp)) {
        if (!preg_match('/^[0-9]+$/', $no_telp)) {
            $popupStatus = "error";
            $popupMsg = "Nomor telepon hanya boleh berisi angka!";
        } elseif (!preg_match('/^08/', $no_telp)) {
            $popupStatus = "error";
            $popupMsg = "Nomor telepon harus diawali dengan <strong>08</strong>!";
        } elseif (strlen($no_telp) < 10 || strlen($no_telp) > 13) {
            $popupStatus = "error";
            $popupMsg = "Nomor telepon harus terdiri dari 10-13 digit!";
        }
    }

    $nama_foto_baru = "";
    if (!$popupStatus && isset($_FILES['foto']) && $_FILES['foto']['error'] === 0) {
        $ekstensi      = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
        $folder_tujuan = "../assets/img/profile/";
        if (!is_dir($folder_tujuan)) mkdir($folder_tujuan, 0777, true);
        $nama_foto_baru = "PGW_" . $peg_id . "." . $ekstensi;
        move_uploaded_file($_FILES['foto']['tmp_name'], $folder_tujuan . $nama_foto_baru);
    }

    if (!$popupStatus) {
        if (empty($peg_id) || empty($nama_p) || empty($tempat_lahir) || empty($tanggal_lahir) ||
            empty($jk) || empty($jabatan) || empty($password)) {
            $popupStatus = "error";
            $popupMsg    = "Data wajib belum lengkap! Mohon isi semua field yang diperlukan.";
        } else {
            $cekpeg_id = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT peg_id, nama_lengkap FROM pegawai WHERE peg_id='$peg_id'"));
            if ($cekpeg_id) {
                $popupStatus = "duplicate";
                $popupMsg    = "PEG ID <strong>" . htmlspecialchars($peg_id) . "</strong> sudah terdaftar atas nama <strong>" . htmlspecialchars($cekpeg_id['nama_lengkap']) . "</strong>!";
                $popupIcon   = "warning";
            } else {
                $jabatan_clean = trim($jabatan);
                $role = match($jabatan_clean) {
                    "Staff TU"       => "staff_tu",
                    "Bendahara"      => "bendahara",
                    "Kepala Sekolah" => "kepsek",
                    default          => "staff_tu"
                };

                mysqli_begin_transaction($koneksi);
                try {
                    mysqli_query($koneksi, "INSERT INTO users (username, password, role) VALUES ('$peg_id', '$password', '$role')");
                    $id_user_baru = mysqli_insert_id($koneksi);
                    mysqli_query($koneksi, "INSERT INTO pegawai (peg_id, nama_lengkap, tempat_lahir, tanggal_lahir, jk, jabatan, status_pegawai, no_telp, alamat, foto, id_user)
                        VALUES ('$peg_id','$nama_p','$tempat_lahir','$tanggal_lahir','$jk','$jabatan_clean','$status_pegawai','$no_telp','$alamat','$nama_foto_baru','$id_user_baru')");
                    mysqli_commit($koneksi);
                    $popupStatus = "success";
                    $popupMsg    = "Pegawai <strong>" . htmlspecialchars($nama_p) . "</strong> berhasil ditambahkan!";
                    $popupIcon   = "success";
                } catch (Exception $e) {
                    mysqli_rollback($koneksi);
                    $popupStatus = "error";
                    $popupMsg    = "Gagal menyimpan data: " . $e->getMessage();
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Tambah Pegawai | SPP MA Ma'arif</title>
    <link href="../assets/img/apple-touch-icon.png" rel="icon">
    <link href="../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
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

    /* ── FORM SPECIFIC ── */
    @keyframes shake { 0%,100%{transform:translateX(0)} 10%,30%,50%,70%,90%{transform:translateX(-10px)} 20%,40%,60%,80%{transform:translateX(10px)} }
    @keyframes fadeInUp { from{opacity:0;transform:translateY(20px)} to{opacity:1;transform:translateY(0)} }
    .card { animation: fadeInUp .6s ease-out; border-radius: 12px !important; box-shadow: 0 2px 20px rgba(26,46,74,.08) !important; border: 1.5px solid #e8eaef !important; }
    .shake-animation { animation: shake .5s; }
    .input-error { border: 2px solid #dc3545 !important; box-shadow: 0 0 0 .2rem rgba(220,53,69,.25); animation: shake .5s; }
    .required-star { color: #dc3545; font-weight: bold; margin-left: 2px; }
    .swal2-popup { border-radius: 15px; }

    /* ── FORM ACTION BUTTONS ── */
    .btn-form-action {
        display: flex; justify-content: flex-end; gap: 10px;
        padding-top: 18px; border-top: 1px solid var(--border); margin-top: 16px;
    }
    .btn-save {
        display: inline-flex; align-items: center; gap: 7px;
        padding: 9px 22px; border-radius: 10px;
        background: linear-gradient(135deg, var(--primary), var(--primary-light));
        color: #fff; font-size: .84rem; font-weight: 600;
        border: none; cursor: pointer; transition: all .2s;
        box-shadow: 0 4px 12px rgba(26,46,74,.22);
    }
    .btn-save:hover { transform: translateY(-1px); box-shadow: 0 8px 20px rgba(26,46,74,.3); color: #fff; }
    .btn-back {
        display: inline-flex; align-items: center; gap: 7px;
        padding: 9px 18px; border-radius: 10px;
        border: 1.5px solid var(--border); background: var(--surface);
        color: var(--text-muted); font-size: .84rem; font-weight: 600;
        text-decoration: none; transition: all .2s;
    }
    .btn-back:hover { border-color: var(--primary); color: var(--primary); background: #fff; }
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
    <?php
        $page        = basename($_SERVER['PHP_SELF']);
        $isMaster    = in_array($page, ['data_siswa.php','siswa_tambah.php','edit_siswa.php','data_pegawai.php','tambah_pegawai.php','data_bank.php','tambah_rekening.php','notifikasi.php','data_spp.php','form_spp.php']);
        $isTransaksi = in_array($page, ['pembayaran_tunai.php']);
        $isLaporan   = in_array($page, ['rekapitulasi.php','laporan_spp.php']);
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
                <li><a href="data_siswa.php"   class="sb-sub-item <?= in_array($page,['data_siswa.php','siswa_tambah.php','edit_siswa.php'])?'active':'' ?>">Data Siswa</a></li>
                <li><a href="data_pegawai.php" class="sb-sub-item <?= in_array($page,['data_pegawai.php','tambah_pegawai.php'])?'active':'' ?>">Data Pegawai</a></li>
                <li><a href="data_bank.php"    class="sb-sub-item <?= $page=='data_bank.php'?'active':'' ?>">Data Bank</a></li>
                <li><a href="data_spp.php"     class="sb-sub-item <?= in_array($page,['data_spp.php','form_spp.php'])?'active':'' ?>">Data SPP</a></li>
                <li><a href="notifikasi.php"   class="sb-sub-item <?= $page=='notifikasi.php'?'active':'' ?>">Notifikasi</a></li>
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
        <h1>Tambah Pegawai</h1>
        <nav><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="dashboard.php"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="data_pegawai.php">Data Pegawai</a></li>
            <li class="breadcrumb-item active">Tambah Pegawai</li>
        </ol></nav>
    </div>

    <section class="section">
        <div class="row">
            <div class="col-lg-8">
                <div class="card shadow-sm border-0" id="formCard">
                    <div class="card-body pt-3">
                        <h5 class="card-title">Form Data Pegawai</h5>

                        <form method="post" class="row g-3" enctype="multipart/form-data" id="formPegawai">

                            <div class="col-md-6">
                                <label class="form-label fw-bold small">PEG ID <span class="required-star">*</span></label>
                                <input type="text" name="peg_id" id="peg_idInput" class="form-control" required placeholder="Masukkan PEG ID">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold small">Password Login <span class="required-star">*</span></label>
                                <div class="input-group">
                                    <input type="password" name="password" id="passwordInput" class="form-control" required placeholder="Password Akun">
                                    <button class="btn btn-outline-secondary" type="button" id="togglePassword"><i class="bi bi-eye"></i></button>
                                </div>
                            </div>

                            <div class="col-12">
                                <label class="form-label fw-bold small">Nama Lengkap <span class="required-star">*</span></label>
                                <input type="text" name="nama_lengkap" id="namaInput" class="form-control" required placeholder="Nama Pegawai">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold small">Tempat Lahir <span class="required-star">*</span></label>
                                <input type="text" name="tempat_lahir" id="tempatLahirInput" class="form-control" required placeholder="Contoh: Jakarta">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold small">Tanggal Lahir <span class="required-star">*</span></label>
                                <input type="date" name="tanggal_lahir" id="tanggalLahirInput" class="form-control" required>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold small">Jenis Kelamin <span class="required-star">*</span></label>
                                <select name="jk" id="jkInput" class="form-select" required>
                                    <option value="">-- Pilih --</option>
                                    <option value="L">Laki-laki</option>
                                    <option value="P">Perempuan</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold small">Jabatan <span class="required-star">*</span></label>
                                <select name="jabatan" id="jabatanInput" class="form-select" required>
                                    <option value="">-- Pilih Jabatan --</option>
                                    <option value="Staff TU">Staff TU</option>
                                    <option value="Bendahara">Bendahara</option>
                                    <option value="Kepala Sekolah">Kepala Sekolah</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold small">Status Pegawai <span class="required-star">*</span></label>
                                <select name="status_pegawai" id="statusPegawaiInput" class="form-select" required>
                                    <option value="Aktif" selected>Aktif</option>
                                    <option value="Tidak Aktif">Tidak Aktif</option>
                                </select>
                                <small class="text-muted">Default: Aktif</small>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold small">No. WhatsApp Pegawai</label>
                                <input type="text" name="no_telp" id="noTelpInput" class="form-control"
                                    placeholder="Contoh: 08123456789" pattern="08[0-9]{8,11}"
                                    title="Nomor harus diawali 08 dan berisi 10-13 digit angka">
                                <small class="text-muted" style="font-size:.75em;"><i class="bi bi-info-circle"></i> Format: 08xxxxxxxxx (tanpa strip/spasi)</small>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold small">Foto Profil</label>
                                <input type="file" name="foto" class="form-control" accept="image/*">
                                <small class="text-muted" style="font-size:.8em;">Format: JPG, PNG. Maks 2MB.</small>
                            </div>

                            <div class="col-12">
                                <label class="form-label fw-bold small">Alamat Lengkap</label>
                                <textarea name="alamat" class="form-control" rows="3" placeholder="Masukkan alamat domisili"></textarea>
                            </div>

                            <!-- ── TOMBOL AKSI ── -->
                            <div class="col-12">
                                <div class="btn-form-action">
                                    <a href="data_pegawai.php" class="btn-back">
                                        <i class="bi bi-arrow-left"></i> Kembali
                                    </a>
                                    <button type="submit" name="simpan" class="btn-save">
                                        <i class="bi bi-download"></i> Simpan Data
                                    </button>
                                </div>
                            </div>

                        </form>
                    </div>
                </div>
            </div>

            <!-- Info Card -->
            <div class="col-lg-4">
                <div class="card shadow-sm border-0">
                    <div class="card-body pt-4">
                        <h5 class="card-title text-primary"><i class="bi bi-info-circle me-2"></i>Informasi Penting</h5>
                        <div class="alert alert-light border-start border-primary border-4" role="alert">
                            <h6 class="alert-heading fw-bold small"><i class="bi bi-exclamation-triangle-fill text-warning me-1"></i> Perhatian!</h6>
                            <p class="small mb-0">Pastikan PEG ID yang dimasukkan <strong>belum terdaftar</strong>. Password akan digunakan pegawai untuk login ke sistem.</p>
                        </div>
                        <hr>
                        <h6 class="fw-bold small mb-3"><i class="bi bi-telephone-fill text-success me-1"></i> Format Nomor Telepon:</h6>
                        <ul class="small mb-3" style="font-size:.85em;">
                            <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-1"></i><strong>Benar:</strong> <code>08123456789</code></li>
                            <li class="mb-2"><i class="bi bi-x-circle-fill text-danger me-1"></i><strong>Salah:</strong> <code>0812-3456-789</code></li>
                            <li class="mb-2"><i class="bi bi-x-circle-fill text-danger me-1"></i><strong>Salah:</strong> <code>+628123456789</code></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<footer id="footer">
    &copy; <?= date('Y') ?> &nbsp;&mdash;&nbsp; <strong>MA Ma'arif Cilageni Kadungora</strong>. All Rights Reserved.
</footer>

<script src="../assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/main.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
/* ── SIDEBAR TOGGLE ── */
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

/* ── TOGGLE PASSWORD ── */
document.querySelector('#togglePassword').addEventListener('click', function () {
    const inp = document.querySelector('#passwordInput');
    inp.type = inp.type === 'password' ? 'text' : 'password';
    this.querySelector('i').classList.toggle('bi-eye');
    this.querySelector('i').classList.toggle('bi-eye-slash');
});

/* ── VALIDASI NO TELP REAL-TIME ── */
const noTelpInput = document.getElementById('noTelpInput');
if (noTelpInput) {
    noTelpInput.addEventListener('input', function () {
        let value = this.value.replace(/\D/g, '');
        this.value = value;
        if (value.length > 0) {
            if (!value.startsWith('08') || value.length < 10 || value.length > 13) {
                this.classList.add('input-error');
            } else {
                this.classList.remove('input-error');
                this.setCustomValidity('');
            }
        } else {
            this.classList.remove('input-error');
        }
    });

    noTelpInput.addEventListener('blur', function () {
        const value = this.value.trim();
        if (value.length > 0 && !value.startsWith('08')) {
            Swal.fire({ icon:'warning', title:'Format Nomor Salah!', html:'Nomor harus diawali <strong>08</strong>.<br>Contoh: <strong>08123456789</strong>', confirmButtonColor:'#ffc107' });
            this.classList.add('input-error');
            this.focus();
        }
    });
}

/* ── POPUP HANDLER ── */
<?php if ($popupStatus): ?>
<?php if ($popupStatus === 'duplicate'): ?>
const formCard    = document.getElementById('formCard');
const peg_idInput = document.getElementById('peg_idInput');
formCard.classList.add('shake-animation');
peg_idInput.classList.add('input-error');
setTimeout(() => formCard.classList.remove('shake-animation'), 500);
Swal.fire({ icon:'warning', title:'PEG ID Sudah Terdaftar!', html:'<?= $popupMsg ?>', confirmButtonText:'OK, Saya Mengerti', confirmButtonColor:'#ffc107', allowOutsideClick:false })
    .then(() => { peg_idInput.focus(); peg_idInput.select(); });
<?php elseif ($popupStatus === 'error'): ?>
Swal.fire({ icon:'error', title:'Terjadi Kesalahan!', html:'<?= $popupMsg ?>', confirmButtonColor:'#dc3545' });
<?php elseif ($popupStatus === 'success'): ?>
Swal.fire({ icon:'success', title:'Berhasil!', html:'<?= $popupMsg ?>', confirmButtonColor:'#28a745', timer:2500 })
    .then(() => window.location.href = 'data_pegawai.php');
<?php endif; ?>
<?php endif; ?>

/* ── FORM VALIDATION ── */
document.getElementById('formPegawai').addEventListener('submit', function (e) {
    const required = ['peg_idInput','passwordInput','namaInput','tempatLahirInput','tanggalLahirInput','jkInput','jabatanInput'];
    let hasError = false;
    required.forEach(id => {
        const el = document.getElementById(id);
        if (!el.value.trim()) { el.classList.add('input-error'); hasError = true; }
        else el.classList.remove('input-error');
    });
    const noTelp = noTelpInput.value.trim();
    if (noTelp.length > 0 && !/^08[0-9]{8,11}$/.test(noTelp)) {
        hasError = true;
        noTelpInput.classList.add('input-error');
        e.preventDefault();
        Swal.fire({ icon:'warning', title:'Format Nomor Telepon Salah!', html:'Pastikan nomor diawali <strong>08</strong>, hanya angka, 10-13 digit.', confirmButtonColor:'#ffc107' });
        return false;
    }
    if (hasError) {
        e.preventDefault();
        Swal.fire({ icon:'warning', title:'Data Tidak Lengkap', text:'Mohon lengkapi semua field yang wajib diisi!', confirmButtonColor:'#ffc107' });
    }
});

document.querySelectorAll('.form-control, .form-select').forEach(el => {
    el.addEventListener('input',  () => el.classList.remove('input-error'));
    el.addEventListener('change', () => el.classList.remove('input-error'));
});
</script>
</body>
</html>