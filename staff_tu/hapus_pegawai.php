<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff_tu') {
  header("Location: ../auth/login.php");
  exit;
}

include "../config/koneksi.php";

$id = $_GET['id'] ?? null;

if ($id) {
    // Ambil data foto pegawai sebelum dihapus
    $query = mysqli_query($koneksi, "SELECT foto FROM pegawai WHERE id_pegawai='$id'");
    $data = mysqli_fetch_assoc($query);
    
    // Hapus foto jika ada
    if (!empty($data['foto'])) {
        $file_path = "../assets/img/profile/" . $data['foto'];
        if (file_exists($file_path)) {
            unlink($file_path);
        }
    }
    
    // Hapus data pegawai dari database
    $hapus = mysqli_query($koneksi, "DELETE FROM pegawai WHERE id_pegawai='$id'");
    
    if ($hapus) {
        // Redirect ke data_pegawai dengan status sukses
        header("Location: data_pegawai.php?status=sukses_hapus");
        exit;
    } else {
        // Redirect ke data_pegawai dengan status gagal
        header("Location: data_pegawai.php?status=gagal_hapus");
        exit;
    }
} else {
    // Jika tidak ada ID, redirect ke data_pegawai
    header("Location: data_pegawai.php");
    exit;
}
?>