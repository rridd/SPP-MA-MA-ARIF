<?php
/*************************************************
 * CETAK KWITANSI SPP - BENDAHARA VERSION
 *************************************************/

ob_start();

session_start();
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../dompdf/autoload.inc.php';

use Dompdf\Dompdf;
use Dompdf\Options;

/* ================== VALIDASI ================== */
if (empty($_SESSION)) die('Akses ditolak. Harap login.');

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) die('ID Pembayaran tidak valid.');

/* ================== DATA PEMBAYARAN ================== */
$q = mysqli_query($koneksi, "
    SELECT s.nama_lengkap, s.kelas, p.tanggal, p.jumlah_bayar, p.status
    FROM pembayaran p
    JOIN siswa s ON p.id_siswa = s.id_siswa
    WHERE p.id_pembayaran = $id
    LIMIT 1
");

if (!$q) die('Error Database: ' . mysqli_error($koneksi));
$d = mysqli_fetch_assoc($q);

if (!$d) die('Data pembayaran tidak ditemukan.');
if ($d['status'] !== 'LUNAS') die('Hanya pembayaran LUNAS yang dapat dicetak.');

/* ================== DATA BENDAHARA ================== */
$qBendahara = mysqli_query($koneksi, "
    SELECT nama_lengkap, Peg_id AS peg_id 
    FROM pegawai 
    WHERE jabatan='Bendahara' 
    ORDER BY id_pegawai DESC 
    LIMIT 1
");
$bendahara = mysqli_fetch_assoc($qBendahara);

/* ================== FUNGSI HELPER ================== */
function bulanIndonesia($n){
    $bulan = [
        1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',
        5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',
        9=>'September',10=>'Oktober',11=>'November',12=>'Desember'
    ];
    return $bulan[(int)$n] ?? '';
}
function hariIndonesia($date){
    $hari = [
        'Sunday'=>'Minggu','Monday'=>'Senin','Tuesday'=>'Selasa',
        'Wednesday'=>'Rabu','Thursday'=>'Kamis',
        'Friday'=>'Jumat','Saturday'=>'Sabtu'
    ];
    return $hari[date('l', strtotime($date))] ?? '';
}

/* ================== DATA VAR ================== */
$noKwitansi = 'KW-SPP/' . date('Y') . '/' . str_pad($id, 6, '0', STR_PAD_LEFT);
$nama       = htmlspecialchars($d['nama_lengkap']);
$kelas      = htmlspecialchars($d['kelas']);
$tagihan    = number_format($d['jumlah_bayar'], 0, ',', '.');
$bayar      = $tagihan;

$timestamp  = strtotime($d['tanggal']);
$tglBayar   = hariIndonesia($d['tanggal']) . ', ' .
              date('d', $timestamp) . ' ' .
              bulanIndonesia(date('n', $timestamp)) . ' ' .
              date('Y', $timestamp);

$tglCetak   = date('d') . ' ' . bulanIndonesia(date('n')) . ' ' . date('Y');

$benNama   = $bendahara['nama_lengkap'] ?? '.........................';
$benPeg_id = $bendahara['peg_id']      ?? '-';

/* ==========================================
   LOGO KOP SURAT — khusus untuk isi PDF
   Wajib base64 agar dompdf bisa render gambar
   ========================================== */
$logoPath = __DIR__ . '/../assets/img/logo-ma.png';
if (file_exists($logoPath)) {
    $logoBase64 = 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath));
    $logoKop    = '<img src="' . $logoBase64 . '" alt="Logo MA Ma\'arif" style="width:70px">';
} else {
    $logoKop = '<div style="width:70px;height:70px;border:1px solid #000;text-align:center;">No Logo</div>';
}

/* ================== TEMPLATE HTML (untuk dompdf) ================== */
$htmlPdf = <<<HTML
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<style>
    @page { margin: 1cm; }
    body { font-family: "Times New Roman", serif; font-size: 11px; color: #000; }
    table { width: 100%; border-collapse: collapse; }
    .header-table td { vertical-align: middle; }
    .school-name { font-size: 14px; font-weight: bold; }
    .school-address { font-size: 10px; }
    hr { border: 0; border-top: 1px double #000; height: 3px; margin: 5px 0; }
    .judul { text-align: center; font-weight: bold; font-size: 12px; text-decoration: underline; margin: 15px 0; }
    .identitas td { padding: 4px 0; vertical-align: top; }
    .bayar { margin-top: 10px; border: 1px solid #000; }
    .bayar th { background-color: #eee; border: 1px solid #000; padding: 5px; text-align: center; }
    .bayar td { border: 1px solid #000; padding: 5px; }
    .ttd { margin-top: 20px; text-align: center; }
</style>
</head>
<body>

<table class="header-table">
    <tr>
        <td width="15%" align="center">$logoKop</td>
        <td align="center">
            <div class="school-name">MA MA'ARIF CILAGENI KADUNGORA</div>
            <div class="school-address">
                Jalan Raya Rancasalak No.217, Cilageni, Kadungora<br>
                Kabupaten Garut – Jawa Barat 44151
            </div>
        </td>
    </tr>
</table>
<hr>

<div class="judul">BUKTI PEMBAYARAN SPP</div>

<table class="identitas">
    <tr><td width="25%">No. Kwitansi</td><td width="2%">:</td><td><b>$noKwitansi</b></td></tr>
    <tr><td>Tanggal Bayar</td><td>:</td><td>$tglBayar</td></tr>
    <tr><td>Telah Terima Dari</td><td>:</td><td><b>$nama</b> (Kelas $kelas)</td></tr>
</table>

<table class="bayar">
    <tr>
        <th width="50%">Keterangan</th>
        <th width="25%">Tagihan</th>
        <th width="25%">Jumlah Bayar</th>
    </tr>
    <tr>
        <td>Pembayaran SPP Sekolah</td>
        <td align="right">Rp $tagihan</td>
        <td align="right">Rp $bayar</td>
    </tr>
    <tr>
        <td align="right" style="font-weight:bold" colspan="2">TOTAL DIBAYAR</td>
        <td align="right" style="font-weight:bold">Rp $bayar</td>
    </tr>
</table>

<table>
    <tr>
        <td width="60%"></td>
        <td class="ttd">
            Cilageni, $tglCetak<br>
            Bendahara Sekolah
            <br><br><br><br>
            <u><b>$benNama</b></u><br>
            PEG ID. $benPeg_id
        </td>
    </tr>
</table>

</body>
</html>
HTML;

/* ================== GENERATE PDF via DOMPDF ================== */
ob_end_clean();

$options = new Options();
$options->set('isRemoteEnabled', true);
$options->set('isHtml5ParserEnabled', true);
$options->set('defaultFont', 'Times-Roman');

$dompdf = new Dompdf($options);
$dompdf->loadHtml($htmlPdf);
$dompdf->setPaper('A5', 'landscape');
$dompdf->render();

// Ambil PDF sebagai string, bukan di-stream langsung
$pdfOutput = $dompdf->output();
$pdfBase64 = base64_encode($pdfOutput);

/* ==========================================
   OUTPUT AKHIR: HTML WRAPPER
   - Browser baca ini sebagai halaman HTML biasa
   - <link rel="icon"> apple-touch-icon TERBACA ✅
   - PDF ditampilkan fullscreen via <embed>
   ========================================== */
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Kwitansi <?= $noKwitansi ?></title>

    <!-- FAVICON TAB BROWSER: apple-touch-icon, sama seperti halaman lain -->
    <link href="../assets/img/apple-touch-icon.png" rel="icon">

    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        html, body { width: 100%; height: 100%; overflow: hidden; }
        embed { display: block; width: 100%; height: 100vh; }
    </style>
</head>
<body>
    <embed
        src="data:application/pdf;base64,<?= $pdfBase64 ?>"
        type="application/pdf"
        width="100%"
        height="100%">
</body>
</html>
<?php
exit;
?>