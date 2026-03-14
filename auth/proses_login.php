<?php
session_start();
include "../config/koneksi.php";

$username = $_POST['username'] ?? '';
$password = $_POST['password'] ?? '';

if($username=='' || $password==''){
    $status = "error";
    $pesan  = "Username dan password wajib diisi";
    $warna  = "danger";
    $tujuan = "login.php";
}else{

    $cekUser = mysqli_query(
        $koneksi,
        "SELECT u.*, 
         s.nama_lengkap AS nama_siswa, 
         p.nama_lengkap AS nama_pegawai 
         FROM users u 
         LEFT JOIN siswa s ON u.username = CAST(s.nisn AS CHAR) 
         LEFT JOIN pegawai p ON u.username = CAST(p.peg_id AS CHAR) 
         WHERE u.username='$username'"
    );

    if(mysqli_num_rows($cekUser) == 0){
        $status = "error";
        $pesan  = "Username tidak ditemukan";
        $warna  = "danger";
        $tujuan = "login.php";

    }else{
        $data = mysqli_fetch_assoc($cekUser);

        if($data['password'] != $password){
            $status = "error";
            $pesan  = "Password salah";
            $warna  = "danger";
            $tujuan = "login.php";

        }else{
            if(!empty($data['nama_siswa'])){
                $namaTampilan = $data['nama_siswa'];
            } elseif(!empty($data['nama_pegawai'])){
                $namaTampilan = $data['nama_pegawai'];
            } else {
                $namaTampilan = $data['username'];
            }

            $_SESSION['id_user']  = $data['id_user'];
            $_SESSION['role']     = $data['role'];
            $_SESSION['username'] = $data['username'];
            $_SESSION['nama']     = $namaTampilan;

            switch ($data['role']) {
                case 'staff_tu':
                    $tujuan   = "../staff_tu/dashboard.php";
                    $roleText = "Staff Tata Usaha"; break;
                case 'bendahara':
                    $tujuan   = "../bendahara/dashboard.php";
                    $roleText = "Bendahara"; break;
                case 'kepsek':
                    $tujuan   = "../kepsek/dashboard.php";
                    $roleText = "Kepala Sekolah"; break;
                case 'siswa':
                    $tujuan   = "../siswa/dashboard.php";
                    $roleText = "Siswa / Orang Tua Wali"; break;
                default:
                    $tujuan   = "../index.php";
                    $roleText = "Pengguna";
            }

            $status = "success";
            $pesan  = "Selamat datang, " . htmlspecialchars($namaTampilan);
            $warna  = "success";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Status Login</title>
<link href="../assets/img/apple-touch-icon.png" rel="icon">

<style>
  * { margin: 0; padding: 0; box-sizing: border-box; }

  body {
    min-height: 100vh;
    background: #0f1923;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    position: relative;
    overflow: hidden;
  }

  /* Grid background */
  body::before {
    content: '';
    position: fixed;
    inset: 0;
    background-image:
      linear-gradient(rgba(255,255,255,0.03) 1px, transparent 1px),
      linear-gradient(90deg, rgba(255,255,255,0.03) 1px, transparent 1px);
    background-size: 50px 50px;
    z-index: 0;
  }

  /* Glow blobs */
  .blob {
    position: fixed;
    border-radius: 50%;
    filter: blur(80px);
    z-index: 0;
    pointer-events: none;
  }
  .blob-1 {
    width: 400px; height: 400px;
    background: <?= ($status=="success") ? "rgba(16,185,129,0.08)" : "rgba(239,68,68,0.08)" ?>;
    top: -100px; left: -100px;
    animation: drift 10s ease-in-out infinite;
  }
  .blob-2 {
    width: 300px; height: 300px;
    background: rgba(59,130,246,0.06);
    bottom: -80px; right: -80px;
    animation: drift 13s ease-in-out infinite reverse;
  }

  @keyframes drift {
    0%, 100% { transform: translate(0,0); }
    50% { transform: translate(20px, 25px); }
  }

  .box {
    position: relative;
    z-index: 1;
    text-align: center;
    max-width: 420px;
    width: 100%;
    padding: 2.5rem 2rem;
    background: rgba(17, 25, 35, 0.95);
    border: 1px solid rgba(255,255,255,0.08);
    border-radius: 20px;
    box-shadow: 0 30px 60px rgba(0,0,0,0.5);
    animation: fadeUp 0.6s ease;
    overflow: hidden;
  }

  /* Top accent line */
  .box::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 3px;
    background: <?= ($status=="success")
      ? "linear-gradient(90deg, #10b981, #3b82f6, #10b981)"
      : "linear-gradient(90deg, #ef4444, #f97316, #ef4444)" ?>;
    background-size: 200% 100%;
    animation: shimmer 3s linear infinite;
  }

  @keyframes shimmer {
    0%   { background-position: 200% 0; }
    100% { background-position: -200% 0; }
  }

  @keyframes fadeUp {
    from { opacity: 0; transform: translateY(20px); }
    to   { opacity: 1; transform: translateY(0); }
  }

  .status-icon {
    width: 64px;
    height: 64px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 1.2rem;
    font-size: 1.8rem;
    background: <?= ($status=="success") ? "rgba(16,185,129,0.15)" : "rgba(239,68,68,0.15)" ?>;
    border: 1px solid <?= ($status=="success") ? "rgba(16,185,129,0.3)" : "rgba(239,68,68,0.3)" ?>;
  }

  .box h4 {
    font-size: 1.3rem;
    font-weight: 700;
    margin-bottom: 0.5rem;
    color: <?= ($status=="success") ? "#10b981" : "#f87171" ?>;
    letter-spacing: -0.2px;
  }

  .box .pesan {
    font-size: 0.9rem;
    color: #94a3b8;
    margin-bottom: 1.8rem;
    line-height: 1.6;
  }

  /* Spinner custom */
  .spinner-wrap {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    margin-bottom: 1rem;
  }

  .dot {
    width: 9px;
    height: 9px;
    border-radius: 50%;
    background: <?= ($status=="success") ? "#10b981" : "#f87171" ?>;
    animation: bounce 1.2s infinite ease-in-out;
  }
  .dot:nth-child(2) { animation-delay: 0.2s; }
  .dot:nth-child(3) { animation-delay: 0.4s; }

  @keyframes bounce {
    0%, 80%, 100% { transform: scale(0.6); opacity: 0.4; }
    40%           { transform: scale(1.1); opacity: 1; }
  }

  .redirect-text {
    font-size: 0.78rem;
    color: #475569;
    letter-spacing: 0.3px;
  }

  /* Progress bar */
  .progress-track {
    height: 3px;
    background: rgba(255,255,255,0.07);
    border-radius: 999px;
    margin-top: 1.5rem;
    overflow: hidden;
  }

  .progress-fill {
    height: 100%;
    border-radius: 999px;
    background: <?= ($status=="success") ? "#10b981" : "#f87171" ?>;
    animation: fill <?= ($status=="success") ? "2.5s" : "1.8s" ?> linear forwards;
  }

  @keyframes fill {
    from { width: 0%; }
    to   { width: 100%; }
  }

  @media (max-width: 480px) {
    .box { padding: 2rem 1.4rem; }
    .box h4 { font-size: 1.15rem; }
  }
</style>

<script>
  setTimeout(function(){
    window.location.href = "<?= $tujuan ?>";
  }, <?= ($status=="success") ? 2500 : 1800 ?>);
</script>
</head>

<body>
  <div class="blob blob-1"></div>
  <div class="blob blob-2"></div>

  <div class="box">
    <div class="status-icon">
      <?= ($status=="success") ? "✓" : "✗" ?>
    </div>

    <h4><?= ($status=="success") ? "Login Berhasil" : "Login Gagal" ?></h4>

    <p class="pesan"><?= htmlspecialchars($pesan) ?></p>

    <div class="spinner-wrap">
      <div class="dot"></div>
      <div class="dot"></div>
      <div class="dot"></div>
    </div>

    <p class="redirect-text">
      <?= ($status=="success") ? "Mengalihkan ke dashboard..." : "Kembali ke halaman login..." ?>
    </p>

    <div class="progress-track">
      <div class="progress-fill"></div>
    </div>
  </div>
</body>
</html>