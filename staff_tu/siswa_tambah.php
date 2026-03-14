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

if (isset($_POST['simpan'])) {
    $nisn           = mysqli_real_escape_string($koneksi, $_POST['nisn']);
    $nama_mhs       = mysqli_real_escape_string($koneksi, $_POST['nama_lengkap']);
    $jk             = mysqli_real_escape_string($koneksi, $_POST['jk']);
    $tempat_lahir   = mysqli_real_escape_string($koneksi, $_POST['tempat_lahir']);
    $tgl_lahir      = mysqli_real_escape_string($koneksi, $_POST['tgl_lahir']);
    $kelas          = mysqli_real_escape_string($koneksi, $_POST['kelas']);
    $no_telp        = mysqli_real_escape_string($koneksi, $_POST['no_telp']);
    $alamat         = mysqli_real_escape_string($koneksi, $_POST['alamat']);
    $password       = mysqli_real_escape_string($koneksi, $_POST['password']);
    $nama_ayah      = mysqli_real_escape_string($koneksi, $_POST['nama_ayah']);
    $nama_ibu       = mysqli_real_escape_string($koneksi, $_POST['nama_ibu']);
    $nama_wali      = mysqli_real_escape_string($koneksi, $_POST['nama_wali'] ?? '');
    $no_telp_ortu   = mysqli_real_escape_string($koneksi, $_POST['no_telp_ortu']);
    $pekerjaan_ayah = mysqli_real_escape_string($koneksi, $_POST['pekerjaan_ayah'] ?? '');
    $pekerjaan_ibu  = mysqli_real_escape_string($koneksi, $_POST['pekerjaan_ibu'] ?? '');

    $status_input = $_POST['status_siswa'] ?? 'AKTIF';
    if (strtoupper(trim($status_input)) === 'AKTIF') {
        $status_siswa = 'Aktif';
    } else {
        $status_siswa = 'Tidak Aktif';
    }
    $status_siswa = mysqli_real_escape_string($koneksi, $status_siswa);

    $nama_foto_baru = "default.png";
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === 0) {
        $ekstensi = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
        $folder_tujuan = "../assets/img/profile/";
        if (!is_dir($folder_tujuan)) mkdir($folder_tujuan, 0777, true);
        $nama_foto_baru = "SISWA_" . $nisn . "." . $ekstensi;
        move_uploaded_file($_FILES['foto']['tmp_name'], $folder_tujuan . $nama_foto_baru);
    }

    $cek_nisn_siswa = mysqli_query($koneksi, "SELECT 1 FROM siswa WHERE nisn='$nisn'");
    $cek_nisn_users = mysqli_query($koneksi, "SELECT 1 FROM users WHERE username='$nisn'");

    if (mysqli_num_rows($cek_nisn_siswa) > 0 || mysqli_num_rows($cek_nisn_users) > 0) {
        $popupStatus = "error";
        $popupMsg    = "Gagal! NISN $nisn sudah terdaftar di sistem.";
    } else {
        mysqli_begin_transaction($koneksi);

        $q_user = "INSERT INTO users (username, password, role) VALUES ('$nisn', '$password', 'siswa')";
        $result_user = mysqli_query($koneksi, $q_user);

        if (!$result_user) {
            mysqli_rollback($koneksi);
            $popupStatus = "error";
            $popupMsg    = "Error tabel users: " . mysqli_error($koneksi);
        } else {
            $id_user_baru = mysqli_insert_id($koneksi);

            $q_siswa = "INSERT INTO siswa
                (nisn, nama_lengkap, jk, tempat_lahir, tgl_lahir, kelas, no_telp, alamat, foto, id_user, status_siswa,
                 nama_ayah, nama_ibu, nama_wali, no_telp_ortu, pekerjaan_ayah, pekerjaan_ibu)
                VALUES ('$nisn','$nama_mhs','$jk','$tempat_lahir','$tgl_lahir','$kelas','$no_telp','$alamat',
                '$nama_foto_baru','$id_user_baru','$status_siswa',
                '$nama_ayah','$nama_ibu','$nama_wali','$no_telp_ortu','$pekerjaan_ayah','$pekerjaan_ibu')";

            $result_siswa = mysqli_query($koneksi, $q_siswa);

            if (!$result_siswa) {
                mysqli_rollback($koneksi);
                $popupStatus = "error";
                $popupMsg    = "Error tabel siswa: " . mysqli_error($koneksi);
            } else {
                mysqli_commit($koneksi);
                $popupStatus = "success";
                $popupMsg    = "Data siswa beserta data orang tua berhasil disimpan.";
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
    <title>Tambah Siswa | SPP MA Ma'arif</title>
    <link href="../assets/img/apple-touch-icon.png" rel="icon">
    <link href="../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <style>
    /* ══════════════════════════════
       ROOT & RESET
    ══════════════════════════════ */
    :root {
        --primary:#1a2e4a; --primary-light:#243d61; --accent:#c9a84c;
        --surface:#f4f6fb; --card-bg:#ffffff; --border:#e5e8f0;
        --text-main:#1a2033; --text-muted:#7a84a0;
        --success:#2dbd6e; --danger:#e74c6b; --info:#3b9ede; --warning:#f59e0b;
        --sidebar-w:258px;
        --c1:#4154f1; --c1l:#eef0ff; --c1d:#2e3fd3;
        --c2:#fd7e14; --c2l:#fff3e8; --c2d:#c45e00;
        --c3:#198754; --c3l:#e8faf0;
        --rad:12px;
    }
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    html { -webkit-text-size-adjust: 100%; }
    body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--surface); color: var(--text-main); overflow-x: hidden; }

    /* ══════════════════════════════
       HEADER
    ══════════════════════════════ */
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

    /* ══════════════════════════════
       SIDEBAR
    ══════════════════════════════ */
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

    /* ══════════════════════════════
       OVERLAY
    ══════════════════════════════ */
    .sb-overlay { display: none; position: fixed; inset: 0; background: rgba(10,20,40,.48); z-index: 850; backdrop-filter: blur(2px); }
    body.sb-open .sb-overlay { display: block; }
    @media (max-width: 768px) { body.sb-open #sidebar { transform: translateX(0); } }
    @media (min-width: 769px) {
        body.sb-closed #sidebar { transform: translateX(-100%); }
        body.sb-closed #main   { margin-left: 0 !important; }
        body.sb-closed #footer { margin-left: 0 !important; }
    }

    /* ══════════════════════════════
       MAIN & FOOTER
    ══════════════════════════════ */
    #main { transition: margin-left .28s cubic-bezier(.4,0,.2,1); margin-left: 0; padding: 76px 14px 28px; min-height: 100vh; }
    @media (min-width: 769px) { #main { margin-left: var(--sidebar-w) !important; padding: 80px 26px 28px; } }

    #footer { transition: margin-left .28s cubic-bezier(.4,0,.2,1); margin-left: 0; padding: 13px 14px; border-top: 1px solid var(--border); text-align: center; font-size: .75rem; color: var(--text-muted); background: var(--card-bg); }
    #footer strong { color: var(--primary); }
    @media (min-width: 769px) { #footer { margin-left: var(--sidebar-w) !important; padding: 15px 26px; } }

    /* ══════════════════════════════
       PAGE TITLE
    ══════════════════════════════ */
    .pg-header { margin-bottom: 20px; }
    .pg-header h1 { font-family: 'Playfair Display', serif; font-size: 1.55rem; font-weight: 700; color: var(--primary); margin-bottom: 4px; }
    .breadcrumb { background: none; padding: 0; margin: 0; }
    .breadcrumb-item, .breadcrumb-item a { font-size: .77rem; color: var(--text-muted); text-decoration: none; }
    .breadcrumb-item a:hover { color: var(--accent); }
    .breadcrumb-item.active { color: var(--accent); font-weight: 600; }
    .breadcrumb-item + .breadcrumb-item::before { color: var(--border); }

    /* ══════════════════════════════
       MOBILE
    ══════════════════════════════ */
    @media (max-width: 768px) {
        #header { height: 56px; padding: 0 13px; }
        #sidebar { top: 56px; }
        #main { padding: 68px 12px 80px; }
        .hd-pname, .hd-prole, .hd-profile .bi-chevron-down { display: none; }
        .hd-profile { padding: 4px; gap: 0; }
        .hd-profile img { width: 31px; height: 31px; }
        .pg-header h1 { font-size: 1.3rem; }
    }

    /* ══════════════════════════════
       WIZARD
    ══════════════════════════════ */
    .wiz-progress { height: 4px; background: #e5e7eb; border-radius: 4px; overflow: hidden; margin-bottom: 1rem; }
    .wiz-progress-fill { height: 100%; border-radius: 4px; background: linear-gradient(90deg, var(--c1), #818cf8); transition: width .4s cubic-bezier(.4,0,.2,1); }

    .wiz-stepper { display: flex; align-items: center; background: #f4f5fb; border-radius: 10px; padding: 5px; margin-bottom: 1.5rem; gap: 0; }
    .wiz-step { flex: 1; display: flex; align-items: center; justify-content: center; gap: 7px; padding: 9px 6px; border-radius: 7px; cursor: pointer; font-size: .8rem; font-weight: 600; color: #aaa; background: transparent; border: none; transition: background .22s, color .22s, box-shadow .22s; user-select: none; position: relative; }
    .wiz-step:hover:not(.ws-active) { background: #e6e9ff; color: var(--c1); }
    .wiz-step .ws-num { width: 22px; height: 22px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: .7rem; font-weight: 700; background: #dde0ec; color: #999; transition: background .22s, color .22s; flex-shrink: 0; }
    .wiz-step.ws-active.ws-1 { background: var(--c1l); color: var(--c1); box-shadow: 0 2px 8px rgba(65,84,241,.15); }
    .wiz-step.ws-active.ws-1 .ws-num { background: var(--c1); color: #fff; }
    .wiz-step.ws-active.ws-2 { background: var(--c2l); color: var(--c2d); box-shadow: 0 2px 8px rgba(253,126,20,.15); }
    .wiz-step.ws-active.ws-2 .ws-num { background: var(--c2); color: #fff; }
    .wiz-step.ws-active.ws-3 { background: var(--c3l); color: var(--c3); box-shadow: 0 2px 8px rgba(25,135,84,.15); }
    .wiz-step.ws-active.ws-3 .ws-num { background: var(--c3); color: #fff; }
    .wiz-step.ws-done .ws-num { background: var(--c3); color: #fff; }
    .wiz-step.ws-done { color: #666; }
    .wiz-conn { width: 20px; height: 2px; background: #d5d9e8; flex-shrink: 0; border-radius: 2px; transition: background .3s; margin: 0 2px; }
    .wiz-conn.done { background: var(--c3); }

    .wiz-panel { display: none; }
    .wiz-panel.wp-active { display: block; animation: wpIn .28s ease; }
    .wiz-panel.wp-back   { animation: wpBack .28s ease; }
    @keyframes wpIn   { from{opacity:0;transform:translateX(16px)} to{opacity:1;transform:none} }
    @keyframes wpBack { from{opacity:0;transform:translateX(-16px)} to{opacity:1;transform:none} }

    .ph { display: flex; align-items: center; gap: 12px; padding: 13px 16px; border-radius: 10px; margin-bottom: 1rem; }
    .ph.ph1 { background: var(--c1l); }
    .ph.ph2 { background: var(--c2l); }
    .ph.ph3 { background: var(--c3l); }
    .ph .ph-ico { width: 38px; height: 38px; border-radius: 9px; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; flex-shrink: 0; }
    .ph1 .ph-ico { background: var(--c1); color: #fff; }
    .ph2 .ph-ico { background: var(--c2); color: #fff; }
    .ph3 .ph-ico { background: var(--c3); color: #fff; }
    .ph-title { font-weight: 700; font-size: .92rem; margin-bottom: 1px; }
    .ph-sub   { font-size: .73rem; color: #888; }

    .form-label { font-size: .8rem; font-weight: 600; color: #444; margin-bottom: 4px; }
    .form-control, .form-select { font-size: .87rem; border-radius: 8px; border: 1.5px solid #d1d5db; padding: 9px 12px; transition: border-color .2s, box-shadow .2s; }
    .form-control:focus, .form-select:focus { border-color: var(--c1); box-shadow: 0 0 0 3px rgba(65,84,241,.1); }
    .input-group-text { border-radius: 8px 0 0 8px; border: 1.5px solid #d1d5db; border-right: 0; background: #f8f9fa; }
    .input-group .form-control { border-radius: 0 8px 8px 0; }
    .input-group .btn          { border-radius: 0 8px 8px 0; border-left: 0; }
    textarea.form-control      { resize: vertical; min-height: 72px; }
    .req { color: #dc3545; font-weight: bold; margin-left: 2px; }
    .fhint { font-size: .72rem; color: #aaa; margin-top: 3px; }
    .is-invalid { border-color: #dc3545 !important; }
    .is-invalid:focus { box-shadow: 0 0 0 3px rgba(220,53,69,.12) !important; }

    .wiz-nav { display: flex; align-items: center; justify-content: space-between; margin-top: 1.4rem; gap: 8px; }
    .wbn { display: inline-flex; align-items: center; gap: 6px; padding: 10px 22px; border-radius: 8px; font-size: .86rem; font-weight: 600; border: none; cursor: pointer; transition: background .2s, box-shadow .2s, transform .1s; text-decoration: none; }
    .wbn:active { transform: scale(.97); }
    .wbn-cancel { background: #fff; color: #666; border: 1.5px solid #d1d5db; }
    .wbn-cancel:hover { background: #f3f4f6; color: #333; }
    .wbn-prev   { background: #fff; color: #555; border: 1.5px solid #d1d5db; }
    .wbn-prev:hover { background: #f3f4f6; color: #333; }
    .wbn-next1  { background: var(--c1); color: #fff; margin-left: auto; }
    .wbn-next1:hover { background: var(--c1d); box-shadow: 0 4px 12px rgba(65,84,241,.3); }
    .wbn-next2  { background: var(--c2); color: #fff; margin-left: auto; }
    .wbn-next2:hover { background: var(--c2d); box-shadow: 0 4px 12px rgba(253,126,20,.3); }
    .wbn-save   { background: var(--c3); color: #fff; margin-left: auto; }
    .wbn-save:hover { background: #146c43; box-shadow: 0 4px 12px rgba(25,135,84,.3); }

    .rev-card { background: #f8f9fa; border: 1.5px dashed #cdd0d5; border-radius: 10px; padding: 13px 15px; font-size: .78rem; color: #555; }
    .rev-card .rev-row { display: flex; padding: 4px 0; border-bottom: 1px solid #eee; }
    .rev-card .rev-row:last-child { border-bottom: none; }
    .rev-card .rev-label { width: 42%; color: #999; flex-shrink: 0; }
    .rev-card .rev-val   { font-weight: 600; color: #333; }

    .card { border-radius: var(--rad) !important; box-shadow: 0 2px 20px rgba(65,84,241,.08) !important; border: 1.5px solid #e8eaef !important; }
    .card-title { font-size: 1rem; font-weight: 700; }

    .info-item { display: flex; gap: 10px; align-items: flex-start; padding: 9px 0; border-bottom: 1px solid #f0f0f0; font-size: .8rem; color: #555; }
    .info-item:last-child { border-bottom: none; }
    .ii-icon { width: 28px; height: 28px; border-radius: 7px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: .85rem; }
    .ii-blue   { background: var(--c1l); color: var(--c1); }
    .ii-orange { background: var(--c2l); color: var(--c2d); }
    .ii-green  { background: var(--c3l); color: var(--c3); }
    .ii-red    { background: #feeaea; color: #c0392b; }

    #fotoPreviewWrap { display: flex; align-items: center; gap: 10px; margin-top: 8px; }
    #fotoPreview { width: 80px; height: 80px; object-fit: cover; border-radius: 50%; border: 3px solid var(--c1); box-shadow: 0 2px 10px rgba(65,84,241,.15); }
    #fotoNama { font-size: .75rem; color: #666; font-weight: 500; }
    #btnRemoveFoto { padding: 4px 10px; font-size: .7rem; border-radius: 5px; background: #fee; color: #c00; border: 1px solid #fcc; cursor: pointer; transition: all .2s; }
    #btnRemoveFoto:hover { background: #fcc; border-color: #c00; }

    .sticky-bar { display: none; }
    @media (max-width: 767.98px) {
        .sticky-bar { position: fixed; bottom: 0; left: 0; right: 0; background: #fff; padding: 10px 14px; box-shadow: 0 -3px 16px rgba(0,0,0,.1); z-index: 1050; display: flex; gap: 8px; }
        .sticky-bar .wbn { flex: 1; justify-content: center; }
        .desktop-nav { display: none !important; }
        .wiz-step .ws-lbl { display: none; }
        .wiz-step { padding: 9px 4px; }
    }

    @keyframes shake { 0%,100%{transform:translateX(0)} 20%{transform:translateX(-6px)} 40%{transform:translateX(6px)} 60%{transform:translateX(-4px)} 80%{transform:translateX(4px)} }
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
        $isMaster    = in_array($page, ['data_siswa.php','siswa_tambah.php','edit_siswa.php','data_pegawai.php','data_bank.php','tambah_pegawai.php','tambah_rekening.php','notifikasi.php','data_spp.php','form_spp.php']);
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
        <h1>Tambah Siswa Baru</h1>
        <nav><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="dashboard.php"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="data_siswa.php">Data Siswa</a></li>
            <li class="breadcrumb-item active">Tambah Siswa</li>
        </ol></nav>
    </div>

    <section class="section">
        <div class="row g-3">

            <!-- FORM CARD -->
            <div class="col-xl-8 col-lg-8">
                <div class="card">
                    <div class="card-body pt-4 pb-4">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h5 class="card-title mb-0">Form Data Siswa Baru</h5>
                            <span style="font-size:.74rem;color:#bbb;"><span class="text-danger">*</span> wajib diisi</span>
                        </div>

                        <div class="wiz-progress"><div class="wiz-progress-fill" id="wizBar" style="width:33.3%"></div></div>

                        <div class="wiz-stepper">
                            <button type="button" class="wiz-step ws-active ws-1" data-s="1" onclick="goStep(1)">
                                <span class="ws-num"><i class="bi bi-person-fill"></i></span>
                                <span class="ws-lbl">Data Siswa</span>
                            </button>
                            <div class="wiz-conn" id="c12"></div>
                            <button type="button" class="wiz-step ws-2" data-s="2" onclick="goStep(2)">
                                <span class="ws-num"><i class="bi bi-people-fill"></i></span>
                                <span class="ws-lbl">Data Orang Tua</span>
                            </button>
                            <div class="wiz-conn" id="c23"></div>
                            <button type="button" class="wiz-step ws-3" data-s="3" onclick="goStep(3)">
                                <span class="ws-num"><i class="bi bi-key-fill"></i></span>
                                <span class="ws-lbl">Akun Login</span>
                            </button>
                        </div>

                        <form method="POST" id="mainForm" enctype="multipart/form-data" novalidate>

                            <!-- PANEL 1 -->
                            <div class="wiz-panel wp-active" id="p1">
                                <div class="ph ph1">
                                    <div class="ph-ico"><i class="bi bi-person-badge"></i></div>
                                    <div><div class="ph-title">Data Diri Siswa</div><div class="ph-sub">Identitas dan kontak siswa</div></div>
                                </div>
                                <div class="row g-3">
                                    <div class="col-md-6 col-12">
                                        <label class="form-label">NISN <span class="req">*</span></label>
                                        <input type="text" name="nisn" id="v_nisn" class="form-control" required maxlength="10" inputmode="numeric">
                                    </div>
                                    <div class="col-md-6 col-12">
                                        <label class="form-label">Nama Lengkap <span class="req">*</span></label>
                                        <input type="text" name="nama_lengkap" id="v_nama" class="form-control" required>
                                    </div>
                                    <div class="col-md-6 col-12">
                                        <label class="form-label">Jenis Kelamin <span class="req">*</span></label>
                                        <select name="jk" id="v_jk" class="form-select" required>
                                            <option value="" disabled selected>-- Pilih --</option>
                                            <option value="L">Laki-laki</option>
                                            <option value="P">Perempuan</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 col-12">
                                        <label class="form-label">Kelas <span class="req">*</span></label>
                                        <select name="kelas" id="v_kelas" class="form-select" required>
                                            <option value="">-- Pilih Kelas --</option>
                                            <optgroup label="Kelas X"><option value="X.1">X.1</option><option value="X.2">X.2</option><option value="X.3">X.3</option></optgroup>
                                            <optgroup label="Kelas XI"><option value="XI IPA 1">XI IPA 1</option><option value="XI IPA 2">XI IPA 2</option><option value="XI IPS 1">XI IPS 1</option><option value="XI IPS 2">XI IPS 2</option></optgroup>
                                            <optgroup label="Kelas XII"><option value="XII IPA 1">XII IPA 1</option><option value="XII IPA 2">XII IPA 2</option><option value="XII IPS 1">XII IPS 1</option><option value="XII IPS 2">XII IPS 2</option></optgroup>
                                        </select>
                                    </div>
                                    <div class="col-md-6 col-12">
                                        <label class="form-label">Tempat Lahir <span class="req">*</span></label>
                                        <input type="text" name="tempat_lahir" id="v_tmplahir" class="form-control" required>
                                    </div>
                                    <div class="col-md-6 col-12">
                                        <label class="form-label">Tanggal Lahir <span class="req">*</span></label>
                                        <input type="date" name="tgl_lahir" id="v_tgllahir" class="form-control" required>
                                    </div>
                                    <div class="col-md-6 col-12">
                                        <label class="form-label">No. WhatsApp Siswa</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="bi bi-whatsapp text-success"></i></span>
                                            <input type="tel" name="no_telp" id="v_notelp" class="form-control" placeholder="08123456789" inputmode="numeric" maxlength="15">
                                        </div>
                                    </div>
                                    <div class="col-md-6 col-12">
                                        <label class="form-label">Status Siswa <span class="req">*</span></label>
                                        <select name="status_siswa" id="v_status" class="form-select" required>
                                            <option value="AKTIF" selected>Aktif</option>
                                            <option value="TIDAK AKTIF">Tidak Aktif</option>
                                        </select>
                                        <div class="fhint">Default: Aktif (siswa baru)</div>
                                    </div>
                                    <div class="col-md-6 col-12">
                                        <label class="form-label">Foto Profil</label>
                                        <input type="file" name="foto" id="fotoInput" class="form-control" accept="image/*">
                                        <div class="fhint">JPG/PNG, maks. 2MB</div>
                                        <div id="fotoPreviewWrap" style="display:none;"></div>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Alamat Lengkap</label>
                                        <textarea name="alamat" class="form-control" rows="2" placeholder="Alamat lengkap siswa"></textarea>
                                    </div>
                                </div>
                                <div class="wiz-nav desktop-nav">
                                    <a href="data_siswa.php" class="wbn wbn-cancel"><i class="bi bi-x-circle"></i> Batal</a>
                                    <button type="button" class="wbn wbn-next1" onclick="nextStep(1)">Selanjutnya <i class="bi bi-arrow-right"></i></button>
                                </div>
                            </div>

                            <!-- PANEL 2 -->
                            <div class="wiz-panel" id="p2">
                                <div class="ph ph2">
                                    <div class="ph-ico"><i class="bi bi-people-fill"></i></div>
                                    <div><div class="ph-title">Data Orang Tua / Wali</div><div class="ph-sub">Informasi ayah, ibu, dan wali siswa</div></div>
                                </div>
                                <div class="row g-3">
                                    <div class="col-md-6 col-12">
                                        <label class="form-label">Nama Ayah <span class="req">*</span></label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="bi bi-person text-primary"></i></span>
                                            <input type="text" name="nama_ayah" id="v_ayah" class="form-control" required placeholder="Nama lengkap ayah kandung">
                                        </div>
                                    </div>
                                    <div class="col-md-6 col-12">
                                        <label class="form-label">Pekerjaan Ayah</label>
                                        <input type="text" name="pekerjaan_ayah" class="form-control" placeholder="Contoh: Wiraswasta, PNS">
                                    </div>
                                    <div class="col-md-6 col-12">
                                        <label class="form-label">Nama Ibu <span class="req">*</span></label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="bi bi-person text-danger"></i></span>
                                            <input type="text" name="nama_ibu" id="v_ibu" class="form-control" required placeholder="Nama lengkap ibu kandung">
                                        </div>
                                    </div>
                                    <div class="col-md-6 col-12">
                                        <label class="form-label">Pekerjaan Ibu</label>
                                        <input type="text" name="pekerjaan_ibu" class="form-control" placeholder="Contoh: Ibu Rumah Tangga, Guru">
                                    </div>
                                    <div class="col-md-6 col-12">
                                        <label class="form-label">Nama Wali <small class="text-muted fw-normal">(jika ada)</small></label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="bi bi-person-check text-warning"></i></span>
                                            <input type="text" name="nama_wali" class="form-control" placeholder="Nama wali siswa (opsional)">
                                        </div>
                                    </div>
                                    <div class="col-md-6 col-12">
                                        <label class="form-label">No. Telepon Orang Tua <span class="req">*</span></label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="bi bi-telephone-fill text-success"></i></span>
                                            <input type="tel" name="no_telp_ortu" id="v_telportu" class="form-control" required placeholder="08123456789" inputmode="numeric" maxlength="15">
                                        </div>
                                        <div class="fhint">Nomor aktif yang bisa dihubungi</div>
                                    </div>
                                </div>
                                <div class="wiz-nav desktop-nav">
                                    <button type="button" class="wbn wbn-prev" onclick="prevStep(2)"><i class="bi bi-arrow-left"></i> Kembali</button>
                                    <button type="button" class="wbn wbn-next2" onclick="nextStep(2)">Selanjutnya <i class="bi bi-arrow-right"></i></button>
                                </div>
                            </div>

                            <!-- PANEL 3 -->
                            <div class="wiz-panel" id="p3">
                                <div class="ph ph3">
                                    <div class="ph-ico"><i class="bi bi-shield-lock-fill"></i></div>
                                    <div><div class="ph-title">Akun Login Siswa</div><div class="ph-sub">Password untuk masuk ke sistem SPP</div></div>
                                </div>
                                <div class="row g-3">
                                    <div class="col-md-6 col-12">
                                        <label class="form-label">Username (otomatis)</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="bi bi-person-badge"></i></span>
                                            <input type="text" id="prevNisn" class="form-control bg-light text-muted" readonly placeholder="Dari NISN">
                                        </div>
                                        <div class="fhint">Username = NISN (otomatis terisi)</div>
                                    </div>
                                    <div class="col-md-6 col-12">
                                        <label class="form-label">Password Login <span class="req">*</span></label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                                            <input type="password" name="password" id="passwordInput" class="form-control" required placeholder="Buat password akun" minlength="6">
                                            <button class="btn btn-outline-secondary" type="button" id="btnTogglePassword">
                                                <i class="bi bi-eye" id="eyeIcon"></i>
                                            </button>
                                        </div>
                                        <div class="fhint">Min. 6 karakter. Catat dan berikan ke siswa.</div>
                                    </div>
                                    <div class="col-12 mt-1">
                                        <div class="rev-card">
                                            <div style="font-size:.78rem;font-weight:700;color:#555;margin-bottom:8px;"><i class="bi bi-clipboard-check me-1 text-primary"></i>Ringkasan Data yang Diinput</div>
                                            <div class="rev-row"><span class="rev-label">Nama Siswa</span><span class="rev-val" id="r_nama">—</span></div>
                                            <div class="rev-row"><span class="rev-label">NISN</span><span class="rev-val" id="r_nisn">—</span></div>
                                            <div class="rev-row"><span class="rev-label">Kelas</span><span class="rev-val" id="r_kelas">—</span></div>
                                            <div class="rev-row"><span class="rev-label">Status</span><span class="rev-val" id="r_status">—</span></div>
                                            <div class="rev-row"><span class="rev-label">No. WA Siswa</span><span class="rev-val" id="r_notelp">—</span></div>
                                            <div class="rev-row"><span class="rev-label">Nama Ayah</span><span class="rev-val" id="r_ayah">—</span></div>
                                            <div class="rev-row"><span class="rev-label">Nama Ibu</span><span class="rev-val" id="r_ibu">—</span></div>
                                            <div class="rev-row"><span class="rev-label">No. Telp Ortu</span><span class="rev-val" id="r_telp">—</span></div>
                                        </div>
                                    </div>
                                </div>
                                <div class="wiz-nav desktop-nav">
                                    <button type="button" class="wbn wbn-prev" onclick="prevStep(3)"><i class="bi bi-arrow-left"></i> Kembali</button>
                                    <button type="submit" name="simpan" class="wbn wbn-save"><i class="bi bi-save"></i> Simpan</button>
                                </div>
                            </div>

                        </form>
                    </div>
                </div>
            </div>

            <!-- INFO CARD -->
            <div class="col-xl-4 col-lg-4">
                <div class="card">
                    <div class="card-body pt-4 pb-3">
                        <h5 class="card-title mb-3"><i class="bi bi-info-circle-fill text-primary me-2"></i>Panduan</h5>
                        <div style="background:var(--c1l);border:1.5px solid #c5caff;border-radius:9px;padding:10px 12px;font-size:.79rem;color:#3040c0;margin-bottom:.9rem;">
                            <i class="bi bi-exclamation-triangle-fill text-warning me-1"></i>
                            Pastikan NISN <strong>belum terdaftar</strong>. NISN = <strong>username login</strong> siswa.
                        </div>
                        <div class="info-item"><div class="ii-icon ii-blue"><i class="bi bi-123"></i></div><div><strong>NISN</strong><br>10 digit angka unik. Cek di Dapodik.</div></div>
                        <div class="info-item"><div class="ii-icon ii-green"><i class="bi bi-toggle-on"></i></div><div><strong>Status Siswa</strong><br>AKTIF untuk siswa baru. TIDAK AKTIF untuk alumni/pindah/keluar.</div></div>
                        <div class="info-item"><div class="ii-icon ii-green"><i class="bi bi-telephone"></i></div><div><strong>Nomor HP</strong><br>Format <code>08xxxxxxxxxx</code> tanpa tanda (-) atau (+62).</div></div>
                        <div class="info-item"><div class="ii-icon ii-orange"><i class="bi bi-people"></i></div><div><strong>Data Orang Tua</strong><br>Nama ayah & ibu wajib. Wali diisi jika siswa tidak dengan orang tua.</div></div>
                        <div class="info-item"><div class="ii-icon ii-red"><i class="bi bi-shield-lock"></i></div><div><strong>Password</strong><br>Min. 6 karakter. Catat dan berikan ke siswa.</div></div>
                        <div class="info-item"><div class="ii-icon ii-blue"><i class="bi bi-image"></i></div><div><strong>Foto</strong><br>Opsional. JPG/PNG maks. 2MB.</div></div>
                    </div>
                </div>
            </div>

        </div>
    </section>
</main>

<!-- STICKY BAR MOBILE -->
<div class="sticky-bar" id="stickyBar"></div>

<!-- MODAL -->
<?php if ($popupStatus): ?>
<div class="modal fade" id="statusModal" data-bs-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow-lg border-0 rounded-4">
            <div class="modal-body text-center p-5">
                <i class="bi <?= $popupStatus==='success'?'bi-check-circle-fill text-success':'bi-x-circle-fill text-danger' ?>" style="font-size:4rem;"></i>
                <h4 class="mt-3 fw-bold"><?= $popupStatus==='success'?'Berhasil!':'Gagal!' ?></h4>
                <p class="text-muted small"><?= htmlspecialchars($popupMsg) ?></p>
                <button type="button" class="btn <?= $popupStatus==='success'?'btn-success':'btn-danger' ?> px-5 rounded-3" id="btnSelesai">OK</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<footer id="footer">
    &copy; <?= date('Y') ?> &nbsp;&mdash;&nbsp; <strong>MA Ma'arif Cilageni Kadungora</strong>. All Rights Reserved.
</footer>

<script src="../assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/main.js"></script>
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

/* ── WIZARD ENGINE ── */
let curStep = 1;
const REQ = {
    1: ['v_nisn','v_nama','v_jk','v_kelas','v_tmplahir','v_tgllahir','v_status'],
    2: ['v_ayah','v_ibu','v_telportu'],
    3: ['passwordInput']
};
const PROG = {1:33, 2:66, 3:100};

function validateStep(s) {
    let ok = true;
    (REQ[s] || []).forEach(id => {
        const el = document.getElementById(id);
        if (!el) return;
        el.classList.remove('is-invalid');
        if (!el.value.trim()) { el.classList.add('is-invalid'); ok = false; }
    });
    if (!ok) {
        const btn = document.querySelector('.wiz-step.ws-active');
        if (btn) { btn.style.animation='none'; btn.offsetHeight; btn.style.animation='shake .4s'; }
        const fi = document.querySelector('#p' + s + ' .is-invalid');
        if (fi) fi.focus();
    }
    return ok;
}

function goStep(target) {
    if (target === curStep) return;
    if (target > curStep) {
        for (let s = curStep; s < target; s++) {
            if (!validateStep(s)) return;
        }
    }
    renderStep(target, target < curStep ? 'back' : 'fwd');
}

function nextStep(from) { if (!validateStep(from)) return; renderStep(from + 1, 'fwd'); }
function prevStep(from) { renderStep(from - 1, 'back'); }

function renderStep(target, dir) {
    document.getElementById('p' + curStep).classList.remove('wp-active', 'wp-back');

    document.querySelectorAll('.wiz-step').forEach(btn => {
        const s = parseInt(btn.dataset.s);
        btn.classList.remove('ws-active');
        if (s < target) {
            btn.classList.add('ws-done');
            btn.querySelector('.ws-num').innerHTML = '<i class="bi bi-check2"></i>';
        } else if (s === target) {
            btn.classList.remove('ws-done');
            btn.classList.add('ws-active');
            const icons = {1:'bi-person-fill', 2:'bi-people-fill', 3:'bi-key-fill'};
            btn.querySelector('.ws-num').innerHTML = '<i class="bi ' + icons[s] + '"></i>';
        } else {
            btn.classList.remove('ws-done');
            const icons = {1:'bi-person-fill', 2:'bi-people-fill', 3:'bi-key-fill'};
            btn.querySelector('.ws-num').innerHTML = '<i class="bi ' + icons[s] + '"></i>';
        }
    });

    document.getElementById('c12')?.classList.toggle('done', target > 1);
    document.getElementById('c23')?.classList.toggle('done', target > 2);
    document.getElementById('wizBar').style.width = PROG[target] + '%';

    curStep = target;
    const newPanel = document.getElementById('p' + curStep);
    newPanel.classList.remove('wp-back');
    if (dir === 'back') newPanel.classList.add('wp-back');
    newPanel.classList.add('wp-active');

    if (curStep === 3) fillSummary();
    buildStickyBar();
    if (window.innerWidth < 768) {
        setTimeout(() => newPanel.scrollIntoView({behavior:'smooth', block:'start'}), 80);
    }
}

function fillSummary() {
    const m = {
        r_nama:   document.getElementById('v_nama')?.value || '—',
        r_nisn:   document.getElementById('v_nisn')?.value || '—',
        r_kelas:  document.getElementById('v_kelas')?.value || '—',
        r_status: document.getElementById('v_status')?.value || '—',
        r_notelp: document.getElementById('v_notelp')?.value || '—',
        r_ayah:   document.getElementById('v_ayah')?.value || '—',
        r_ibu:    document.getElementById('v_ibu')?.value || '—',
        r_telp:   document.getElementById('v_telportu')?.value || '—',
    };
    Object.entries(m).forEach(([id, val]) => {
        const el = document.getElementById(id);
        if (el) el.textContent = val;
    });
    const pn = document.getElementById('prevNisn');
    if (pn) pn.value = document.getElementById('v_nisn')?.value || '';
}

function buildStickyBar() {
    const bar = document.getElementById('stickyBar');
    if (!bar) return;
    const templates = {
        1: `<a href="data_siswa.php" class="wbn wbn-cancel"><i class="bi bi-x-circle"></i> Batal</a>
            <button type="button" class="wbn wbn-next1" onclick="nextStep(1)">Selanjutnya <i class="bi bi-arrow-right"></i></button>`,
        2: `<button type="button" class="wbn wbn-prev" onclick="prevStep(2)"><i class="bi bi-arrow-left"></i> Kembali</button>
            <button type="button" class="wbn wbn-next2" onclick="nextStep(2)">Selanjutnya <i class="bi bi-arrow-right"></i></button>`,
        3: `<button type="button" class="wbn wbn-prev" onclick="prevStep(3)"><i class="bi bi-arrow-left"></i> Kembali</button>
            <button type="submit" form="mainForm" name="simpan" class="wbn wbn-save"><i class="bi bi-save"></i> Simpan</button>`
    };
    bar.innerHTML = templates[curStep] || '';
}

/* ── TOGGLE PASSWORD ── */
document.getElementById('btnTogglePassword')?.addEventListener('click', function () {
    const inp = document.getElementById('passwordInput');
    const ico = document.getElementById('eyeIcon');
    inp.type = inp.type === 'password' ? 'text' : 'password';
    ico.classList.toggle('bi-eye');
    ico.classList.toggle('bi-eye-slash');
});

/* ── FOTO PREVIEW ── */
document.getElementById('fotoInput')?.addEventListener('change', function () {
    const file = this.files[0];
    if (file) {
        if (file.size > 2 * 1024 * 1024) { alert('Ukuran file terlalu besar! Maksimal 2MB'); this.value = ''; return; }
        if (!file.type.match('image.*')) { alert('File harus berupa gambar!'); this.value = ''; return; }
        const reader = new FileReader();
        reader.onload = function(e) {
            const wrap = document.getElementById('fotoPreviewWrap');
            wrap.style.display = 'flex';
            wrap.innerHTML = `<img id="fotoPreview" src="${e.target.result}" style="width:80px;height:80px;object-fit:cover;border-radius:50%;border:3px solid var(--c1);">
                              <div><div id="fotoNama" style="font-size:.75rem;color:#666;">${file.name}</div>
                              <button id="btnRemoveFoto" onclick="removeFoto()" style="margin-top:4px;padding:4px 10px;font-size:.7rem;border-radius:5px;background:#fee;color:#c00;border:1px solid #fcc;cursor:pointer;">Hapus</button></div>`;
        };
        reader.readAsDataURL(file);
    }
});

function removeFoto() {
    document.getElementById('fotoInput').value = '';
    const wrap = document.getElementById('fotoPreviewWrap');
    wrap.style.display = 'none';
    wrap.innerHTML = '';
}

/* ── ONLY NUMBERS ── */
document.querySelectorAll('input[type="tel"]').forEach(el => {
    el.addEventListener('input', function () { this.value = this.value.replace(/\D/g, ''); });
});

/* ── REMOVE INVALID ── */
document.querySelectorAll('.form-control, .form-select').forEach(el => {
    el.addEventListener('input',  () => el.classList.remove('is-invalid'));
    el.addEventListener('change', () => el.classList.remove('is-invalid'));
});

/* ── INIT ── */
buildStickyBar();

/* ── MODAL ── */
<?php if ($popupStatus): ?>
const modal = new bootstrap.Modal(document.getElementById('statusModal'));
modal.show();
document.getElementById('btnSelesai').addEventListener('click', () => {
    <?= $popupStatus === 'success' ? "window.location.href='data_siswa.php';" : "modal.hide();" ?>
});
<?php endif; ?>
</script>
</body>
</html>