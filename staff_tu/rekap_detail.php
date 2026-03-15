<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff_tu') {
    header("Location: ../auth/login.php"); exit;
}
include "../config/koneksi.php";

$current_page  = basename($_SERVER['PHP_SELF']);
$id_user_login = $_SESSION['id_user'] ?? null;
$nama_user     = "Staff TU";
$jabatan_user  = "Staff Tata Usaha";
$foto_profil   = "../assets/img/profile-img.jpg";

if ($id_user_login) {
    $q = mysqli_query($koneksi, "SELECT nama_lengkap, jabatan, foto FROM pegawai WHERE id_user='$id_user_login'");
    if ($q && mysqli_num_rows($q) > 0) {
        $dp = mysqli_fetch_assoc($q);
        $nama_user    = $dp['nama_lengkap'];
        $jabatan_user = $dp['jabatan'];
        if (!empty($dp['foto']) && file_exists("../assets/img/profile/" . $dp['foto']))
            $foto_profil = "../assets/img/profile/" . $dp['foto'];
    }
}

$qBayar     = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM pembayaran WHERE status='MENUNGGU'");
$countBayar = mysqli_fetch_assoc($qBayar)['total'] ?? 0;
$countNotifDb = 0;
$chk = mysqli_query($koneksi, "SHOW TABLES LIKE 'notifikasi'");
if (mysqli_num_rows($chk) > 0) {
    $qN = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM notifikasi WHERE status='belum_dibaca'");
    $countNotifDb = mysqli_fetch_assoc($qN)['total'];
}

$kelas = $_GET['kelas'] ?? '';
if ($kelas == '') { header("Location: rekapitulasi.php"); exit; }
$kelas_safe = mysqli_real_escape_string($koneksi, $kelas);

$result_ta = mysqli_query($koneksi, "SELECT id_tahun, tahun_ajaran FROM tahun_ajaran ORDER BY tahun_ajaran DESC");
$list_ta   = [];
while ($row = mysqli_fetch_assoc($result_ta)) $list_ta[] = $row;

$result_aktif  = mysqli_query($koneksi, "SELECT id_tahun, tahun_ajaran FROM tahun_ajaran WHERE status='aktif' LIMIT 1");
$ta_default    = mysqli_fetch_assoc($result_aktif);

$filter_tipe     = $_GET['filter_tipe'] ?? 'semua';
$tgl_spesifik    = $_GET['tgl_spesifik'] ?? date('Y-m-d');
$bulan_input     = $_GET['bulan'] ?? '';
$id_tahun_filter = $_GET['id_tahun'] ?? ($ta_default['id_tahun'] ?? '');
$bulan_filter    = $bulan_input ? (int)$bulan_input : 0;

$nama_bulan = [
    '01'=>'Januari','02'=>'Februari','03'=>'Maret','04'=>'April',
    '05'=>'Mei','06'=>'Juni','07'=>'Juli','08'=>'Agustus',
    '09'=>'September','10'=>'Oktober','11'=>'November','12'=>'Desember'
];

$ta_terpilih = '';
foreach ($list_ta as $ta) {
    if ($ta['id_tahun'] == $id_tahun_filter) { $ta_terpilih = $ta['tahun_ajaran']; break; }
}

$chk_col = mysqli_query($koneksi, "SHOW COLUMNS FROM pembayaran");
$avail   = [];
while ($c = mysqli_fetch_assoc($chk_col)) $avail[] = $c['Field'];
$date_col = '';
if (in_array('tgl_bayar', $avail))      $date_col = 'tgl_bayar';
elseif (in_array('created_at', $avail)) $date_col = 'created_at';
elseif (in_array('tanggal', $avail))    $date_col = 'tanggal';

$fp = [];
if ($id_tahun_filter) {
    $its = mysqli_real_escape_string($koneksi, $id_tahun_filter);
    $fp[] = "p.id_tahun = '$its'";
}
if ($filter_tipe == 'harian') {
    $fp[] = "DATE(p.$date_col) = '$tgl_spesifik'";
} elseif ($filter_tipe == 'mingguan') {
    $fp[] = "p.$date_col BETWEEN DATE_SUB('$tgl_spesifik', INTERVAL 6 DAY) AND '$tgl_spesifik 23:59:59'";
} elseif ($bulan_filter > 0) {
    $kb = str_pad($bulan_filter, 2, '0', STR_PAD_LEFT);
    if (isset($nama_bulan[$kb])) {
        $nbs = mysqli_real_escape_string($koneksi, $nama_bulan[$kb]);
        $fp[] = "p.bulan = '$nbs'";
    }
}
$where = !empty($fp) ? " AND " . implode(" AND ", $fp) : "";

$sql = "SELECT s.nisn, s.nama_lengkap, s.kelas, p.bulan, p.jumlah_bayar,
               p.$date_col as tanggal_bayar, p.approved_at, t.tahun_ajaran
        FROM pembayaran p
        JOIN siswa s ON p.id_siswa = s.id_siswa
        LEFT JOIN tahun_ajaran t ON p.id_tahun = t.id_tahun
        WHERE (p.status='LUNAS' OR p.status='VERIFIED')
          AND s.kelas='$kelas_safe' $where
        ORDER BY p.$date_col DESC, s.nama_lengkap ASC";

$res    = mysqli_query($koneksi, $sql) or die(mysqli_error($koneksi));
$jmlTrx = mysqli_num_rows($res);

$all_rows = [];
while ($d = mysqli_fetch_assoc($res)) {
    $tgl = !empty($d['approved_at']) ? $d['approved_at'] : $d['tanggal_bayar'];
    $all_rows[] = [
        'nisn'    => $d['nisn'],
        'nama'    => $d['nama_lengkap'],
        'bulan'   => $d['bulan'],
        'ta'      => $d['tahun_ajaran'],
        'tgl'     => date('d/m/Y H:i', strtotime($tgl)),
        'nominal' => (int)$d['jumlah_bayar'],
        'nom_fmt' => 'Rp ' . number_format($d['jumlah_bayar'], 0, ',', '.'),
    ];
}

$qTot    = mysqli_query($koneksi, "SELECT SUM(p.jumlah_bayar) AS total FROM pembayaran p JOIN siswa s ON p.id_siswa=s.id_siswa WHERE (p.status='LUNAS' OR p.status='VERIFIED') AND s.kelas='$kelas_safe' $where");
$totNom  = mysqli_fetch_assoc($qTot)['total'] ?? 0;

$fl = htmlspecialchars($ta_terpilih);
if ($bulan_filter > 0) {
    $bd = str_pad($bulan_filter, 2, '0', STR_PAD_LEFT);
    $fl = $nama_bulan[$bd] . " - " . htmlspecialchars($ta_terpilih);
}
if ($filter_tipe == 'harian')   $fl = "Harian: " . date('d/m/Y', strtotime($tgl_spesifik));
if ($filter_tipe == 'mingguan') $fl = "Mingguan s/d " . date('d/m/Y', strtotime($tgl_spesifik));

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
/* ══════════════════════════════════════════
   PRINT
══════════════════════════════════════════ */
@page {
    size: A4 portrait;
    margin: 1.5cm;
    /* Kosongkan string header & footer bawaan browser */
    margin-top: 1.5cm;
    margin-bottom: 1.5cm;
}
@media print {
    #header,#sidebar,.sb-overlay,#footer,.d-print-none,.filter-card { display:none !important; }
    #main { margin:0 !important; padding:10px !important; }
    .kop-surat { display:block !important; }

    /* Latar belakang putih semua */
    html, body, #main, .data-card, .print-tbl-wrap {
        background: #fff !important;
        background-color: #fff !important;
    }

    .screen-tbl-wrap { display:none !important; }
    .print-tbl-wrap { display:block !important; }
    .print-tbl-wrap table tfoot { display:none !important; }
    .print-tbl-wrap table tbody tr:last-child {
        page-break-inside: avoid;
        page-break-before: avoid;
    }
    .data-card { box-shadow:none !important; border:none !important; border-radius:0 !important; }
    .print-tbl-wrap,
    .print-tbl-wrap * {
        font-family: 'Times New Roman', Times, serif !important;
    }
    .kop-surat, .kop-surat *, .judul-laporan-cetak {
        font-family: 'Times New Roman', Times, serif !important;
    }
    /* Warna teks hitam semua */
    .print-tbl-wrap td,
    .print-tbl-wrap th {
        color: #000 !important;
    }
    * {
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
}
.print-tbl-wrap { display:none; }

/* ══ KOP SURAT ══ */
.kop-surat { display:none; margin-bottom:14px; }
.kop-container { display:flex; align-items:center; gap:16px; margin-bottom:4px; }
.kop-surat .logo-kop { width:100px; height:80px; flex-shrink:0; object-fit:contain; }
.kop-text { flex:1; text-align:center; padding-right:70px; }
.kop-surat h2 { margin:0 0 3px; font-size:15px; font-weight:bold; text-transform:uppercase; }
.kop-surat p  { margin:0; font-size:10px; line-height:1.4; }
.garis-kop-tebal { border-top:3px solid #000; margin:4px 0 2px; }
.garis-kop-tipis { border-top:1px solid #000; margin:0; }
.judul-laporan-cetak { text-align:center; margin:12px 0 10px; font-weight:bold; font-size:12pt; text-decoration:underline; line-height:1.6; }

/* ══ VARIABLES ══ */
:root {
    --primary:#1a2e4a; --primary-light:#243d61; --accent:#c9a84c;
    --surface:#f4f6fb; --card-bg:#ffffff; --border:#e5e8f0;
    --text-main:#1a2033; --text-muted:#7a84a0;
    --danger:#e74c6b; --info:#3b9ede;
    --sidebar-w:258px;
}
*,*::before,*::after { box-sizing:border-box; margin:0; padding:0; }
body { font-family:'Plus Jakarta Sans',sans-serif; background:var(--surface); color:var(--text-main); overflow-x:hidden; }

/* ══ HEADER ══ */
#header { background:var(--primary) !important; border-bottom:1px solid rgba(201,168,76,.2); box-shadow:0 2px 18px rgba(10,20,40,.4); height:60px; padding:0 16px; position:fixed; top:0; left:0; right:0; z-index:1000; display:flex; align-items:center; justify-content:space-between; }
.hd-left { display:flex; align-items:center; gap:10px; flex:1; min-width:0; }
.hd-toggle { color:rgba(255,255,255,.65); font-size:1.3rem; cursor:pointer; transition:color .2s; padding:4px; flex-shrink:0; }
.hd-toggle:hover { color:var(--accent); }
.hd-right { display:flex; align-items:center; gap:6px; flex-shrink:0; }
.hd-notif-btn { position:relative; width:36px; height:36px; display:flex; align-items:center; justify-content:center; background:transparent; border:none; color:rgba(255,255,255,.75); font-size:1.1rem; cursor:pointer; text-decoration:none; transition:color .2s; flex-shrink:0; }
.hd-notif-btn:hover { color:var(--accent); }
.hd-profile { display:flex; align-items:center; gap:8px; padding:4px 6px 4px 4px; border-radius:9px; background:transparent; border:none; cursor:pointer; text-decoration:none; transition:background .2s; flex-shrink:0; }
.hd-profile:hover { background:rgba(255,255,255,.1); }
.hd-profile img { width:29px; height:29px; border-radius:7px; object-fit:cover; border:1.5px solid var(--accent); }
.hd-pname { font-size:.8rem; font-weight:600; color:#fff; line-height:1.2; }
.hd-prole { font-size:.68rem; color:rgba(255,255,255,.5); }
.hd-profile .bi-chevron-down { color:rgba(255,255,255,.4); font-size:.7rem; }
.dd-profile-menu { min-width:200px; border:1px solid var(--border); border-radius:13px; box-shadow:0 10px 36px rgba(26,46,74,.16); padding:8px; margin-top:8px !important; right:0 !important; left:auto !important; }
.dd-profile-menu .dd-head { padding:9px 10px 12px; border-bottom:1px solid var(--border); margin-bottom:5px; }
.dd-profile-menu .dd-head h6 { font-size:.85rem; font-weight:700; color:var(--primary); margin-bottom:2px; }
.dd-profile-menu .dd-head span { font-size:.72rem; color:var(--text-muted); }
.dd-profile-menu .dropdown-item { border-radius:8px; padding:8px 10px; font-size:.81rem; font-weight:500; color:var(--text-main); display:flex; align-items:center; gap:8px; transition:all .15s; }
.dd-profile-menu .dropdown-item:hover { background:var(--surface); }
.dd-profile-menu .dropdown-item.dd-danger { color:var(--danger); }
.dd-profile-menu .dropdown-item.dd-danger:hover { background:#fff0f3; }

/* ══ SIDEBAR ══ */
#sidebar { width:var(--sidebar-w); position:fixed; top:60px; left:0; bottom:0; background:var(--card-bg); border-right:1px solid var(--border); overflow-y:auto; padding:0 10px 16px; transition:transform .28s cubic-bezier(.4,0,.2,1); z-index:900; transform:translateX(-100%); }
@media (min-width:769px) { #sidebar { transform:translateX(0); } }
#sidebar::-webkit-scrollbar { width:3px; }
#sidebar::-webkit-scrollbar-thumb { background:var(--border); border-radius:4px; }
.sb-logo { display:flex; flex-direction:column; align-items:center; text-align:center; text-decoration:none; padding:20px; width:100%; }
.sb-logo img { width:90px; height:auto; margin-bottom:10px; }
.sb-logo-text span { display:block; font-family:'Playfair Display',serif; font-size:.95rem; font-weight:700; color:var(--primary); line-height:1.3; }
.sb-logo-text em { color:var(--accent); font-style:normal; }
.sb-logo-text small { font-size:.67rem; color:var(--text-muted); font-weight:500; display:block; margin-top:1px; }
.sb-label { font-size:.66rem; font-weight:700; letter-spacing:1.2px; text-transform:uppercase; color:var(--text-muted); padding:12px 10px 5px; }
.sb-nav { list-style:none; }
.sb-link { display:flex; align-items:center; gap:9px; padding:9px 11px; border-radius:10px; font-size:.82rem; font-weight:500; color:var(--text-muted); text-decoration:none; transition:all .2s; margin-bottom:2px; cursor:pointer; }
.sb-link i { font-size:1rem; min-width:18px; }
.sb-link:hover { background:var(--surface); color:var(--primary); }
.sb-link.active,.sb-link.open { background:linear-gradient(135deg,var(--primary),var(--primary-light)); color:#fff !important; box-shadow:0 4px 14px rgba(26,46,74,.22); }
.sb-link .chev { margin-left:auto; font-size:.7rem; transition:transform .2s; }
.sb-link[aria-expanded="true"] .chev { transform:rotate(180deg); }
.sb-sub { list-style:none; padding:3px 0 3px 30px; }
.sb-sub-item { display:flex; align-items:center; gap:7px; padding:6px 10px; border-radius:8px; font-size:.8rem; font-weight:500; color:var(--text-muted); text-decoration:none; transition:all .15s; margin-bottom:1px; }
.sb-sub-item::before { content:''; width:5px; height:5px; border-radius:50%; background:var(--border); flex-shrink:0; transition:background .15s; }
.sb-sub-item:hover { color:var(--primary); background:var(--surface); }
.sb-sub-item:hover::before { background:var(--primary); }
.sb-sub-item.active { color:var(--accent); font-weight:700; }
.sb-sub-item.active::before { background:var(--accent); }
.sb-overlay { display:none; position:fixed; inset:0; background:rgba(10,20,40,.48); z-index:850; backdrop-filter:blur(2px); }
body.sb-open .sb-overlay { display:block; }
@media (max-width:768px) { body.sb-open #sidebar { transform:translateX(0); } }
@media (min-width:769px) {
    body.sb-closed #sidebar { transform:translateX(-100%); }
    body.sb-closed #main { margin-left:0 !important; }
    body.sb-closed #footer { margin-left:0 !important; }
}

@keyframes fadeUp { from { opacity:0; transform:translateY(12px); } to { opacity:1; transform:translateY(0); } }

/* ══ MAIN & FOOTER ══ */
#main { transition:margin-left .28s cubic-bezier(.4,0,.2,1); margin-left:0; padding:76px 14px 28px; min-height:100vh; }
@media (min-width:769px) { #main { margin-left:var(--sidebar-w) !important; padding:80px 28px 28px; } }
#footer { transition:margin-left .28s; margin-left:0; padding:13px 14px; border-top:1px solid var(--border); text-align:center; font-size:.75rem; color:var(--text-muted); background:var(--card-bg); }
#footer strong { color:var(--primary); }
@media (min-width:769px) { #footer { margin-left:var(--sidebar-w) !important; padding:16px 28px; } }

/* ══ PAGE TITLE ══ */
.pg-header { margin-bottom:24px; }
.pg-header h1 { font-family:'Playfair Display',serif; font-size:1.55rem; font-weight:700; color:var(--primary); margin-bottom:4px; }
.breadcrumb { background:none; padding:0; margin:0; }
.breadcrumb-item,.breadcrumb-item a { font-size:.79rem; color:var(--text-muted); text-decoration:none; }
.breadcrumb-item a:hover { color:var(--accent); }
.breadcrumb-item.active { color:var(--accent); font-weight:600; }
.breadcrumb-item + .breadcrumb-item::before { color:var(--border); }

@media (max-width:768px) {
    #header { height:56px; padding:0 13px; }
    #sidebar { top:56px; width:240px; }
    #main { padding:68px 12px 24px; }
    .hd-pname,.hd-prole,.hd-profile .bi-chevron-down { display:none; }
    .hd-profile { padding:4px; gap:0; }
    .hd-profile img { width:31px; height:31px; }
    .pg-header h1 { font-size:1.2rem; }
}

/* ══════════════════════════════════════════
   FILTER CARD
══════════════════════════════════════════ */
.filter-card { background:var(--card-bg); border:1px solid var(--border); border-radius:16px; box-shadow:0 2px 14px rgba(26,46,74,.06); overflow:hidden; margin-bottom:20px; animation:fadeUp .35s ease both; }
.fc-header { padding:14px 22px; border-bottom:1px solid var(--border); background:var(--surface); display:flex; align-items:center; gap:9px; }
.fc-header h6 { font-family:'Playfair Display',serif; font-size:.97rem; font-weight:700; color:var(--primary); margin:0; }
.fc-body { padding:18px 22px; }
.f-label { font-size:.78rem; font-weight:700; color:var(--text-main); margin-bottom:6px; display:flex; align-items:center; gap:5px; }
.form-control,.form-select { border:1.5px solid var(--border); border-radius:9px; height:42px; font-size:.85rem; color:var(--text-main); padding:0 12px; font-family:'Plus Jakarta Sans',sans-serif; transition:border-color .18s,box-shadow .18s; background:#fff; width:100%; }
.form-control:focus,.form-select:focus { border-color:var(--primary); box-shadow:0 0 0 3px rgba(26,46,74,.1); outline:none; }
.btn-filter-go { display:inline-flex; align-items:center; gap:7px; padding:0 18px; height:42px; border-radius:9px; background:linear-gradient(135deg,var(--primary),var(--primary-light)); color:#fff; font-weight:700; font-size:.84rem; border:none; cursor:pointer; transition:all .2s; box-shadow:0 4px 12px rgba(26,46,74,.22); white-space:nowrap; font-family:'Plus Jakarta Sans',sans-serif; }
.btn-filter-go:hover { transform:translateY(-1px); box-shadow:0 8px 20px rgba(26,46,74,.3); }
.btn-reset-sm { display:inline-flex; align-items:center; justify-content:center; width:42px; height:42px; border-radius:9px; border:1.5px solid var(--border); background:var(--surface); color:var(--text-muted); text-decoration:none; transition:all .2s; flex-shrink:0; }
.btn-reset-sm:hover { border-color:var(--primary); color:var(--primary); background:#fff; }

/* ══════════════════════════════════════════
   DATA CARD
══════════════════════════════════════════ */
.data-card { background:var(--card-bg); border:1px solid var(--border); border-radius:16px; box-shadow:0 2px 14px rgba(26,46,74,.06); overflow:hidden; animation:fadeUp .4s .1s ease both; }
.dc-header { padding:18px 22px 14px; border-bottom:1px solid var(--border); background:var(--surface); display:flex; align-items:flex-start; justify-content:space-between; flex-wrap:wrap; gap:10px; }
.dc-title { font-family:'Playfair Display',serif; font-size:1rem; font-weight:700; color:var(--primary); margin:0; display:flex; align-items:center; gap:9px; }
.badge-kelas  { background:#eef2ff; color:#3b52c4; border:1px solid #c7d2fe; padding:4px 12px; border-radius:7px; font-size:.77rem; font-weight:700; display:inline-flex; align-items:center; gap:5px; }
.badge-period { background:linear-gradient(135deg,var(--primary),var(--primary-light)); color:#fff; padding:4px 12px; border-radius:7px; font-size:.77rem; font-weight:700; display:inline-flex; align-items:center; gap:5px; }
.badge-count  { background:var(--surface); color:var(--text-muted); border:1px solid var(--border); padding:4px 12px; border-radius:7px; font-size:.77rem; font-weight:700; display:inline-flex; align-items:center; gap:5px; }

/* ══════════════════════════════════════════
   TOOLBAR
══════════════════════════════════════════ */
.tbl-toolbar { padding:14px 22px; background:var(--surface); border-bottom:1px solid var(--border); display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; }
.search-wrap { position:relative; flex:1; min-width:200px; max-width:360px; }
.search-wrap .sicon { position:absolute; left:13px; top:50%; transform:translateY(-50%); color:var(--text-muted); font-size:.9rem; pointer-events:none; }
.search-input { width:100%; height:40px; border:1.5px solid var(--border); border-radius:9px; padding:0 36px 0 38px; font-size:.83rem; font-family:'Plus Jakarta Sans',sans-serif; background:#fff; color:var(--text-main); transition:border-color .18s,box-shadow .18s; }
.search-input:focus { border-color:var(--primary); box-shadow:0 0 0 3px rgba(26,46,74,.1); outline:none; }
.search-clear { position:absolute; right:10px; top:50%; transform:translateY(-50%); background:none; border:none; color:var(--text-muted); cursor:pointer; font-size:.85rem; padding:2px; display:none; transition:color .15s; }
.search-clear:hover { color:var(--danger); }
.perpage-wrap { display:flex; align-items:center; gap:8px; }
.perpage-wrap label { font-size:.78rem; font-weight:600; color:var(--text-muted); white-space:nowrap; }
.perpage-select { height:40px; border:1.5px solid var(--border); border-radius:9px; padding:0 30px 0 12px; font-size:.83rem; font-family:'Plus Jakarta Sans',sans-serif; background:#fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%237a84a0' stroke-width='1.5' fill='none' stroke-linecap='round'/%3E%3C/svg%3E") no-repeat right 10px center; color:var(--text-main); cursor:pointer; appearance:none; transition:border-color .18s; }
.perpage-select:focus { border-color:var(--primary); outline:none; }

/* ══════════════════════════════════════════
   TABEL LAYAR — satu div wrapper scroll
   thead sticky di dalam div scroll
══════════════════════════════════════════ */
.screen-tbl-wrap {
    /* Div ini yang di-scroll, BUKAN seluruh halaman */
    max-height: 480px;   /* ≈ 10 baris + header */
    overflow-y: auto;
    overflow-x: auto;
    /* border atas+bawah agar jelas batasnya */
    border-top: 1px solid var(--border);
    border-bottom: 1px solid var(--border);
}
/* Scrollbar cantik */
.screen-tbl-wrap::-webkit-scrollbar { width:6px; height:6px; }
.screen-tbl-wrap::-webkit-scrollbar-track { background:var(--surface); }
.screen-tbl-wrap::-webkit-scrollbar-thumb { background:#c5cad8; border-radius:4px; }
.screen-tbl-wrap::-webkit-scrollbar-thumb:hover { background:var(--primary); }

/* ── Tabel di dalam div scroll ── */
.screen-tbl-wrap table {
    width:100%;
    min-width:620px;
    border-collapse:collapse;
}
/* KUNCI: thead sticky di dalam div scroll */
.screen-tbl-wrap table thead th {
    position: sticky;
    top: 0;
    z-index: 3;
    background: var(--surface);
    padding:11px 14px;
    font-size:.71rem; font-weight:700; letter-spacing:.9px; text-transform:uppercase;
    color:var(--text-muted);
    border-bottom:2px solid var(--border);
    white-space:nowrap;
}
.screen-tbl-wrap table thead th.tc { text-align:center; }
.screen-tbl-wrap table thead th.tr { text-align:right; }
.screen-tbl-wrap table tbody tr { border-bottom:1px solid var(--border); transition:background .12s; }
.screen-tbl-wrap table tbody tr:hover { background:#f7f8fd; }
.screen-tbl-wrap table tbody td { padding:11px 14px; font-size:.84rem; color:var(--text-main); vertical-align:middle; }
.screen-tbl-wrap table tbody td.tc { text-align:center; }
.screen-tbl-wrap table tbody td.tr { text-align:right; }

/* Baris total di dalam tbody (tapi styling seperti tfoot) */
.row-total td { background:var(--surface); font-weight:700; color:var(--primary); border-top:2px solid var(--border) !important; font-size:.85rem; position:sticky; bottom:0; z-index:2; }

mark { background:#fef9c3; color:inherit; border-radius:3px; padding:0 2px; }
.t-num    { font-size:.76rem; font-weight:600; color:var(--text-muted); text-align:center; width:50px; }
.t-nama   { font-weight:600; }
.t-muted  { font-size:.8rem; color:var(--text-muted); }
.t-nominal { font-weight:800; color:#166534; }

/* ── Mobile: sembunyikan kolom Tahun Ajaran & Tanggal Bayar ── */
@media (max-width:768px) {
    .col-ta, .col-tgl { display:none !important; }
    .tbl-toolbar { flex-direction:column; align-items:stretch; }
    .search-wrap { max-width:100%; }
    .screen-tbl-wrap { max-height:360px; }
    .dc-header { flex-direction:column; }
    .fc-body { padding:14px; }
}

/* ══════════════════════════════════════════
   NO RESULT
══════════════════════════════════════════ */
.no-result-box { text-align:center; padding:40px 20px; color:var(--text-muted); }
.no-result-box i { font-size:2.4rem; display:block; margin-bottom:8px; opacity:.3; }
.no-result-box p { font-size:.84rem; margin:0; }

/* ══════════════════════════════════════════
   PAGINATION
══════════════════════════════════════════ */
.pagination-wrap { padding:13px 22px; border-top:1px solid var(--border); display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; background:var(--surface); }
.pag-info { font-size:.78rem; color:var(--text-muted); }
.pag-info strong { color:var(--primary); }
.pag-controls { display:flex; gap:4px; flex-wrap:wrap; }
.pag-btn { min-width:34px; height:34px; display:inline-flex; align-items:center; justify-content:center; border:1.5px solid var(--border); border-radius:8px; background:#fff; color:var(--text-muted); font-size:.8rem; font-weight:600; cursor:pointer; padding:0 8px; transition:all .15s; font-family:'Plus Jakarta Sans',sans-serif; }
.pag-btn:hover:not([disabled]) { border-color:var(--primary); color:var(--primary); background:#f0f4ff; }
.pag-btn.active { background:linear-gradient(135deg,var(--primary),var(--primary-light)); color:#fff; border-color:transparent; box-shadow:0 3px 10px rgba(26,46,74,.2); }
.pag-btn[disabled] { opacity:.38; cursor:not-allowed; }
.pag-ellipsis { min-width:34px; height:34px; display:inline-flex; align-items:center; justify-content:center; color:var(--text-muted); font-size:.8rem; }

/* ══ TOTAL BOX ══ */
.total-box { background:linear-gradient(135deg,var(--primary),var(--primary-light)); border-radius:14px; padding:18px 22px; margin:16px 0; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px; color:#fff; }
.tb-lbl { font-size:.78rem; text-transform:uppercase; letter-spacing:.8px; color:rgba(255,255,255,.7); margin-bottom:3px; }
.tb-val { font-size:1.5rem; font-weight:800; }
.tb-sub { font-size:.78rem; color:rgba(255,255,255,.6); }

/* ══ BUTTONS ══ */
.btn-back { display:inline-flex; align-items:center; gap:7px; padding:9px 18px; border-radius:9px; border:1.5px solid var(--border); background:var(--surface); color:var(--text-muted); font-size:.82rem; font-weight:600; text-decoration:none; transition:all .2s; }
.btn-back:hover { border-color:var(--primary); color:var(--primary); background:#fff; }
.btn-print { display:inline-flex; align-items:center; gap:7px; padding:9px 20px; border-radius:9px; background:linear-gradient(135deg,#166534,#15803d); color:#fff; font-size:.82rem; font-weight:700; border:none; cursor:pointer; transition:all .2s; box-shadow:0 4px 12px rgba(21,128,61,.25); font-family:'Plus Jakarta Sans',sans-serif; }
.btn-print:hover { transform:translateY(-1px); box-shadow:0 8px 20px rgba(21,128,61,.35); }
.empty-state { text-align:center; padding:55px 20px; color:var(--text-muted); }
.empty-state i { font-size:2.8rem; display:block; margin-bottom:10px; opacity:.3; }
.empty-state p { font-size:.85rem; margin:0; }
</style>
</head>
<body>

<header id="header">
    <div class="hd-left">
        <i class="bi bi-list hd-toggle" id="toggleSidebar"></i>
    </div>
    <div class="hd-right">
        <a class="hd-notif-btn" href="pages-error-404.php" title="Notifikasi"><i class="bi bi-bell"></i></a>
        <div class="dropdown">
            <a class="hd-profile" href="#" data-bs-toggle="dropdown" aria-expanded="false">
                <img src="<?= $foto_profil ?>" alt="<?= htmlspecialchars($nama_user) ?>">
                <div><div class="hd-pname"><?= htmlspecialchars($nama_user) ?></div><div class="hd-prole"><?= htmlspecialchars($jabatan_user) ?></div></div>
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
<div class="sb-overlay" id="sidebarOverlay"></div>

<aside id="sidebar">
    <a href="dashboard.php" class="sb-logo">
        <img src="../assets/img/logo-ma.png" alt="Logo MA Ma'arif">
        <div class="sb-logo-text"><span>SPP <em>MA Ma'arif</em></span><small>Sistem Pembayaran SPP</small></div>
    </a>
    <ul class="sb-nav">
        <li class="sb-label">Menu Utama</li>
        <li><a href="dashboard.php" class="sb-link <?= $current_page=='dashboard.php'?'active':'' ?>"><i class="bi bi-grid-1x2"></i> Dashboard</a></li>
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
                <i class="bi bi-file-earmark-bar-graph"></i> Laporan <i class="bi bi-chevron-down chev"></i>
            </a>
            <ul class="sb-sub collapse <?= $isLaporan?'show':'' ?>" id="sub-laporan">
                <li><a href="rekapitulasi.php" class="sb-sub-item <?= in_array($current_page,['rekapitulasi.php','rekap_detail.php'])?'active':'' ?>">Rekap SPP</a></li>
            </ul>
        </li>
    </ul>
</aside>

<main id="main">

    <!-- KOP SURAT (print only) -->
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
            PERIODE: <?= strtoupper($fl) ?>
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
        <div class="fc-header"><i class="bi bi-funnel-fill" style="color:var(--accent);font-size:1rem;"></i><h6>Filter Periode</h6></div>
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
                    <div class="col-12 col-md-6" id="group_bulanan" style="<?= $filter_tipe!='semua'?'display:none;':'' ?>">
                        <div class="row g-2">
                            <div class="col-6">
                                <div class="f-label"><i class="bi bi-calendar-range"></i> Tahun Ajaran</div>
                                <select name="id_tahun" class="form-select">
                                    <?php foreach ($list_ta as $ta): ?>
                                    <option value="<?= $ta['id_tahun'] ?>" <?= $id_tahun_filter==$ta['id_tahun']?'selected':'' ?>><?= htmlspecialchars($ta['tahun_ajaran']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-6">
                                <div class="f-label"><i class="bi bi-calendar-month"></i> Bulan</div>
                                <select name="bulan" class="form-select">
                                    <option value="">Semua Bulan</option>
                                    <?php foreach ($nama_bulan as $k => $v): ?>
                                    <option value="<?= ltrim($k,'0') ?>" <?= $bulan_filter==ltrim($k,'0')?'selected':'' ?>><?= $v ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-md-6" id="group_tanggal" style="<?= $filter_tipe=='semua'?'display:none;':'' ?>">
                        <div class="f-label" id="label_tgl"><i class="bi bi-calendar-event"></i> Pilih Tanggal</div>
                        <input type="date" name="tgl_spesifik" class="form-control" value="<?= $tgl_spesifik ?>">
                    </div>
                    <div class="col-12 col-md-3">
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn-filter-go flex-fill"><i class="bi bi-search"></i> Tampilkan</button>
                            <a href="?kelas=<?= htmlspecialchars($kelas) ?>" class="btn-reset-sm" title="Reset"><i class="bi bi-arrow-clockwise"></i></a>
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
                <h5 class="dc-title"><i class="bi bi-table" style="color:var(--info);"></i> Daftar Transaksi Berhasil</h5>
                <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:10px;">
                    <span class="badge-kelas"><i class="bi bi-bookmark-fill"></i> Kelas <?= htmlspecialchars($kelas) ?></span>
                    <span class="badge-period"><i class="bi bi-funnel-fill"></i> <?= $fl ?></span>
                    <span class="badge-count"><i class="bi bi-receipt"></i> <span id="countLabel"><?= $jmlTrx ?></span> Transaksi</span>
                </div>
            </div>
        </div>

        <?php if ($jmlTrx == 0): ?>
        <div class="empty-state">
            <i class="bi bi-inbox"></i>
            <p>Tidak ada data transaksi untuk kelas <?= htmlspecialchars($kelas) ?> pada periode <?= $fl ?>.</p>
        </div>
        <?php else: ?>

        <!-- ══ TOOLBAR ══ -->
        <div class="tbl-toolbar d-print-none">
            <div class="search-wrap">
                <i class="bi bi-search sicon"></i>
                <input type="text" id="searchInput" class="search-input" placeholder="Cari nama, NISN, bulan…" autocomplete="off">
                <button class="search-clear" id="searchClear" title="Hapus"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="perpage-wrap">
                <label for="perPageSel">Tampilkan:</label>
                <select id="perPageSel" class="perpage-select">
                    <option value="10">10</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                    <option value="0">Semua</option>
                </select>
            </div>
        </div>

        <!-- ══ TABEL LAYAR — satu div wrapper scroll, thead sticky di dalamnya ══ -->
        <div class="screen-tbl-wrap d-print-none" id="screenWrap">
            <table id="screenTable">
                <thead>
                    <tr>
                        <th class="tc" style="width:52px;">No</th>
                        <th style="width:110px;">NISN</th>
                        <th>Nama Siswa</th>
                        <th class="tc" style="width:100px;">Bulan</th>
                        <th class="tc col-ta" style="width:115px;">Tahun Ajaran</th>
                        <th class="tc col-tgl" style="width:130px;">Tanggal Bayar</th>
                        <th class="tr" style="width:130px;">Nominal</th>
                    </tr>
                </thead>
                <tbody id="tableBody">
                    <!-- JS render -->
                </tbody>
            </table>
            <!-- No result overlay -->
            <div id="noResultBox" style="display:none;">
                <div class="no-result-box">
                    <i class="bi bi-search"></i>
                    <p>Tidak ada data cocok dengan "<span id="nrKw"></span>".</p>
                </div>
            </div>
        </div>

        <!-- ══ PAGINATION ══ -->
        <div class="pagination-wrap d-print-none" id="pagWrap">
            <div class="pag-info" id="pagInfo"></div>
            <div class="pag-controls" id="pagControls"></div>
        </div>

        <!-- ══ TOTAL BOX + TOMBOL ══ -->
        <div style="padding:16px 22px 22px;" class="d-print-none">
            <div class="total-box">
                <div>
                    <div class="tb-lbl">Total Penerimaan &mdash; Kelas <?= htmlspecialchars($kelas) ?></div>
                    <div class="tb-val">Rp <?= number_format($totNom, 0, ',', '.') ?></div>
                    <div class="tb-sub"><?= $jmlTrx ?> transaksi &bull; <?= $fl ?></div>
                </div>
                <i class="bi bi-cash-stack" style="font-size:2.2rem;opacity:.45;"></i>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <a href="rekapitulasi.php" class="btn-back"><i class="bi bi-arrow-left"></i> Kembali</a>
                <button onclick="cetakLaporan()" class="btn-print"><i class="bi bi-printer-fill"></i> Cetak Laporan</button>
            </div>
        </div>

        <!-- ══ TABEL PRINT — semua baris PHP, total HANYA di akhir ══ -->
        <div class="print-tbl-wrap">
            <table style="width:100%;border-collapse:collapse;font-family:Arial,sans-serif;font-size:9.5pt;">
                <thead>
                    <tr>
                        <th style="width:36px;text-align:center;background:#e2e2e2;border:1px solid #aaa;padding:5px 6px;">No</th>
                        <th style="width:90px;background:#e2e2e2;border:1px solid #aaa;padding:5px 6px;">NISN</th>
                        <th style="background:#e2e2e2;border:1px solid #aaa;padding:5px 6px;">Nama Siswa</th>
                        <th style="width:68px;text-align:center;background:#e2e2e2;border:1px solid #aaa;padding:5px 6px;">Bulan</th>
                        <th style="width:90px;text-align:center;background:#e2e2e2;border:1px solid #aaa;padding:5px 6px;">Thn Ajaran</th>
                        <th style="width:100px;text-align:center;background:#e2e2e2;border:1px solid #aaa;padding:5px 6px;">Tgl Bayar</th>
                        <th style="width:100px;text-align:right;background:#e2e2e2;border:1px solid #aaa;padding:5px 6px;">Nominal</th>
                    </tr>
                </thead>
                <tbody>
                <?php $np=1; foreach ($all_rows as $r): ?>
                    <tr>
                        <td style="text-align:center;border:1px solid #ddd;padding:4px 6px;"><?= str_pad($np++,2,'0',STR_PAD_LEFT) ?></td>
                        <td style="border:1px solid #ddd;padding:4px 6px;color:#555;"><?= htmlspecialchars($r['nisn']) ?></td>
                        <td style="border:1px solid #ddd;padding:4px 6px;font-weight:600;"><?= htmlspecialchars($r['nama']) ?></td>
                        <td style="text-align:center;border:1px solid #ddd;padding:4px 6px;"><?= htmlspecialchars($r['bulan']) ?></td>
                        <td style="text-align:center;border:1px solid #ddd;padding:4px 6px;color:#555;"><?= htmlspecialchars($r['ta']) ?></td>
                        <td style="text-align:center;border:1px solid #ddd;padding:4px 6px;color:#555;"><?= htmlspecialchars($r['tgl']) ?></td>
                        <td style="text-align:right;border:1px solid #ddd;padding:4px 6px;font-weight:700;color:#166534;"><?= htmlspecialchars($r['nom_fmt']) ?></td>
                    </tr>
                <?php endforeach; ?>
                    <!-- Baris total — di tbody biasa supaya tidak repeat tiap halaman print -->
                    <tr style="page-break-inside:avoid;page-break-before:avoid;">
                        <td colspan="6" style="text-align:right;background:#efefef;border:1px solid #aaa;padding:6px 8px;font-weight:700;font-size:10pt;">TOTAL PENERIMAAN</td>
                        <td style="text-align:right;background:#efefef;border:1px solid #aaa;padding:6px 8px;font-weight:800;font-size:10.5pt;color:#166534;">
                            Rp <?= number_format($totNom,0,',','.') ?>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <?php endif; ?>
    </div><!-- /data-card -->
</main>

<footer id="footer">
    &copy; <?= date('Y') ?> &nbsp;&mdash;&nbsp; <strong>MA Ma'arif Cilageni Kadungora</strong>. All Rights Reserved.
</footer>

<script src="../assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/main.js"></script>
<script>
/* ── DATA ── */
const ALL  = <?= json_encode(array_values($all_rows), JSON_UNESCAPED_UNICODE) ?>;
const TOTAL_ALL = <?= (int)$totNom ?>;

/* ── STATE ── */
let page     = 1;
let perPage  = 10;
let keyword  = '';
let filtered = ALL.slice();

/* ── ELEMENTS ── */
const elBody    = document.getElementById('tableBody');
const elPagInfo = document.getElementById('pagInfo');
const elPagCtrl = document.getElementById('pagControls');
const elCount   = document.getElementById('countLabel');
const elNR      = document.getElementById('noResultBox');
const elNRkw    = document.getElementById('nrKw');
const elSearch  = document.getElementById('searchInput');
const elClear   = document.getElementById('searchClear');
const elPP      = document.getElementById('perPageSel');
const elWrap    = document.getElementById('screenWrap');
const elPagWrap = document.getElementById('pagWrap');
const elTable   = document.getElementById('screenTable');

/* ── UTILS ── */
function esc(s){ return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }
function hi(t,kw){
    if(!kw) return esc(t);
    return esc(t).replace(new RegExp('('+kw.replace(/[.*+?^${}()|[\]\\]/g,'\\$&')+')','gi'),'<mark>$1</mark>');
}
function rp(n){ return 'Rp\u00a0'+Number(n).toLocaleString('id-ID'); }

/* ── FILTER ── */
function doFilter(){
    const kw = keyword.toLowerCase().trim();
    filtered = ALL.filter(r =>
        r.nama.toLowerCase().includes(kw) ||
        r.nisn.toLowerCase().includes(kw) ||
        r.bulan.toLowerCase().includes(kw)||
        r.ta.toLowerCase().includes(kw)   ||
        r.tgl.toLowerCase().includes(kw)
    );
    page = 1;
    render();
}

/* ── RENDER ── */
function render(){
    const tot  = filtered.length;
    const pp   = perPage === 0 ? tot : perPage;
    const pages= pp > 0 ? Math.ceil(tot/pp) : 1;
    if(page > pages) page = Math.max(1, pages);

    const s = pp > 0 ? (page-1)*pp : 0;
    const e = pp > 0 ? Math.min(s+pp, tot) : tot;
    const sl= filtered.slice(s, e);

    /* badge */
    if(elCount) elCount.textContent = tot;

    /* no result */
    const ok = tot > 0;
    elNR.style.display   = ok ? 'none' : 'block';
    elTable.style.display= ok ? '' : 'none';
    if(elNRkw) elNRkw.textContent = keyword;
    if(elPagWrap) elPagWrap.style.display = ok ? 'flex':'none';

    /* rows */
    let html = '';
    sl.forEach((r,i)=>{
        const no = s+i+1;
        html += `<tr>
            <td class="t-num">${String(no).padStart(2,'0')}</td>
            <td class="t-muted">${hi(r.nisn,keyword)}</td>
            <td class="t-nama">${hi(r.nama,keyword)}</td>
            <td class="tc">${hi(r.bulan,keyword)}</td>
            <td class="tc t-muted col-ta">${hi(r.ta,keyword)}</td>
            <td class="tc t-muted col-tgl">${hi(r.tgl,keyword)}</td>
            <td class="tr t-nominal">${esc(r.nom_fmt)}</td>
        </tr>`;
    });

    /* baris total sticky di bawah */
    const sum = filtered.reduce((a,r)=>a+r.nominal,0);
    html += `<tr class="row-total">
        <td colspan="4" style="text-align:right;font-size:.82rem;">TOTAL PENERIMAAN</td>
        <td class="col-ta"></td>
        <td class="col-tgl"></td>
        <td class="tr" style="color:#166534;" id="footTotalCell">${rp(sum)}</td>
    </tr>`;

    elBody.innerHTML = html;

    /* info */
    if(elPagInfo){
        if(!ok) elPagInfo.innerHTML='';
        else if(pp===0||tot<=pp) elPagInfo.innerHTML=`Menampilkan <strong>semua ${tot}</strong> transaksi`;
        else elPagInfo.innerHTML=`Menampilkan <strong>${s+1}–${e}</strong> dari <strong>${tot}</strong> transaksi`;
    }
    renderPag(pages);
}

/* ── PAGINATION ── */
function renderPag(pages){
    if(!elPagCtrl) return;
    if(pages<=1){ elPagCtrl.innerHTML=''; return; }
    const cur=page;
    let h=`<button class="pag-btn" onclick="goPage(${cur-1})" ${cur===1?'disabled':''}>
             <i class="bi bi-chevron-left"></i></button>`;
    mkRange(cur,pages).forEach(p=>{
        if(p==='…') h+=`<span class="pag-ellipsis">…</span>`;
        else h+=`<button class="pag-btn ${p===cur?'active':''}" onclick="goPage(${p})">${p}</button>`;
    });
    h+=`<button class="pag-btn" onclick="goPage(${cur+1})" ${cur===pages?'disabled':''}>
          <i class="bi bi-chevron-right"></i></button>`;
    elPagCtrl.innerHTML=h;
}
function mkRange(cur,tot){
    if(tot<=7) return Array.from({length:tot},(_,i)=>i+1);
    const r=[];
    if(cur<=4){for(let i=1;i<=5;i++)r.push(i);r.push('…');r.push(tot);}
    else if(cur>=tot-3){r.push(1);r.push('…');for(let i=tot-4;i<=tot;i++)r.push(i);}
    else{r.push(1);r.push('…');r.push(cur-1);r.push(cur);r.push(cur+1);r.push('…');r.push(tot);}
    return r;
}
function goPage(p){
    const pp=perPage===0?filtered.length:perPage;
    const pages=pp>0?Math.ceil(filtered.length/pp):1;
    if(p<1||p>pages) return;
    page=p; render();
    if(elWrap) elWrap.scrollTop=0;
}

/* ── EVENTS ── */
if(elSearch){
    elSearch.addEventListener('input',()=>{
        keyword=elSearch.value;
        if(elClear) elClear.style.display=keyword?'block':'none';
        doFilter();
    });
}
if(elClear){
    elClear.addEventListener('click',()=>{
        elSearch.value=''; keyword=''; elClear.style.display='none'; doFilter();
    });
}
if(elPP){
    elPP.addEventListener('change',()=>{
        perPage=parseInt(elPP.value); page=1; render();
    });
}

/* ── INIT ── */
if(ALL.length > 0) render();

/* ══ CETAK ══ */
function cetakLaporan() {
    // Kosongkan title agar browser tidak tampilkan nama halaman
    const judulAsli = document.title;
    document.title  = ' ';

    // Tambahkan style @page sementara untuk sembunyikan header/footer browser
    const styleEl = document.createElement('style');
    styleEl.id = 'print-override';
    styleEl.innerHTML = `
        @page {
            size: A4 portrait;
            margin: 1.5cm;
            /* Chrome/Edge: kosongkan header & footer */
            margin-header: 0mm;
            margin-footer: 0mm;
        }
    `;
    document.head.appendChild(styleEl);

    window.print();

    // Kembalikan semua setelah print ditutup
    setTimeout(() => {
        document.title = judulAsli;
        const el = document.getElementById('print-override');
        if (el) el.remove();
    }, 500);
}

/* ══ SIDEBAR ══ */
const toggleBtn=document.getElementById('toggleSidebar');
const overlay  =document.getElementById('sidebarOverlay');
const MOBILE   =()=>window.innerWidth<=768;
(()=>{ if(!MOBILE()&&localStorage.getItem('sb_closed')==='1') document.body.classList.add('sb-closed'); })();
toggleBtn.addEventListener('click',()=>{
    if(MOBILE()) document.body.classList.toggle('sb-open');
    else{ document.body.classList.toggle('sb-closed'); localStorage.setItem('sb_closed',document.body.classList.contains('sb-closed')?'1':'0'); }
});
overlay.addEventListener('click',()=>document.body.classList.remove('sb-open'));
window.addEventListener('resize',()=>{ if(!MOBILE()) document.body.classList.remove('sb-open'); else document.body.classList.remove('sb-closed'); });

/* ══ FILTER INPUT TOGGLE ══ */
function toggleFilterInput(){
    const t=document.getElementById('filter_tipe').value;
    const gB=document.getElementById('group_bulanan');
    const gT=document.getElementById('group_tanggal');
    const lT=document.getElementById('label_tgl');
    if(t==='semua'){ gB.style.display='block'; gT.style.display='none'; }
    else{ gB.style.display='none'; gT.style.display='block'; lT.innerHTML=t==='harian'?'<i class="bi bi-calendar-event"></i> Pilih Tanggal':'<i class="bi bi-calendar-week"></i> Pilih Tanggal Akhir Mingguan'; }
}
</script>
</body>
</html>