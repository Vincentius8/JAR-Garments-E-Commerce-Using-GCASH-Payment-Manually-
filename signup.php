<?php
include 'db_connection.php';

$errors = [];
$success = false;

// Sticky values
$name = $email = $contact_no = $gender = $address = '';
$newsletter = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $contact_no = trim($_POST['contact_no'] ?? '');
    $gender = $_POST['gender'] ?? '';
    $address = trim($_POST['address'] ?? '');
    $agreement = $_POST['agreement'] ?? '';
    $newsletter = isset($_POST['newsletter']);

    // Validations
    if (!$name) $errors[] = "Full Name is required.";
    if (!$email) $errors[] = "Email Address is required.";
    if (!$password) $errors[] = "Password is required.";
    if (!$contact_no) $errors[] = "Contact Number is required.";
    if (!$gender) $errors[] = "Gender is required.";
    if (!$address) $errors[] = "Address is required.";
    if (!$agreement) $errors[] = "You must accept the agreement.";

    if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    }

    if ($password && (strlen($password) < 8 || strlen($password) > 20)) {
        $errors[] = "Password must be between 8 and 20 characters.";
    }

    // Insert into DB
    if (empty($errors)) {
        $name_esc = mysqli_real_escape_string($conn, $name);
        $email_esc = mysqli_real_escape_string($conn, $email);
        $contact_no_esc = mysqli_real_escape_string($conn, $contact_no);
        $gender_esc = mysqli_real_escape_string($conn, $gender);
        $address_esc = mysqli_real_escape_string($conn, $address);
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        $sql = "INSERT INTO customers (name, email, password_hash, contact_no, gender, address, created_at) 
                VALUES ('$name_esc', '$email_esc', '$passwordHash', '$contact_no_esc', '$gender_esc', '$address_esc', NOW())";

        if (mysqli_query($conn, $sql)) {
            $success = true;
            echo "<script>
                setTimeout(() => {
                    window.location.href = 'login.php';
                }, 2000);
            </script>";
        } else {
            $errors[] = "Database error: " . mysqli_error($conn);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>JAR Garments – Create an Account</title>
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: "Helvetica Neue", Arial, sans-serif;
      background: #fff;
      color: #333;
      line-height: 1.4;
       margin: 0;
      padding: 0;
    }
    .signup-header {
      display: flex; justify-content: space-between; align-items: center;
      padding: 24px 32px; border-bottom: 1px solid #e0e0e0;
    }
    .signup-header .logo a {
      text-decoration: none; font-size: 20px; font-weight: bold;
      color: #000; letter-spacing: .05em;
    }
    .signup-header .breadcrumb { font-size: 12px; color: #666; }
    .signup-container {
      max-width: 680px; margin: 40px auto 80px; padding: 32px;
      border: 1px solid #e0e0e0; background: #fff;
    }
    .signup-container h1 {
      font-size: 28px; font-weight: 700; text-transform: uppercase; margin-bottom: 24px;
    }
    .info-bar {
      display: flex; justify-content: space-between; margin-bottom: 24px;
    }
    .info-bar .description { font-size: 14px; color: #666; flex: 1; }
    .info-bar .required-note { font-size: 12px; color: #0078d4; }
    .field-group { margin-bottom: 20px; }
    .field-group label {
      display: block; font-size: 12px; font-weight: 600;
      text-transform: uppercase; margin-bottom: 8px; color: #000;
    }
    .field-group input,
    .field-group textarea {
      width: 100%; height: 48px; padding: 0 12px; font-size: 14px;
      border: 1px solid #ccc; background: #fafafa; outline: none;
    }
    .field-group textarea { height: 80px; resize: vertical; }
    .field-group input:focus,
    .field-group textarea:focus {
      border-color: #0078d4; box-shadow: 0 0 5px rgba(0, 120, 212, 0.5);
    }
    .checkbox-group, .radio-group {
      font-size: 14px; margin-bottom: 24px;
    }
    .checkbox-group label,
    .radio-group label {
      display: inline-flex; align-items: center; gap: 8px; cursor: pointer;
    }
    .checkbox-group input, .radio-group input { cursor: pointer; }
    .checkbox-group label a {
      text-decoration: underline; color: #0078d4;
    }
    .checkbox-group label a:hover { color: #004a8d; }
    .cta {
      text-align: right;
    }
    .cta button {
      width: 160px; height: 48px; background: #000; color: #fff;
      font-size: 14px; font-weight: 600; text-transform: uppercase;
      border: none; cursor: pointer;
    }
    .cta button:hover {
      background-color: #222; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
    }
    .spinner-overlay {
      position: fixed; inset: 0; background-color: rgba(255,255,255,0.9); z-index: 9999;
      display: flex; justify-content: center; align-items: center;
    }
    .spinner-content {
      text-align: center; display: flex; flex-direction: column;
      align-items: center; gap: 12px; color: #000; font-size: 18px;
    }
    .spinner {
      width: 56px; height: 56px; border: 5px solid #e0e0e0;
      border-top-color: #7e57c2; border-radius: 50%;
      animation: spin 0.8s linear infinite;
    }
    @keyframes spin { to { transform: rotate(360deg); } }
  </style>
</head>
<body>
  <header class="signup-header">
    <div class="logo"><a href="index.php">JAR GARMENTS</a></div>
    <div class="breadcrumb">JAR GARMENTS / Create an Account</div>
  </header>

  <main class="signup-container">
    <h1>Create an Account</h1>
    <div class="info-bar">
      <p class="description">Please fill out the form below to register. All fields marked with * are required.</p>
      <div class="required-note">Required*</div>
    </div>

    <?php if ($success): ?>
      <div class="spinner-overlay" id="spinner-container" style="display: inline-block;">
        <div class="spinner-content">
          <div class="spinner"></div>
          <p>Registration successful! Redirecting to login...</p>
        </div>
      </div>
    <?php else: ?>

      <?php if (!empty($errors)): ?>
        <div class="error-messages" style="color:red; margin-bottom:20px;">
          <ul>
            <?php foreach ($errors as $error): ?>
              <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form action="register.php" method="POST" novalidate>
        <div class="field-group">
          <label for="name">Full Name *</label>
          <input type="text" id="name" name="name" placeholder="John Doe" required
            value="<?= htmlspecialchars($name) ?>" />
        </div>

        <div class="field-group">
          <label for="email">Email Address *</label>
          <input type="email" id="email" name="email" placeholder="you@example.com" required
            value="<?= htmlspecialchars($email) ?>" />
        </div>

        <div class="field-group">
          <label for="password">Password *<br><small>8–20 characters</small></label>
          <input type="password" id="password" name="password" minlength="8" maxlength="20"
                 placeholder="Enter a secure password" required />
        </div>

        <div class="checkbox-group">
          <label>
            <input type="checkbox" onclick="togglePwd()" /> Show my password
          </label>
        </div>

        <div class="field-group">
          <label for="contact_no">Contact Number *</label>
          <input type="tel" id="contact_no" name="contact_no" placeholder="09xx-xxxxxxx" required
            value="<?= htmlspecialchars($contact_no) ?>" />
        </div>

        <div class="radio-group">
          <label><input type="radio" name="gender" value="male" <?= $gender === 'male' ? 'checked' : '' ?> /> Male</label>
          <label><input type="radio" name="gender" value="female" <?= $gender === 'female' ? 'checked' : '' ?> /> Female</label>
          <label><input type="radio" name="gender" value="other" <?= $gender === 'other' ? 'checked' : '' ?> /> Other</label>
        </div>

        <div class="field-group">
          <label for="address">Address *</label>
          <textarea id="address" name="address" rows="3" placeholder="Street, City, ZIP" required><?= htmlspecialchars($address) ?></textarea>
        </div>

        <div class="checkbox-group">
          <label>
            <input type="checkbox" name="agreement" required />
            I agree to the <a href="#">Terms of Use</a> &amp; <a href="#">Privacy Policy</a>
          </label>
        </div>

        <div class="cta">
          <button type="submit">Register</button>
        </div>
      </form>
    <?php endif; ?>
  </main>

  <script>
    function togglePwd() {
      const pw = document.getElementById("password");
      pw.type = pw.type === "password" ? "text" : "password";
    }

    document.querySelector('form')?.addEventListener('submit', function () {
      document.getElementById('spinner-container').style.display = 'flex';
    });
  </script>
</body>
</html>
