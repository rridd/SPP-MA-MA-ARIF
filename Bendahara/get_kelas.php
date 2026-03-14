<?php
include "../config/koneksi.php";

if (isset($_GET['tingkat'])) {
    $tingkat = mysqli_real_escape_string($koneksi, $_GET['tingkat']);

    // ✅ PERBAIKAN: Logika filter yang lebih ketat
    if ($tingkat === 'X') {
        // Hanya ambil yang formatnya X.angka (X.1, X.2, X.3)
        // BUKAN XI atau XII
        $query_filter = "kelas LIKE 'X.%'";
        
    } elseif ($tingkat === 'XI') {
        // Hanya ambil yang formatnya XI spasi atau XI.
        // Hindari XII
        $query_filter = "(kelas LIKE 'XI %' OR kelas LIKE 'XI.%')";
        
    } elseif ($tingkat === 'XII') {
        // Ambil semua yang diawali XII
        $query_filter = "kelas LIKE 'XII%'";
        
    } else {
        // Jika tingkat tidak valid
        echo "<option value=''>- Pilih Kelas -</option>";
        exit;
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
            echo "<option value='" . htmlspecialchars($r['kelas']) . "'>" 
                 . htmlspecialchars($r['kelas']) . "</option>";
        }
    } else {
        echo "<option value=''>Tidak ada kelas tersedia</option>";
    }
} else {
    echo "<option value=''>- Pilih Kelas -</option>";
}
?>