<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'bendahara') {
    header("Location: ../auth/login.php");
    exit;
}

include "../config/koneksi.php";

/* ================= DATA PEGAWAI ================= */
$id_user = $_SESSION['id_user'] ?? null;
$pegawai = null;

if ($id_user) {
    $pegawai = mysqli_fetch_assoc(mysqli_query(
        $koneksi,
        "SELECT * FROM pegawai WHERE id_user='$id_user'"
    ));
}

$nama        = $pegawai['nama_lengkap'] ?? ($_SESSION['nama_lengkap'] ?? 'Bendahara');
$jabatan     = $pegawai['jabatan'] ?? 'Bendahara';
$foto_profil = !empty($pegawai['foto']) ? "../assets/img/profile/" . $pegawai['foto'] : "../assets/img/profile-img.jpg";

/* ================= STATISTIK ================= */
$totalMasuk     = mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT SUM(jumlah_bayar) total FROM pembayaran WHERE status='LUNAS'"))['total'] ?? 0;
$totalTransaksi = mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT COUNT(*) total FROM pembayaran WHERE status='LUNAS'"))['total'] ?? 0;
$menunggu       = mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT COUNT(*) total FROM pembayaran WHERE status='MENUNGGU'"))['total'] ?? 0;
$ditolak        = mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT COUNT(*) total FROM pembayaran WHERE status='DITOLAK'"))['total'] ?? 0;

/* ================= NOTIFIKASI ================= */
$jumlahNotif        = mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT COUNT(*) AS jumlah FROM pembayaran WHERE status='MENUNGGU'"))['jumlah'] ?? 0;
$jumlahLunasHariIni = mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT COUNT(*) AS jumlah FROM pembayaran WHERE status='LUNAS' AND DATE(tanggal)=CURDATE()"))['jumlah'] ?? 0;
$totalNotifikasi    = $jumlahNotif + $jumlahLunasHariIni;
$countBayar         = $jumlahNotif;

/* ================= TAHUN AJARAN ================= */
$bulanNow = date('n');
$tahunNow = date('Y');
if ($bulanNow >= 7) { $ta_awal = $tahunNow; $ta_akhir = $tahunNow + 1; }
else                { $ta_awal = $tahunNow - 1; $ta_akhir = $tahunNow; }

/* ================= DATA GRAFIK ================= */
$qKelas = mysqli_query($koneksi,"
  SELECT s.kelas, SUM(p.jumlah_bayar) total
  FROM pembayaran p JOIN siswa s ON p.id_siswa=s.id_siswa
  WHERE p.status='LUNAS'
    AND ((MONTH(p.tanggal)>=7 AND YEAR(p.tanggal)=$ta_awal) OR (MONTH(p.tanggal)<=6 AND YEAR(p.tanggal)=$ta_akhir))
  GROUP BY s.kelas ORDER BY s.kelas
");
$kelas=[]; $kelasTotal=[];
while($r=mysqli_fetch_assoc($qKelas)){ $kelas[]="Kelas ".$r['kelas']; $kelasTotal[]=$r['total']; }

$bulanLabel = ['Jul','Agu','Sep','Okt','Nov','Des','Jan','Feb','Mar','Apr','Mei','Jun'];
$bulanTotal = array_fill(0,12,0);
$qBulanan = mysqli_query($koneksi,"
  SELECT MONTH(tanggal) bln, YEAR(tanggal) thn, SUM(jumlah_bayar) total
  FROM pembayaran WHERE status='LUNAS'
    AND ((MONTH(tanggal)>=7 AND YEAR(tanggal)=$ta_awal) OR (MONTH(tanggal)<=6 AND YEAR(tanggal)=$ta_akhir))
  GROUP BY thn, bln
");
while($b=mysqli_fetch_assoc($qBulanan)){
    $index = ($b['bln']>=7) ? $b['bln']-7 : $b['bln']+5;
    $bulanTotal[$index] = $b['total'];
}

$qTahun = mysqli_query($koneksi,"SELECT YEAR(tanggal) tahun, SUM(jumlah_bayar) total FROM pembayaran WHERE status='LUNAS' GROUP BY YEAR(tanggal) ORDER BY tahun");
$tahunLabel=[]; $tahunTotal=[];
while($t=mysqli_fetch_assoc($qTahun)){ $tahunLabel[]=$t['tahun']; $tahunTotal[]=$t['total']; }

$qPersenKelas = mysqli_query($koneksi,"
  SELECT s.kelas, SUM(p.jumlah_bayar) total
  FROM pembayaran p JOIN siswa s ON p.id_siswa=s.id_siswa
  WHERE p.status='LUNAS'
    AND ((MONTH(p.tanggal)>=7 AND YEAR(p.tanggal)=$ta_awal) OR (MONTH(p.tanggal)<=6 AND YEAR(p.tanggal)=$ta_akhir))
  GROUP BY s.kelas ORDER BY s.kelas
");
$persenKelasLabel=[]; $persenKelasTotal=[]; $persenKelasPercent=[]; $totalSemuaKelas=0;
while($pk=mysqli_fetch_assoc($qPersenKelas)){
    $persenKelasLabel[]="Kelas ".$pk['kelas'];
    $persenKelasTotal[]=$pk['total'];
    $totalSemuaKelas+=$pk['total'];
}
foreach($persenKelasTotal as $total){
    $persenKelasPercent[] = $totalSemuaKelas > 0 ? round(($total/$totalSemuaKelas)*100, 1) : 0;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard Bendahara | SPP MA Ma'arif</title>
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
    --warning:       #f59e0b;
    --danger:        #e74c6b;
    --info:          #4361ee;
    --sidebar-w:     258px;
    --header-h:      62px;
  }

  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
  html, body { overflow-x: hidden; max-width: 100%; width: 100%; }
  body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--surface); color: var(--text-main); position: relative; }

  /* ──────────── HEADER ────────────
     FIX: overflow:visible agar dropdown tidak terpotong di mobile */
  #header {
    background: var(--primary) !important;
    border-bottom: 1px solid rgba(201,168,76,.2);
    box-shadow: 0 2px 18px rgba(10,20,40,.4);
    height: var(--header-h);
    padding: 0 14px;
    /* FIX: hapus overflow:hidden, ganti visible */
    overflow: visible;
    position: fixed; top: 0; left: 0; right: 0; z-index: 1000;
    display: flex; align-items: center; justify-content: space-between;
    width: 100%;
  }
  .hd-left { display: flex; align-items: center; gap: 10px; flex-shrink: 0; }
  .hd-toggle { color: rgba(255,255,255,.65); font-size: 1.35rem; cursor: pointer; transition: color .2s; padding: 6px; border-radius: 6px; }
  .hd-toggle:hover { color: var(--accent); }
  .hd-right {
    display: flex; align-items: center; gap: 10px; flex-shrink: 0;
    /* FIX: pastikan z-index lebih tinggi */
    position: relative; z-index: 1010;
  }

  /* Bell — min touch target 44px */
  .hd-notif-btn {
    position: relative;
    display: flex; align-items: center; justify-content: center;
    color: rgba(255,255,255,.8); font-size: 1.25rem;
    cursor: pointer; transition: color .2s;
    padding: 8px; border-radius: 8px;
    min-width: 44px; min-height: 44px;
  }
  .hd-notif-btn:hover { color: var(--accent); }
  .hd-notif-count {
    position: absolute; top: 2px; right: 2px;
    min-width: 18px; height: 18px; border-radius: 9px;
    background: var(--accent); color: #1a2e4a;
    font-size: .64rem; font-weight: 800;
    display: flex; align-items: center; justify-content: center;
    padding: 0 4px; border: 2px solid var(--primary);
    pointer-events: none; /* badge tidak menghalangi klik */
  }
  .hd-notif-count.warning { background: var(--accent); }
  .hd-notif-count.danger  { background: var(--accent); }

  .notif-dropdown {
    min-width: 290px; max-width: calc(100vw - 20px);
    border: 1px solid var(--border); border-radius: 13px;
    box-shadow: 0 10px 36px rgba(26,46,74,.16);
    padding: 0; margin-top: 6px !important; overflow: hidden;
    right: 0 !important; left: auto !important;
  }
  .notif-dd-head { padding: 12px 16px; border-bottom: 1px solid var(--border); font-size: .82rem; font-weight: 700; color: var(--primary); background: var(--surface); display: flex; align-items: center; justify-content: space-between; }
  .notif-dd-head a { font-size: .75rem; color: var(--info); text-decoration: none; font-weight: 600; }
  .notif-item { display: flex; align-items: flex-start; gap: 11px; padding: 11px 16px; border-bottom: 1px solid var(--border); transition: background .15s; }
  .notif-item:hover { background: var(--surface); }
  .notif-item-icon { width: 34px; height: 34px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: .95rem; flex-shrink: 0; }
  .notif-item-icon.warn { background: #fef9ec; color: var(--accent); }
  .notif-item-icon.ok   { background: #edfaf4; color: var(--success); }
  .notif-item-text h5 { font-size: .82rem; font-weight: 700; color: var(--text-main); margin-bottom: 2px; }
  .notif-item-text p  { font-size: .75rem; color: var(--text-muted); margin: 0; }
  .notif-dd-footer { padding: 10px 16px; border-top: 1px solid var(--border); text-align: center; background: var(--surface); }
  .notif-dd-footer a { font-size: .79rem; color: var(--info); text-decoration: none; font-weight: 600; }
  .notif-empty { padding: 20px 16px; text-align: center; font-size: .82rem; color: var(--text-muted); }

  /* Profil — foto persegi, min touch target 44px */
  .hd-profile {
    display: flex; align-items: center; gap: 8px;
    padding: 5px 6px 5px 5px;
    cursor: pointer; text-decoration: none;
    transition: background .2s; border-radius: 9px;
    min-height: 44px;
  }
  .hd-profile:hover { background: rgba(255,255,255,.1); }
  .hd-profile img {
    width: 34px; height: 34px;
    border-radius: 7px; /* persegi */
    object-fit: cover; border: 1.5px solid var(--accent); flex-shrink: 0;
  }
  .hd-pinfo { display: flex; flex-direction: column; min-width: 0; }
  .hd-pname { font-size: .8rem; font-weight: 600; color: #fff; line-height: 1.2; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 130px; }
  .hd-prole { font-size: .68rem; color: rgba(255,255,255,.5); }
  .hd-profile .bi-chevron-down { color: rgba(255,255,255,.4); font-size: .7rem; }

  .dd-profile-menu {
    min-width: 210px; max-width: calc(100vw - 20px);
    border: 1px solid var(--border); border-radius: 13px;
    box-shadow: 0 10px 36px rgba(26,46,74,.16);
    padding: 8px; margin-top: 6px !important;
    right: 0 !important; left: auto !important;
  }
  .dd-profile-menu .dd-head { padding: 10px 11px 13px; border-bottom: 1px solid var(--border); margin-bottom: 5px; }
  .dd-profile-menu .dd-head h6 { font-size: .87rem; font-weight: 700; color: var(--primary); margin-bottom: 2px; }
  .dd-profile-menu .dd-head span { font-size: .74rem; color: var(--text-muted); }
  .dd-profile-menu .dropdown-item { border-radius: 8px; padding: 9px 11px; font-size: .82rem; font-weight: 500; color: var(--text-main); display: flex; align-items: center; gap: 9px; transition: all .15s; }
  .dd-profile-menu .dropdown-item:hover { background: var(--surface); }
  .dd-profile-menu .dropdown-item.dd-danger { color: var(--danger); }
  .dd-profile-menu .dropdown-item.dd-danger:hover { background: #fff0f3; }

  /* ──────────── SIDEBAR ──────────── */
  #sidebar {
    width: var(--sidebar-w); position: fixed; top: var(--header-h); left: 0; bottom: 0;
    background: var(--card-bg); border-right: 1px solid var(--border);
    overflow-y: auto; padding: 18px 11px;
    transition: transform .3s ease; z-index: 900;
  }
  #sidebar::-webkit-scrollbar { width: 3px; }
  #sidebar::-webkit-scrollbar-thumb { background: var(--border); border-radius: 4px; }

  .sb-logo { display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; text-decoration: none; padding: 20px 11px 14px; width: 100%; }
  .sb-logo img { width: 80px; height: auto; margin-bottom: 10px; }
  .sb-logo-text span { display: block; font-family: 'Playfair Display', serif; font-size: .95rem; font-weight: 700; color: var(--primary); white-space: nowrap; line-height: 1.3; }
  .sb-logo-text em { color: var(--accent); font-style: normal; }
  .sb-logo-text small { font-size: .67rem; color: var(--text-muted); font-weight: 500; display: block; margin-top: 1px; }

  .sb-label { font-size: .67rem; font-weight: 700; letter-spacing: 1.3px; text-transform: uppercase; color: var(--text-muted); padding: 13px 10px 5px; }
  .sb-nav { list-style: none; }
  .sb-link { display: flex; align-items: center; gap: 9px; padding: 10px 11px; border-radius: 10px; font-size: .83rem; font-weight: 500; color: var(--text-muted); text-decoration: none; transition: all .2s; margin-bottom: 2px; cursor: pointer; }
  .sb-link i { font-size: 1.05rem; min-width: 19px; }
  .sb-link:hover { background: var(--surface); color: var(--primary); }
  .sb-link.active, .sb-link.open { background: linear-gradient(135deg, var(--primary), var(--primary-light)); color: #fff !important; box-shadow: 0 4px 14px rgba(26,46,74,.22); }
  .sb-link .chev { margin-left: auto; font-size: .72rem; transition: transform .2s; }
  .sb-link[aria-expanded="true"] .chev { transform: rotate(180deg); }
  .sb-sub { list-style: none; padding: 3px 0 3px 31px; }
  .sb-sub-item { display: flex; align-items: center; gap: 7px; padding: 8px 11px; border-radius: 8px; font-size: .81rem; font-weight: 500; color: var(--text-muted); text-decoration: none; transition: all .15s; margin-bottom: 1px; }
  .sb-sub-item::before { content: ''; width: 5px; height: 5px; border-radius: 50%; background: var(--border); flex-shrink: 0; transition: background .15s; }
  .sb-sub-item:hover { color: var(--primary); background: var(--surface); }
  .sb-sub-item:hover::before { background: var(--primary); }
  .sb-sub-item.active { color: var(--accent); font-weight: 700; }
  .sb-sub-item.active::before { background: var(--accent); }
  .sb-badge { margin-left: auto; background: var(--accent); color: #1a2e4a; font-size: .65rem; font-weight: 800; padding: 1px 6px; border-radius: 10px; flex-shrink: 0; }

  .sb-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,.45); z-index: 850; backdrop-filter: blur(2px); }

  /* ──────────── MAIN ──────────── */
  #main { margin-left: var(--sidebar-w); padding: calc(var(--header-h) + 24px) 24px 28px; min-height: 100vh; overflow-x: hidden; box-sizing: border-box; }

  .pg-header { margin-bottom: 22px; }
  .pg-header .greet-time { font-size: .75rem; font-weight: 600; color: var(--accent); text-transform: uppercase; letter-spacing: 1px; margin-bottom: 4px; }
  .pg-header h1 { font-family: 'Playfair Display', serif; font-size: 1.65rem; font-weight: 700; color: var(--primary); margin-bottom: 4px; }
  .pg-header .greet-sub { font-size: .82rem; color: var(--text-muted); }
  .breadcrumb { background: none; padding: 0; margin: 6px 0 0; }
  .breadcrumb-item, .breadcrumb-item a { font-size: .78rem; color: var(--text-muted); text-decoration: none; }
  .breadcrumb-item a:hover { color: var(--accent); }
  .breadcrumb-item.active { color: var(--accent); font-weight: 600; }
  .breadcrumb-item+.breadcrumb-item::before { color: var(--border); }

  .welcome-banner {
    background: linear-gradient(135deg, var(--primary) 0%, #2a4a7f 100%);
    border-radius: 14px; padding: 20px 22px; margin-bottom: 22px;
    display: flex; align-items: center; justify-content: space-between;
    box-shadow: 0 4px 20px rgba(26,46,74,.2);
    animation: fadeUp .35s ease both;
    position: relative; overflow: hidden; width: 100%;
  }
  .welcome-banner::before { content: ''; position: absolute; top: -30px; right: -30px; width: 180px; height: 180px; border-radius: 50%; background: rgba(201,168,76,.1); pointer-events: none; }
  .welcome-banner::after  { content: ''; position: absolute; bottom: -50px; right: 80px; width: 120px; height: 120px; border-radius: 50%; background: rgba(201,168,76,.07); pointer-events: none; }
  .wb-text { flex: 1; min-width: 0; }
  .wb-text h2 { font-family: 'Playfair Display', serif; font-size: 1.25rem; font-weight: 700; color: #fff; margin-bottom: 5px; }
  .wb-text p  { font-size: .79rem; color: rgba(255,255,255,.65); margin: 0; line-height: 1.6; }
  .wb-ta { background: rgba(201,168,76,.2); border: 1px solid rgba(201,168,76,.4); border-radius: 10px; padding: 10px 16px; text-align: center; flex-shrink: 0; position: relative; z-index: 1; margin-left: 16px; }
  .wb-ta .wb-ta-label { font-size: .67rem; color: rgba(255,255,255,.55); text-transform: uppercase; letter-spacing: 1px; }
  .wb-ta .wb-ta-val { font-size: 1rem; font-weight: 700; color: var(--accent); }

  .section-label { display: flex; align-items: center; gap: 10px; margin-bottom: 12px; }
  .section-label span { font-size: .68rem; font-weight: 700; letter-spacing: 1.2px; text-transform: uppercase; color: var(--text-muted); white-space: nowrap; }
  .section-label::after { content: ''; flex: 1; height: 1px; background: var(--border); }

  .stat-card { background: var(--card-bg); border: 1px solid var(--border); border-radius: 13px; padding: 14px 16px; display: flex; align-items: center; gap: 12px; box-shadow: 0 2px 10px rgba(26,46,74,.05); cursor: pointer; transition: all .2s; text-decoration: none; animation: fadeUp .4s ease both; min-width: 0; }
  .stat-card:hover { transform: translateY(-3px); box-shadow: 0 8px 24px rgba(26,46,74,.11); border-color: transparent; }
  .st-icon { width: 44px; height: 44px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; flex-shrink: 0; }
  .st-body { min-width: 0; flex: 1; }
  .st-val  { font-size: 1.35rem; font-weight: 700; color: var(--primary); line-height: 1; margin-bottom: 3px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .st-name { font-size: .67rem; font-weight: 700; letter-spacing: .5px; text-transform: uppercase; color: var(--text-muted); margin-bottom: 2px; }
  .st-sub  { font-size: .7rem; color: var(--text-muted); }
  .theme-green  { border-top: 3px solid var(--success); } .theme-green  .st-icon { background: #edfaf4; color: var(--success); } .theme-green  .st-val { color: #166534; }
  .theme-blue   { border-top: 3px solid var(--info); }   .theme-blue   .st-icon { background: #eef2ff; color: var(--info); }   .theme-blue   .st-val { color: #1a4fba; }
  .theme-amber  { border-top: 3px solid var(--warning); } .theme-amber .st-icon { background: #fff8e1; color: var(--warning); } .theme-amber .st-val { color: #b45309; }
  .theme-red    { border-top: 3px solid var(--danger); }  .theme-red   .st-icon { background: #fff0f3; color: var(--danger); }  .theme-red   .st-val { color: #9f1239; }

  .stat-grid-4 { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; margin-bottom: 20px; width: 100%; }
  .stat-grid-4 .stat-card:nth-child(1){animation-delay:.05s}
  .stat-grid-4 .stat-card:nth-child(2){animation-delay:.10s}
  .stat-grid-4 .stat-card:nth-child(3){animation-delay:.15s}
  .stat-grid-4 .stat-card:nth-child(4){animation-delay:.20s}

  .chart-card { background: var(--card-bg); border: 1px solid var(--border); border-radius: 13px; padding: 18px 20px; box-shadow: 0 2px 10px rgba(26,46,74,.05); animation: fadeUp .4s ease both; min-width: 0; overflow: hidden; }
  .chart-card-title { font-size: .82rem; font-weight: 700; color: var(--primary); margin-bottom: 14px; display: flex; align-items: center; gap: 8px; }
  .chart-card-title .title-icon { width: 28px; height: 28px; border-radius: 8px; background: linear-gradient(135deg, var(--primary), var(--primary-light)); display: flex; align-items: center; justify-content: center; color: #fff; font-size: .75rem; flex-shrink: 0; }
  .chart-container { position: relative; height: 250px; width: 100%; }
  .chart-row-top { display: grid; grid-template-columns: 2fr 1fr; gap: 14px; margin-bottom: 14px; width: 100%; }
  .chart-row-bot { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 14px; width: 100%; }
  .doughnut-legend { display: flex; flex-direction: column; gap: 5px; margin-top: 10px; }
  .dl-item { display: flex; align-items: center; gap: 8px; }
  .dl-dot { width: 10px; height: 10px; border-radius: 3px; flex-shrink: 0; }
  .dl-label { font-size: .74rem; color: var(--text-muted); font-weight: 500; }
  .dl-pct { margin-left: auto; font-size: .72rem; font-weight: 700; color: var(--primary); }

  #footer { margin-left: var(--sidebar-w); padding: 14px 24px; border-top: 1px solid var(--border); text-align: center; font-size: .77rem; color: var(--text-muted); background: var(--card-bg); box-sizing: border-box; }
  #footer strong { color: var(--primary); }

  body.sb-closed #sidebar { transform: translateX(-100%); }
  body.sb-closed #main, body.sb-closed #footer { margin-left: 0; width: 100%; }

  @media (max-width: 1199px) { .stat-grid-4 { grid-template-columns: repeat(2, 1fr); } }
  @media (max-width: 991px) {
    :root { --sidebar-w: 240px; }
    .chart-row-top, .chart-row-bot { grid-template-columns: 1fr; }
    .wb-ta { display: none; }
  }

  @media (max-width: 768px) {
    :root { --header-h: 56px; --sidebar-w: 240px; }

    #sidebar { transform: translateX(-100%); z-index: 950; width: var(--sidebar-w); top: var(--header-h); box-shadow: none; transition: transform .3s ease, box-shadow .3s ease; }
    body.sb-open #sidebar { transform: translateX(0); box-shadow: 4px 0 24px rgba(0,0,0,.18); }
    body.sb-open .sb-overlay { display: block; }

    #main { margin-left: 0 !important; width: 100% !important; padding: calc(var(--header-h) + 16px) 12px 24px !important; overflow-x: hidden; }
    #footer { margin-left: 0 !important; width: 100% !important; font-size: .72rem; padding: 12px 14px; }

    /* FIX UTAMA: overflow visible di header mobile */
    #header { padding: 0 10px; overflow: visible !important; }

    /* Sembunyikan nama di mobile */
    .hd-pinfo { display: none !important; }
    .hd-profile .bi-chevron-down { display: none !important; }
    .hd-profile { gap: 0; padding: 5px; }
    .hd-profile img { width: 34px; height: 34px; }
    .hd-right { gap: 4px; }

    .notif-dropdown, .dd-profile-menu { max-width: calc(100vw - 20px); right: 0 !important; left: auto !important; }

    .sb-logo img { width: 60px; }
    .sb-logo { padding: 14px 11px 10px; }
    .pg-header { margin-bottom: 14px; }
    .pg-header h1 { font-size: 1.2rem; }
    .pg-header .greet-sub { font-size: .76rem; }
    .welcome-banner { padding: 14px 16px; margin-bottom: 14px; border-radius: 11px; width: 100%; }
    .wb-text h2 { font-size: .95rem; }
    .wb-text p { display: none; }
    .wb-ta { display: flex; flex-direction: column; align-items: center; padding: 7px 10px; margin-left: 10px; min-width: 70px; }
    .wb-ta .wb-ta-val { font-size: .85rem; white-space: nowrap; }
    .stat-grid-4 { grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 14px; width: 100%; }
    .stat-card { padding: 11px 10px; border-radius: 10px; gap: 8px; min-width: 0; overflow: hidden; }
    .st-icon { width: 36px; height: 36px; font-size: .95rem; border-radius: 9px; flex-shrink: 0; }
    .st-body { min-width: 0; overflow: hidden; }
    .st-val { font-size: 1rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .st-name { font-size: .6rem; }
    .st-sub { display: none; }
    .theme-green .st-val { font-size: .82rem; }
    .chart-row-top, .chart-row-bot { grid-template-columns: 1fr; gap: 10px; margin-bottom: 10px; width: 100%; }
    .chart-card { padding: 12px; border-radius: 10px; overflow: hidden; }
    .chart-container { height: 190px; }
    .chart-card-title { font-size: .76rem; margin-bottom: 9px; }
    .section-label { margin-bottom: 8px; }
    .section-label span { font-size: .62rem; }
  }

  @media (max-width: 420px) {
    #main { padding: calc(var(--header-h) + 14px) 10px 20px !important; }
    .stat-grid-4 { gap: 7px; }
    .stat-card { padding: 10px 9px; }
    .st-icon { width: 32px; height: 32px; font-size: .85rem; }
    .st-val { font-size: .95rem; }
    .theme-green .st-val { font-size: .78rem; }
    .chart-container { height: 170px; }
    .welcome-banner { padding: 12px 14px; }
  }

  @media (max-width: 360px) {
    :root { --header-h: 52px; }
    #main { padding: calc(var(--header-h) + 12px) 9px 16px !important; }
    .stat-grid-4 { gap: 6px; }
    .stat-card { padding: 9px 8px; }
    .st-icon { width: 30px; height: 30px; font-size: .8rem; }
    .hd-toggle { font-size: 1.15rem; }
    .chart-container { height: 155px; }
  }

  @keyframes fadeUp { from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: translateY(0); } }
  @keyframes pulse  { 0%,100%{transform:scale(1)} 50%{transform:scale(1.15)} }
  .pulse-anim { animation: pulse 1.5s infinite; }
</style>
</head>
<body>

<!-- ══════ HEADER ══════ -->
<header id="header">
  <div class="hd-left">
    <i class="bi bi-list hd-toggle" id="toggleSidebar"></i>
  </div>

  <div class="hd-right">

    <!-- Bell -->
    <div class="dropdown">
      <div class="hd-notif-btn" data-bs-toggle="dropdown" aria-expanded="false" role="button">
        <i class="bi bi-bell<?= $jumlahNotif > 0 ? '-fill' : '' ?>"></i>
        <?php if ($totalNotifikasi > 0): ?>
          <span class="hd-notif-count warning<?= $jumlahNotif > 0 ? ' pulse-anim' : '' ?>">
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
            $q3 = mysqli_query($koneksi,"SELECT p.*,s.nama_lengkap FROM pembayaran p JOIN siswa s ON p.id_siswa=s.id_siswa WHERE p.status='MENUNGGU' ORDER BY p.tanggal DESC LIMIT 3");
            while ($n = mysqli_fetch_assoc($q3)): ?>
          <li><div class="notif-item">
            <div class="notif-item-icon warn"><i class="bi bi-clock-fill"></i></div>
            <div class="notif-item-text">
              <h5><?= htmlspecialchars($n['nama_lengkap']) ?></h5>
              <p>Menunggu verifikasi &mdash; <?= date('d M H:i', strtotime($n['tanggal'])) ?></p>
            </div>
          </div></li>
        <?php endwhile; }
        if ($jumlahLunasHariIni > 0) {
            $q4 = mysqli_query($koneksi,"SELECT p.*,s.nama_lengkap FROM pembayaran p JOIN siswa s ON p.id_siswa=s.id_siswa WHERE p.status='LUNAS' AND DATE(p.tanggal)=CURDATE() ORDER BY p.tanggal DESC LIMIT 3");
            while ($l = mysqli_fetch_assoc($q4)): ?>
          <li><div class="notif-item">
            <div class="notif-item-icon ok"><i class="bi bi-check-circle-fill"></i></div>
            <div class="notif-item-text">
              <h5><?= htmlspecialchars($l['nama_lengkap']) ?></h5>
              <p>Lunas Rp <?= number_format($l['jumlah_bayar'],0,',','.') ?> &mdash; <?= date('d M H:i', strtotime($l['tanggal'])) ?></p>
            </div>
          </div></li>
        <?php endwhile; }
        if ($jumlahNotif == 0 && $jumlahLunasHariIni == 0): ?>
          <li><div class="notif-empty">
            <i class="bi bi-bell-slash" style="font-size:1.4rem;display:block;margin-bottom:6px;"></i>
            Tidak ada notifikasi
          </div></li>
        <?php endif; ?>
        <li><div class="notif-dd-footer"><a href="verifikasi.php">Tampilkan semua permintaan</a></div></li>
      </ul>
    </div>

    <!-- Profil -->
    <div class="dropdown">
      <a class="hd-profile" href="#" data-bs-toggle="dropdown" aria-expanded="false">
        <img src="<?= $foto_profil ?>" alt="<?= htmlspecialchars($nama) ?>">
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

<!-- ══════ SIDEBAR ══════ -->
<aside id="sidebar">
  <a href="dashboard.php" class="sb-logo">
    <img src="../assets/img/logo-ma.png" alt="Logo MA Ma'arif">
    <div class="sb-logo-text">
      <span>SPP <em>MA Ma'arif</em></span>
      <small>Sistem Pembayaran SPP</small>
    </div>
  </a>

  <?php
    $page = basename($_SERVER['PHP_SELF']);
    $isTransaksi = in_array($page, ['verifikasi.php','pembayaran_tunai.php']);
    $isLaporan   = in_array($page, ['monitoring_pembayaran.php','laporan_spp.php','lapTunggakan.php']);
  ?>
  <ul class="sb-nav">
    <li class="sb-label">Menu Utama</li>
    <li>
      <a href="dashboard.php" class="sb-link <?= $page=='dashboard.php' ? 'active' : '' ?>">
        <i class="bi bi-grid-1x2"></i> Dashboard
      </a>
    </li>
    <li>
      <a class="sb-link <?= $isTransaksi ? 'open' : '' ?>"
         data-bs-toggle="collapse" data-bs-target="#sub-trx"
         aria-expanded="<?= $isTransaksi ? 'true' : 'false' ?>">
        <i class="bi bi-wallet2"></i> Transaksi
        <i class="bi bi-chevron-down chev"></i>
      </a>
      <ul class="sb-sub collapse <?= $isTransaksi ? 'show' : '' ?>" id="sub-trx">
        <li><a href="pembayaran_tunai.php" class="sb-sub-item <?= $page=='pembayaran_tunai.php' ? 'active' : '' ?>">Pembayaran Tunai</a></li>
        <li>
          <a href="verifikasi.php" class="sb-sub-item <?= $page=='verifikasi.php' ? 'active' : '' ?>" style="justify-content:space-between;">
            <span>Verifikasi Pembayaran</span>
            <?php if ($countBayar > 0): ?><span class="sb-badge"><?= $countBayar ?></span><?php endif; ?>
          </a>
        </li>
      </ul>
    </li>
    <li>
      <a class="sb-link <?= $isLaporan ? 'open' : '' ?>"
         data-bs-toggle="collapse" data-bs-target="#sub-laporan"
         aria-expanded="<?= $isLaporan ? 'true' : 'false' ?>">
        <i class="bi bi-file-earmark-bar-graph"></i> Laporan
        <i class="bi bi-chevron-down chev"></i>
      </a>
      <ul class="sb-sub collapse <?= $isLaporan ? 'show' : '' ?>" id="sub-laporan">
        <li><a href="monitoring_pembayaran.php" class="sb-sub-item <?= $page=='monitoring_pembayaran.php' ? 'active' : '' ?>">Rekap Pembayaran</a></li>
        <li><a href="laporan_spp.php"           class="sb-sub-item <?= $page=='laporan_spp.php' ? 'active' : '' ?>">Laporan Lunas</a></li>
        <li><a href="lapTunggakan.php"          class="sb-sub-item <?= $page=='lapTunggakan.php' ? 'active' : '' ?>">Laporan Tunggakan</a></li>
      </ul>
    </li>
  </ul>
</aside>

<!-- ══════ MAIN ══════ -->
<main id="main">

  <div class="pg-header">
    <div class="greet-time" id="greetTime"></div>
    <h1>Dashboard Bendahara</h1>
    <p class="greet-sub">Selamat datang, <strong><?= htmlspecialchars($nama) ?></strong>. Berikut ringkasan keuangan SPP.</p>
    <nav><ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="dashboard.php"><i class="bi bi-house-door"></i> Home</a></li>
      <li class="breadcrumb-item active">Dashboard</li>
    </ol></nav>
  </div>

  <div class="welcome-banner">
    <div class="wb-text">
      <h2>Laporan Keuangan SPP</h2>
      <p>MA Ma'arif Cilageni Kadungora — Pantau pemasukan, verifikasi pembayaran, dan laporan keuangan secara real-time.</p>
    </div>
    <div class="wb-ta">
      <div class="wb-ta-label">Tahun Ajaran</div>
      <div class="wb-ta-val"><?= $ta_awal ?>/<?= $ta_akhir ?></div>
    </div>
  </div>

  <div class="section-label"><span>Ringkasan Keuangan</span></div>
  <div class="stat-grid-4">
    <a href="laporan_spp.php" class="stat-card theme-green">
      <div class="st-icon"><i class="bi bi-cash-stack"></i></div>
      <div class="st-body">
        <div class="st-name">Total Pemasukan</div>
        <div class="st-val" style="font-size:1.05rem;">Rp <?= number_format($totalMasuk,0,',','.') ?></div>
        <div class="st-sub">Dari pembayaran lunas</div>
      </div>
    </a>
    <a href="laporan_spp.php" class="stat-card theme-blue">
      <div class="st-icon"><i class="bi bi-receipt-cutoff"></i></div>
      <div class="st-body">
        <div class="st-name">Transaksi Lunas</div>
        <div class="st-val"><?= number_format($totalTransaksi) ?></div>
        <div class="st-sub">Total pembayaran berhasil</div>
      </div>
    </a>
    <a href="verifikasi.php" class="stat-card theme-amber">
      <div class="st-icon"><i class="bi bi-hourglass-split"></i></div>
      <div class="st-body">
        <div class="st-name">Menunggu</div>
        <div class="st-val"><?= number_format($menunggu) ?></div>
        <div class="st-sub">Perlu diverifikasi</div>
      </div>
    </a>
    <a href="verifikasi.php" class="stat-card theme-red">
      <div class="st-icon"><i class="bi bi-x-circle-fill"></i></div>
      <div class="st-body">
        <div class="st-name">Ditolak</div>
        <div class="st-val"><?= number_format($ditolak) ?></div>
        <div class="st-sub">Pembayaran ditolak</div>
      </div>
    </a>
  </div>

  <div class="section-label"><span>Analisis Pemasukan</span></div>
  <div class="chart-row-top">
    <div class="chart-card" style="animation-delay:.25s;">
      <div class="chart-card-title">
        <div class="title-icon"><i class="bi bi-bar-chart-fill"></i></div>
        Pemasukan per Kelas — TA <?= $ta_awal ?>/<?= $ta_akhir ?>
      </div>
      <div class="chart-container"><canvas id="grafikKelas"></canvas></div>
    </div>
    <div class="chart-card" style="animation-delay:.30s;">
      <div class="chart-card-title">
        <div class="title-icon"><i class="bi bi-pie-chart-fill"></i></div>
        Porsi per Kelas (%)
      </div>
      <div class="chart-container" style="height:180px;"><canvas id="grafikPersentase"></canvas></div>
      <div class="doughnut-legend">
        <?php
        $dColors = ['#4361ee','#2dbd6e','#f59e0b','#e74c6b','#8b5cf6','#06b6d4'];
        foreach ($persenKelasLabel as $i => $lbl):
          $c = $dColors[$i % count($dColors)]; ?>
        <div class="dl-item">
          <div class="dl-dot" style="background:<?= $c ?>"></div>
          <span class="dl-label"><?= $lbl ?></span>
          <span class="dl-pct"><?= $persenKelasPercent[$i] ?>%</span>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="chart-row-bot">
    <div class="chart-card" style="animation-delay:.35s;">
      <div class="chart-card-title">
        <div class="title-icon"><i class="bi bi-graph-up-arrow"></i></div>
        Tren Bulanan — TA <?= $ta_awal ?>/<?= $ta_akhir ?>
      </div>
      <div class="chart-container"><canvas id="grafikBulanan"></canvas></div>
    </div>
    <div class="chart-card" style="animation-delay:.40s;">
      <div class="chart-card-title">
        <div class="title-icon"><i class="bi bi-calendar3"></i></div>
        Tren Pemasukan Tahunan
      </div>
      <div class="chart-container"><canvas id="grafikTahunan"></canvas></div>
    </div>
  </div>

</main>

<footer id="footer">
  &copy; <?= date('Y') ?> &nbsp;&mdash;&nbsp; <strong>MA Ma'arif Cilageni Kadungora</strong>. All Rights Reserved.
</footer>

<script src="../assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../assets/vendor/chart.js/chart.umd.js"></script>
<script src="../assets/js/main.js"></script>

<script>
  const sidebar   = document.getElementById('sidebar');
  const overlay   = document.getElementById('sbOverlay');
  const toggleBtn = document.getElementById('toggleSidebar');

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
  sidebar.querySelectorAll('a[href]').forEach(link => {
    link.addEventListener('click', () => {
      if (isMobile()) document.body.classList.remove('sb-open');
    });
  });
  window.addEventListener('resize', () => {
    if (!isMobile()) document.body.classList.remove('sb-open');
    else document.body.classList.remove('sb-closed');
  });

  const hour  = new Date().getHours();
  const greet = hour < 11 ? '🌤 Selamat Pagi'
              : hour < 15 ? '☀️ Selamat Siang'
              : hour < 18 ? '🌤 Selamat Sore'
              : '🌙 Selamat Malam';
  document.getElementById('greetTime').textContent = greet;

  const isMob = window.innerWidth <= 480;
  const baseOpts = {
    responsive: true, maintainAspectRatio: false,
    plugins: { legend: { labels: { usePointStyle: true, boxWidth: 9, font: { size: isMob ? 9 : 11, family: "'Plus Jakarta Sans'" } } } },
    scales: {
      y: { beginAtZero: true, grid: { color: '#f0f2f8' }, ticks: { font: { size: isMob ? 9 : 11 }, callback: v => 'Rp ' + (v >= 1e6 ? (v/1e6).toFixed(0)+'jt' : v.toLocaleString('id-ID')) } },
      x: { grid: { display: false }, ticks: { font: { size: isMob ? 9 : 11 } } }
    }
  };

  new Chart(document.getElementById('grafikKelas'), {
    type: 'bar',
    data: { labels: <?= json_encode($kelas) ?>, datasets: [{ label: 'Total Pemasukan', data: <?= json_encode($kelasTotal) ?>, backgroundColor: 'rgba(26,46,74,0.75)', borderColor: '#1a2e4a', borderWidth: 0, borderRadius: 6, borderSkipped: false, hoverBackgroundColor: 'rgba(201,168,76,0.85)' }] },
    options: baseOpts
  });

  new Chart(document.getElementById('grafikPersentase'), {
    type: 'doughnut',
    data: { labels: <?= json_encode($persenKelasLabel) ?>, datasets: [{ data: <?= json_encode($persenKelasTotal) ?>, backgroundColor: ['rgba(67,97,238,.85)','rgba(45,189,110,.85)','rgba(245,158,11,.85)','rgba(231,76,107,.85)','rgba(139,92,246,.85)','rgba(6,182,212,.85)'], borderColor: ['#4361ee','#2dbd6e','#f59e0b','#e74c6b','#8b5cf6','#06b6d4'], borderWidth: 2 }] },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: { callbacks: { label: ctx => { const total = ctx.dataset.data.reduce((a,b) => a+b, 0); const pct = total > 0 ? ((ctx.parsed/total)*100).toFixed(1) : 0; return ctx.label + ': Rp ' + ctx.parsed.toLocaleString('id-ID') + ' (' + pct + '%)'; } } } }, cutout: '62%' }
  });

  new Chart(document.getElementById('grafikBulanan'), {
    type: 'line',
    data: { labels: <?= json_encode($bulanLabel) ?>, datasets: [{ label: 'Pemasukan', data: <?= json_encode($bulanTotal) ?>, borderColor: '#2dbd6e', backgroundColor: 'rgba(45,189,110,0.1)', fill: true, tension: 0.35, pointRadius: isMob ? 3 : 4, pointBackgroundColor: '#2dbd6e', pointBorderColor: '#fff', pointBorderWidth: 2 }] },
    options: baseOpts
  });

  new Chart(document.getElementById('grafikTahunan'), {
    type: 'line',
    data: { labels: <?= json_encode($tahunLabel) ?>, datasets: [{ label: 'Total Tahunan', data: <?= json_encode($tahunTotal) ?>, borderColor: '#c9a84c', backgroundColor: 'rgba(201,168,76,0.12)', fill: true, tension: 0.4, pointRadius: isMob ? 3 : 5, pointBackgroundColor: '#c9a84c', pointBorderColor: '#fff', pointBorderWidth: 2 }] },
    options: baseOpts
  });
</script>

</body>
</html>