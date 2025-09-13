<?php
/* ---------------------------------------------------------
   JAR Garments • customer login endpoint
   --------------------------------------------------------- */
session_start();
require 'db_connection.php';

/* — Allow POST only — */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');   // back to homepage / modal trigger
    exit;
}

/* — 1. Gather & sanitise form fields — */
$email    = trim($_POST['email']  ?? '');
$password =        $_POST['password'] ?? '';

/* — 2. Search for matching customer — */
$stmt = $conn->prepare("SELECT id, password_hash, name FROM customers WHERE email = ?");
$stmt->bind_param('s', $email);
$stmt->execute();
$stmt->bind_result($cust_id, $hash, $cust_name);
$found = $stmt->fetch();
$stmt->close();

/* — 3. Validate — */
if (!$found || !password_verify($password, $hash)) {
    echo '<p style="color:red;text-align:center;margin-top:2rem">
            Incorrect email or password. <a href="index.php">Back</a>
          </p>';
    exit;
}

/* — 4. Success → set customer session — */
$_SESSION['customer_id'] = $cust_id;
$_SESSION['customer_name'] = $cust_name;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Logging in… | JAR Garments</title>
  <style>
    html,body{height:100%;margin:0;display:flex;align-items:center;justify-content:center;
              background:#f5f6fa;font-family:Arial,sans-serif}
    .wrap{display:flex;flex-direction:column;align-items:center;gap:1.2rem}
    .spinner{
      width:66px;height:66px;border:7px solid #e0e3eb;
      border-top-color:#7f5af0;border-radius:50%;
      animation:spin 1s linear infinite
    }
    @keyframes spin{to{transform:rotate(360deg)}}
    .msg{font-size:1.05rem;color:#333;text-align:center}
  </style>
</head>
<body>
  <div class="wrap">
    <div class="spinner" role="status" aria-label="Loading"></div>
    <div class="msg">Welcome back <?= htmlspecialchars($cust_name) ?>!<br>Redirecting…</div>
  </div>

  <script>
    /* 3‑sec delay then go to customer home/dashboard */
    setTimeout(()=>location.href='dashboard.php',3000);
  </script>
</body>
</html>
