<?php
// admin_register.php  
// Handles new admin signup, then redirects to admin.php

session_start();
require_once __DIR__ . '/db_connection.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Input sanitization & validation
    $email      = filter_var($_POST['email'], FILTER_VALIDATE_EMAIL);
    $username   = trim($_POST['username']);
    $password   = $_POST['password'] ?? '';
    $confirmPwd = $_POST['confirm_password'] ?? '';

    if (!$email) {
        $errors[] = 'Enter a valid email address.';
    }
    if (strlen($username) < 3) {
        $errors[] = 'Username must be at least 3 characters.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }
    if ($password !== $confirmPwd) {
        $errors[] = 'Passwords do not match.';
    }

    // 2. Check for uniqueness
    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT id FROM admins WHERE email = ? OR username = ?");
        $stmt->bind_param('ss', $email, $username);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $errors[] = 'Email or username already in use.';
        }
        $stmt->close();
    }

    // 3. Persist new admin
    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("
            INSERT INTO admins (email, username, password_hash)
            VALUES (?, ?, ?)
        ");
        $stmt->bind_param('sss', $email, $username, $hash);
        if ($stmt->execute()) {
            // 4. Bootstrap session & redirect
            $_SESSION['admin_id']   = $stmt->insert_id;
            $_SESSION['admin_user'] = $username;
            header('Location: admin.php');
            exit;
        } else {
            $errors[] = 'Registration error—please try again later.';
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
  <title>Admin Register • JAR Garments</title>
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
      max-width: 400px;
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
    <h2>Create Admin Account</h2>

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
      <input
        type="email" name="email" id="email" required
        value="<?= isset($email) ? htmlspecialchars($email) : '' ?>"
      />

      <label for="username">Username *</label>
      <input
        type="text" name="username" id="username" required
        value="<?= isset($username) ? htmlspecialchars($username) : '' ?>"
      />

      <label for="password">Password *</label>
      <input type="password" name="password" id="password" required />

      <label for="confirm_password">Confirm Password *</label>
      <input type="password" name="confirm_password" id="confirm_password" required />

      <button type="submit" class="btn-solid">Register</button>
    </form>

    <p>Already an admin? <a href="admin_login.php">Log in here</a>.</p>
  </div>
</body>
</html>
