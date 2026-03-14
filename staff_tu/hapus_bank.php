<?php
/* ============================================================
   hapus_bank.php — Endpoint AJAX untuk menghapus rekening bank
   Dipanggil via fetch() dari tambah_rekening.php
   Method  : POST
   Payload : { id: <int> }
   Response: JSON { success, message, id }
   ============================================================ */

session_start();

/* 1. PROTEKSI SESSION */
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff_tu') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Akses ditolak.']);
    exit;
}

/* 2. HANYA TERIMA POST */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method tidak diizinkan.']);
    exit;
}

/* 3. KONEKSI DB */
include "../config/koneksi.php";

/* 4. VALIDASI INPUT */
$id = isset($_POST['id']) ? intval($_POST['id']) : 0;

if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID tidak valid.']);
    exit;
}

/* 5. CEK DATA ADA */
$cek = mysqli_query($koneksi, "SELECT id, nama_bank FROM rekening_sekolah WHERE id = $id LIMIT 1");

if (!$cek || mysqli_num_rows($cek) === 0) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Data rekening tidak ditemukan.']);
    exit;
}

$data = mysqli_fetch_assoc($cek);

/* 6. EKSEKUSI HAPUS */
$hapus = mysqli_query($koneksi, "DELETE FROM rekening_sekolah WHERE id = $id");

if ($hapus && mysqli_affected_rows($koneksi) > 0) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'message' => 'Rekening ' . $data['nama_bank'] . ' berhasil dihapus.',
        'id'      => $id
    ]);
} else {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Gagal menghapus data dari database.'
    ]);
}

exit;
?>