<?php
// admin_login.php  
// Authenticates existing admins, then redirects to admin.php

session_start();
require_once __DIR__ . '/db_connection.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = filter_var($_POST['email'], FILTER_VALIDATE_EMAIL);
    $password = $_POST['password'] ?? '';

    if (!$email || !$password) {
        $errors[] = 'Email and password are required.';
    } else {
        $stmt = $conn->prepare("SELECT id, username, password_hash FROM admins WHERE email = ?");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $stmt->bind_result($id, $username, $hash);

        if ($stmt->fetch() && password_verify($password, $hash)) {
            $_SESSION['admin_id']   = $id;
            $_SESSION['admin_user'] = $username;
            header('Location: admin.php');
            exit;
        } else {
            $errors[] = 'Invalid email or password.';
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1.0" />
  <title>Admin Login • JAR Garments</title>
  <link rel="stylesheet" href="admin.css?v=3" />
  <style>
    /* Page & Card */
    body.auth-page {
      margin: 0;
      padding: 0;
      background: #f5f5f5;
      color: #333;
      font-family: 'Segoe UI', sans-serif;
      display: flex;
      align-items: center;
      justify-content: center;
      height: 100vh;
    }
    .auth-container {
      background: #fff;
      padding: 2rem;
      border-radius: 8px;
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
      width: 100%;
      max-width: 380px;
    }
    .auth-container h2 {
      margin-bottom: 1.5rem;
      font-size: 1.75rem;
      font-weight: 500;
      text-align: center;
      letter-spacing: 1px;
    }
    /* Errors */
    .alert.alert-danger {
      background: #ffe5e5;
      color: #b00020;
      padding: 0.75rem 1rem;
      border-radius: 4px;
      margin-bottom: 1.25rem;
    }
    .alert.alert-danger ul {
      margin: 0;
      padding-left: 1.25rem;
    }
    .alert.alert-danger li {
      margin-bottom: 0.5rem;
    }
    /* Form Fields */
    form label {
      display: block;
      margin-bottom: 0.25rem;
      font-size: 0.9rem;
      font-weight: 500;
    }
    form input {
      width: 100%;
      padding: 0.75rem 1rem;
      margin-bottom: 1rem;
      background: #f0f0f0;
      border: 1px solid #ccc;
      border-radius: 4px;
      font-size: 1rem;
      color: #333;
    }
    form input:focus {
      outline: none;
      border-color: #999;
    }
    /* 🔲 Black Button + Animation */
    .btn-solid {
      width: 100%;
      padding: 0.75rem;
      background: #000;
      color: #fff;
      border: none;
      border-radius: 4px;
      font-size: 1rem;
      font-weight: 600;
      cursor: pointer;
      transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .btn-solid:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 16px rgba(0, 0, 0, 0.2);
    }
    /* Footer Link */
    .auth-container p {
      text-align: center;
      margin-top: 1rem;
      font-size: 0.9rem;
    }
    .auth-container a {
      color: #000;
      text-decoration: underline;
      transition: color 0.2s;
    }
    .auth-container a:hover {
      color: #555;
    }
  </style>
</head>
<body class="auth-page">
  <div class="auth-container">
    <h2>Admin Login</h2>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-danger">
        <ul>
          <?php foreach ($errors as $e): ?>
            <li><?= htmlspecialchars($e) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <form method="POST" action="">
      <label for="email">Email *</label>
      <input type="email" name="email" id="email" required />

      <label for="password">Password *</label>
      <input type="password" name="password" id="password" required />

      <button type="submit" class="btn-solid">Log In</button>
    </form>

    <p>No account yet? <a href="admin_register.php">Register here</a>.</p>
  </div>
</body>
</html>
