<?php
/**
 * Helper Status & Notifikasi SPP
 * Dipakai oleh:
 * - dashboard.php
 * - bayar_spp.php
 * - status_pembayaran.php
 */

function getBulanIndonesia() {
  return [
    'January'=>'Januari','February'=>'Februari','March'=>'Maret',
    'April'=>'April','May'=>'Mei','June'=>'Juni',
    'July'=>'Juli','August'=>'Agustus','September'=>'September',
    'October'=>'Oktober','November'=>'November','December'=>'Desember'
  ];
}

/**
 * Ambil STATUS SPP FINAL (ANTI TIDAK SINKRON)
 */
function getStatusSPP($koneksi, $id_siswa, $bulan, $tahun) {

  // PRIORITAS 1: JIKA ADA LUNAS → LUNAS
  $qLunas = mysqli_query($koneksi,
    "SELECT 1 FROM pembayaran
     WHERE id_siswa='$id_siswa'
     AND bulan='$bulan'
     AND tahun='$tahun'
     AND status='LUNAS'
     LIMIT 1"
  );

  if (mysqli_num_rows($qLunas) > 0) {
    return 'LUNAS';
  }

  // PRIORITAS 2: STATUS TERAKHIR
  $qLast = mysqli_query($koneksi,
    "SELECT status FROM pembayaran
     WHERE id_siswa='$id_siswa'
     AND bulan='$bulan'
     AND tahun='$tahun'
     ORDER BY id_pembayaran DESC
     LIMIT 1"
  );

  $row = mysqli_fetch_assoc($qLast);
  return $row['status'] ?? 'BELUM';
}

/**
 * Ambil NOTIFIKASI OTOMATIS
 */
function getNotifikasiSPP($statusSPP, $bulan, $hariIni, $jatuhTempo = 10) {

  $notif = [];

  switch ($statusSPP) {

    case 'LUNAS':
      $notif[] = [
        'icon'  => 'bi-check-circle text-success',
        'judul' => 'SPP LUNAS',
        'pesan' => "Pembayaran SPP bulan $bulan telah lunas.",
        'waktu' => 'Terverifikasi'
      ];
      break;

    case 'MENUNGGU':
      $notif[] = [
        'icon'  => 'bi-hourglass-split text-primary',
        'judul' => 'Menunggu Verifikasi',
        'pesan' => "Pembayaran SPP bulan $bulan sedang diverifikasi.",
        'waktu' => 'Diproses'
      ];
      break;

    case 'DITOLAK':
      $notif[] = [
        'icon'  => 'bi-x-circle text-danger',
        'judul' => 'Pembayaran Ditolak',
        'pesan' => "Pembayaran SPP bulan $bulan ditolak. Silakan unggah ulang.",
        'waktu' => 'Perlu Tindakan'
      ];
      break;

    default: // BELUM
      if ($hariIni <= $jatuhTempo) {
        $notif[] = [
          'icon'  => 'bi-exclamation-circle text-warning',
          'judul' => 'Pengingat Pembayaran',
          'pesan' => "SPP bulan $bulan belum dibayar.",
          'waktu' => 'Hari ini'
        ];
      } else {
        $notif[] = [
          'icon'  => 'bi-x-circle text-danger',
          'judul' => 'SPP Jatuh Tempo',
          'pesan' => "SPP bulan $bulan melewati jatuh tempo.",
          'waktu' => 'Segera'
        ];
      }
      break;
  }

  return $notif;
}
