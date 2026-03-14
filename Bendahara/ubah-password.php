<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'bendahara') {
    header("Location: ../auth/login.php");
    exit;
}

include "../config/koneksi.php";

$current_page = basename($_SERVER['PHP_SELF']);
$aktifTransaksi = in_array($current_page, ['pembayaran_tunai.php', 'verifikasi.php']);
$aktifLaporan   = in_array($current_page, ['monitoring_pembayaran.php', 'laporan_spp.php', 'lapTunggakan.php']);

$id_user = $_SESSION['id_user'];

/* ── DATA BENDAHARA ── */
$query    = mysqli_query($koneksi, "SELECT p.*, u.username FROM pegawai p JOIN users u ON p.id_user=u.id_user WHERE p.id_user='$id_user' LIMIT 1");
$bendahara = mysqli_fetch_assoc($query);
if (!$bendahara) die("Data bendahara tidak ditemukan");

$nama        = $bendahara['nama_lengkap'];
$jabatan     = $bendahara['jabatan'] ?? 'Bendahara';
$foto_profil = !empty($bendahara['foto']) ? "../assets/img/profile/" . $bendahara['foto'] : "../assets/img/profile-img.jpg";

/* ── NOTIFIKASI ── */
$jumlahNotif        = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS jumlah FROM pembayaran WHERE status='MENUNGGU'"))['jumlah'] ?? 0;
$jumlahLunasHariIni = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS jumlah FROM pembayaran WHERE status='LUNAS' AND DATE(tanggal)=CURDATE()"))['jumlah'] ?? 0;
$totalNotifikasi    = $jumlahNotif + $jumlahLunasHariIni;
$countBayar         = $jumlahNotif;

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
            else       $pesan_error  = "Gagal mengubah password: " . mysqli_error($koneksi);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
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
    *{box-sizing:border-box;margin:0;padding:0;}
    body{font-family:'Plus Jakarta Sans',sans-serif;background:var(--surface);color:var(--text-main);}

    /* ═══════════════════════════════
       HEADER
    ═══════════════════════════════ */
    #header{background:var(--primary)!important;border-bottom:1px solid rgba(201,168,76,.2);box-shadow:0 2px 18px rgba(10,20,40,.4);height:62px;padding:0 22px;position:fixed;top:0;left:0;right:0;z-index:1000;display:flex;align-items:center;justify-content:space-between;}
    .hd-left{display:flex;align-items:center;gap:10px;}
    .hd-toggle{color:rgba(255,255,255,.65);font-size:1.35rem;cursor:pointer;transition:color .2s;}
    .hd-toggle:hover{color:var(--accent);}
    .hd-right{display:flex;align-items:center;gap:16px;}

    /* Bell: tanpa card */
    .hd-notif-btn{position:relative;display:flex;align-items:center;justify-content:center;color:rgba(255,255,255,.8);font-size:1.25rem;cursor:pointer;transition:color .2s;}
    .hd-notif-btn:hover{color:var(--accent);}
    .hd-notif-count{position:absolute;top:-6px;right:-7px;min-width:18px;height:18px;border-radius:9px;background:var(--success);color:#fff;font-size:.64rem;font-weight:800;display:flex;align-items:center;justify-content:center;padding:0 4px;border:2px solid var(--primary);}
    .hd-notif-count.warning{background:var(--accent);}
    .hd-notif-count.danger{background:var(--danger);}

    /* Dropdown notif */
    .notif-dropdown{min-width:300px;border:1px solid var(--border);border-radius:13px;box-shadow:0 10px 36px rgba(26,46,74,.16);padding:0;margin-top:8px!important;overflow:hidden;}
    .notif-dd-head{padding:12px 16px;border-bottom:1px solid var(--border);font-size:.82rem;font-weight:700;color:var(--primary);background:var(--surface);display:flex;align-items:center;justify-content:space-between;}
    .notif-dd-head a{font-size:.75rem;color:var(--info);text-decoration:none;font-weight:600;}
    .notif-item{display:flex;align-items:flex-start;gap:11px;padding:11px 16px;border-bottom:1px solid var(--border);transition:background .15s;}
    .notif-item:hover{background:var(--surface);}
    .notif-item-icon{width:34px;height:34px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:.95rem;flex-shrink:0;}
    .notif-item-icon.warn{background:#fef9ec;color:var(--accent);}
    .notif-item-icon.ok{background:#edfaf4;color:var(--success);}
    .notif-item-text h5{font-size:.82rem;font-weight:700;color:var(--text-main);margin-bottom:2px;}
    .notif-item-text p{font-size:.75rem;color:var(--text-muted);margin:0;}
    .notif-dd-footer{padding:10px 16px;border-top:1px solid var(--border);text-align:center;background:var(--surface);}
    .notif-dd-footer a{font-size:.79rem;color:var(--info);text-decoration:none;font-weight:600;}
    .notif-empty{padding:20px 16px;text-align:center;font-size:.82rem;color:var(--text-muted);}

    /* Profil: tanpa card — foto PERSEGI */
    .hd-profile{display:flex;align-items:center;gap:9px;cursor:pointer;text-decoration:none;transition:opacity .2s;}
    .hd-profile:hover{opacity:.8;}
    .hd-profile img{
        width:36px;
        height:36px;
        border-radius:6px;        /* ← PERSEGI dengan sudut sedikit rounded */
        object-fit:cover;
        border:2px solid var(--accent);
    }
    .hd-pname{font-size:.81rem;font-weight:600;color:#fff;line-height:1.3;}
    .hd-prole{font-size:.7rem;color:rgba(255,255,255,.55);}
    .hd-profile .bi-chevron-down{color:rgba(255,255,255,.5);font-size:.72rem;}

    /* Dropdown profil */
    .dd-profile-menu{min-width:210px;border:1px solid var(--border);border-radius:13px;box-shadow:0 10px 36px rgba(26,46,74,.16);padding:8px;margin-top:8px!important;}
    .dd-profile-menu .dd-head{padding:10px 11px 13px;border-bottom:1px solid var(--border);margin-bottom:5px;}
    .dd-profile-menu .dd-head h6{font-size:.87rem;font-weight:700;color:var(--primary);margin-bottom:2px;}
    .dd-profile-menu .dd-head span{font-size:.74rem;color:var(--text-muted);}
    .dd-profile-menu .dropdown-item{border-radius:8px;padding:8px 11px;font-size:.82rem;font-weight:500;color:var(--text-main);display:flex;align-items:center;gap:9px;transition:all .15s;}
    .dd-profile-menu .dropdown-item:hover{background:var(--surface);}
    .dd-profile-menu .dropdown-item.dd-danger{color:var(--danger);}
    .dd-profile-menu .dropdown-item.dd-danger:hover{background:#fff0f3;}

    /* ═══════════════════════════════
       SIDEBAR — logo di atas, bg putih
    ═══════════════════════════════ */
    #sidebar{width:var(--sidebar-w);position:fixed;top:62px;left:0;bottom:0;background:var(--card-bg);border-right:1px solid var(--border);overflow-y:auto;transition:transform .3s;z-index:900;display:flex;flex-direction:column;}
    #sidebar::-webkit-scrollbar{width:3px;}
    #sidebar::-webkit-scrollbar-thumb{background:var(--border);border-radius:4px;}

    /* Brand/logo area */
    .sb-brand{display:flex;flex-direction:column;align-items:center;padding:24px 16px 20px;text-align:center;}
    .sb-brand img{width:72px;height:72px;object-fit:contain;margin-bottom:12px;}
    .sb-brand-name{font-family:'Playfair Display',serif;font-size:1rem;font-weight:700;color:var(--primary);line-height:1.3;margin-bottom:3px;}
    .sb-brand-name em{color:var(--accent);font-style:normal;}
    .sb-brand-sub{font-size:.72rem;color:var(--text-muted);font-weight:500;}

    /* Nav */
    .sb-nav-wrap{padding:14px 11px;flex:1;}
    .sb-label{font-size:.67rem;font-weight:700;letter-spacing:1.3px;text-transform:uppercase;color:var(--text-muted);padding:13px 10px 5px;}
    .sb-nav{list-style:none;}
    .sb-link{display:flex;align-items:center;gap:9px;padding:9px 11px;border-radius:10px;font-size:.83rem;font-weight:500;color:var(--text-muted);text-decoration:none;transition:all .2s;margin-bottom:2px;cursor:pointer;}
    .sb-link i{font-size:1.05rem;min-width:19px;}
    .sb-link:hover{background:var(--surface);color:var(--primary);}
    .sb-link.active,.sb-link.open{background:linear-gradient(135deg,var(--primary),var(--primary-light));color:#fff!important;box-shadow:0 4px 14px rgba(26,46,74,.22);}
    .sb-link .chev{margin-left:auto;font-size:.72rem;transition:transform .2s;}
    .sb-link[aria-expanded="true"] .chev{transform:rotate(180deg);}
    .sb-sub{list-style:none;padding:3px 0 3px 31px;}
    .sb-sub-item{display:flex;align-items:center;gap:7px;padding:6px 11px;border-radius:8px;font-size:.81rem;font-weight:500;color:var(--text-muted);text-decoration:none;transition:all .15s;margin-bottom:1px;}
    .sb-sub-item::before{content:'';width:5px;height:5px;border-radius:50%;background:var(--border);flex-shrink:0;transition:background .15s;}
    .sb-sub-item:hover{color:var(--primary);background:var(--surface);}
    .sb-sub-item:hover::before{background:var(--primary);}
    .sb-sub-item.active{color:var(--accent);font-weight:700;}
    .sb-sub-item.active::before{background:var(--accent);}
    .sb-badge{margin-left:auto;background:var(--danger);color:#fff;font-size:.65rem;font-weight:800;padding:1px 6px;border-radius:10px;flex-shrink:0;}

    /* ═══════════════════════════════
       MAIN
    ═══════════════════════════════ */
    #main{margin-left:var(--sidebar-w);padding:82px 28px 28px;min-height:100vh;}
    .pg-header{margin-bottom:24px;}
    .pg-header h1{font-family:'Playfair Display',serif;font-size:1.7rem;font-weight:700;color:var(--primary);margin-bottom:4px;}
    .breadcrumb{background:none;padding:0;margin:0;}
    .breadcrumb-item,.breadcrumb-item a{font-size:.79rem;color:var(--text-muted);text-decoration:none;}
    .breadcrumb-item a:hover{color:var(--accent);}
    .breadcrumb-item.active{color:var(--accent);font-weight:600;}
    .breadcrumb-item+.breadcrumb-item::before{color:var(--border);}

    /* PASSWORD CARD */
    .pw-card{background:var(--card-bg);border:1px solid var(--border);border-radius:16px;box-shadow:0 2px 14px rgba(26,46,74,.06);padding:32px;animation:fadeUp .4s ease both;max-width:560px;margin:0 auto;}
    .pw-card-title{font-family:'Playfair Display',serif;font-size:1.05rem;font-weight:700;color:var(--primary);display:flex;align-items:center;gap:9px;margin-bottom:24px;padding-bottom:16px;border-bottom:1px solid var(--border);}

    /* FORM FIELDS */
    .pw-group{margin-bottom:20px;}
    .pw-label{font-size:.74rem;font-weight:700;color:var(--text-muted);margin-bottom:6px;text-transform:uppercase;letter-spacing:.5px;display:block;}
    .pw-input-wrap{position:relative;}
    .pw-input{border:1.5px solid var(--border);border-radius:9px;height:44px;font-size:.85rem;color:var(--text-main);padding:0 44px 0 13px;font-family:'Plus Jakarta Sans',sans-serif;background:#fff;width:100%;transition:all .18s;outline:none;}
    .pw-input:focus{border-color:var(--primary);box-shadow:0 0 0 3px rgba(26,46,74,.1);}
    .pw-input.is-error{border-color:var(--danger);}
    .pw-eye{position:absolute;right:13px;top:50%;transform:translateY(-50%);cursor:pointer;color:var(--text-muted);background:none;border:none;font-size:1rem;transition:color .15s;padding:0;}
    .pw-eye:hover{color:var(--primary);}

    /* STRENGTH METER */
    .strength-wrap{margin-top:7px;}
    .strength-bar{height:4px;background:var(--border);border-radius:3px;overflow:hidden;}
    .strength-fill{height:100%;width:0%;border-radius:3px;transition:width .3s,background-color .3s;}
    .strength-lbl{font-size:.72rem;font-weight:600;margin-top:4px;}

    /* ALERT */
    .pw-alert{border-radius:10px;padding:12px 16px;margin-bottom:22px;font-size:.83rem;display:flex;align-items:flex-start;gap:10px;}
    .pw-alert.success{background:#edfaf4;border:1px solid #86efac;color:#166534;}
    .pw-alert.error{background:#fff0f3;border:1px solid #fca5bc;color:#9b1c3a;}
    .pw-alert i{font-size:1rem;flex-shrink:0;margin-top:1px;}

    /* TIPS */
    .pw-tips{background:var(--surface);border:1px solid var(--border);border-radius:10px;padding:14px 16px;margin-top:22px;}
    .pw-tips-title{font-size:.78rem;font-weight:700;color:var(--primary);margin-bottom:8px;display:flex;align-items:center;gap:7px;}
    .pw-tips ul{list-style:none;padding:0;margin:0;}
    .pw-tips ul li{font-size:.77rem;color:var(--text-muted);padding:3px 0;display:flex;align-items:flex-start;gap:7px;}
    .pw-tips ul li::before{content:'•';color:var(--accent);font-weight:700;flex-shrink:0;}

    /* BUTTONS */
    .btn-pw{display:inline-flex;align-items:center;justify-content:center;gap:7px;height:42px;padding:0 24px;border-radius:9px;font-size:.83rem;font-weight:700;cursor:pointer;transition:all .2s;border:1.5px solid transparent;text-decoration:none;white-space:nowrap;}
    .btn-pw-back{background:var(--surface);border-color:var(--border);color:var(--text-muted);}
    .btn-pw-back:hover{border-color:var(--primary);color:var(--primary);background:#fff;}
    .btn-pw-save{background:var(--primary);border-color:var(--primary);color:#fff;}
    .btn-pw-save:hover{background:var(--primary-light);box-shadow:0 3px 10px rgba(26,46,74,.3);}
    .btn-pw-save:disabled{opacity:.65;cursor:not-allowed;}

    #footer{margin-left:var(--sidebar-w);padding:16px 28px;border-top:1px solid var(--border);text-align:center;font-size:.77rem;color:var(--text-muted);background:var(--card-bg);}
    #footer strong{color:var(--primary);}
    body.sb-closed #sidebar{transform:translateX(-100%);}
    body.sb-closed #main{margin-left:0;}
    body.sb-closed #footer{margin-left:0;}
    @media(max-width:768px){
        #sidebar{transform:translateX(-100%);}
        body.sb-open #sidebar{transform:translateX(0);}
        #main,#footer{margin-left:0;padding-left:14px;padding-right:14px;}
    }
    @keyframes fadeUp{from{opacity:0;transform:translateY(14px)}to{opacity:1;transform:translateY(0)}}
    @keyframes pulse{0%,100%{transform:scale(1)}50%{transform:scale(1.15)}}
    .pulse-anim{animation:pulse 1.5s infinite;}
    </style>
</head>
<body>

<!-- HEADER -->
<header id="header">
    <div class="hd-left">
        <i class="bi bi-list hd-toggle" id="toggleSidebar"></i>
    </div>
    <div class="hd-right">

        <!-- Bell: tanpa card/box -->
        <div class="dropdown">
            <div class="hd-notif-btn" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="bi bi-bell<?= $jumlahNotif > 0 ? '-fill' : '' ?>"></i>
                <?php if ($totalNotifikasi > 0): ?>
                    <span class="hd-notif-count <?= $jumlahNotif > 5 ? 'pulse-anim danger' : ($jumlahNotif > 0 ? 'warning' : '') ?>"><?= $totalNotifikasi ?></span>
                <?php endif; ?>
            </div>
            <ul class="dropdown-menu dropdown-menu-end notif-dropdown">
                <li><div class="notif-dd-head"><span><?= $jumlahNotif > 0 ? $jumlahNotif.' permintaan baru' : 'Notifikasi' ?></span><?php if ($jumlahNotif > 0): ?><a href="verifikasi.php">Lihat Semua</a><?php endif; ?></div></li>
                <?php
                if ($jumlahNotif > 0) { $q3=mysqli_query($koneksi,"SELECT p.*,s.nama_lengkap FROM pembayaran p JOIN siswa s ON p.id_siswa=s.id_siswa WHERE p.status='MENUNGGU' ORDER BY p.tanggal DESC LIMIT 3"); while($n=mysqli_fetch_assoc($q3)): ?>
                <li><div class="notif-item"><div class="notif-item-icon warn"><i class="bi bi-clock-fill"></i></div><div class="notif-item-text"><h5><?= htmlspecialchars($n['nama_lengkap']) ?></h5><p>Menunggu verifikasi &mdash; <?= date('d M H:i',strtotime($n['tanggal'])) ?></p></div></div></li>
                <?php endwhile; }
                if ($jumlahLunasHariIni > 0) { $q4=mysqli_query($koneksi,"SELECT p.*,s.nama_lengkap FROM pembayaran p JOIN siswa s ON p.id_siswa=s.id_siswa WHERE p.status='LUNAS' AND DATE(p.tanggal)=CURDATE() ORDER BY p.tanggal DESC LIMIT 3"); while($l=mysqli_fetch_assoc($q4)): ?>
                <li><div class="notif-item"><div class="notif-item-icon ok"><i class="bi bi-check-circle-fill"></i></div><div class="notif-item-text"><h5><?= htmlspecialchars($l['nama_lengkap']) ?></h5><p>Lunas Rp <?= number_format($l['jumlah_bayar'],0,',','.') ?> &mdash; <?= date('d M H:i',strtotime($l['tanggal'])) ?></p></div></div></li>
                <?php endwhile; }
                if ($jumlahNotif==0 && $jumlahLunasHariIni==0): ?><li><div class="notif-empty"><i class="bi bi-bell-slash" style="font-size:1.4rem;display:block;margin-bottom:6px;"></i>Tidak ada notifikasi</div></li><?php endif; ?>
                <li><div class="notif-dd-footer"><a href="verifikasi.php">Tampilkan semua permintaan</a></div></li>
            </ul>
        </div>

        <!-- Profil: foto PERSEGI -->
        <div class="dropdown">
            <a class="hd-profile" href="#" data-bs-toggle="dropdown" aria-expanded="false">
                <img src="<?= $foto_profil ?>" alt="">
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

<!-- SIDEBAR: logo sekolah di atas, bg putih, tanpa card/garis -->
<aside id="sidebar">
    <div class="sb-brand">
        <img src="../assets/img/logo-ma.png" alt="Logo MA Ma'arif">
        <div class="sb-brand-name">SPP <em>MA Ma'arif</em></div>
        <div class="sb-brand-sub">Sistem Pembayaran SPP</div>
    </div>
    <div class="sb-nav-wrap">
        <ul class="sb-nav">
            <li class="sb-label">Menu Utama</li>
            <li><a href="dashboard.php" class="sb-link"><i class="bi bi-grid-1x2"></i> Dashboard</a></li>
            <li>
                <a class="sb-link <?= $aktifTransaksi?'open':'' ?>" data-bs-toggle="collapse" data-bs-target="#sub-trx" aria-expanded="<?= $aktifTransaksi?'true':'false' ?>">
                    <i class="bi bi-wallet2"></i> Transaksi <i class="bi bi-chevron-down chev"></i>
                </a>
                <ul class="sb-sub collapse <?= $aktifTransaksi?'show':'' ?>" id="sub-trx">
                    <li><a href="pembayaran_tunai.php" class="sb-sub-item">Pembayaran Tunai</a></li>
                    <li>
                        <a href="verifikasi.php" class="sb-sub-item" style="justify-content:space-between;flex-wrap:nowrap;">
                            <span style="flex:1;min-width:0;overflow:hidden;white-space:nowrap;text-overflow:ellipsis;">Verifikasi Pembayaran</span>
                            <?php if ($countBayar > 0): ?><span class="sb-badge"><?= $countBayar ?></span><?php endif; ?>
                        </a>
                    </li>
                </ul>
            </li>
            <li>
                <a class="sb-link <?= $aktifLaporan?'open':'' ?>" data-bs-toggle="collapse" data-bs-target="#sub-lap" aria-expanded="<?= $aktifLaporan?'true':'false' ?>">
                    <i class="bi bi-file-earmark-bar-graph"></i> Laporan <i class="bi bi-chevron-down chev"></i>
                </a>
                <ul class="sb-sub collapse <?= $aktifLaporan?'show':'' ?>" id="sub-lap">
                    <li><a href="monitoring_pembayaran.php" class="sb-sub-item <?= $current_page=='monitoring_pembayaran.php'?'active':'' ?>">Rekap Pembayaran</a></li>
                    <li><a href="laporan_spp.php"           class="sb-sub-item <?= $current_page=='laporan_spp.php'?'active':'' ?>">Laporan Lunas</a></li>
                    <li><a href="lapTunggakan.php"          class="sb-sub-item <?= $current_page=='lapTunggakan.php'?'active':'' ?>">Laporan Tunggakan</a></li>
                </ul>
            </li>
        </ul>
    </div>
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

    <div class="pw-card">
        <div class="pw-card-title">
            <i class="bi bi-shield-lock-fill" style="color:var(--info);font-size:1.1rem;"></i>
            Ubah Password Akun
        </div>

        <?php if (!empty($pesan_sukses)): ?>
        <div class="pw-alert success">
            <i class="bi bi-check-circle-fill"></i>
            <span><?= htmlspecialchars($pesan_sukses) ?></span>
        </div>
        <?php endif; ?>
        <?php if (!empty($pesan_error)): ?>
        <div class="pw-alert error">
            <i class="bi bi-exclamation-circle-fill"></i>
            <span><?= htmlspecialchars($pesan_error) ?></span>
        </div>
        <?php endif; ?>

        <form method="POST" onsubmit="return onBeforeSubmit()">

            <!-- Password Lama -->
            <div class="pw-group">
                <label class="pw-label">Password Lama</label>
                <div class="pw-input-wrap">
                    <input type="password" name="password_lama" class="pw-input" placeholder="Masukkan password lama" required>
                    <button type="button" class="pw-eye" onclick="togglePw(this)"><i class="bi bi-eye"></i></button>
                </div>
            </div>

            <!-- Password Baru -->
            <div class="pw-group">
                <label class="pw-label">Password Baru</label>
                <div class="pw-input-wrap">
                    <input type="password" name="password_baru" id="pwBaru" class="pw-input" placeholder="Masukkan password baru" oninput="checkStrength(this.value)" required>
                    <button type="button" class="pw-eye" onclick="togglePw(this)"><i class="bi bi-eye"></i></button>
                </div>
                <div class="strength-wrap">
                    <div class="strength-bar"><div class="strength-fill" id="strengthFill"></div></div>
                    <div class="strength-lbl" id="strengthLbl"></div>
                </div>
            </div>

            <!-- Konfirmasi Password -->
            <div class="pw-group">
                <label class="pw-label">Konfirmasi Password Baru</label>
                <div class="pw-input-wrap">
                    <input type="password" name="password_confirm" id="pwConfirm" class="pw-input" placeholder="Ulangi password baru" oninput="checkMatch()" required>
                    <button type="button" class="pw-eye" onclick="togglePw(this)"><i class="bi bi-eye"></i></button>
                </div>
                <div class="strength-lbl" id="matchLbl"></div>
            </div>

            <!-- Tombol -->
            <div class="d-flex gap-2 justify-content-end mt-3 pt-3" style="border-top:1px solid var(--border);">
                <a href="dashboard.php" class="btn-pw btn-pw-back"><i class="bi bi-arrow-left"></i> Kembali</a>
                <button type="submit" name="ubah_password" id="btnSimpan" class="btn-pw btn-pw-save">
                    <i class="bi bi-shield-check"></i> Simpan Password
                </button>
            </div>
        </form>

        <!-- Tips Keamanan -->
        <div class="pw-tips">
            <div class="pw-tips-title"><i class="bi bi-lightbulb-fill" style="color:var(--accent);"></i> Tips Keamanan Password</div>
            <ul>
                <li>Gunakan campuran huruf besar, huruf kecil, dan angka</li>
                <li>Hindari kata yang mudah ditebak seperti nama atau tanggal lahir</li>
                <li>Jangan bagikan password ke siapa pun</li>
                <li>Ubah password secara berkala untuk keamanan maksimal</li>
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
document.getElementById('toggleSidebar').addEventListener('click', () => {
    document.body.classList.toggle('sb-closed');
    document.body.classList.toggle('sb-open');
});

function togglePw(btn) {
    const input = btn.closest('.pw-input-wrap').querySelector('.pw-input');
    const icon  = btn.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'bi bi-eye-slash';
    } else {
        input.type = 'password';
        icon.className = 'bi bi-eye';
    }
}

function checkStrength(pw) {
    const fill = document.getElementById('strengthFill');
    const lbl  = document.getElementById('strengthLbl');
    let score  = 0;
    if (pw.length >= 3)  score += 25;
    if (pw.length >= 6)  score += 25;
    if (/[a-z]/.test(pw) && /[A-Z]/.test(pw)) score += 25;
    if (/[0-9]/.test(pw)) score += 25;

    fill.style.width = score + '%';
    const map = {
        0:  ['', '#e5e8f0'],
        25: ['Sangat Lemah', '#e74c6b'],
        50: ['Lemah', '#f59e0b'],
        75: ['Sedang', '#3b9ede'],
        100:['Kuat', '#2dbd6e']
    };
    const [text, color] = map[score] ?? ['', '#e5e8f0'];
    fill.style.background = color;
    lbl.textContent = text;
    lbl.style.color = color;
    checkMatch();
}

function checkMatch() {
    const pw1 = document.getElementById('pwBaru').value;
    const pw2 = document.getElementById('pwConfirm').value;
    const lbl = document.getElementById('matchLbl');
    if (!pw2) { lbl.textContent = ''; return; }
    if (pw1 === pw2) {
        lbl.textContent = '✓ Password cocok';
        lbl.style.color = '#2dbd6e';
    } else {
        lbl.textContent = '✗ Password tidak cocok';
        lbl.style.color = '#e74c6b';
    }
}

function onBeforeSubmit() {
    const pw1 = document.getElementById('pwBaru').value;
    const pw2 = document.getElementById('pwConfirm').value;
    if (pw1 !== pw2) {
        document.getElementById('pwConfirm').classList.add('is-error');
        document.getElementById('matchLbl').textContent = '✗ Password tidak cocok';
        document.getElementById('matchLbl').style.color = '#e74c6b';
        return false;
    }
    const btn = document.getElementById('btnSimpan');
    btn.innerHTML = '<span class="spinner-border" style="width:14px;height:14px;border-width:2px;"></span> Menyimpan...';
    btn.disabled = true;
    return true;
}
</script>
</body>
</html>