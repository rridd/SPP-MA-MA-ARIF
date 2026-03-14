<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'kepsek') {
    header("Location: ../auth/login.php");
    exit;
}
include "../config/koneksi.php";

$id_user     = $_SESSION['id_user'];
$status_update = "";
$error_msg     = "";

// ── AMBIL DATA PEGAWAI ──
$query   = mysqli_query($koneksi, "SELECT * FROM pegawai WHERE id_user='$id_user' LIMIT 1");
$pegawai = mysqli_fetch_assoc($query);

if (!$pegawai) {
    $pegawai = [
        'id_pegawai'=>0, 'nama_lengkap'=>$_SESSION['nama_lengkap'] ?? 'Kepala Sekolah',
        'peg_id'=>'-', 'jk'=>'-', 'jabatan'=>'Kepala Sekolah',
        'tempat_lahir'=>'', 'tanggal_lahir'=>'', 'no_telp'=>'', 'alamat'=>'', 'foto'=>'', 'status'=>'Aktif'
    ];
}

$nama_user    = $pegawai['nama_lengkap'];
$jabatan_user = $pegawai['jabatan'] ?? 'Kepala Sekolah';
$foto_profil  = (!empty($pegawai['foto']) && file_exists("../assets/img/profile/" . $pegawai['foto']))
                ? "../assets/img/profile/" . $pegawai['foto']
                : "../assets/img/profile-img.jpg";

$jk_tampil = match($pegawai['jk'] ?? '') { 'L' => 'Laki-laki', 'P' => 'Perempuan', default => ($pegawai['jk'] ?? '-') };
$status_pegawai = $pegawai['status'] ?? 'Aktif';

// ── PROSES UPDATE ──
if (isset($_POST['update_profile'])) {
    $hp           = mysqli_real_escape_string($koneksi, $_POST['no_telp']);
    $alamat       = mysqli_real_escape_string($koneksi, $_POST['alamat']);
    $nama_lengkap = mysqli_real_escape_string($koneksi, $_POST['nama_lengkap']);
    $tempat_lahir = mysqli_real_escape_string($koneksi, $_POST['tempat_lahir']);
    $tgl_lahir    = mysqli_real_escape_string($koneksi, $_POST['tanggal_lahir']);

    if (empty($hp)||empty($alamat)||empty($tempat_lahir)||empty($tgl_lahir)) {
        $status_update = "error"; $error_msg = "Semua field wajib diisi!";
    } else {
        $nama_file_baru = $pegawai['foto'];
        $upload_ok = true;

        if (isset($_FILES['foto']) && $_FILES['foto']['error'] === 0) {
            $fsz = $_FILES['foto']['size']; $ftype = $_FILES['foto']['type']; $ftmp = $_FILES['foto']['tmp_name'];
            $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
            if ($fsz > 2*1024*1024) { $status_update="error"; $error_msg="Ukuran file max 2MB!"; $upload_ok=false; }
            elseif (!in_array($ftype,['image/jpeg','image/jpg','image/png'])) { $status_update="error"; $error_msg="Hanya JPG/PNG!"; $upload_ok=false; }
            else {
                $folder = "../assets/img/profile/";
                $nama_file_baru = "PGW_{$id_user}_".time().".$ext";
                if (!empty($pegawai['foto']) && file_exists($folder.$pegawai['foto'])) @unlink($folder.$pegawai['foto']);
                if (!move_uploaded_file($ftmp, $folder.$nama_file_baru)) { $status_update="error"; $error_msg="Gagal upload foto!"; $upload_ok=false; }
            }
        }

        if ($upload_ok) {
            $upd = mysqli_query($koneksi, "UPDATE pegawai SET nama_lengkap='$nama_lengkap', tempat_lahir='$tempat_lahir', tanggal_lahir='$tgl_lahir', no_telp='$hp', alamat='$alamat', foto='$nama_file_baru' WHERE id_user='$id_user'");
            if ($upd) {
                $_SESSION['nama_lengkap'] = $nama_lengkap;
                $status_update = "success";
                $pegawai['nama_lengkap'] = $nama_lengkap; $pegawai['tempat_lahir'] = $tempat_lahir;
                $pegawai['tanggal_lahir'] = $tgl_lahir; $pegawai['no_telp'] = $hp;
                $pegawai['alamat'] = $alamat; $pegawai['foto'] = $nama_file_baru;
                $nama_user   = $nama_lengkap;
                $foto_profil = "../assets/img/profile/" . $nama_file_baru;
            } else { $status_update="error"; $error_msg="Gagal simpan: ".mysqli_error($koneksi); }
        }
    }
}

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Profil Kepala Sekolah | SPP MA Ma'arif</title>
  <link href="../assets/img/apple-touch-icon.png" rel="icon">
  <link href="../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="../assets/css/style.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">

  <style>
    :root {
      --primary:#1a2e4a; --primary-light:#243d61; --accent:#c9a84c;
      --surface:#f4f6fb; --card-bg:#ffffff; --border:#e5e8f0;
      --text-main:#1a2033; --text-muted:#7a84a0;
      --success:#2dbd6e; --danger:#e74c6b;
      --sidebar-w:258px; --header-h:62px;
    }
    *, *::before, *::after { box-sizing:border-box; margin:0; padding:0; }
    body { font-family:'Plus Jakarta Sans',sans-serif; background:var(--surface); color:var(--text-main); }

    /* ── HEADER ── */
    #header { background:var(--primary) !important; border-bottom:1px solid rgba(201,168,76,.2); box-shadow:0 2px 18px rgba(10,20,40,.4); height:var(--header-h); padding:0 16px; position:fixed; top:0; left:0; right:0; z-index:1000; display:flex; align-items:center; justify-content:space-between; }
    .hd-toggle { color:rgba(255,255,255,.65); font-size:1.4rem; cursor:pointer; transition:color .2s; padding:4px; }
    .hd-toggle:hover { color:var(--accent); }
    .hd-right { display:flex; align-items:center; gap:6px; }
    .hd-notif { width:36px; height:36px; display:flex; align-items:center; justify-content:center; color:rgba(255,255,255,.7); font-size:1.2rem; text-decoration:none; border-radius:8px; transition:all .2s; }
    .hd-notif:hover { color:var(--accent); background:rgba(255,255,255,.06); }
    .hd-profile { display:flex; align-items:center; gap:8px; padding:4px 8px 4px 4px; border-radius:10px; background:none; border:none; cursor:pointer; text-decoration:none; transition:all .2s; }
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

    /* ── PROFILE CARD ── */
    .profile-left { background:var(--card-bg); border:1px solid var(--border); border-radius:16px; box-shadow:0 2px 14px rgba(26,46,74,.06); padding:28px 22px; text-align:center; }
    .profile-left img { width:140px; height:140px; border-radius:50%; object-fit:cover; border:4px solid #fff; box-shadow:0 4px 18px rgba(26,46,74,.15); transition:transform .3s; margin-bottom:16px; }
    .profile-left img:hover { transform:scale(1.04); }
    .profile-left .p-name { font-family:'Playfair Display',serif; font-size:1.1rem; font-weight:700; color:var(--primary); margin-bottom:3px; }
    .profile-left .p-role { font-size:.78rem; color:var(--text-muted); margin-bottom:10px; }
    .badge-status { display:inline-block; padding:4px 14px; border-radius:20px; font-size:.74rem; font-weight:700; }
    .badge-aktif { background:#edfaf4; color:#166534; border:1px solid #a7f3d0; }
    .badge-nonaktif { background:#fff0f3; color:#9f1239; border:1px solid #fecdd3; }
    .btn-upload { display:inline-flex; align-items:center; gap:6px; margin-top:14px; padding:8px 18px; border-radius:10px; background:linear-gradient(135deg,var(--primary),var(--primary-light)); color:#fff; font-size:.8rem; font-weight:600; cursor:pointer; border:none; font-family:'Plus Jakarta Sans',sans-serif; position:relative; overflow:hidden; transition:all .2s; }
    .btn-upload:hover { transform:translateY(-1px); box-shadow:0 5px 14px rgba(26,46,74,.25); }
    .btn-upload input[type=file] { position:absolute; top:0; right:0; opacity:0; width:100%; height:100%; cursor:pointer; }
    .upload-hint { font-size:.71rem; color:var(--text-muted); margin-top:5px; }

    /* ── BIODATA CARD ── */
    .biodata-card { background:var(--card-bg); border:1px solid var(--border); border-radius:16px; box-shadow:0 2px 14px rgba(26,46,74,.06); padding:24px 26px; }
    .bc-header { display:flex; align-items:center; justify-content:space-between; margin-bottom:20px; padding-bottom:14px; border-bottom:1px solid var(--border); }
    .bc-title { font-family:'Playfair Display',serif; font-size:1rem; font-weight:700; color:var(--primary); display:flex; align-items:center; gap:8px; }
    .btn-edit { display:inline-flex; align-items:center; gap:6px; padding:7px 16px; border-radius:9px; border:1.5px solid var(--primary); color:var(--primary); background:#fff; font-size:.8rem; font-weight:600; cursor:pointer; font-family:'Plus Jakarta Sans',sans-serif; transition:all .2s; white-space:nowrap; }
    .btn-edit:hover { background:var(--primary); color:#fff; }
    .field-row { display:grid; grid-template-columns:160px 1fr; gap:8px; align-items:center; margin-bottom:14px; }
    .field-row label { font-size:.78rem; font-weight:600; color:var(--text-muted); }
    .field-row .req { color:var(--danger); }
    .field-input { border:1.5px solid var(--border); border-radius:9px; padding:8px 12px; font-size:.84rem; font-family:'Plus Jakarta Sans',sans-serif; width:100%; background:var(--surface); color:var(--text-main); transition:all .2s; outline:none; }
    .field-input:focus { border-color:var(--primary); background:#fff; box-shadow:0 0 0 3px rgba(26,46,74,.08); }
    .field-input[readonly] { cursor:default; }
    .field-input.editable { background:#fff; border-color:var(--primary); }
    textarea.field-input { resize:vertical; height:80px; }
    .btn-save { display:inline-flex; align-items:center; gap:7px; padding:9px 22px; border-radius:10px; background:linear-gradient(135deg,var(--primary),var(--primary-light)); color:#fff; border:none; font-size:.84rem; font-weight:600; font-family:'Plus Jakarta Sans',sans-serif; cursor:pointer; transition:all .2s; white-space:nowrap; }
    .btn-save:hover { transform:translateY(-1px); box-shadow:0 5px 14px rgba(26,46,74,.25); }
    .btn-cancel { display:inline-flex; align-items:center; gap:7px; padding:9px 18px; border-radius:10px; border:1.5px solid var(--border); background:#fff; color:var(--text-muted); font-size:.84rem; font-weight:600; font-family:'Plus Jakarta Sans',sans-serif; cursor:pointer; transition:all .2s; white-space:nowrap; }
    .btn-cancel:hover { background:var(--surface); color:var(--text-main); }
    .btn-back-link { display:inline-flex; align-items:center; gap:6px; padding:9px 18px; border-radius:10px; border:1.5px solid var(--border); background:#fff; color:var(--text-muted); font-size:.84rem; font-weight:600; text-decoration:none; transition:all .2s; white-space:nowrap; }
    .btn-back-link:hover { background:var(--surface); color:var(--text-main); }

    .hidden { display:none !important; }

    /* ══════════════════════════════════
       MOBILE RESPONSIVE
    ══════════════════════════════════ */
    @media (max-width: 768px) {
      :root { --header-h: 58px; }

      /* Header */
      .hd-pinfo { display: none !important; }
      .hd-profile .bi-chevron-down { display: none; }
      .hd-profile { padding: 4px; gap: 0; }

      /* Sidebar: slide in over content */
      #sidebar {
        transform: translateX(-100%);
        z-index: 960;
        top: 0;
        padding-top: calc(var(--header-h) + 10px);
        box-shadow: 4px 0 24px rgba(0,0,0,.18);
      }
      body.sb-open #sidebar { transform: translateX(0); }

      /* Main: full width */
      #main, #footer {
        margin-left: 0 !important;
        padding-left: 14px;
        padding-right: 14px;
      }

      /* Page header */
      .pg-header h1 { font-size: 1.3rem; }

      /* Profile card left: compact on mobile */
      .profile-left { padding: 22px 16px; }
      .profile-left img { width: 110px; height: 110px; }

      /* Biodata card */
      .biodata-card { padding: 18px 16px; }
      .bc-header { flex-wrap: wrap; gap: 8px; }

      /* Field rows: stack label above input */
      .field-row { grid-template-columns: 1fr; gap: 4px; margin-bottom: 12px; }
      .field-row label { font-size: .75rem; }

      /* Action buttons: full width stacked */
      .d-flex.justify-content-end { flex-direction: column; align-items: stretch; }
      .btn-save, .btn-cancel, .btn-back-link {
        width: 100%;
        justify-content: center;
        padding: 11px;
      }
    }

    @media (max-width: 480px) {
      .pg-header h1 { font-size: 1.15rem; }
      .profile-left img { width: 90px; height: 90px; }
      .profile-left .p-name { font-size: .95rem; }
      .biodata-card { padding: 14px; }
    }
  </style>
</head>
<body>

<header id="header">
  <i class="bi bi-list hd-toggle" id="toggleSidebar"></i>
  <div class="hd-right">
    <a href="pages-error-404.php" class="hd-notif" title="Notifikasi"><i class="bi bi-bell"></i></a>
    <div class="dropdown">
      <a class="hd-profile" href="#" data-bs-toggle="dropdown" aria-expanded="false">
        <img src="<?= $foto_profil ?>" alt="" id="hdrFoto">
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

<aside id="sidebar">
  <a href="dashboard.php" class="sb-logo">
    <img src="../assets/img/logo-ma.png" alt="Logo MA Ma'arif">
    <div class="sb-logo-text"><span>SPP <em>MA Ma'arif</em></span><small>Sistem Pembayaran SPP</small></div>
  </a>
  <ul class="sb-nav">
    <li class="sb-label">Menu Utama</li>
    <li><a href="dashboard.php" class="sb-link <?= $current_page=='dashboard.php'?'active':'' ?>"><i class="bi bi-grid-1x2"></i> Dashboard</a></li>
    <li><a href="laporan.php"   class="sb-link <?= $current_page=='laporan.php'?'active':'' ?>"><i class="bi bi-file-earmark-bar-graph"></i> Laporan SPP</a></li>
  </ul>
</aside>

<main id="main">
  <div class="pg-header">
    <h1>Profil Kepala Sekolah</h1>
    <nav><ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="dashboard.php"><i class="bi bi-house-door"></i> Home</a></li>
      <li class="breadcrumb-item active">Profil</li>
    </ol></nav>
  </div>

  <form method="POST" enctype="multipart/form-data" id="formProfile" onsubmit="return validateForm()">
    <div class="row g-4 animate__animated animate__fadeInUp">

      <!-- Kiri: Foto -->
      <div class="col-12 col-xl-4">
        <div class="profile-left">
          <img src="<?= $foto_profil ?>" alt="Foto Profil" id="previewFoto">
          <div class="p-name"><?= htmlspecialchars($nama_user) ?></div>
          <div class="p-role"><?= htmlspecialchars($jabatan_user) ?></div>
          <span class="badge-status <?= strtolower($status_pegawai)==='aktif' ? 'badge-aktif' : 'badge-nonaktif' ?>">
            <?= htmlspecialchars($status_pegawai) ?>
          </span>
          <br>
          <label class="btn-upload edit-hide hidden" id="btnUpload">
            <i class="bi bi-camera"></i> Ganti Foto
            <input type="file" name="foto" id="inputFoto" accept="image/jpeg,image/jpg,image/png" onchange="previewImg(this)" disabled>
          </label>
          <div class="upload-hint edit-hide hidden">Maks 2MB (JPG/PNG)</div>
        </div>
      </div>

      <!-- Kanan: Biodata -->
      <div class="col-12 col-xl-8">
        <div class="biodata-card">
          <div class="bc-header">
            <div class="bc-title"><i class="bi bi-person-lines-fill" style="color:var(--accent);"></i> Biodata</div>
            <button type="button" class="btn-edit view-hide" id="btnEdit" onclick="startEdit()">
              <i class="bi bi-pencil-square"></i> Edit Profil
            </button>
          </div>

          <?php $fields = [
            ['PEG ID','peg_id',false,false,'text'],
            ['Nama Lengkap','nama_lengkap',true,false,'text'],
            ['Jenis Kelamin','jk_display',false,false,'text'],
            ['Status Pegawai','status_display',false,false,'text'],
            ['Tempat Lahir','tempat_lahir',true,true,'text'],
            ['Tanggal Lahir','tanggal_lahir',true,true,'date'],
            ['No. Handphone','no_telp',true,true,'text'],
          ];
          foreach ($fields as [$label, $field, $req, $editable, $type]):
            $val = match($field) {
              'jk_display'     => $jk_tampil,
              'status_display' => $status_pegawai,
              default          => $pegawai[$field] ?? ''
            };
            $inputName = in_array($field,['jk_display','status_display','peg_id']) ? '' : "name=\"$field\"";
          ?>
          <div class="field-row">
            <label><?= $label ?><?= $req ? ' <span class="req">*</span>' : '' ?></label>
            <input type="<?= $type ?>" <?= $inputName ?> class="field-input <?= $editable?'editable-field':'' ?>"
                   value="<?= htmlspecialchars((string)$val) ?>"
                   readonly
                   <?= $req ? 'required' : '' ?>>
          </div>
          <?php endforeach; ?>

          <!-- Alamat -->
          <div class="field-row" style="align-items:start;">
            <label>Alamat Lengkap <span class="req">*</span></label>
            <textarea name="alamat" class="field-input editable-field" readonly required><?= htmlspecialchars($pegawai['alamat'] ?? '') ?></textarea>
          </div>

          <!-- Tombol -->
          <div class="d-flex gap-2 justify-content-end mt-4">
            <a href="dashboard.php" class="btn-back-link"><i class="bi bi-arrow-left"></i> Kembali</a>
            <button type="button" class="btn-cancel edit-hide hidden" id="btnBatal" onclick="cancelEdit()"><i class="bi bi-x-lg"></i> Batal</button>
            <button type="submit" name="update_profile" class="btn-save edit-hide hidden" id="btnSimpan"><i class="bi bi-save"></i> Simpan</button>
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
  // ── SIDEBAR ──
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
    link.addEventListener('click', () => {
      if (isMobile()) document.body.classList.remove('sb-open');
    });
  });

  window.addEventListener('resize', () => {
    if (!isMobile()) document.body.classList.remove('sb-open');
  });

  // ── EDIT MODE ──
  function startEdit() {
    document.querySelectorAll('.editable-field').forEach(el => {
      el.removeAttribute('readonly'); el.classList.add('editable');
    });
    document.getElementById('inputFoto').removeAttribute('disabled');
    document.querySelectorAll('.edit-hide').forEach(el => el.classList.remove('hidden'));
    document.getElementById('btnEdit').classList.add('hidden');
  }
  function cancelEdit() {
    document.querySelectorAll('.editable-field').forEach(el => {
      el.setAttribute('readonly',''); el.classList.remove('editable');
    });
    document.getElementById('inputFoto').setAttribute('disabled','');
    document.getElementById('inputFoto').value = '';
    document.querySelectorAll('.edit-hide').forEach(el => el.classList.add('hidden'));
    document.getElementById('btnEdit').classList.remove('hidden');
    document.getElementById('previewFoto').src = '<?= $foto_profil ?>';
    document.getElementById('formProfile').classList.remove('was-validated');
  }

  function previewImg(input) {
    if (!input.files || !input.files[0]) return;
    const file = input.files[0];
    if (file.size > 2*1024*1024) {
      Swal.fire({icon:'error',title:'File terlalu besar!',text:'Maksimal 2MB'});
      input.value=''; return;
    }
    if (!['image/jpeg','image/jpg','image/png'].includes(file.type)) {
      Swal.fire({icon:'error',title:'Format tidak valid!',text:'Hanya JPG/PNG'}); input.value=''; return;
    }
    const r = new FileReader();
    r.onload = e => { document.getElementById('previewFoto').src = e.target.result; };
    r.readAsDataURL(file);
  }

  function validateForm() {
    const editables = document.querySelectorAll('.editable-field:not([readonly])');
    for (const el of editables) {
      if (el.hasAttribute('required') && !el.value.trim()) {
        document.getElementById('formProfile').classList.add('was-validated');
        Swal.fire({icon:'warning',title:'Perhatian!',text:'Lengkapi semua field wajib (*)'});
        return false;
      }
    }
    return true;
  }

  // ── SweetAlert setelah update ──
  document.addEventListener('DOMContentLoaded', () => {
    <?php if ($status_update === 'success'): ?>
      Swal.fire({icon:'success',title:'Berhasil!',text:'Data profil berhasil diperbarui.',showConfirmButton:false,timer:2000,timerProgressBar:true})
        .then(() => window.location = 'biodata.php');
    <?php elseif ($status_update === 'error'): ?>
      Swal.fire({icon:'error',title:'Gagal!',html:'<?= addslashes($error_msg) ?>',confirmButtonText:'OK'});
    <?php endif; ?>
  });
</script>
</body>
</html>