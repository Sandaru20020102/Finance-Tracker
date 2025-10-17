<?php 
require 'db_connect.php';
session_start();  
if (!isset($_SESSION['email'])) {     
    header("Location: index.php");     
    exit(); 
}  

$email = $_SESSION['email'];
$user = $db->users->findOne(['email' => $email]);
$photo = $_SESSION['photo'] ?? ($user['photo'] ?? 'upload/default.png');

$message = '';
$error = '';

// Handle form submission to add salary
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['salary'])) {
    $salaryAmount = floatval($_POST['salary']);
    if ($salaryAmount > 0) {
        try {
            $db->salary->insertOne([
                'email' => $email,
                'amount' => $salaryAmount,
                'date' => new MongoDB\BSON\UTCDateTime(), // current timestamp
                'created_at' => new MongoDB\BSON\UTCDateTime()
            ]);
            $message = "Salary added successfully!";
        } catch (Exception $e) {
            $error = "Error adding salary: " . $e->getMessage();
        }
    } else {
        $error = "Please enter a valid salary amount.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Budget Calculator</title>

  <style>
    /* THEME VARIABLES */
    :root {
      --bg: #0a0f1c;
      --text: #e0e6f0;
      --input-bg: rgba(255, 255, 255, 0.1);
      --btn-bg: #3b82f6;
      --btn-bg-hover: #2563eb;
      --nav-bg: rgba(255, 255, 255, 0.05);
      --glass-bg: rgba(255, 255, 255, 0.08);
      --glass-border: rgba(255, 255, 255, 0.12);
      --error-color: #ef4444;
      --success-color: #22c55e;
    }
    body.light {
      --bg: #f2f4f8;
      --text: #111;
      --input-bg: rgba(0, 0, 0, 0.05);
      --btn-bg: #2563eb;
      --btn-bg-hover: #1e40af;
      --nav-bg: rgba(0, 0, 0, 0.03);
      --glass-bg: rgba(255, 255, 255, 0.6);
      --glass-border: rgba(0, 0, 0, 0.08);
      --error-color: #b91c1c;
      --success-color: #16a34a;
    }

    @import url('https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap');

    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Roboto', sans-serif;
    }

    body {
      background: var(--bg);
      color: var(--text);
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      transition: background 0.3s ease, color 0.3s ease;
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

    .navbar-left {
      z-index: 1;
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
      position: relative;
      text-decoration: none;
      color: var(--text);
      display: flex;
      flex-direction: column;
      align-items: center;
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
      white-space: nowrap;
      opacity: 0;
      pointer-events: none;
      transform: translateY(5px);
      transition: opacity 0.2s ease, transform 0.2s ease;
    }

    .nav-icon:hover .nav-label {
      opacity: 1;
      transform: translateY(0);
    }

    .navbar-profile img {
      width: 38px;
      height: 38px;
      object-fit: cover;
      border-radius: 50%;
      border: 2px solid var(--text);
      box-shadow: 0 0 8px rgba(0,0,0,0.3);
      transition: border-color 0.3s ease;
    }

    .main-content {
      flex: 1;
      display: flex;
      justify-content: center;
      align-items: center;
      padding: 2rem;
      flex-direction: column;
      gap: 1.5rem;
      margin-top: 90px; /* to prevent overlap from fixed navbar */
    }

    .calculator-container {
      background: var(--glass-bg);
      backdrop-filter: blur(14px);
      -webkit-backdrop-filter: blur(14px);
      border-radius: 16px;
      padding: 2rem;
      max-width: 480px;
      width: 100%;
      box-shadow: 0 8px 32px rgba(0,0,0,0.25);
      border: 1px solid var(--glass-border);
      transition: background 0.3s ease, border-color 0.3s ease;
    }

    .calculator-container h2 {
      text-align: center;
      margin-bottom: 1.5rem;
      font-size: 1.8rem;
    }

    input[type="number"] {
      width: 100%;
      padding: 0.8rem;
      border-radius: 12px;
      border: none;
      margin-bottom: 1.5rem;
      font-size: 1.1rem;
      color: var(--text);
      background: var(--input-bg);
      transition: background-color 0.3s ease, color 0.3s ease;
    }

    input[type="number"]::placeholder {
      color: var(--text);
      opacity: 0.7;
    }

    button.submit-salary {
      display: block;
      width: 100%;
      padding: 0.8rem;
      background: var(--btn-bg);
      border: none;
      border-radius: 12px;
      color: white;
      font-weight: 700;
      font-size: 1.1rem;
      cursor: pointer;
      transition: background-color 0.3s ease;
      margin-top: 0.5rem;
    }
    button.submit-salary:hover {
      background: var(--btn-bg-hover);
    }

    .message {
      text-align: center;
      color: var(--success-color);
      font-weight: 700;
      margin-bottom: 1rem;
      transition: color 0.3s ease;
    }
    .error {
      text-align: center;
      color: var(--error-color);
      font-weight: 700;
      margin-bottom: 1rem;
      transition: color 0.3s ease;
    }

    .result p {
      font-size: 1rem;
      margin: 0.5rem 0;
      color: var(--text);
      transition: color 0.3s ease;
    }

  </style>
</head>
<body>
  
  <div class="navbar glass">
    <div class="navbar-left">
      <div class="navbar-title">Finance Tracker</div>
    </div>

    <div class="navbar-center" id="navbarCenter">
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

  <!-- Main Calculator Section -->
  <div class="main-content">
    <div class="calculator-container">
      <h2>Monthly Budget Calculator</h2>
      <?php if ($message): ?>
        <div class="message"><?php echo htmlspecialchars($message); ?></div>
      <?php endif; ?>
      <?php if ($error): ?>
        <div class="error"><?php echo htmlspecialchars($error); ?></div>
      <?php endif; ?>

      <form method="POST" onsubmit="return validateAndSubmit(event)">
        <input type="number" id="salaryInput" name="salary" placeholder="Enter your monthly salary (Rs.)" oninput="calculateBudget()" min="0" step="0.01" required>
        <button type="submit" class="submit-salary">Add Salary</button>
      </form>

      <div class="result" id="budgetResult">
        <p>Essential Expenses (50%): Rs. 0.00</p>
        <p>Additional Expenses (30%): Rs. 0.00</p>
        <p>Emergency Fund (10%): Rs. 0.00</p>
        <p>Investments (10%): Rs. 0.00</p>
      </div>
    </div>
  </div>

  <script>
    function calculateBudget() {
      const salary = parseFloat(document.getElementById('salaryInput').value);
      const result = document.getElementById('budgetResult');

      if (isNaN(salary) || salary < 0) {
        result.innerHTML = `
          <p>Essential Expenses (50%): Rs. 0.00</p>
          <p>Additional Expenses (30%): Rs. 0.00</p>
          <p>Emergency Fund (10%): Rs. 0.00</p>
          <p>Investments (10%): Rs. 0.00</p>
        `;
        return;
      }

      result.innerHTML = `
        <p>Essential Expenses (50%): Rs. ${(salary * 0.5).toFixed(2)}</p>
        <p>Additional Expenses (30%): Rs. ${(salary * 0.3).toFixed(2)}</p>
        <p>Emergency Fund (10%): Rs. ${(salary * 0.1).toFixed(2)}</p>
        <p>Investments (10%): Rs. ${(salary * 0.1).toFixed(2)}</p>
      `;
    }

    function validateAndSubmit(event) {
      const salaryInput = document.getElementById('salaryInput');
      if (salaryInput.value === '' || parseFloat(salaryInput.value) <= 0) {
        alert('Please enter a valid positive salary amount.');
        event.preventDefault();
        return false;
      }
      return true;
    }

    // THEME HANDLING CODE (same as settings.php)
    const themeSelect = null; // no theme dropdown here, but still use localStorage theme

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

    // Load saved theme from localStorage
    const savedTheme = localStorage.getItem('theme') || 'dark';
    if (savedTheme === 'light') {
      body.classList.add('light');
    } else {
      body.classList.remove('light');
    }
    updateIcons();
  </script>
</body>
</html>
