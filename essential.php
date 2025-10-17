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

// Get total salary for this user to calculate 50% essential budget
$salaryTotal = $db->salary->aggregate([
    ['$match' => ['email' => $email]],
    ['$group' => ['_id' => null, 'total' => ['$sum' => '$amount']]]
])->toArray();

$salary = $salaryTotal[0]['total'] ?? 0;
$essentialBudget = $salary * 0.5;

// Handle form submission to add an essential expense
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['expense_name'] ?? '');
    $amount = floatval($_POST['expense_amount'] ?? 0);

    if ($name !== '' && $amount > 0) {
        $db->essential_expenses->insertOne([
            'email' => $email,
            'name' => $name,
            'amount' => $amount,
            'created_at' => new MongoDB\BSON\UTCDateTime()
        ]);
        header("Location: essential_expenses.php");
        exit();
    } else {
        $error = "Please enter valid expense name and amount.";
    }
}

// Fetch user's essential expenses from DB
$expenses = $db->essential_expenses->find(['email' => $email])->toArray();

// Calculate total spent on essential expenses
$totalEssentialSpent = array_sum(array_column($expenses, 'amount'));
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Essential Expenses - Finance Manager</title>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.29/jspdf.plugin.autotable.min.js"></script>
  <style>
    @import url('https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap');
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Roboto', sans-serif;
    }

    :root {
      --bg: #0a0f1c;
      --text: #e0e6f0;
      --input-bg: rgba(255, 255, 255, 0.1);
      --btn-bg: #3b82f6;
      --btn-bg-hover: #2563eb;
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
      --nav-bg: rgba(0, 0, 0, 0.03);
      --glass-bg: rgba(255, 255, 255, 0.6);
      --glass-border: rgba(0, 0, 0, 0.08);
    }

    body {
      background: var(--bg);
      color: var(--text);
      min-height: 100vh;
      padding: 1rem;
      transition: background 0.3s ease, color 0.3s ease;
    }

    .glass {
      background: var(--glass-bg);
      border-radius: 16px;
      backdrop-filter: blur(14px);
      -webkit-backdrop-filter: blur(14px);
      border: 1px solid var(--glass-border);
      box-shadow: 0 6px 30px rgba(0, 0, 0, 0.3);
    }

    .navbar {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 12px 25px;
      background-color: var(--nav-bg);
      backdrop-filter: blur(12px);
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      margin: 15px;
      border-radius: 16px;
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
    }

    main.container {
      max-width: 900px;
      margin: 110px auto 2rem; /* margin-top to avoid overlap with fixed navbar */
      background: rgba(255, 255, 255, 0.08);
      backdrop-filter: blur(14px);
      border-radius: 16px;
      border: 1px solid rgba(255, 255, 255, 0.12);
      padding: 2rem 3rem;
    }

    h2 {
      text-align: center;
      margin-bottom: 1.8rem;
    }

    .error {
      background-color: rgba(220, 38, 38, 0.85);
      color: #fff;
      padding: 0.8rem 1rem;
      border-radius: 12px;
      margin-bottom: 1.5rem;
      text-align: center;
      font-weight: 600;
    }

    form {
      display: flex;
      flex-wrap: wrap;
      gap: 1rem;
      justify-content: center;
      margin-bottom: 2rem;
    }

    form input[type="text"],
    form input[type="number"] {
      background: var(--input-bg);
      border: 1px solid rgba(255, 255, 255, 0.25);
      color: var(--text);
      padding: 0.8rem 1rem;
      border-radius: 12px;
      font-size: 1rem;
      min-width: 220px;
      transition: background 0.3s ease, color 0.3s ease;
    }

    form input[type="text"]:focus,
    form input[type="number"]:focus {
      outline: none;
      background: rgba(255, 255, 255, 0.2);
    }

    form button {
      background: var(--btn-bg);
      color: white;
      border: none;
      padding: 0.85rem 2.2rem;
      border-radius: 30px;
      font-weight: 700;
      font-size: 1rem;
      cursor: pointer;
      min-width: 140px;
      transition: background-color 0.3s ease;
    }

    form button:hover {
      background-color: var(--btn-bg-hover);
    }

    table {
      width: 100%;
      border-collapse: collapse;
      background: rgba(255, 255, 255, 0.12);
      border-radius: 12px;
      overflow: hidden;
    }

    thead tr {
      background: var(--btn-bg);
      color: white;
    }

    thead th,
    tfoot td {
      padding: 1rem 1.5rem;
      text-align: left;
    }

    tbody tr:hover {
      background: rgba(59, 130, 246, 0.15);
    }

    tbody td {
      padding: 1rem 1.5rem;
    }

    tfoot {
      background: rgba(59, 130, 246, 0.3);
      color: white;
      font-weight: 700;
    }

    .pdf-btn {
      margin-top: 2rem;
      display: block;
      background: rgba(255, 255, 255, 0.05);
      color: var(--btn-bg);
      border: 1px solid rgba(59, 130, 246, 0.4);
      padding: 0.8rem 2rem;
      font-size: 1rem;
      font-weight: 600;
      border-radius: 30px;
      backdrop-filter: blur(6px);
      cursor: pointer;
      transition: all 0.3s ease;
      margin-left: auto;
      margin-right: auto;
    }

    .pdf-btn:hover {
      background: var(--btn-bg-hover);
      color: #ffffff;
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
      $href = $icon === 'essential' ? 'essential_expenses.php' : "{$icon}.php";
      echo "<a class='nav-icon' href='{$href}'>
              <img class='theme-icon' data-icon='{$icon}' src='icons/w{$icon}.png' alt='{$icon}'>
              <div class='nav-label'>" . ucfirst($icon) . "</div>
            </a>";
    }
    ?>
  </div>

  <div class="navbar-profile">
    <img src="<?php echo htmlspecialchars($photo); ?>" alt="Profile">
  </div>
</div>

<main class="container">
  <h2>Essential Expenses Budget: Rs. <?= number_format($essentialBudget, 2); ?></h2>

  <?php if (!empty($error)) : ?>
    <div class="error"><?= htmlspecialchars($error); ?></div>
  <?php endif; ?>

  <form method="POST" action="">
    <input type="text" name="expense_name" placeholder="Expense Name (e.g. Water Bill)" required />
    <input type="number" name="expense_amount" placeholder="Amount (Rs.)" min="0.01" step="0.01" required />
    <button type="submit">Add Expense</button>
  </form>

  <table id="expense-table">
    <thead>
      <tr>
        <th>Expense Name</th>
        <th>Amount (Rs.)</th>
      </tr>
    </thead>
    <tbody>
      <?php if (count($expenses) === 0): ?>
        <tr><td colspan="2" style="text-align:center;">No expenses added yet.</td></tr>
      <?php else: ?>
        <?php foreach ($expenses as $expense): ?>
          <tr>
            <td><?= htmlspecialchars($expense['name']) ?></td>
            <td><?= number_format($expense['amount'], 2) ?></td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
    <tfoot>
      <tr>
        <td><strong>Total Spent</strong></td>
        <td><strong>Rs. <?= number_format($totalEssentialSpent, 2) ?></strong></td>
      </tr>
      <tr>
        <td><strong>Remaining Budget</strong></td>
        <td><strong>Rs. <?= number_format(max($essentialBudget - $totalEssentialSpent, 0), 2) ?></strong></td>
      </tr>
    </tfoot>
  </table>

  <button class="pdf-btn" onclick="downloadPDF()">Export to PDF</button>
</main>

<script>
  async function downloadPDF() {
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF();
    doc.setFontSize(16);
    doc.text("Essential Expenses Report", 14, 20);

    const rows = [];
    document.querySelectorAll("#expense-table tbody tr").forEach(row => {
      const cells = row.querySelectorAll("td");
      if (cells.length === 2) {
        rows.push([cells[0].innerText, cells[1].innerText]);
      }
    });

    // Add total row
    rows.push(["Total", "Rs. <?= number_format($totalEssentialSpent, 2) ?>"]);

    doc.autoTable({
      head: [["Expense Name", "Amount (Rs.)"]],
      body: rows,
      startY: 30,
      theme: "grid"
    });

    doc.save("Essential_Expenses_Report.pdf");
  }

  document.addEventListener('DOMContentLoaded', () => {
    const body = document.body;
    const icons = document.querySelectorAll('.nav-icon img');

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

    const savedTheme = localStorage.getItem('theme') || 'dark';
    if (savedTheme === 'light') {
      body.classList.add('light');
    } else {
      body.classList.remove('light');
    }
    updateIcons();
  });
</script>

</body>
</html>
