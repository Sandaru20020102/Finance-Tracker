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

// Salary and budget
$salaryTotal = $db->salary->aggregate([
    ['$match' => ['email' => $email]],
    ['$group' => ['_id' => null, 'total' => ['$sum' => '$amount']]]
])->toArray();

$salary = $salaryTotal[0]['total'] ?? 0;
$additionalBudget = $salary * 0.3;

// Form handling
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['expense_name'] ?? '');
    $amount = floatval($_POST['expense_amount'] ?? 0);

    if ($name !== '' && $amount > 0) {
        $db->additional_expenses->insertOne([
            'email' => $email,
            'name' => $name,
            'amount' => $amount,
            'created_at' => new MongoDB\BSON\UTCDateTime()
        ]);
        header("Location: additional_expenses.php");
        exit();
    } else {
        $error = "Please enter valid expense name and amount.";
    }
}

$expenses = $db->additional_expenses->find(['email' => $email])->toArray();
$totalAdditionalSpent = array_sum(array_column($expenses, 'amount'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Additional Expenses - Finance Tracker</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.29/jspdf.plugin.autotable.min.js"></script>

  <style>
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
      font-family: 'Roboto', sans-serif;
      transition: background 0.3s ease, color 0.3s ease;
      padding: 1rem;
      margin: 0;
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


    .container {
      max-width: 900px;
      margin: 120px auto 40px;
      padding: 2rem;
    }

    h2 {
      text-align: center;
      margin-bottom: 1.5rem;
    }

    form {
      display: flex;
      flex-wrap: wrap;
      gap: 1rem;
      justify-content: center;
      margin-bottom: 2rem;
    }

    input[type="text"], input[type="number"] {
      background: var(--input-bg);
      border: 1px solid var(--glass-border);
      padding: 0.8rem 1rem;
      color: var(--text);
      border-radius: 12px;
      min-width: 200px;
    }

    input:focus {
      outline: none;
      border-color: var(--btn-bg);
      background: rgba(255,255,255,0.25);
    }

    button {
      background: var(--btn-bg);
      color: white;
      border: none;
      padding: 0.8rem 2rem;
      border-radius: 30px;
      font-weight: 700;
      cursor: pointer;
      transition: 0.3s ease;
    }

    button:hover {
      background: var(--btn-bg-hover);
    }

    table {
      width: 100%;
      border-collapse: collapse;
      background: var(--glass-bg);
      margin-bottom: 2rem;
    }

    thead {
      background: var(--btn-bg);
      color: white;
    }

    th, td {
      padding: 1rem;
      text-align: left;
    }

    tbody tr:hover {
      background: rgba(59,130,246,0.15);
    }

    tfoot {
      background: rgba(59,130,246,0.3);
      font-weight: bold;
    }

    .export-btn {
      display: block;
      margin: auto;
      background: var(--nav-bg);
      color: var(--btn-bg);
      border: 1px solid var(--btn-bg);
      padding: 0.8rem 2rem;
      border-radius: 30px;
      backdrop-filter: blur(6px);
      transition: all 0.3s ease;
      cursor: pointer;
    }

    .export-btn:hover {
      background: var(--btn-bg-hover);
      color: white;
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
      "settings"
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
  <h2>Additional Expenses Budget: Rs. <?= number_format($additionalBudget, 2) ?></h2>

  <?php if (!empty($error)) : ?>
    <div class="error"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <form method="POST" action="">
    <input type="text" name="expense_name" placeholder="Expense Name" required />
    <input type="number" name="expense_amount" placeholder="Amount (Rs.)" min="0.01" step="0.01" required />
    <button type="submit">Add Expense</button>
  </form>

  <table id="additional-table">
    <thead>
      <tr>
        <th>Expense Name</th>
        <th>Amount (Rs.)</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($expenses)) : ?>
        <tr><td colspan="2" style="text-align:center;">No additional expenses yet.</td></tr>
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
        <td>Total Spent</td>
        <td>Rs. <?= number_format($totalAdditionalSpent, 2) ?></td>
      </tr>
      <tr>
        <td>Remaining Budget</td>
        <td>Rs. <?= number_format(max($additionalBudget - $totalAdditionalSpent, 0), 2) ?></td>
      </tr>
    </tfoot>
  </table>

  <button class="export-btn" onclick="downloadPDF()">Export to PDF</button>
</div>

<script>
  async function downloadPDF() {
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF();
    doc.setFontSize(16);
    doc.text("Additional Expenses Report", 14, 20);

    const rows = [];
    document.querySelectorAll("#additional-table tbody tr").forEach(row => {
      const cells = row.querySelectorAll("td");
      if (cells.length === 2) {
        rows.push([cells[0].innerText, cells[1].innerText]);
      }
    });

    rows.push(["Total", "Rs. <?= number_format($totalAdditionalSpent, 2) ?>"]);

    doc.autoTable({
      head: [["Expense Name", "Amount (Rs.)"]],
      body: rows,
      startY: 30,
      theme: "grid"
    });

    doc.save("Additional_Expenses_Report.pdf");
  }

  // Apply saved theme
  const savedTheme = localStorage.getItem('theme') || 'dark';
  if (savedTheme === 'light') {
    document.body.classList.add('light');
  } else {
    document.body.classList.remove('light');
  }

  // Update icons
  const icons = document.querySelectorAll('.theme-icon');
  icons.forEach((img) => {
    const iconName = img.getAttribute('data-icon');
    if (document.body.classList.contains('light')) {
      img.src = `icons/${iconName}.png`;
    } else {
      img.src = `icons/w${iconName}.png`;
    }
  });
</script>

</body>
</html>
