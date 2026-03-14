<?php
include "../config/koneksi.php";

// 1. Tambahkan validasi agar tidak error jika 'kelas' kosong
if (isset($_GET['kelas'])) {
    // 2. Gunakan mysqli_real_escape_string untuk keamanan database
    $kelas = mysqli_real_escape_string($koneksi, $_GET['kelas']);

    $q = mysqli_query($koneksi, "
        SELECT id_siswa, nisn, nama_lengkap 
        FROM siswa 
        WHERE kelas='$kelas'
        ORDER BY nama_lengkap ASC
    ");

    // 3. Berikan opsi default agar dropdown tidak langsung memilih nama pertama
    echo "<option value=''>-- Pilih Nama Siswa --</option>";

    if (mysqli_num_rows($q) > 0) {
        while ($s = mysqli_fetch_assoc($q)) {
            echo "<option value='{$s['id_siswa']}'>
                    {$s['nisn']} | " . htmlspecialchars($s['nama_lengkap']) . "
                  </option>";
        }
    } else {
        echo "<option value=''>Siswa tidak ditemukan</option>";
    }
}
?>