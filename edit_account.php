<?php
session_start();
if (empty($_SESSION['customer_id'])) {
    header('Location: index.php');
    exit;
}
require_once 'db_connection.php'; // provides $conn

$cid = (int) $_SESSION['customer_id'];

// ───────── HANDLE FORM SUBMIT ─────────
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['name']       ?? '');
    $email   = trim($_POST['email']      ?? '');
    $contact = trim($_POST['contact_no'] ?? '');
    $gender  = in_array($_POST['gender'] ?? '', ['male','female','other']) 
                  ? $_POST['gender'] 
                  : 'other';
    $address = trim($_POST['address']    ?? '');

    if (strlen($name) < 2)        $errors[] = 'Name too short.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) 
                                  $errors[] = 'Invalid email.';

    if (empty($errors)) {
        $upd = mysqli_prepare($conn, "
            UPDATE customers
            SET name = ?, email = ?, contact_no = ?, gender = ?, address = ?
            WHERE id = ?
        ");
        mysqli_stmt_bind_param($upd, 'sssssi',
            $name, $email, $contact, $gender, $address, $cid
        );
        mysqli_stmt_execute($upd);
        mysqli_stmt_close($upd);
        header('Location: profile.php?updated=1');
        exit;
    }
}

// ───────── FETCH CURRENT DATA ─────────
$stmt = mysqli_prepare($conn, "
    SELECT name, email, contact_no, gender, address
    FROM customers
    WHERE id = ?
");
mysqli_stmt_bind_param($stmt, 'i', $cid);
mysqli_stmt_execute($stmt);
$res    = mysqli_stmt_get_result($stmt);
$user   = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

// Fallbacks for form
$name    = htmlspecialchars($user['name']       ?? '');
$email   = htmlspecialchars($user['email']      ?? '');
$contact = htmlspecialchars($user['contact_no'] ?? '');
$gender  = htmlspecialchars($user['gender']     ?? 'other');
$address = htmlspecialchars($user['address']    ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Edit Account — JAR Garments</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    :root {
      --primary: #1f1f1f;
      --secondary: #555;
      --accent: #ffa600;
      --bg: #f9f9fb;
      --white: #fff;
      --radius: 8px;
      --transition: 0.3s;
    }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: 'Poppins', sans-serif;
      background: var(--bg);
      color: var(--primary);
      display: flex;
      align-items: center;
      justify-content: center;
      min-height: 100vh;
      padding: 2rem;
    }
    .card {
      background: var(--white);
      border-radius: var(--radius);
      box-shadow: 0 4px 12px rgba(0,0,0,0.05);
      max-width: 500px;
      width: 100%;
      padding: 2rem;
    }
    h1 {
      font-size: 1.75rem;
      margin-bottom: 1rem;
      font-weight: 600;
      text-align: center;
    }
    .error-box {
      background: #ffe6e6;
      border: 1px solid #ffcccc;
      border-radius: var(--radius);
      padding: 0.75rem 1rem;
      margin-bottom: 1rem;
    }
    .error-box ul { list-style: inside disc red; }
    form label {
      display: block;
      margin-bottom: 1rem;
      font-size: 0.9rem;
      color: var(--secondary);
    }
    form input[type="text"],
    form input[type="email"],
    form textarea,
    form select {
      width: 100%;
      padding: 0.75rem 1rem;
      margin-top: 0.25rem;
      border: 1px solid #ddd;
      border-radius: var(--radius);
      font-size: 1rem;
      transition: border var(--transition);
    }
    form input:focus,
    form textarea:focus,
    form select:focus {
      outline: none;
      border-color: var(--accent);
    }
    .form-actions {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-top: 1.5rem;
    }
    .btn {
      padding: 0.75rem 1.5rem;
      border: none;
      border-radius: var(--radius);
      font-size: 1rem;
      cursor: pointer;
      transition: background var(--transition), transform var(--transition);
      text-decoration: none;
      text-align: center;
    }
    .btn-solid {
      background: var(--primary);
      color: var(--white);
    }
    .btn-solid:hover {
      background: var(--accent);
      transform: translateY(-2px);
    }
    .btn-outline {
      background: transparent;
      color: var(--primary);
      border: 1px solid var(--primary);
    }
    .btn-outline:hover {
      background: var(--primary);
      color: var(--white);
      transform: translateY(-2px);
    }
    @media (max-width: 520px) {
      .card { padding: 1.5rem; }
      .form-actions { flex-direction: column; gap: 0.75rem; }
      .btn { width: 100%; }
    }
  </style>
</head>
<body>
  <div class="card">
    <h1>Edit Your Account</h1>

    <?php if (!empty($errors)): ?>
      <div class="error-box">
        <ul>
          <?php foreach ($errors as $e): ?>
            <li><?= htmlspecialchars($e) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <form method="POST" action="edit_account.php">
      <label>
        Full Name
        <input type="text" name="name" value="<?= $name ?>" required />
      </label>

      <label>
        Email Address
        <input type="email" name="email" value="<?= $email ?>" required />
      </label>

      <label>
        Contact No.
        <input type="text" name="contact_no" value="<?= $contact ?>" />
      </label>

      <label>
        Gender
        <select name="gender">
          <option value="male"   <?= $gender==='male'   ? 'selected' : '' ?>>Male</option>
          <option value="female" <?= $gender==='female' ? 'selected' : '' ?>>Female</option>
          <option value="other"  <?= $gender==='other'  ? 'selected' : '' ?>>Other</option>
        </select>
      </label>

      <label>
        Address
        <textarea name="address" rows="4"><?= $address ?></textarea>
      </label>

      <div class="form-actions">
        <button type="submit" class="btn btn-solid">Save Changes</button>
        <a href="profile.php" class="btn btn-outline">Cancel</a>
      </div>
    </form>
  </div>
</body>
</html>
