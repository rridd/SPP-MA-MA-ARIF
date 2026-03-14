<?php
session_start();
if(isset($_SESSION['role'])){
  header("Location: ../".$_SESSION['role']."/dashboard.php");
  exit;
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>Login | Sistem SPP MA Ma'arif</title>

  <link href="../assets/img/apple-touch-icon.png" rel="icon">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap" rel="stylesheet">
  <link href="../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">

  <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }

    html, body { width: 100%; height: 100%; }

    body {
      font-family: 'Inter', sans-serif;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      background: #0f1923;
      position: relative;
      overflow-x: hidden;
      padding: 1rem;
    }

    /* Subtle background grid */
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
      background: rgba(16, 185, 129, 0.08);
      top: -100px; left: -100px;
      animation: drift 10s ease-in-out infinite;
    }
    .blob-2 {
      width: 300px; height: 300px;
      background: rgba(59, 130, 246, 0.07);
      bottom: -80px; right: -80px;
      animation: drift 13s ease-in-out infinite reverse;
    }

    @keyframes drift {
      0%, 100% { transform: translate(0, 0); }
      50% { transform: translate(20px, 25px); }
    }

    .login-container {
      width: 100%;
      max-width: 430px;
      padding: 1rem;
      position: relative;
      z-index: 1;
      display: flex;
      flex-direction: column;
      align-items: center;
    }

    .card {
      border: 1px solid rgba(255,255,255,0.08);
      border-radius: 20px;
      box-shadow: 
        0 30px 60px rgba(0,0,0,0.5),
        0 0 0 1px rgba(255,255,255,0.04) inset;
      overflow: hidden;
      background: rgba(17, 25, 35, 0.95);
      backdrop-filter: blur(20px);
      width: 100%;
    }

    .card-body {
      padding: 2.2rem 2rem !important;
    }

    /* Top accent line */
    .card::before {
      content: '';
      display: block;
      height: 3px;
      background: linear-gradient(90deg, #10b981, #3b82f6, #10b981);
      background-size: 200% 100%;
      animation: shimmer 3s linear infinite;
    }

    @keyframes shimmer {
      0% { background-position: 200% 0; }
      100% { background-position: -200% 0; }
    }

    .logo-container {
      text-align: center;
      margin-bottom: 1.5rem;
      animation: slideDown 0.6s ease-out;
    }

    @keyframes slideDown {
      from { opacity: 0; transform: translateY(-20px); }
      to   { opacity: 1; transform: translateY(0); }
    }

    .logo-img {
      max-width: 150px;
      height: auto;
      margin-bottom: 0.75rem;
      filter: drop-shadow(0 4px 12px rgba(16, 185, 129, 0.3));
      transition: transform 0.3s ease;
    }

    .logo-img:hover { transform: scale(1.06); }

    .card-title {
      font-size: 1.35rem;
      font-weight: 800;
      margin-bottom: 0.2rem;
      color: #f1f5f9;
      letter-spacing: -0.3px;
    }

    .school-name {
      color: #64748b;
      font-size: 0.78rem;
      font-weight: 500;
      line-height: 1.4;
    }

    /* Divider */
    .divider {
      height: 1px;
      background: rgba(255,255,255,0.07);
      margin: 1.2rem 0;
    }

    .form-label {
      font-weight: 600;
      font-size: 0.72rem;
      color: #94a3b8;
      text-transform: uppercase;
      letter-spacing: 0.8px;
      margin-bottom: 0.4rem;
      display: block;
    }

    .input-group { margin-bottom: 1rem; }

    .input-group-text {
      border: 1px solid rgba(255,255,255,0.1) !important;
      background: rgba(255,255,255,0.05) !important;
      color: #10b981 !important;
      border-radius: 10px 0 0 10px !important;
      padding: 0.75rem 1rem;
      font-size: 1rem;
      border-right: none !important;
    }

    .form-control {
      padding: 0.75rem 1rem;
      border-radius: 0 10px 10px 0;
      border: 1px solid rgba(255,255,255,0.1);
      border-left: none;
      font-size: 0.9rem;
      color: #f1f5f9;
      transition: all 0.3s ease;
      background: rgba(255,255,255,0.05);
      height: 100%;
    }

    .form-control:focus {
      background: rgba(255,255,255,0.08);
      border-color: rgba(16, 185, 129, 0.5);
      box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
      color: #f1f5f9;
      outline: none;
    }

    .form-control::placeholder { color: #475569; font-size: 0.88rem; }

    /* Remove validation icons */
    .was-validated .form-control:valid,
    .form-control.is-valid,
    .was-validated .form-control:invalid,
    .form-control.is-invalid {
      background-image: none !important;
      padding-right: 1rem !important;
    }

    .btn-login {
      background: linear-gradient(135deg, #10b981 0%, #059669 100%);
      border: none;
      padding: 0.85rem 1.5rem;
      font-weight: 700;
      border-radius: 10px;
      margin-top: 0.5rem;
      transition: all 0.3s ease;
      color: white;
      font-size: 0.88rem;
      text-transform: uppercase;
      letter-spacing: 1px;
      box-shadow: 0 8px 20px rgba(16, 185, 129, 0.25);
      width: 100%;
      cursor: pointer;
      position: relative;
      overflow: hidden;
    }

    .btn-login::after {
      content: '';
      position: absolute;
      inset: 0;
      background: linear-gradient(135deg, rgba(255,255,255,0.15), transparent);
      opacity: 0;
      transition: opacity 0.3s;
    }

    .btn-login:hover {
      transform: translateY(-2px);
      box-shadow: 0 12px 28px rgba(16, 185, 129, 0.35);
      color: white;
    }

    .btn-login:hover::after { opacity: 1; }
    .btn-login:active { transform: translateY(0); }

    .forgot-password {
      display: block;
      text-align: center;
      margin-top: 1rem;
      font-size: 0.78rem;
      color: #475569;
      text-decoration: none;
      transition: color 0.3s;
      font-weight: 500;
      cursor: pointer;
    }

    .forgot-password:hover { color: #10b981; }

    .invalid-feedback {
      display: none;
      color: #f87171;
      font-size: 0.72rem;
      margin-top: 0.35rem;
      font-weight: 500;
    }

    .was-validated .form-control:invalid ~ .invalid-feedback { display: block; }

    .alert {
      background: rgba(239, 68, 68, 0.1);
      border: 1px solid rgba(239, 68, 68, 0.3);
      color: #fca5a5;
      border-radius: 10px;
      margin-bottom: 1.2rem;
      font-weight: 500;
      padding: 0.7rem 1rem;
      font-size: 0.82rem;
      animation: slideDown 0.4s ease-out;
    }

    .alert .btn-close { filter: brightness(0) invert(0.7); }

    .credits {
      text-align: center;
      margin-top: 1.2rem;
      font-size: 0.7rem;
      color: rgba(255,255,255,0.2);
      position: relative;
      z-index: 1;
    }

    /* Toggle password button */
    .btn-toggle-pass {
      border: 1px solid rgba(255,255,255,0.1);
      background: rgba(255,255,255,0.05);
      border-top-right-radius: 10px !important;
      border-bottom-right-radius: 10px !important;
      border-left: none;
      padding: 0.75rem 1rem;
      color: #475569;
      transition: all 0.3s ease;
      cursor: pointer;
    }

    .btn-toggle-pass:hover {
      background: rgba(255,255,255,0.08);
      color: #10b981;
      border-color: rgba(16, 185, 129, 0.4);
    }

    .btn-toggle-pass:focus { box-shadow: none !important; outline: none; }

    /* Modal */
    .modal-content {
      border-radius: 16px;
      border: 1px solid rgba(255,255,255,0.08);
      background: #111923;
      color: #f1f5f9;
    }

    .modal-header {
      border-bottom: 1px solid rgba(255,255,255,0.07);
      padding: 1.25rem 1.5rem;
    }

    .modal-header .btn-close { filter: brightness(0) invert(0.6); }

    .modal-body { padding: 2rem 1.5rem !important; }

    .modal-footer {
      border-top: 1px solid rgba(255,255,255,0.07);
      padding: 1rem 1.5rem !important;
    }

    /* Responsive */
    @media (max-width: 480px) {
      .card-body { padding: 1.8rem 1.4rem !important; }
      .card-title { font-size: 1.2rem; }
      .logo-img { max-width: 70px; }
    }

    @media (max-width: 375px) {
      .card-body { padding: 1.5rem 1.1rem !important; }
      .form-control, .input-group-text { font-size: 0.82rem; padding: 0.65rem 0.8rem; }
    }
  </style>
</head>

<body>

<div class="blob blob-1"></div>
<div class="blob blob-2"></div>

<main class="login-container">
  <div class="card">
    <div class="card-body">

      <div class="logo-container">
        <img src="../assets/img/logo-ma.png" alt="Logo MA" class="logo-img">
        <h5 class="card-title">Sistem SPP</h5>
        <p class="school-name">MA Ma'arif Cilageni Kadungora</p>
      </div>

      <div class="divider"></div>

      <?php if(isset($_GET['pesan']) && $_GET['pesan'] == "gagal"): ?>
        <div class="alert alert-danger alert-dismissible fade show small py-2" role="alert">
          <i class="bi bi-exclamation-circle me-2"></i> NISN atau Password salah!
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      <?php endif; ?>

      <form method="POST" action="proses_login.php" class="needs-validation" novalidate>

        <div class="mb-1">
          <label class="form-label">Username</label>
          <div class="input-group">
            <span class="input-group-text">
              <i class="bi bi-person-fill"></i>
            </span>
            <input type="text" name="username" class="form-control shadow-none"
                   placeholder="NISN / PEG ID" required autocomplete="username">
            <div class="invalid-feedback">Username wajib diisi</div>
          </div>
        </div>

        <div class="mb-1">
          <label class="form-label">Password</label>
          <div class="input-group">
            <span class="input-group-text">
              <i class="bi bi-lock-fill"></i>
            </span>
            <input type="password" name="password" id="password"
                   class="form-control shadow-none border-end-0"
                   placeholder="Kata sandi" required autocomplete="current-password">
            <button class="btn btn-toggle-pass" type="button" onclick="togglePassword()">
              <i class="bi bi-eye" id="icon-eye"></i>
            </button>
            <div class="invalid-feedback">Password wajib diisi</div>
          </div>
        </div>

        <button class="btn btn-login mt-3" type="submit">
          <i class="bi bi-box-arrow-in-right me-2"></i>Masuk ke Akun
        </button>

        <a href="#" class="forgot-password" data-bs-toggle="modal" data-bs-target="#resetModal">
          <i class="bi bi-question-circle me-1"></i>Lupa password? Klik di sini.
        </a>

      </form>
    </div>
  </div>

  <div class="credits">
    &copy; <?= date('Y') ?> MA Ma'arif Cilageni. All Rights Reserved.
  </div>
</main>

<!-- Modal Lupa Password -->
<div class="modal fade" id="resetModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content shadow-lg">
      <div class="modal-header">
        <h6 class="modal-title fw-bold text-white mb-0">
          <i class="bi bi-shield-lock me-2" style="color:#10b981;"></i>Reset Password
        </h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body text-center">
        <i class="bi bi-person-lines-fill mb-3 d-block" style="font-size:3rem; color:#10b981;"></i>
        <h6 class="fw-bold mb-2">Lupa Password?</h6>
        <p class="text-muted small mb-0">
          Hubungi <strong class="text-white">Admin Tata Usaha</strong> sekolah
          untuk mereset akun Anda ke pengaturan default.
        </p>
      </div>
      <div class="modal-footer justify-content-center">
        <button type="button" class="btn btn-sm px-4 fw-semibold"
                style="background:rgba(255,255,255,0.08); color:#94a3b8; border-radius:8px; border:1px solid rgba(255,255,255,0.1);"
                data-bs-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>

<script src="../assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script>
  function togglePassword() {
    const pass = document.getElementById("password");
    const icon = document.getElementById("icon-eye");
    if (pass.type === "password") {
      pass.type = "text";
      icon.classList.replace("bi-eye", "bi-eye-slash");
    } else {
      pass.type = "password";
      icon.classList.replace("bi-eye-slash", "bi-eye");
    }
  }

  (function () {
    'use strict'
    var forms = document.querySelectorAll('.needs-validation')
    Array.prototype.slice.call(forms).forEach(function (form) {
      form.addEventListener('submit', function (event) {
        if (!form.checkValidity()) {
          event.preventDefault()
          event.stopPropagation()
        }
        form.classList.add('was-validated')
      }, false)
    })
  })()
</script>

</body>
</html> 