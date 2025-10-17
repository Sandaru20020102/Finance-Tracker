<?php
require 'db_connect.php';
session_start();

$message = '';
$photoPreview = $_SESSION['photo'] ?? '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = htmlspecialchars($_POST['email']);
    $password = htmlspecialchars($_POST['password']);

    $user = $usersCollection->findOne(['email' => $email]);

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['email'] = $user['email'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['photo'] = $user['photo'] ?? '';

        // Redirect after successful login
        header("Location: home.php");
        exit();
    } else {
        $message = "❌ Invalid email or password.";
        // Clear photo preview on failed login
        $photoPreview = '';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Login - Finance Tracker</title>
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body, html {
      height: 100%;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    body {
      background: url('back.jpg') no-repeat center center fixed;
      background-size: cover;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      position: relative;
      overflow: hidden;
    }

    .overlay {
      position: absolute;
      top: 0; left: 0; right: 0; bottom: 0;
      background: rgba(0, 0, 0, 0.6);
      z-index: 0;
    }

    header {
      z-index: 2;
      margin-bottom: 30px;
      text-align: center;
    }

    header h1 {
      font-size: 42px;
      color: #ffffff;
      background: linear-gradient(to right, #ffffffff, #ffffffff);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      text-shadow: 0 0 10px rgba(0, 0, 0, 0.5);
      font-weight: 800;
    }

    .container {
      z-index: 2;
      background: rgba(255, 255, 255, 0.08);
      backdrop-filter: blur(12px);
      padding: 40px 30px;
      border-radius: 20px;
      width: 100%;
      max-width: 400px;
      box-shadow: 0 0 30px rgba(0,0,0,0.4);
      text-align: center;
      animation: fadeIn 1s ease;
    }

    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(20px); }
      to { opacity: 1; transform: translateY(0); }
    }

    .container h2 {
      color: #ffffff;
      margin-bottom: 20px;
      font-size: 24px;
    }

    form input[type="email"],
    form input[type="password"],
    form input[type="text"] {
      width: 100%;
      padding: 14px;
      margin: 12px 0;
      border: none;
      border-radius: 10px;
      background-color: rgba(255,255,255,0.1);
      color: #fff;
      font-size: 14px;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      box-sizing: border-box;
      min-height: 45px; /* force a consistent height */
    }

    input::placeholder {
      color: #ccc;
    }

    .password-toggle {
      display: flex;
      justify-content: flex-start;
      align-items: center;
      gap: 8px;
      font-size: 13px;
      margin-top: -5px;
      margin-bottom: 12px;
      color: #ccc;
    }

    .password-toggle input[type="checkbox"] {
      transform: scale(1.1);
    }

    button {
      width: 100%;
      padding: 14px;
      background: linear-gradient(to right, #000c32ff, #002d5eff);
      border: none;
      border-radius: 10px;
      font-size: 16px;
      color: #ffffff;
      cursor: pointer;
      transition: background 0.3s;
    }

    button:hover {
      background: linear-gradient(to right, #00114aff, #003976ff);
    }

    .toggle-link {
      margin-top: 18px;
      font-size: 14px;
      color: #dddddd;
    }

    .toggle-link a {
      color: #79a6f6;
      text-decoration: none;
      font-weight: bold;
    }

    .toggle-link a:hover {
      text-decoration: underline;
    }

    .message {
      margin-top: 10px;
      color: lightcoral;
      font-size: 14px;
    }

    footer {
      z-index: 2;
      position: absolute;
      bottom: 20px;
      font-size: 13px;
      color: #bbb;
    }

    .topbar {
      display: flex;
      align-items: center;
      gap: 10px;
      margin-bottom: 20px;
      justify-content: center;
    }
    .avatar {
      width: 80px;
      height: 80px;
      border-radius: 50%;
      object-fit: cover;
      border: 3px solid #fff;
      box-shadow: 0 0 10px #000;
    }
    .preview img {
      width: 80px;
      height: 80px;
      border-radius: 50%;
      margin-top: 10px;
      box-shadow: 0 0 10px #000;
    }
  </style>
</head>
<body>
  <div class="overlay"></div>

  <header>
    <h1>Finance Tracker</h1>
  </header>

  <div class="container">
    <h2>Login</h2>

    <form method="POST" action="">
      <input type="email" name="email" placeholder="Email" required>
      <input type="password" name="password" placeholder="Password" id="password" required>
      <div class="password-toggle">
        <input type="checkbox" onclick="togglePassword()"> Show Password
      </div>
      <button type="submit">Login</button>
    </form>

    <?php if (!empty($message)): ?>
      <div class="message"><?= $message ?></div>
    <?php endif; ?>

  

    <div class="toggle-link">
      Don’t have an account? <a href="register.php">Register</a>
    </div>
  </div>


  <script>
    function togglePassword() {
      const pwd = document.getElementById("password");
      pwd.type = pwd.type === "password" ? "text" : "password";
    }
  </script>
</body>
</html>
