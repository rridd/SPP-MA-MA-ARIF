<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'kepsek') {
  die("Akses ditolak");
}

include "../config/koneksi.php";

/* ===== AMBIL NAMA BENDAHARA ===== */
$bendahara = mysqli_fetch_assoc(mysqli_query(
  $koneksi,
  "SELECT p.nama_lengkap 
   FROM pegawai p 
   JOIN users u ON p.id_user = u.id_user
   WHERE u.role='bendahara'
   LIMIT 1"
))['nama_lengkap'] ?? '_______________';

/* ===== ARRAY NAMA BULAN (konsisten dengan laporan.php & laporan_detail.php) ===== */
$nama_bulan = [
  '01' => 'Januari',  '02' => 'Februari', '03' => 'Maret',
  '04' => 'April',    '05' => 'Mei',       '06' => 'Juni',
  '07' => 'Juli',     '08' => 'Agustus',   '09' => 'September',
  '10' => 'Oktober',  '11' => 'November',  '12' => 'Desember'
];

function bulanIndonesia($angka) {
  $bulan = [
    1=>'Januari', 2=>'Februari', 3=>'Maret',    4=>'April',
    5=>'Mei',     6=>'Juni',     7=>'Juli',      8=>'Agustus',
    9=>'September',10=>'Oktober',11=>'November', 12=>'Desember'
  ];
  return $bulan[(int)$angka] ?? '';
}

/* ===== PARAMETER FILTER ===== */
$kelas_filter  = $_GET['kelas']        ?? '';
$id_tahun      = $_GET['id_tahun']     ?? '';
$bulan_input   = isset($_GET['bulan']) ? $_GET['bulan'] : ''; // angka: "1", "2", dst atau ""
$search_kelas  = $_GET['search_kelas'] ?? '';

// ✅ FIX: Konversi bulan ke format dua digit agar cocok dengan array $nama_bulan
$bulan_filter  = $bulan_input !== '' ? (int)$bulan_input : '';
$bulan_display = $bulan_filter !== '' ? str_pad($bulan_filter, 2, '0', STR_PAD_LEFT) : '';

/* ===== BUILD WHERE CLAUSE ===== */
$where = "WHERE p.status = 'LUNAS'";

// Filter Tahun Ajaran
if (!empty($id_tahun)) {
  $id_tahun_safe = mysqli_real_escape_string($koneksi, $id_tahun);
  $where .= " AND p.id_tahun = '$id_tahun_safe'";
}

// ✅ FIX: Filter bulan pakai kolom p.bulan (teks: "Januari", "Februari", dst)
//    BUKAN MONTH(p.tanggal) — konsisten dengan laporan.php & laporan_detail.php
if ($bulan_filter !== '') {
  $bulan_nama = $nama_bulan[$bulan_display] ?? '';
  if ($bulan_nama !== '') {
    $bulan_safe = mysqli_real_escape_string($koneksi, $bulan_nama);
    $where .= " AND p.bulan = '$bulan_safe'";
  }
}

// Filter Kelas Tingkat (X / XI / XII)
if (!empty($kelas_filter)) {
  $kelas_safe = mysqli_real_escape_string($koneksi, $kelas_filter);

  if ($kelas_filter == 'X') {
    $where .= " AND (
      s.kelas = 'X' OR
      (s.kelas LIKE 'X %' OR s.kelas LIKE 'X.%' OR s.kelas LIKE 'X-%') AND
      s.kelas NOT LIKE 'XI%' AND
      s.kelas NOT LIKE 'XII%'
    )";
  } elseif ($kelas_filter == 'XI') {
    $where .= " AND (
      s.kelas = 'XI' OR
      (s.kelas LIKE 'XI %' OR s.kelas LIKE 'XI.%' OR s.kelas LIKE 'XI-%') AND
      s.kelas NOT LIKE 'XII%'
    )";
  } elseif ($kelas_filter == 'XII') {
    $where .= " AND (
      s.kelas = 'XII' OR
      s.kelas LIKE 'XII %' OR
      s.kelas LIKE 'XII.%' OR
      s.kelas LIKE 'XII-%'
    )";
  }
}

// Filter Kelas Spesifik (misal: X IPA 1)
if (!empty($search_kelas)) {
  $search_kelas_safe = mysqli_real_escape_string($koneksi, $search_kelas);
  $where .= " AND s.kelas LIKE '%$search_kelas_safe%'";
}

/* ===== GET NAMA TAHUN AJARAN ===== */
$nama_tahun_ajaran = '';
if (!empty($id_tahun)) {
  $stmt = mysqli_prepare($koneksi, "SELECT tahun_ajaran FROM tahun_ajaran WHERE id_tahun = ?");
  mysqli_stmt_bind_param($stmt, "s", $id_tahun);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  $ta = mysqli_fetch_assoc($result);
  $nama_tahun_ajaran = $ta['tahun_ajaran'] ?? '';
  mysqli_stmt_close($stmt);
}

/* ===== BUILD TITLE PERIODE ===== */
// ✅ FIX: Gunakan $bulan_display & $nama_bulan agar konsisten
$title_periode = '';
if ($bulan_filter !== '' && isset($nama_bulan[$bulan_display])) {
  $title_periode .= $nama_bulan[$bulan_display] . ' ';
}
if (!empty($nama_tahun_ajaran)) {
  $title_periode .= $nama_tahun_ajaran;
}
if (empty(trim($title_periode))) {
  $title_periode = 'Semua Periode';
}

/* ===== BUILD TITLE KELAS ===== */
$title_kelas = 'Semua Kelas';
if (!empty($search_kelas)) {
  $title_kelas = 'Kelas ' . htmlspecialchars($search_kelas);
} elseif (!empty($kelas_filter)) {
  $title_kelas = 'Kelas ' . htmlspecialchars($kelas_filter);
}

/* ===== QUERY DATA ===== */
if (!empty($search_kelas)) {
  // DETAIL PER TRANSAKSI (kelas spesifik)
  $query = "SELECT s.kelas, p.tanggal, p.jumlah_bayar
            FROM pembayaran p
            JOIN siswa s ON p.id_siswa = s.id_siswa
            $where
            ORDER BY s.kelas ASC, p.tanggal DESC";
  $mode = 'detail';
} else {
  // RINGKASAN PER TINGKAT KELAS
  // ✅ FIX: Kondisi CASE tidak overlap (XII dicek dulu, lalu XI, lalu X)
  $query = "SELECT 
              CASE 
                WHEN s.kelas LIKE 'XII%' THEN 'XII'
                WHEN s.kelas LIKE 'XI%'  THEN 'XI'
                WHEN s.kelas LIKE 'X%'   THEN 'X'
                ELSE s.kelas
              END as tingkat_kelas,
              COUNT(DISTINCT p.id_pembayaran) as jumlah_transaksi,
              SUM(p.jumlah_bayar) as total_bayar
            FROM pembayaran p
            JOIN siswa s ON p.id_siswa = s.id_siswa
            $where
            GROUP BY tingkat_kelas
            ORDER BY 
              CASE 
                WHEN tingkat_kelas = 'X'   THEN 1
                WHEN tingkat_kelas = 'XI'  THEN 2
                WHEN tingkat_kelas = 'XII' THEN 3
                ELSE 4
              END";
  $mode = 'ringkasan';
}

$data = mysqli_query($koneksi, $query);

if (!$data) {
  die("Error Query: " . mysqli_error($koneksi) . "<br><pre>$query</pre>");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Laporan Pembayaran SPP – <?= htmlspecialchars($title_kelas) ?></title>
<link href="../assets/img/apple-touch-icon.png" rel="icon">
<style>
  body {
    font-family: "Times New Roman", serif;
    font-size: 12px;
    color: #000;
  }

  @page {
    size: A4;
    margin: 20mm;
  }

  @media print {
    .no-print { display: none; }
  }

  /* ===== KOP ===== */
  .kop-surat {
    display: flex;
    align-items: center;
    margin-bottom: 5px;
  }

  .kop-surat img { width: 120px; }

  .kop-text { text-align: center; flex: 1; }

  .kop-text h4 {
    margin: 0;
    font-size: 16px;
    text-transform: uppercase;
  }

  .kop-text p { margin: 2px 0; font-size: 11px; }

  .garis {
    border-top: 3px solid #000;
    border-bottom: 1px solid #000;
    height: 4px;
    margin: 8px 0 15px 0;
  }

  /* ===== JUDUL ===== */
  .judul {
    text-align: center;
    font-weight: bold;
    margin-bottom: 5px;
    text-transform: uppercase;
    font-size: 14px;
  }

  .sub-judul {
    text-align: center;
    margin-bottom: 3px;
    font-size: 11px;
  }

  .info-cetak {
    text-align: center;
    margin-bottom: 15px;
    font-size: 10px;
    color: #666;
  }

  /* ===== TABEL ===== */
  table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 10px;
  }

  th, td {
    border: 1px solid #000;
    padding: 8px;
  }

  th {
    text-align: center;
    background-color: #f0f0f0;
    font-weight: bold;
  }

  tfoot th { background-color: #e0e0e0; }

  /* ===== TTD ===== */
  .ttd { margin-top: 40px; text-align: right; }

  /* ===== BUTTON ===== */
  .btn-print {
    margin-bottom: 15px;
    padding: 10px 20px;
    cursor: pointer;
    background: #4154f1;
    color: white;
    border: none;
    border-radius: 5px;
    font-size: 14px;
  }

  .btn-print:hover { background: #3145d9; }
</style>
</head>

<body>

<!-- ===== BUTTON CETAK ===== -->
<button onclick="window.print()" class="btn-print no-print">🖨️ Cetak / Simpan PDF</button>

<!-- ===== KOP SURAT ===== -->
<div class="kop-surat">
  <img src="../assets/img/logo-ma.png" alt="Logo Sekolah">
  <div class="kop-text">
    <h4>MA MA'ARIF CILAGENI KADUNGORA</h4>
    <p>Jalan Raya Rancasalak No. 217, Cilageni, Kadungora</p>
    <p>Kabupaten Garut – Jawa Barat 44151</p>
  </div>
</div>
<div class="garis"></div>

<!-- ===== JUDUL ===== -->
<div class="judul">LAPORAN PEMBAYARAN SPP</div>
<div class="sub-judul"><?= htmlspecialchars($title_kelas) ?></div>
<div class="sub-judul">Periode: <?= htmlspecialchars($title_periode) ?></div>
<div class="info-cetak no-print">Dicetak pada: <?= date('d/m/Y H:i:s') ?></div>

<!-- ===== TABEL ===== -->

<?php if ($mode === 'ringkasan'): ?>
  <!-- TABEL RINGKASAN PER TINGKAT KELAS -->
  <table>
    <thead>
      <tr>
        <th width="8%">No</th>
        <th>Kelas</th>
        <th width="22%">Jumlah Transaksi</th>
        <th width="30%">Total Pembayaran</th>
      </tr>
    </thead>
    <tbody>
    <?php
    $no              = 1;
    $grand_total     = 0;
    $total_transaksi = 0;
    $rows            = [];

    // Tampung dulu untuk hitung total sebelum render
    while ($d = mysqli_fetch_assoc($data)) {
      $rows[] = $d;
      $grand_total     += $d['total_bayar'];
      $total_transaksi += $d['jumlah_transaksi'];
    }

    if (empty($rows)): ?>
      <tr>
        <td colspan="4" align="center" style="padding:30px;">
          <em>Tidak ada data pembayaran</em>
        </td>
      </tr>
    <?php else:
      foreach ($rows as $d): ?>
        <tr>
          <td align="center"><?= $no++ ?></td>
          <td align="center"><strong>Kelas <?= htmlspecialchars($d['tingkat_kelas']) ?></strong></td>
          <td align="center"><?= $d['jumlah_transaksi'] ?> transaksi</td>
          <td align="right"><strong>Rp <?= number_format($d['total_bayar'], 0, ',', '.') ?></strong></td>
        </tr>
      <?php endforeach;
    endif; ?>
    </tbody>
    <?php if ($grand_total > 0): ?>
    <tfoot>
      <tr>
        <th colspan="2" style="text-align:center;">TOTAL KESELURUHAN</th>
        <th style="text-align:center;"><?= $total_transaksi ?> transaksi</th>
        <th style="text-align:right;">Rp <?= number_format($grand_total, 0, ',', '.') ?></th>
      </tr>
    </tfoot>
    <?php endif; ?>
  </table>

<?php else: ?>
  <!-- TABEL DETAIL PER TRANSAKSI -->
  <table>
    <thead>
      <tr>
        <th width="8%">No</th>
        <th>Kelas</th>
        <th width="25%">Tanggal Bayar</th>
        <th width="30%">Jumlah</th>
      </tr>
    </thead>
    <tbody>
    <?php
    $no               = 1;
    $grand_total      = 0;
    $jumlah_transaksi = 0;

    if (mysqli_num_rows($data) == 0): ?>
      <tr>
        <td colspan="4" align="center" style="padding:30px;">
          <em>Tidak ada data pembayaran</em>
        </td>
      </tr>
    <?php else:
      while ($d = mysqli_fetch_assoc($data)):
        $grand_total += $d['jumlah_bayar'];
        $jumlah_transaksi++;
    ?>
      <tr>
        <td align="center"><?= $no++ ?></td>
        <td align="center"><?= htmlspecialchars($d['kelas']) ?></td>
        <td align="center"><?= date('d/m/Y', strtotime($d['tanggal'])) ?></td>
        <td align="right"><strong>Rp <?= number_format($d['jumlah_bayar'], 0, ',', '.') ?></strong></td>
      </tr>
    <?php
      endwhile;
    endif; ?>
    </tbody>
    <?php if ($grand_total > 0): ?>
    <tfoot>
      <tr>
        <th colspan="3" style="text-align:right;">
          TOTAL KESELURUHAN (<?= $jumlah_transaksi ?> transaksi)
        </th>
        <th style="text-align:right;">Rp <?= number_format($grand_total, 0, ',', '.') ?></th>
      </tr>
    </tfoot>
    <?php endif; ?>
  </table>
<?php endif; ?>

<!-- ===== TTD ===== -->
<div class="ttd">
  <p>Cilageni, <?= date('d') . ' ' . bulanIndonesia(date('n')) . ' ' . date('Y') ?></p>
  <p>Bendahara</p>
  <br><br><br><br>
  <strong>( <?= htmlspecialchars($bendahara) ?> )</strong>
</div>

<script>
window.onload = function () {
  window.print();
};
</script>

</body>
</html>
<?php
mysqli_close($koneksi);
?>