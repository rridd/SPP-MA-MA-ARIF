<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'bendahara') {
    header("Location: ../auth/login.php");
    exit;
}

include "../config/koneksi.php";

$current_page   = basename($_SERVER['PHP_SELF']);
$aktifTransaksi = in_array($current_page, ['pembayaran_tunai.php', 'verifikasi.php']);
$aktifLaporan   = in_array($current_page, ['monitoring_pembayaran.php', 'laporan_spp.php', 'lapSpp_detail.php', 'lapTunggakan.php']);

$id_user_login = $_SESSION['id_user'] ?? null;
$nama_user     = "Bendahara";
$jabatan_user  = "Bendahara";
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

$jumlahNotif        = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS jumlah FROM pembayaran WHERE status='MENUNGGU'"))['jumlah'] ?? 0;
$jumlahLunasHariIni = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS jumlah FROM pembayaran WHERE status='LUNAS' AND DATE(tanggal)=CURDATE()"))['jumlah'] ?? 0;
$totalNotifikasi    = $jumlahNotif + $jumlahLunasHariIni;
$countBayar         = $jumlahNotif;

$qTA = mysqli_query($koneksi, "SELECT id_tahun, tahun_ajaran FROM tahun_ajaran ORDER BY tahun_ajaran DESC");
$tahunAjaranList = [];
while ($row = mysqli_fetch_assoc($qTA)) $tahunAjaranList[] = $row;

$filter_tahun = $_GET['tahun'] ?? '';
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

$sqlBayar = "SELECT id_siswa, bulan, jumlah_bayar FROM pembayaran WHERE status='LUNAS'";
if ($pakai_filter_tahun)
    $sqlBayar .= " AND ((MONTH(tanggal)>=7 AND YEAR(tanggal)=$ta_awal) OR (MONTH(tanggal)<=6 AND YEAR(tanggal)=$ta_akhir))";
$qBayarMap = mysqli_query($koneksi, $sqlBayar);
$map_pembayaran = [];
while ($row = mysqli_fetch_assoc($qBayarMap)) {
    $map_pembayaran[$row['id_siswa']]['bulan'][] = $row['bulan'];
    $map_pembayaran[$row['id_siswa']]['total'] = ($map_pembayaran[$row['id_siswa']]['total'] ?? 0) + $row['jumlah_bayar'];
}

$qKelas    = mysqli_query($koneksi, "SELECT DISTINCT kelas FROM siswa ORDER BY kelas ASC");
$data_kelas = [];
$grand_lunas   = 0;
$grand_nominal = 0;
while ($k = mysqli_fetch_assoc($qKelas)) {
    $kelas = $k['kelas'];
    $qSK   = mysqli_query($koneksi, "SELECT id_siswa FROM siswa WHERE kelas='$kelas'");
    $total_siswa   = mysqli_num_rows($qSK);
    $total_lunas   = 0;
    $total_nominal = 0;
    mysqli_data_seek($qSK, 0);
    while ($siswa = mysqli_fetch_assoc($qSK)) {
        $id = $siswa['id_siswa'];
        if (isset($map_pembayaran[$id]) && count($map_pembayaran[$id]['bulan']) > 0) {
            $total_lunas++;
            $total_nominal += $map_pembayaran[$id]['total'];
        }
    }
    if ($total_lunas > 0) {
        $data_kelas[] = ['kelas'=>$kelas,'total_siswa'=>$total_siswa,'jumlah_lunas'=>$total_lunas,'total_nominal'=>$total_nominal];
        $grand_lunas   += $total_lunas;
        $grand_nominal += $total_nominal;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Lunas | Bendahara</title>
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
    .sum-icon.green { background:#edfaf4; color:var(--success); }
    .sum-icon.gold  { background:#fef9ec; color:var(--accent); }
    .sum-icon.blue  { background:#eff6ff; color:var(--info); }
    .sum-num { font-size:1.35rem; font-weight:800; color:var(--primary); line-height:1; }
    .sum-lbl { font-size:.73rem; color:var(--text-muted); margin-top:3px; }

    .filter-card { background:var(--card-bg); border:1px solid var(--border); border-radius:14px; padding:18px 22px; margin-bottom:18px; animation:fadeUp .4s .1s ease both; box-shadow:0 2px 8px rgba(26,46,74,.05); }
    .filter-card .fc-label { font-size:.74rem; font-weight:700; color:var(--text-muted); margin-bottom:6px; text-transform:uppercase; letter-spacing:.6px; }
    .fc-control { border:1.5px solid var(--border); border-radius:9px; height:40px; font-size:.83rem; color:var(--text-main); padding:0 12px; font-family:'Plus Jakarta Sans',sans-serif; background:#fff; transition:border-color .18s; width:100%; }
    .fc-control:focus { border-color:var(--primary); box-shadow:0 0 0 3px rgba(26,46,74,.1); outline:none; }
    .fc-reset { display:inline-flex; align-items:center; gap:7px; height:40px; padding:0 18px; border-radius:9px; background:var(--surface); border:1.5px solid var(--border); color:var(--text-muted); font-size:.82rem; font-weight:600; text-decoration:none; cursor:pointer; transition:all .2s; white-space:nowrap; }
    .fc-reset:hover { border-color:var(--primary); color:var(--primary); background:#fff; }

    .table-card { background:var(--card-bg); border:1px solid var(--border); border-radius:16px; box-shadow:0 2px 14px rgba(26,46,74,.06); overflow:hidden; animation:fadeUp .4s .14s ease both; }
    .tc-header { padding:18px 22px 15px; border-bottom:1px solid var(--border); background:var(--surface); display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; }
    .tc-title { font-family:'Playfair Display',serif; font-size:1rem; font-weight:700; color:var(--primary); display:flex; align-items:center; gap:9px; }
    .tc-sub { font-size:.76rem; color:var(--text-muted); }
    table.ltbl { width:100%; border-collapse:collapse; }
    table.ltbl thead tr { background:var(--surface); }
    table.ltbl thead th { padding:11px 16px; font-size:.71rem; font-weight:700; letter-spacing:.8px; text-transform:uppercase; color:var(--text-muted); border-bottom:1.5px solid var(--border); white-space:nowrap; }
    table.ltbl thead th.tc { text-align:center; }
    table.ltbl thead th.tr { text-align:right; }
    table.ltbl tbody tr { border-bottom:1px solid var(--border); transition:background .12s; }
    table.ltbl tbody tr:last-child { border-bottom:none; }
    table.ltbl tbody tr:hover { background:#f8f9fd; }
    table.ltbl tbody td { padding:14px 16px; font-size:.84rem; color:var(--text-main); vertical-align:middle; }
    table.ltbl tbody td.tc { text-align:center; }
    table.ltbl tbody td.tr { text-align:right; }
    table.ltbl tfoot tr { background:var(--primary); border-top:2px solid var(--primary); }
    table.ltbl tfoot td { padding:13px 16px; font-size:.84rem; font-weight:700; color:#fff; }
    table.ltbl tfoot td.tc { text-align:center; }
    table.ltbl tfoot td.tr { text-align:right; }
    .t-num { font-size:.76rem; font-weight:600; color:var(--text-muted); }
    .kelas-pill { display:inline-flex; align-items:center; gap:6px; background:#eef2ff; color:#3b52c4; border:1px solid #c7d2fe; border-radius:8px; padding:5px 14px; font-size:.83rem; font-weight:700; }
    .siswa-pill { display:inline-flex; align-items:center; gap:5px; background:#dcfce7; color:#166534; border:1px solid #86efac; border-radius:20px; padding:3px 12px; font-size:.78rem; font-weight:700; }
    .t-nominal { font-weight:800; color:var(--primary); }
    .btn-detail { display:inline-flex; align-items:center; gap:6px; padding:6px 16px; border-radius:8px; background:transparent; border:1.5px solid var(--info); color:var(--info); font-size:.79rem; font-weight:700; text-decoration:none; transition:all .2s; white-space:nowrap; }
    .btn-detail:hover { background:var(--info); color:#fff; box-shadow:0 3px 10px rgba(59,158,222,.3); transform:translateY(-1px); }
    .empty-state { text-align:center; padding:60px 24px; color:var(--text-muted); }
    .empty-state i { font-size:3rem; display:block; margin-bottom:12px; opacity:.25; }
    .empty-state h5 { font-size:.95rem; font-weight:700; color:var(--primary); margin-bottom:5px; }
    .empty-state p { font-size:.82rem; margin:0; }

    .m-card-wrap { display:none; }
    .m-card { background:#fff; border:1px solid var(--border); border-radius:13px; padding:14px; margin:8px 12px; box-shadow:0 2px 6px rgba(26,46,74,.05); }
    .m-card-head { display:flex; align-items:center; justify-content:space-between; margin-bottom:10px; padding-bottom:10px; border-bottom:1px solid var(--border); gap:8px; flex-wrap:wrap; }
    .m-info-row { display:flex; justify-content:space-between; align-items:center; margin-bottom:7px; font-size:.84rem; }
    .m-info-label { color:var(--text-muted); font-weight:500; }
    .m-info-value { font-weight:700; color:var(--primary); }
    .m-card-foot { padding-top:11px; border-top:1px solid var(--border); }

    #footer { margin-left:var(--sidebar-w); padding:16px 28px; border-top:1px solid var(--border); text-align:center; font-size:.77rem; color:var(--text-muted); background:var(--card-bg); box-sizing:border-box; }
    #footer strong { color:var(--primary); }
    body.sb-closed #sidebar { transform:translateX(-100%); }
    body.sb-closed #main, body.sb-closed #footer { margin-left:0; width:100%; }

    @media(max-width:1200px) { .summary-grid { grid-template-columns:repeat(3,1fr); } }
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
        table.ltbl { display:none; }
        .m-card-wrap { display:block; padding-bottom:8px; }
    }
    @media(max-width:480px) {
        #main { padding:calc(var(--header-h) + 10px) 10px 20px !important; }
        .summary-grid { gap:6px; }
        .sum-card { padding:10px 6px; gap:5px; border-radius:10px; }
        .sum-icon { width:30px; height:30px; border-radius:8px; font-size:.8rem; }
        .sum-num { font-size:.82rem !important; }
        .sum-lbl { font-size:.57rem; }
    }

    @keyframes fadeUp { from{opacity:0;transform:translateY(14px)} to{opacity:1;transform:translateY(0)} }
    @keyframes pulse  { 0%,100%{transform:scale(1)} 50%{transform:scale(1.15)} }
    .pulse-anim { animation:pulse 1.5s infinite; }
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
                <li><a href="lapTunggakan.php"          class="sb-sub-item <?= $current_page=='lapTunggakan.php'?'active':'' ?>">Laporan Tunggakan</a></li>
            </ul>
        </li>
    </ul>
</aside>

<main id="main">
    <div class="pg-header">
        <h1>Laporan Lunas</h1>
        <nav><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="dashboard.php"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item">Laporan</li>
            <li class="breadcrumb-item active">Laporan Lunas</li>
        </ol></nav>
    </div>

    <div class="summary-grid">
        <div class="sum-card">
            <div class="sum-icon green"><i class="bi bi-people-fill"></i></div>
            <div>
                <div class="sum-num"><?= number_format($grand_lunas) ?></div>
                <div class="sum-lbl">Siswa Lunas</div>
            </div>
        </div>
        <div class="sum-card">
            <div class="sum-icon gold"><i class="bi bi-cash-stack"></i></div>
            <div>
                <div class="sum-num" style="font-size:1.05rem;">Rp&nbsp;<?= number_format($grand_nominal,0,',','.') ?></div>
                <div class="sum-lbl">Dana Terkumpul</div>
            </div>
        </div>
        <div class="sum-card">
            <div class="sum-icon blue"><i class="bi bi-building"></i></div>
            <div>
                <div class="sum-num"><?= count($data_kelas) ?></div>
                <div class="sum-lbl">Kelas Aktif</div>
            </div>
        </div>
    </div>

    <div class="filter-card">
        <form method="get" class="row g-3 align-items-end">
            <div class="col-12 col-sm-7 col-md-6">
                <div class="fc-label">Tahun Ajaran</div>
                <select name="tahun" class="fc-control" onchange="this.form.submit()">
                    <option value="all">Semua Tahun Ajaran</option>
                    <?php foreach ($tahunAjaranList as $taItem): ?>
                    <option value="<?= $taItem['id_tahun'] ?>" <?= ($filter_tahun==$taItem['id_tahun'])?'selected':'' ?>>
                        <?= htmlspecialchars($taItem['tahun_ajaran']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-sm-5 col-md-6 d-flex align-items-center gap-3 flex-wrap">
                <a href="laporan_spp.php" class="fc-reset"><i class="bi bi-arrow-clockwise"></i> Reset</a>
                <span style="font-size:.78rem;color:var(--text-muted);">
                    TA: <strong style="color:var(--primary);"><?= htmlspecialchars($labelTahun) ?></strong>
                </span>
            </div>
        </form>
    </div>

    <div class="table-card">
        <div class="tc-header">
            <div class="tc-title"><i class="bi bi-award-fill" style="color:var(--success);"></i> Rekap Pembayaran Lunas Per Kelas</div>
            <span class="tc-sub"><?= count($data_kelas) ?> kelas &bull; TA <?= htmlspecialchars($labelTahun) ?></span>
        </div>

        <div style="overflow-x:auto;">
            <table class="ltbl">
                <thead>
                    <tr>
                        <th class="tc" style="width:50px;">No</th>
                        <th>Kelas</th>
                        <th class="tc">Siswa Lunas</th>
                        <th class="tr">Total Nominal</th>
                        <th class="tc" style="width:120px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (count($data_kelas) > 0): $no = 1; foreach ($data_kelas as $dk): ?>
                <tr>
                    <td class="tc t-num"><?= $no++ ?></td>
                    <td><span class="kelas-pill"><i class="bi bi-door-open" style="font-size:.8rem;"></i> <?= htmlspecialchars($dk['kelas']) ?></span></td>
                    <td class="tc"><span class="siswa-pill"><i class="bi bi-person-check-fill" style="font-size:.75rem;"></i> <?= $dk['jumlah_lunas'] ?> Siswa</span></td>
                    <td class="tr t-nominal">Rp <?= number_format($dk['total_nominal'],0,',','.') ?></td>
                    <td class="tc">
                        <a href="lapSpp_detail.php?kelas=<?= urlencode($dk['kelas']) ?>&tahun=<?= urlencode($filter_tahun) ?>" class="btn-detail">
                            <i class="bi bi-eye"></i> Detail
                        </a>
                    </td>
                </tr>
                <?php endforeach; else: ?>
                <tr><td colspan="5">
                    <div class="empty-state">
                        <i class="bi bi-inbox"></i>
                        <h5>Tidak Ada Data</h5>
                        <p>Belum ada data pembayaran lunas untuk tahun ajaran ini.</p>
                    </div>
                </td></tr>
                <?php endif; ?>
                </tbody>
                <?php if (count($data_kelas) > 0): ?>
                <tfoot>
                    <tr>
                        <td colspan="2" style="font-size:.82rem;color:rgba(255,255,255,.7);">Total Keseluruhan</td>
                        <td class="tc"><?= $grand_lunas ?> Siswa</td>
                        <td class="tr">Rp <?= number_format($grand_nominal,0,',','.') ?></td>
                        <td></td>
                    </tr>
                </tfoot>
                <?php endif; ?>
            </table>
        </div>

        <div class="m-card-wrap">
            <?php if (count($data_kelas) > 0): foreach ($data_kelas as $dk): ?>
            <div class="m-card">
                <div class="m-card-head">
                    <span class="kelas-pill"><i class="bi bi-door-open" style="font-size:.78rem;"></i> <?= htmlspecialchars($dk['kelas']) ?></span>
                    <span class="siswa-pill"><i class="bi bi-person-check-fill" style="font-size:.72rem;"></i> <?= $dk['jumlah_lunas'] ?> Siswa</span>
                </div>
                <div class="m-info-row">
                    <span class="m-info-label">Total Nominal</span>
                    <span class="m-info-value" style="color:var(--success);">Rp <?= number_format($dk['total_nominal'],0,',','.') ?></span>
                </div>
                <div class="m-card-foot">
                    <a href="lapSpp_detail.php?kelas=<?= urlencode($dk['kelas']) ?>&tahun=<?= urlencode($filter_tahun) ?>" class="btn-detail" style="width:100%;justify-content:center;">
                        <i class="bi bi-eye"></i> Lihat Detail
                    </a>
                </div>
            </div>
            <?php endforeach;
            if (count($data_kelas) > 0): ?>
            <div style="margin:8px 12px 12px;padding:12px 14px;background:var(--primary);border-radius:10px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:6px;">
                <span style="font-size:.78rem;color:rgba(255,255,255,.75);font-weight:600;">Total Keseluruhan</span>
                <div style="text-align:right;">
                    <div style="font-size:.88rem;color:#fff;font-weight:800;"><?= $grand_lunas ?> Siswa</div>
                    <div style="font-size:.78rem;color:var(--accent);font-weight:700;">Rp <?= number_format($grand_nominal,0,',','.') ?></div>
                </div>
            </div>
            <?php endif;
            else: ?>
            <div class="empty-state" style="margin:16px;">
                <i class="bi bi-inbox"></i>
                <h5>Tidak Ada Data</h5>
                <p>Belum ada data pembayaran lunas.</p>
            </div>
            <?php endif; ?>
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