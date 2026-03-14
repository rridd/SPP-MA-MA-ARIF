<?php
session_start();
include "../config/koneksi.php";

// 1. Keamanan
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff_tu') {
    die("Akses Ditolak.");
}

// 2. Ambil Parameter
$bulan = mysqli_real_escape_string($koneksi, $_GET['bulan'] ?? '');
$id_tahun = mysqli_real_escape_string($koneksi, $_GET['id_tahun'] ?? '');

if (empty($bulan) || empty($id_tahun)) {
    die("Parameter bulan atau tahun tidak lengkap.");
}

// ==========================================
// KONFIGURASI TOKEN WHATSAPP
$token = "hpMjesNMATBkWt8cnjKP"; // <-- Tempel token asli di dalam tanda kutip
// ==========================================

// 3. Query Siswa yang Belum Lunas (JOIN ke tabel spp berdasarkan kelas & tahun)
$query = mysqli_query($koneksi, "
    SELECT s.id_siswa, s.nama_lengkap, s.no_telp_ortu, s.nisn, s.kelas,
           spp.nominal, spp.tanggal_jatuh_tempo
    FROM siswa s
    JOIN spp ON spp.kelas = s.kelas AND spp.id_tahun = '$id_tahun'
    WHERE NOT EXISTS (
        SELECT 1 FROM pembayaran p 
        WHERE p.id_siswa = s.id_siswa 
        AND p.bulan = '$bulan' 
        AND p.id_tahun = '$id_tahun' 
        AND p.status = 'LUNAS'
    )
");

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Proses Pengiriman Notifikasi - SPP MA Ma'arif</title>
    <link href="../assets/img/apple-touch-icon.png" rel="icon">
    <link href="../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --bg-main: #f0f2f0;
            --bg-card: #ffffff;
            --bg-subtle: #f7f8f7;
            --bg-muted: #eef0ee;

            --text-primary: #1c2320;
            --text-secondary: #4a5550;
            --text-muted: #7a8a84;

            --accent-teal: #3d7a6e;
            --accent-teal-light: #eaf3f1;
            --accent-teal-mid: #c2ddd8;

            --accent-amber: #8a6a2e;
            --accent-amber-light: #f5ede0;
            --accent-amber-mid: #d9c09a;

            --accent-rose: #8a3a3a;
            --accent-rose-light: #f5e8e8;
            --accent-rose-mid: #d9a0a0;

            --border: #dde2de;
            --shadow: 0 2px 16px rgba(30, 45, 38, 0.07);
            --shadow-md: 0 4px 24px rgba(30, 45, 38, 0.10);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: var(--bg-main);
            background-image: 
                radial-gradient(circle at 20% 20%, rgba(61, 122, 110, 0.06) 0%, transparent 50%),
                radial-gradient(circle at 80% 80%, rgba(61, 122, 110, 0.04) 0%, transparent 50%);
            min-height: 100vh;
            padding: 36px 20px;
            color: var(--text-primary);
            line-height: 1.6;
        }
        
        .container-custom {
            max-width: 960px;
            margin: 0 auto;
        }
        
        /* Header Card */
        .header-card {
            background: var(--bg-card);
            border-radius: 16px;
            padding: 28px 30px;
            margin-bottom: 20px;
            box-shadow: var(--shadow);
            border: 1px solid var(--border);
            animation: slideDown 0.4s ease;
        }
        
        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .header-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 15px;
            flex-wrap: wrap;
        }

        .header-card h1 {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 6px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .header-card h1 i {
            color: var(--accent-teal);
            font-size: 1.6rem;
        }
        
        .header-card p {
            color: var(--text-muted);
            font-size: 0.9rem;
            margin: 0;
        }
        
        .target-info {
            background: var(--accent-teal-light);
            color: var(--accent-teal);
            border: 1px solid var(--accent-teal-mid);
            padding: 10px 16px;
            border-radius: 10px;
            margin-top: 16px;
            font-weight: 600;
            font-size: 0.875rem;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        
        /* Progress Summary */
        .progress-summary {
            background: var(--bg-card);
            border-radius: 16px;
            padding: 24px 28px;
            margin-bottom: 20px;
            box-shadow: var(--shadow);
            border: 1px solid var(--border);
            animation: fadeIn 0.5s ease 0.15s both;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: scale(0.98); }
            to { opacity: 1; transform: scale(1); }
        }
        
        .section-title {
            font-size: 0.8rem;
            font-weight: 700;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.8px;
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .section-title::after {
            content: '';
            flex: 1;
            height: 1px;
            background: var(--border);
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 14px;
        }
        
        .stat-card {
            padding: 20px;
            border-radius: 12px;
            text-align: center;
            border: 1px solid var(--border);
            background: var(--bg-subtle);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow);
        }
        
        .stat-card i {
            font-size: 1.6rem;
            margin-bottom: 8px;
        }
        
        .stat-card .stat-value {
            font-size: 2rem;
            font-weight: 700;
            margin: 4px 0;
        }
        
        .stat-card .stat-label {
            font-size: 0.8rem;
            color: var(--text-muted);
            font-weight: 500;
        }
        
        .stat-card.web {
            background: var(--accent-teal-light);
            border-color: var(--accent-teal-mid);
        }
        .stat-card.web i { color: var(--accent-teal); }
        .stat-card.web .stat-value { color: var(--accent-teal); }
        
        .stat-card.whatsapp {
            background: #eef5ec;
            border-color: #b8d9b2;
        }
        .stat-card.whatsapp i { color: #3a7a33; }
        .stat-card.whatsapp .stat-value { color: #3a7a33; }
        
        /* Log Container */
        .logs-container {
            background: var(--bg-card);
            border-radius: 16px;
            padding: 24px 28px;
            margin-bottom: 20px;
            box-shadow: var(--shadow);
            border: 1px solid var(--border);
            max-height: 600px;
            overflow-y: auto;
        }
        
        /* Custom Scrollbar */
        .logs-container::-webkit-scrollbar { width: 6px; }
        .logs-container::-webkit-scrollbar-track { background: var(--bg-muted); border-radius: 10px; }
        .logs-container::-webkit-scrollbar-thumb { background: var(--border); border-radius: 10px; }
        .logs-container::-webkit-scrollbar-thumb:hover { background: #b5bfb8; }
        
        /* Log Item */
        .log-item {
            background: var(--bg-subtle);
            border: 1px solid var(--border);
            border-left: 3px solid var(--border);
            padding: 16px 18px;
            margin-bottom: 10px;
            border-radius: 10px;
            animation: slideInRight 0.35s ease;
            transition: background 0.2s ease;
        }
        
        @keyframes slideInRight {
            from { opacity: 0; transform: translateX(-12px); }
            to { opacity: 1; transform: translateX(0); }
        }
        
        .log-item:hover { background: var(--bg-muted); }
        
        .log-item.success {
            border-left-color: var(--accent-teal);
            background: var(--accent-teal-light);
            border-color: var(--accent-teal-mid);
        }
        
        .log-item.partial {
            border-left-color: var(--accent-amber);
            background: var(--accent-amber-light);
            border-color: var(--accent-amber-mid);
        }
        
        .log-item.failed {
            border-left-color: var(--accent-rose);
            background: var(--accent-rose-light);
            border-color: var(--accent-rose-mid);
        }
        
        .log-item-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .student-name {
            font-weight: 600;
            color: var(--text-primary);
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 7px;
        }

        .student-name i { color: var(--accent-teal); }

        .student-info {
            color: var(--text-secondary);
            font-size: 0.8rem;
            font-weight: 500;
            margin-top: 3px;
        }
        
        .student-phone {
            color: var(--text-muted);
            font-size: 0.8rem;
            margin-top: 2px;
        }
        
        .status-badges {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }
        
        .badge-custom {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.72rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            letter-spacing: 0.2px;
        }
        
        .badge-web {
            background: var(--accent-teal);
            color: #fff;
        }
        
        .badge-whatsapp {
            background: #3a7a33;
            color: #fff;
        }
        
        .badge-error {
            background: var(--accent-rose);
            color: #fff;
        }
        
        .badge-warning {
            background: var(--accent-amber);
            color: #fff;
        }
        
        .error-detail {
            font-size: 0.78rem;
            color: var(--accent-rose);
            margin-top: 8px;
            padding: 7px 11px;
            background: rgba(138, 58, 58, 0.07);
            border-radius: 6px;
            border-left: 2px solid var(--accent-rose-mid);
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
        }
        
        .empty-icon {
            width: 88px;
            height: 88px;
            background: var(--accent-teal-light);
            border: 2px solid var(--accent-teal-mid);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 2.5rem;
            color: var(--accent-teal);
        }
        
        .empty-title {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 8px;
        }
        
        .empty-text {
            color: var(--text-muted);
            font-size: 0.9rem;
        }
        
        /* Action Button */
        .action-card {
            background: var(--bg-card);
            border-radius: 16px;
            padding: 22px 28px;
            text-align: center;
            box-shadow: var(--shadow);
            border: 1px solid var(--border);
            animation: fadeIn 0.5s ease 0.3s both;
        }
        
        .btn-back {
            background: var(--accent-teal);
            color: white;
            border: none;
            padding: 10px 22px;
            border-radius: 10px;
            font-weight: 600;
            font-size: 0.875rem;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            transition: all 0.2s ease;
            box-shadow: 0 2px 10px rgba(61, 122, 110, 0.25);
            white-space: nowrap;
            flex-shrink: 0;
        }
        
        .btn-back:hover {
            background: #336660;
            transform: translateY(-1px);
            box-shadow: 0 4px 16px rgba(61, 122, 110, 0.35);
            color: white;
        }
        
        .btn-back:active { transform: translateY(0); }
        
        /* Footer */
        .footer {
            color: var(--text-muted);
            font-size: 0.8rem;
        }

        /* Responsive */
        @media (max-width: 768px) {
            body { padding: 20px 14px; }
            .header-card, .progress-summary, .logs-container, .action-card { padding: 18px 18px; }
            .header-card h1 { font-size: 1.25rem; }
            .stats-grid { grid-template-columns: 1fr; }
            .log-item-header { flex-direction: column; align-items: flex-start; }
            .logs-container { max-height: 480px; }
        }
    </style>
</head>
<body>
    <div class="container-custom">
        
        <!-- Header -->
        <div class="header-card">
            <div class="header-top">
                <div>
                    <h1>
                        <i class="bi bi-send-check-fill"></i>
                        Proses Pengiriman Notifikasi
                    </h1>
                    <p>Sistem sedang mengirimkan notifikasi pembayaran SPP kepada siswa yang belum melunasi</p>
                </div>
                <a href="notifikasi.php" class="btn-back">
                    <i class="bi bi-arrow-left-circle-fill"></i>
                    Kembali
                </a>
            </div>
            <div class="target-info">
                <i class="bi bi-calendar-check"></i> Target Periode: <strong><?= $bulan ?></strong>
            </div>
        </div>

        <?php
        $sukses_wa = 0;
        $sukses_web = 0;
        $gagal = 0;
        $total_siswa = mysqli_num_rows($query);
        ?>

        <!-- Progress Summary -->
        <div class="progress-summary">
            <div class="section-title"><i class="bi bi-bar-chart-fill"></i> Ringkasan Pengiriman</div>
            <div class="stats-grid">
                <div class="stat-card web">
                    <i class="bi bi-globe"></i>
                    <div class="stat-value" id="count-web">0</div>
                    <div class="stat-label">Notifikasi Website</div>
                </div>
                <div class="stat-card whatsapp">
                    <i class="bi bi-whatsapp"></i>
                    <div class="stat-value" id="count-wa">0</div>
                    <div class="stat-label">Pesan WhatsApp</div>
                </div>
            </div>
        </div>

        <!-- Logs -->
        <div class="logs-container">
            <div class="section-title" style="position:sticky;top:0;background:white;padding-bottom:10px;z-index:10;margin:-4px -28px 18px;padding:0 28px 12px;border-bottom:1px solid var(--border);">
                <i class="bi bi-list-check"></i> Log Pengiriman
            </div>
    
            <?php if ($total_siswa > 0): ?>
                <div id="logs-content">
                    <?php
                    while ($data = mysqli_fetch_assoc($query)) {
                        $id_siswa      = $data['id_siswa'];
                        $nama          = $data['nama_lengkap'];
                        $kelas         = $data['kelas'];
                        $original_hp   = $data['no_telp_ortu'];
                        $nominal       = number_format($data['nominal'], 0, ',', '.');

                        $jatuh_tempo     = $data['tanggal_jatuh_tempo'];
                        $tanggal_akhir   = $jatuh_tempo
                            ? date('d F Y', strtotime($jatuh_tempo))
                            : 'akhir bulan ini';

                        $status_web = false;
                        $status_wa  = false;
                        $wa_error   = '';

                        // BAGIAN 1: KIRIM KE NOTIFIKASI WEBSITE (DATABASE)
                        $judul_notif = "Tagihan SPP $bulan";
                        $pesan_notif = "SPP ananda $nama kelas $kelas bulan $bulan sebesar Rp $nominal belum terkonfirmasi. Mohon diselesaikan sebelum $tanggal_akhir.";
                        
                        $judul_sql = mysqli_real_escape_string($koneksi, $judul_notif);
                        $pesan_sql = mysqli_real_escape_string($koneksi, $pesan_notif);

                        $insert_db = mysqli_query($koneksi, "INSERT INTO notifikasi (id_siswa, judul, pesan, status) VALUES ('$id_siswa', '$judul_sql', '$pesan_sql', 'belum_dibaca')");

                        if ($insert_db) {
                            $status_web = true;
                            $sukses_web++;
                        }

                        // BAGIAN 2: KIRIM KE WHATSAPP (FONNTE)
                        $target = trim($original_hp);
                        $target = preg_replace('/[^0-9]/', '', $target);
                        if (substr($target, 0, 2) == '08') {
                            $target = '62' . substr($target, 1);
                        }

                        if (!empty($target)) {
                            $pesan_wa = "Assalamu'alaikum Bapak/Ibu,\nKami mengingatkan bahwa SPP ananda *$nama* kelas *$kelas* bulan *$bulan* sebesar *Rp $nominal* belum terkonfirmasi. Mohon dapat diselesaikan sebelum *$tanggal_akhir*.\n\nTerima kasih.\n_Pesan ini dikirim secara otomatis oleh sistem. Mohon abaikan apabila pembayaran telah dilakukan._\nTerima kasih.";

                            $curl = curl_init();
                            curl_setopt_array($curl, array(
                                CURLOPT_URL            => 'https://api.fonnte.com/send',
                                CURLOPT_RETURNTRANSFER => true,
                                CURLOPT_ENCODING       => '',
                                CURLOPT_MAXREDIRS      => 10,
                                CURLOPT_TIMEOUT        => 0,
                                CURLOPT_FOLLOWLOCATION => true,
                                CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
                                CURLOPT_CUSTOMREQUEST  => 'POST',
                                CURLOPT_POSTFIELDS     => array(
                                    'target'  => $target,
                                    'message' => $pesan_wa,
                                ),
                                CURLOPT_HTTPHEADER => array("Authorization: $token"),
                            ));

                            $response = curl_exec($curl);
                            curl_close($curl);
                            
                            $res_data = json_decode($response, true);

                            if ($res_data && isset($res_data['status']) && $res_data['status'] == true) {
                                $status_wa = true;
                                $sukses_wa++;
                            } else {
                                $wa_error = $res_data['reason'] ?? 'Token tidak valid atau WhatsApp terputus';
                            }
                        } else {
                            $wa_error = 'Nomor telepon tidak valid';
                        }

                        // Tentukan class log item
                        $log_class = 'log-item';
                        if ($status_web && $status_wa) {
                            $log_class .= ' success';
                        } elseif ($status_web || $status_wa) {
                            $log_class .= ' partial';
                        } else {
                            $log_class .= ' failed';
                            $gagal++;
                        }

                        echo "<div class='$log_class'>";
                        echo "<div class='log-item-header'>";
                        echo "<div>";
                        echo "<div class='student-name'><i class='bi bi-person-fill'></i> $nama</div>";
                        echo "<div class='student-info'><i class='bi bi-mortarboard'></i> Kelas $kelas &nbsp;&middot;&nbsp; <i class='bi bi-cash'></i> Rp $nominal</div>";
                        echo "<div class='student-phone'><i class='bi bi-telephone'></i> $original_hp</div>";
                        echo "</div>";
                        echo "<div class='status-badges'>";
                        
                        if ($status_web) {
                            echo "<span class='badge-custom badge-web'><i class='bi bi-check-circle-fill'></i> Website</span>";
                        } else {
                            echo "<span class='badge-custom badge-error'><i class='bi bi-x-circle-fill'></i> Website Gagal</span>";
                        }
                        
                        if ($status_wa) {
                            echo "<span class='badge-custom badge-whatsapp'><i class='bi bi-check-circle-fill'></i> WhatsApp</span>";
                        } else {
                            echo "<span class='badge-custom badge-warning'><i class='bi bi-exclamation-circle-fill'></i> WhatsApp Gagal</span>";
                        }
                        
                        echo "</div>";
                        echo "</div>";
                        
                        if (!empty($wa_error)) {
                            echo "<div class='error-detail'><i class='bi bi-info-circle'></i> Detail: $wa_error</div>";
                        }
                        
                        echo "</div>";
                        
                        // Update counter real-time
                        echo "<script>
                            document.getElementById('count-web').textContent = '$sukses_web';
                            document.getElementById('count-wa').textContent = '$sukses_wa';
                        </script>";
                        
                        ob_flush();
                        flush();
                    }
                    ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon">
                        <i class="bi bi-check-circle-fill"></i>
                    </div>
                    <h3 class="empty-title">Tidak Ada Tunggakan</h3>
                    <p class="empty-text">Semua siswa sudah melunasi SPP bulan <?= $bulan ?> ini</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <footer id="footer" class="footer mt-auto text-center py-3">
        <div class="copyright small">&copy; <?php echo date('Y'); ?> <strong>MA Ma'arif Cilageni Kadungora</strong>. All Rights Reserved</div>
    </footer>

    <script src="../assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
</body>
</html>