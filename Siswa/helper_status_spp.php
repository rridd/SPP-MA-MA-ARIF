<?php
// helper_status_spp.php
if (!isset($koneksi) || !isset($siswa['id_siswa'])) {
  die('Helper status SPP tidak bisa dijalankan');
}

$bulanIni = date('F');
$tahunIni = date('Y');
$hariIni  = (int)date('d');
$jatuhTempo = 10;

/* === AMBIL STATUS RESMI BULAN INI === */
$qStatus = mysqli_query($koneksi,
  "SELECT status, tanggal
   FROM pembayaran
   WHERE id_siswa='{$siswa['id_siswa']}'
   AND bulan='$bulanIni'
   AND tahun='$tahunIni'
   ORDER BY id_pembayaran DESC
   LIMIT 1"
);

$dataStatus = mysqli_fetch_assoc($qStatus);

$statusSPP   = $dataStatus['status'] ?? 'BELUM';
$tanggalSPP  = $dataStatus['tanggal'] ?? null;

/* === NOTIFIKASI === */
$notifSiswa = [];

if ($statusSPP !== 'LUNAS') {
  if ($hariIni <= $jatuhTempo) {
    $notifSiswa[] = [
      'icon'  => 'bi-exclamation-circle text-warning',
      'judul' => 'Pengingat Pembayaran SPP',
      'pesan' => "SPP bulan $bulanIni belum lunas.",
      'waktu' => 'Hari ini'
    ];
  } else {
    $notifSiswa[] = [
      'icon'  => 'bi-x-circle text-danger',
      'judul' => 'SPP Jatuh Tempo',
      'pesan' => "SPP bulan $bulanIni belum lunas dan melewati jatuh tempo.",
      'waktu' => 'Segera'
    ];
  }
}

$jumlahNotif = count($notifSiswa);
