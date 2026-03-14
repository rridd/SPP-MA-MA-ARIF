<?php
session_start();
$_SESSION = [];
session_destroy();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Logout</title>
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

  .blob {
    position: fixed;
    border-radius: 50%;
    filter: blur(80px);
    z-index: 0;
    pointer-events: none;
  }
  .blob-1 {
    width: 400px; height: 400px;
    background: rgba(16,185,129,0.07);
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
    50%       { transform: translate(20px, 25px); }
  }

  .box {
    position: relative;
    z-index: 1;
    text-align: center;
    max-width: 400px;
    width: 100%;
    padding: 2.5rem 2rem;
    background: rgba(17, 25, 35, 0.95);
    border: 1px solid rgba(255,255,255,0.08);
    border-radius: 20px;
    box-shadow: 0 30px 60px rgba(0,0,0,0.5);
    animation: fadeUp 0.6s ease;
    overflow: hidden;
  }

  /* Top accent shimmer */
  .box::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 3px;
    background: linear-gradient(90deg, #10b981, #3b82f6, #10b981);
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
    font-size: 1.6rem;
    background: rgba(16,185,129,0.12);
    border: 1px solid rgba(16,185,129,0.25);
  }

  .box h4 {
    font-size: 1.3rem;
    font-weight: 700;
    color: #f1f5f9;
    margin-bottom: 0.4rem;
    letter-spacing: -0.2px;
  }

  .box .sub {
    font-size: 0.85rem;
    color: #64748b;
    margin-bottom: 1.8rem;
    line-height: 1.6;
  }

  /* Dot spinner */
  .spinner-wrap {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    margin-bottom: 1rem;
  }

  .dot {
    width: 9px; height: 9px;
    border-radius: 50%;
    background: #10b981;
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
    background: #10b981;
    animation: fill 2s linear forwards;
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
    window.location.href = "login.php";
  }, 2000);
</script>
</head>

<body>
  <div class="blob blob-1"></div>
  <div class="blob blob-2"></div>

  <div class="box">
    <div class="status-icon">👋</div>
    <h4>Sampai Jumpa!</h4>
    <p class="sub">Anda telah berhasil logout.<br>Terima kasih telah menggunakan sistem.</p>

    <div class="spinner-wrap">
      <div class="dot"></div>
      <div class="dot"></div>
      <div class="dot"></div>
    </div>

    <p class="redirect-text">Mengalihkan ke halaman login...</p>

    <div class="progress-track">
      <div class="progress-fill"></div>
    </div>
  </div>
</body>
</html>