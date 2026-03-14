<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'bendahara') {
  header("Location: ../auth/login.php");
  exit;
}

include "../config/koneksi.php";

/* ================= TAHUN AJARAN ================= */
$ta_pilih = $_GET['ta'] ?? '';
if (!$ta_pilih) {
  die("Tahun ajaran tidak valid");
}

[$ta_awal, $ta_akhir] = explode('/', $ta_pilih);

/* ================= QUERY REKAP ================= */
$data = mysqli_query($koneksi,"
  SELECT 
    s.kelas,
    SUM(p.jumlah_bayar) AS total_nominal,
    GROUP_CONCAT(DISTINCT p.bulan ORDER BY p.bulan SEPARATOR ', ') AS bulan_dibayar
  FROM pembayaran p
  JOIN siswa s ON p.id_siswa = s.id_siswa
  WHERE p.status='LUNAS'
    AND (
      (MONTH(p.tanggal)>=7 AND YEAR(p.tanggal)=$ta_awal)
      OR
      (MONTH(p.tanggal)<=6 AND YEAR(p.tanggal)=$ta_akhir)
    )
  GROUP BY s.kelas
  ORDER BY s.kelas
");

/* ===== FUNGSI BULAN INDONESIA ===== */
function bulanIndonesia($angka){
  $bulan = [
    1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',
    5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',
    9=>'September',10=>'Oktober',11=>'November',12=>'Desember'
  ];
  return $bulan[(int)$angka];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Cetak Rekap SPP per Kelas</title>
<link href="../assets/img/apple-touch-icon.png" rel="icon">
<style>
body{
  font-family: "Times New Roman", serif;
  font-size: 12px;
  color: #000;
}

@page{
  size: A4;
  margin: 20mm;
}

/* ===== KOP SURAT ===== */
.kop-surat{
  display: flex;
  align-items: center;
}

.kop-surat img{
  width: 90px;
}

.kop-text{
  text-align: center;
  flex: 1;
}

.kop-text h4{
  margin: 0;
  font-size: 16px;
  text-transform: uppercase;
}

.kop-text p{
  margin: 2px 0;
  font-size: 11px;
}

.garis{
  border-top: 3px solid #000;
  border-bottom: 1px solid #000;
  height: 4px;
  margin: 8px 0 15px 0;
}

/* ===== JUDUL ===== */
.judul{
  text-align: center;
  font-weight: bold;
  margin-bottom: 15px;
  text-transform: uppercase;
}

/* ===== TABEL ===== */
table{
  width: 100%;
  border-collapse: collapse;
}

th, td{
  border: 1px solid #000;
  padding: 6px;
}

th{
  text-align: center;
}

/* ===== TANDA TANGAN ===== */
.ttd{
  margin-top: 40px;
  text-align: right;
}
</style>
</head>

<body>

<!-- ===== KOP SURAT ===== -->
<div class="kop-surat">
  <img src="../assets/img/logo-ma.png" alt="Logo Sekolah">
  <div class="kop-text">
    <h4>MA MA’ARIF CILAGENI KADUNGORA</h4>
    <p>Jalan Raya Rancasalak No. 217, Cilageni, Kadungora</p>
    <p>Kabupaten Garut – Jawa Barat 44151</p>
  </div>
</div>
<div class="garis"></div>

<!-- ===== JUDUL ===== -->
<div class="judul">
  REKAP PEMBAYARAN SPP PER KELAS<br>
  TAHUN AJARAN <?= htmlspecialchars($ta_pilih) ?>
</div>

<!-- ===== TABEL ===== -->
<table>
<thead>
<tr>
  <th>No</th>
  <th>Kelas</th>
  <th>Bulan Dibayar</th>
  <th>Total Nominal</th>
</tr>
</thead>
<tbody>
<?php
$no = 1;
$grandTotal = 0;
while ($d = mysqli_fetch_assoc($data)):
  $grandTotal += $d['total_nominal'];
?>
<tr>
  <td align="center"><?= $no++ ?></td>
  <td align="center"><?= htmlspecialchars($d['kelas']) ?></td>
  <td><?= htmlspecialchars($d['bulan_dibayar']) ?></td>
  <td align="right">Rp <?= number_format($d['total_nominal'],0,',','.') ?></td>
</tr>
<?php endwhile; ?>
</tbody>
<tfoot>
<tr>
  <th colspan="3" style="text-align:right;">Total Keseluruhan</th>
  <th style="text-align:right;">Rp <?= number_format($grandTotal,0,',','.') ?></th>
</tr>
</tfoot>
</table>

<!-- ===== TANDA TANGAN ===== -->
<div class="ttd">
  <p>
    Cilageni, <?= date('d').' '.bulanIndonesia(date('n')).' '.date('Y') ?><br>
    Bendahara
  </p>
  <br><br>
  <p><strong>( <?= htmlspecialchars($_SESSION['nama'] ?? 'Bendahara') ?> )</strong></p>
</div>

<script>
window.print();
</script>

</body>
</html>
