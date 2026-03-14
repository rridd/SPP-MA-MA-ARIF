<?php
session_start();

/* ================= 1. PROTEKSI & KONEKSI ================= */
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff_tu') {
  header("Location: ../auth/login.php");
  exit;
}
include "../config/koneksi.php";

/* ================= 2. DATA HEADER DINAMIS ================= */
$id_user_login = $_SESSION['id_user'] ?? null;

$nama_user    = "Staff TU";
$jabatan_user = "Staff Tata Usaha";
$foto_profil  = "../assets/img/profile-img.jpg"; 

if ($id_user_login) {
    $q_pegawai = mysqli_query($koneksi, "SELECT nama, jabatan, foto FROM pegawai WHERE id_user='$id_user_login'");
    if ($q_pegawai && mysqli_num_rows($q_pegawai) > 0) {
        $d_pegawai = mysqli_fetch_assoc($q_pegawai);
        $nama_user    = $d_pegawai['nama'];
        $jabatan_user = $d_pegawai['jabatan'];
        
        if (!empty($d_pegawai['foto']) && file_exists("../assets/img/profile/" . $d_pegawai['foto'])) {
            $foto_profil = "../assets/img/profile/" . $d_pegawai['foto'];
        }
    }
}

/* ================= 3. LOGIKA NOTIFIKASI GABUNGAN ================= */
// A. Pembayaran Menunggu
$qBayar = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM pembayaran WHERE status='MENUNGGU'");
$countBayar = mysqli_fetch_assoc($qBayar)['total'];

// B. Notifikasi Lain (Misal Lupa Password) - Pastikan tabel notifikasi ada
$countNotifDb = 0;
$checkTable = mysqli_query($koneksi, "SHOW TABLES LIKE 'notifikasi'");
if(mysqli_num_rows($checkTable) > 0){
    $qNotifDb = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM notifikasi WHERE status='belum_dibaca'");
    $countNotifDb = mysqli_fetch_assoc($qNotifDb)['total'];
}

$totalNotif = $countBayar + $countNotifDb;

/* ================= 4. PROSES SIMPAN DATA BANK ================= */
if (isset($_POST['simpan'])) {
  $nama_bank   = mysqli_real_escape_string($koneksi, $_POST['nama_bank']);
  $no_rekening = mysqli_real_escape_string($koneksi, $_POST['no_rekening']);
  $atas_nama   = mysqli_real_escape_string($koneksi, $_POST['atas_nama']);

  $simpan = mysqli_query($koneksi, "INSERT INTO rekening_sekolah (nama_bank, no_rekening, atas_nama) VALUES ('$nama_bank','$no_rekening','$atas_nama')");

  if ($simpan) {
      echo "<script>alert('Data Bank Berhasil Disimpan!'); window.location='data_bank.php';</script>";
      exit;
  } else {
      echo "<script>alert('Gagal menyimpan data!');</script>";
  }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Tambah Rekening | Sistem SPP</title>
  <link href="../assets/img/apple-touch-icon.png" rel="icon">
  <link href="../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="../assets/css/style.css" rel="stylesheet">
</head>

<body>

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
          </a>
        </li>

        <li class="nav-item dropdown pe-3">
          <a class="nav-link nav-profile d-flex align-items-center pe-0" href="#" data-bs-toggle="dropdown">
            <img src="<?= $foto_profil ?>" class="rounded-circle" style="width: 36px; height: 36px; object-fit: cover;">
            <span class="d-none d-md-block dropdown-toggle ps-2"><?= htmlspecialchars($nama_user) ?></span>
          </a>
          <ul class="dropdown-menu dropdown-menu-end profile">
            <li class="dropdown-header">
              <h6><?= htmlspecialchars($nama_user) ?></h6>
              <span><?= htmlspecialchars($jabatan_user) ?></span>
            </li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item d-flex align-items-center" href="biodata.php"><i class="bi bi-person"></i><span>Profil Saya</span></a></li>
            <li><a class="dropdown-item d-flex align-items-center" href="ubah-password.php"><i class="bi bi-gear"></i><span>Ubah Password</span></a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item d-flex align-items-center text-danger" href="../auth/logout.php"><i class="bi bi-box-arrow-right"></i><span>Logout</span></a></li>
          </ul>
        </li>

      </ul>
    </nav>

  </header>

  <aside id="sidebar" class="sidebar">
    <?php
      $page = basename($_SERVER['PHP_SELF']);
      $isMaster = in_array($page, ['data_siswa.php', 'data_pegawai.php', 'data_bank.php', 'tambah_rekening.php', 'notifikasi.php']);
      $isTransaksi = in_array($page, ['pembayaran_tunai.php']);
      $isLaporan = in_array($page, ['rekapitulasi.php', 'laporan_spp.php']);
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
          <li>
             <a href="data_bank.php" class="<?= ($page=='data_bank.php' || $page=='tambah_rekening.php') ? 'active' : '' ?>">
                <i class="bi bi-circle"></i>Data Bank
             </a>
          </li>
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

  <main id="main" class="main">
    <div class="pagetitle">
      <h1>Tambah Rekening Sekolah</h1>
      <nav>
        <ol class="breadcrumb">
          <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
          <li class="breadcrumb-item">Master Data</li>
          <li class="breadcrumb-item active">Tambah Bank</li>
        </ol>
      </nav>
    </div>

    <section class="section">
      <div class="row">
        <div class="col-lg-8">
          <div class="card shadow-sm border-0">
            <div class="card-body pt-3">
              <h5 class="card-title">Form Input Rekening</h5>
              
              <form method="post" class="row g-3">
                <div class="col-md-6">
                  <label class="form-label fw-bold small">Nama Bank</label>
                  <input type="text" name="nama_bank" class="form-control" placeholder="Contoh: BRI, BNI" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-bold small">No. Rekening</label>
                  <input type="number" name="no_rekening" class="form-control" placeholder="Hanya Angka" required>
                </div>
                <div class="col-12">
                  <label class="form-label fw-bold small">Atas Nama</label>
                  <input type="text" name="atas_nama" class="form-control" placeholder="Nama pemilik rekening" required>
                </div>
                <div class="col-12 mt-4 text-end">
                  <button type="submit" name="simpan" class="btn btn-primary px-4"><i class="bi bi-save me-1"></i> Simpan Data</button>
                  <a href="data_bank.php" class="btn btn-secondary px-4">Batal</a>
                </div>
              </form>
            </div>
          </div>
        </div>

        <div class="col-lg-4">
          <div class="card shadow-sm border-0 bg-light">
            <div class="card-body pt-3">
              <h5 class="card-title text-primary"><i class="bi bi-info-circle me-2"></i>Informasi</h5>
              <p class="small text-muted">
                Pastikan nomor rekening yang dimasukkan benar dan aktif. Data ini akan ditampilkan kepada siswa saat melakukan pembayaran transfer.
              </p>
            </div>
          </div>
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