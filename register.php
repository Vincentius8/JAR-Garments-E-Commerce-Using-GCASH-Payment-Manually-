<?php
session_start();
require 'db_connection.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: signup.php');
    exit;
}

// 1. Sanitize & validate
$name       = trim($_POST['name']);
$email      = trim($_POST['email']);
$password   = $_POST['password'];
$contact_no = trim($_POST['contact_no']);
$gender     = $_POST['gender'];
$address    = trim($_POST['address']);

$errors = [];

// Basic validation
if ($name === '')            $errors[] = 'Name is required.';
if (!filter_var($email, FILTER_VALIDATE_EMAIL))      $errors[] = 'Valid email is required.';
if (strlen($password) < 8)   $errors[] = 'Password must be at least 8 characters.';
if ($contact_no === '')      $errors[] = 'Contact number is required.';
if (!in_array($gender, ['male','female','other']))   $errors[] = 'Select a valid gender.';
if ($address === '')         $errors[] = 'Address is required.';

if ($errors) {
    // Show errors and stop
    foreach ($errors as $e) {
        echo "<p style='color:red;'>".htmlspecialchars($e)."</p>";
    }
    echo '<p><a href="signup.php">Go back</a></p>';
    exit;
}

// 2. Hash password
$password_hash = password_hash($password, PASSWORD_DEFAULT);

// 3. Insert into customers table
$stmt = $conn->prepare("
    INSERT INTO customers
      (name, email, password_hash, contact_no, gender, address)
    VALUES (?, ?, ?, ?, ?, ?)
");
$stmt->bind_param('ssssss',
    $name,
    $email,
    $password_hash,
    $contact_no,
    $gender,
    $address
);

if ($stmt->execute()) {
    // Registration successful: show loader then redirect
    $_SESSION['customer_id'] = $stmt->insert_id;
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
      <meta charset="UTF-8">
      <meta name="viewport" content="width=device-width,initial-scale=1">
      <title>Registration Successful</title>
      <style>
        body {
          display: flex; align-items: center; justify-content: center;
          height: 100vh; margin: 0; background: #f5f6fa; font-family:Arial,sans-serif;
        }
        .loader {
          width: 64px; height: 64px; border: 8px solid #e0e3eb;
          border-top-color: #7f5af0; border-radius: 50%;
          animation: spin 1s linear infinite;
        }
        @keyframes spin {
          to { transform: rotate(360deg); }
        }
        .message {
          margin-top: 1rem; text-align: center; color: #222;
        }
      </style>
    </head>
    <body>
      <div>
        <div class="loader"></div>
        <div class="message">Registration successful!<br>Redirecting...</div>
      </div>
      <script>
        setTimeout(() => {
          window.location.href = 'index.php';
        }, 3000);
      </script>
    </body>
    </html>
    <?php
    exit;
} else {
    echo '<p style="color:red;">Database error, please try again later.</p>';
    echo '<p><a href="signup.php">Go back</a></p>';
    exit;
}
