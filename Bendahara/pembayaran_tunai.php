<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'bendahara') {
    header("Location: ../auth/login.php");
    exit;
}

include "../config/koneksi.php";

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

$nama_approved = $nama_user; // nama lengkap bendahara yang login

/* ── NOTIFIKASI ── */
$jumlahNotif        = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS jumlah FROM pembayaran WHERE status='MENUNGGU'"))['jumlah'] ?? 0;
$jumlahLunasHariIni = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS jumlah FROM pembayaran WHERE status='LUNAS' AND DATE(tanggal)=CURDATE()"))['jumlah'] ?? 0;
$totalNotifikasi    = $jumlahNotif + $jumlahLunasHariIni;
$countBayar         = $jumlahNotif;

$listTa   = mysqli_query($koneksi, "SELECT id_tahun, tahun_ajaran, status FROM tahun_ajaran ORDER BY tahun_ajaran DESC");
$qTaAktif = mysqli_query($koneksi, "SELECT id_tahun, tahun_ajaran FROM tahun_ajaran WHERE status='aktif' LIMIT 1");
if ($qTaAktif && mysqli_num_rows($qTaAktif) > 0) {
    $dtTaAktif       = mysqli_fetch_assoc($qTaAktif);
    $id_ta_default   = $dtTaAktif['id_tahun'];
    $nama_ta_default = $dtTaAktif['tahun_ajaran'];
} else {
    $id_ta_default   = 0;
    $nama_ta_default = "Tidak Ada TA Aktif";
}

$swal_icon = ""; $swal_title = ""; $swal_text = "";

if (isset($_POST['simpan'])) {
    $id_siswa   = isset($_POST['id_siswa'])   ? mysqli_real_escape_string($koneksi, $_POST['id_siswa'])   : '';
    $id_tahun   = isset($_POST['id_tahun'])   ? mysqli_real_escape_string($koneksi, $_POST['id_tahun'])   : '';
    $mode_bayar = isset($_POST['mode_bayar']) ? $_POST['mode_bayar'] : 'single';

    if (empty($id_siswa)) {
        $swal_icon = "error"; $swal_title = "Error!"; $swal_text = "ID Siswa kosong!";
    } elseif (empty($id_tahun) || $id_tahun == "0") {
        $swal_icon = "error"; $swal_title = "Error!"; $swal_text = "Tahun Ajaran kosong!";
    } else {
        $qNamaTa = mysqli_query($koneksi, "SELECT tahun_ajaran FROM tahun_ajaran WHERE id_tahun='$id_tahun'");
        if (!$qNamaTa || mysqli_num_rows($qNamaTa) == 0) {
            $swal_icon = "error"; $swal_title = "Error!"; $swal_text = "Tahun ajaran tidak ditemukan.";
        } else {
            $dtNamaTa          = mysqli_fetch_assoc($qNamaTa);
            $nama_tahun_ajaran = mysqli_real_escape_string($koneksi, $dtNamaTa['tahun_ajaran']);
            $tgl               = date('Y-m-d H:i:s');
            $nama_approved_esc = mysqli_real_escape_string($koneksi, $nama_approved);

            // Bendahara: langsung LUNAS, approved_by = id_user_login, approved_at = sekarang

            if ($mode_bayar == 'single') {
                $bulan  = isset($_POST['bulan']) ? mysqli_real_escape_string($koneksi, $_POST['bulan']) : '';
                $jumlah = preg_replace('/[^0-9]/', '', $_POST['jumlah'] ?? '75000');

                if (empty($bulan)) {
                    $swal_icon = "warning"; $swal_title = "Belum Memilih Bulan!"; $swal_text = "Silakan pilih bulan yang akan dibayar.";
                } else {
                    $urutan_bulan  = ['Juli','Agustus','September','Oktober','November','Desember','Januari','Februari','Maret','April','Mei','Juni'];
                    $idx_pilihan   = array_search($bulan, $urutan_bulan);
                    $sequential_ok = true;
                    if ($idx_pilihan > 0) {
                        for ($i = 0; $i < $idx_pilihan; $i++) {
                            $b_cek = mysqli_real_escape_string($koneksi, $urutan_bulan[$i]);
                            $qSeq  = mysqli_query($koneksi, "SELECT id_pembayaran FROM pembayaran WHERE id_siswa='$id_siswa' AND bulan='$b_cek' AND id_tahun='$id_tahun' AND status='LUNAS'");
                            if (!$qSeq || mysqli_num_rows($qSeq) == 0) {
                                $sequential_ok = false;
                                $swal_icon = "warning"; $swal_title = "Urutan Tidak Valid!"; $swal_text = "Bulan " . $urutan_bulan[$i] . " belum dibayar.";
                                break;
                            }
                        }
                    }
                    if ($sequential_ok) {
                        $qCek = mysqli_query($koneksi, "SELECT id_pembayaran FROM pembayaran WHERE id_siswa='$id_siswa' AND bulan='$bulan' AND id_tahun='$id_tahun'");
                        if (mysqli_num_rows($qCek) > 0) {
                            $swal_icon = "warning"; $swal_title = "Sudah Lunas!"; $swal_text = "Bulan $bulan sudah dibayar sebelumnya.";
                        } else {
                            $query = "INSERT INTO pembayaran
                                        (id_siswa, id_tahun, tahun_ajaran, bulan, jumlah_bayar, metode, status, tanggal, approved_by, approved_at, keterangan_approved)
                                      VALUES
                                        ('$id_siswa','$id_tahun','$nama_tahun_ajaran','$bulan','$jumlah','CASH','LUNAS','$tgl','$id_user_login','$tgl','Disetujui langsung oleh Bendahara: $nama_approved_esc')";
                            mysqli_query($koneksi, $query);
                            if (!mysqli_errno($koneksi)) {
                                $swal_icon = "success"; $swal_title = "Berhasil!"; $swal_text = "Pembayaran tunai bulan $bulan berhasil dicatat dan langsung LUNAS.";
                            } else {
                                $swal_icon = "error"; $swal_title = "Gagal!"; $swal_text = "Terjadi kesalahan: " . mysqli_error($koneksi);
                            }
                        }
                    }
                }

            } else {
                $bulan_terpilih = isset($_POST['bulan_checkbox']) ? $_POST['bulan_checkbox'] : [];
                if (empty($bulan_terpilih)) {
                    $swal_icon = "warning"; $swal_title = "Belum Memilih Bulan!"; $swal_text = "Silakan pilih minimal 1 bulan.";
                } else {
                    $berhasil = 0; $sudah_lunas = 0;
                    foreach ($bulan_terpilih as $bulan) {
                        $bs   = mysqli_real_escape_string($koneksi, $bulan);
                        $qCek = mysqli_query($koneksi, "SELECT id_pembayaran FROM pembayaran WHERE id_siswa='$id_siswa' AND bulan='$bs' AND id_tahun='$id_tahun'");
                        if (mysqli_num_rows($qCek) == 0) {
                            $q = "INSERT INTO pembayaran
                                    (id_siswa, id_tahun, tahun_ajaran, bulan, jumlah_bayar, metode, status, tanggal, approved_by, approved_at, keterangan_approved)
                                  VALUES
                                    ('$id_siswa','$id_tahun','$nama_tahun_ajaran','$bs','75000','CASH','LUNAS','$tgl','$id_user_login','$tgl','Disetujui langsung oleh Bendahara: $nama_approved_esc')";
                            mysqli_query($koneksi, $q);
                            if (!mysqli_errno($koneksi)) $berhasil++;
                        } else {
                            $sudah_lunas++;
                        }
                    }
                    if ($berhasil > 0) {
                        $total = number_format($berhasil * 75000, 0, ',', '.');
                        $swal_icon = "success"; $swal_title = "Berhasil!"; $swal_text = "$berhasil bulan berhasil dibayar dan langsung LUNAS. Total: Rp $total.";
                        if ($sudah_lunas > 0) $swal_text .= " ($sudah_lunas bulan sudah lunas dilewati)";
                    } else {
                        $swal_icon = "warning"; $swal_title = "Tidak Ada Pembayaran!"; $swal_text = "Semua bulan yang dipilih sudah lunas.";
                    }
                }
            }
        }
    }
}

// Riwayat 50 transaksi terbaru dengan info approved_by
$qRiwayat = mysqli_query($koneksi,
    "SELECT * FROM (
        SELECT
            p.id_pembayaran, p.id_siswa, s.nama_lengkap, s.kelas,
            p.tahun_ajaran, p.tanggal, 'single' AS mode_transaksi,
            1 AS jml_bulan, p.bulan AS bulan_list, p.jumlah_bayar AS total_bayar,
            p.approved_by, p.approved_at,
            pg.nama_lengkap AS nama_approved,
            pg.jabatan AS jabatan_approved
        FROM pembayaran p
        JOIN siswa s ON s.id_siswa = p.id_siswa
        LEFT JOIN pegawai pg ON pg.id_user = p.approved_by
        WHERE p.metode = 'CASH' AND p.status = 'LUNAS'
          AND (SELECT COUNT(*) FROM pembayaran p2
               WHERE p2.id_siswa = p.id_siswa AND p2.tahun_ajaran = p.tahun_ajaran
               AND p2.tanggal = p.tanggal AND p2.metode = 'CASH' AND p2.status = 'LUNAS') = 1
        UNION ALL
        SELECT
            MIN(p.id_pembayaran) AS id_pembayaran, p.id_siswa, s.nama_lengkap, s.kelas,
            p.tahun_ajaran, p.tanggal, 'multi' AS mode_transaksi, COUNT(*) AS jml_bulan,
            GROUP_CONCAT(p.bulan ORDER BY FIELD(p.bulan,'Juli','Agustus','September','Oktober','November','Desember','Januari','Februari','Maret','April','Mei','Juni') SEPARATOR ', ') AS bulan_list,
            SUM(p.jumlah_bayar) AS total_bayar,
            p.approved_by, p.approved_at,
            pg.nama_lengkap AS nama_approved,
            pg.jabatan AS jabatan_approved
        FROM pembayaran p
        JOIN siswa s ON s.id_siswa = p.id_siswa
        LEFT JOIN pegawai pg ON pg.id_user = p.approved_by
        WHERE p.metode = 'CASH' AND p.status = 'LUNAS'
        GROUP BY p.id_siswa, p.tahun_ajaran, p.tanggal HAVING COUNT(*) > 1
    ) AS gabungan ORDER BY tanggal DESC LIMIT 50"
);

$page        = basename($_SERVER['PHP_SELF']);
$isTransaksi = in_array($page, ['pembayaran_tunai.php','verifikasi.php']);
$isLaporan   = in_array($page, ['monitoring_pembayaran.php','laporan_spp.php','lapTunggakan.php']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran Tunai | Bendahara</title>
    <link href="../assets/img/apple-touch-icon.png" rel="icon">
    <link href="../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet"/>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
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

    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    html, body { overflow-x: hidden; max-width: 100%; }
    body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--surface); color: var(--text-main); }

    /* ── HEADER ── */
    #header {
        background: var(--primary) !important;
        border-bottom: 1px solid rgba(201,168,76,.2);
        box-shadow: 0 2px 18px rgba(10,20,40,.4);
        height: var(--header-h);
        padding: 0 14px;
        position: fixed; top:0; left:0; right:0; z-index:1000;
        display:flex; align-items:center; justify-content:space-between;
        width: 100%; overflow: visible;
    }
    .hd-left { display:flex; align-items:center; gap:10px; flex-shrink: 0; }
    .hd-toggle { color:rgba(255,255,255,.65); font-size:1.35rem; cursor:pointer; transition:color .2s; padding: 6px; border-radius: 6px; }
    .hd-toggle:hover { color:var(--accent); }
    .hd-right { display:flex; align-items:center; gap:10px; flex-shrink: 0; position: relative; z-index: 1010; }

    .hd-notif-btn {
        position:relative; display:flex; align-items:center; justify-content:center;
        color:rgba(255,255,255,.8); font-size:1.25rem; cursor:pointer; transition:color .2s;
        padding: 8px; border-radius: 8px; min-width: 44px; min-height: 44px;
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

    .notif-dropdown {
        min-width:290px; max-width: calc(100vw - 20px);
        border:1px solid var(--border); border-radius:13px;
        box-shadow:0 10px 36px rgba(26,46,74,.16);
        padding:0; margin-top:6px !important; overflow:hidden;
        right: 0 !important; left: auto !important;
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

    .hd-profile { display:flex; align-items:center; gap:8px; cursor:pointer; text-decoration:none; transition:opacity .2s; padding: 5px; border-radius: 8px; min-height: 44px; }
    .hd-profile:hover { opacity:.8; }
    .hd-profile img { width:34px; height:34px; border-radius:7px; object-fit:cover; border:1.5px solid var(--accent); flex-shrink: 0; }
    .hd-pinfo { display:flex; flex-direction:column; min-width:0; }
    .hd-pname { font-size:.81rem; font-weight:600; color:#fff; line-height:1.3; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; max-width:130px; }
    .hd-prole { font-size:.7rem; color:rgba(255,255,255,.55); }
    .hd-profile .bi-chevron-down { color:rgba(255,255,255,.5); font-size:.72rem; }

    .dd-profile-menu {
        min-width:210px; max-width: calc(100vw - 20px);
        border:1px solid var(--border); border-radius:13px;
        box-shadow:0 10px 36px rgba(26,46,74,.16);
        padding:8px; margin-top:6px !important;
        right: 0 !important; left: auto !important;
    }
    .dd-profile-menu .dd-head { padding:10px 11px 13px; border-bottom:1px solid var(--border); margin-bottom:5px; }
    .dd-profile-menu .dd-head h6 { font-size:.87rem; font-weight:700; color:var(--primary); margin-bottom:2px; }
    .dd-profile-menu .dd-head span { font-size:.74rem; color:var(--text-muted); }
    .dd-profile-menu .dropdown-item { border-radius:8px; padding:9px 11px; font-size:.82rem; font-weight:500; color:var(--text-main); display:flex; align-items:center; gap:9px; transition:all .15s; }
    .dd-profile-menu .dropdown-item:hover { background:var(--surface); }
    .dd-profile-menu .dropdown-item.dd-danger { color:var(--danger); }
    .dd-profile-menu .dropdown-item.dd-danger:hover { background:#fff0f3; }

    /* ── SIDEBAR ── */
    #sidebar {
        width:var(--sidebar-w); position:fixed; top:var(--header-h); left:0; bottom:0;
        background:var(--card-bg); border-right:1px solid var(--border);
        overflow-y:auto; padding:18px 11px;
        transition:transform .3s ease; z-index:900;
    }
    #sidebar::-webkit-scrollbar { width:3px; }
    #sidebar::-webkit-scrollbar-thumb { background:var(--border); border-radius:4px; }

    .sb-logo { display:flex; flex-direction:column; align-items:center; justify-content:center; text-align:center; text-decoration:none; padding:20px 11px 14px; width:100%; }
    .sb-logo img { width:80px; height:auto; margin-bottom:10px; }
    .sb-logo-text span { display:block; font-family:'Playfair Display',serif; font-size:.95rem; font-weight:700; color:var(--primary); white-space:nowrap; line-height:1.3; }
    .sb-logo-text em { color:var(--accent); font-style:normal; }
    .sb-logo-text small { font-size:.67rem; color:var(--text-muted); font-weight:500; display:block; margin-top:1px; }

    .sb-label { font-size:.67rem; font-weight:700; letter-spacing:1.3px; text-transform:uppercase; color:var(--text-muted); padding:13px 10px 5px; }
    .sb-nav { list-style:none; }
    .sb-link { display:flex; align-items:center; gap:9px; padding:10px 11px; border-radius:10px; font-size:.83rem; font-weight:500; color:var(--text-muted); text-decoration:none; transition:all .2s; margin-bottom:2px; cursor:pointer; }
    .sb-link i { font-size:1.05rem; min-width:19px; }
    .sb-link:hover { background:var(--surface); color:var(--primary); }
    .sb-link.active, .sb-link.open { background:linear-gradient(135deg,var(--primary),var(--primary-light)); color:#fff !important; box-shadow:0 4px 14px rgba(26,46,74,.22); }
    .sb-link .chev { margin-left:auto; font-size:.72rem; transition:transform .2s; }
    .sb-link[aria-expanded="true"] .chev { transform:rotate(180deg); }
    .sb-sub { list-style:none; padding:3px 0 3px 31px; }
    .sb-sub-item { display:flex; align-items:center; gap:7px; padding:8px 11px; border-radius:8px; font-size:.81rem; font-weight:500; color:var(--text-muted); text-decoration:none; transition:all .15s; margin-bottom:1px; }
    .sb-sub-item::before { content:''; width:5px; height:5px; border-radius:50%; background:var(--border); flex-shrink:0; transition:background .15s; }
    .sb-sub-item:hover { color:var(--primary); background:var(--surface); }
    .sb-sub-item:hover::before { background:var(--primary); }
    .sb-sub-item.active { color:var(--accent); font-weight:700; }
    .sb-sub-item.active::before { background:var(--accent); }
    .sb-badge { margin-left:auto; background:var(--accent); color:#1a2e4a; font-size:.65rem; font-weight:800; padding:1px 6px; border-radius:10px; }

    .sb-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,.45); z-index:850; backdrop-filter:blur(2px); }

    /* ── MAIN ── */
    #main {
        margin-left: var(--sidebar-w);
        padding: 82px 24px 28px;
        min-height: 100vh;
        width: calc(100% - var(--sidebar-w));
        overflow-x: hidden;
    }
    .pg-header { margin-bottom:24px; }
    .pg-header h1 { font-family:'Playfair Display',serif; font-size:1.7rem; font-weight:700; color:var(--primary); margin-bottom:4px; }
    .breadcrumb { background:none; padding:0; margin:0; }
    .breadcrumb-item, .breadcrumb-item a { font-size:.79rem; color:var(--text-muted); text-decoration:none; }
    .breadcrumb-item a:hover { color:var(--accent); }
    .breadcrumb-item.active { color:var(--accent); font-weight:600; }
    .breadcrumb-item+.breadcrumb-item::before { color:var(--border); }

    .section-label { display:flex; align-items:center; gap:10px; margin-bottom:14px; }
    .section-label span { font-size:.68rem; font-weight:700; letter-spacing:1.2px; text-transform:uppercase; color:var(--text-muted); white-space:nowrap; }
    .section-label::after { content:''; flex:1; height:1px; background:var(--border); }

    .data-card { background:var(--card-bg); border:1px solid var(--border); border-radius:16px; box-shadow:0 2px 14px rgba(26,46,74,.06); overflow:hidden; animation:fadeUp .4s ease both; }
    .dc-header { padding:20px 24px 17px; border-bottom:1px solid var(--border); display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:11px; }
    .dc-title { font-family:'Playfair Display',serif; font-size:1.1rem; font-weight:700; color:var(--primary); margin:0; }
    .dc-sub { font-size:.77rem; color:var(--text-muted); margin:2px 0 0; }
    .dc-body { padding:24px; }

    /* Approved banner */
    .approved-banner {
        background: linear-gradient(135deg,#eff6ff,#dbeafe);
        border: 1.5px solid #93c5fd;
        border-radius: 12px;
        padding: 12px 16px;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: .82rem;
        color: #1d4ed8;
        font-weight: 600;
    }
    .approved-banner i { font-size: 1.1rem; flex-shrink: 0; }
    .approved-banner span { font-weight: 400; color: #1e40af; }

    .mode-toggle-wrap { display:flex; background:var(--surface); border:1.5px solid var(--border); border-radius:12px; padding:5px; gap:5px; margin-bottom:24px; }
    .mode-btn { flex:1; display:flex; align-items:center; justify-content:center; gap:8px; padding:11px 16px; border-radius:9px; cursor:pointer; font-weight:600; font-size:.83rem; color:var(--text-muted); transition:all .2s; border:none; background:transparent; user-select:none; }
    .mode-btn i { font-size:1rem; }
    .mode-btn:hover:not(.active) { color:var(--primary); background:rgba(26,46,74,.05); }
    .mode-btn.active { background:linear-gradient(135deg,var(--primary),var(--primary-light)); color:#fff; box-shadow:0 4px 14px rgba(26,46,74,.22); }

    .field-row { display:flex; align-items:center; margin-bottom:16px; gap:14px; }
    .field-row.align-top { align-items:flex-start; }
    .field-label { min-width:130px; font-size:.81rem; font-weight:700; color:var(--primary); flex-shrink:0; padding-top:10px; }
    .field-row:not(.align-top) .field-label { padding-top:0; }
    .field-input { flex:1; min-width: 0; }

    .form-control, .form-select { border:1.5px solid var(--border); border-radius:9px; height:42px; font-size:.85rem; color:var(--text-main); padding:0 12px; font-family:'Plus Jakarta Sans',sans-serif; transition:border-color .18s, box-shadow .18s; background:#fff; width:100%; }
    .form-control:focus, .form-select:focus { border-color:var(--primary); box-shadow:0 0 0 3px rgba(26,46,74,.1); outline:none; }

    .siswa-row { display:flex; gap:10px; margin-bottom:10px; }
    .siswa-row .sel-tingkat { flex:0 0 155px; }
    .siswa-row .sel-kelas { flex:1; }

    .nominal-wrap { display:flex; border:1.5px solid var(--border); border-radius:9px; overflow:hidden; transition:border-color .18s; }
    .nominal-wrap:focus-within { border-color:var(--primary); box-shadow:0 0 0 3px rgba(26,46,74,.1); }
    .nominal-prefix { background:var(--surface); padding:0 14px; display:flex; align-items:center; font-weight:700; color:var(--text-muted); font-size:.85rem; border-right:1.5px solid var(--border); white-space: nowrap; }
    .nominal-input { border:none !important; box-shadow:none !important; font-weight:700; font-size:.95rem; }
    .nominal-hint { font-size:.75rem; color:var(--text-muted); margin-top:5px; display:flex; align-items:center; gap:5px; }
    .field-divider { height:1px; background:var(--border); margin:20px 0; }

    /* Approved field read-only */
    .approved-field-wrap { display:flex; align-items:center; gap:10px; background:linear-gradient(135deg,#eff6ff,#dbeafe); border:1.5px solid #93c5fd; border-radius:9px; padding:9px 14px; height:42px; }
    .approved-field-wrap i { color:#1d4ed8; font-size:1rem; flex-shrink:0; }
    .approved-field-text { font-size:.85rem; font-weight:700; color:#1d4ed8; }
    .approved-field-badge { margin-left:auto; font-size:.67rem; background:#1d4ed8; color:#fff; padding:2px 9px; border-radius:20px; font-weight:700; white-space:nowrap; }

    .btn-save { display:inline-flex; align-items:center; gap:8px; padding:11px 26px; border-radius:10px; background:linear-gradient(135deg,#166534,#15803d); color:#fff; font-weight:700; font-size:.85rem; border:none; cursor:pointer; transition:all .2s; box-shadow:0 4px 14px rgba(21,128,61,.3); }
    .btn-save:hover { transform:translateY(-1px); box-shadow:0 8px 22px rgba(21,128,61,.38); }
    .btn-cancel { display:inline-flex; align-items:center; gap:8px; padding:11px 22px; border-radius:10px; background:var(--surface); color:var(--text-muted); border:1.5px solid var(--border); font-weight:600; font-size:.85rem; cursor:pointer; text-decoration:none; transition:all .2s; }
    .btn-cancel:hover { border-color:var(--primary); color:var(--primary); background:#fff; }

    .bulan-strip { display:flex; flex-wrap:wrap; gap:5px; margin-top:8px; }
    .bs-pill { font-size:.7rem; padding:3px 10px; border-radius:20px; font-weight:700; }
    .bs-pill.lunas  { background:#dcfce7; color:#166534; border:1px solid #86efac; }
    .bs-pill.aktif  { background:#dbeafe; color:#1d4ed8; border:1px solid #93c5fd; }
    .bs-pill.locked { background:var(--surface); color:var(--text-muted); border:1px solid var(--border); }

    .bulan-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:8px; }
    .bulan-check-item { display:flex; align-items:center; gap:7px; background:#fff; border:1.5px solid var(--border); border-radius:10px; padding:10px 12px; cursor:pointer; transition:all .18s; font-size:.82rem; font-weight:500; color:var(--text-main); user-select:none; }
    .bulan-check-item:hover:not(.lunas):not(.locked) { border-color:var(--primary); background:#f0f4ff; color:var(--primary); }
    .bulan-check-item.lunas  { background:#f0fdf4; border-color:#86efac; color:#166534; cursor:default; }
    .bulan-check-item.locked { background:var(--surface); border-color:var(--border); color:var(--text-muted); cursor:not-allowed; }
    .bulan-check-item input[type="checkbox"] { accent-color:var(--primary); width:15px; height:15px; flex-shrink:0; }
    .badge-lunas { margin-left:auto; font-size:.62rem; background:#166534; color:#fff; padding:2px 7px; border-radius:20px; font-weight:700; }
    .badge-belum { margin-left:auto; font-size:.62rem; background:#94a3b8; color:#fff; padding:2px 7px; border-radius:20px; font-weight:700; }

    .summary-box { background:linear-gradient(135deg,var(--primary),var(--primary-light)); border-radius:12px; padding:16px 20px; margin-top:14px; display:none; color:#fff; }
    .sb-row { display:flex; justify-content:space-between; align-items:center; }
    .sb-lbl { font-size:.7rem; text-transform:uppercase; letter-spacing:.8px; color:rgba(255,255,255,.6); margin-bottom:3px; }
    .sb-val { font-size:1.15rem; font-weight:800; color:#fff; }

    .empty-ph { border:1.5px dashed var(--border); border-radius:12px; padding:30px; text-align:center; color:var(--text-muted); }
    .empty-ph i { font-size:2rem; display:block; margin-bottom:8px; opacity:.4; }
    .empty-ph p { font-size:.83rem; margin:0; }

    .info-card { background:var(--card-bg); border:1px solid var(--border); border-radius:16px; overflow:hidden; margin-bottom:16px; box-shadow:0 2px 10px rgba(26,46,74,.05); animation:fadeUp .4s ease both; }
    .info-card:nth-child(2) { animation-delay:.08s; }
    .info-card:nth-child(3) { animation-delay:.16s; }
    .info-card:nth-child(4) { animation-delay:.24s; }
    .ic-header { padding:13px 18px; font-size:.78rem; font-weight:700; display:flex; align-items:center; gap:7px; border-bottom:1px solid var(--border); }
    .ic-header.blue   { background:#eff6ff; color:#1d4ed8; }
    .ic-header.green  { background:#f0fdf4; color:#166534; }
    .ic-header.gray   { background:var(--surface); color:var(--text-main); }
    .ic-body { padding:14px 18px; }
    .ic-item { display:flex; align-items:baseline; gap:7px; font-size:.81rem; color:var(--text-muted); margin-bottom:8px; line-height:1.55; }
    .ic-item:last-child { margin-bottom:0; }
    .ic-item .dot { color:var(--accent); font-size:1.1rem; line-height:1; flex-shrink:0; }
    .ic-item strong { color:var(--text-main); }
    .legend-row { display:flex; align-items:center; gap:9px; margin-bottom:10px; font-size:.78rem; color:var(--text-muted); }
    .legend-row:last-child { margin-bottom:0; }

    /* ── RIWAYAT CARD ── */
    .riwayat-card { background:var(--card-bg); border:1px solid var(--border); border-radius:16px; box-shadow:0 2px 14px rgba(26,46,74,.06); overflow:hidden; margin-top:22px; animation:fadeUp .4s .15s ease both; }
    .rh-header { padding:18px 22px 15px; border-bottom:1px solid var(--border); background:var(--surface); display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; }
    .rh-title { font-family:'Playfair Display',serif; font-size:1rem; font-weight:700; color:var(--primary); margin:0; display:flex; align-items:center; gap:9px; }
    .rh-badge { font-size:.69rem; background:#dbeafe; color:#1d4ed8; padding:2px 9px; border-radius:20px; font-weight:700; }
    .search-wrap { position:relative; }
    .search-wrap .bi-search { position:absolute; left:10px; top:50%; transform:translateY(-50%); color:var(--text-muted); font-size:.8rem; pointer-events:none; }
    .tbl-search-input { border:1.5px solid var(--border); border-radius:9px; padding:8px 12px 8px 30px; font-size:.81rem; font-family:'Plus Jakarta Sans',sans-serif; color:var(--text-main); background:#fff; outline:none; width:200px; transition:all .2s; }
    .tbl-search-input:focus { border-color:var(--primary); width:220px; }

    .tbl-scroll-wrap { width:100%; overflow-x:auto; -webkit-overflow-scrolling:touch; }

    table.riwayat-tbl { width:100%; border-collapse:collapse; }
    table.riwayat-tbl thead tr { background:var(--surface); }
    table.riwayat-tbl thead th { padding:11px 14px; font-size:.71rem; font-weight:700; letter-spacing:.8px; text-transform:uppercase; color:var(--text-muted); border-bottom:1.5px solid var(--border); white-space:nowrap; }
    table.riwayat-tbl thead th.tc { text-align:center; }
    table.riwayat-tbl tbody tr { border-bottom:1px solid var(--border); transition:background .12s; }
    table.riwayat-tbl tbody tr:last-child { border-bottom:none; }
    table.riwayat-tbl tbody tr:hover { background:#f8f9fd; }
    table.riwayat-tbl tbody td { padding:12px 14px; font-size:.83rem; color:var(--text-main); vertical-align:middle; }
    table.riwayat-tbl tbody td.tc { text-align:center; }

    .t-num { font-size:.76rem; font-weight:600; color:var(--text-muted); }
    .t-nama { font-weight:600; }
    .t-kelas span { display:inline-block; background:#eef2ff; color:#3b52c4; border:1px solid #c7d2fe; border-radius:6px; padding:4px 10px; font-size:.76rem; font-weight:700; }
    .t-tanggal { color:var(--text-muted); font-size:.79rem; white-space:nowrap; }
    .t-nominal { font-weight:800; color:#166534; white-space:nowrap; }
    .badge-single { display:inline-flex; align-items:center; background:#dbeafe; color:#1d4ed8; border:1px solid #93c5fd; border-radius:5px; font-size:.67rem; padding:2px 8px; font-weight:700; white-space:nowrap; }
    .badge-multi  { display:inline-flex; align-items:center; background:#fef3c7; color:#92400e; border:1px solid #fcd34d; border-radius:5px; font-size:.67rem; padding:2px 8px; font-weight:700; white-space:nowrap; }
    .bulan-cell { display:flex; flex-direction:column; gap:4px; }
    .bulan-cell-row { display:flex; align-items:center; gap:7px; flex-wrap:wrap; }
    .bulan-cell-names { font-size:.79rem; color:var(--text-muted); line-height:1.4; }

    /* Approved by in table */
    .approved-by-cell { display:flex; align-items:center; gap:5px; font-size:.76rem; }
    .approved-by-cell i { color:#1d4ed8; font-size:.8rem; flex-shrink:0; }
    .approved-by-name { font-weight:600; color:#1d4ed8; }
    .approved-by-time { font-size:.7rem; color:var(--text-muted); display:block; margin-top:1px; }

    .act-group { display:flex; align-items:center; gap:5px; justify-content:center; }
    .btn-act { width:32px; height:32px; border-radius:9px; border:1.5px solid; display:flex; align-items:center; justify-content:center; font-size:.82rem; cursor:pointer; transition:all .2s; background:transparent; text-decoration:none; flex-shrink:0; }
    .btn-print-s { border-color:var(--info); color:var(--info); }
    .btn-print-s:hover { background:var(--info); color:#fff; box-shadow:0 3px 10px rgba(59,158,222,.3); transform:translateY(-1px); }
    .btn-print-m { border-color:var(--warning); color:var(--warning); }
    .btn-print-m:hover { background:var(--warning); color:#fff; box-shadow:0 3px 10px rgba(245,158,11,.3); transform:translateY(-1px); }

    .empty-tbl { text-align:center; padding:50px; color:var(--text-muted); }
    .empty-tbl i { font-size:2.5rem; display:block; margin-bottom:10px; opacity:.3; }
    .empty-tbl p { font-size:.84rem; margin:0; }
    .tbl-footer { padding:12px 18px; border-top:1px solid var(--border); display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:8px; }
    .tbl-footer .tf-count { font-size:.78rem; color:var(--text-muted); }
    .tbl-footer .tf-count strong { color:var(--primary); }

    /* Select2 */
    .select2-container--default .select2-selection--single { height:42px; border:1.5px solid var(--border); border-radius:9px; display:flex; align-items:center; }
    .select2-container--default .select2-selection--single .select2-selection__rendered { line-height:40px; padding-left:12px; font-size:.85rem; color:var(--text-main); }
    .select2-container--default .select2-selection--single .select2-selection__arrow { height:40px; }
    .select2-container { width:100% !important; }
    .select2-container--default.select2-container--focus .select2-selection--single { border-color:var(--primary); box-shadow:0 0 0 3px rgba(26,46,74,.1); }
    .select2-dropdown { border:1.5px solid var(--border); border-radius:0 0 9px 9px; }

    body.sb-closed #sidebar { transform:translateX(-100%); }
    body.sb-closed #main, body.sb-closed #footer { margin-left:0; width: 100%; }

    #footer {
        margin-left: var(--sidebar-w);
        width: calc(100% - var(--sidebar-w));
        padding:16px 28px; border-top:1px solid var(--border);
        text-align:center; font-size:.77rem; color:var(--text-muted); background:var(--card-bg);
    }
    #footer strong { color:var(--primary); }

    @media(min-width:769px) {
        .tbl-scroll-wrap { overflow-x: visible; }
        table.riwayat-tbl { table-layout: fixed; }
        table.riwayat-tbl thead th:nth-child(1),
        table.riwayat-tbl tbody td:nth-child(1) { width: 46px; }
        table.riwayat-tbl thead th:nth-child(2),
        table.riwayat-tbl tbody td:nth-child(2) { width: 18%; }
        table.riwayat-tbl thead th:nth-child(3),
        table.riwayat-tbl tbody td:nth-child(3) { width: 90px; }
        table.riwayat-tbl thead th:nth-child(4),
        table.riwayat-tbl tbody td:nth-child(4) { width: auto; }
        table.riwayat-tbl thead th:nth-child(5),
        table.riwayat-tbl tbody td:nth-child(5) { width: 100px; white-space: nowrap; }
        table.riwayat-tbl thead th:nth-child(6),
        table.riwayat-tbl tbody td:nth-child(6) { width: 115px; white-space: nowrap; }
        table.riwayat-tbl thead th:nth-child(7),
        table.riwayat-tbl tbody td:nth-child(7) { width: 160px; }
        table.riwayat-tbl thead th:nth-child(8),
        table.riwayat-tbl tbody td:nth-child(8) { width: 64px; white-space: nowrap; }
        .t-kelas span { white-space: nowrap; }
    }

    @media(max-width:768px) {
        :root { --header-h: 56px; --sidebar-w: 240px; }
        #sidebar { transform: translateX(-100%); z-index: 950; width: var(--sidebar-w); top: var(--header-h); box-shadow: none; }
        body.sb-open #sidebar { transform: translateX(0); box-shadow: 4px 0 24px rgba(0,0,0,.18); }
        body.sb-open .sb-overlay { display: block; }
        #main { margin-left: 0 !important; width: 100% !important; padding: calc(var(--header-h) + 14px) 12px 20px !important; overflow-x: hidden; }
        #footer { margin-left: 0 !important; width: 100% !important; font-size: .72rem; padding: 12px 14px; }
        #header { padding: 0 10px; overflow: visible !important; }
        .hd-pinfo { display: none !important; }
        .hd-profile .bi-chevron-down { display: none !important; }
        .hd-profile { gap: 0; padding: 5px; }
        .hd-right { gap: 4px; }
        .notif-dropdown, .dd-profile-menu { max-width: calc(100vw - 20px); right: 0 !important; left: auto !important; }
        .sb-logo img { width: 60px; }
        .sb-logo { padding: 14px 11px 10px; }
        .pg-header h1 { font-size: 1.2rem; }
        .data-card { border-radius: 12px; }
        .dc-header { padding: 14px 16px 12px; flex-direction: column; align-items: flex-start; }
        .dc-title { font-size: .95rem; }
        .dc-body { padding: 14px; }
        .field-row { flex-direction: column; gap: 5px; margin-bottom: 12px; }
        .field-label { min-width: unset; padding-top: 0 !important; font-size: .79rem; }
        .field-input { width: 100%; }
        .siswa-row { flex-direction: column; gap: 8px; }
        .siswa-row .sel-tingkat { flex: unset; width: 100%; }
        .siswa-row .sel-kelas { width: 100%; }
        .mode-toggle-wrap { gap: 4px; padding: 4px; margin-bottom: 16px; }
        .mode-btn { padding: 9px 8px; font-size: .78rem; gap: 5px; }
        .bulan-grid { grid-template-columns: repeat(2, 1fr); gap: 7px; }
        .bulan-check-item { padding: 8px 10px; font-size: .79rem; }
        .rh-header { padding: 12px 14px; flex-direction: column; align-items: flex-start; gap: 8px; }
        .search-wrap { width: 100%; }
        .tbl-search-input { width: 100% !important; box-sizing: border-box; }
        .tbl-scroll-wrap { overflow-x: auto; -webkit-overflow-scrolling: touch; }
        table.riwayat-tbl { min-width: 700px; table-layout: auto; }
        .btn-save, .btn-cancel { font-size: .8rem; padding: 9px 18px; }
        .approved-banner { font-size: .77rem; }
    }
    @media(max-width:420px) {
        #main { padding: calc(var(--header-h) + 12px) 10px 16px !important; }
        .mode-btn span { font-size: .72rem; }
        .dc-body { padding: 12px; }
        .bulan-check-item { padding: 7px 8px; font-size: .75rem; }
        .btn-save, .btn-cancel { width: 100%; justify-content: center; }
    }
    @media(max-width:360px) {
        :root { --header-h: 52px; }
        #main { padding: calc(var(--header-h) + 10px) 9px 14px !important; }
        .mode-btn span { display: none; }
        .hd-toggle { font-size: 1.15rem; }
        .bulan-grid { grid-template-columns: repeat(2, 1fr); }
    }

    @keyframes fadeUp { from{opacity:0;transform:translateY(14px)} to{opacity:1;transform:translateY(0)} }
    @keyframes pulse  { 0%,100%{transform:scale(1)} 50%{transform:scale(1.15)} }
    .pulse-anim { animation:pulse 1.5s infinite; }
    </style>
</head>
<body>

<!-- ══════ HEADER ══════ -->
<header id="header">
    <div class="hd-left">
        <i class="bi bi-list hd-toggle" id="toggleSidebar"></i>
    </div>
    <div class="hd-right">

        <!-- Bell Notifikasi -->
        <div class="dropdown">
            <div class="hd-notif-btn" data-bs-toggle="dropdown" aria-expanded="false" role="button">
                <i class="bi bi-bell<?= $jumlahNotif > 0 ? '-fill' : '' ?>"></i>
                <?php if ($totalNotifikasi > 0): ?>
                    <span class="hd-notif-count<?= $jumlahNotif > 0 ? ' pulse-anim' : '' ?>">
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
            <a class="sb-link <?= $isTransaksi?'open':'' ?>" data-bs-toggle="collapse" data-bs-target="#sub-trx" aria-expanded="<?= $isTransaksi?'true':'false' ?>">
                <i class="bi bi-wallet2"></i> Transaksi <i class="bi bi-chevron-down chev"></i>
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
            <a class="sb-link <?= $isLaporan?'open':'' ?>" data-bs-toggle="collapse" data-bs-target="#sub-lap" aria-expanded="<?= $isLaporan?'true':'false' ?>">
                <i class="bi bi-file-earmark-bar-graph"></i> Laporan <i class="bi bi-chevron-down chev"></i>
            </a>
            <ul class="sb-sub collapse <?= $isLaporan?'show':'' ?>" id="sub-lap">
                <li><a href="monitoring_pembayaran.php" class="sb-sub-item <?= $page=='monitoring_pembayaran.php'?'active':'' ?>">Rekap Pembayaran</a></li>
                <li><a href="laporan_spp.php"           class="sb-sub-item <?= $page=='laporan_spp.php'?'active':'' ?>">Laporan Lunas</a></li>
                <li><a href="lapTunggakan.php"          class="sb-sub-item <?= $page=='lapTunggakan.php'?'active':'' ?>">Laporan Tunggakan</a></li>
            </ul>
        </li>
    </ul>
</aside>

<!-- ══════ MAIN ══════ -->
<main id="main">

    <div class="pg-header">
        <h1>Pembayaran Tunai</h1>
        <nav><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="dashboard.php"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item">Transaksi</li>
            <li class="breadcrumb-item active">Pembayaran Tunai</li>
        </ol></nav>
    </div>

    <div class="row g-4">

        <!-- ── KOLOM FORM ── -->
        <div class="col-12 col-lg-8">

            <div class="section-label"><span>Input Pembayaran</span></div>
            <div class="data-card">
                <div class="dc-header">
                    <div>
                        <p class="dc-title">Form Pembayaran SPP</p>
                        <p class="dc-sub">Catat pembayaran tunai siswa — otomatis LUNAS oleh Bendahara</p>
                    </div>
                    <a href="pembayaran_tunai.php" class="btn-cancel" style="height:38px; padding:0 16px; font-size:.8rem;">
                        <i class="bi bi-arrow-clockwise"></i> Refresh
                    </a>
                </div>
                <div class="dc-body">

                    <!-- Info banner Bendahara -->
                    <div class="approved-banner">
                        <i class="bi bi-patch-check-fill"></i>
                        <div>
                            Pembayaran tunai oleh <strong>Bendahara</strong> langsung tercatat
                            <span>LUNAS</span> tanpa perlu verifikasi tambahan.
                            &nbsp;<strong>Approved by: <?= htmlspecialchars($nama_user) ?></strong>
                        </div>
                    </div>

                    <div class="mode-toggle-wrap">
                        <button type="button" class="mode-btn active" data-mode="single">
                            <i class="bi bi-check-lg"></i><span>Bayar 1 Bulan</span>
                        </button>
                        <button type="button" class="mode-btn" data-mode="multiple">
                            <i class="bi bi-check2-all"></i><span>Bayar Beberapa Bulan</span>
                        </button>
                    </div>

                    <form method="POST" id="formBayar">
                        <input type="hidden" name="mode_bayar" id="mode_bayar" value="single">

                        <div class="field-row">
                            <div class="field-label">Tahun Ajaran</div>
                            <div class="field-input">
                                <select name="id_tahun" id="id_tahun" class="form-select">
                                    <option value="">-- Pilih Tahun Ajaran --</option>
                                    <?php if ($listTa && mysqli_num_rows($listTa) > 0): mysqli_data_seek($listTa, 0); while ($ta = mysqli_fetch_assoc($listTa)): ?>
                                    <option value="<?= $ta['id_tahun'] ?>" <?= ($ta['status']=='aktif')?'selected':'' ?>>
                                        <?= htmlspecialchars($ta['tahun_ajaran']) ?><?= ($ta['status']=='aktif') ? ' (Aktif)' : '' ?>
                                    </option>
                                    <?php endwhile; endif; ?>
                                </select>
                            </div>
                        </div>

                        <div class="field-row align-top">
                            <div class="field-label" style="padding-top:10px;">Pilih Siswa</div>
                            <div class="field-input">
                                <div class="siswa-row">
                                    <div class="sel-tingkat">
                                        <select id="tingkat" class="form-select">
                                            <option value="">- Tingkat -</option>
                                            <option value="X">Kelas X</option>
                                            <option value="XI">Kelas XI</option>
                                            <option value="XII">Kelas XII</option>
                                        </select>
                                    </div>
                                    <div class="sel-kelas">
                                        <select id="kelas" class="form-select" disabled><option value="">- Pilih Kelas -</option></select>
                                    </div>
                                </div>
                                <select name="id_siswa" id="siswa" class="form-select" disabled>
                                    <option value="">-- Cari Nama Siswa --</option>
                                </select>
                            </div>
                        </div>

                        <!-- Mode Single -->
                        <div id="sectionSingle">
                            <div class="field-row align-top">
                                <div class="field-label" style="padding-top:10px;">Bulan Tagihan</div>
                                <div class="field-input">
                                    <select name="bulan" id="bulan" class="form-select" disabled>
                                        <option value="">-- Pilih Siswa Dulu --</option>
                                    </select>
                                    <div class="bulan-strip" id="bulanInfoStrip"></div>
                                </div>
                            </div>
                            <div class="field-row">
                                <div class="field-label">Nominal Tunai</div>
                                <div class="field-input">
                                    <div class="nominal-wrap">
                                        <span class="nominal-prefix">Rp</span>
                                        <input type="text" name="jumlah" id="nominal" class="form-control nominal-input" value="75,000">
                                    </div>
                                    <div class="nominal-hint"><i class="bi bi-pencil-square"></i> Ubah nominal jika diperlukan</div>
                                </div>
                            </div>
                        </div>

                        <!-- Mode Multiple -->
                        <div id="sectionMultiple" style="display:none;">
                            <div class="field-row align-top">
                                <div class="field-label" style="padding-top:6px;">Pilih Bulan</div>
                                <div class="field-input">
                                    <div id="bulanCheckboxContainer">
                                        <div class="empty-ph"><i class="bi bi-calendar3"></i><p>Pilih siswa terlebih dahulu</p></div>
                                    </div>
                                    <div class="summary-box" id="summaryBox">
                                        <div class="sb-row">
                                            <div><div class="sb-lbl">Bulan Dipilih</div><div class="sb-val" id="totalBulan">0 bulan</div></div>
                                            <div style="text-align:right;"><div class="sb-lbl">Total Bayar</div><div class="sb-val" id="totalNominal">Rp 0</div></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Approved By field (hidden) -->

                        <div class="field-divider"></div>
                        <div class="d-flex align-items-center gap-3 flex-wrap">
                            <button type="submit" name="simpan" class="btn-save">
                                <i class="bi bi-download"></i> Simpan &amp; Lunas
                            </button>
                            <a href="pembayaran_tunai.php" class="btn-cancel">
                                <i class="bi bi-x-circle"></i> Batal
                            </a>
                        </div>
                    </form>

                </div>
            </div>

        </div>

        <!-- ── KOLOM INFO ── -->
        <div class="col-12 col-lg-4">
            <div class="info-card">
                <div class="ic-header blue"><i class="bi bi-info-circle-fill"></i> Pilihan Mode Pembayaran</div>
                <div class="ic-body">
                    <div class="ic-item"><span class="dot">●</span><span><strong>Bayar 1 Bulan:</strong> Hanya bulan berikutnya yang belum dibayar yang dapat dipilih.</span></div>
                    <div class="ic-item"><span class="dot">●</span><span><strong>Bayar Beberapa Bulan:</strong> Centang beberapa bulan untuk melunasi sekaligus.</span></div>
                </div>
            </div>
            <div class="info-card">
                <div class="ic-header green"><i class="bi bi-shield-check-fill"></i> Aturan Pembayaran</div>
                <div class="ic-body">
                    <div class="ic-item"><span class="dot">●</span><span>Pembayaran harus <strong>berurutan</strong> dari bulan pertama</span></div>
                    <div class="ic-item"><span class="dot">●</span><span>Tidak boleh melewati (loncat) bulan</span></div>
                    <div class="ic-item"><span class="dot">●</span><span>Bulan yang sudah lunas tidak bisa dibayar ulang</span></div>
                </div>
            </div>
            <div class="info-card">
                <div class="ic-header gray"><i class="bi bi-palette2"></i> Keterangan Status Bulan</div>
                <div class="ic-body">
                    <div class="legend-row"><span class="bs-pill lunas">Juli</span><span>Sudah lunas</span></div>
                    <div class="legend-row"><span class="bs-pill aktif">Agustus</span><span>Dapat dipilih</span></div>
                    <div class="legend-row"><span class="bs-pill locked">September</span><span>Belum giliran — terkunci</span></div>
                </div>
            </div>
        </div>

    </div>

    <!-- ── RIWAYAT ── -->
    <div class="section-label" style="margin-top:24px;"><span>Riwayat 50 Transaksi Terakhir</span></div>
    <div class="riwayat-card">
        <div class="rh-header">
            <h5 class="rh-title">
                <i class="bi bi-clock-history" style="color:var(--info);"></i>
                Riwayat Pembayaran Tunai
                <span class="rh-badge">50 Terbaru</span>
            </h5>
            <div class="search-wrap">
                <i class="bi bi-search"></i>
                <input type="text" id="tblSearch" class="tbl-search-input" placeholder="Cari nama / kelas...">
            </div>
        </div>

        <div class="tbl-scroll-wrap">
            <table class="riwayat-tbl">
                <thead>
                    <tr>
                        <th class="tc">No</th>
                        <th>Nama Siswa</th>
                        <th class="tc">Kelas</th>
                        <th>Bulan</th>
                        <th>Tanggal</th>
                        <th>Nominal</th>
                        <th>Approved By</th>
                        <th class="tc">Aksi</th>
                    </tr>
                </thead>
                <tbody id="tblBody">
                <?php
                $no = 1;
                if ($qRiwayat && mysqli_num_rows($qRiwayat) > 0):
                    while ($row = mysqli_fetch_assoc($qRiwayat)):
                        $tgl_fmt      = date('d/m/Y', strtotime($row['tanggal']));
                        $tgl_approved = !empty($row['approved_at']) ? date('d/m/Y H:i', strtotime($row['approved_at'])) : '-';
                        $jml_bulan    = (int)$row['jml_bulan'];
                        $bulan_list   = $row['bulan_list'];
                        $total_fmt    = 'Rp ' . number_format($row['total_bayar'], 0, ',', '.');
                        $is_multi     = ($row['mode_transaksi'] === 'multi');
                        $bulan_single = explode(', ', $bulan_list)[0];
                        $nm_approved  = !empty($row['nama_approved']) ? $row['nama_approved'] : ($row['approved_by'] ? 'ID: '.$row['approved_by'] : '-');
                        $jb_approved  = !empty($row['jabatan_approved']) ? $row['jabatan_approved'] : 'Bendahara';
                ?>
                <tr>
                    <td class="tc t-num"><?= $no++ ?></td>
                    <td class="t-nama"><?= htmlspecialchars($row['nama_lengkap']) ?></td>
                    <td class="t-kelas tc"><span><?= htmlspecialchars($row['kelas']) ?></span></td>
                    <td>
                        <?php if ($is_multi): ?>
                        <div class="bulan-cell">
                            <div class="bulan-cell-row"><span class="badge-multi">MULTI &bull; <?= $jml_bulan ?> bln</span></div>
                            <div class="bulan-cell-names"><?= htmlspecialchars($bulan_list) ?></div>
                        </div>
                        <?php else: ?>
                        <div class="bulan-cell-row">
                            <span class="badge-single">1 BULAN</span>
                            <span style="font-weight:600; color:var(--info);"><?= htmlspecialchars($bulan_single) ?></span>
                        </div>
                        <?php endif; ?>
                    </td>
                    <td class="t-tanggal"><?= $tgl_fmt ?></td>
                    <td class="t-nominal"><?= $total_fmt ?></td>
                    <td>
                        <div class="approved-by-cell">
                            <i class="bi bi-person-check-fill"></i>
                            <div>
                                <span class="approved-by-name"><?= htmlspecialchars($nm_approved) ?></span>
                                <span class="approved-by-time"><?= $tgl_approved ?></span>
                            </div>
                        </div>
                    </td>
                    <td class="tc">
                        <div class="act-group">
                            <?php if ($is_multi): ?>
                            <button class="btn-act btn-print-m js-print-multi" title="Cetak Kwitansi"
                                data-id="<?= $row['id_pembayaran'] ?>"
                                data-nama="<?= htmlspecialchars($row['nama_lengkap'], ENT_QUOTES) ?>"
                                data-kelas="<?= htmlspecialchars($row['kelas'], ENT_QUOTES) ?>"
                                data-ta="<?= htmlspecialchars($row['tahun_ajaran'], ENT_QUOTES) ?>"
                                data-tanggal="<?= $tgl_fmt ?>"
                                data-bulan="<?= htmlspecialchars($bulan_list, ENT_QUOTES) ?>"
                                data-approved="<?= htmlspecialchars($nm_approved, ENT_QUOTES) ?>"
                                data-jabatan="<?= htmlspecialchars($jb_approved, ENT_QUOTES) ?>">
                                <i class="bi bi-printer-fill"></i>
                            </button>
                            <?php else: ?>
                            <button class="btn-act btn-print-s js-print-single" title="Cetak Kwitansi"
                                data-id="<?= $row['id_pembayaran'] ?>"
                                data-nama="<?= htmlspecialchars($row['nama_lengkap'], ENT_QUOTES) ?>"
                                data-kelas="<?= htmlspecialchars($row['kelas'], ENT_QUOTES) ?>"
                                data-bulan="<?= htmlspecialchars($bulan_single, ENT_QUOTES) ?>"
                                data-ta="<?= htmlspecialchars($row['tahun_ajaran'], ENT_QUOTES) ?>"
                                data-nominal="<?= $total_fmt ?>"
                                data-tanggal="<?= $tgl_fmt ?>"
                                data-approved="<?= htmlspecialchars($nm_approved, ENT_QUOTES) ?>"
                                data-jabatan="<?= htmlspecialchars($jb_approved, ENT_QUOTES) ?>">
                                <i class="bi bi-printer"></i>
                            </button>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endwhile; else: ?>
                <tr><td colspan="8">
                    <div class="empty-tbl">
                        <i class="bi bi-inbox"></i>
                        <p>Belum ada riwayat pembayaran tunai</p>
                    </div>
                </td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($qRiwayat && mysqli_num_rows($qRiwayat) > 0): ?>
        <div class="tbl-footer">
            <div class="tf-count">Menampilkan <strong>50</strong> transaksi tunai terbaru</div>
        </div>
        <?php endif; ?>
    </div>

</main>

<footer id="footer">
    &copy; <?= date('Y') ?> &nbsp;&mdash;&nbsp; <strong>MA Ma'arif Cilageni Kadungora</strong>. All Rights Reserved.
</footer>

<!-- ══════ PRINT SINGLE ══════ -->
<div id="printSingle" style="display:none;">
<div style="font-family:'Times New Roman',Times,serif;max-width:640px;margin:0 auto;padding:28px 36px;border:3px double #1a1a1a;">
    <table style="width:100%;border-collapse:collapse;margin-bottom:0;"><tr>
        <td style="width:85px;vertical-align:middle;padding-right:10px;"><img src="../assets/img/logo-ma.png" alt="Logo" style="width:78px;height:78px;object-fit:contain;display:block;"></td>
        <td style="vertical-align:middle;text-align:center;padding:0;">
            <div style="font-size:1.5rem;font-weight:900;color:#000;letter-spacing:.5px;margin-bottom:5px;">MA MA'ARIF CILAGENI KADUNGORA</div>
            <div style="font-size:.75rem;color:#222;margin-bottom:2px;">Jalan Raya Rancasalak No. 217, Cilageni, Kadungora</div>
            <div style="font-size:.75rem;color:#222;">Kabupaten Garut &ndash; Jawa Barat 44151</div>
        </td>
    </tr></table>
    <hr style="border:none;border-top:4px solid #000;margin:8px 0 2px 0;">
    <hr style="border:none;border-top:1px solid #000;margin:0 0 16px 0;">
    <div style="text-align:center;margin-bottom:14px;">
        <div style="font-size:1rem;font-weight:900;text-decoration:underline;letter-spacing:2px;text-transform:uppercase;color:#000;">KWITANSI PEMBAYARAN SPP</div>
        <div style="font-size:.72rem;color:#555;margin-top:3px;font-style:italic;">Pembayaran 1 (Satu) Bulan</div>
    </div>
    <table style="width:100%;font-size:.85rem;margin-bottom:12px;"><tr>
        <td style="width:50%;vertical-align:top;"><span style="color:#555;">No. Kwitansi</span> &nbsp;:&nbsp; <strong id="ps_no"></strong></td>
        <td style="width:50%;text-align:right;vertical-align:top;"><span style="color:#555;">Tanggal</span> &nbsp;:&nbsp; <strong id="ps_tanggal"></strong></td>
    </tr></table>
    <div style="font-size:.87rem;margin-bottom:14px;border-top:1px solid #ccc;padding-top:10px;">
        <div style="display:table;width:100%;padding:5px 0;border-bottom:1px solid #eee;"><span style="display:table-cell;width:180px;color:#555;">Nama Siswa</span><span style="display:table-cell;font-weight:700;">: <span id="ps_nama"></span></span></div>
        <div style="display:table;width:100%;padding:5px 0;border-bottom:1px solid #eee;"><span style="display:table-cell;width:180px;color:#555;">Kelas</span><span style="display:table-cell;font-weight:700;">: <span id="ps_kelas"></span></span></div>
        <div style="display:table;width:100%;padding:5px 0;border-bottom:1px solid #eee;"><span style="display:table-cell;width:180px;color:#555;">Tahun Ajaran</span><span style="display:table-cell;font-weight:700;">: <span id="ps_ta"></span></span></div>
        <div style="display:table;width:100%;padding:5px 0;border-bottom:1px solid #eee;"><span style="display:table-cell;width:180px;color:#555;">Bulan Pembayaran</span><span style="display:table-cell;font-weight:700;color:#1565c0;">: <span id="ps_bulan"></span></span></div>
        <div style="display:table;width:100%;padding:5px 0;border-bottom:1px solid #eee;"><span style="display:table-cell;width:180px;color:#555;">Jenis Pembayaran</span><span style="display:table-cell;font-weight:700;">: SPP Bulanan</span></div>
        <div style="display:table;width:100%;padding:5px 0;border-bottom:1px solid #eee;"><span style="display:table-cell;width:180px;color:#555;">Metode Pembayaran</span><span style="display:table-cell;font-weight:700;">: CASH / Tunai</span></div>
        <div style="display:table;width:100%;padding:5px 0;border-bottom:1px solid #eee;"><span style="display:table-cell;width:180px;color:#555;">Disetujui Oleh</span><span style="display:table-cell;font-weight:700;color:#1d4ed8;">: <span id="ps_approved"></span> <em style="font-size:.75rem;color:#888;">(<span id="ps_jabatan_approved"></span>)</em></span></div>
        <div style="display:table;width:100%;padding:8px 0;margin-top:4px;border-top:2px solid #0a0a0a;"><span style="display:table-cell;width:180px;font-weight:800;">JUMLAH DIBAYAR</span><span style="display:table-cell;font-weight:900;color:#1b5e20;font-size:1.05rem;">: <span id="ps_nominal"></span></span></div>
    </div>
    <div style="text-align:center;margin-bottom:20px;"><span style="display:inline-block;background:#1b5e20;color:#fff;font-weight:900;font-size:.88rem;padding:6px 36px;border-radius:4px;letter-spacing:1.5px;">&#10003; &nbsp;LUNAS</span></div>
    <table style="width:100%;font-size:.82rem;color:#333;margin-top:4px;"><tr>
        <td style="width:60%;"></td>
        <td style="width:40%;text-align:center;">
            <div>Mengetahui,</div><div style="font-weight:700;"><span id="ps_jabatan_ttd"></span></div>
            <div style="height:60px;"></div>
            <div style="border-top:1.5px solid #333;padding-top:4px;display:inline-block;min-width:160px;font-weight:700;"><span id="ps_nama_ttd"></span></div>
        </td>
    </tr></table>
    <div style="margin-top:18px;border-top:1px dashed #bbb;padding-top:7px;text-align:center;font-size:.67rem;color:#aaa;font-style:italic;">Kwitansi ini merupakan bukti pembayaran yang sah &mdash; Harap disimpan dengan baik</div>
</div>
</div>

<!-- ══════ PRINT MULTI ══════ -->
<div id="printMultiple" style="display:none;">
<div style="font-family:'Times New Roman',Times,serif;max-width:640px;margin:0 auto;padding:28px 36px;border:3px double #1a1a1a;">
    <table style="width:100%;border-collapse:collapse;margin-bottom:0;"><tr>
        <td style="width:85px;vertical-align:middle;padding-right:10px;"><img src="../assets/img/logo-ma.png" alt="Logo" style="width:78px;height:78px;object-fit:contain;display:block;"></td>
        <td style="vertical-align:middle;text-align:center;padding:0;">
            <div style="font-size:1.5rem;font-weight:900;color:#000;letter-spacing:.5px;margin-bottom:5px;">MA MA'ARIF CILAGENI KADUNGORA</div>
            <div style="font-size:.75rem;color:#222;margin-bottom:2px;">Jalan Raya Rancasalak No. 217, Cilageni, Kadungora</div>
            <div style="font-size:.75rem;color:#222;">Kabupaten Garut &ndash; Jawa Barat 44151</div>
        </td>
    </tr></table>
    <hr style="border:none;border-top:4px solid #000;margin:8px 0 2px 0;">
    <hr style="border:none;border-top:1px solid #000;margin:0 0 16px 0;">
    <div style="text-align:center;margin-bottom:14px;">
        <div style="font-size:1rem;font-weight:900;text-decoration:underline;letter-spacing:2px;text-transform:uppercase;color:#000;">KWITANSI PEMBAYARAN SPP</div>
        <div style="font-size:.72rem;color:#555;margin-top:3px;font-style:italic;">Pembayaran Beberapa Bulan (Lunas)</div>
    </div>
    <table style="width:100%;font-size:.85rem;margin-bottom:12px;"><tr>
        <td style="width:50%;vertical-align:top;"><span style="color:#555;">No. Kwitansi</span> &nbsp;:&nbsp; <strong id="pm_no"></strong></td>
        <td style="width:50%;text-align:right;vertical-align:top;"><span style="color:#555;">Tanggal</span> &nbsp;:&nbsp; <strong id="pm_tanggal"></strong></td>
    </tr></table>
    <div style="font-size:.87rem;margin-bottom:14px;border-top:1px solid #ccc;padding-top:10px;">
        <div style="display:table;width:100%;padding:5px 0;border-bottom:1px solid #eee;"><span style="display:table-cell;width:180px;color:#555;">Nama Siswa</span><span style="display:table-cell;font-weight:700;">: <span id="pm_nama"></span></span></div>
        <div style="display:table;width:100%;padding:5px 0;border-bottom:1px solid #eee;"><span style="display:table-cell;width:180px;color:#555;">Kelas</span><span style="display:table-cell;font-weight:700;">: <span id="pm_kelas"></span></span></div>
        <div style="display:table;width:100%;padding:5px 0;border-bottom:1px solid #eee;"><span style="display:table-cell;width:180px;color:#555;">Tahun Ajaran</span><span style="display:table-cell;font-weight:700;">: <span id="pm_ta"></span></span></div>
        <div style="display:table;width:100%;padding:5px 0;border-bottom:1px solid #eee;"><span style="display:table-cell;width:180px;color:#555;">Jenis Pembayaran</span><span style="display:table-cell;font-weight:700;">: SPP Bulanan</span></div>
        <div style="display:table;width:100%;padding:5px 0;border-bottom:1px solid #eee;"><span style="display:table-cell;width:180px;color:#555;">Metode Pembayaran</span><span style="display:table-cell;font-weight:700;">: CASH / Tunai</span></div>
        <div style="display:table;width:100%;padding:5px 0;border-bottom:1px solid #eee;"><span style="display:table-cell;width:180px;color:#555;">Disetujui Oleh</span><span style="display:table-cell;font-weight:700;color:#1d4ed8;">: <span id="pm_approved"></span> <em style="font-size:.75rem;color:#888;">(<span id="pm_jabatan_approved"></span>)</em></span></div>
    </div>
    <table style="width:100%;font-size:.85rem;border-collapse:collapse;margin-bottom:12px;">
        <thead><tr style="border-bottom:2px solid #0a0a0a;">
            <td style="padding:6px 4px;font-weight:700;font-size:.78rem;text-align:center;width:36px;">No</td>
            <td style="padding:6px 8px;font-weight:700;font-size:.78rem;">Bulan Pembayaran</td>
            <td style="padding:6px 8px;font-weight:700;font-size:.78rem;text-align:right;">Jumlah</td>
        </tr></thead>
        <tbody id="pm_bulan_rows"></tbody>
        <tfoot><tr style="border-top:2px solid #0a0a0a;">
            <td colspan="2" style="padding:8px;font-weight:900;font-size:.88rem;text-align:right;">TOTAL YANG DIBAYAR</td>
            <td style="padding:8px;font-weight:900;color:#1b5e20;font-size:1.05rem;text-align:right;"><span id="pm_total"></span></td>
        </tr></tfoot>
    </table>
    <div style="text-align:center;margin-bottom:20px;"><span style="display:inline-block;background:#1b5e20;color:#fff;font-weight:900;font-size:.88rem;padding:6px 36px;border-radius:4px;letter-spacing:1.5px;">&#10003; &nbsp;LUNAS</span></div>
    <table style="width:100%;font-size:.82rem;color:#333;margin-top:4px;"><tr>
        <td style="width:60%;"></td>
        <td style="width:40%;text-align:center;">
            <div>Mengetahui,</div><div style="font-weight:700;"><span id="pm_jabatan_ttd"></span></div>
            <div style="height:60px;"></div>
            <div style="border-top:1.5px solid #333;padding-top:4px;display:inline-block;min-width:160px;font-weight:700;"><span id="pm_nama_ttd"></span></div>
        </td>
    </tr></table>
    <div style="margin-top:18px;border-top:1px dashed #bbb;padding-top:7px;text-align:center;font-size:.67rem;color:#aaa;font-style:italic;">Kwitansi ini merupakan bukti pembayaran yang sah &mdash; Harap disimpan dengan baik</div>
</div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="../assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/main.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
$(document).ready(function () {

    /* ── Sidebar toggle ── */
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

    <?php if ($swal_icon): ?>
    Swal.fire({
        icon: '<?= $swal_icon ?>',
        title: '<?= addslashes($swal_title) ?>',
        text: '<?= addslashes($swal_text) ?>',
        confirmButtonColor: '#1a2e4a',
        confirmButtonText: 'OK'
    });
    <?php endif; ?>

    /* ── Mode Toggle ── */
    $('.mode-btn').on('click', function () {
        $('.mode-btn').removeClass('active');
        $(this).addClass('active');
        var mode = $(this).data('mode');
        $('#mode_bayar').val(mode);
        if (mode === 'single') { $('#sectionSingle').show(); $('#sectionMultiple').hide(); }
        else { $('#sectionSingle').hide(); $('#sectionMultiple').show(); }
    });

    /* ── Tingkat → Kelas ── */
    $('#tingkat').on('change', function () {
        var t = $(this).val();
        $('#kelas').prop('disabled', true).html('<option value="">- Pilih Kelas -</option>');
        $('#siswa').prop('disabled', true).html('<option value="">-- Cari Nama Siswa --</option>');
        resetBulan();
        if (t) { $.get('get_kelas.php', { tingkat: t }, function (res) { $('#kelas').html(res).prop('disabled', false); }); }
    });

    /* ── Kelas → Siswa ── */
    $('#kelas').on('change', function () {
        var k = $(this).val();
        $('#siswa').prop('disabled', true).html('<option value="">-- Pilih Siswa --</option>');
        resetBulan();
        if (k) {
            $.get('get_siswa.php', { kelas: k }, function (res) {
                $('#siswa').html('<option value="">-- Cari Nama Siswa --</option>' + res)
                    .prop('disabled', false)
                    .select2({ width: '100%', placeholder: 'Cari nama siswa...' });
            });
        }
    });

    /* ── Siswa → Bulan ── */
    $('#siswa').on('change', function () {
        var idSiswa = $(this).val();
        var idTahun = $('#id_tahun').val();
        resetBulan();
        if (!idSiswa || !idTahun) return;

        $.getJSON('cek_bulan_dibayar.php', { id_siswa: idSiswa, id_tahun: idTahun }, function (bulanLunas) {
            var urut = ['Juli','Agustus','September','Oktober','November','Desember','Januari','Februari','Maret','April','Mei','Juni'];
            var namaBulan = {
                'Januari':'Januari','Februari':'Februari','Maret':'Maret','April':'April',
                'Mei':'Mei','Juni':'Juni','Juli':'Juli','Agustus':'Agustus',
                'September':'September','Oktober':'Oktober','November':'November','Desember':'Desember'
            };
            var bulanSekarang = new Date().toLocaleString('id-ID', { month: 'long' });
            bulanSekarang = namaBulan[bulanSekarang] || 'Juni';
            var idxBulanSekarang = urut.indexOf(bulanSekarang);
            if (idxBulanSekarang === -1) idxBulanSekarang = 11;

            var optHtml = '<option value="">-- Pilih Bulan --</option>';
            var sudahAdaBoleh = false;
            var stripHtml = '';

            urut.forEach(function (b) {
                var lunas = bulanLunas.includes(b);
                var disabled = '', keterangan = '', badgeClass = '';
                if (lunas) { disabled = 'disabled'; keterangan = ' ✓ Lunas'; badgeClass = 'lunas'; }
                else if (!sudahAdaBoleh) { sudahAdaBoleh = true; badgeClass = 'aktif'; }
                else { disabled = 'disabled'; keterangan = ' (belum giliran)'; badgeClass = 'locked'; }
                optHtml  += '<option value="' + b + '" ' + disabled + '>' + b + keterangan + '</option>';
                stripHtml += '<span class="bs-pill ' + badgeClass + '">' + b + '</span>';
            });

            $('#bulan').html(optHtml).prop('disabled', false);
            $('#bulanInfoStrip').html(stripHtml);

            var cbHtml = '<div class="bulan-grid">';
            urut.forEach(function (b, idx) {
                var lunas = bulanLunas.includes(b);
                var belumWaktunya = idx > idxBulanSekarang;
                var isDisabled = lunas || belumWaktunya;
                var itemClass = lunas ? 'lunas' : (belumWaktunya ? 'locked' : '');
                cbHtml += '<label class="bulan-check-item ' + itemClass + '">';
                cbHtml += '<input type="checkbox" name="bulan_checkbox[]" value="' + b + '" class="bulan-check"' + (isDisabled ? ' disabled' : '') + (lunas ? ' checked' : '') + '>';
                cbHtml += '<span>' + b + '</span>';
                if (lunas) cbHtml += '<span class="badge-lunas">Lunas</span>';
                else if (belumWaktunya) cbHtml += '<span class="badge-belum">Terkunci</span>';
                cbHtml += '</label>';
            });
            cbHtml += '</div>';
            $('#bulanCheckboxContainer').html(cbHtml);
            updateSummary();
            $('.bulan-check:not(:disabled)').on('change', updateSummary);
        });
    });

    $('#id_tahun').on('change', function () {
        if ($('#siswa').val()) $('#siswa').trigger('change');
    });

    function updateSummary() {
        var c = $('.bulan-check:not(:disabled):checked').length;
        if (c > 0) {
            $('#summaryBox').show();
            $('#totalBulan').text(c + ' bulan');
            $('#totalNominal').text('Rp ' + (c * 75000).toLocaleString('id-ID'));
        } else { $('#summaryBox').hide(); }
    }

    function resetBulan() {
        $('#bulan').prop('disabled', true).html('<option value="">-- Pilih Siswa Dulu --</option>');
        $('#bulanInfoStrip').html('');
        $('#bulanCheckboxContainer').html('<div class="empty-ph"><i class="bi bi-calendar3"></i><p>Pilih siswa terlebih dahulu</p></div>');
        $('#summaryBox').hide();
    }

    $('#nominal').on('input', function () {
        var val = $(this).val().replace(/\D/g, '');
        $(this).val(parseInt(val || 0).toLocaleString('id-ID'));
    });

    $('#tblSearch').on('input', function () {
        var q = $(this).val().toLowerCase();
        $('#tblBody tr').each(function () {
            $(this).toggle($(this).text().toLowerCase().indexOf(q) > -1);
        });
    });

    /* ── Print Single ── */
    $(document).on('click', '.js-print-single', function () {
        var btn = $(this);
        var jabatan = btn.data('jabatan') || 'Bendahara';
        document.getElementById('ps_no').textContent          = 'SPP-' + String(btn.data('id')).padStart(6, '0');
        document.getElementById('ps_tanggal').textContent     = btn.data('tanggal');
        document.getElementById('ps_nama').textContent        = btn.data('nama');
        document.getElementById('ps_kelas').textContent       = btn.data('kelas');
        document.getElementById('ps_ta').textContent          = btn.data('ta');
        document.getElementById('ps_bulan').textContent       = btn.data('bulan');
        document.getElementById('ps_nominal').textContent     = btn.data('nominal');
        document.getElementById('ps_approved').textContent    = btn.data('approved');
        document.getElementById('ps_jabatan_approved').textContent = jabatan;
        document.getElementById('ps_jabatan_ttd').textContent = jabatan;
        document.getElementById('ps_nama_ttd').textContent    = btn.data('approved');
        bukaWindowPrint(document.getElementById('printSingle').innerHTML, 'Kwitansi SPP - ' + btn.data('nama'));
    });

    /* ── Print Multi ── */
    $(document).on('click', '.js-print-multi', function () {
        var btn = $(this);
        var jabatan  = btn.data('jabatan') || 'Bendahara';
        var bulanArr = btn.data('bulan').toString().split(', ');
        document.getElementById('pm_no').textContent          = 'SPP-' + String(btn.data('id')).padStart(6, '0');
        document.getElementById('pm_tanggal').textContent     = btn.data('tanggal');
        document.getElementById('pm_nama').textContent        = btn.data('nama');
        document.getElementById('pm_kelas').textContent       = btn.data('kelas');
        document.getElementById('pm_ta').textContent          = btn.data('ta');
        document.getElementById('pm_approved').textContent         = btn.data('approved');
        document.getElementById('pm_jabatan_approved').textContent = jabatan;
        document.getElementById('pm_jabatan_ttd').textContent      = jabatan;
        document.getElementById('pm_nama_ttd').textContent    = btn.data('approved');

        var rows = ''; var total = 0;
        $.each(bulanArr, function (i, b) {
            total += 75000;
            rows += '<tr style="border-bottom:1px solid #ddd;">'
                  + '<td style="padding:6px 12px;text-align:center;color:#555;">' + (i+1) + '</td>'
                  + '<td style="padding:6px 12px;font-weight:600;">SPP Bulan ' + b.trim() + '</td>'
                  + '<td style="padding:6px 12px;text-align:right;font-weight:600;">Rp ' + (75000).toLocaleString('id-ID') + '</td>'
                  + '</tr>';
        });
        document.getElementById('pm_bulan_rows').innerHTML = rows;
        document.getElementById('pm_total').textContent    = 'Rp ' + total.toLocaleString('id-ID');
        bukaWindowPrint(document.getElementById('printMultiple').innerHTML, 'Kwitansi SPP Multi - ' + btn.data('nama'));
    });

});

function bukaWindowPrint(htmlContent, judul) {
    var w = window.open('', '_blank', 'width=720,height=820');
    w.document.write('<!DOCTYPE html><html><head><meta charset="utf-8"><title>' + judul + '</title>'
        + '<style>@media print{@page{margin:10mm 12mm;}}body{margin:0;padding:0;background:#fff;}img{max-width:100%;}</style>'
        + '</head><body>' + htmlContent + '</body></html>');
    w.document.close();
    w.focus();
    setTimeout(function(){ w.print(); }, 400);
}
</script>

</body>
</html> 