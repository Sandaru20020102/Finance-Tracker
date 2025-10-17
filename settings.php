<?php
require 'db_connect.php';
session_start();

if (!isset($_SESSION['email'])) {
    header("Location: index.php");
    exit();
}

$email = $_SESSION['email'];
$user = $usersCollection->findOne(['email' => $email]);
$username = $user['username'] ?? 'User';

$photo = $_SESSION['photo'] ?? ($user['photo'] ?? 'upload/default.png');
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_settings'])) {
        if (!empty($_POST['new_username'])) {
            $usersCollection->updateOne(['email' => $email], ['$set' => ['username' => $_POST['new_username']]]);
            $_SESSION['username'] = $_POST['new_username'];
            $username = $_POST['new_username'];
            $message .= 'Username updated. ';
        }

        if (!empty($_POST['new_password'])) {
            $hashedPassword = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
            $usersCollection->updateOne(['email' => $email], ['$set' => ['password' => $hashedPassword]]);
            $message .= 'Password updated. ';
        }

        if (isset($_FILES['new_photo']) && $_FILES['new_photo']['error'] === 0) {
            $targetDir = "upload/";
            if (!is_dir($targetDir)) mkdir($targetDir, 0755, true);

            $extension = pathinfo($_FILES["new_photo"]["name"], PATHINFO_EXTENSION);
            $filename = time() . '_' . uniqid() . '.' . $extension;
            $targetFile = $targetDir . $filename;

            if (move_uploaded_file($_FILES["new_photo"]["tmp_name"], $targetFile)) {
                $usersCollection->updateOne(['email' => $email], ['$set' => ['photo' => $targetFile]]);
                $_SESSION['photo'] = $targetFile;
                $photo = $targetFile;
                $message .= 'Profile picture updated.';
            } else {
                $message .= 'Failed to upload profile picture.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Settings</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link
    href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap"
    rel="stylesheet"
  />

  <style>
    :root {
      --bg: #0a0f1c;
      --text: #e0e6f0;
      --input-bg: rgba(255, 255, 255, 0.1);
      --btn-bg: #3b82f6;
      --btn-bg-hover: #2563eb;
      --logout-bg: #ef4444;
      --logout-hover: #dc2626;
      --nav-bg: rgba(255, 255, 255, 0.05);
      --glass-bg: rgba(255, 255, 255, 0.08);
      --glass-border: rgba(255, 255, 255, 0.12);
    }

    body.light {
      --bg: #f2f4f8;
      --text: #111;
      --input-bg: rgba(0, 0, 0, 0.05);
      --btn-bg: #2563eb;
      --btn-bg-hover: #1e40af;
      --logout-bg: #ef4444;
      --logout-hover: #b91c1c;
      --nav-bg: rgba(0, 0, 0, 0.03);
      --glass-bg: rgba(255, 255, 255, 0.6);
      --glass-border: rgba(0, 0, 0, 0.08);
    }

    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: "Roboto", sans-serif;
    }

    body {
      background: var(--bg);
      color: var(--text);
      min-height: 100vh;
      overflow-x: hidden;
      display: flex;
      flex-direction: column;
      transition: background 0.3s ease, color 0.3s ease;
    }

    .glass {
      background: var(--glass-bg);
      border-radius: 16px;
      backdrop-filter: blur(14px);
      border: 1px solid var(--glass-border);
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
    }

    .navbar {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 12px 25px;
      background-color: var(--nav-bg);
      backdrop-filter: blur(12px);
      margin: 15px auto;
      border-radius: 16px;
      width: calc(100% - 30px);
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      z-index: 1000;
    }

    .navbar-title {
      font-size: 20px;
      font-weight: bold;
      color: var(--text);
    }

    .navbar-center {
      position: absolute;
      left: 50%;
      transform: translateX(-50%);
      display: flex;
      gap: 30px;
      z-index: 0;
    }

    .nav-icon {
      text-decoration: none;
      color: var(--text);
      display: flex;
      flex-direction: column;
      align-items: center;
      position: relative;
    }

    .nav-icon img {
      width: 24px;
      height: 24px;
      transition: transform 0.2s ease;
    }

    .nav-icon:hover img {
      transform: scale(1.2);
    }

    .nav-label {
      position: absolute;
      top: 35px;
      background: var(--input-bg);
      color: var(--text);
      padding: 4px 8px;
      border-radius: 6px;
      font-size: 12px;
      opacity: 0;
      pointer-events: none;
      transform: translateY(5px);
      transition: opacity 0.2s ease, transform 0.2s ease;
    }

    .nav-icon:hover .nav-label {
      opacity: 1;
      transform: translateY(0);
    }

    .navbar-profile {
      display: flex;
      align-items: center;
      gap: 20px;
    }

    .navbar-profile img {
      width: 38px;
      height: 38px;
      object-fit: cover;
      border-radius: 50%;
      border: 2px solid var(--text);
      box-shadow: 0 0 8px rgba(0, 0, 0, 0.2);
    }

    /* FORM CONTROLS */

    form label {
      font-weight: 500;
      margin-top: 15px;
      margin-bottom: 8px;
      display: block;
      font-size: 14px;
    }

    form input[type="text"],
    form input[type="password"],
    form select {
      width: 100%;
      padding: 10px;
      border-radius: 10px;
      border: none;
      margin-bottom: 15px;
      background: var(--input-bg);
      color: var(--text);
      font-size: 15px;
      transition: background-color 0.3s ease, color 0.3s ease;
      -webkit-appearance: none;
      -moz-appearance: none;
      appearance: none;
      cursor: pointer;
    }

    form input[type="text"]:focus,
    form input[type="password"]:focus,
    form select:focus {
      outline: none;
      background: rgba(255, 255, 255, 0.2);
    }

    /* Remove default select arrow and add custom arrow */
    form select {
      background-image:
        linear-gradient(45deg, transparent 50%, var(--text) 50%),
        linear-gradient(135deg, var(--text) 50%, transparent 50%),
        linear-gradient(to right, var(--input-bg), var(--input-bg));
      background-position:
        calc(100% - 20px) calc(1em + 2px),
        calc(100% - 15px) calc(1em + 2px),
        100% 0;
      background-size: 5px 5px, 5px 5px, 2.5em 2.5em;
      background-repeat: no-repeat;
      padding-right: 40px;
    }

    .container {
      max-width: 500px;
      margin: 120px auto 40px;
      padding: 30px;
      border-radius: 20px;
    }

    .glass-container {
      padding: 30px;
    }

    .profile-pic-container {
      position: relative;
      display: flex;
      justify-content: center;
      margin-bottom: 25px;
    }

    .profile-pic {
      width: 120px;
      height: 120px;
      object-fit: cover;
      border-radius: 50%;
      border: 3px solid var(--text);
      cursor: pointer;
      transition: transform 0.3s ease;
      box-shadow: 0 0 10px rgba(0, 0, 0, 0.2);
    }

    .profile-pic:hover {
      transform: scale(1.05);
    }

    .camera-icon {
      position: absolute;
      bottom: 8px;
      right: calc(50% - 10px);
      width: 24px;
      height: 24px;
    }

    #photoInput {
      display: none;
    }

    .btn {
      width: 100%;
      padding: 12px;
      background-color: var(--btn-bg);
      border: none;
      color: white;
      font-size: 16px;
      border-radius: 10px;
      cursor: pointer;
      transition: background 0.3s ease;
      margin-bottom: 15px;
    }

    .btn:hover {
      background-color: var(--btn-bg-hover);
    }

    .btn-logout {
      background-color: var(--logout-bg);
      text-decoration: none;
      text-align: center;
      display: block;
    }

    .btn-logout:hover {
      background-color: var(--logout-hover);
    }

    .message {
      margin-top: 15px;
      text-align: center;
      color: lightgreen;
      font-weight: bold;
    }

    .email-display {
      text-align: center;
      font-size: 14px;
      color: var(--text);
      margin-bottom: 20px;
    }
  </style>
</head>
<body>
  <div class="navbar glass">
    <div class="navbar-left">
      <div class="navbar-title">Finance Tracker</div>
    </div>

    <div class="navbar-center">
      <?php
      $icons = [
        "home",
        "salary",
        "essential",
        "additional",
        "emergency",
        "investment",
        "recurring",
        "chart",
        "cal",
        "settings",
      ];
      foreach ($icons as $icon) {
        echo "<a class='nav-icon' href='{$icon}.php'>
                <img class='theme-icon' data-icon='{$icon}' src='icons/w{$icon}.png'>
                <div class='nav-label'>" . ucfirst($icon) . "</div>
              </a>";
      }
      ?>
    </div>

    <div class="navbar-profile">
      <img src="<?php echo htmlspecialchars($photo); ?>" alt="Profile" />
    </div>
  </div>

  <div class="container glass">
    <div class="glass-container">
      <form method="POST" enctype="multipart/form-data">
        <div class="profile-pic-container">
          <label for="photoInput">
            <img
              src="<?php echo htmlspecialchars($photo); ?>"
              id="previewPic"
              class="profile-pic"
              alt="Profile Picture"
            />
            <img src="icons/camera.png" class="camera-icon" alt="Camera Icon" />
          </label>
          <input
            type="file"
            name="new_photo"
            id="photoInput"
            accept="image/*"
            onchange="loadPreview(this)"
          />
        </div>

        <div class="email-display">
          Logged in as <strong><?php echo htmlspecialchars($email); ?></strong>
        </div>

        <label>Change Username</label>
        <input
          type="text"
          name="new_username"
          value="<?php echo htmlspecialchars($username); ?>"
        />

        <label>Change Password</label>
        <input type="password" name="new_password" placeholder="New Password" />

        <!-- Theme Dropdown -->
        <label for="themeSelect">Theme</label>
        <select id="themeSelect" name="themeSelect">
          <option value="dark">Dark</option>
          <option value="light">Light</option>
        </select>

        <button type="submit" name="update_settings" class="btn">
          Update Settings
        </button>
      </form>

      <a href="logout.php" class="btn btn-logout">Logout</a>

      <?php if ($message): ?>
      <div class="message"><?php echo $message; ?></div>
      <?php endif; ?>
    </div>
  </div>

  <script>
    function loadPreview(input) {
      const file = input.files[0];
      if (file) {
        const reader = new FileReader();
        reader.onload = function (e) {
          document.getElementById("previewPic").src = e.target.result;
        };
        reader.readAsDataURL(file);
      }
    }

    // THEME DROPDOWN
    const themeSelect = document.getElementById('themeSelect');
    const body = document.body;
    const icons = document.querySelectorAll('.theme-icon');

    function updateIcons() {
      icons.forEach((img) => {
        const iconName = img.getAttribute('data-icon');
        if (body.classList.contains('light')) {
          img.src = `icons/${iconName}.png`;
        } else {
          img.src = `icons/w${iconName}.png`;
        }
      });
    }

    // Load saved theme
    const savedTheme = localStorage.getItem('theme') || 'dark';
    themeSelect.value = savedTheme;
    if (savedTheme === 'light') {
      body.classList.add('light');
    } else {
      body.classList.remove('light');
    }
    updateIcons();

    themeSelect.addEventListener('change', () => {
      if (themeSelect.value === 'light') {
        body.classList.add('light');
      } else {
        body.classList.remove('light');
      }
      localStorage.setItem('theme', themeSelect.value);
      updateIcons();
    });
  </script>
</body>
</html>
