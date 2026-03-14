<?php
include "../config/koneksi.php";

if (isset($_GET['tingkat'])) {
    $tingkat = mysqli_real_escape_string($koneksi, $_GET['tingkat']);

    // Logika Filter yang sangat ketat:
    if ($tingkat === 'X') {
        // Ambil yang diawali X, tapi karakter keduanya BUKAN I (menghilangkan XI dan XII)
        $query_filter = "kelas REGEXP '^X([^I]|$)'";
    } elseif ($tingkat === 'XI') {
        // Ambil yang diawali XI, tapi karakter ketiganya BUKAN I (menghilangkan XII)
        $query_filter = "kelas REGEXP '^XI([^I]|$)'";
    } elseif ($tingkat === 'XII') {
        // XII sudah unik, bisa pakai LIKE
        $query_filter = "kelas LIKE 'XII%'";
    } else {
        $query_filter = "0";
    }

    $q = mysqli_query($koneksi, "
        SELECT DISTINCT kelas 
        FROM siswa 
        WHERE $query_filter 
        ORDER BY kelas ASC
    ");

    if (mysqli_num_rows($q) > 0) {
        echo "<option value=''>- Pilih Kelas -</option>";
        while ($r = mysqli_fetch_assoc($q)) {
            echo "<option value='{$r['kelas']}'>{$r['kelas']}</option>";
        }
    } else {
        echo "<option value=''>Data tidak ditemukan</option>";
    }
}
?>