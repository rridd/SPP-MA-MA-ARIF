<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'bendahara') {
    header("Location: ../auth/login.php");
    exit;
}

include "../config/koneksi.php";

$current_page = basename($_SERVER['PHP_SELF']);
$aktifTransaksi = in_array($current_page, ['pembayaran_tunai.php', 'pembayaran_manual.php', 'verifikasi.php']);
$aktifLaporan   = in_array($current_page, ['monitoring_pembayaran.php', 'laporan_spp.php', 'lapTunggakan.php']);

$id_user     = $_SESSION['id_user'];
$status_update = "";

/* ── DATA PEGAWAI ── */
$query   = mysqli_query($koneksi, "SELECT * FROM pegawai WHERE id_user='$id_user' LIMIT 1");
$pegawai = mysqli_fetch_assoc($query);

if (!$pegawai) {
    $pegawai = [
        'id_pegawai'   => 0, 'nama_lengkap' => $_SESSION['nama_lengkap'] ?? 'Bendahara',
        'peg_id'       => '-', 'jk' => '-', 'jabatan' => 'Bendahara',
        'tempat_lahir' => '', 'tanggal_lahir' => '',
        'no_telp'      => '', 'alamat' => '', 'foto' => '', 'status' => 'Aktif'
    ];
}

$nama        = $pegawai['nama_lengkap'];
$jabatan     = $pegawai['jabatan'] ?? 'Bendahara';
$foto_profil = (!empty($pegawai['foto']) && file_exists("../assets/img/profile/" . $pegawai['foto']))
                ? "../assets/img/profile/" . $pegawai['foto']
                : "../assets/img/profile-img.jpg";

$jenis_kelamin_tampil = match($pegawai['jk'] ?? '') {
    'P'     => 'Perempuan',
    'L'     => 'Laki-laki',
    default => $pegawai['jk'] ?? '-'
};
$status_pegawai = $pegawai['status'] ?? 'Aktif';

/* ── NOTIFIKASI ── */
$jumlahNotif        = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS jumlah FROM pembayaran WHERE status='MENUNGGU'"))['jumlah'] ?? 0;
$jumlahLunasHariIni = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS jumlah FROM pembayaran WHERE status='LUNAS' AND DATE(tanggal)=CURDATE()"))['jumlah'] ?? 0;
$totalNotifikasi    = $jumlahNotif + $jumlahLunasHariIni;
$countBayar         = $jumlahNotif;

/* ── PROSES UPDATE ── */
if (isset($_POST['update_profile'])) {
    $hp           = mysqli_real_escape_string($koneksi, $_POST['no_telp']);
    $alamat       = mysqli_real_escape_string($koneksi, $_POST['alamat']);
    $nama_lengkap = mysqli_real_escape_string($koneksi, $_POST['nama_lengkap']);
    $tempat_lahir = mysqli_real_escape_string($koneksi, $_POST['tempat_lahir']);
    $tgl_lahir    = mysqli_real_escape_string($koneksi, $_POST['tanggal_lahir']);

    if (empty($hp) || empty($alamat) || empty($tempat_lahir) || empty($tgl_lahir)) {
        $status_update = "error";
        $error_msg = "Semua field wajib diisi!";
    } else {
        $nama_file_baru = $pegawai['foto'];
        $upload_success = true;

        if (isset($_FILES['foto']) && $_FILES['foto']['error'] === 0) {
            $file_size = $_FILES['foto']['size'];
            $file_type = $_FILES['foto']['type'];
            $file_tmp  = $_FILES['foto']['tmp_name'];
            $ext       = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));

            if ($file_size > 2 * 1024 * 1024) {
                $status_update = "error";
                $error_msg = "Ukuran file terlalu besar! Maksimal 2MB.";
                $upload_success = false;
            } elseif (!in_array($file_type, ['image/jpeg','image/jpg','image/png']) || !in_array($ext, ['jpg','jpeg','png'])) {
                $status_update = "error";
                $error_msg = "Tipe file tidak valid! Hanya JPG dan PNG.";
                $upload_success = false;
            } else {
                $folder = "../assets/img/profile/";
                $nama_file_baru = "PGW_" . $id_user . "_" . time() . "." . $ext;
                if (!empty($pegawai['foto']) && file_exists($folder . $pegawai['foto'])) @unlink($folder . $pegawai['foto']);
                if (!move_uploaded_file($file_tmp, $folder . $nama_file_baru)) {
                    $status_update = "error";
                    $error_msg = "Gagal mengupload foto!";
                    $upload_success = false;
                }
            }
        }

        if ($upload_success) {
            $upd = mysqli_query($koneksi, "UPDATE pegawai SET nama_lengkap='$nama_lengkap', tempat_lahir='$tempat_lahir', tanggal_lahir='$tgl_lahir', no_telp='$hp', alamat='$alamat', foto='$nama_file_baru' WHERE id_user='$id_user'");
            if ($upd) {
                $_SESSION['nama_lengkap'] = $nama_lengkap;
                $status_update = "success";
                $pegawai = array_merge($pegawai, ['nama_lengkap'=>$nama_lengkap,'tempat_lahir'=>$tempat_lahir,'tanggal_lahir'=>$tgl_lahir,'no_telp'=>$hp,'alamat'=>$alamat,'foto'=>$nama_file_baru]);
                $nama = $nama_lengkap;
                $foto_profil = "../assets/img/profile/" . $nama_file_baru;
            } else {
                $status_update = "error";
                $error_msg = "Gagal menyimpan: " . mysqli_error($koneksi);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Bendahara | SPP MA Ma'arif</title>
    <link href="../assets/img/apple-touch-icon.png" rel="icon">
    <link href="../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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
    #header{
        background:var(--primary)!important;
        border-bottom:1px solid rgba(201,168,76,.2);
        box-shadow:0 2px 18px rgba(10,20,40,.4);
        height:62px;padding:0 22px;
        position:fixed;top:0;left:0;right:0;z-index:1000;
        display:flex;align-items:center;justify-content:space-between;
    }
    .hd-left{display:flex;align-items:center;gap:10px;}
    .hd-toggle{color:rgba(255,255,255,.65);font-size:1.35rem;cursor:pointer;transition:color .2s;}
    .hd-toggle:hover{color:var(--accent);}
    .hd-right{display:flex;align-items:center;gap:16px;}

    .hd-notif-btn{
        position:relative;
        display:flex;align-items:center;justify-content:center;
        color:rgba(255,255,255,.8);
        font-size:1.25rem;
        cursor:pointer;
        transition:color .2s;
    }
    .hd-notif-btn:hover{color:var(--accent);}
    .hd-notif-count{
        position:absolute;top:-6px;right:-7px;
        min-width:18px;height:18px;border-radius:9px;
        background:var(--success);color:#fff;
        font-size:.64rem;font-weight:800;
        display:flex;align-items:center;justify-content:center;
        padding:0 4px;border:2px solid var(--primary);
    }
    .hd-notif-count.warning{background:var(--accent);}
    .hd-notif-count.danger{background:var(--danger);}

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

    /* Profil — PERSEGI */
    .hd-profile{
        display:flex;align-items:center;gap:9px;
        cursor:pointer;text-decoration:none;
        transition:opacity .2s;
    }
    .hd-profile:hover{opacity:.8;}
    .hd-profile img{width:32px;height:32px;border-radius:8px;object-fit:cover;border:2px solid var(--accent);}
    .hd-pname{font-size:.81rem;font-weight:600;color:#fff;line-height:1.3;}
    .hd-prole{font-size:.7rem;color:rgba(255,255,255,.55);}
    .hd-profile .bi-chevron-down{color:rgba(255,255,255,.5);font-size:.72rem;}

    .dd-profile-menu{min-width:210px;border:1px solid var(--border);border-radius:13px;box-shadow:0 10px 36px rgba(26,46,74,.16);padding:8px;margin-top:8px!important;}
    .dd-profile-menu .dd-head{padding:10px 11px 13px;border-bottom:1px solid var(--border);margin-bottom:5px;}
    .dd-profile-menu .dd-head h6{font-size:.87rem;font-weight:700;color:var(--primary);margin-bottom:2px;}
    .dd-profile-menu .dd-head span{font-size:.74rem;color:var(--text-muted);}
    .dd-profile-menu .dropdown-item{border-radius:8px;padding:8px 11px;font-size:.82rem;font-weight:500;color:var(--text-main);display:flex;align-items:center;gap:9px;transition:all .15s;}
    .dd-profile-menu .dropdown-item:hover{background:var(--surface);}
    .dd-profile-menu .dropdown-item.dd-danger{color:var(--danger);}
    .dd-profile-menu .dropdown-item.dd-danger:hover{background:#fff0f3;}

    /* ═══════════════════════════════
       SIDEBAR
    ═══════════════════════════════ */
    #sidebar{
        width:var(--sidebar-w);position:fixed;
        top:62px;left:0;bottom:0;
        background:var(--card-bg);
        border-right:1px solid var(--border);
        overflow-y:auto;
        transition:transform .3s;z-index:900;
        display:flex;flex-direction:column;
    }
    #sidebar::-webkit-scrollbar{width:3px;}
    #sidebar::-webkit-scrollbar-thumb{background:var(--border);border-radius:4px;}

    .sb-brand{
        display:flex;flex-direction:column;align-items:center;
        padding:24px 16px 20px;
        text-align:center;
    }
    .sb-brand img{
        width:72px;height:72px;object-fit:contain;
        margin-bottom:12px;
    }
    .sb-brand-name{
        font-family:'Playfair Display',serif;
        font-size:1rem;font-weight:700;
        color:var(--primary);line-height:1.3;margin-bottom:3px;
    }
    .sb-brand-name em{color:var(--accent);font-style:normal;}
    .sb-brand-sub{font-size:.72rem;color:var(--text-muted);font-weight:500;}

    .sb-nav-wrap{padding:14px 11px;flex:1;}
    .sb-label{font-size:.67rem;font-weight:700;letter-spacing:1.3px;text-transform:uppercase;color:var(--text-muted);padding:13px 10px 5px;}
    .sb-nav{list-style:none;}
    .sb-link{
        display:flex;align-items:center;gap:9px;
        padding:9px 11px;border-radius:10px;
        font-size:.83rem;font-weight:500;
        color:var(--text-muted);
        text-decoration:none;transition:all .2s;
        margin-bottom:2px;cursor:pointer;
    }
    .sb-link i{font-size:1.05rem;min-width:19px;}
    .sb-link:hover{background:var(--surface);color:var(--primary);}
    .sb-link.active,.sb-link.open{
        background:linear-gradient(135deg,var(--primary),var(--primary-light));
        color:#fff!important;
        box-shadow:0 4px 14px rgba(26,46,74,.22);
    }
    .sb-link .chev{margin-left:auto;font-size:.72rem;transition:transform .2s;}
    .sb-link[aria-expanded="true"] .chev{transform:rotate(180deg);}
    .sb-sub{list-style:none;padding:3px 0 3px 31px;}
    .sb-sub-item{
        display:flex;align-items:center;gap:7px;
        padding:6px 11px;border-radius:8px;
        font-size:.81rem;font-weight:500;
        color:var(--text-muted);
        text-decoration:none;transition:all .15s;margin-bottom:1px;
    }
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

    .profile-side-card{background:var(--card-bg);border:1px solid var(--border);border-radius:16px;box-shadow:0 2px 14px rgba(26,46,74,.06);padding:32px 24px;text-align:center;animation:fadeUp .4s ease both;}
    .profile-avatar-wrap{position:relative;display:inline-block;margin-bottom:16px;}
    .profile-avatar{width:130px;height:130px;border-radius:50%;object-fit:cover;border:4px solid var(--card-bg);box-shadow:0 0 0 3px var(--accent),0 6px 24px rgba(26,46,74,.18);transition:transform .3s;}
    .profile-avatar:hover{transform:scale(1.04);}
    .profile-name{font-family:'Playfair Display',serif;font-size:1.15rem;font-weight:700;color:var(--primary);margin-bottom:4px;}
    .profile-role{font-size:.8rem;color:var(--text-muted);margin-bottom:12px;}
    .status-badge{display:inline-flex;align-items:center;gap:5px;padding:4px 14px;border-radius:20px;font-size:.75rem;font-weight:700;}
    .status-badge.aktif{background:#edfaf4;color:#166534;border:1px solid #86efac;}
    .status-badge.nonaktif{background:#f3f4f6;color:var(--text-muted);border:1px solid var(--border);}
    .btn-upload-wrap{position:relative;overflow:hidden;margin-top:16px;}
    .btn-upload-wrap input[type=file]{position:absolute;top:0;right:0;opacity:0;cursor:pointer;height:100%;width:100%;}

    .form-card{background:var(--card-bg);border:1px solid var(--border);border-radius:16px;box-shadow:0 2px 14px rgba(26,46,74,.06);padding:28px;animation:fadeUp .4s .07s ease both;}
    .form-section-title{font-family:'Playfair Display',serif;font-size:1rem;font-weight:700;color:var(--primary);display:flex;align-items:center;gap:9px;margin-bottom:20px;padding-bottom:14px;border-bottom:1px solid var(--border);}
    .fc-label{font-size:.74rem;font-weight:700;color:var(--text-muted);margin-bottom:5px;text-transform:uppercase;letter-spacing:.5px;}
    .required-star{color:var(--danger);margin-left:2px;}
    .fc-input{border:1.5px solid var(--border);border-radius:9px;height:42px;font-size:.84rem;color:var(--text-main);padding:0 13px;font-family:'Plus Jakarta Sans',sans-serif;background:var(--surface);width:100%;transition:all .18s;}
    .fc-input:focus{border-color:var(--primary);box-shadow:0 0 0 3px rgba(26,46,74,.1);outline:none;background:#fff;}
    .fc-input[readonly]{background:var(--surface);color:var(--text-muted);cursor:default;}
    .fc-input.editable{background:#fff;border-color:var(--primary);}
    textarea.fc-input{height:auto;padding:10px 13px;resize:vertical;}
    .fc-row{display:grid;grid-template-columns:180px 1fr;gap:10px;align-items:center;margin-bottom:16px;}
    .fc-row label{font-size:.82rem;font-weight:600;color:var(--text-muted);}

    .btn-pf{display:inline-flex;align-items:center;gap:7px;height:40px;padding:0 20px;border-radius:9px;font-size:.82rem;font-weight:700;cursor:pointer;transition:all .2s;border:1.5px solid transparent;text-decoration:none;}
    .btn-pf-back{background:var(--surface);border-color:var(--border);color:var(--text-muted);}
    .btn-pf-back:hover{border-color:var(--primary);color:var(--primary);background:#fff;}
    .btn-pf-edit{background:transparent;border-color:var(--info);color:var(--info);}
    .btn-pf-edit:hover{background:var(--info);color:#fff;box-shadow:0 3px 10px rgba(59,158,222,.3);}
    .btn-pf-cancel{background:transparent;border-color:var(--danger);color:var(--danger);}
    .btn-pf-cancel:hover{background:var(--danger);color:#fff;}
    .btn-pf-save{background:var(--success);border-color:var(--success);color:#fff;}
    .btn-pf-save:hover{background:#22a85f;box-shadow:0 3px 10px rgba(45,189,110,.3);}
    .btn-pf-upload{background:var(--primary);border-color:var(--primary);color:#fff;width:100%;justify-content:center;}
    .btn-pf-upload:hover{background:var(--primary-light);}

    #footer{margin-left:var(--sidebar-w);padding:16px 28px;border-top:1px solid var(--border);text-align:center;font-size:.77rem;color:var(--text-muted);background:var(--card-bg);}
    #footer strong{color:var(--primary);}
    body.sb-closed #sidebar{transform:translateX(-100%);}
    body.sb-closed #main{margin-left:0;}
    body.sb-closed #footer{margin-left:0;}

    @media(max-width:768px){
        #sidebar{transform:translateX(-100%);}
        body.sb-open #sidebar{transform:translateX(0);}
        #main,#footer{margin-left:0;padding-left:14px;padding-right:14px;}
        .fc-row{grid-template-columns:1fr;gap:4px;}
        .hd-pname, .hd-prole, .hd-profile .bi-chevron-down{display:none;}
    }
    @keyframes fadeUp{from{opacity:0;transform:translateY(14px)}to{opacity:1;transform:translateY(0)}}
    @keyframes pulse{0%,100%{transform:scale(1)}50%{transform:scale(1.15)}}
    .pulse-anim{animation:pulse 1.5s infinite;}
    .edit-mode-hide{display:none;}
    .view-mode-hide{display:none;}
    </style>
</head>
<body>

<!-- HEADER -->
<header id="header">
    <div class="hd-left">
        <i class="bi bi-list hd-toggle" id="toggleSidebar"></i>
    </div>
    <div class="hd-right">

        <!-- Bell -->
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

        <!-- Profil -->
        <div class="dropdown">
            <a class="hd-profile" href="#" data-bs-toggle="dropdown" aria-expanded="false">
                <img src="<?= $foto_profil ?>" alt="">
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

<!-- SIDEBAR -->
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
        <h1>Profil Saya</h1>
        <nav><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="dashboard.php"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item active">Profil</li>
        </ol></nav>
    </div>

    <form method="POST" enctype="multipart/form-data" id="formProfile" onsubmit="return validateForm()">
        <div class="row g-4">

            <!-- KOLOM KIRI: Avatar -->
            <div class="col-xl-4 col-lg-5">
                <div class="profile-side-card">
                    <div class="profile-avatar-wrap">
                        <img src="<?= $foto_profil ?>" alt="Foto Profil" id="previewFoto" class="profile-avatar">
                    </div>
                    <div class="profile-name"><?= htmlspecialchars($nama) ?></div>
                    <div class="profile-role"><?= htmlspecialchars($jabatan) ?></div>
                    <span class="status-badge <?= strtolower($status_pegawai)==='aktif' ? 'aktif' : 'nonaktif' ?>">
                        <i class="bi bi-circle-fill" style="font-size:.45rem;"></i>
                        <?= htmlspecialchars($status_pegawai) ?>
                    </span>

                    <div class="btn-upload-wrap btn-pf btn-pf-upload edit-mode-hide mt-3" id="btnUploadWrap">
                        <i class="bi bi-camera"></i> Ganti Foto Profil
                        <input type="file" name="foto" id="inputFoto" onchange="previewImage(this)" accept="image/jpeg,image/jpg,image/png" disabled>
                    </div>
                    <small class="text-muted d-block mt-2 edit-mode-hide" style="font-size:.72rem;">Maks. 2MB &bull; JPG / PNG</small>
                </div>
            </div>

            <!-- KOLOM KANAN: Form Biodata -->
            <div class="col-xl-8 col-lg-7">
                <div class="form-card">
                    <div class="form-section-title">
                        <i class="bi bi-person-lines-fill" style="color:var(--info);font-size:1.1rem;"></i>
                        Biodata Diri
                        <button type="button" class="btn-pf btn-pf-edit ms-auto view-mode-hide" id="btnEdit" onclick="toggleEditMode()">
                            <i class="bi bi-pencil-square"></i> Edit Profil
                        </button>
                    </div>

                    <div class="fc-row">
                        <label>PEG ID</label>
                        <input type="text" class="fc-input" value="<?= htmlspecialchars($pegawai['peg_id'] ?? '-') ?>" readonly>
                    </div>
                    <div class="fc-row">
                        <label>Nama Lengkap <span class="required-star">*</span></label>
                        <input name="nama_lengkap" type="text" class="fc-input" id="inputNama" value="<?= htmlspecialchars($pegawai['nama_lengkap']) ?>" readonly>
                    </div>
                    <div class="fc-row">
                        <label>Jenis Kelamin</label>
                        <input type="text" class="fc-input" value="<?= htmlspecialchars($jenis_kelamin_tampil) ?>" readonly>
                    </div>
                    <div class="fc-row">
                        <label>Status Pegawai</label>
                        <input type="text" class="fc-input" value="<?= htmlspecialchars($status_pegawai) ?>" readonly>
                    </div>
                    <div class="fc-row">
                        <label>Tempat Lahir <span class="required-star">*</span></label>
                        <input name="tempat_lahir" type="text" class="fc-input" id="inputTempatLahir" value="<?= htmlspecialchars($pegawai['tempat_lahir'] ?? '') ?>" readonly placeholder="Contoh: Garut">
                    </div>
                    <div class="fc-row">
                        <label>Tanggal Lahir <span class="required-star">*</span></label>
                        <input name="tanggal_lahir" type="date" class="fc-input" id="inputTanggalLahir" value="<?= htmlspecialchars($pegawai['tanggal_lahir'] ?? '') ?>" readonly>
                    </div>
                    <div class="fc-row">
                        <label>No. Handphone <span class="required-star">*</span></label>
                        <input name="no_telp" type="text" class="fc-input" id="inputNoTelp" value="<?= htmlspecialchars($pegawai['no_telp'] ?? '') ?>" readonly placeholder="Contoh: 08123456789">
                    </div>
                    <div class="fc-row" style="align-items:flex-start;">
                        <label style="padding-top:10px;">Alamat Lengkap <span class="required-star">*</span></label>
                        <textarea name="alamat" class="fc-input" id="inputAlamat" rows="3" readonly placeholder="Contoh: Jl. Merdeka No. 123, Garut"><?= htmlspecialchars($pegawai['alamat'] ?? '') ?></textarea>
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-4 pt-3" style="border-top:1px solid var(--border);">
                        <a href="dashboard.php" class="btn-pf btn-pf-back"><i class="bi bi-arrow-left"></i> Kembali</a>
                        <button type="button" class="btn-pf btn-pf-cancel edit-mode-hide" id="btnBatal" onclick="toggleEditMode()">
                            <i class="bi bi-x-circle"></i> Batal
                        </button>
                        <button type="submit" name="update_profile" id="btnSimpan" class="btn-pf btn-pf-save edit-mode-hide">
                            <i class="bi bi-save"></i> Simpan Perubahan
                        </button>
                    </div>
                </div>
            </div>

        </div>
    </form>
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

let isEditMode = false;

function toggleEditMode() {
    isEditMode = !isEditMode;
    const editEls  = document.querySelectorAll('.edit-mode-hide');
    const viewEls  = document.querySelectorAll('.view-mode-hide');
    const editableIds = ['inputNama','inputTempatLahir','inputTanggalLahir','inputNoTelp','inputAlamat'];

    if (isEditMode) {
        editableIds.forEach(id => {
            const el = document.getElementById(id);
            if (el) { el.removeAttribute('readonly'); el.classList.add('editable'); }
        });
        document.getElementById('inputFoto').removeAttribute('disabled');
        editEls.forEach(el => el.style.display = 'flex');
        viewEls.forEach(el => el.style.display = 'none');
    } else {
        editableIds.forEach(id => {
            const el = document.getElementById(id);
            if (el) { el.setAttribute('readonly', true); el.classList.remove('editable'); }
        });
        document.getElementById('inputFoto').setAttribute('disabled', true);
        document.getElementById('inputFoto').value = '';
        editEls.forEach(el => el.style.display = 'none');
        viewEls.forEach(el => el.style.display = 'flex');
        document.getElementById('formProfile').classList.remove('was-validated');
        document.getElementById('previewFoto').src = '<?= $foto_profil ?>';
    }
}

function formatFileSize(bytes) {
    if (!bytes) return '0 Bytes';
    const sizes = ['Bytes','KB','MB','GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(1024));
    return Math.round(bytes / Math.pow(1024, i) * 100) / 100 + ' ' + sizes[i];
}

function previewImage(input) {
    if (input.files && input.files[0]) {
        const file = input.files[0];
        if (file.size > 2 * 1024 * 1024) {
            Swal.fire({ icon:'error', title:'File Terlalu Besar!', html:`Ukuran: <b>${formatFileSize(file.size)}</b><br>Maksimal: <b>2MB</b>`, confirmButtonColor:'#e74c6b' });
            input.value = ''; return;
        }
        if (!['image/jpeg','image/jpg','image/png'].includes(file.type)) {
            Swal.fire({ icon:'error', title:'Tipe File Tidak Valid!', text:'Hanya JPG dan PNG yang diperbolehkan.', confirmButtonColor:'#e74c6b' });
            input.value = ''; return;
        }
        const reader = new FileReader();
        reader.onload = e => {
            document.getElementById('previewFoto').src = e.target.result;
            Swal.fire({ icon:'success', title:'File Dipilih!', html:`<b>${file.name}</b><br>${formatFileSize(file.size)}`, toast:true, position:'top-end', showConfirmButton:false, timer:2000, timerProgressBar:true });
        };
        reader.readAsDataURL(file);
    }
}

function validateForm() {
    const fields = ['inputTempatLahir','inputTanggalLahir','inputNoTelp','inputAlamat'];
    for (const id of fields) {
        if (!document.getElementById(id).value.trim()) {
            Swal.fire({ icon:'warning', title:'Perhatian!', text:'Mohon lengkapi semua field yang wajib diisi (*).', confirmButtonColor:'#1a2e4a' });
            return false;
        }
    }
    const inputFoto = document.getElementById('inputFoto');
    if (inputFoto.files && inputFoto.files[0] && inputFoto.files[0].size > 2 * 1024 * 1024) {
        Swal.fire({ icon:'error', title:'File Terlalu Besar!', text:'Maksimal 2MB.', confirmButtonColor:'#e74c6b' });
        return false;
    }
    const btn = document.getElementById('btnSimpan');
    btn.innerHTML = '<span class="spinner-border spinner-border-sm" style="width:14px;height:14px;border-width:2px;"></span> Menyimpan...';
    btn.classList.add('disabled');
    return true;
}

document.addEventListener('DOMContentLoaded', () => {
    isEditMode = false;
    document.querySelectorAll('.edit-mode-hide').forEach(el => el.style.display = 'none');
    document.querySelectorAll('.view-mode-hide').forEach(el => el.style.display = 'flex');

    <?php if ($status_update === 'success'): ?>
    Swal.fire({ icon:'success', title:'Berhasil!', text:'Data profil berhasil diperbarui.', showConfirmButton:false, timer:2000, timerProgressBar:true })
        .then(() => window.location = 'biodata.php');
    <?php elseif ($status_update === 'error'): ?>
    Swal.fire({ icon:'error', title:'Gagal!', html:'<?= addslashes($error_msg ?? "Terjadi kesalahan.") ?>', confirmButtonColor:'#e74c6b' });
    <?php endif; ?>
});
</script>
</body>
</html>