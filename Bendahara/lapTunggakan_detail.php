<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'bendahara') {
    header("Location: ../auth/login.php");
    exit;
}

include "../config/koneksi.php";

$current_page   = basename($_SERVER['PHP_SELF']);
$aktifTransaksi = in_array($current_page, ['pembayaran_tunai.php', 'verifikasi.php']);
$aktifLaporan   = in_array($current_page, ['monitoring_pembayaran.php', 'laporan_spp.php', 'lapSpp_detail.php', 'lapTunggakan.php', 'lapTunggakan_detail.php']);

$id_user     = $_SESSION['id_user'] ?? null;
$nama        = $_SESSION['nama_lengkap'] ?? 'Bendahara';
$jabatan     = 'Bendahara';
$foto_profil = "../assets/img/profile-img.jpg";

if ($id_user) {
    $pgw = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM pegawai WHERE id_user='$id_user'"));
    if ($pgw) {
        $nama    = $pgw['nama_lengkap'];
        $jabatan = $pgw['jabatan'];
        if (!empty($pgw['foto'])) $foto_profil = "../assets/img/profile/" . $pgw['foto'];
    }
}

$jumlahNotif        = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS jumlah FROM pembayaran WHERE status='MENUNGGU'"))['jumlah'] ?? 0;
$jumlahLunasHariIni = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS jumlah FROM pembayaran WHERE status='LUNAS' AND DATE(tanggal)=CURDATE()"))['jumlah'] ?? 0;
$totalNotifikasi    = $jumlahNotif + $jumlahLunasHariIni;
$countBayar         = $jumlahNotif;

/* ── TAHUN AJARAN ── */
$qTA = mysqli_query($koneksi, "SELECT id_tahun, tahun_ajaran FROM tahun_ajaran ORDER BY tahun_ajaran DESC");
$tahunAjaranList = [];
while ($row = mysqli_fetch_assoc($qTA)) $tahunAjaranList[] = $row;

/* ── PARAMETER ── */
$kelas_pilih  = $_GET['kelas'] ?? '';
$filter_tahun = $_GET['tahun'] ?? '';
$search       = $_GET['search'] ?? '';

if (empty($kelas_pilih)) {
    header("Location: lapTunggakan.php");
    exit;
}

if (empty($filter_tahun) && !empty($tahunAjaranList)) $filter_tahun = $tahunAjaranList[0]['id_tahun'];

$ta_awal = 0; $ta_akhir = 0; $pakai_filter_tahun = false; $labelTahun = 'Semua Tahun';
if ($filter_tahun && $filter_tahun !== 'all') {
    foreach ($tahunAjaranList as $taItem) {
        if ($taItem['id_tahun'] == $filter_tahun) {
            $pecah = explode('/', $taItem['tahun_ajaran']);
            if (count($pecah) == 2) {
                $ta_awal  = $pecah[0];
                $ta_akhir = $pecah[1];
                $pakai_filter_tahun = true;
                $labelTahun = $taItem['tahun_ajaran'];
            }
            break;
        }
    }
}

/* ── QUERY DATA ── */
$whereClause = "kelas = '$kelas_pilih'";
if ($search) $whereClause .= " AND nama_lengkap LIKE '%" . mysqli_real_escape_string($koneksi, $search) . "%'";

$qSiswa = mysqli_query($koneksi, "SELECT id_siswa, nama_lengkap, kelas FROM siswa WHERE $whereClause ORDER BY nama_lengkap ASC");

$sqlBayar = "SELECT id_siswa, bulan FROM pembayaran WHERE status='LUNAS'";
if ($pakai_filter_tahun)
    $sqlBayar .= " AND ((MONTH(tanggal)>=7 AND YEAR(tanggal)=$ta_awal) OR (MONTH(tanggal)<=6 AND YEAR(tanggal)=$ta_akhir))";
$qBayar = mysqli_query($koneksi, $sqlBayar);

$map_pembayaran = [];
while ($row = mysqli_fetch_assoc($qBayar)) {
    $map_pembayaran[$row['id_siswa']][] = $row['bulan'];
}

$urutan_bulan = ['Juli','Agustus','September','Oktober','November','Desember',
                 'Januari','Februari','Maret','April','Mei','Juni'];

$rows_nunggak = [];
while ($siswa = mysqli_fetch_assoc($qSiswa)) {
    $id = $siswa['id_siswa'];
    $bulan_bayar   = $map_pembayaran[$id] ?? [];
    $bulan_nunggak = array_values(array_diff($urutan_bulan, $bulan_bayar));
    if (count($bulan_nunggak) > 0) {
        $rows_nunggak[] = [
            'nama'          => $siswa['nama_lengkap'],
            'bulan_nunggak' => $bulan_nunggak,
            'total'         => count($bulan_nunggak),
        ];
    }
}
$grand_total_siswa = count($rows_nunggak);
$grand_total_bulan = array_sum(array_column($rows_nunggak, 'total'));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Tunggakan Kelas <?= htmlspecialchars($kelas_pilih) ?> | Bendahara</title>
    <link href="../assets/img/apple-touch-icon.png" rel="icon">
    <link href="../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <style>
    :root {
        --primary:       #1a2e4a;
        --primary-light: #243d61;
        --accent:        #c9a84c;
        --surface:       #f4f6fb;
        --card-bg:       #ffffff;
        --border:        #e5e8f0;
        --text-main:     #1a2033;
        --text-muted:    #7a84a0;
        --success:       #2dbd6e;
        --danger:        #e74c6b;
        --info:          #3b9ede;
        --warning:       #f59e0b;
        --sidebar-w:     258px;
        --header-h:      62px;
    }
    *, *::before, *::after { box-sizing:border-box; margin:0; padding:0; }
    html, body { overflow-x:hidden; max-width:100%; }
    body { font-family:'Plus Jakarta Sans',sans-serif; background:var(--surface); color:var(--text-main); }

    /* ══════ HEADER ══════ */
    #header {
        background:var(--primary) !important;
        border-bottom:1px solid rgba(201,168,76,.2);
        box-shadow:0 2px 18px rgba(10,20,40,.4);
        height:var(--header-h); padding:0 14px;
        position:fixed; top:0; left:0; right:0; z-index:1000;
        display:flex; align-items:center; justify-content:space-between;
        width:100%; overflow:visible;
    }
    .hd-left { display:flex; align-items:center; gap:10px; flex-shrink:0; }
    .hd-toggle { color:rgba(255,255,255,.65); font-size:1.35rem; cursor:pointer; transition:color .2s; padding:6px; border-radius:6px; }
    .hd-toggle:hover { color:var(--accent); }
    .hd-right { display:flex; align-items:center; gap:10px; flex-shrink:0; position:relative; z-index:1010; }

    .hd-notif-btn {
        position:relative; display:flex; align-items:center; justify-content:center;
        color:rgba(255,255,255,.8); font-size:1.25rem; cursor:pointer; transition:color .2s;
        padding:8px; border-radius:8px; min-width:44px; min-height:44px;
    }
    .hd-notif-btn:hover { color:var(--accent); }
    .hd-notif-count {
        position:absolute; top:2px; right:2px;
        min-width:18px; height:18px; border-radius:9px;
        background:var(--accent); color:#1a2e4a;
        font-size:.64rem; font-weight:800;
        display:flex; align-items:center; justify-content:center;
        padding:0 4px; border:2px solid var(--primary); pointer-events:none;
    }
    .hd-notif-count.warning { background:var(--accent); }
    .hd-notif-count.danger  { background:var(--accent); }

    .notif-dropdown {
        min-width:290px; max-width:calc(100vw - 20px);
        border:1px solid var(--border); border-radius:13px;
        box-shadow:0 10px 36px rgba(26,46,74,.16);
        padding:0; margin-top:6px !important; overflow:hidden;
        right:0 !important; left:auto !important;
    }
    .notif-dd-head { padding:12px 16px; border-bottom:1px solid var(--border); font-size:.82rem; font-weight:700; color:var(--primary); background:var(--surface); display:flex; align-items:center; justify-content:space-between; }
    .notif-dd-head a { font-size:.75rem; color:var(--info); text-decoration:none; font-weight:600; }
    .notif-item { display:flex; align-items:flex-start; gap:11px; padding:11px 16px; border-bottom:1px solid var(--border); transition:background .15s; }
    .notif-item:hover { background:var(--surface); }
    .notif-item-icon { width:34px; height:34px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:.95rem; flex-shrink:0; }
    .notif-item-icon.warn { background:#fef9ec; color:var(--accent); }
    .notif-item-icon.ok   { background:#edfaf4; color:var(--success); }
    .notif-item-text h5 { font-size:.82rem; font-weight:700; color:var(--text-main); margin-bottom:2px; }
    .notif-item-text p  { font-size:.75rem; color:var(--text-muted); margin:0; }
    .notif-dd-footer { padding:10px 16px; border-top:1px solid var(--border); text-align:center; background:var(--surface); }
    .notif-dd-footer a { font-size:.79rem; color:var(--info); text-decoration:none; font-weight:600; }
    .notif-empty { padding:20px 16px; text-align:center; font-size:.82rem; color:var(--text-muted); }

    .hd-profile { display:flex; align-items:center; gap:8px; cursor:pointer; text-decoration:none; transition:opacity .2s; padding:5px; border-radius:8px; min-height:44px; }
    .hd-profile:hover { opacity:.8; }
    .hd-profile img { width:34px; height:34px; border-radius:8px; object-fit:cover; border:1.5px solid var(--accent); flex-shrink:0; }
    .hd-pinfo { display:flex; flex-direction:column; min-width:0; }
    .hd-pname { font-size:.81rem; font-weight:600; color:#fff; line-height:1.3; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; max-width:130px; }
    .hd-prole { font-size:.7rem; color:rgba(255,255,255,.55); }
    .hd-profile .bi-chevron-down { color:rgba(255,255,255,.5); font-size:.72rem; }

    .dd-profile-menu {
        min-width:210px; max-width:calc(100vw - 20px);
        border:1px solid var(--border); border-radius:13px;
        box-shadow:0 10px 36px rgba(26,46,74,.16);
        padding:8px; margin-top:6px !important;
        right:0 !important; left:auto !important;
    }
    .dd-profile-menu .dd-head { padding:10px 11px 13px; border-bottom:1px solid var(--border); margin-bottom:5px; }
    .dd-profile-menu .dd-head h6 { font-size:.87rem; font-weight:700; color:var(--primary); margin-bottom:2px; }
    .dd-profile-menu .dd-head span { font-size:.74rem; color:var(--text-muted); }
    .dd-profile-menu .dropdown-item { border-radius:8px; padding:9px 11px; font-size:.82rem; font-weight:500; color:var(--text-main); display:flex; align-items:center; gap:9px; transition:all .15s; }
    .dd-profile-menu .dropdown-item:hover { background:var(--surface); }
    .dd-profile-menu .dropdown-item.dd-danger { color:var(--danger); }
    .dd-profile-menu .dropdown-item.dd-danger:hover { background:#fff0f3; }

    /* ══════ SIDEBAR ══════ */
    #sidebar {
        width:var(--sidebar-w); position:fixed; top:var(--header-h); left:0; bottom:0;
        background:var(--card-bg); border-right:1px solid var(--border);
        overflow-y:auto; padding:18px 11px; transition:transform .3s ease; z-index:900;
    }
    #sidebar::-webkit-scrollbar { width:3px; }
    #sidebar::-webkit-scrollbar-thumb { background:var(--border); border-radius:4px; }
    .sb-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,.45); z-index:850; backdrop-filter:blur(2px); }
    .sb-logo { display:flex; flex-direction:column; align-items:center; text-align:center; text-decoration:none; padding:20px 11px 16px; margin-bottom:6px; }
    .sb-logo img { width:72px; height:auto; margin-bottom:10px; }
    .sb-logo-text span { display:block; font-family:'Playfair Display',serif; font-size:.95rem; font-weight:700; color:var(--primary); line-height:1.3; }
    .sb-logo-text em { color:var(--accent); font-style:normal; }
    .sb-logo-text small { font-size:.67rem; color:var(--text-muted); font-weight:500; display:block; margin-top:2px; }
    .sb-label { font-size:.67rem; font-weight:700; letter-spacing:1.3px; text-transform:uppercase; color:var(--text-muted); padding:13px 10px 5px; }
    .sb-nav { list-style:none; }
    .sb-link { display:flex; align-items:center; gap:9px; padding:10px 11px; border-radius:10px; font-size:.83rem; font-weight:500; color:var(--text-muted); text-decoration:none; transition:all .2s; margin-bottom:2px; cursor:pointer; }
    .sb-link i { font-size:1.05rem; min-width:19px; }
    .sb-link:hover { background:var(--surface); color:var(--primary); }
    .sb-link.active, .sb-link.open { background:linear-gradient(135deg,var(--primary),var(--primary-light)); color:#fff !important; box-shadow:0 4px 14px rgba(26,46,74,.22); }
    .sb-link .chev { margin-left:auto; font-size:.72rem; transition:transform .2s; }
    .sb-link[aria-expanded="true"] .chev { transform:rotate(180deg); }
    .sb-sub { list-style:none; padding:3px 0 3px 31px; }
    .sb-sub-item { display:flex; align-items:center; gap:7px; padding:8px 11px; border-radius:8px; font-size:.79rem; font-weight:500; color:var(--text-muted); text-decoration:none; transition:all .15s; margin-bottom:1px; white-space:nowrap; }
    .sb-sub-item::before { content:''; width:5px; height:5px; border-radius:50%; background:var(--border); flex-shrink:0; transition:background .15s; }
    .sb-sub-item:hover { color:var(--primary); background:var(--surface); }
    .sb-sub-item:hover::before { background:var(--primary); }
    .sb-sub-item.active { color:var(--accent); font-weight:700; }
    .sb-sub-item.active::before { background:var(--accent); }
    .sb-badge { margin-left:auto; background:var(--accent); color:#1a2e4a; font-size:.65rem; font-weight:800; padding:1px 6px; border-radius:10px; flex-shrink:0; }

    /* ══════ MAIN ══════ */
    #main { margin-left:var(--sidebar-w); padding:calc(var(--header-h) + 20px) 24px 28px; min-height:100vh; overflow-x:hidden; box-sizing:border-box; }
    .pg-header { margin-bottom:24px; }
    .pg-header h1 { font-family:'Playfair Display',serif; font-size:1.7rem; font-weight:700; color:var(--primary); margin-bottom:4px; }
    .breadcrumb { background:none; padding:0; margin:0; }
    .breadcrumb-item, .breadcrumb-item a { font-size:.79rem; color:var(--text-muted); text-decoration:none; }
    .breadcrumb-item a:hover { color:var(--accent); }
    .breadcrumb-item.active { color:var(--accent); font-weight:600; }
    .breadcrumb-item+.breadcrumb-item::before { color:var(--border); }

    .summary-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:14px; margin-bottom:22px; }
    .sum-card { background:var(--card-bg); border:1px solid var(--border); border-radius:14px; padding:18px 20px; display:flex; align-items:center; gap:14px; box-shadow:0 2px 8px rgba(26,46,74,.05); animation:fadeUp .4s ease both; }
    .sum-card:nth-child(2) { animation-delay:.06s; }
    .sum-card:nth-child(3) { animation-delay:.12s; }
    .sum-icon { width:44px; height:44px; border-radius:12px; display:flex; align-items:center; justify-content:center; font-size:1.15rem; flex-shrink:0; }
    .sum-icon.red  { background:#fff0f3; color:var(--danger); }
    .sum-icon.gold { background:#fef9ec; color:var(--accent); }
    .sum-icon.blue { background:#eff6ff; color:var(--info); }
    .sum-num { font-size:1.35rem; font-weight:800; color:var(--primary); line-height:1; }
    .sum-lbl { font-size:.73rem; color:var(--text-muted); margin-top:3px; }

    .filter-card { background:var(--card-bg); border:1px solid var(--border); border-radius:14px; padding:18px 22px; margin-bottom:18px; animation:fadeUp .4s .1s ease both; box-shadow:0 2px 8px rgba(26,46,74,.05); }
    .fc-label { font-size:.74rem; font-weight:700; color:var(--text-muted); margin-bottom:6px; text-transform:uppercase; letter-spacing:.6px; }
    .fc-control { border:1.5px solid var(--border); border-radius:9px; height:40px; font-size:.83rem; color:var(--text-main); padding:0 12px; font-family:'Plus Jakarta Sans',sans-serif; background:#fff; transition:border-color .18s; width:100%; }
    .fc-control:focus { border-color:var(--primary); box-shadow:0 0 0 3px rgba(26,46,74,.1); outline:none; }
    .fc-search-group { display:flex; gap:0; }
    .fc-search-group .fc-control { border-radius:9px 0 0 9px; border-right:none; }
    .fc-search-group .fc-search-btn { height:40px; padding:0 16px; background:var(--primary); border:1.5px solid var(--primary); border-radius:0 9px 9px 0; color:#fff; cursor:pointer; transition:background .18s; font-size:.88rem; }
    .fc-search-group .fc-search-btn:hover { background:var(--primary-light); }
    .fc-btn { display:inline-flex; align-items:center; gap:7px; height:40px; padding:0 18px; border-radius:9px; font-size:.82rem; font-weight:600; text-decoration:none; cursor:pointer; transition:all .2s; white-space:nowrap; border:1.5px solid var(--border); }
    .fc-btn-back  { background:var(--surface); color:var(--text-muted); }
    .fc-btn-back:hover  { border-color:var(--primary); color:var(--primary); background:#fff; }
    .fc-btn-reset { background:var(--surface); color:var(--text-muted); }
    .fc-btn-reset:hover { border-color:var(--primary); color:var(--primary); background:#fff; }
    .fc-btn-print { background:var(--danger); border-color:var(--danger); color:#fff; }
    .fc-btn-print:hover { background:#c73057; border-color:#c73057; box-shadow:0 3px 10px rgba(231,76,107,.3); }

    .table-card { background:var(--card-bg); border:1px solid var(--border); border-radius:16px; box-shadow:0 2px 14px rgba(26,46,74,.06); overflow:hidden; animation:fadeUp .4s .14s ease both; }
    .tc-header { padding:18px 22px 15px; border-bottom:1px solid var(--border); background:var(--surface); display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; }
    .tc-title { font-family:'Playfair Display',serif; font-size:1rem; font-weight:700; color:var(--primary); display:flex; align-items:center; gap:9px; }
    .tc-sub { font-size:.76rem; color:var(--text-muted); }
    table.ltbl { width:100%; border-collapse:collapse; }
    table.ltbl thead tr { background:var(--surface); }
    table.ltbl thead th { padding:11px 16px; font-size:.71rem; font-weight:700; letter-spacing:.8px; text-transform:uppercase; color:var(--text-muted); border-bottom:1.5px solid var(--border); white-space:nowrap; }
    table.ltbl thead th.tc { text-align:center; }
    table.ltbl tbody tr { border-bottom:1px solid var(--border); transition:background .12s; }
    table.ltbl tbody tr:last-child { border-bottom:none; }
    table.ltbl tbody tr:hover { background:#f8f9fd; }
    table.ltbl tbody td { padding:14px 16px; font-size:.84rem; color:var(--text-main); vertical-align:middle; }
    table.ltbl tbody td.tc { text-align:center; }
    table.ltbl tfoot tr { background:var(--primary); border-top:2px solid var(--primary); }
    table.ltbl tfoot td { padding:13px 16px; font-size:.84rem; font-weight:700; color:#fff; }
    table.ltbl tfoot td.tc { text-align:center; }
    .t-num { font-size:.76rem; font-weight:600; color:var(--text-muted); }
    .nama-siswa { font-weight:600; color:var(--text-main); }
    .bulan-badge { display:inline-flex; align-items:center; padding:3px 10px; margin:2px; font-size:.73rem; font-weight:600; border-radius:6px; background:#fff0f3; color:#c0163a; border:1px solid #fca5bc; }
    .total-pill { display:inline-flex; align-items:center; gap:4px; padding:3px 12px; border-radius:20px; font-size:.78rem; font-weight:700; }
    .total-pill.danger  { background:#fff0f3; color:#c0163a; border:1px solid #fca5bc; }
    .total-pill.warning { background:#fef9ec; color:#92600a; border:1px solid #fcd34d; }
    .empty-state { text-align:center; padding:60px 24px; color:var(--text-muted); }
    .empty-state i { font-size:3rem; display:block; margin-bottom:12px; opacity:.25; }
    .empty-state h5 { font-size:.95rem; font-weight:700; color:var(--primary); margin-bottom:5px; }
    .empty-state p { font-size:.82rem; margin:0; }

    #footer { margin-left:var(--sidebar-w); padding:16px 28px; border-top:1px solid var(--border); text-align:center; font-size:.77rem; color:var(--text-muted); background:var(--card-bg); box-sizing:border-box; }
    #footer strong { color:var(--primary); }
    body.sb-closed #sidebar { transform:translateX(-100%); }
    body.sb-closed #main, body.sb-closed #footer { margin-left:0; width:100%; }

    @media(max-width:768px) {
        :root { --header-h:56px; --sidebar-w:240px; }
        #sidebar { transform:translateX(-100%); z-index:950; top:var(--header-h); }
        body.sb-open #sidebar { transform:translateX(0); box-shadow:4px 0 24px rgba(0,0,0,.18); }
        body.sb-open .sb-overlay { display:block; }
        #main { margin-left:0 !important; width:100% !important; padding:calc(var(--header-h) + 14px) 12px 20px !important; }
        #footer { margin-left:0 !important; width:100% !important; font-size:.72rem; padding:12px 14px; }
        #header { padding:0 10px; overflow:visible !important; }
        .hd-pinfo { display:none !important; }
        .hd-profile .bi-chevron-down { display:none !important; }
        .hd-profile { gap:0; padding:5px; }
        .hd-right { gap:4px; }
        .notif-dropdown, .dd-profile-menu { max-width:calc(100vw - 20px); right:0 !important; left:auto !important; }
        .summary-grid { grid-template-columns:repeat(3,1fr); gap:8px; margin-bottom:14px; }
        .sum-card { padding:12px 8px; flex-direction:column; align-items:center; text-align:center; gap:6px; border-radius:12px; }
        .sum-icon { width:36px; height:36px; border-radius:10px; font-size:.9rem; }
        .sum-num { font-size:.9rem !important; }
        .sum-lbl { font-size:.6rem; line-height:1.35; margin-top:1px; }
    }
    @media(max-width:480px) {
        #main { padding:calc(var(--header-h) + 10px) 10px 20px !important; }
    }

    @keyframes fadeUp { from{opacity:0;transform:translateY(14px)} to{opacity:1;transform:translateY(0)} }
    @keyframes pulse  { 0%,100%{transform:scale(1)} 50%{transform:scale(1.15)} }
    .pulse-anim { animation:pulse 1.5s infinite; }

    /* ══════ PRINT ══════ */
    @media print {
        @page { size:A4; margin:10mm 15mm; }
        #header, #sidebar, #footer, .filter-card, .pg-header, .no-print { display:none !important; }
        #main { margin-left:0 !important; padding:0 !important; }
        .table-card { box-shadow:none !important; border:none !important; border-radius:0 !important; }
        .tc-header { background:#fff !important; }
        .summary-grid { display:none !important; }
        .kop-surat { display:flex !important; }
        .print-title { display:block !important; }
        .bulan-badge { background:#fff !important; color:#000 !important; border:1px solid #ccc !important; }
        table.ltbl thead th { background:#f0f0f0 !important; color:#000 !important; }
        table.ltbl tfoot tr { background:#1a2e4a !important; }
        .print-ttd { display:flex !important; }
    }
    .kop-surat { display:none; align-items:center; justify-content:center; border-bottom:3px double #000; padding-bottom:10px; margin-bottom:20px; gap:20px; }
    .kop-surat img { width:70px; height:auto; }
    .kop-text { text-align:center; flex:1; }
    .kop-text h4 { font-size:17px; font-weight:bold; margin:0; }
    .kop-text p { font-size:11px; margin:0; }
    .print-title { display:none; text-align:center; margin:14px 0; }
    .print-title h5 { font-size:14px; font-weight:bold; margin:4px 0; }
    .print-ttd { display:none; justify-content:flex-end; margin-top:40px; }
    .print-ttd-inner { text-align:center; min-width:200px; }
    </style>
</head>
<body>

<header id="header">
    <div class="hd-left">
        <i class="bi bi-list hd-toggle" id="toggleSidebar"></i>
    </div>
    <div class="hd-right">
        <div class="dropdown">
            <div class="hd-notif-btn" data-bs-toggle="dropdown" aria-expanded="false" role="button">
                <i class="bi bi-bell<?= $jumlahNotif > 0 ? '-fill' : '' ?>"></i>
                <?php if ($totalNotifikasi > 0): ?>
                    <span class="hd-notif-count <?= $jumlahNotif > 5 ? 'pulse-anim danger' : ($jumlahNotif > 0 ? 'warning' : '') ?>">
                        <?= $totalNotifikasi ?>
                    </span>
                <?php endif; ?>
            </div>
            <ul class="dropdown-menu dropdown-menu-end notif-dropdown">
                <li>
                    <div class="notif-dd-head">
                        <span><?= $jumlahNotif > 0 ? $jumlahNotif.' permintaan baru' : 'Notifikasi' ?></span>
                        <?php if ($jumlahNotif > 0): ?><a href="verifikasi.php">Lihat Semua</a><?php endif; ?>
                    </div>
                </li>
                <?php
                if ($jumlahNotif > 0) {
                    $qln = mysqli_query($koneksi, "SELECT p.*, s.nama_lengkap FROM pembayaran p JOIN siswa s ON p.id_siswa=s.id_siswa WHERE p.status='MENUNGGU' ORDER BY p.tanggal DESC LIMIT 3");
                    while ($notif = mysqli_fetch_assoc($qln)): ?>
                <li><div class="notif-item">
                    <div class="notif-item-icon warn"><i class="bi bi-clock-fill"></i></div>
                    <div class="notif-item-text">
                        <h5><?= htmlspecialchars($notif['nama_lengkap']) ?></h5>
                        <p>Menunggu verifikasi &mdash; <?= date('d M H:i', strtotime($notif['tanggal'])) ?></p>
                    </div>
                </div></li>
                    <?php endwhile;
                }
                if ($jumlahLunasHariIni > 0) {
                    $qll = mysqli_query($koneksi, "SELECT p.*, s.nama_lengkap FROM pembayaran p JOIN siswa s ON p.id_siswa=s.id_siswa WHERE p.status='LUNAS' AND DATE(p.tanggal)=CURDATE() ORDER BY p.tanggal DESC LIMIT 3");
                    while ($lunas = mysqli_fetch_assoc($qll)): ?>
                <li><div class="notif-item">
                    <div class="notif-item-icon ok"><i class="bi bi-check-circle-fill"></i></div>
                    <div class="notif-item-text">
                        <h5><?= htmlspecialchars($lunas['nama_lengkap']) ?></h5>
                        <p>Lunas Rp <?= number_format($lunas['jumlah_bayar'],0,',','.') ?> &mdash; <?= date('d M H:i', strtotime($lunas['tanggal'])) ?></p>
                    </div>
                </div></li>
                    <?php endwhile;
                }
                if ($jumlahNotif == 0 && $jumlahLunasHariIni == 0): ?>
                <li><div class="notif-empty">
                    <i class="bi bi-bell-slash" style="font-size:1.4rem;display:block;margin-bottom:6px;"></i>
                    Tidak ada notifikasi
                </div></li>
                <?php endif; ?>
                <li><div class="notif-dd-footer"><a href="verifikasi.php">Tampilkan semua permintaan</a></div></li>
            </ul>
        </div>

        <div class="dropdown">
            <a class="hd-profile" href="#" data-bs-toggle="dropdown" aria-expanded="false">
                <img src="<?= $foto_profil ?>" alt="">
                <div class="hd-pinfo">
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

<div class="sb-overlay" id="sbOverlay"></div>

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
        <li><a href="dashboard.php" class="sb-link"><i class="bi bi-grid-1x2"></i> Dashboard</a></li>
        <li>
            <a class="sb-link <?= $aktifTransaksi?'open':'' ?>" data-bs-toggle="collapse" data-bs-target="#sub-trx" aria-expanded="<?= $aktifTransaksi?'true':'false' ?>">
                <i class="bi bi-wallet2"></i> Transaksi <i class="bi bi-chevron-down chev"></i>
            </a>
            <ul class="sb-sub collapse <?= $aktifTransaksi?'show':'' ?>" id="sub-trx">
                <li><a href="pembayaran_tunai.php" class="sb-sub-item <?= $current_page=='pembayaran_tunai.php'?'active':'' ?>">Pembayaran Tunai</a></li>
                <li>
                    <a href="verifikasi.php" class="sb-sub-item <?= $current_page=='verifikasi.php'?'active':'' ?>" style="justify-content:space-between;">
                        <span>Verifikasi Pembayaran</span>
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
                <li><a href="laporan_spp.php"           class="sb-sub-item <?= in_array($current_page,['laporan_spp.php','lapSpp_detail.php'])?'active':'' ?>">Laporan Lunas</a></li>
                <li><a href="lapTunggakan.php"          class="sb-sub-item <?= in_array($current_page,['lapTunggakan.php','lapTunggakan_detail.php'])?'active':'' ?>">Laporan Tunggakan</a></li>
            </ul>
        </li>
    </ul>
</aside>

<main id="main">

    <!-- Kop Surat (hanya print) -->
    <div class="kop-surat">
        <img src="../assets/img/logo-ma.png" alt="Logo">
        <div class="kop-text">
            <h4>MA MA'ARIF CILAGENI KADUNGORA</h4>
            <p>Jalan Raya Rancasalak No. 217, Cilageni, Kadungora, Garut</p>
        </div>
    </div>
    <div class="print-title">
        <h5>LAPORAN TUNGGAKAN SPP</h5>
        <h5>Kelas <?= htmlspecialchars($kelas_pilih) ?> &mdash; Tahun Ajaran <?= htmlspecialchars($labelTahun) ?></h5>
    </div>

    <div class="pg-header no-print">
        <h1>Detail Tunggakan &mdash; Kelas <?= htmlspecialchars($kelas_pilih) ?></h1>
        <nav><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="dashboard.php"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="lapTunggakan.php?tahun=<?= urlencode($filter_tahun) ?>">Laporan Tunggakan</a></li>
            <li class="breadcrumb-item active">Kelas <?= htmlspecialchars($kelas_pilih) ?></li>
        </ol></nav>
    </div>

    <!-- Summary -->
    <div class="summary-grid no-print">
        <div class="sum-card">
            <div class="sum-icon red"><i class="bi bi-person-x-fill"></i></div>
            <div><div class="sum-num"><?= $grand_total_siswa ?></div><div class="sum-lbl">Siswa Menunggak</div></div>
        </div>
        <div class="sum-card">
            <div class="sum-icon gold"><i class="bi bi-calendar-x"></i></div>
            <div><div class="sum-num"><?= $grand_total_bulan ?></div><div class="sum-lbl">Total Bulan Tunggakan</div></div>
        </div>
        <div class="sum-card">
            <div class="sum-icon blue"><i class="bi bi-door-open-fill"></i></div>
            <div><div class="sum-num"><?= htmlspecialchars($kelas_pilih) ?></div><div class="sum-lbl">Kelas</div></div>
        </div>
    </div>

    <!-- Filter & Aksi -->
    <div class="filter-card no-print">
        <form method="get" class="row g-3 align-items-end">
            <input type="hidden" name="kelas" value="<?= htmlspecialchars($kelas_pilih) ?>">
            <input type="hidden" name="tahun" value="<?= htmlspecialchars($filter_tahun) ?>">
            <div class="col-12 col-md-5">
                <div class="fc-label">Cari Nama Siswa</div>
                <div class="fc-search-group">
                    <input type="text" name="search" class="fc-control" placeholder="Ketik nama siswa..." value="<?= htmlspecialchars($search) ?>">
                    <button type="submit" class="fc-search-btn"><i class="bi bi-search"></i></button>
                </div>
            </div>
            <div class="col-12 col-md-7 d-flex align-items-end gap-2 flex-wrap">
                <a href="lapTunggakan.php?tahun=<?= urlencode($filter_tahun) ?>" class="fc-btn fc-btn-back"><i class="bi bi-arrow-left"></i> Kembali</a>
                <a href="lapTunggakan_detail.php?kelas=<?= urlencode($kelas_pilih) ?>&tahun=<?= urlencode($filter_tahun) ?>" class="fc-btn fc-btn-reset"><i class="bi bi-arrow-clockwise"></i> Reset</a>
                <button type="button" onclick="window.print()" class="fc-btn fc-btn-print"><i class="bi bi-printer"></i> Cetak</button>
                <span style="font-size:.8rem;color:var(--text-muted);align-self:center;">
                    TA: <strong style="color:var(--primary);"><?= htmlspecialchars($labelTahun) ?></strong>
                </span>
            </div>
        </form>
    </div>

    <!-- Table -->
    <div class="table-card">
        <div class="tc-header">
            <div class="tc-title"><i class="bi bi-exclamation-triangle-fill" style="color:var(--danger);"></i> Data Tunggakan Siswa Kelas <?= htmlspecialchars($kelas_pilih) ?></div>
            <span class="tc-sub"><?= $grand_total_siswa ?> siswa &bull; TA <?= htmlspecialchars($labelTahun) ?></span>
        </div>

        <div style="overflow-x:auto;">
            <table class="ltbl">
                <thead>
                    <tr>
                        <th class="tc" style="width:50px;">No</th>
                        <th>Nama Siswa</th>
                        <th>Rincian Bulan Tunggakan</th>
                        <th class="tc" style="width:110px;">Total</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (count($rows_nunggak) > 0): $no = 1; foreach ($rows_nunggak as $row): ?>
                <tr>
                    <td class="tc t-num"><?= $no++ ?></td>
                    <td><span class="nama-siswa"><?= htmlspecialchars($row['nama']) ?></span></td>
                    <td>
                        <div style="display:flex;flex-wrap:wrap;gap:3px;">
                            <?php foreach ($row['bulan_nunggak'] as $bln): ?>
                                <span class="bulan-badge"><?= $bln ?></span>
                            <?php endforeach; ?>
                        </div>
                    </td>
                    <td class="tc">
                        <span class="total-pill <?= $row['total'] > 3 ? 'danger' : 'warning' ?>">
                            <i class="bi bi-calendar-x" style="font-size:.7rem;"></i> <?= $row['total'] ?> Bln
                        </span>
                    </td>
                </tr>
                <?php endforeach; else: ?>
                <tr><td colspan="4">
                    <div class="empty-state">
                        <i class="bi bi-check-circle"></i>
                        <h5>Tidak Ada Tunggakan</h5>
                        <p>Semua siswa di kelas ini telah melunasi pembayaran.</p>
                    </div>
                </td></tr>
                <?php endif; ?>
                </tbody>
                <?php if (count($rows_nunggak) > 0): ?>
                <tfoot>
                    <tr>
                        <td colspan="2" style="font-size:.82rem;color:rgba(255,255,255,.7);">Total Keseluruhan</td>
                        <td></td>
                        <td class="tc"><?= $grand_total_bulan ?> Bulan</td>
                    </tr>
                </tfoot>
                <?php endif; ?>
            </table>
        </div>
    </div>

    <!-- Tanda Tangan (hanya print) -->
    <div class="print-ttd">
        <div class="print-ttd-inner">
            <p>Garut, <?= date('d F Y') ?></p>
            <p>Bendahara Sekolah,</p>
            <br><br><br>
            <p style="font-weight:bold;text-decoration:underline;"><?= htmlspecialchars($nama) ?></p>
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
toggleBtn.addEventListener('click', () => {
    if (window.innerWidth <= 768) {
        document.body.classList.toggle('sb-open');
        document.body.classList.remove('sb-closed');
    } else {
        document.body.classList.toggle('sb-closed');
        document.body.classList.remove('sb-open');
    }
});
overlay.addEventListener('click', () => document.body.classList.remove('sb-open'));
document.querySelectorAll('#sidebar a[href]').forEach(l => l.addEventListener('click', () => {
    if (window.innerWidth <= 768) document.body.classList.remove('sb-open');
}));
window.addEventListener('resize', () => {
    if (window.innerWidth > 768) document.body.classList.remove('sb-open');
    else document.body.classList.remove('sb-closed');
});
</script>
</body>
</html>