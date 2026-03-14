<?php
session_start();
include "../config/koneksi.php";

header('Content-Type: application/json');

$id_siswa = $_GET['id_siswa'] ?? '';
$id_tahun = $_GET['id_tahun'] ?? '';

if(empty($id_siswa) || empty($id_tahun)) {
    echo json_encode([]);
    exit;
}

// ✅ Ambil bulan yang sudah lunas untuk tahun ajaran tertentu
$qBulan = mysqli_query($koneksi, "
    SELECT bulan FROM pembayaran 
    WHERE id_siswa='$id_siswa' 
    AND id_tahun='$id_tahun' 
    AND status='LUNAS'
");

$bulanLunas = [];
while($row = mysqli_fetch_assoc($qBulan)) {
    $bulanLunas[] = $row['bulan'];
}

echo json_encode($bulanLunas);
?>