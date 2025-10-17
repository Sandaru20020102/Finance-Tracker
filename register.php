<?php
require 'db_connect.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = htmlspecialchars($_POST['username']);
    $email = htmlspecialchars($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    // Profile Image Upload
    $photoPath = '';
    if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === 0) {
        $targetDir = 'uploads/';
        $filename = time() . '_' . basename($_FILES['profile_photo']['name']);
        $targetFile = $targetDir . $filename;
        move_uploaded_file($_FILES['profile_photo']['tmp_name'], $targetFile);
        $photoPath = $targetFile;
    }

    $existing = $usersCollection->findOne(['email' => $email]);
    if ($existing) {
        $message = "❌ Email already registered.";
    } else {
        $usersCollection->insertOne([
            'username' => $username,
            'email' => $email,
            'password' => $password,
            'photo' => $photoPath
        ]);
        header("Location: index.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Register - Finance Tracker</title>
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    html, body {
      height: 100%;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background: url('back.jpg') no-repeat center center fixed;
      background-size: cover;
      display: flex;
      align-items: center;
      justify-content: center;
      position: relative;
    }

    .overlay {
      position: fixed;
      top: 0; left: 0; right: 0; bottom: 0;
      background: rgba(0, 0, 0, 0.6);
      z-index: 0;
    }

    .wrapper {
      z-index: 2;
      width: 100%;
      max-width: 420px;
      margin: 40px 20px;
    }

    header h1 {
      text-align: center;
      font-size: 40px;
      color: #ffffff;
      background: linear-gradient(to right, #ffffff, #ffffff);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      text-shadow: 0 0 10px rgba(0, 0, 0, 0.4);
      font-weight: 800;
      margin-bottom: 20px;
    }

    .container {
      background: rgba(255, 255, 255, 0.08);
      backdrop-filter: blur(12px);
      padding: 35px 25px;
      border-radius: 20px;
      box-shadow: 0 0 30px rgba(0,0,0,0.4);
    }

    .container h2 {
      color: #fff;
      text-align: center;
      margin-bottom: 18px;
      font-size: 22px;
    }

    input[type="text"],
    input[type="email"],
    input[type="password"] {
      width: 100%;
      padding: 13px;
      margin: 10px 0;
      border: none;
      border-radius: 10px;
      background: rgba(255,255,255,0.1);
      color: #fff;
      font-size: 14px;
    }

    input::placeholder {
      color: #ccc;
    }

    .custom-file-upload {
      display: block;
      position: relative;
      width: 100%;
      padding: 12px;
      margin-top: 10px;
      background: rgba(255, 255, 255, 0.1);
      color: #ccc;
      border-radius: 10px;
      text-align: center;
      cursor: pointer;
      transition: background 0.3s;
    }

    .custom-file-upload:hover {
      background: rgba(255, 255, 255, 0.15);
    }

    .custom-file-upload input[type="file"] {
      display: none;
    }

    .file-name {
      text-align: center;
      color: #aaa;
      margin-top: 5px;
      font-size: 13px;
    }

    .preview img {
      width: 80px;
      height: 80px;
      border-radius: 50%;
      margin: 12px auto;
      display: block;
      box-shadow: 0 0 10px #000;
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
      margin-top: 10px;
    }

    button:hover {
      background: linear-gradient(to right, #00114aff, #003976ff);
    }

    .toggle-link {
      margin-top: 16px;
      font-size: 14px;
      text-align: center;
      color: #ddd;
    }

    .toggle-link a {
      color: #79a6f6;
      text-decoration: none;
      font-weight: bold;
    }

    .message {
      color: lightgreen;
      font-size: 14px;
      text-align: center;
      margin-bottom: 12px;
    }

    @media (max-width: 500px) {
      header h1 {
        font-size: 30px;
      }
    }
  </style>
</head>
<body>
  <div class="overlay"></div>
  <div class="wrapper">
    <header>
      <h1>Finance Tracker</h1>
    </header>

    <div class="container">
      <h2>Create Your Account</h2>
      <?php if (!empty($message)): ?>
        <div class="message"><?php echo $message; ?></div>
      <?php endif; ?>

      <form method="POST" enctype="multipart/form-data">
        <input type="text" name="username" placeholder="Username" required>
        <input type="email" name="email" placeholder="Email" required>
        <input type="password" name="password" placeholder="Password" required>

        <label class="custom-file-upload">
          <input type="file" name="profile_photo" id="profile_photo" accept="image/*" onchange="previewFile()">
          Choose Profile Photo
        </label>
        <div class="file-name" id="file-name">No file selected</div>
        <div class="preview"><img id="preview-img" src="#" alt="Preview" style="display:none;" /></div>

        <button type="submit">Register</button>
      </form>

      <div class="toggle-link">
        Already have an account? <a href="index.php">Login</a>
      </div>
    </div>
  </div>

  <script>
    function previewFile() {
      const fileInput = document.getElementById('profile_photo');
      const fileName = document.getElementById('file-name');
      const preview = document.getElementById('preview-img');

      const file = fileInput.files[0];
      if (file) {
        fileName.textContent = file.name;
        const reader = new FileReader();
        reader.onload = function(e) {
          preview.src = e.target.result;
          preview.style.display = "block";
        };
        reader.readAsDataURL(file);
      } else {
        fileName.textContent = "No file selected";
        preview.style.display = "none";
      }
    }
  </script>
</body>
</html>
