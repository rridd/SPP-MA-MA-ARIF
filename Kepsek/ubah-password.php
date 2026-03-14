<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'kepsek') {
    header("Location: ../auth/login.php");
    exit;
}
include "../config/koneksi.php";

$id_user = $_SESSION['id_user'];

// ── PROFIL ──
$nama_user    = 'Kepala Sekolah';
$jabatan_user = 'Kepala Sekolah';
$foto_profil  = "../assets/img/profile-img.jpg";

$qpgw = mysqli_query($koneksi, "SELECT nama_lengkap, jabatan, foto FROM pegawai WHERE id_user='$id_user' LIMIT 1");
if ($qpgw && mysqli_num_rows($qpgw) > 0) {
    $d = mysqli_fetch_assoc($qpgw);
    $nama_user    = $d['nama_lengkap'];
    $jabatan_user = $d['jabatan'] ?: 'Kepala Sekolah';
    if (!empty($d['foto']) && file_exists("../assets/img/profile/" . $d['foto']))
        $foto_profil = "../assets/img/profile/" . $d['foto'];
}

// ── PROSES UBAH PASSWORD ──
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
        if (!$qUser) {
            $pesan_error = "Query error: " . mysqli_error($koneksi);
        } else {
            $user = mysqli_fetch_assoc($qUser);
            if ($password_lama !== $user['password']) {
                $pesan_error = "Password lama tidak sesuai!";
            } else {
                $upd = mysqli_query($koneksi, "UPDATE users SET password='$password_baru' WHERE id_user='$id_user'");
                if ($upd) $pesan_sukses = "Password berhasil diubah!";
                else $pesan_error = "Gagal mengubah password: " . mysqli_error($koneksi);
            }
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
    #sidebar { width:var(--sidebar-w); position:fixed; top:var(--header-h); left:0; bottom:0; background:var(--card-bg); border-right:1px solid var(--border); overflow-y:auto; padding:18px 11px; transition:transform .3s; z-index:900; }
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
    .sb-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,.45); z-index:850; backdrop-filter:blur(2px); }

    /* ── MAIN ── */
    #main { margin-left:var(--sidebar-w); padding:calc(var(--header-h)+22px) 26px 28px; min-height:100vh; }
    #footer { margin-left:var(--sidebar-w); padding:14px 26px; border-top:1px solid var(--border); text-align:center; font-size:.77rem; color:var(--text-muted); background:var(--card-bg); }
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

    /* ── FORM CARD ── */
    .pw-card { background:var(--card-bg); border:1px solid var(--border); border-radius:16px; box-shadow:0 2px 14px rgba(26,46,74,.06); padding:28px 32px; }
    .pw-card-title { font-family:'Playfair Display',serif; font-size:1rem; font-weight:700; color:var(--primary); margin-bottom:20px; padding-bottom:13px; border-bottom:1px solid var(--border); display:flex; align-items:center; gap:8px; }
    .field-group { margin-bottom:16px; }
    .field-group label { font-size:.78rem; font-weight:600; color:var(--text-main); display:block; margin-bottom:6px; }
    .pw-input-wrap { position:relative; }
    .pw-input-wrap input { border:1.5px solid var(--border); border-radius:9px; padding:9px 42px 9px 12px; font-size:.84rem; font-family:'Plus Jakarta Sans',sans-serif; width:100%; background:var(--surface); color:var(--text-main); transition:all .2s; outline:none; }
    .pw-input-wrap input:focus { border-color:var(--primary); background:#fff; box-shadow:0 0 0 3px rgba(26,46,74,.08); }
    .pw-toggle { position:absolute; right:11px; top:50%; transform:translateY(-50%); background:none; border:none; color:var(--text-muted); cursor:pointer; font-size:.95rem; padding:2px; transition:color .2s; }
    .pw-toggle:hover { color:var(--primary); }
    .strength-bar { height:4px; background:var(--border); border-radius:2px; margin-top:6px; overflow:hidden; }
    .strength-fill { height:100%; width:0; transition:width .3s, background-color .3s; border-radius:2px; }
    .strength-label { font-size:.71rem; margin-top:4px; font-weight:600; }

    .btn-submit { display:flex; align-items:center; justify-content:center; gap:7px; padding:10px 26px; border-radius:10px; background:linear-gradient(135deg,var(--primary),var(--primary-light)); color:#fff; border:none; font-size:.84rem; font-weight:600; font-family:'Plus Jakarta Sans',sans-serif; cursor:pointer; transition:all .2s; }
    .btn-submit:hover { transform:translateY(-1px); box-shadow:0 6px 16px rgba(26,46,74,.25); }
    .btn-back { display:flex; align-items:center; justify-content:center; gap:7px; padding:10px 22px; border-radius:10px; background:#fff; color:var(--text-muted); border:1.5px solid var(--border); font-size:.84rem; font-weight:600; font-family:'Plus Jakarta Sans',sans-serif; cursor:pointer; text-decoration:none; transition:all .2s; }
    .btn-back:hover { background:var(--surface); color:var(--text-main); }

    .tips-box { background:#f0f7ff; border:1px solid #c7dff7; border-radius:10px; padding:14px 16px; margin-top:18px; font-size:.79rem; color:#1a5276; }
    .tips-box strong { display:block; margin-bottom:6px; }
    .tips-box li { margin-bottom:3px; }

    @media(max-width:768px) {
      :root { --header-h:58px; }
      .hd-pinfo { display:none !important; }
      .hd-profile .bi-chevron-down { display:none; }
      .hd-profile { padding:4px; gap:0; }
      #sidebar { transform:translateX(-100%); z-index:950; width:240px; }
      body.sb-open #sidebar { transform:translateX(0); }
      body.sb-open .sb-overlay { display:block; }
      #main, #footer { margin-left:0; padding-left:14px; padding-right:14px; }
      .pw-card { padding:20px 18px; }
    }
  </style>
</head>
<body>

<header id="header">
  <i class="bi bi-list hd-toggle" id="toggleSidebar"></i>
  <div class="hd-right">
    <a href="pages-error-404.php" class="hd-notif"><i class="bi bi-bell"></i></a>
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
    <h1>Ubah Password</h1>
    <nav><ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="dashboard.php"><i class="bi bi-house-door"></i> Home</a></li>
      <li class="breadcrumb-item active">Ubah Password</li>
    </ol></nav>
  </div>

  <?php if ($pesan_sukses): ?>
    <div class="alert alert-success alert-dismissible fade show d-flex align-items-center mb-4" role="alert">
      <i class="bi bi-check-circle-fill me-2"></i> <?= $pesan_sukses ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>
  <?php if ($pesan_error): ?>
    <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center mb-4" role="alert">
      <i class="bi bi-exclamation-circle-fill me-2"></i> <?= $pesan_error ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>

  <div class="row justify-content-center">
    <div class="col-md-8 col-lg-6">
      <div class="pw-card">
        <div class="pw-card-title"><i class="bi bi-shield-lock-fill" style="color:var(--accent);"></i> Ubah Password</div>
        <form method="POST">
          <div class="field-group">
            <label>Password Lama</label>
            <div class="pw-input-wrap">
              <input type="password" name="password_lama" placeholder="Masukkan password lama" required>
              <button type="button" class="pw-toggle" onclick="togglePw(this)"><i class="bi bi-eye"></i></button>
            </div>
          </div>
          <div class="field-group">
            <label>Password Baru</label>
            <div class="pw-input-wrap">
              <input type="password" name="password_baru" id="pwBaru" placeholder="Masukkan password baru" oninput="checkStrength(this.value)" required>
              <button type="button" class="pw-toggle" onclick="togglePw(this)"><i class="bi bi-eye"></i></button>
            </div>
            <div class="strength-bar"><div class="strength-fill" id="strengthFill"></div></div>
            <div class="strength-label" id="strengthLabel"></div>
          </div>
          <div class="field-group">
            <label>Konfirmasi Password Baru</label>
            <div class="pw-input-wrap">
              <input type="password" name="password_confirm" placeholder="Ulangi password baru" required>
              <button type="button" class="pw-toggle" onclick="togglePw(this)"><i class="bi bi-eye"></i></button>
            </div>
          </div>
          <div class="d-flex gap-2 mt-4">
            <a href="dashboard.php" class="btn-back"><i class="bi bi-arrow-left"></i> Kembali</a>
            <button type="submit" name="ubah_password" class="btn-submit"><i class="bi bi-check-lg"></i> Simpan Password</button>
          </div>
        </form>
        <div class="tips-box">
          <strong><i class="bi bi-info-circle me-1"></i> Tips Keamanan:</strong>
          <ul class="mb-0 ps-3">
            <li>Gunakan kombinasi huruf besar, kecil, dan angka</li>
            <li>Jangan gunakan password yang mudah ditebak</li>
            <li>Jangan bagikan password kepada siapapun</li>
            <li>Ubah password secara berkala</li>
          </ul>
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
  const overlay   = document.getElementById('sbOverlay');
  function isMobile() { return window.innerWidth <= 768; }
  toggleBtn.addEventListener('click', () => {
    if (isMobile()) { document.body.classList.toggle('sb-open'); document.body.classList.remove('sb-closed'); }
    else { document.body.classList.toggle('sb-closed'); document.body.classList.remove('sb-open'); }
  });
  overlay.addEventListener('click', () => document.body.classList.remove('sb-open'));

  function togglePw(btn) {
    const inp = btn.closest('.pw-input-wrap').querySelector('input');
    const ico = btn.querySelector('i');
    if (inp.type === 'password') { inp.type = 'text'; ico.className = 'bi bi-eye-slash'; }
    else { inp.type = 'password'; ico.className = 'bi bi-eye'; }
  }

  function checkStrength(pw) {
    const fill  = document.getElementById('strengthFill');
    const label = document.getElementById('strengthLabel');
    let s = 0;
    if (pw.length >= 3) s += 25;
    if (pw.length >= 6) s += 25;
    if (/[a-z]/.test(pw) && /[A-Z]/.test(pw)) s += 25;
    if (/[0-9]/.test(pw)) s += 25;
    fill.style.width = s + '%';
    const levels = [['','',''],[25,'#e74c6b','Sangat Lemah'],[50,'#f59e0b','Lemah'],[75,'#3b9ede','Sedang'],[100,'#2dbd6e','Kuat']];
    const lv = levels.find(l => l[0] >= s) || levels[4];
    fill.style.backgroundColor = lv[1];
    label.textContent = lv[2]; label.style.color = lv[1];
  }
</script>
</body>
</html>