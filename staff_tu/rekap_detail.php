<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff_tu') {
    header("Location: ../auth/login.php");
    exit;
}

include "../config/koneksi.php";

/* ── 1. DATA USER LOGIN ── */
$current_page  = basename($_SERVER['PHP_SELF']);
$id_user_login = $_SESSION['id_user'] ?? null;
$nama_user     = "Staff TU";
$jabatan_user  = "Staff Tata Usaha";
$foto_profil   = "../assets/img/profile-img.jpg";

if ($id_user_login) {
    $q_pegawai = mysqli_query($koneksi, "SELECT nama_lengkap, jabatan, foto FROM pegawai WHERE id_user='$id_user_login'");
    if ($q_pegawai && mysqli_num_rows($q_pegawai) > 0) {
        $d_pegawai = mysqli_fetch_assoc($q_pegawai);
        $nama_user    = $d_pegawai['nama_lengkap'];
        $jabatan_user = $d_pegawai['jabatan'];
        if (!empty($d_pegawai['foto']) && file_exists("../assets/img/profile/" . $d_pegawai['foto']))
            $foto_profil = "../assets/img/profile/" . $d_pegawai['foto'];
    }
}

/* ── 2. NOTIFIKASI ── */
$qBayar     = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM pembayaran WHERE status='MENUNGGU'");
$countBayar = mysqli_fetch_assoc($qBayar)['total'] ?? 0;
$countNotifDb = 0;
$checkTable   = mysqli_query($koneksi, "SHOW TABLES LIKE 'notifikasi'");
if (mysqli_num_rows($checkTable) > 0) {
    $qN = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM notifikasi WHERE status='belum_dibaca'");
    $countNotifDb = mysqli_fetch_assoc($qN)['total'];
}
$totalNotif = $countBayar + $countNotifDb;

/* ── 3. VALIDASI PARAMETER ── */
$kelas = $_GET['kelas'] ?? '';
if ($kelas == '') { header("Location: rekapitulasi.php"); exit; }
$kelas_safe = mysqli_real_escape_string($koneksi, $kelas);

/* ── 4. TAHUN AJARAN ── */
$result_tahun_ajaran  = mysqli_query($koneksi, "SELECT id_tahun, tahun_ajaran FROM tahun_ajaran ORDER BY tahun_ajaran DESC");
$list_tahun_ajaran    = [];
while ($row = mysqli_fetch_assoc($result_tahun_ajaran)) $list_tahun_ajaran[] = $row;

$result_tahun_aktif   = mysqli_query($koneksi, "SELECT id_tahun, tahun_ajaran FROM tahun_ajaran WHERE status='aktif' LIMIT 1");
$tahun_ajaran_default = mysqli_fetch_assoc($result_tahun_aktif);

/* ── 5. FILTER ── */
$filter_tipe     = $_GET['filter_tipe'] ?? 'semua';
$tgl_spesifik    = $_GET['tgl_spesifik'] ?? date('Y-m-d');
$bulan_input     = isset($_GET['bulan']) ? $_GET['bulan'] : '';
$id_tahun_filter = isset($_GET['id_tahun']) ? $_GET['id_tahun'] : ($tahun_ajaran_default['id_tahun'] ?? '');
$bulan_filter    = $bulan_input ? (int)$bulan_input : 0;

$nama_bulan = [
    '01'=>'Januari','02'=>'Februari','03'=>'Maret','04'=>'April',
    '05'=>'Mei','06'=>'Juni','07'=>'Juli','08'=>'Agustus',
    '09'=>'September','10'=>'Oktober','11'=>'November','12'=>'Desember'
];

$tahun_ajaran_terpilih = '';
foreach ($list_tahun_ajaran as $ta) {
    if ($ta['id_tahun'] == $id_tahun_filter) { $tahun_ajaran_terpilih = $ta['tahun_ajaran']; break; }
}

/* ── 6. DETEKSI KOLOM TANGGAL ── */
$check_columns     = mysqli_query($koneksi, "SHOW COLUMNS FROM pembayaran");
$available_columns = [];
while ($col = mysqli_fetch_assoc($check_columns)) $available_columns[] = $col['Field'];

$date_column = '';
if (in_array('tgl_bayar', $available_columns))      $date_column = 'tgl_bayar';
elseif (in_array('created_at', $available_columns)) $date_column = 'created_at';
elseif (in_array('tanggal', $available_columns))    $date_column = 'tanggal';

/* ── 7. WHERE CLAUSE ── */
$filter_parts = [];
if ($id_tahun_filter) {
    $id_tahun_safe  = mysqli_real_escape_string($koneksi, $id_tahun_filter);
    $filter_parts[] = "p.id_tahun = '$id_tahun_safe'";
}
if ($filter_tipe == 'harian') {
    $filter_parts[] = "DATE(p.$date_column) = '$tgl_spesifik'";
} elseif ($filter_tipe == 'mingguan') {
    $filter_parts[] = "p.$date_column BETWEEN DATE_SUB('$tgl_spesifik', INTERVAL 6 DAY) AND '$tgl_spesifik 23:59:59'";
} elseif ($bulan_filter > 0) {
    $key_bulan = str_pad($bulan_filter, 2, '0', STR_PAD_LEFT);
    if (isset($nama_bulan[$key_bulan])) {
        $nama_bulan_safe = mysqli_real_escape_string($koneksi, $nama_bulan[$key_bulan]);
        $filter_parts[]  = "p.bulan = '$nama_bulan_safe'";
    }
}
$where_filter = !empty($filter_parts) ? " AND " . implode(" AND ", $filter_parts) : "";

/* ── 8. QUERY DETAIL ── */
$query_detail = "SELECT s.nisn, s.nama_lengkap, s.kelas, p.bulan, p.jumlah_bayar,
                        p.$date_column as tanggal_bayar, p.approved_at, t.tahun_ajaran
                 FROM pembayaran p
                 JOIN siswa s ON p.id_siswa = s.id_siswa
                 LEFT JOIN tahun_ajaran t ON p.id_tahun = t.id_tahun
                 WHERE (p.status='LUNAS' OR p.status='VERIFIED')
                   AND s.kelas='$kelas_safe'
                   $where_filter
                 ORDER BY p.$date_column DESC, s.nama_lengkap ASC";

$detail          = mysqli_query($koneksi, $query_detail) or die(mysqli_error($koneksi));
$jumlahTransaksi = mysqli_num_rows($detail);

$qTotal       = mysqli_query($koneksi, "SELECT SUM(p.jumlah_bayar) AS total
                FROM pembayaran p JOIN siswa s ON p.id_siswa=s.id_siswa
                WHERE (p.status='LUNAS' OR p.status='VERIFIED') AND s.kelas='$kelas_safe' $where_filter");
$totalNominal = mysqli_fetch_assoc($qTotal)['total'] ?? 0;

/* ── 9. FILTER LABEL ── */
$filter_label = htmlspecialchars($tahun_ajaran_terpilih);
if ($bulan_filter > 0) {
    $bulan_display = str_pad($bulan_filter, 2, '0', STR_PAD_LEFT);
    $filter_label  = $nama_bulan[$bulan_display] . " - " . htmlspecialchars($tahun_ajaran_terpilih);
}
if ($filter_tipe == 'harian')   $filter_label = "Harian: " . date('d/m/Y', strtotime($tgl_spesifik));
if ($filter_tipe == 'mingguan') $filter_label = "Mingguan s/d " . date('d/m/Y', strtotime($tgl_spesifik));

/* ── PAGE DETECTION ── */
$isMaster    = in_array($current_page, ['data_siswa.php','data_pegawai.php','data_bank.php','notifikasi.php','data_spp.php','form_spp.php','siswa_tambah.php','edit_siswa.php','siswa_view.php','tambah_pegawai.php','tambah_rekening.php','biodata.php']);
$isTransaksi = in_array($current_page, ['pembayaran_tunai.php']);
$isLaporan   = in_array($current_page, ['rekapitulasi.php','rekap_detail.php']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Detail Rekap Kelas <?= htmlspecialchars($kelas) ?> | Sistem SPP</title>
    <link href="../assets/img/apple-touch-icon.png" rel="icon">
    <link href="../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">

    <style>
    /* ── PRINT ── */
    @media print {
        #header, #sidebar, .sb-overlay, #footer, .d-print-none { display: none !important; }
        #main { margin: 0 !important; padding: 20px !important; }
        .kop-surat { display: block !important; }
        @page { size: A4; margin: 1.5cm; }
        table { font-size: 11pt !important; }
        .detail-tbl thead th {
            background-color: #f0f0f0 !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
    }

    /* ── KOP SURAT ── */
    .kop-surat { display: none; margin-bottom: 20px; padding-bottom: 8px; }
    .kop-container { display: flex; align-items: center; gap: 20px; margin-bottom: 5px; }
    .kop-surat .logo-kop { width: 130px; height: 100px; flex-shrink: 0; object-fit: contain; }
    .kop-text { flex: 1; text-align: center; padding-right: 100px; }
    .kop-surat h2 { margin: 0 0 3px; font-size: 18px; font-weight: bold; text-transform: uppercase; letter-spacing: .5px; }
    .kop-surat p { margin: 0; font-size: 11px; line-height: 1.4; }
    .garis-kop-tebal { border-top: 3px solid #000; margin: 0 0 2px; }
    .garis-kop-tipis { border-top: 1px solid #000; margin: 0; }
    .judul-laporan-cetak { text-align: center; margin: 20px 0 15px; font-weight: bold; font-size: 16px; text-decoration: underline; }

    /* ── CSS VARIABLES ── */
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
    .hd-left   { display: flex; align-items: center; gap: 10px; flex: 1; min-width: 0; }
    .hd-toggle { color: rgba(255,255,255,.65); font-size: 1.3rem; cursor: pointer; transition: color .2s; padding: 4px; flex-shrink: 0; }
    .hd-toggle:hover { color: var(--accent); }
    .hd-right  { display: flex; align-items: center; gap: 6px; flex-shrink: 0; }

    .hd-notif-btn {
        position: relative; width: 36px; height: 36px;
        display: flex; align-items: center; justify-content: center;
        background: transparent; border: none;
        color: rgba(255,255,255,.75); font-size: 1.1rem;
        cursor: pointer; text-decoration: none; transition: color .2s; flex-shrink: 0;
    }
    .hd-notif-btn:hover { color: var(--accent); }
    .hd-notif-btn .badge-notif {
        position: absolute; top: 4px; right: 4px;
        background: var(--danger); color: #fff;
        font-size: .6rem; font-weight: 700;
        min-width: 16px; height: 16px; border-radius: 8px;
        display: flex; align-items: center; justify-content: center;
        padding: 0 4px; line-height: 1;
    }

    .hd-profile {
        display: flex; align-items: center; gap: 8px;
        padding: 4px 6px 4px 4px; border-radius: 9px;
        background: transparent; border: none;
        cursor: pointer; text-decoration: none; transition: background .2s; flex-shrink: 0;
    }
    .hd-profile:hover { background: rgba(255,255,255,.1); }
    .hd-profile img  { width: 29px; height: 29px; border-radius: 7px; object-fit: cover; border: 1.5px solid var(--accent); }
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

    .sb-logo {
        display: flex; flex-direction: column; align-items: center;
        text-align: center; text-decoration: none; padding: 20px; width: 100%;
    }
    .sb-logo img { width: 90px; height: auto; margin-bottom: 10px; }
    .sb-logo-text span { display: block; font-family: 'Playfair Display', serif; font-size: .95rem; font-weight: 700; color: var(--primary); line-height: 1.3; }
    .sb-logo-text em   { color: var(--accent); font-style: normal; }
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

    #footer { transition: margin-left .28s; margin-left: 0; padding: 13px 14px; border-top: 1px solid var(--border); text-align: center; font-size: .75rem; color: var(--text-muted); background: var(--card-bg); }
    #footer strong { color: var(--primary); }
    @media (min-width: 769px) { #footer { margin-left: var(--sidebar-w) !important; padding: 16px 28px; } }

    /* ── PAGE TITLE ── */
    .pg-header { margin-bottom: 24px; }
    .pg-header h1 { font-family: 'Playfair Display', serif; font-size: 1.55rem; font-weight: 700; color: var(--primary); margin-bottom: 4px; }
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
        .pg-header h1 { font-size: 1.2rem; }
    }

    /* ══════════════════════════════
       REKAP DETAIL — PAGE STYLES
    ══════════════════════════════ */
    .filter-card { background: var(--card-bg); border: 1px solid var(--border); border-radius: 16px; box-shadow: 0 2px 14px rgba(26,46,74,.06); overflow: hidden; margin-bottom: 20px; animation: fadeUp .35s ease both; }
    .fc-header { padding: 14px 22px; border-bottom: 1px solid var(--border); background: var(--surface); display: flex; align-items: center; gap: 9px; }
    .fc-header h6 { font-family: 'Playfair Display', serif; font-size: .97rem; font-weight: 700; color: var(--primary); margin: 0; }
    .fc-body { padding: 18px 22px; }

    .f-label { font-size: .78rem; font-weight: 700; color: var(--text-main); margin-bottom: 6px; display: flex; align-items: center; gap: 5px; }
    .form-control, .form-select {
        border: 1.5px solid var(--border); border-radius: 9px; height: 42px;
        font-size: .85rem; color: var(--text-main); padding: 0 12px;
        font-family: 'Plus Jakarta Sans', sans-serif;
        transition: border-color .18s, box-shadow .18s;
        background: #fff; width: 100%;
    }
    .form-control:focus, .form-select:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(26,46,74,.1); outline: none; }
    .btn-filter-go {
        display: inline-flex; align-items: center; gap: 7px; padding: 0 18px; height: 42px;
        border-radius: 9px; background: linear-gradient(135deg, var(--primary), var(--primary-light));
        color: #fff; font-weight: 700; font-size: .84rem; border: none; cursor: pointer;
        transition: all .2s; box-shadow: 0 4px 12px rgba(26,46,74,.22); white-space: nowrap;
        font-family: 'Plus Jakarta Sans', sans-serif;
    }
    .btn-filter-go:hover { transform: translateY(-1px); box-shadow: 0 8px 20px rgba(26,46,74,.3); }
    .btn-reset-sm {
        display: inline-flex; align-items: center; justify-content: center;
        width: 42px; height: 42px; border-radius: 9px;
        border: 1.5px solid var(--border); background: var(--surface);
        color: var(--text-muted); text-decoration: none; transition: all .2s; flex-shrink: 0;
    }
    .btn-reset-sm:hover { border-color: var(--primary); color: var(--primary); background: #fff; }

    .data-card { background: var(--card-bg); border: 1px solid var(--border); border-radius: 16px; box-shadow: 0 2px 14px rgba(26,46,74,.06); overflow: hidden; animation: fadeUp .4s .1s ease both; }
    .dc-header { padding: 18px 22px 14px; border-bottom: 1px solid var(--border); background: var(--surface); display: flex; align-items: flex-start; justify-content: space-between; flex-wrap: wrap; gap: 10px; }
    .dc-title { font-family: 'Playfair Display', serif; font-size: 1rem; font-weight: 700; color: var(--primary); margin: 0; display: flex; align-items: center; gap: 9px; }

    .badge-kelas  { background: #eef2ff; color: #3b52c4; border: 1px solid #c7d2fe; padding: 4px 12px; border-radius: 7px; font-size: .77rem; font-weight: 700; display: inline-flex; align-items: center; gap: 5px; }
    .badge-period { background: linear-gradient(135deg, var(--primary), var(--primary-light)); color: #fff; padding: 4px 12px; border-radius: 7px; font-size: .77rem; font-weight: 700; display: inline-flex; align-items: center; gap: 5px; }
    .badge-count  { background: var(--surface); color: var(--text-muted); border: 1px solid var(--border); padding: 4px 12px; border-radius: 7px; font-size: .77rem; font-weight: 700; display: inline-flex; align-items: center; gap: 5px; }

    /* TABLE */
    table.detail-tbl { width: 100%; border-collapse: collapse; }
    table.detail-tbl thead tr { background: var(--surface); }
    table.detail-tbl thead th { padding: 12px 16px; font-size: .71rem; font-weight: 700; letter-spacing: .9px; text-transform: uppercase; color: var(--text-muted); border-bottom: 1.5px solid var(--border); white-space: nowrap; }
    table.detail-tbl thead th.tc { text-align: center; }
    table.detail-tbl thead th.tr { text-align: right; }
    table.detail-tbl tbody tr { border-bottom: 1px solid var(--border); transition: background .12s; }
    table.detail-tbl tbody tr:last-child { border-bottom: none; }
    table.detail-tbl tbody tr:hover { background: #f8f9fd; }
    table.detail-tbl tbody td { padding: 12px 16px; font-size: .84rem; color: var(--text-main); vertical-align: middle; }
    table.detail-tbl tbody td.tc { text-align: center; }
    table.detail-tbl tbody td.tr { text-align: right; }
    table.detail-tbl tfoot tr { background: var(--surface); border-top: 2px solid var(--border); }
    table.detail-tbl tfoot td { padding: 13px 16px; font-size: .85rem; font-weight: 700; color: var(--primary); }
    .t-num    { font-size: .76rem; font-weight: 600; color: var(--text-muted); width: 46px; }
    .t-nama   { font-weight: 600; }
    .t-nominal { font-weight: 800; color: #166534; }

    /* TOTAL BOX */
    .total-box {
        background: linear-gradient(135deg, var(--primary), var(--primary-light));
        border-radius: 14px; padding: 18px 22px; margin: 16px 0;
        display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; color: #fff;
    }
    .tb-lbl { font-size: .78rem; text-transform: uppercase; letter-spacing: .8px; color: rgba(255,255,255,.7); margin-bottom: 3px; }
    .tb-val { font-size: 1.5rem; font-weight: 800; }
    .tb-sub { font-size: .78rem; color: rgba(255,255,255,.6); }

    /* ACTION BUTTONS */
    .btn-back {
        display: inline-flex; align-items: center; gap: 7px; padding: 9px 18px;
        border-radius: 9px; border: 1.5px solid var(--border); background: var(--surface);
        color: var(--text-muted); font-size: .82rem; font-weight: 600; text-decoration: none; transition: all .2s;
    }
    .btn-back:hover { border-color: var(--primary); color: var(--primary); background: #fff; }
    .btn-print {
        display: inline-flex; align-items: center; gap: 7px; padding: 9px 20px;
        border-radius: 9px; background: linear-gradient(135deg, #166534, #15803d);
        color: #fff; font-size: .82rem; font-weight: 700; border: none; cursor: pointer;
        transition: all .2s; box-shadow: 0 4px 12px rgba(21,128,61,.25);
        font-family: 'Plus Jakarta Sans', sans-serif;
    }
    .btn-print:hover { transform: translateY(-1px); box-shadow: 0 8px 20px rgba(21,128,61,.35); }

    .empty-state { text-align: center; padding: 55px 20px; color: var(--text-muted); }
    .empty-state i { font-size: 2.8rem; display: block; margin-bottom: 10px; opacity: .3; }
    .empty-state p { font-size: .85rem; margin: 0; }

    @media (max-width: 768px) {
        .fc-body { padding: 14px; }
        .dc-header { flex-direction: column; }
    }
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

<!-- ══════════ SIDEBAR ══════════ -->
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
        <li>
            <a href="dashboard.php" class="sb-link <?= $current_page=='dashboard.php'?'active':'' ?>">
                <i class="bi bi-grid-1x2"></i> Dashboard
            </a>
        </li>

        <!-- Master Data -->
        <li>
            <a class="sb-link <?= $isMaster?'open':'' ?>" data-bs-toggle="collapse" data-bs-target="#sub-master" aria-expanded="<?= $isMaster?'true':'false' ?>">
                <i class="bi bi-database"></i> Master Data <i class="bi bi-chevron-down chev"></i>
            </a>
            <ul class="sb-sub collapse <?= $isMaster?'show':'' ?>" id="sub-master">
                <li><a href="data_siswa.php"   class="sb-sub-item <?= in_array($current_page,['data_siswa.php','siswa_tambah.php','edit_siswa.php','siswa_view.php'])?'active':'' ?>">Data Siswa</a></li>
                <li><a href="data_pegawai.php" class="sb-sub-item <?= in_array($current_page,['data_pegawai.php','tambah_pegawai.php'])?'active':'' ?>">Data Pegawai</a></li>
                <li><a href="data_bank.php"    class="sb-sub-item <?= in_array($current_page,['data_bank.php','tambah_rekening.php'])?'active':'' ?>">Data Bank</a></li>
                <li><a href="data_spp.php"     class="sb-sub-item <?= in_array($current_page,['data_spp.php','form_spp.php'])?'active':'' ?>">Data SPP</a></li>
                <li><a href="notifikasi.php"   class="sb-sub-item <?= $current_page=='notifikasi.php'?'active':'' ?>">Notifikasi</a></li>
            </ul>
        </li>

        <!-- Transaksi -->
        <li>
            <a class="sb-link <?= $isTransaksi?'open':'' ?>" data-bs-toggle="collapse" data-bs-target="#sub-trx" aria-expanded="<?= $isTransaksi?'true':'false' ?>">
                <i class="bi bi-wallet2"></i> Transaksi <i class="bi bi-chevron-down chev"></i>
            </a>
            <ul class="sb-sub collapse <?= $isTransaksi?'show':'' ?>" id="sub-trx">
                <li><a href="pembayaran_tunai.php" class="sb-sub-item <?= $current_page=='pembayaran_tunai.php'?'active':'' ?>">Pembayaran Tunai</a></li>
            </ul>
        </li>

        <!-- Laporan -->
        <li>
            <a class="sb-link <?= $isLaporan?'open':'' ?>" data-bs-toggle="collapse" data-bs-target="#sub-laporan" aria-expanded="<?= $isLaporan?'true':'false' ?>">
                <i class="bi bi-file-earmark-bar-graph"></i> Laporan <i class="bi bi-chevron-down chev"></i>
            </a>
            <ul class="sb-sub collapse <?= $isLaporan?'show':'' ?>" id="sub-laporan">
                <li><a href="rekapitulasi.php" class="sb-sub-item <?= in_array($current_page,['rekapitulasi.php','rekap_detail.php'])?'active':'' ?>">Rekap SPP</a></li>
            </ul>
        </li>
    </ul>
</aside>

<!-- ══════════ MAIN ══════════ -->
<main id="main">

    <!-- KOP SURAT (hanya cetak) -->
    <div class="kop-surat">
        <div class="kop-container">
            <img src="../assets/img/logo-ma.png" alt="Logo" class="logo-kop">
            <div class="kop-text">
                <h2>MA MA'ARIF CILAGENI KADUNGORA</h2>
                <p>Jalan Raya Rancasalak No. 217, Cilageni, Kadungora</p>
                <p>Kabupaten Garut – Jawa Barat 44151</p>
            </div>
        </div>
        <div class="garis-kop-tebal"></div>
        <div class="garis-kop-tipis"></div>
        <div class="judul-laporan-cetak">
            LAPORAN PEMBAYARAN SPP<br>
            KELAS <?= strtoupper(htmlspecialchars($kelas)) ?><br>
            PERIODE: <?= strtoupper($filter_label) ?>
        </div>
    </div>

    <!-- PAGE HEADER -->
    <div class="pg-header d-print-none">
        <h1>Detail Rekap Kelas <?= htmlspecialchars($kelas) ?></h1>
        <nav><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="dashboard.php"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="rekapitulasi.php">Rekapitulasi</a></li>
            <li class="breadcrumb-item active">Detail Kelas <?= htmlspecialchars($kelas) ?></li>
        </ol></nav>
    </div>

    <!-- FILTER CARD -->
    <div class="filter-card d-print-none">
        <div class="fc-header">
            <i class="bi bi-funnel-fill" style="color:var(--accent);font-size:1rem;"></i>
            <h6>Filter Periode</h6>
        </div>
        <div class="fc-body">
            <form method="GET" action="">
                <input type="hidden" name="kelas" value="<?= htmlspecialchars($kelas) ?>">
                <div class="row g-3 align-items-end">

                    <div class="col-12 col-md-3">
                        <div class="f-label"><i class="bi bi-sliders"></i> Metode Filter</div>
                        <select name="filter_tipe" id="filter_tipe" class="form-select" onchange="toggleFilterInput()">
                            <option value="semua"    <?= $filter_tipe=='semua'   ?'selected':'' ?>>Bulan</option>
                            <option value="harian"   <?= $filter_tipe=='harian'  ?'selected':'' ?>>Harian</option>
                            <option value="mingguan" <?= $filter_tipe=='mingguan'?'selected':'' ?>>Mingguan</option>
                        </select>
                    </div>

                    <!-- Bulanan -->
                    <div class="col-12 col-md-6" id="group_bulanan" style="<?= $filter_tipe!='semua'?'display:none;':'' ?>">
                        <div class="row g-2">
                            <div class="col-6">
                                <div class="f-label"><i class="bi bi-calendar-range"></i> Tahun Ajaran</div>
                                <select name="id_tahun" class="form-select">
                                    <?php foreach ($list_tahun_ajaran as $ta): ?>
                                    <option value="<?= $ta['id_tahun'] ?>" <?= $id_tahun_filter==$ta['id_tahun']?'selected':'' ?>>
                                        <?= htmlspecialchars($ta['tahun_ajaran']) ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-6">
                                <div class="f-label"><i class="bi bi-calendar-month"></i> Bulan</div>
                                <select name="bulan" class="form-select">
                                    <option value="">Semua Bulan</option>
                                    <?php foreach ($nama_bulan as $key => $value): ?>
                                    <option value="<?= ltrim($key,'0') ?>" <?= $bulan_filter==ltrim($key,'0')?'selected':'' ?>><?= $value ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Harian / Mingguan -->
                    <div class="col-12 col-md-6" id="group_tanggal" style="<?= $filter_tipe=='semua'?'display:none;':'' ?>">
                        <div class="f-label" id="label_tgl">
                            <i class="bi bi-calendar-event"></i> Pilih Tanggal
                        </div>
                        <input type="date" name="tgl_spesifik" class="form-control" value="<?= $tgl_spesifik ?>">
                    </div>

                    <div class="col-12 col-md-3">
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn-filter-go flex-fill">
                                <i class="bi bi-search"></i> Tampilkan
                            </button>
                            <a href="?kelas=<?= htmlspecialchars($kelas) ?>" class="btn-reset-sm" title="Reset">
                                <i class="bi bi-arrow-clockwise"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- DATA CARD -->
    <div class="data-card">
        <div class="dc-header d-print-none">
            <div>
                <h5 class="dc-title">
                    <i class="bi bi-table" style="color:var(--info);"></i>
                    Daftar Transaksi Berhasil
                </h5>
                <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:10px;">
                    <span class="badge-kelas"><i class="bi bi-bookmark-fill"></i> Kelas <?= htmlspecialchars($kelas) ?></span>
                    <span class="badge-period"><i class="bi bi-funnel-fill"></i> <?= $filter_label ?></span>
                    <span class="badge-count"><i class="bi bi-receipt"></i> <?= $jumlahTransaksi ?> Transaksi</span>
                </div>
            </div>
        </div>

        <div style="overflow-x:auto;">
            <table class="detail-tbl">
                <thead>
                    <tr>
                        <th class="tc t-num">No</th>
                        <th>NISN</th>
                        <th>Nama Siswa</th>
                        <th class="tc">Bulan</th>
                        <th class="tc">Tahun Ajaran</th>
                        <th class="tc">Tanggal Bayar</th>
                        <th class="tr">Nominal</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($jumlahTransaksi == 0): ?>
                    <tr><td colspan="7">
                        <div class="empty-state">
                            <i class="bi bi-inbox"></i>
                            <p>Tidak ada data transaksi untuk kelas <?= htmlspecialchars($kelas) ?> pada periode <?= $filter_label ?>.</p>
                        </div>
                    </td></tr>
                <?php else: ?>
                    <?php $no = 1; while ($d = mysqli_fetch_assoc($detail)): ?>
                    <tr>
                        <td class="tc t-num"><?= str_pad($no++,2,'0',STR_PAD_LEFT) ?></td>
                        <td style="font-size:.8rem;color:var(--text-muted);"><?= htmlspecialchars($d['nisn']) ?></td>
                        <td class="t-nama"><?= htmlspecialchars($d['nama_lengkap']) ?></td>
                        <td class="tc"><?= htmlspecialchars($d['bulan']) ?></td>
                        <td class="tc" style="font-size:.8rem;color:var(--text-muted);"><?= htmlspecialchars($d['tahun_ajaran']) ?></td>
                        <td class="tc" style="font-size:.8rem;color:var(--text-muted);">
                            <?php
                            $tgl_tampil = !empty($d['approved_at']) ? $d['approved_at'] : $d['tanggal_bayar'];
                            echo date('d/m/Y H:i', strtotime($tgl_tampil));
                            ?>
                        </td>
                        <td class="tr t-nominal">Rp <?= number_format($d['jumlah_bayar'], 0, ',', '.') ?></td>
                    </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
                </tbody>
                <?php if ($jumlahTransaksi > 0): ?>
                <tfoot>
                    <tr>
                        <td colspan="6" style="text-align:right;">TOTAL PENERIMAAN</td>
                        <td class="tr" style="color:#166534;font-size:.95rem;">
                            Rp <?= number_format($totalNominal, 0, ',', '.') ?>
                        </td>
                    </tr>
                </tfoot>
                <?php endif; ?>
            </table>
        </div>

        <?php if ($jumlahTransaksi > 0): ?>
        <div style="padding:16px 22px 22px;" class="d-print-none">
            <!-- Total Box -->
            <div class="total-box">
                <div>
                    <div class="tb-lbl">Total Penerimaan &mdash; Kelas <?= htmlspecialchars($kelas) ?></div>
                    <div class="tb-val">Rp <?= number_format($totalNominal, 0, ',', '.') ?></div>
                    <div class="tb-sub"><?= $jumlahTransaksi ?> transaksi &bull; <?= $filter_label ?></div>
                </div>
                <i class="bi bi-cash-stack" style="font-size:2.2rem;opacity:.45;"></i>
            </div>
            <!-- Action Buttons -->
            <div class="d-flex gap-2 flex-wrap">
                <a href="rekapitulasi.php" class="btn-back">
                    <i class="bi bi-arrow-left"></i> Kembali
                </a>
                <button onclick="window.print()" class="btn-print">
                    <i class="bi bi-printer-fill"></i> Cetak Laporan
                </button>
            </div>
        </div>
        <?php endif; ?>
    </div>

</main>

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
    else document.body.classList.remove('sb-closed');
});

/* ── FILTER INPUT TOGGLE ── */
function toggleFilterInput() {
    const tipe         = document.getElementById('filter_tipe').value;
    const groupBulanan = document.getElementById('group_bulanan');
    const groupTanggal = document.getElementById('group_tanggal');
    const labelTgl     = document.getElementById('label_tgl');

    if (tipe === 'semua') {
        groupBulanan.style.display = 'block';
        groupTanggal.style.display = 'none';
    } else {
        groupBulanan.style.display = 'none';
        groupTanggal.style.display = 'block';
        labelTgl.innerHTML = tipe === 'harian'
            ? '<i class="bi bi-calendar-event"></i> Pilih Tanggal'
            : '<i class="bi bi-calendar-week"></i> Pilih Tanggal Akhir Mingguan';
    }
}
</script>
</body>
</html>