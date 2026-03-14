<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff_tu') {
  header("Location: ../auth/login.php");
  exit;
}
include "../config/koneksi.php";

$nama_user = $_SESSION['nama'] ?? 'Staff TU';

$id = $_GET['id'] ?? '';
$data = mysqli_fetch_assoc(mysqli_query(
  $koneksi,
  "SELECT * FROM rekening_sekolah WHERE id='$id'"
));

if (!$data) {
  die("Data rekening tidak ditemukan");
}

if (isset($_POST['update'])) {
  $nama_bank   = $_POST['nama_bank'];
  $no_rekening = $_POST['no_rekening'];
  $atas_nama   = $_POST['atas_nama'];

  mysqli_query($koneksi,
    "UPDATE rekening_sekolah SET
      nama_bank='$nama_bank',
      no_rekening='$no_rekening',
      atas_nama='$atas_nama'
     WHERE id='$id'"
  );

  header("Location: bank.php");
  exit;
}
/* ===== DATA PEGAWAI ===== */
$pegawai = mysqli_fetch_assoc(mysqli_query(
  $koneksi,
  "SELECT nama, jabatan FROM pegawai WHERE id_user='$id_user'"
));

if (!$pegawai) {
  header("Location: ../auth/logout.php");
  exit;
}

$nama    = $pegawai['nama'];
$jabatan = $pegawai['jabatan'];

/* ===== STATISTIK ADMINISTRATIF ===== */
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Edit Rekening Sekolah</title>
<link href="../assets/img/apple-touch-icon.png" rel="icon">
<link href="../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
<link href="../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
<link href="../assets/vendor/boxicons/css/boxicons.min.css" rel="stylesheet">
<link href="../assets/vendor/remixicon/remixicon.css" rel="stylesheet">
<link href="../assets/css/style.css" rel="stylesheet">
</head>

<body>

<!-- ======= Header ======= -->
 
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

        <li class="nav-item dropdown">
          <a class="nav-link nav-icon" href="#" data-bs-toggle="dropdown">
            <i class="bi bi-bell"></i>
            <span class="badge bg-primary badge-number">0</span>
          </a>
          <ul class="dropdown-menu dropdown-menu-end dropdown-menu-arrow notifications">
            <li class="dropdown-header">
              Tidak ada notifikasi
            </li>
          </ul>
        </li>

        <li class="nav-item dropdown pe-3">
          <a class="nav-link nav-profile d-flex align-items-center pe-0" href="#" data-bs-toggle="dropdown">
            <img src="../assets/img/profile-img.jpg" class="rounded-circle">
            <span class="d-none d-md-block dropdown-toggle ps-2"><?= htmlspecialchars($nama) ?></span>
          </a>
          <ul class="dropdown-menu dropdown-menu-end dropdown-menu-arrow profile">
            <li class="dropdown-header">
              <h6><?= htmlspecialchars($nama) ?></h6>
              <span><?= htmlspecialchars($jabatan) ?></span>
            </li>
            <li><hr class="dropdown-divider"></li>

            <li>
              <a class="dropdown-item d-flex align-items-center" href="biodata.php">
                <i class="bi bi-person"></i>
                <span>Profil </span>
              </a>
            </li>
            <li><hr class="dropdown-divider"></li>

            <li>
              <a class="dropdown-item d-flex align-items-center" href="ubah-password.php">
                <i class="bi bi-gear"></i>
                <span>Ubah Password</span>
              </a>
            </li>
            <li><hr class="dropdown-divider"></li>

            <li>
             <a class="dropdown-item d-flex align-items-center text-danger" href="../auth/logout.php">
                  <i class="bi bi-box-arrow-right"></i>
                  <span>Logout</span>
              </a>
              </a>
            </li>
          </ul>
        </li>

      </ul>
    </nav>

  </header>
<!-- ===== SIDEBAR ===== -->
<aside id="sidebar" class="sidebar">
  <ul class="sidebar-nav">

    <li class="nav-item">
      <a class="nav-link" href="dashboard.php">
        <i class="bi bi-grid"></i><span>Dashboard</span>
      </a>
    </li>

    <li class="nav-item">
      <a class="nav-link collapsed" data-bs-target="#master-nav" data-bs-toggle="collapse">
        <i class="bi bi-database"></i><span>Master Data</span><i class="bi bi-chevron-down ms-auto"></i>
      </a>
      <ul id="master-nav" class="nav-content collapse">
        <li><a href="data_siswa.php"><i class="bi bi-circle"></i>Data Siswa</a></li>
        <li><a href="data_pegawai.php"><i class="bi bi-circle"></i>Data Pegawai</a></li>
        <li><a href="data_bank.php"><i class="bi bi-circle"></i>Data Bank</a></li>
         <li><a href="data_spp.php"><i class="bi bi-circle"></i>Data SPP</a></li>
        <li><a href="notifikasi.php"><i class="bi bi-circle"></i>Notifikasi</a></li> 
      </ul>
    </li>

    <li class="nav-item">
      <a class="nav-link collapsed" data-bs-target="#trx-nav" data-bs-toggle="collapse">
        <i class="bi bi-wallet2"></i><span>Transaksi</span><i class="bi bi-chevron-down ms-auto"></i>
      </a>
      <ul id="trx-nav" class="nav-content collapse">
        <li><a href="pembayaran_tunai.php"><i class="bi bi-circle"></i>Pembayaran Tunai</a></li>
        <li><a href="rekapitulasi.php"><i class="bi bi-circle"></i>Rekap SPP</a></li>
      </ul>
    </li>

   <li class="nav-item">
      <a class="nav-link collapsed" data-bs-target="#laporan-nav" data-bs-toggle="collapse">
        <i class="bi bi-file-earmark-text"></i><span>Laporan</span>
        <i class="bi bi-chevron-down ms-auto"></i>
      </a>
      <ul id="laporan-nav" class="nav-content collapse">
        <li>
          <a href="laporan_spp.php">
            <i class="bi bi-circle"></i>Rekap SPP
          </a>
        </li>
      </ul>
    </li>
  </ul>
</aside>
<!-- ===== MAIN ===== -->
<main id="main" class="main">

<div class="pagetitle">
  <h1>Edit Rekening Sekolah</h1>
</div>

<section class="section">
<div class="card">
<div class="card-body">

<form method="post">
  <div class="mb-3">
    <label class="form-label">Nama Bank</label>
    <input type="text" name="nama_bank" class="form-control"
           value="<?= htmlspecialchars($data['nama_bank']) ?>" required>
  </div>

  <div class="mb-3">
    <label class="form-label">No Rekening</label>
    <input type="text" name="no_rekening" class="form-control"
           value="<?= htmlspecialchars($data['no_rekening']) ?>" required>
  </div>

  <div class="mb-3">
    <label class="form-label">Atas Nama</label>
    <input type="text" name="atas_nama" class="form-control"
           value="<?= htmlspecialchars($data['atas_nama']) ?>" required>
  </div>

  <button name="update" class="btn btn-primary">
    <i class="bi bi-save"></i> Update
  </button>
  <a href="bank.php" class="btn btn-secondary">Kembali</a>
</form>

</div>
</div>
</section>

</main>
<footer id="footer" class="footer mt-auto text-center py-3">
        <div class="copyright small">&copy; <?php echo date('Y'); ?> <strong>MA Ma'arif Cilageni Kadungora</strong>. All Rights Reserved</div>
  </footer>

<script src="../assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/main.js"></script>
</body>
</html>
