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
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">

  <title>404 - Halaman Tidak Ditemukan</title>
  <meta content="" name="description">
  <meta content="" name="keywords">

  <!-- Favicons -->
  <link href="../assets/img/apple-touch-icon.png" rel="icon">

  <!-- Google Fonts -->
  <link href="https://fonts.gstatic.com" rel="preconnect">
  <link href="https://fonts.googleapis.com/css?family=Open+Sans:300,300i,400,400i,600,600i,700,700i|Nunito:300,300i,400,400i,600,600i,700,700i|Poppins:300,300i,400,400i,500,500i,600,600i,700,700i" rel="stylesheet">

  <!-- Vendor CSS Files -->
  <link href="../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="../assets/vendor/boxicons/css/boxicons.min.css" rel="stylesheet">
  <link href="../assets/vendor/remixicon/remixicon.css" rel="stylesheet">

  <!-- Template Main CSS File -->
  <link href="../assets/css/style.css" rel="stylesheet">

  <style>
    /* ===== RESET & BASE ===== */
    *, *::before, *::after {
      box-sizing: border-box;
    }

    body {
      margin: 0;
      padding: 0;
      font-family: 'Poppins', sans-serif;
      background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
      min-height: 100vh;
    }

    main {
      width: 100%;
      min-height: 100vh;
    }

    /* ===== ERROR SECTION ===== */
    .error-404 {
      padding: 2rem 1rem;
      text-align: center;
    }

    /* ===== 404 ANGKA BESAR ===== */
    .error-404 h1 {
      font-size: clamp(80px, 20vw, 180px); /* fluid: min 80px, ideal 20vw, max 180px */
      font-weight: 700;
      color: #4154f1;
      line-height: 1;
      margin-bottom: 0.25rem;
      text-shadow: 4px 4px 0px rgba(65, 84, 241, 0.15);
    }

    /* ===== SUBTITLE ===== */
    .error-404 h2 {
      font-size: clamp(14px, 3.5vw, 22px);
      font-weight: 500;
      color: #444;
      margin-bottom: 1.5rem;
      padding: 0 1rem;
      line-height: 1.5;
    }

    /* ===== TOMBOL ===== */
    .error-404 .btn-primary {
      font-size: clamp(13px, 2.5vw, 15px);
      padding: 0.6rem 1.8rem;
      border-radius: 50px;
      background-color: #4154f1;
      border-color: #4154f1;
      font-weight: 600;
      letter-spacing: 0.3px;
      transition: all 0.3s ease;
      box-shadow: 0 4px 15px rgba(65, 84, 241, 0.3);
    }

    .error-404 .btn-primary:hover {
      background-color: #3444d4;
      border-color: #3444d4;
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(65, 84, 241, 0.4);
    }

    .error-404 .btn-primary:active {
      transform: translateY(0);
    }

    /* ===== GAMBAR SVG ===== */
    .error-404 img {
      width: 100%;
      max-width: 480px;   /* batas maksimal di desktop */
      height: auto;
      padding-top: 2rem;
      padding-bottom: 2rem;
    }

    /* ===== BACK TO TOP ===== */
    .back-to-top {
      position: fixed;
      bottom: 1.25rem;
      right: 1.25rem;
      width: 40px;
      height: 40px;
      background: #4154f1;
      color: #fff;
      border-radius: 50%;
      font-size: 20px;
      z-index: 996;
      text-decoration: none;
      box-shadow: 0 2px 8px rgba(0,0,0,0.2);
      transition: background 0.3s;
    }

    .back-to-top:hover {
      background: #3444d4;
      color: #fff;
    }

    /* ===== BREAKPOINTS TAMBAHAN ===== */

    /* Mobile kecil (< 375px) */
    @media (max-width: 374px) {
      .error-404 h1 {
        font-size: 70px;
      }
      .error-404 h2 {
        font-size: 13px;
      }
    }

    /* Tablet (576px - 991px) */
    @media (min-width: 576px) and (max-width: 991px) {
      .error-404 img {
        max-width: 380px;
      }
    }

    /* Desktop besar (>= 1200px) */
    @media (min-width: 1200px) {
      .error-404 {
        padding: 3rem 2rem;
      }
    }
  </style>
</head>

<body>

  <main>
    <div class="container">
      <section class="section error-404 min-vh-100 d-flex flex-column align-items-center justify-content-center">
        <h1>404</h1>
        <h2>Halaman yang Anda cari tidak ditemukan.</h2>
        <a class="btn btn-primary" href="dashboard.php">
          <i class="bi bi-house-door me-2"></i>Kembali ke Dashboard
        </a>
        <img src="../assets/img/not-found.svg" class="img-fluid" alt="Page Not Found">
      </section>
    </div>
  </main>

  <a href="#" class="back-to-top d-flex align-items-center justify-content-center">
    <i class="bi bi-arrow-up-short"></i>
  </a>

  <!-- Vendor JS Files -->
  <script src="../assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="../assets/js/main.js"></script>

</body>

</html>