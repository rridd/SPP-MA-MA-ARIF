<?php
session_start();
include "../config/koneksi.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff_tu') {
    header("Location: ../auth/login.php"); exit;
}

if (isset($_GET['hapus'])) {
    $id = mysqli_real_escape_string($koneksi, $_GET['hapus']);
    mysqli_query($koneksi, "DELETE FROM spp WHERE id_spp = '$id'");
    header("Location: data_spp.php?tab=spp&status=sukses_hapus"); exit;
}

if (isset($_GET['hapus_tahun'])) {
    $id = mysqli_real_escape_string($koneksi, $_GET['hapus_tahun']);
    mysqli_query($koneksi, "DELETE FROM tahun_ajaran WHERE id_tahun = '$id'");
    header("Location: data_spp.php?tab=tahun&status=sukses_hapus_tahun"); exit;
}

$active_tab = $_GET['tab'] ?? 'spp';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_spp'])) {
    $id_tahun    = mysqli_real_escape_string($koneksi, $_POST['id_tahun']);
    $kelas       = mysqli_real_escape_string($koneksi, $_POST['kelas']);
    $nominal     = mysqli_real_escape_string($koneksi, $_POST['nominal']);
    $jatuh_tempo = mysqli_real_escape_string($koneksi, $_POST['tanggal_jatuh_tempo']);
    if (!empty($_POST['id_spp'])) {
        $id_spp = mysqli_real_escape_string($koneksi, $_POST['id_spp']);
        mysqli_query($koneksi, "UPDATE spp SET id_tahun='$id_tahun', kelas='$kelas', nominal='$nominal', tanggal_jatuh_tempo='$jatuh_tempo' WHERE id_spp='$id_spp'");
        header("Location: data_spp.php?tab=spp&status=sukses_edit"); exit;
    } else {
        mysqli_query($koneksi, "INSERT INTO spp (id_tahun, kelas, nominal, tanggal_jatuh_tempo) VALUES ('$id_tahun','$kelas','$nominal','$jatuh_tempo')");
        header("Location: data_spp.php?tab=spp&status=sukses_tambah"); exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_tahun'])) {
    $tahun_ajaran = mysqli_real_escape_string($koneksi, $_POST['tahun_ajaran']);
    $status_ta    = mysqli_real_escape_string($koneksi, $_POST['status'] ?? 'tidak aktif');
    if (!empty($_POST['id_tahun_edit'])) {
        $id_t = mysqli_real_escape_string($koneksi, $_POST['id_tahun_edit']);
        mysqli_query($koneksi, "UPDATE tahun_ajaran SET tahun_ajaran='$tahun_ajaran', status='$status_ta' WHERE id_tahun='$id_t'");
        header("Location: data_spp.php?tab=tahun&status=sukses_edit_tahun"); exit;
    } else {
        mysqli_query($koneksi, "INSERT INTO tahun_ajaran (tahun_ajaran, status) VALUES ('$tahun_ajaran','$status_ta')");
        header("Location: data_spp.php?tab=tahun&status=sukses_tambah_tahun"); exit;
    }
}

$edit_tahun = null;
if (isset($_GET['edit_tahun'])) {
    $eid2 = mysqli_real_escape_string($koneksi, $_GET['edit_tahun']);
    $res2 = mysqli_query($koneksi, "SELECT * FROM tahun_ajaran WHERE id_tahun='$eid2'");
    if ($res2 && mysqli_num_rows($res2) > 0) {
        $edit_tahun = mysqli_fetch_assoc($res2);
        $active_tab = 'tahun';
    }
}

$filter_tahun   = mysqli_real_escape_string($koneksi, $_GET['id_tahun'] ?? '');
$where          = $filter_tahun ? "WHERE s.id_tahun = '$filter_tahun'" : "";
$data_spp       = mysqli_query($koneksi, "SELECT s.*, t.tahun_ajaran FROM spp s JOIN tahun_ajaran t ON s.id_tahun = t.id_tahun $where ORDER BY t.tahun_ajaran DESC, s.kelas ASC");
$tahun_list_tbl = mysqli_query($koneksi, "SELECT * FROM tahun_ajaran ORDER BY id_tahun DESC");

$totalSPP   = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) total FROM spp"))['total'];
$totalTahun = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) total FROM tahun_ajaran"))['total'];
$tahunAktif = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) total FROM tahun_ajaran WHERE status='aktif'"))['total'];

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

$jumlahNotif = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS t FROM pembayaran WHERE status='MENUNGGU'"))['t'] ?? 0;

$isMaster    = in_array($current_page, ['data_siswa.php','data_pegawai.php','data_bank.php','tambah_pegawai.php','notifikasi.php','data_spp.php','form_spp.php','biodata.php']);
$isTransaksi = in_array($current_page, ['pembayaran_tunai.php']);
$isLaporan   = in_array($current_page, ['rekapitulasi.php']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <title>Data SPP | Sistem SPP</title>
  <link href="../assets/img/apple-touch-icon.png" rel="icon">
  <link href="../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="../assets/css/style.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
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

    @keyframes fadeUp { from { opacity:0; transform:translateY(12px); } to { opacity:1; transform:translateY(0); } }
    @keyframes pulse  { 0%,100% { transform:scale(1); } 50% { transform:scale(1.15); } }
    .pulse-anim { animation: pulse 1.5s infinite; }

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

    /* ── MOBILE: hide nama & jabatan di header ── */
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

    /* ── STATS ROW: selalu 3 kolom sejajar ── */
    .stats-row {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 10px;
      margin-bottom: 22px;
    }
    .stat-card {
      background: var(--card-bg); border: 1px solid var(--border); border-radius: 14px;
      padding: 16px 18px; display: flex; align-items: center; gap: 13px;
      box-shadow: 0 2px 10px rgba(26,46,74,.05); transition: all .2s;
      animation: fadeUp .4s ease both;
    }
    .stat-card:hover { transform: translateY(-2px); box-shadow: 0 7px 22px rgba(26,46,74,.09); }
    .stat-card:nth-child(2) { animation-delay: .07s; }
    .stat-card:nth-child(3) { animation-delay: .14s; }

    /* Mobile: card vertikal agar tidak terlalu sempit */
    @media (max-width: 768px) {
      .stats-row { gap: 8px; }
      .stat-card { padding: 12px 8px; gap: 6px; flex-direction: column; align-items: flex-start; }
      .st-val { font-size: 1.1rem; }
      .st-lbl { font-size: .65rem; }
      .st-icon { width: 32px; height: 32px; font-size: .88rem; border-radius: 9px; }
    }

    .st-icon { width: 42px; height: 42px; border-radius: 11px; display: flex; align-items: center; justify-content: center; font-size: 1.15rem; flex-shrink: 0; }
    .st-icon.blue { background: #eef2ff; color: #4361ee; }
    .st-icon.teal { background: #e0f2f1; color: #00897b; }
    .st-icon.gold { background: #fef9ec; color: #d4920e; }
    .st-val { font-size: 1.38rem; font-weight: 700; color: var(--primary); line-height: 1; margin-bottom: 3px; }
    .st-lbl { font-size: .74rem; color: var(--text-muted); font-weight: 500; }

    .tab-nav { display: flex; gap: 0; margin-bottom: 22px; border-bottom: 2px solid var(--border); }
    .tab-btn { display: inline-flex; align-items: center; gap: 7px; padding: 11px 20px; font-size: .83rem; font-weight: 600; color: var(--text-muted); background: none; border: none; border-bottom: 2px solid transparent; margin-bottom: -2px; cursor: pointer; transition: all .2s; text-decoration: none; font-family: 'Plus Jakarta Sans', sans-serif; }
    .tab-btn:hover { color: var(--primary); }
    .tab-btn.active { color: var(--primary); border-bottom-color: var(--primary); }
    .tab-count { display: inline-flex; align-items: center; justify-content: center; min-width: 20px; height: 20px; padding: 0 6px; border-radius: 20px; font-size: .69rem; font-weight: 700; background: #eef2ff; color: #3b52c4; }
    .tab-btn.active .tab-count { background: var(--primary); color: #fff; }

    .data-card { background: var(--card-bg); border: 1px solid var(--border); border-radius: 16px; box-shadow: 0 2px 14px rgba(26,46,74,.06); overflow: hidden; animation: fadeUp .4s .1s ease both; }
    .dc-header { padding: 20px 22px 17px; border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 11px; }
    .dc-title { font-family: 'Playfair Display', serif; font-size: 1.1rem; font-weight: 700; color: var(--primary); margin: 0; }
    .dc-sub { font-size: .77rem; color: var(--text-muted); margin: 2px 0 0; }
    .toolbar { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }

    .btn-add-s { display: inline-flex; align-items: center; gap: 7px; padding: 9px 17px; border-radius: 10px; background: linear-gradient(135deg, var(--primary), var(--primary-light)); color: #fff; font-size: .83rem; font-weight: 600; text-decoration: none; border: none; cursor: pointer; transition: all .2s; box-shadow: 0 4px 12px rgba(26,46,74,.22); white-space: nowrap; font-family: 'Plus Jakarta Sans', sans-serif; }
    .btn-add-s:hover { transform: translateY(-1px); box-shadow: 0 8px 20px rgba(26,46,74,.3); color: #fff; }
    .btn-refresh { width: 38px; height: 38px; border-radius: 10px; border: 1.5px solid var(--border); background: var(--surface); display: flex; align-items: center; justify-content: center; color: var(--text-muted); font-size: 1rem; cursor: pointer; transition: all .2s; text-decoration: none; }
    .btn-refresh:hover { border-color: var(--primary); color: var(--primary); background: #fff; }

    .filter-select { border: 1.5px solid var(--border); border-radius: 10px; padding: 7px 12px; font-size: .82rem; font-family: 'Plus Jakarta Sans', sans-serif; color: var(--text-main); background: var(--surface); outline: none; cursor: pointer; transition: all .2s; min-width: 175px; height: 38px; }
    .filter-select:focus { border-color: var(--primary); background: #fff; }
    .filter-label { font-size: .8rem; font-weight: 600; color: var(--text-muted); white-space: nowrap; }

    table.spp-table { width: 100%; border-collapse: collapse; }
    table.spp-table thead tr { background: var(--surface); }
    table.spp-table thead th { padding: 12px 17px; font-size: .73rem; font-weight: 700; letter-spacing: .9px; text-transform: uppercase; color: var(--text-muted); border-bottom: 1px solid var(--border); white-space: nowrap; }
    table.spp-table thead th.tc { text-align: center; }
    table.spp-table tbody tr { border-bottom: 1px solid var(--border); transition: background .12s; }
    table.spp-table tbody tr:last-child { border-bottom: none; }
    table.spp-table tbody tr:hover { background: #f8f9fd; }
    table.spp-table tbody td { padding: 13px 17px; font-size: .84rem; color: var(--text-main); vertical-align: middle; }
    table.spp-table tbody td.tc { text-align: center; }
    .t-num { font-size: .77rem; font-weight: 600; color: var(--text-muted); }

    .badge-tahun { display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; background: #fef9ec; color: #b07d10; border: 1px solid #f0d98c; border-radius: 6px; font-size: .76rem; font-weight: 700; }
    .badge-kelas { display: inline-block; padding: 4px 10px; border-radius: 6px; font-size: .76rem; font-weight: 700; background: #eef2ff; color: #3b52c4; border: 1px solid #c7d2fe; }
    .badge-aktif { display: inline-flex; align-items: center; gap: 4px; padding: 4px 10px; background: #edfaf4; color: #166534; border: 1px solid #a7f3d0; border-radius: 6px; font-size: .76rem; font-weight: 700; }
    .badge-nonaktif { display: inline-flex; align-items: center; gap: 4px; padding: 4px 10px; background: #fff0f3; color: #9f1239; border: 1px solid #fecdd3; border-radius: 6px; font-size: .76rem; font-weight: 700; }

    .nominal-cell { display: flex; align-items: center; gap: 8px; }
    .nominal-icon { width: 30px; height: 30px; border-radius: 8px; background: #edfaf4; color: var(--success); display: flex; align-items: center; justify-content: center; font-size: .85rem; flex-shrink: 0; }
    .nominal-val { font-weight: 700; font-size: .9rem; color: var(--success); }
    .due-cell { display: flex; align-items: center; gap: 6px; font-size: .83rem; color: var(--text-main); }
    .due-cell i { color: var(--text-muted); font-size: .8rem; }

    .act-group { display: flex; align-items: center; gap: 5px; justify-content: center; }
    .btn-act { width: 32px; height: 32px; border-radius: 9px; border: 1.5px solid; display: flex; align-items: center; justify-content: center; font-size: .84rem; text-decoration: none; cursor: pointer; transition: all .2s; background: transparent; }
    .btn-edit-r { border-color: var(--warning); color: var(--warning); }
    .btn-edit-r:hover { background: var(--warning); color: #fff; box-shadow: 0 3px 10px rgba(245,158,11,.35); transform: translateY(-1px); }
    .btn-del-r { border-color: var(--danger); color: var(--danger); }
    .btn-del-r:hover { background: var(--danger); color: #fff; box-shadow: 0 3px 10px rgba(231,76,107,.35); transform: translateY(-1px); }

    .two-col { display: grid; grid-template-columns: 1fr 300px; gap: 20px; align-items: start; }
    .form-panel { background: var(--card-bg); border: 1px solid var(--border); border-radius: 16px; box-shadow: 0 2px 14px rgba(26,46,74,.06); padding: 22px; animation: fadeUp .4s .15s ease both; }
    .form-panel-title { font-family: 'Playfair Display', serif; font-size: 1rem; font-weight: 700; color: var(--primary); margin: 0 0 16px; padding-bottom: 12px; border-bottom: 1px solid var(--border); display: flex; align-items: center; gap: 8px; }
    .form-panel label { font-size: .78rem; font-weight: 600; color: var(--text-main); display: block; margin-bottom: 5px; }
    .form-panel .form-control, .form-panel .form-select { font-family: 'Plus Jakarta Sans', sans-serif; font-size: .83rem; border: 1.5px solid var(--border); border-radius: 9px; padding: 8px 12px; width: 100%; color: var(--text-main); background: var(--surface); transition: all .2s; height: 38px; }
    .form-panel .form-control:focus, .form-panel .form-select:focus { outline: none; border-color: var(--primary); box-shadow: 0 0 0 3px rgba(26,46,74,.08); background: #fff; }
    .form-panel .field-group { margin-bottom: 13px; }
    .form-hint { font-size: .72rem; color: var(--text-muted); margin-top: 3px; }
    .btn-submit { width: 100%; padding: 10px; background: linear-gradient(135deg, var(--primary), var(--primary-light)); color: #fff; border: none; border-radius: 10px; font-size: .84rem; font-weight: 600; font-family: 'Plus Jakarta Sans', sans-serif; cursor: pointer; transition: all .2s; display: flex; align-items: center; justify-content: center; gap: 7px; }
    .btn-submit:hover { transform: translateY(-1px); box-shadow: 0 6px 16px rgba(26,46,74,.25); }
    .btn-cancel-form { width: 100%; margin-top: 8px; padding: 9px; background: #fff; color: var(--text-muted); border: 1.5px solid var(--border); border-radius: 10px; font-size: .82rem; font-weight: 600; font-family: 'Plus Jakarta Sans', sans-serif; cursor: pointer; text-decoration: none; display: flex; align-items: center; justify-content: center; gap: 6px; transition: all .2s; }
    .btn-cancel-form:hover { background: var(--surface); color: var(--text-main); }

    .empty-state { text-align: center; padding: 55px 20px; color: var(--text-muted); }
    .empty-state i { font-size: 2.8rem; margin-bottom: 10px; opacity: .35; display: block; }
    .empty-state p { font-size: .86rem; }
    .table-footer { padding: 12px 18px; border-top: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; }
    .tf-count { font-size: .79rem; color: var(--text-muted); }
    .tf-count strong { color: var(--primary); }

    @media (max-width: 992px) { .two-col { grid-template-columns: 1fr; } }
  </style>
</head>
<body>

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
            <span class="dd-jabatan"><?= htmlspecialchars($jabatan_user) ?></span>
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

<div class="sb-overlay" id="sidebarOverlay"></div>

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

<main id="main">
  <div class="pg-header">
    <h1>Data SPP</h1>
    <nav><ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="dashboard.php"><i class="bi bi-house-door"></i> Home</a></li>
      <li class="breadcrumb-item">Master Data</li>
      <li class="breadcrumb-item active">Data SPP</li>
    </ol></nav>
  </div>

  <div class="stats-row">
    <div class="stat-card">
      <div class="st-icon blue"><i class="bi bi-receipt"></i></div>
      <div><div class="st-val"><?= number_format($totalSPP) ?></div><div class="st-lbl">Total Data SPP</div></div>
    </div>
    <div class="stat-card">
      <div class="st-icon teal"><i class="bi bi-calendar3"></i></div>
      <div><div class="st-val"><?= number_format($totalTahun) ?></div><div class="st-lbl">Tahun Ajaran</div></div>
    </div>
    <div class="stat-card">
      <div class="st-icon gold"><i class="bi bi-check-circle"></i></div>
      <div><div class="st-val"><?= number_format($tahunAktif) ?></div><div class="st-lbl">Tahun Aktif</div></div>
    </div>
  </div>

  <div class="tab-nav">
    <a href="?tab=spp<?= $filter_tahun ? '&id_tahun='.$filter_tahun : '' ?>"
       class="tab-btn <?= $active_tab==='spp'?'active':'' ?>">
      <i class="bi bi-cash-coin"></i> Data SPP <span class="tab-count"><?= $totalSPP ?></span>
    </a>
    <a href="?tab=tahun" class="tab-btn <?= $active_tab==='tahun'?'active':'' ?>">
      <i class="bi bi-calendar3"></i> Tahun Ajaran <span class="tab-count"><?= $totalTahun ?></span>
    </a>
  </div>

  <?php if ($active_tab === 'spp'): ?>
  <div class="data-card">
    <div class="dc-header">
      <div>
        <p class="dc-title">Daftar Data SPP</p>
        <p class="dc-sub">Kelola nominal SPP per kelas dan tahun ajaran</p>
      </div>
      <div class="toolbar">
        <form method="GET" id="filterForm" style="display:contents;">
          <input type="hidden" name="tab" value="spp">
          <label class="filter-label"><i class="bi bi-funnel me-1"></i>Filter:</label>
          <select name="id_tahun" class="filter-select" onchange="document.getElementById('filterForm').submit()">
            <option value="">— Semua Tahun —</option>
            <?php
              $tl = mysqli_query($koneksi, "SELECT * FROM tahun_ajaran ORDER BY id_tahun DESC");
              while ($t = mysqli_fetch_assoc($tl)):
            ?>
              <option value="<?= $t['id_tahun'] ?>" <?= $filter_tahun == $t['id_tahun'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($t['tahun_ajaran']) ?>
              </option>
            <?php endwhile; ?>
          </select>
        </form>
        <?php if ($filter_tahun): ?>
          <a href="?tab=spp" class="btn-refresh" title="Hapus filter"><i class="bi bi-x-lg"></i></a>
        <?php endif; ?>
        <a href="?tab=spp" class="btn-refresh" title="Refresh"><i class="bi bi-arrow-clockwise"></i></a>
        <a href="form_spp.php" class="btn-add-s"><i class="bi bi-plus-lg"></i> Tambah Data SPP</a>
      </div>
    </div>
    <div style="overflow-x:auto;">
      <table class="spp-table">
        <thead>
          <tr>
            <th class="tc" style="width:50px;">No</th>
            <th>Tahun Ajaran</th>
            <th>Kelas</th>
            <th>Nominal SPP</th>
            <th>Jatuh Tempo</th>
            <th class="tc" style="width:100px;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php
            $no = 1;
            if ($data_spp && mysqli_num_rows($data_spp) > 0):
              while ($row = mysqli_fetch_assoc($data_spp)):
          ?>
          <tr>
            <td class="tc t-num"><?= str_pad($no++, 2, '0', STR_PAD_LEFT) ?></td>
            <td><span class="badge-tahun"><i class="bi bi-calendar3"></i> <?= htmlspecialchars($row['tahun_ajaran']) ?></span></td>
            <td><span class="badge-kelas"><?= htmlspecialchars($row['kelas']) ?></span></td>
            <td>
              <div class="nominal-cell">
                <div class="nominal-icon"><i class="bi bi-cash-stack"></i></div>
                <span class="nominal-val">Rp <?= number_format($row['nominal'], 0, ',', '.') ?></span>
              </div>
            </td>
            <td><div class="due-cell"><i class="bi bi-calendar-event"></i><?= date('d M Y', strtotime($row['tanggal_jatuh_tempo'])) ?></div></td>
            <td class="tc">
              <div class="act-group">
                <a href="form_spp.php?edit=<?= $row['id_spp'] ?>" class="btn-act btn-edit-r" title="Edit"><i class="bi bi-pencil"></i></a>
                <a href="?hapus=<?= $row['id_spp'] ?>&tab=spp<?= $filter_tahun ? '&id_tahun='.$filter_tahun : '' ?>"
                   class="btn-act btn-del-r btn-hapus-spp" title="Hapus"><i class="bi bi-trash3"></i></a>
              </div>
            </td>
          </tr>
          <?php endwhile; else: ?>
          <tr><td colspan="6">
            <div class="empty-state"><i class="bi bi-inbox"></i><p>Belum ada data SPP<?= $filter_tahun ? ' untuk tahun ajaran yang dipilih' : '' ?>.</p></div>
          </td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
    <div class="table-footer">
      <div class="tf-count">Menampilkan <strong><?= $totalSPP ?></strong> data SPP</div>
    </div>
  </div>

  <?php else: ?>
  <div class="two-col">
    <div class="data-card">
      <div class="dc-header">
        <div>
          <p class="dc-title">Daftar Tahun Ajaran</p>
          <p class="dc-sub">Kelola tahun ajaran yang tersedia</p>
        </div>
        <div class="toolbar">
          <a href="?tab=tahun" class="btn-refresh" title="Refresh"><i class="bi bi-arrow-clockwise"></i></a>
        </div>
      </div>
      <div style="overflow-x:auto;">
        <table class="spp-table">
          <thead>
            <tr>
              <th class="tc" style="width:50px;">No</th>
              <th>Tahun Ajaran</th>
              <th class="tc" style="width:140px;">Status</th>
              <th class="tc" style="width:100px;">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php
              $no2 = 1;
              if ($tahun_list_tbl && mysqli_num_rows($tahun_list_tbl) > 0):
                while ($ta = mysqli_fetch_assoc($tahun_list_tbl)):
                  $st = strtolower($ta['status'] ?? '');
            ?>
            <tr>
              <td class="tc t-num"><?= str_pad($no2++, 2, '0', STR_PAD_LEFT) ?></td>
              <td><span class="badge-tahun"><i class="bi bi-calendar3"></i> <?= htmlspecialchars($ta['tahun_ajaran']) ?></span></td>
              <td class="tc">
                <?php if ($st === 'aktif'): ?>
                  <span class="badge-aktif"><i class="bi bi-check-circle-fill"></i> Aktif</span>
                <?php else: ?>
                  <span class="badge-nonaktif"><i class="bi bi-x-circle-fill"></i> Tidak Aktif</span>
                <?php endif; ?>
              </td>
              <td class="tc">
                <div class="act-group">
                  <a href="?tab=tahun&edit_tahun=<?= $ta['id_tahun'] ?>" class="btn-act btn-edit-r" title="Edit"><i class="bi bi-pencil"></i></a>
                  <a href="?hapus_tahun=<?= $ta['id_tahun'] ?>" class="btn-act btn-del-r btn-hapus-tahun" title="Hapus"><i class="bi bi-trash3"></i></a>
                </div>
              </td>
            </tr>
            <?php endwhile; else: ?>
            <tr><td colspan="4"><div class="empty-state"><i class="bi bi-inbox"></i><p>Belum ada tahun ajaran.</p></div></td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
      <div class="table-footer">
        <div class="tf-count">Total <strong><?= $totalTahun ?></strong> tahun ajaran</div>
      </div>
    </div>

    <div class="form-panel">
      <div class="form-panel-title">
        <i class="bi bi-<?= $edit_tahun ? 'pencil-square' : 'plus-circle-fill' ?>"></i>
        <?= $edit_tahun ? 'Edit Tahun Ajaran' : 'Tambah Tahun Ajaran' ?>
      </div>
      <form method="POST" action="?tab=tahun">
        <input type="hidden" name="aksi_tahun" value="1">
        <?php if ($edit_tahun): ?>
          <input type="hidden" name="id_tahun_edit" value="<?= $edit_tahun['id_tahun'] ?>">
        <?php endif; ?>
        <div class="field-group">
          <label>Tahun Ajaran</label>
          <input type="text" name="tahun_ajaran" class="form-control"
                 placeholder="Contoh: 2024/2025"
                 value="<?= $edit_tahun ? htmlspecialchars($edit_tahun['tahun_ajaran']) : '' ?>"
                 required>
          <div class="form-hint">Format: YYYY/YYYY</div>
        </div>
        <div class="field-group">
          <label>Status</label>
          <select name="status" class="form-select" required>
            <option value="aktif"       <?= ($edit_tahun && strtolower($edit_tahun['status']) === 'aktif') ? 'selected' : '' ?>>Aktif</option>
            <option value="tidak aktif" <?= (!$edit_tahun || strtolower($edit_tahun['status']) !== 'aktif') ? 'selected' : '' ?>>Tidak Aktif</option>
          </select>
        </div>
        <button type="submit" class="btn-submit">
          <i class="bi bi-<?= $edit_tahun ? 'check-lg' : 'plus-lg' ?>"></i>
          <?= $edit_tahun ? 'Simpan Perubahan' : 'Tambah Tahun Ajaran' ?>
        </button>
        <?php if ($edit_tahun): ?>
          <a href="?tab=tahun" class="btn-cancel-form"><i class="bi bi-x-lg"></i> Batal Edit</a>
        <?php endif; ?>
      </form>
    </div>
  </div>
  <?php endif; ?>
</main>

<footer id="footer">
  &copy; <?= date('Y') ?> &nbsp;&mdash;&nbsp; <strong>MA Ma'arif Cilageni Kadungora</strong>. All Rights Reserved.
</footer>

<script src="../assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/main.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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

document.querySelectorAll('.btn-hapus-spp').forEach(btn => {
  btn.addEventListener('click', function (e) {
    e.preventDefault();
    const href = this.getAttribute('href');
    Swal.fire({
      title: 'Hapus Data SPP?', text: 'Data yang dihapus tidak dapat dikembalikan.',
      icon: 'warning', iconColor: '#e74c6b', showCancelButton: true,
      confirmButtonColor: '#e74c6b', cancelButtonColor: '#6b7280',
      confirmButtonText: 'Ya, Hapus', cancelButtonText: 'Batal'
    }).then(result => { if (result.isConfirmed) document.location.href = href; });
  });
});

document.querySelectorAll('.btn-hapus-tahun').forEach(btn => {
  btn.addEventListener('click', function (e) {
    e.preventDefault();
    const href = this.getAttribute('href');
    Swal.fire({
      title: 'Hapus Tahun Ajaran?', text: 'Semua data SPP terkait mungkin terpengaruh!',
      icon: 'warning', iconColor: '#e74c6b', showCancelButton: true,
      confirmButtonColor: '#e74c6b', cancelButtonColor: '#6b7280',
      confirmButtonText: 'Ya, Hapus', cancelButtonText: 'Batal'
    }).then(result => { if (result.isConfirmed) document.location.href = href; });
  });
});

const sp = new URLSearchParams(window.location.search).get('status');
const msgs = {
  sukses_tambah:       ['success', 'Berhasil!',  'Data SPP berhasil ditambahkan.'],
  sukses_edit:         ['success', 'Berhasil!',  'Data SPP berhasil diperbarui.'],
  sukses_hapus:        ['success', 'Terhapus!',  'Data SPP berhasil dihapus.'],
  sukses_tambah_tahun: ['success', 'Berhasil!',  'Tahun ajaran berhasil ditambahkan.'],
  sukses_edit_tahun:   ['success', 'Berhasil!',  'Tahun ajaran berhasil diperbarui.'],
  sukses_hapus_tahun:  ['success', 'Terhapus!',  'Tahun ajaran berhasil dihapus.'],
};
if (sp && msgs[sp]) {
  const [icon, title, text] = msgs[sp];
  Swal.fire({ icon, title, text, timer: 2200, showConfirmButton: false });
  const url = new URL(window.location);
  url.searchParams.delete('status');
  window.history.replaceState(null, null, url.toString());
}
</script>
</body>
</html>