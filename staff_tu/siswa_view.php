<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff_tu') {
  header("Location: ../auth/login.php");
  exit;
}

include "../config/koneksi.php";

$id_siswa = $_GET['id'] ?? null;
if (!$id_siswa) {
  header("Location: data_siswa.php"); 
  exit;
}

/* ================= DATA HEADER ================= */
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

/* ================= NOTIFIKASI ================= */
$qBayar = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM pembayaran WHERE status='MENUNGGU'");
$countBayar = ($qBayar) ? (int)mysqli_fetch_assoc($qBayar)['total'] : 0;

$countNotifDb = 0;
$checkTable = mysqli_query($koneksi, "SHOW TABLES LIKE 'notifikasi'");
if ($checkTable && mysqli_num_rows($checkTable) > 0) {
    $kolomNotif = [];
    $qKolom = mysqli_query($koneksi, "SHOW COLUMNS FROM notifikasi");
    if ($qKolom) {
        while ($k = mysqli_fetch_assoc($qKolom)) $kolomNotif[] = $k['Field'];
    }
    if ($id_user_login && in_array('id_user', $kolomNotif)) {
        $qNotifDb = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM notifikasi WHERE status='belum_dibaca' AND id_user='$id_user_login'");
        if ($qNotifDb) $countNotifDb = (int)mysqli_fetch_assoc($qNotifDb)['total'];
    }
}
$totalNotif = $countBayar + $countNotifDb;

/* ================= DATA SISWA ================= */
$querySiswa = mysqli_query($koneksi, "SELECT nisn, nama_lengkap, kelas, status FROM siswa WHERE id_siswa='$id_siswa'");
$siswa = mysqli_fetch_assoc($querySiswa);
if (!$siswa) die("Data siswa tidak ditemukan");

/* ================= TAHUN AJARAN ================= */
$qAllTahun = mysqli_query($koneksi, "SELECT id_tahun, tahun_ajaran, status FROM tahun_ajaran ORDER BY id_tahun DESC");
$allTahunAjaran = [];
while ($ta = mysqli_fetch_assoc($qAllTahun)) $allTahunAjaran[] = $ta;

$id_tahun_pilihan = $_GET['id_tahun'] ?? null;

if (!$id_tahun_pilihan) {
    $qTahunAktif = mysqli_query($koneksi, "SELECT id_tahun FROM tahun_ajaran WHERE status='aktif' LIMIT 1");
    if ($qTahunAktif && mysqli_num_rows($qTahunAktif) > 0) {
        $id_tahun_pilihan = mysqli_fetch_assoc($qTahunAktif)['id_tahun'];
    } else {
        $qTahunTerbaru = mysqli_query($koneksi, "SELECT id_tahun FROM tahun_ajaran ORDER BY id_tahun DESC LIMIT 1");
        if ($qTahunTerbaru && mysqli_num_rows($qTahunTerbaru) > 0)
            $id_tahun_pilihan = mysqli_fetch_assoc($qTahunTerbaru)['id_tahun'];
    }
}

$labelTA_display = "Tahun Ajaran";
foreach ($allTahunAjaran as $ta) {
    if ($ta['id_tahun'] == $id_tahun_pilihan) { $labelTA_display = $ta['tahun_ajaran']; break; }
}

/* ================= BULAN SPP ================= */
$bulanSPP = [
  ['bulan'=>'Juli'],['bulan'=>'Agustus'],['bulan'=>'September'],
  ['bulan'=>'Oktober'],['bulan'=>'November'],['bulan'=>'Desember'],
  ['bulan'=>'Januari'],['bulan'=>'Februari'],['bulan'=>'Maret'],
  ['bulan'=>'April'],['bulan'=>'Mei'],['bulan'=>'Juni'],
];

/* ================= DATA PEMBAYARAN ================= */
$dataBayar = [];
if ($id_tahun_pilihan) {
  $qBayarSiswa = mysqli_query($koneksi,"
    SELECT p.bulan, p.status, p.tanggal, p.jumlah_bayar
    FROM pembayaran p
    WHERE p.id_siswa='$id_siswa' AND p.id_tahun='$id_tahun_pilihan'
      AND p.status IN ('LUNAS','VERIFIED','MENUNGGU')
    ORDER BY p.tanggal DESC
  ");
  while ($r = mysqli_fetch_assoc($qBayarSiswa)) {
    $dataBayar[$r['bulan']] = ['status'=>$r['status'],'tanggal'=>$r['tanggal'],'nominal'=>$r['jumlah_bayar']];
  }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Status SPP - <?= htmlspecialchars($siswa['nama_lengkap']) ?></title>
  <link href="../assets/img/apple-touch-icon.png" rel="icon">
  <link href="../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="../assets/css/style.css" rel="stylesheet">

  <style>
    /* ===== INFO CARD ===== */
    .info-card {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      border-radius: 12px;
      padding: 20px;
      box-shadow: 0 4px 15px rgba(102,126,234,0.3);
    }
    .info-card h5 { color: white; margin-bottom: 12px; font-size: 1rem; }

    .info-grid {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 10px;
    }
    .info-item {
      background: rgba(255,255,255,0.18);
      padding: 10px 14px;
      border-radius: 8px;
      font-size: 0.875rem;
      line-height: 1.4;
    }
    .info-item .label {
      font-size: 0.72rem;
      opacity: 0.8;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      margin-bottom: 2px;
    }
    .info-item .value { font-weight: 600; }

    /* ===== FILTER CARD ===== */
    .filter-card {
      border-radius: 12px;
      border: none;
      box-shadow: 0 2px 8px rgba(0,0,0,0.07);
    }
    .filter-card .card-body { padding: 1rem 1.25rem; }

    /* ===== TABLE ===== */
    .spp-table-card {
      border-radius: 12px;
      border: none;
      box-shadow: 0 2px 8px rgba(0,0,0,0.07);
      overflow: hidden;
    }
    .spp-table-card .card-title {
      font-size: 0.95rem;
      font-weight: 600;
      color: #444;
    }
    .table thead th {
      font-size: 0.8rem;
      letter-spacing: 0.3px;
      padding: 10px 12px;
    }
    .table tbody td { 
      font-size: 0.875rem; 
      vertical-align: middle;
      padding: 10px 12px;
    }
    .table-hover tbody tr:hover {
      background-color: #f0f4ff;
      transition: background 0.2s;
    }

    /* ===== STATUS BADGE ===== */
    .status-badge {
      font-size: 0.72rem;
      font-weight: 600;
      padding: 5px 10px;
      border-radius: 20px;
      white-space: nowrap;
    }

    /* ===== NOTIF BADGE ===== */
    .badge-number {
      font-size: 0.65rem;
      min-width: 18px;
      height: 18px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      border-radius: 50%;
      padding: 0 4px;
    }

    /* ===== SUMMARY STRIP ===== */
    .summary-strip {
      display: flex;
      gap: 10px;
      flex-wrap: wrap;
      margin-bottom: 1rem;
    }
    .summary-pill {
      display: flex;
      align-items: center;
      gap: 6px;
      background: #f8f9fa;
      border-radius: 20px;
      padding: 6px 14px;
      font-size: 0.8rem;
      font-weight: 600;
      border: 1px solid #dee2e6;
    }
    .summary-pill .dot {
      width: 10px; height: 10px;
      border-radius: 50%;
      display: inline-block;
    }

    /* ===== MOBILE ===== */
    @media (max-width: 575px) {
      .info-grid { grid-template-columns: 1fr; }
      .info-item { font-size: 0.82rem; }
      .table thead th, .table tbody td { font-size: 0.78rem; padding: 8px 8px; }
      .status-badge { font-size: 0.68rem; padding: 4px 8px; }
      .pagetitle h1 { font-size: 1.1rem; }
      .summary-pill { font-size: 0.75rem; }
    }
  </style>
</head>
<body>

<!-- ===== HEADER ===== -->
<header id="header" class="header fixed-top d-flex align-items-center">
  <div class="d-flex align-items-center justify-content-between">
    <a href="dashboard.php" class="logo d-flex align-items-center">
      <img src="../assets/img/logo-ma.png" alt="">
      <span class="d-none d-lg-block">SPP MA Ma'arif</span>
    </a>
    <i class="bi bi-list toggle-sidebar-btn"></i>
  </div>
  <nav class="header-nav ms-auto">
    <ul class="d-flex align-items-center">
      <li class="nav-item">
        <a class="nav-link nav-icon" href="pages-error-404.php">
          <i class="bi bi-bell"></i>
          <?php if ($totalNotif > 0): ?>
            <span class="badge bg-danger badge-number"><?= $totalNotif ?></span>
          <?php endif; ?>
        </a>
      </li>
      <li class="nav-item dropdown pe-3">
        <a class="nav-link nav-profile d-flex align-items-center pe-0" href="#" data-bs-toggle="dropdown">
          <img src="<?= $foto_profil ?>" class="rounded-circle" style="width:36px;height:36px;object-fit:cover;">
          <span class="d-none d-md-block dropdown-toggle ps-2"><?= htmlspecialchars($nama_user) ?></span>
        </a>
        <ul class="dropdown-menu dropdown-menu-end profile">
          <li class="dropdown-header">
            <h6><?= htmlspecialchars($nama_user) ?></h6>
            <span><?= htmlspecialchars($jabatan_user) ?></span>
          </li>
          <li><hr class="dropdown-divider"></li>
          <li><a class="dropdown-item d-flex align-items-center" href="biodata.php"><i class="bi bi-person me-2"></i>Profil Saya</a></li>
          <li><a class="dropdown-item d-flex align-items-center" href="ubah-password.php"><i class="bi bi-gear me-2"></i>Ubah Password</a></li>
          <li><hr class="dropdown-divider"></li>
          <li><a class="dropdown-item d-flex align-items-center text-danger" href="../auth/logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
        </ul>
      </li>
    </ul>
  </nav>
</header>

<!-- SIDEBAR -->
<aside id="sidebar" class="sidebar">
  <?php
      $page = basename($_SERVER['PHP_SELF']);
      $isMaster    = in_array($page, [
                        'data_siswa.php','data_pegawai.php','data_bank.php',
                        'tambah_pegawai.php',
                        'notifikasi.php','data_spp.php','form_spp.php'
                     ]);
      $isTransaksi = in_array($page, ['pembayaran_tunai.php']);
      $isLaporan   = in_array($page, ['rekapitulasi.php']);
    ?>
  <ul class="sidebar-nav" id="sidebar-nav">
    <li class="nav-item">
      <a class="nav-link <?= $page=='dashboard.php' ? '' : 'collapsed' ?>" href="dashboard.php">
        <i class="bi bi-grid"></i><span>Dashboard</span>
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link <?= $isMaster ? '' : 'collapsed' ?>" data-bs-target="#master-nav" data-bs-toggle="collapse" href="#">
        <i class="bi bi-database"></i><span>Master Data</span><i class="bi bi-chevron-down ms-auto"></i>
      </a>
      <ul id="master-nav" class="nav-content collapse <?= $isMaster ? 'show' : '' ?>" data-bs-parent="#sidebar-nav">
        <li><a href="data_siswa.php"><i class="bi bi-circle"></i>Data Siswa</a></li>
        <li><a href="data_pegawai.php"><i class="bi bi-circle"></i>Data Pegawai</a></li>
        <li><a href="data_bank.php" class="<?= ($page=='data_bank.php'||$page=='data_bank.php') ? 'active' : '' ?>"><i class="bi bi-circle"></i>Data Bank</a></li>
         <li><a href="data_spp.php"><i class="bi bi-circle"></i>Data SPP</a></li>
        <li><a href="notifikasi.php"><i class="bi bi-circle"></i>Notifikasi</a></li>
      </ul>
    </li>
    <li class="nav-item">
      <a class="nav-link <?= $isTransaksi ? '' : 'collapsed' ?>" data-bs-target="#trx-nav" data-bs-toggle="collapse" href="#">
        <i class="bi bi-wallet2"></i><span>Transaksi</span><i class="bi bi-chevron-down ms-auto"></i>
      </a>
      <ul id="trx-nav" class="nav-content collapse <?= $isTransaksi ? 'show' : '' ?>" data-bs-parent="#sidebar-nav">
        <li><a href="pembayaran_tunai.php"><i class="bi bi-circle"></i>Pembayaran Tunai</a></li>
      </ul>
    </li>
    <li class="nav-item">
      <a class="nav-link <?= $isLaporan ? '' : 'collapsed' ?>" data-bs-target="#laporan-nav" data-bs-toggle="collapse" href="#">
        <i class="bi bi-file-earmark-text"></i><span>Laporan</span><i class="bi bi-chevron-down ms-auto"></i>
      </a>
      <ul id="laporan-nav" class="nav-content collapse <?= $isLaporan ? 'show' : '' ?>" data-bs-parent="#sidebar-nav">
        <li><a href="rekapitulasi.php"><i class="bi bi-circle"></i>Rekap SPP</a></li>
      </ul>
    </li>
  </ul>
</aside>

<!-- ===== MAIN ===== -->
<main id="main" class="main">

  <div class="pagetitle">
    <h1><i class="bi bi-receipt-cutoff me-2"></i>Status Pembayaran SPP</h1>
    <nav>
      <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
        <li class="breadcrumb-item"><a href="data_siswa.php">Data Siswa</a></li>
        <li class="breadcrumb-item active">Status SPP</li>
      </ol>
    </nav>
  </div>

  <section class="section">

    <!-- ===== FILTER + KEMBALI (SEJAJAR) ===== -->
    <div class="card filter-card mb-3">
      <div class="card-body">
        <form method="GET" action="">
          <input type="hidden" name="id" value="<?= $id_siswa ?>">
          <div class="row g-2 align-items-end">

            <!-- Dropdown Tahun Ajaran -->
            <div class="col-12 col-sm-6 col-md-7">
              <label class="form-label fw-semibold mb-1 small">
                <i class="bi bi-calendar3 me-1"></i>Tahun Ajaran
              </label>
              <select name="id_tahun" class="form-select form-select-sm" onchange="this.form.submit()">
                <?php foreach ($allTahunAjaran as $ta): ?>
                  <option value="<?= $ta['id_tahun'] ?>" <?= $id_tahun_pilihan == $ta['id_tahun'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($ta['tahun_ajaran']) ?><?= $ta['status']=='aktif' ? ' (Aktif)' : '' ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <!-- Tombol Filter -->
            <div class="col-6 col-sm-3 col-md-2">
              <button type="submit" class="btn btn-primary btn-sm w-100">
                <i class="bi bi-funnel-fill me-1"></i>Filter
              </button>
            </div>

            <!-- Tombol Kembali — SEJAJAR dengan Filter -->
            <div class="col-6 col-sm-3 col-md-3">
              <a href="data_siswa.php" class="btn btn-outline-secondary btn-sm w-100">
                <i class="bi bi-arrow-left me-1"></i>Kembali
              </a>
            </div>

          </div>
        </form>
      </div>
    </div>

    <!-- ===== INFO SISWA ===== -->
    <div class="info-card mb-3">
      <h5><i class="bi bi-person-badge me-2"></i>Informasi Siswa</h5>
      <div class="info-grid">
        <div class="info-item">
          <div class="label">NISN</div>
          <div class="value"><?= htmlspecialchars($siswa['nisn']) ?></div>
        </div>
        <div class="info-item">
          <div class="label">Nama Lengkap</div>
          <div class="value"><?= htmlspecialchars($siswa['nama_lengkap']) ?></div>
        </div>
        <div class="info-item">
          <div class="label">Kelas</div>
          <div class="value"><?= htmlspecialchars($siswa['kelas']) ?></div>
        </div>
        <div class="info-item">
          <div class="label">Tahun Ajaran</div>
          <div class="value"><?= htmlspecialchars($labelTA_display) ?></div>
        </div>
      </div>
    </div>

    <!-- ===== TABEL SPP ===== -->
    <div class="card spp-table-card">
      <div class="card-body">
        <h5 class="card-title mb-3">
          <i class="bi bi-calendar-check me-2"></i>Rincian Status Pembayaran Bulanan
        </h5>

        <?php
          // Hitung ringkasan dulu sebelum render tabel
          $jumlah_lunas = $jumlah_menunggu = $jumlah_belum = 0;
          foreach ($bulanSPP as $b) {
            $s = $dataBayar[$b['bulan']]['status'] ?? 'BELUM BAYAR';
            if ($s === 'LUNAS' || $s === 'VERIFIED') $jumlah_lunas++;
            elseif ($s === 'MENUNGGU') $jumlah_menunggu++;
            else $jumlah_belum++;
          }
        ?>

        <!-- Summary Strip -->
        <div class="summary-strip">
          <div class="summary-pill">
            <span class="dot" style="background:#198754"></span>
            Lunas: <?= $jumlah_lunas ?>
          </div>
          <div class="summary-pill">
            <span class="dot" style="background:#ffc107"></span>
            Menunggu: <?= $jumlah_menunggu ?>
          </div>
          <div class="summary-pill">
            <span class="dot" style="background:#dc3545"></span>
            Belum Bayar: <?= $jumlah_belum ?>
          </div>
        </div>

        <div class="table-responsive">
          <table class="table table-hover table-bordered align-middle mb-0">
            <thead class="table-dark text-center">
              <tr>
                <th style="width:5%">No</th>
                <th style="width:20%">Bulan</th>
                <th style="width:25%">Tanggal Bayar</th>
                <th style="width:20%">Nominal</th>
                <th style="width:30%">Status</th>
              </tr>
            </thead>
            <tbody>
            <?php 
            $no = 1;
            foreach ($bulanSPP as $b):
              $infoBayar = $dataBayar[$b['bulan']] ?? null;
              if ($infoBayar) {
                $status  = $infoBayar['status'];
                $tanggal = date('d/m/Y', strtotime($infoBayar['tanggal']));
                $nominal = 'Rp ' . number_format($infoBayar['nominal'], 0, ',', '.');
              } else {
                $status  = 'BELUM BAYAR';
                $tanggal = '-';
                $nominal = '-';
              }
              if ($status === 'LUNAS' || $status === 'VERIFIED') {
                $badgeColor = 'bg-success'; $icon = 'bi-check-circle-fill';
              } elseif ($status === 'MENUNGGU') {
                $badgeColor = 'bg-warning text-dark'; $icon = 'bi-clock-fill';
              } else {
                $badgeColor = 'bg-danger'; $icon = 'bi-x-circle-fill';
              }
            ?>
              <tr>
                <td class="text-center"><?= $no++ ?></td>
                <td><strong><?= $b['bulan'] ?></strong></td>
                <td class="text-center"><?= $tanggal ?></td>
                <td class="text-end"><?= $nominal ?></td>
                <td class="text-center">
                  <span class="badge <?= $badgeColor ?> status-badge">
                    <i class="<?= $icon ?> me-1"></i><?= $status ?>
                  </span>
                </td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>

      </div>
    </div>

  </section>
</main>

<!-- ===== FOOTER ===== -->
<footer id="footer" class="footer mt-auto text-center py-3">
  <div class="copyright small">
    &copy; <?= date('Y') ?> <strong>MA Ma'arif Cilageni Kadungora</strong>. All Rights Reserved
  </div>
</footer>

<script src="../assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/main.js"></script>
</body>
</html>