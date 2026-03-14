<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff_tu') {
  header("Location: ../auth/login.php");
  exit;
}
include "../config/koneksi.php";

$current_page  = basename($_SERVER['PHP_SELF']);
$id_user_login = $_SESSION['id_user'] ?? null;
$nama_user     = "Staff TU";
$jabatan_user  = "Staff Tata Usaha";
$foto_profil   = "../assets/img/profile-img.jpg";

if ($id_user_login) {
    $q_pegawai = mysqli_query($koneksi, "SELECT nama_lengkap, jabatan, foto FROM pegawai WHERE id_user='$id_user_login'");
    if ($q_pegawai && mysqli_num_rows($q_pegawai) > 0) {
        $d = mysqli_fetch_assoc($q_pegawai);
        $nama_user    = $d['nama_lengkap'];
        $jabatan_user = $d['jabatan'];
        if (!empty($d['foto']) && file_exists("../assets/img/profile/" . $d['foto']))
            $foto_profil = "../assets/img/profile/" . $d['foto'];
    }
}

/* ── PROSES SIMPAN ── */
if (isset($_POST['simpan'])) {
  $nama_bank   = mysqli_real_escape_string($koneksi, $_POST['nama_bank']);
  $no_rekening = mysqli_real_escape_string($koneksi, $_POST['no_rekening']);
  $atas_nama   = mysqli_real_escape_string($koneksi, $_POST['atas_nama']);
  $simpan = mysqli_query($koneksi, "INSERT INTO rekening_sekolah (nama_bank, no_rekening, atas_nama) VALUES ('$nama_bank','$no_rekening','$atas_nama')");
  echo "<script>document.addEventListener('DOMContentLoaded',function(){ showToast('" . ($simpan?'success':'danger') . "','" . ($simpan?'Data bank berhasil disimpan!':'Gagal menyimpan data!') . "'); });</script>";
}

/* ── PROSES UPDATE ── */
if (isset($_POST['update'])) {
  $id          = intval($_POST['id']);
  $nama_bank   = mysqli_real_escape_string($koneksi, $_POST['nama_bank']);
  $no_rekening = mysqli_real_escape_string($koneksi, $_POST['no_rekening']);
  $atas_nama   = mysqli_real_escape_string($koneksi, $_POST['atas_nama']);
  $update = mysqli_query($koneksi, "UPDATE rekening_sekolah SET nama_bank='$nama_bank', no_rekening='$no_rekening', atas_nama='$atas_nama' WHERE id='$id'");
  echo "<script>document.addEventListener('DOMContentLoaded',function(){ showToast('" . ($update?'success':'warning') . "','" . ($update?'Data bank berhasil diperbarui!':'Tidak ada perubahan atau gagal memperbarui!') . "'); });</script>";
}

$q_bank = mysqli_query($koneksi, "SELECT * FROM rekening_sekolah ORDER BY id DESC");

$bank_map = [
  'bri'                    => ['bri.co.id',              '#003087', '#ddeeff'],
  'bank rakyat indonesia'  => ['bri.co.id',              '#003087', '#ddeeff'],
  'bni'                    => ['bni.co.id',              '#FF6600', '#fff0e0'],
  'bank negara indonesia'  => ['bni.co.id',              '#FF6600', '#fff0e0'],
  'bca'                    => ['bca.co.id',              '#005DAA', '#deeeff'],
  'bank central asia'      => ['bca.co.id',              '#005DAA', '#deeeff'],
  'mandiri'                => ['bankmandiri.co.id',      '#003087', '#ddeeff'],
  'bank mandiri'           => ['bankmandiri.co.id',      '#003087', '#ddeeff'],
  'bsi'                    => ['bankbsi.co.id',          '#175E3E', '#e0f0e8'],
  'bank syariah indonesia' => ['bankbsi.co.id',          '#175E3E', '#e0f0e8'],
  'bank bsi'               => ['bankbsi.co.id',          '#175E3E', '#e0f0e8'],
  'btn'                    => ['btn.co.id',              '#003087', '#ddeeff'],
  'bank tabungan negara'   => ['btn.co.id',              '#003087', '#ddeeff'],
  'cimb'                   => ['cimbniaga.co.id',        '#7B0D1E', '#f8e0e4'],
  'cimb niaga'             => ['cimbniaga.co.id',        '#7B0D1E', '#f8e0e4'],
  'danamon'                => ['danamon.co.id',          '#E30613', '#fde0e0'],
  'bank danamon'           => ['danamon.co.id',          '#E30613', '#fde0e0'],
  'permata'                => ['permatabank.co.id',      '#00447C', '#dde8f8'],
  'bank permata'           => ['permatabank.co.id',      '#00447C', '#dde8f8'],
  'ocbc'                   => ['ocbc.id',                '#CC0000', '#fde0e0'],
  'ocbc nisp'              => ['ocbc.id',                '#CC0000', '#fde0e0'],
  'maybank'                => ['maybank.co.id',          '#FBDD04', '#fffce0'],
  'panin'                  => ['panin.co.id',            '#005BAC', '#dde8f8'],
  'bank panin'             => ['panin.co.id',            '#005BAC', '#dde8f8'],
  'muamalat'               => ['bankmuamalat.co.id',     '#00704A', '#e0f0ea'],
  'bank muamalat'          => ['bankmuamalat.co.id',     '#00704A', '#e0f0ea'],
  'mega'                   => ['bankmega.com',           '#003087', '#ddeeff'],
  'bank mega'              => ['bankmega.com',           '#003087', '#ddeeff'],
  'bjtm'                   => ['bankjatim.co.id',        '#003087', '#ddeeff'],
  'bank jatim'             => ['bankjatim.co.id',        '#003087', '#ddeeff'],
  'bjb'                    => ['bankbjb.co.id',          '#005BAC', '#dde8f8'],
  'bank bjb'               => ['bankbjb.co.id',          '#005BAC', '#dde8f8'],
  'gopay'                  => ['gojek.com',              '#00ADE0', '#ddf4fc'],
  'ovo'                    => ['ovo.id',                 '#4C3494', '#ece8f8'],
  'dana'                   => ['dana.id',                '#118EEA', '#ddeeff'],
  'jago'                   => ['jago.com',               '#FC5A00', '#fff0e0'],
  'bank jago'              => ['jago.com',               '#FC5A00', '#fff0e0'],
  'jenius'                 => ['jenius.com',             '#00B4A0', '#ddf5f2'],
  'seabank'                => ['seabank.co.id',          '#1B5CF0', '#dde4ff'],
  'blu'                    => ['blubybcadigital.id',     '#2B3FF8', '#e0e4ff'],
  'blu bca'                => ['blubybcadigital.id',     '#2B3FF8', '#e0e4ff'],
];

function getBankConfig($nama, $map) {
  $lower = strtolower(trim($nama));
  if (isset($map[$lower])) return $map[$lower];
  foreach ($map as $k => $v)
    if (strpos($lower, $k) !== false) return $v;
  return null;
}

$isMaster    = in_array($current_page, ['data_siswa.php','data_pegawai.php','data_bank.php','tambah_pegawai.php','notifikasi.php','data_spp.php','form_spp.php','biodata.php']);
$isTransaksi = in_array($current_page, ['pembayaran_tunai.php']);
$isLaporan   = in_array($current_page, ['rekapitulasi.php']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <title>Data Bank | Sistem SPP</title>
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
    .pg-header { margin-bottom: 24px; }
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
      #sidebar { top: 56px; width: 240px; }
      #main { padding: 68px 12px 24px; }
      .hd-pname, .hd-prole, .hd-profile .bi-chevron-down { display: none; }
      .hd-profile { padding: 4px; gap: 0; }
      .hd-profile img { width: 31px; height: 31px; }
      .pg-header h1 { font-size: 1.3rem; }
    }

    /* ════════════════════════
       DATA BANK SPECIFIC
    ════════════════════════ */

    /* Toast */
    #toast-container { position:fixed; top:72px; right:16px; z-index:9999; display:flex; flex-direction:column; gap:7px; }
    .toast-item { min-width:240px; max-width:88vw; padding:11px 15px; border-radius:10px; color:#fff; font-size:.845rem; font-weight:600; display:flex; align-items:center; gap:9px; box-shadow:0 4px 18px rgba(0,0,0,.18); animation:toastIn .3s ease; }
    .toast-item.success { background:#166534; border-left:4px solid #4ade80; }
    .toast-item.danger  { background:#7f1d1d; border-left:4px solid #f87171; }
    .toast-item.warning { background:#78350f; border-left:4px solid #fbbf24; }
    @keyframes toastIn  { from{opacity:0;transform:translateX(40px)} to{opacity:1;transform:translateX(0)} }
    @keyframes toastOut { from{opacity:1} to{opacity:0;transform:translateX(40px)} }

    /* Form card */
    .form-card { background:var(--card-bg); border:1px solid var(--border); border-radius:16px; box-shadow:0 2px 14px rgba(26,46,74,.06); overflow:hidden; animation:fadeUp .4s ease both; }
    .fc-header { padding:18px 22px 15px; border-bottom:1px solid var(--border); display:flex; align-items:center; gap:10px; }
    .fc-header-icon { width:36px; height:36px; border-radius:10px; background:linear-gradient(135deg,var(--primary),var(--primary-light)); display:flex; align-items:center; justify-content:center; color:#fff; font-size:.95rem; flex-shrink:0; }
    .fc-header-title { font-family:'Playfair Display',serif; font-size:1rem; font-weight:700; color:var(--primary); }
    .fc-body { padding:20px 22px 24px; }

    .form-label-custom { font-size:.71rem; font-weight:700; color:var(--text-muted); margin-bottom:5px; text-transform:uppercase; letter-spacing:.7px; display:block; }
    .input-group-custom { display:flex; border:1.5px solid var(--border); border-radius:10px; overflow:hidden; transition:border-color .2s, box-shadow .2s; }
    .input-group-custom:focus-within { border-color:var(--primary); box-shadow:0 0 0 3px rgba(26,46,74,.08); }
    .igi { display:flex; align-items:center; justify-content:center; padding:0 12px; background:var(--surface); color:var(--text-muted); font-size:.9rem; border-right:1.5px solid var(--border); flex-shrink:0; }
    .igi-input { flex:1; border:none; outline:none; padding:9px 12px; font-size:.85rem; font-family:'Plus Jakarta Sans',sans-serif; color:var(--text-main); background:transparent; }
    .igi-input::placeholder { color:var(--text-muted); }

    .btn-save-bank { display:flex; align-items:center; justify-content:center; gap:8px; width:100%; padding:10px; border-radius:10px; background:linear-gradient(135deg,var(--primary),var(--primary-light)); color:#fff; font-size:.85rem; font-weight:700; border:none; cursor:pointer; transition:all .2s; box-shadow:0 4px 14px rgba(26,46,74,.22); font-family:'Plus Jakarta Sans',sans-serif; }
    .btn-save-bank:hover { transform:translateY(-1px); box-shadow:0 8px 20px rgba(26,46,74,.3); }

    .info-box { background:#f0f9ff; border:1px solid #bae6fd; border-radius:10px; padding:12px 14px; display:flex; gap:10px; align-items:flex-start; }
    .info-box i { color:#0284c7; flex-shrink:0; margin-top:1px; }
    .info-box p { font-size:.78rem; color:#0c4a6e; margin:0; line-height:1.6; }

    /* List card */
    .list-card { background:var(--card-bg); border:1px solid var(--border); border-radius:16px; box-shadow:0 2px 14px rgba(26,46,74,.06); overflow:hidden; animation:fadeUp .4s .08s ease both; }
    .lc-header { padding:18px 22px 15px; border-bottom:1px solid var(--border); display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:8px; }
    .lc-title { font-family:'Playfair Display',serif; font-size:1rem; font-weight:700; color:var(--primary); display:flex; align-items:center; gap:9px; }
    .count-badge { display:inline-flex; align-items:center; justify-content:center; min-width:22px; height:22px; padding:0 7px; background:#eef2ff; border:1px solid #c7d2fe; color:#3b52c4; font-size:.72rem; font-weight:800; border-radius:20px; }
    .lc-sub { font-size:.74rem; color:var(--text-muted); display:flex; align-items:center; gap:5px; }
    .lc-body { padding:18px 22px 22px; }

    /* ═══════════════════════════════════
       BANK ITEM — DIPERBAIKI
       Masalah: teks terpotong, tombol
       desak-desakan, layout mobile rusak
    ═══════════════════════════════════ */

    .bank-item {
      background: var(--card-bg);
      border: 1px solid var(--border);
      border-radius: 14px;
      overflow: hidden;
      transition: box-shadow .22s, transform .22s;
      animation: fadeUp .35s ease both;
      margin-bottom: 12px;
    }
    .bank-item:last-child { margin-bottom: 0; }
    .bank-item:hover { box-shadow: 0 6px 22px rgba(26,46,74,.1); transform: translateY(-2px); }

    /* Struktur dua baris: [logo + info] di atas, [tombol] di bawah */
    .bank-item-inner { display: flex; flex-direction: column; }

    .bank-top-row {
      display: flex;
      align-items: stretch;
      min-width: 0;
    }

    /* Panel logo */
    .bank-logo-panel {
      width: 84px; flex-shrink: 0;
      display: flex; align-items: center; justify-content: center;
      padding: 14px 12px;
      border-right: 1px solid var(--border);
    }
    .bank-logo-wrap {
      width: 52px; height: 52px; border-radius: 12px;
      background: #fff; box-shadow: 0 2px 10px rgba(0,0,0,.1);
      display: flex; align-items: center; justify-content: center;
      overflow: hidden; flex-shrink: 0;
    }
    .bank-logo-wrap img { width: 38px; height: 38px; object-fit: contain; transition: opacity .3s; }
    .bank-logo-wrap img.loading { opacity: .2; }
    .bank-logo-fallback {
      width: 38px; height: 38px; border-radius: 8px;
      display: flex; align-items: center; justify-content: center;
      font-size: .68rem; font-weight: 800; color: #fff; letter-spacing: .4px;
    }

    /* Info bank — TIDAK terpotong, bisa wrap */
    .bank-info {
      flex: 1;
      min-width: 0; /* kunci agar flex child bisa menyusut */
      padding: 13px 14px;
      display: flex; flex-direction: column; justify-content: center; gap: 3px;
    }
    .bank-name-txt {
      font-size: .86rem; font-weight: 800;
      color: var(--primary); text-transform: uppercase; letter-spacing: .3px;
      /* wrap ke baris baru, bukan terpotong */
      white-space: normal;
      word-break: break-word;
      line-height: 1.3;
      margin-bottom: 3px;
    }
    .bank-norek {
      font-family: 'Courier New', monospace; font-size: .79rem; font-weight: 700;
      color: var(--text-main);
      display: flex; align-items: flex-start; gap: 5px;
    }
    .bank-norek i { font-size: .67rem; color: var(--text-muted); margin-top: 2px; flex-shrink: 0; }
    .bank-norek span { word-break: break-all; }
    .bank-atasnama {
      font-size: .77rem; color: var(--text-muted);
      display: flex; align-items: flex-start; gap: 5px;
    }
    .bank-atasnama i { font-size: .67rem; margin-top: 2px; flex-shrink: 0; }
    .bank-atasnama span { word-break: break-word; }
    .bank-status-badge {
      display: inline-flex; align-items: center; gap: 5px;
      font-size: .67rem; font-weight: 700;
      color: #166534; background: #dcfce7; border: 1px solid #86efac;
      padding: 2px 9px; border-radius: 20px; margin-top: 5px; width: fit-content;
    }
    .bank-status-badge::before {
      content: ''; width: 5px; height: 5px; border-radius: 50%;
      background: #22c55e; animation: blink 2.2s ease infinite;
    }
    @keyframes blink { 0%,100%{opacity:1} 50%{opacity:.3} }

    /* Tombol aksi — baris terpisah di bawah, tidak desak info */
    .bank-actions {
      display: flex;
      align-items: center;
      justify-content: flex-end;
      gap: 8px;
      padding: 9px 14px 11px;
      border-top: 1px solid var(--border);
      background: var(--surface);
    }
    .btn-bank-act {
      display: inline-flex; align-items: center; gap: 5px;
      font-size: .76rem; font-weight: 600;
      padding: 6px 16px; border-radius: 9px;
      border: 1.5px solid; cursor: pointer;
      transition: all .18s; white-space: nowrap;
      background: transparent;
      font-family: 'Plus Jakarta Sans', sans-serif;
      min-width: 78px; justify-content: center;
    }
    .btn-bank-edit { border-color: var(--accent); color: var(--accent); }
    .btn-bank-edit:hover { background: var(--accent); color: #fff; box-shadow: 0 3px 10px rgba(201,168,76,.3); }
    .btn-bank-del  { border-color: var(--danger); color: var(--danger); }
    .btn-bank-del:hover  { background: var(--danger); color: #fff; box-shadow: 0 3px 10px rgba(231,76,107,.3); }

    /* Mobile — sudah aman karena struktur vertikal, hanya perkecil logo */
    @media (max-width: 768px) {
      .bank-logo-panel { width: 68px; padding: 12px 8px; }
      .bank-logo-wrap  { width: 46px; height: 46px; }
      .bank-logo-wrap img { width: 32px; height: 32px; }
      .bank-name-txt { font-size: .82rem; }
      .btn-bank-act  { padding: 6px 12px; font-size: .74rem; min-width: 68px; }
    }

    /* Empty state */
    .empty-state { text-align:center; padding:50px 20px; }
    .empty-ring { width:68px; height:68px; border-radius:50%; background:#eef2ff; border:2px solid #c7d2fe; display:flex; align-items:center; justify-content:center; margin:0 auto 14px; font-size:1.7rem; color:var(--primary); }
    .empty-title { font-size:.95rem; font-weight:700; color:var(--primary); margin-bottom:5px; }
    .empty-sub { font-size:.81rem; color:var(--text-muted); }

    /* Confirm overlay */
    .confirm-overlay { display:none; position:fixed; inset:0; background:rgba(15,25,40,.55); z-index:10000; align-items:center; justify-content:center; backdrop-filter:blur(3px); }
    .confirm-overlay.show { display:flex; }
    .confirm-box { background:#fff; border-radius:18px; padding:28px 24px; max-width:360px; width:90%; text-align:center; box-shadow:0 20px 60px rgba(0,0,0,.2); animation:popIn .25s ease; }
    @keyframes popIn { from{transform:scale(.88);opacity:0} to{transform:scale(1);opacity:1} }
    .confirm-icon { width:54px; height:54px; background:#fff0f3; border:2px solid #fca5a5; border-radius:50%; display:flex; align-items:center; justify-content:center; margin:0 auto 14px; font-size:1.5rem; color:var(--danger); }
    .confirm-preview { background:var(--surface); border:1px solid var(--border); border-radius:10px; padding:11px 14px; margin-bottom:18px; text-align:left; }
    .confirm-preview .cp-name { font-size:.88rem; font-weight:800; color:var(--primary); }
    .confirm-preview .cp-norek { font-family:'Courier New',monospace; font-size:.78rem; color:var(--text-muted); }
    .btn-confirm-cancel { background:transparent; border:1.5px solid var(--border); color:var(--text-muted); padding:9px 20px; border-radius:10px; font-size:.84rem; font-weight:600; cursor:pointer; transition:all .15s; font-family:'Plus Jakarta Sans',sans-serif; }
    .btn-confirm-cancel:hover { background:var(--surface); }
    .btn-confirm-del { background:var(--danger); color:#fff; border:none; padding:9px 22px; border-radius:10px; font-size:.84rem; font-weight:700; cursor:pointer; transition:all .15s; font-family:'Plus Jakarta Sans',sans-serif; }
    .btn-confirm-del:hover { background:#c9364e; }

    /* Modal */
    .modal-content { border:1px solid var(--border); border-radius:16px; box-shadow:0 10px 40px rgba(26,46,74,.15); }
    .modal-header { border-bottom:1px solid var(--border); padding:18px 22px 14px; }
    .modal-footer { border-top:1px solid var(--border); padding:14px 22px 18px; gap:8px; }
    .modal-title { font-family:'Playfair Display',serif; font-size:.95rem; font-weight:700; color:var(--primary); }
  </style>
</head>
<body>

<div id="toast-container"></div>

<!-- Confirm Hapus -->
<div class="confirm-overlay" id="confirmOverlay">
  <div class="confirm-box">
    <div class="confirm-icon"><i class="bi bi-trash3-fill"></i></div>
    <h5 style="font-weight:800;font-size:1rem;margin-bottom:6px;color:var(--primary);">Hapus Rekening?</h5>
    <p style="font-size:.82rem;color:var(--text-muted);margin-bottom:14px;">Data akan dihapus permanen dan tidak dapat dipulihkan.</p>
    <div class="confirm-preview">
      <div class="cp-name" id="confirmBankNama">-</div>
      <div class="cp-norek" id="confirmBankNorek">-</div>
    </div>
    <div class="d-flex gap-2 justify-content-center">
      <button class="btn-confirm-cancel" onclick="closeConfirm()">Batal</button>
      <button class="btn-confirm-del" id="confirmHapusBtn"><i class="bi bi-trash3 me-1"></i>Hapus</button>
    </div>
  </div>
</div>

<!-- HEADER -->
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
      <a class="sb-link <?= $isMaster?'open':'' ?>" data-bs-toggle="collapse" data-bs-target="#sub-master" aria-expanded="<?= $isMaster?'true':'false' ?>">
        <i class="bi bi-database"></i> Master Data <i class="bi bi-chevron-down chev"></i>
      </a>
      <ul class="sb-sub collapse <?= $isMaster?'show':'' ?>" id="sub-master">
        <li><a href="data_siswa.php"   class="sb-sub-item <?= in_array($current_page,['data_siswa.php','siswa_tambah.php','edit_siswa.php'])?'active':'' ?>">Data Siswa</a></li>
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

<!-- MAIN -->
<main id="main">

  <div class="pg-header">
    <h1>Data Rekening Sekolah</h1>
    <nav><ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="dashboard.php"><i class="bi bi-house-door"></i> Home</a></li>
      <li class="breadcrumb-item">Master Data</li>
      <li class="breadcrumb-item active">Data Bank</li>
    </ol></nav>
  </div>

  <div class="row g-3 align-items-start">

    <!-- FORM TAMBAH -->
    <div class="col-lg-4 order-2 order-lg-1">
      <div class="form-card">
        <div class="fc-header">
          <div class="fc-header-icon"><i class="bi bi-plus-lg"></i></div>
          <div class="fc-header-title">Tambah Rekening</div>
        </div>
        <div class="fc-body">
          <form method="post" id="formTambah">
            <div class="mb-3">
              <label class="form-label-custom">Nama Bank</label>
              <div class="input-group-custom">
                <div class="igi"><i class="bi bi-bank"></i></div>
                <input type="text" name="nama_bank" class="igi-input" placeholder="cth: BRI, BNI, BCA…" required>
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label-custom">Nomor Rekening</label>
              <div class="input-group-custom">
                <div class="igi"><i class="bi bi-upc"></i></div>
                <input type="number" name="no_rekening" class="igi-input" placeholder="Nomor rekening" required>
              </div>
            </div>
            <div class="mb-4">
              <label class="form-label-custom">Atas Nama</label>
              <div class="input-group-custom">
                <div class="igi"><i class="bi bi-person"></i></div>
                <input type="text" name="atas_nama" class="igi-input" placeholder="Nama pemilik rekening" required>
              </div>
            </div>
            <button type="submit" name="simpan" class="btn-save-bank">
              <i class="bi bi-download"></i> Simpan Rekening
            </button>
          </form>
          <div class="info-box mt-3">
            <i class="bi bi-info-circle-fill"></i>
            <p>Pastikan nomor rekening benar dan aktif. Data ini ditampilkan kepada siswa saat pembayaran transfer.</p>
          </div>
        </div>
      </div>
    </div>

    <!-- DAFTAR BANK -->
    <div class="col-lg-8 order-1 order-lg-2">
      <div class="list-card">
        <div class="lc-header">
          <div class="lc-title">
            <i class="bi bi-credit-card-2-front-fill" style="color:var(--accent);font-size:1.1rem;"></i>
            Rekening Terdaftar
            <?php $totalBank = mysqli_num_rows($q_bank); mysqli_data_seek($q_bank, 0); ?>
            <span class="count-badge" id="badgeJumlah"><?= $totalBank ?></span>
          </div>
          <span class="lc-sub"><i class="bi bi-sort-down"></i> Terbaru di atas</span>
        </div>
        <div class="lc-body">
          <?php if ($totalBank == 0): ?>
          <div class="empty-state">
            <div class="empty-ring"><i class="bi bi-bank"></i></div>
            <div class="empty-title">Belum Ada Rekening</div>
            <div class="empty-sub">Gunakan form di sebelah kiri untuk menambahkan rekening baru.</div>
          </div>
          <?php else: ?>
          <div id="bankRow">
            <?php while ($bank = mysqli_fetch_assoc($q_bank)):
              $cfg    = getBankConfig($bank['nama_bank'], $bank_map);
              $domain = $cfg ? $cfg[0] : null;
              $color  = $cfg ? $cfg[1] : '#1a2e4a';
              $bgpan  = $cfg ? $cfg[2] : '#f4f6fb';
              $words  = preg_split('/\s+/', strtoupper(trim($bank['nama_bank'])));
              $abbr   = '';
              foreach ($words as $w) { if (!in_array($w,['BANK','PT','CV',''])) $abbr .= $w[0]??''; }
              if (strlen($abbr) < 2) $abbr = strtoupper(substr($bank['nama_bank'],0,3));
              $abbr = substr($abbr,0,3);
            ?>
            <div id="bankCard_<?= $bank['id'] ?>">
              <div class="bank-item" style="border-left:3px solid <?= $color ?>;">
                <div class="bank-item-inner">

                  <!-- Baris atas: logo + info -->
                  <div class="bank-top-row">
                    <div class="bank-logo-panel" style="background:<?= $bgpan ?>;">
                      <div class="bank-logo-wrap">
                        <?php if ($domain): ?>
                        <img
                          src="https://img.logo.dev/<?= $domain ?>?token=pk_public_free&size=128&format=png"
                          data-src1="https://img.logo.dev/<?= $domain ?>?token=pk_public_free&size=128&format=png"
                          data-src2="https://logo.clearbit.com/<?= $domain ?>"
                          data-src3="https://www.google.com/s2/favicons?domain=<?= $domain ?>&sz=128"
                          data-abbr="<?= htmlspecialchars($abbr) ?>"
                          data-color="<?= $color ?>"
                          alt="<?= htmlspecialchars($bank['nama_bank']) ?>"
                          class="loading"
                          onerror="handleLogoError(this)"
                          onload="this.classList.remove('loading')"
                        >
                        <?php else: ?>
                        <div class="bank-logo-fallback" style="background:<?= $color ?>;width:38px;height:38px;border-radius:8px;"><?= htmlspecialchars($abbr) ?></div>
                        <?php endif; ?>
                      </div>
                    </div>

                    <div class="bank-info">
                      <div class="bank-name-txt"><?= htmlspecialchars($bank['nama_bank']) ?></div>
                      <div class="bank-norek"><i class="bi bi-upc"></i><span><?= htmlspecialchars($bank['no_rekening']) ?></span></div>
                      <div class="bank-atasnama"><i class="bi bi-person-fill"></i><span><?= htmlspecialchars($bank['atas_nama']) ?></span></div>
                      <div class="bank-status-badge">Aktif</div>
                    </div>
                  </div>

                  <!-- Baris bawah: tombol aksi -->
                  <div class="bank-actions">
                    <button class="btn-bank-act btn-bank-edit"
                      onclick="openEdit(<?= $bank['id'] ?>,'<?= addslashes($bank['nama_bank']) ?>','<?= addslashes($bank['no_rekening']) ?>','<?= addslashes($bank['atas_nama']) ?>')">
                      <i class="bi bi-pencil-fill"></i> Edit
                    </button>
                    <button class="btn-bank-act btn-bank-del"
                      onclick="confirmHapus(<?= $bank['id'] ?>,'<?= addslashes(strtoupper($bank['nama_bank'])) ?>','<?= addslashes($bank['no_rekening']) ?>')">
                      <i class="bi bi-trash3-fill"></i> Hapus
                    </button>
                  </div>

                </div>
              </div>
            </div>
            <?php endwhile; ?>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

  </div>
</main>

<!-- MODAL EDIT -->
<div class="modal fade" id="modalEdit" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="bi bi-pencil-square me-2" style="color:var(--accent);"></i>Edit Rekening Bank</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="post">
        <div class="modal-body px-4 pt-3">
          <input type="hidden" name="id" id="edit_id">
          <div class="mb-3">
            <label class="form-label-custom">Nama Bank</label>
            <div class="input-group-custom"><div class="igi"><i class="bi bi-bank"></i></div>
              <input type="text" name="nama_bank" id="edit_nama_bank" class="igi-input" required></div>
          </div>
          <div class="mb-3">
            <label class="form-label-custom">Nomor Rekening</label>
            <div class="input-group-custom"><div class="igi"><i class="bi bi-upc"></i></div>
              <input type="number" name="no_rekening" id="edit_no_rekening" class="igi-input" required></div>
          </div>
          <div class="mb-3">
            <label class="form-label-custom">Atas Nama</label>
            <div class="input-group-custom"><div class="igi"><i class="bi bi-person"></i></div>
              <input type="text" name="atas_nama" id="edit_atas_nama" class="igi-input" required></div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn-confirm-cancel" data-bs-dismiss="modal">Batal</button>
          <button type="submit" name="update" class="btn-save-bank" style="width:auto;padding:9px 22px;"><i class="bi bi-download"></i>Simpan</button>
        </div>
      </form>
    </div>
  </div>
</div>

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

// ── TOAST ──
function showToast(type, message) {
  const c = document.getElementById('toast-container');
  const icons = { success:'bi-check-circle-fill', danger:'bi-x-circle-fill', warning:'bi-exclamation-triangle-fill' };
  const t = document.createElement('div');
  t.className = `toast-item ${type}`;
  t.innerHTML = `<i class="bi ${icons[type]||'bi-bell-fill'}" style="font-size:1rem;"></i> ${message}`;
  c.appendChild(t);
  setTimeout(() => { t.style.animation='toastOut .3s ease forwards'; setTimeout(()=>t.remove(),300); }, 3500);
}

// ── LOGO FALLBACK ──
function handleLogoError(img) {
  const tried = parseInt(img.dataset.tried || '0');
  const abbr  = img.dataset.abbr  || '?';
  const color = img.dataset.color || '#1a2e4a';
  if (tried === 0 && img.dataset.src2) {
    img.dataset.tried = '1'; img.src = img.dataset.src2;
  } else if (tried === 1 && img.dataset.src3) {
    img.dataset.tried = '2'; img.src = img.dataset.src3;
  } else {
    const wrap = img.closest('.bank-logo-wrap');
    if (wrap) wrap.innerHTML = `<div style="width:38px;height:38px;border-radius:8px;background:${color};display:flex;align-items:center;justify-content:center;font-size:.68rem;font-weight:800;color:#fff;letter-spacing:.4px;">${abbr}</div>`;
  }
}

// ── EDIT ──
function openEdit(id, nama_bank, no_rekening, atas_nama) {
  document.getElementById('edit_id').value          = id;
  document.getElementById('edit_nama_bank').value   = nama_bank;
  document.getElementById('edit_no_rekening').value = no_rekening;
  document.getElementById('edit_atas_nama').value   = atas_nama;
  new bootstrap.Modal(document.getElementById('modalEdit')).show();
}

// ── CONFIRM HAPUS ──
let hapusTargetId = null;
function confirmHapus(id, namaBank, noRekening) {
  hapusTargetId = id;
  document.getElementById('confirmBankNama').textContent  = namaBank;
  document.getElementById('confirmBankNorek').textContent = noRekening;
  document.getElementById('confirmOverlay').classList.add('show');
}
function closeConfirm() {
  hapusTargetId = null;
  document.getElementById('confirmOverlay').classList.remove('show');
}
document.getElementById('confirmOverlay').addEventListener('click', function(e) {
  if (e.target === this) closeConfirm();
});

document.getElementById('confirmHapusBtn').addEventListener('click', function() {
  if (!hapusTargetId) return;
  const id   = hapusTargetId;
  const btn  = this;
  const card = document.getElementById('bankCard_' + id);
  btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Menghapus…';
  btn.disabled  = true;
  const fd = new FormData(); fd.append('id', id);
  fetch('hapus_bank.php', { method:'POST', body:fd })
    .then(r => r.json())
    .then(data => {
      closeConfirm();
      btn.innerHTML = '<i class="bi bi-trash3 me-1"></i>Hapus';
      btn.disabled  = false;
      if (data.success) {
        if (card) {
          card.style.transition = 'opacity .3s, transform .3s';
          card.style.opacity = '0'; card.style.transform = 'translateX(30px)';
          setTimeout(() => {
            card.style.transition = 'max-height .35s, margin .35s, padding .35s';
            card.style.overflow = 'hidden';
            card.style.maxHeight = card.offsetHeight + 'px';
            requestAnimationFrame(() => { card.style.maxHeight='0'; card.style.margin='0'; card.style.padding='0'; });
            setTimeout(() => { card.remove(); updateCounter(-1); checkEmpty(); }, 370);
          }, 300);
        }
        showToast('danger', data.message || 'Rekening berhasil dihapus.');
      } else {
        showToast('warning', data.message || 'Gagal menghapus data.');
      }
    })
    .catch(() => {
      closeConfirm();
      btn.innerHTML = '<i class="bi bi-trash3 me-1"></i>Hapus';
      btn.disabled  = false;
      showToast('warning', 'Terjadi kesalahan koneksi.');
    });
});

function updateCounter(delta) {
  const b = document.getElementById('badgeJumlah');
  if (b) b.textContent = Math.max(0, (parseInt(b.textContent)||0) + delta);
}
function checkEmpty() {
  const row = document.getElementById('bankRow');
  if (row && row.querySelectorAll('[id^="bankCard_"]').length === 0) {
    document.querySelector('.lc-body').innerHTML = `
      <div class="empty-state">
        <div class="empty-ring"><i class="bi bi-bank"></i></div>
        <div class="empty-title">Belum Ada Rekening</div>
        <div class="empty-sub">Gunakan form di sebelah kiri untuk menambahkan rekening.</div>
      </div>`;
  }
}

document.getElementById('formTambah').addEventListener('submit', function() {
  setTimeout(() => this.reset(), 500);
});
</script>
</body>
</html>