<?php
// config/notif_loader.php
if (session_status() === PHP_SESSION_NONE) session_start();
include_once "koneksi.php";

$notifList = [];
$jumlahNotif = 0;

if (isset($_SESSION['role'])) {
    $bulanIndo = [
        'January' => 'Januari', 'February' => 'Februari', 'March' => 'Maret',
        'April' => 'April', 'May' => 'Mei', 'June' => 'Juni',
        'July' => 'Juli', 'August' => 'Agustus', 'September' => 'September',
        'October' => 'Oktober', 'November' => 'November', 'December' => 'Desember'
    ];
    $bulanSekarang = $bulanIndo[date('F')];
    $hariIni = (int)date('d');
    $jatuhTempo = 10;

    $qTahun = mysqli_query($koneksi, "SELECT id_tahun, tahun_ajaran FROM tahun_ajaran WHERE status = 'aktif' LIMIT 1");
    $ta = mysqli_fetch_assoc($qTahun);
    $idTahun = $ta['id_tahun'] ?? null;

    // LOGIKA UNTUK SISWA
    if ($_SESSION['role'] === 'siswa') {
        $id_user = $_SESSION['id_user'];
        $siswa = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT id_siswa FROM siswa WHERE id_user='$id_user' LIMIT 1"));
        $id_siswa = $siswa['id_siswa'];

        $qStatus = mysqli_query($koneksi, "SELECT status FROM pembayaran WHERE id_siswa='$id_siswa' AND bulan='$bulanSekarang' AND id_tahun='$idTahun' ORDER BY id_pembayaran DESC LIMIT 1");
        $row = mysqli_fetch_assoc($qStatus);
        $statusSPP = $row['status'] ?? 'BELUM';

        if ($statusSPP == 'LUNAS') {
            $notifList[] = ['icon' => 'bi-check-circle text-success', 'judul' => 'LUNAS', 'pesan' => "SPP $bulanSekarang sudah terbayar.", 'link' => '#'];
        } elseif ($statusSPP == 'MENUNGGU') {
            $notifList[] = ['icon' => 'bi-clock-history text-primary', 'judul' => 'VERIFIKASI', 'pesan' => "Bukti bayar sedang dicek admin.", 'link' => '#'];
        } elseif ($statusSPP == 'DITOLAK') {
            $notifList[] = ['icon' => 'bi-x-circle text-danger', 'judul' => 'DITOLAK', 'pesan' => "Bukti tidak valid, upload ulang.", 'link' => 'bayar_spp.php'];
        } elseif ($hariIni > $jatuhTempo) {
            $notifList[] = ['icon' => 'bi-exclamation-triangle text-danger', 'judul' => 'JATUH TEMPO', 'pesan' => "SPP $bulanSekarang belum dibayar.", 'link' => 'bayar_spp.php'];
        }
    } 
    // LOGIKA UNTUK STAFF TU
    elseif ($_SESSION['role'] === 'staff_tu') {
        $qTunggakan = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM siswa s WHERE NOT EXISTS (SELECT 1 FROM pembayaran p WHERE p.id_siswa = s.id_siswa AND p.bulan = '$bulanSekarang' AND p.id_tahun = '$idTahun' AND p.status = 'LUNAS')");
        $jmlTunggakan = mysqli_fetch_assoc($qTunggakan)['total'];

        $qMenunggu = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM pembayaran WHERE status = 'MENUNGGU'");
        $jmlMenunggu = mysqli_fetch_assoc($qMenunggu)['total'];

        if ($jmlMenunggu > 0) {
            $notifList[] = ['icon' => 'bi-envelope-paper text-warning', 'judul' => 'Verifikasi Baru', 'pesan' => "Ada $jmlMenunggu bukti bayar masuk.", 'link' => 'verifikasi_pembayaran.php'];
        }
        if ($jmlTunggakan > 0) {
            $notifList[] = ['icon' => 'bi-megaphone text-danger', 'judul' => 'Tunggakan', 'pesan' => "Ada $jmlTunggakan siswa belum lunas.", 'link' => 'notifikasi.php'];
        }
    }
}
$jumlahNotif = count($notifList);
?>