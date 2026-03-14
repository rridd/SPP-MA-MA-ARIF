<?php
session_start();

// ... (kode cek role dan koneksi tetap sama, tidak perlu diubah) ...

include "../config/koneksi.php";

if (!isset($_GET['id'])) {
  header("Location: data_siswa.php");
  exit;
}

$id = $_GET['id'];

// Eksekusi hapus
$hapus = mysqli_query($koneksi, "DELETE FROM siswa WHERE id_siswa='$id'");

// Redirect dengan status
if($hapus) {
    header("Location: data_siswa.php?status=sukses_hapus");
} else {
    header("Location: data_siswa.php?status=gagal");
}
exit;
?>