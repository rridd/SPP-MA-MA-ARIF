<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff_tu') {
  header("Location: ../auth/login.php");
  exit;
}
include "../config/koneksi.php";

/* ================= AUTO DETECT KOLOM DATABASE ================= */
function detectColumnName($koneksi, $table, $possibleNames) {
    $columns_query = mysqli_query($koneksi, "SHOW COLUMNS FROM $table");
    $existing_columns = [];
    while ($col = mysqli_fetch_assoc($columns_query)) {
        $existing_columns[] = strtolower($col['Field']);
    }
    foreach ($possibleNames as $name) {
        if (in_array(strtolower($name), $existing_columns)) return $name;
    }
    return null;
}

$col_nisn          = detectColumnName($koneksi, 'siswa', ['nisn', 'nomor_induk_siswa_nasional', 'nis']);
$col_nama          = detectColumnName($koneksi, 'siswa', ['nama_lengkap', 'nama_siswa', 'nama']);
$col_jk            = detectColumnName($koneksi, 'siswa', ['jk', 'jenis_kelamin', 'gender', 'kelamin']);
$col_tempat_lahir  = detectColumnName($koneksi, 'siswa', ['tempat_lahir', 'tmp_lahir', 'kota_lahir']);
$col_tgl_lahir     = detectColumnName($koneksi, 'siswa', ['tgl_lahir', 'tanggal_lahir', 'tgl_lhr']);
$col_no_telp       = detectColumnName($koneksi, 'siswa', ['no_telp', 'no_hp', 'telepon', 'nomor_hp', 'hp']);
$col_alamat        = detectColumnName($koneksi, 'siswa', ['alamat', 'almt', 'address']);
$col_foto          = detectColumnName($koneksi, 'siswa', ['foto', 'gambar', 'photo', 'image']);
$col_id_user       = detectColumnName($koneksi, 'siswa', ['id_user', 'user_id', 'id_pengguna']);
$col_kelas         = detectColumnName($koneksi, 'siswa', ['kelas', 'id_kelas', 'nama_kelas']);
$col_nama_ayah     = detectColumnName($koneksi, 'siswa', ['nama_ayah', 'ayah', 'nama_bapak']);
$col_nama_ibu      = detectColumnName($koneksi, 'siswa', ['nama_ibu', 'ibu']);
$col_nama_wali     = detectColumnName($koneksi, 'siswa', ['nama_wali', 'wali']);
$col_no_telp_ortu  = detectColumnName($koneksi, 'siswa', ['no_telp_ortu', 'no_hp_ortu', 'telp_ortu', 'hp_ortu']);
$col_pekerjaan_ayah= detectColumnName($koneksi, 'siswa', ['pekerjaan_ayah', 'kerja_ayah', 'pek_ayah']);
$col_pekerjaan_ibu = detectColumnName($koneksi, 'siswa', ['pekerjaan_ibu', 'kerja_ibu', 'pek_ibu']);
$col_status_siswa  = detectColumnName($koneksi, 'siswa', ['status_siswa', 'status', 'sts_siswa']);

/* ================= DATA HEADER ================= */
$id_user_login = $_SESSION['id_user'] ?? null;
$nama_user     = "Staff TU";
$jabatan_user  = "Staff Tata Usaha";
$foto_profil   = "../assets/img/profile-img.jpg";

if ($id_user_login) {
    $q_pegawai = mysqli_query($koneksi, "SELECT nama_lengkap, jabatan, foto FROM pegawai WHERE id_user='$id_user_login'");
    if ($q_pegawai && mysqli_num_rows($q_pegawai) > 0) {
        $d_pegawai    = mysqli_fetch_assoc($q_pegawai);
        $nama_user    = $d_pegawai['nama_lengkap'];
        $jabatan_user = $d_pegawai['jabatan'];
        if (!empty($d_pegawai['foto']) && file_exists("../assets/img/profile/" . $d_pegawai['foto'])) {
            $foto_profil = "../assets/img/profile/" . $d_pegawai['foto'];
        }
    }
}

/* ================= AMBIL DATA SISWA ================= */
$id = $_GET['id'] ?? null;
if (!$id) { header("Location: data_siswa.php"); exit; }

$query_siswa = mysqli_query($koneksi, "SELECT * FROM siswa WHERE id_siswa='$id'");
if (!$query_siswa) die("Error Query: " . mysqli_error($koneksi));
$s = mysqli_fetch_assoc($query_siswa);
if (!$s) {
    echo "<script>alert('Data siswa tidak ditemukan!'); window.location.href='data_siswa.php';</script>";
    exit;
}

/* ================= POPUP ================= */
$popupStatus = "";
$popupMsg    = "";

/* ================= PROSES UPDATE ================= */
if (isset($_POST['update'])) {
    $nisn         = mysqli_real_escape_string($koneksi, $_POST['nisn']);
    $nama_s       = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $jk           = mysqli_real_escape_string($koneksi, $_POST['jk']);
    $tempat_lahir = mysqli_real_escape_string($koneksi, $_POST['tempat_lahir']);
    $tgl_lahir    = mysqli_real_escape_string($koneksi, $_POST['tgl_lahir']);
    $no_telp      = mysqli_real_escape_string($koneksi, $_POST['no_telp']);
    $alamat       = mysqli_real_escape_string($koneksi, $_POST['alamat']);
    $id_u         = mysqli_real_escape_string($koneksi, $_POST['id_user']);
    $password     = $_POST['password'] ?? "";

    $nama_ayah       = mysqli_real_escape_string($koneksi, $_POST['nama_ayah'] ?? '');
    $nama_ibu        = mysqli_real_escape_string($koneksi, $_POST['nama_ibu'] ?? '');
    $nama_wali       = mysqli_real_escape_string($koneksi, $_POST['nama_wali'] ?? '');
    $no_telp_ortu    = mysqli_real_escape_string($koneksi, $_POST['no_telp_ortu'] ?? '');
    $pekerjaan_ayah  = mysqli_real_escape_string($koneksi, $_POST['pekerjaan_ayah'] ?? '');
    $pekerjaan_ibu   = mysqli_real_escape_string($koneksi, $_POST['pekerjaan_ibu'] ?? '');

    $status_siswa = null;
    if ($col_status_siswa) {
        if (isset($_POST['status_siswa']) && !empty($_POST['status_siswa'])) {
            $status_input = trim($_POST['status_siswa']);
            if (strtoupper($status_input) === 'AKTIF') $status_siswa = 'Aktif';
            elseif (strtoupper($status_input) === 'TIDAK AKTIF') $status_siswa = 'Tidak Aktif';
            else $status_siswa = $s[$col_status_siswa] ?? 'Aktif';
        } else {
            $status_siswa = $s[$col_status_siswa] ?? 'Aktif';
        }
        $status_siswa = mysqli_real_escape_string($koneksi, $status_siswa);
    }

    $kelas_value = mysqli_real_escape_string($koneksi, $_POST['kelas'] ?? '');

    $nama_foto_lama = $s[$col_foto] ?? "";
    $nama_foto_baru = $nama_foto_lama;

    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === 0) {
        $ekstensi      = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
        $folder_tujuan = "../assets/img/profile/";
        if (!is_dir($folder_tujuan)) mkdir($folder_tujuan, 0777, true);
        if (!empty($nama_foto_lama) && $nama_foto_lama !== 'default.png' && file_exists($folder_tujuan . $nama_foto_lama))
            unlink($folder_tujuan . $nama_foto_lama);
        $nama_foto_baru = "SIS_" . $nisn . "_" . time() . "." . $ekstensi;
        move_uploaded_file($_FILES['foto']['tmp_name'], $folder_tujuan . $nama_foto_baru);
    }

    $update_parts = [];
    if ($col_nisn)          $update_parts[] = "`$col_nisn`='$nisn'";
    if ($col_nama)          $update_parts[] = "`$col_nama`='$nama_s'";
    if ($col_jk)            $update_parts[] = "`$col_jk`='$jk'";
    if ($col_kelas)         $update_parts[] = "`$col_kelas`='$kelas_value'";
    if ($col_tempat_lahir)  $update_parts[] = "`$col_tempat_lahir`='$tempat_lahir'";
    if ($col_tgl_lahir)     $update_parts[] = "`$col_tgl_lahir`='$tgl_lahir'";
    if ($col_no_telp)       $update_parts[] = "`$col_no_telp`='$no_telp'";
    if ($col_alamat)        $update_parts[] = "`$col_alamat`='$alamat'";
    if ($col_foto)          $update_parts[] = "`$col_foto`='$nama_foto_baru'";
    if ($col_id_user)       $update_parts[] = "`$col_id_user`='$id_u'";
    if ($col_nama_ayah)     $update_parts[] = "`$col_nama_ayah`='$nama_ayah'";
    if ($col_nama_ibu)      $update_parts[] = "`$col_nama_ibu`='$nama_ibu'";
    if ($col_nama_wali)     $update_parts[] = "`$col_nama_wali`='$nama_wali'";
    if ($col_no_telp_ortu)  $update_parts[] = "`$col_no_telp_ortu`='$no_telp_ortu'";
    if ($col_pekerjaan_ayah)$update_parts[] = "`$col_pekerjaan_ayah`='$pekerjaan_ayah'";
    if ($col_pekerjaan_ibu) $update_parts[] = "`$col_pekerjaan_ibu`='$pekerjaan_ibu'";
    if ($col_status_siswa && $status_siswa !== null) $update_parts[] = "`$col_status_siswa`='$status_siswa'";

    $update_query = "UPDATE siswa SET " . implode(', ', $update_parts) . " WHERE id_siswa='$id'";
    $update       = mysqli_query($koneksi, $update_query);

    if ($update) {
        if (!empty($password)) {
            $pass_hash = password_hash($password, PASSWORD_DEFAULT);
            mysqli_query($koneksi, "UPDATE users SET password='$pass_hash' WHERE id_user='$id_u'");
        }
        $popupStatus = "success";
        $popupMsg    = "Data siswa berhasil diperbarui!";
        $query_siswa = mysqli_query($koneksi, "SELECT * FROM siswa WHERE id_siswa='$id'");
        $s           = mysqli_fetch_assoc($query_siswa);
    } else {
        $popupStatus = "error";
        $popupMsg    = "Gagal memperbarui data. Error: " . mysqli_error($koneksi);
    }
}

/* ================= SIDEBAR FLAGS ================= */
$page        = basename($_SERVER['PHP_SELF']);
$isMaster    = in_array($page, ['data_siswa.php','edit_siswa.php','data_pegawai.php','edit_pegawai.php','data_bank.php','data_spp.php','form_spp.php','notifikasi.php','siswa_tambah.php','siswa_view.php','tambah_pegawai.php','biodata.php']);
$isTransaksi = in_array($page, ['pembayaran_tunai.php']);
$isLaporan   = in_array($page, ['rekapitulasi.php']);

/* ================= STATUS HELPER ================= */
$status_raw   = trim($s[$col_status_siswa] ?? '');
$is_aktif     = in_array($status_raw, ['Aktif','AKTIF','aktif','Active','1']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <title>Edit Siswa | Sistem SPP</title>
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

    /* ── ANIMATIONS ── */
    @keyframes fadeUp { from { opacity:0; transform:translateY(12px); } to { opacity:1; transform:translateY(0); } }

    /* ── MAIN & FOOTER ── */
    #main { transition: margin-left .28s cubic-bezier(.4,0,.2,1); margin-left: 0; padding: 76px 14px 28px; min-height: 100vh; }
    @media (min-width: 769px) { #main { margin-left: var(--sidebar-w) !important; padding: 80px 28px 28px; } }

    #footer { transition: margin-left .28s cubic-bezier(.4,0,.2,1); margin-left: 0; padding: 13px 14px; border-top: 1px solid var(--border); text-align: center; font-size: .75rem; color: var(--text-muted); background: var(--card-bg); }
    #footer strong { color: var(--primary); }
    @media (min-width: 769px) { #footer { margin-left: var(--sidebar-w) !important; padding: 16px 28px; } }

    /* ── PAGE TITLE ── */
    .pg-header { margin-bottom: 24px; }
    .pg-header h1 { font-family: 'Playfair Display', serif; font-size: 1.7rem; font-weight: 700; color: var(--primary); margin-bottom: 4px; }
    .breadcrumb { background: none; padding: 0; margin: 0; }
    .breadcrumb-item, .breadcrumb-item a { font-size: .79rem; color: var(--text-muted); text-decoration: none; }
    .breadcrumb-item a:hover { color: var(--accent); }
    .breadcrumb-item.active { color: var(--accent); font-weight: 600; }
    .breadcrumb-item + .breadcrumb-item::before { color: var(--border); }

    /* ── MOBILE ── */
    @media (max-width: 768px) {
      #header { height: 56px; padding: 0 13px; }
      #sidebar { top: 56px; width: 240px; }
      #main { padding: 68px 12px 24px; }
      .hd-pname, .hd-prole, .hd-profile .bi-chevron-down { display: none; }
      .hd-profile { padding: 4px; gap: 0; }
      .hd-profile img { width: 31px; height: 31px; }
      .pg-header h1 { font-size: 1.45rem; }
    }

    /* ── CARD ── */
    .form-card { background: var(--card-bg); border: 1px solid var(--border); border-radius: 16px; box-shadow: 0 2px 14px rgba(26,46,74,.06); overflow: hidden; animation: fadeUp .4s .1s ease both; }
    .form-card .card-body { padding: 28px; }
    .form-card .card-title { font-family: 'Playfair Display', serif; font-size: 1.15rem; font-weight: 700; color: var(--primary); margin-bottom: 6px; display: flex; align-items: center; gap: 8px; }

    /* ── SECTION TITLE ── */
    .section-title { font-size: .82rem; font-weight: 700; color: var(--primary); margin: 20px 0 14px; padding-bottom: 8px; border-bottom: 1.5px solid var(--border); display: flex; align-items: center; gap: 7px; }

    /* ── STATUS BADGE ── */
    .status-badge { display: inline-flex; align-items: center; gap: 5px; padding: 5px 13px; border-radius: 20px; font-size: .72rem; font-weight: 700; text-transform: uppercase; letter-spacing: .5px; }
    .status-aktif { background: #dcfce7; color: #166534; border: 1.5px solid #86efac; }
    .status-tidak-aktif { background: #fee2e2; color: #dc2626; border: 1.5px solid #fca5a5; }

    /* ── FORM ELEMENTS ── */
    .form-label { font-size: .82rem; font-weight: 600; color: var(--text-main); margin-bottom: 6px; }
    .form-label small { font-weight: 400; color: var(--text-muted); }
    .form-control, .form-select {
      border: 1.5px solid var(--border); border-radius: 10px;
      padding: 9px 13px; font-size: .84rem; font-family: 'Plus Jakarta Sans', sans-serif;
      color: var(--text-main); background: var(--surface); transition: all .2s;
    }
    .form-control:focus, .form-select:focus {
      border-color: var(--primary); background: #fff;
      box-shadow: 0 0 0 3px rgba(26,46,74,.08); outline: none;
    }
    .form-control[readonly] { background: #f0f2f8; cursor: not-allowed; }
    .input-group .form-control { border-right: none; border-radius: 10px 0 0 10px; }
    .input-group .btn { border-radius: 0 10px 10px 0; border: 1.5px solid var(--border); border-left: none; background: var(--surface); color: var(--text-muted); }
    .input-group .btn:hover { background: var(--primary); color: #fff; border-color: var(--primary); }

    /* ── PHOTO ── */
    .photo-preview { width: 130px; height: 130px; border-radius: 50%; object-fit: cover; border: 4px solid var(--border); box-shadow: 0 4px 14px rgba(26,46,74,.1); transition: all .3s; }
    .photo-preview:hover { transform: scale(1.04); border-color: var(--primary); }
    .photo-container { position: relative; display: inline-block; }
    .change-photo-btn { position: absolute; bottom: 8px; right: 8px; background: var(--primary); color: #fff; border-radius: 50%; width: 36px; height: 36px; display: flex; align-items: center; justify-content: center; cursor: pointer; box-shadow: 0 2px 8px rgba(26,46,74,.3); transition: all .25s; }
    .change-photo-btn:hover { background: var(--accent); transform: scale(1.1); }

    /* ── INFO SIDEBAR ── */
    .info-card-grad { background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%); color: white; border-radius: 14px; padding: 20px; border: none; }
    .info-card-grad h6 { color: #fff; font-weight: 700; margin-bottom: 12px; }
    .info-card-grad p { font-size: .8rem; color: rgba(255,255,255,.75); margin-bottom: 7px; display: flex; align-items: center; gap: 7px; }

    .stats-card { border: 1px solid var(--border); border-radius: 14px; padding: 18px; background: var(--card-bg); }
    .stats-card h6 { font-weight: 700; color: var(--primary); margin-bottom: 12px; font-size: .87rem; }
    .stat-row { display: flex; justify-content: space-between; align-items: center; font-size: .8rem; color: var(--text-muted); padding: 5px 0; border-bottom: 1px solid var(--border); }
    .stat-row:last-child { border-bottom: none; }
    .stat-row span:last-child { font-weight: 700; color: var(--primary); }

    .tips-card { border: 1px solid var(--border); border-left: 4px solid var(--warning); border-radius: 14px; padding: 18px; background: var(--card-bg); }
    .tips-card h6 { font-weight: 700; color: var(--warning); margin-bottom: 10px; }
    .tips-card ul { padding-left: 16px; }
    .tips-card li { font-size: .79rem; color: var(--text-muted); line-height: 1.9; }

    /* ── BUTTONS ── */
    .btn-save { display: inline-flex; align-items: center; gap: 7px; padding: 9px 20px; border-radius: 10px; background: linear-gradient(135deg, var(--primary), var(--primary-light)); color: #fff; font-size: .84rem; font-weight: 600; border: none; cursor: pointer; transition: all .2s; box-shadow: 0 4px 12px rgba(26,46,74,.22); }
    .btn-save:hover { transform: translateY(-1px); box-shadow: 0 8px 20px rgba(26,46,74,.3); color: #fff; }
    .btn-back { display: inline-flex; align-items: center; gap: 7px; padding: 9px 18px; border-radius: 10px; border: 1.5px solid var(--border); background: var(--surface); color: var(--text-muted); font-size: .84rem; font-weight: 600; text-decoration: none; transition: all .2s; }
    .btn-back:hover { border-color: var(--primary); color: var(--primary); background: #fff; }
    .btn-form-action { display: flex; justify-content: flex-end; gap: 10px; padding-top: 18px; border-top: 1px solid var(--border); margin-top: 8px; }
  </style>
</head>
<body>

<!-- ══════ HEADER ══════ -->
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

<!-- OVERLAY -->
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
    <li><a href="dashboard.php" class="sb-link <?= $page=='dashboard.php'?'active':'' ?>"><i class="bi bi-grid-1x2"></i> Dashboard</a></li>
    <li>
      <a class="sb-link <?= $isMaster?'open':'' ?>" data-bs-toggle="collapse" data-bs-target="#sub-master" aria-expanded="<?= $isMaster?'true':'false' ?>">
        <i class="bi bi-database"></i> Master Data <i class="bi bi-chevron-down chev"></i>
      </a>
      <ul class="sb-sub collapse <?= $isMaster?'show':'' ?>" id="sub-master">
        <li><a href="data_siswa.php"   class="sb-sub-item <?= in_array($page,['data_siswa.php','siswa_tambah.php','edit_siswa.php','siswa_view.php'])?'active':'' ?>">Data Siswa</a></li>
        <li><a href="data_pegawai.php" class="sb-sub-item <?= in_array($page,['data_pegawai.php','tambah_pegawai.php','edit_pegawai.php'])?'active':'' ?>">Data Pegawai</a></li>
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

<!-- ══════ MAIN ══════ -->
<main id="main">

  <div class="pg-header">
    <h1>Edit Data Siswa</h1>
    <nav><ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="dashboard.php"><i class="bi bi-house-door"></i> Home</a></li>
      <li class="breadcrumb-item"><a href="data_siswa.php">Data Siswa</a></li>
      <li class="breadcrumb-item active">Edit</li>
    </ol></nav>
  </div>

  <div class="row g-4">

    <!-- ── FORM EDIT ── -->
    <div class="col-lg-8">
      <div class="form-card">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="card-title mb-0"><i class="bi bi-pencil-square"></i> Form Edit Siswa</h5>
            <?php if ($col_status_siswa && isset($s[$col_status_siswa])): ?>
            <span class="status-badge <?= $is_aktif ? 'status-aktif' : 'status-tidak-aktif' ?>">
              <i class="bi <?= $is_aktif ? 'bi-check-circle-fill' : 'bi-x-circle-fill' ?>"></i>
              <?= $is_aktif ? 'AKTIF' : 'TIDAK AKTIF' ?>
            </span>
            <?php endif; ?>
          </div>

          <form method="post" enctype="multipart/form-data">

            <!-- Foto -->
            <div class="mb-4 text-center">
              <div class="photo-container">
                <?php
                $foto_current = "../assets/img/profile/default.png";
                if (!empty($s[$col_foto]) && file_exists("../assets/img/profile/" . $s[$col_foto]))
                    $foto_current = "../assets/img/profile/" . $s[$col_foto];
                ?>
                <img src="<?= $foto_current ?>" class="photo-preview" id="photoPreview" alt="Foto Siswa">
                <label for="fotoInput" class="change-photo-btn" title="Ganti foto">
                  <i class="bi bi-camera-fill"></i>
                </label>
              </div>
              <input type="file" name="foto" id="fotoInput" class="d-none" accept="image/*">
              <p style="font-size:.75rem;color:var(--text-muted);margin-top:8px;">Klik ikon kamera untuk mengganti foto</p>
            </div>

            <!-- Identitas -->
            <div class="section-title"><i class="bi bi-person-badge"></i> Data Identitas</div>
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label">NISN <span class="text-danger">*</span></label>
                <input name="nisn" class="form-control" value="<?= htmlspecialchars($s[$col_nisn] ?? '') ?>" required placeholder="Nomor Induk Siswa Nasional">
              </div>
              <div class="col-md-6">
                <label class="form-label">Jenis Kelamin <span class="text-danger">*</span></label>
                <select name="jk" class="form-select" required>
                  <option value="">Pilih</option>
                  <option value="L" <?= ($s[$col_jk] ?? '') == 'L' ? 'selected' : '' ?>>Laki-laki</option>
                  <option value="P" <?= ($s[$col_jk] ?? '') == 'P' ? 'selected' : '' ?>>Perempuan</option>
                </select>
              </div>
              <div class="col-12">
                <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                <input name="nama" class="form-control" value="<?= htmlspecialchars($s[$col_nama] ?? '') ?>" required placeholder="Nama lengkap siswa">
              </div>
              <div class="col-md-4">
                <label class="form-label">Tempat Lahir</label>
                <input type="text" name="tempat_lahir" class="form-control" value="<?= htmlspecialchars($s[$col_tempat_lahir] ?? '') ?>" placeholder="Kota kelahiran">
              </div>
              <div class="col-md-4">
                <label class="form-label">Tanggal Lahir</label>
                <input type="date" name="tgl_lahir" class="form-control" value="<?= htmlspecialchars($s[$col_tgl_lahir] ?? '') ?>">
              </div>
              <div class="col-md-4">
                <label class="form-label">No. WA Siswa</label>
                <input type="text" name="no_telp" class="form-control" value="<?= htmlspecialchars($s[$col_no_telp] ?? '') ?>" placeholder="08xxx">
              </div>
              <div class="col-12">
                <label class="form-label">Alamat Lengkap</label>
                <textarea name="alamat" class="form-control" rows="2" placeholder="Alamat tempat tinggal"><?= htmlspecialchars($s[$col_alamat] ?? '') ?></textarea>
              </div>
            </div>

            <!-- Akademik -->
            <div class="section-title"><i class="bi bi-book"></i> Data Akademik</div>
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label">Kelas <span class="text-danger">*</span></label>
                <select name="kelas" class="form-select" required>
                  <option value="">-- Pilih Kelas --</option>
                  <optgroup label="Kelas X">
                    <option value="X.1"  <?= ($s[$col_kelas] ?? '') == 'X.1'  ? 'selected':'' ?>>X.1</option>
                    <option value="X.2"  <?= ($s[$col_kelas] ?? '') == 'X.2'  ? 'selected':'' ?>>X.2</option>
                    <option value="X.3"  <?= ($s[$col_kelas] ?? '') == 'X.3'  ? 'selected':'' ?>>X.3</option>
                  </optgroup>
                  <optgroup label="Kelas XI">
                    <option value="XI IPA 1" <?= ($s[$col_kelas] ?? '') == 'XI IPA 1' ? 'selected':'' ?>>XI IPA 1</option>
                    <option value="XI IPA 2" <?= ($s[$col_kelas] ?? '') == 'XI IPA 2' ? 'selected':'' ?>>XI IPA 2</option>
                    <option value="XI IPS 1" <?= ($s[$col_kelas] ?? '') == 'XI IPS 1' ? 'selected':'' ?>>XI IPS 1</option>
                    <option value="XI IPS 2" <?= ($s[$col_kelas] ?? '') == 'XI IPS 2' ? 'selected':'' ?>>XI IPS 2</option>
                  </optgroup>
                  <optgroup label="Kelas XII">
                    <option value="XII IPA 1" <?= ($s[$col_kelas] ?? '') == 'XII IPA 1' ? 'selected':'' ?>>XII IPA 1</option>
                    <option value="XII IPA 2" <?= ($s[$col_kelas] ?? '') == 'XII IPA 2' ? 'selected':'' ?>>XII IPA 2</option>
                    <option value="XII IPS 1" <?= ($s[$col_kelas] ?? '') == 'XII IPS 1' ? 'selected':'' ?>>XII IPS 1</option>
                    <option value="XII IPS 2" <?= ($s[$col_kelas] ?? '') == 'XII IPS 2' ? 'selected':'' ?>>XII IPS 2</option>
                  </optgroup>
                </select>
              </div>
              <?php if ($col_status_siswa): ?>
              <div class="col-md-6">
                <label class="form-label">Status Siswa <span class="text-danger">*</span></label>
                <select name="status_siswa" class="form-select" required>
                  <option value="AKTIF"       <?= $is_aktif  ? 'selected':'' ?>>Aktif</option>
                  <option value="TIDAK AKTIF" <?= !$is_aktif ? 'selected':'' ?>>Tidak Aktif</option>
                </select>
                <small style="font-size:.75rem;color:var(--text-muted);">Ubah ke "Tidak Aktif" jika siswa pindah/keluar/lulus</small>
              </div>
              <?php endif; ?>
            </div>

            <!-- Orang Tua -->
            <div class="section-title"><i class="bi bi-people"></i> Data Orang Tua / Wali</div>
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label">Nama Ayah</label>
                <div class="input-group">
                  <span class="input-group-text"><i class="bi bi-person" style="color:var(--info);"></i></span>
                  <input type="text" name="nama_ayah" class="form-control" value="<?= htmlspecialchars($s[$col_nama_ayah] ?? '') ?>" placeholder="Nama lengkap ayah">
                </div>
              </div>
              <div class="col-md-6">
                <label class="form-label">Pekerjaan Ayah</label>
                <input type="text" name="pekerjaan_ayah" class="form-control" value="<?= htmlspecialchars($s[$col_pekerjaan_ayah] ?? '') ?>" placeholder="Contoh: Wiraswasta, PNS">
              </div>
              <div class="col-md-6">
                <label class="form-label">Nama Ibu</label>
                <div class="input-group">
                  <span class="input-group-text"><i class="bi bi-person" style="color:var(--danger);"></i></span>
                  <input type="text" name="nama_ibu" class="form-control" value="<?= htmlspecialchars($s[$col_nama_ibu] ?? '') ?>" placeholder="Nama lengkap ibu">
                </div>
              </div>
              <div class="col-md-6">
                <label class="form-label">Pekerjaan Ibu</label>
                <input type="text" name="pekerjaan_ibu" class="form-control" value="<?= htmlspecialchars($s[$col_pekerjaan_ibu] ?? '') ?>" placeholder="Contoh: Ibu Rumah Tangga, Guru">
              </div>
              <div class="col-md-6">
                <label class="form-label">Nama Wali <small>(Opsional)</small></label>
                <div class="input-group">
                  <span class="input-group-text"><i class="bi bi-person-check" style="color:var(--warning);"></i></span>
                  <input type="text" name="nama_wali" class="form-control" value="<?= htmlspecialchars($s[$col_nama_wali] ?? '') ?>" placeholder="Nama wali siswa (opsional)">
                </div>
              </div>
              <div class="col-md-6">
                <label class="form-label">No. WA Orang Tua <span class="text-danger">*</span></label>
                <div class="input-group">
                  <span class="input-group-text"><i class="bi bi-telephone-fill" style="color:var(--success);"></i></span>
                  <input type="tel" name="no_telp_ortu" class="form-control" value="<?= htmlspecialchars($s[$col_no_telp_ortu] ?? '') ?>" placeholder="08123456789">
                </div>
                <small style="font-size:.75rem;color:var(--text-muted);">Nomor aktif yang bisa dihubungi</small>
              </div>
            </div>

            <!-- Akun -->
            <div class="section-title"><i class="bi bi-shield-lock"></i> Data Akun Login</div>
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label">ID User <small>(System)</small></label>
                <input name="id_user" class="form-control" value="<?= htmlspecialchars($s[$col_id_user] ?? '') ?>" readonly>
                <small style="font-size:.75rem;color:var(--text-muted);">ID ini digunakan untuk login sistem</small>
              </div>
              <div class="col-md-6">
                <label class="form-label">Password Baru <small>(Opsional)</small></label>
                <div class="input-group">
                  <input type="password" name="password" id="passwordInput" class="form-control" placeholder="Isi hanya jika ingin ubah password">
                  <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                    <i class="bi bi-eye"></i>
                  </button>
                </div>
                <small style="font-size:.75rem;color:var(--text-muted);">Kosongkan jika tidak ingin mengubah password</small>
              </div>
            </div>

            <div class="btn-form-action">
              <a href="data_siswa.php" class="btn-back"><i class="bi bi-arrow-left"></i> Kembali</a>
              <button type="submit" name="update" class="btn-save"><i class="bi bi-download"></i> Simpan Perubahan</button>
            </div>

          </form>
        </div>
      </div>
    </div>

    <!-- ── INFO SIDEBAR ── -->
    <div class="col-lg-4">

      <div class="info-card-grad mb-4" style="animation: fadeUp .4s .15s ease both;">
        <h6><i class="bi bi-info-circle me-2"></i>Informasi</h6>
        <p><i class="bi bi-check-circle-fill"></i> Sistem otomatis mendeteksi nama kolom database</p>
        <p><i class="bi bi-check-circle-fill"></i> Field bertanda <strong>*</strong> wajib diisi</p>
        <p><i class="bi bi-check-circle-fill"></i> Password dienkripsi secara otomatis</p>
        <p><i class="bi bi-check-circle-fill"></i> Format foto: JPG, PNG (Maks 2MB)</p>
        <p><i class="bi bi-check-circle-fill"></i> Data orang tua diupdate jika kolom tersedia</p>
        <p><i class="bi bi-check-circle-fill"></i> Status siswa dapat diubah sesuai kondisi aktual</p>
      </div>

      <!-- Statistik -->
      <div class="stats-card mb-4" style="animation: fadeUp .4s .2s ease both;">
        <h6><i class="bi bi-graph-up me-2"></i>Statistik Siswa</h6>
        <?php
        $statsQuery = "SELECT
          (SELECT COUNT(*) FROM siswa) AS total_siswa,
          (SELECT COUNT(*) FROM siswa WHERE `$col_jk`='L') AS total_laki,
          (SELECT COUNT(*) FROM siswa WHERE `$col_jk`='P') AS total_perempuan";
        if ($col_status_siswa) $statsQuery .= ",
          (SELECT COUNT(*) FROM siswa WHERE `$col_status_siswa` IN ('Aktif','AKTIF','aktif')) AS total_aktif,
          (SELECT COUNT(*) FROM siswa WHERE `$col_status_siswa` IN ('Tidak Aktif','TIDAK AKTIF','tidak aktif')) AS total_tidak_aktif";
        $stats = mysqli_fetch_assoc(mysqli_query($koneksi, $statsQuery));
        ?>
        <div class="stat-row"><span>Total Siswa</span><span style="color:var(--info);"><?= $stats['total_siswa'] ?> siswa</span></div>
        <div class="stat-row"><span>Laki-laki</span><span><?= $stats['total_laki'] ?> siswa</span></div>
        <div class="stat-row"><span>Perempuan</span><span style="color:var(--danger);"><?= $stats['total_perempuan'] ?> siswa</span></div>
        <?php if ($col_status_siswa): ?>
        <div class="stat-row"><span>Siswa Aktif</span><span style="color:var(--success);"><?= $stats['total_aktif'] ?? 0 ?> siswa</span></div>
        <div class="stat-row"><span>Tidak Aktif</span><span style="color:var(--text-muted);"><?= $stats['total_tidak_aktif'] ?? 0 ?> siswa</span></div>
        <?php endif; ?>
      </div>

      <!-- Tips -->
      <div class="tips-card" style="animation: fadeUp .4s .25s ease both;">
        <h6><i class="bi bi-lightbulb-fill me-2"></i>Tips Penting</h6>
        <ul>
          <li>Pastikan NISN sudah benar dan sesuai</li>
          <li>Gunakan foto dengan pencahayaan yang baik</li>
          <li>Verifikasi kembali data sebelum menyimpan</li>
          <li>Data orang tua penting untuk komunikasi</li>
          <li>Ubah status siswa jika sudah pindah/lulus</li>
          <li>Hubungi admin jika ada kendala</li>
        </ul>
      </div>

    </div>

  </div>

</main>

<footer id="footer">
  &copy; <?= date('Y') ?> &nbsp;&mdash;&nbsp; <strong>MA Ma'arif Cilageni Kadungora</strong>. All Rights Reserved.
</footer>

<script src="../assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/main.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
/* ── Sidebar toggle ── */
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

/* ── Toggle Password ── */
document.getElementById('togglePassword').addEventListener('click', function () {
  const pwd  = document.getElementById('passwordInput');
  const icon = this.querySelector('i');
  pwd.type   = pwd.type === 'password' ? 'text' : 'password';
  icon.classList.toggle('bi-eye');
  icon.classList.toggle('bi-eye-slash');
});

/* ── Preview Foto ── */
document.getElementById('fotoInput').addEventListener('change', function (e) {
  const file = e.target.files[0];
  if (!file) return;
  if (file.size > 2 * 1024 * 1024) {
    Swal.fire({ icon: 'error', title: 'Ukuran Terlalu Besar', text: 'Maksimal ukuran foto adalah 2MB' });
    this.value = ''; return;
  }
  if (!file.type.match('image.*')) {
    Swal.fire({ icon: 'error', title: 'Format Salah', text: 'Hanya file gambar yang diperbolehkan' });
    this.value = ''; return;
  }
  const reader = new FileReader();
  reader.onload = e => document.getElementById('photoPreview').src = e.target.result;
  reader.readAsDataURL(file);
});

/* ── Popup SweetAlert2 ── */
<?php if ($popupStatus): ?>
Swal.fire({
  icon: '<?= $popupStatus ?>',
  title: '<?= $popupStatus === 'success' ? 'Berhasil!' : 'Gagal!' ?>',
  text: '<?= addslashes($popupMsg) ?>',
  showConfirmButton: true,
  confirmButtonText: 'OK',
  timer: <?= $popupStatus === 'success' ? 2500 : 5000 ?>
}).then(() => {
  <?php if ($popupStatus === 'success'): ?>
  window.history.replaceState(null, null, window.location.pathname + '?id=<?= $id ?>');
  location.reload();
  <?php endif; ?>
});
<?php endif; ?>

/* ── Validasi Form ── */
document.querySelector('form').addEventListener('submit', function (e) {
  const nisn  = document.querySelector('input[name="nisn"]').value.trim();
  const nama  = document.querySelector('input[name="nama"]').value.trim();
  const jk    = document.querySelector('select[name="jk"]').value;
  const kelas = document.querySelector('select[name="kelas"]').value;
  if (!nisn || !nama || !jk || !kelas) {
    e.preventDefault();
    Swal.fire({ icon: 'warning', title: 'Data Tidak Lengkap', text: 'Mohon lengkapi semua field yang bertanda *' });
  }
});
</script>
</body>
</html>