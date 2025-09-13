<?php
/* ----------------------------------------------------------
 *  JAR Garments • Universal Logout
 *  - Clears all session data (customer or admin)
 *  - Shows a lightweight spinner for ~2 s, then returns to home
 * ---------------------------------------------------------- */
session_start();
session_unset();          // remove all session vars
session_destroy();        // destroy the session
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Signing out… | JAR Garments</title>
  <style>
    /* ---- tiny inline splash ---- */
    :root{--brand:#7f5af0}
    body{
      display:flex;flex-direction:column;align-items:center;justify-content:center;
      min-height:100vh;margin:0;background:#f5f6fa;font-family:Inter,Arial,sans-serif;
      color:#222
    }
    .spinner{
      width:54px;height:54px;border:6px solid #e0e3eb;border-top-color:var(--brand);
      border-radius:50%;animation:spin 0.9s linear infinite;margin-bottom:1rem;
    }
    @keyframes spin{to{transform:rotate(360deg)}}
    h1{font-size:1.1rem;font-weight:500;margin:0}
  </style>

  <!-- Auto‑redirect to home after 2000 ms -->
  <script>
    setTimeout(()=>{ window.location.href = 'index.php'; }, 2000);
  </script>
</head>
<body>
  <div class="spinner" role="status" aria-label="Signing out"></div>
  <h1>Signing you out…</h1>
</body>
</html>
