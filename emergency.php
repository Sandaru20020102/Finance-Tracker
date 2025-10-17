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
// Get total salary for this user to calculate 10% emergency fund target
$salaryTotal = $db->salary->aggregate([
    ['$match' => ['email' => $email]],
    ['$group' => ['_id' => null, 'total' => ['$sum' => '$amount']]]
])->toArray();

$salary = $salaryTotal[0]['total'] ?? 0;
$emergencyFundTarget = $salary * 0.1;

// Handle form submission to add an emergency fund contribution
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = floatval($_POST['amount'] ?? 0);
    $date = $_POST['date'] ?? '';
    $notes = trim($_POST['notes'] ?? '');

    // Validate date format
    $validDate = strtotime($date) !== false;

    if ($amount > 0 && $validDate) {
        $db->emergency_fund->insertOne([
            'email' => $email,
            'amount' => $amount,
            'date' => new MongoDB\BSON\UTCDateTime(strtotime($date)*1000),
            'notes' => $notes,
            'created_at' => new MongoDB\BSON\UTCDateTime()
        ]);
        header("Location: emergency_fund.php");
        exit();
    } else {
        $error = "Please enter a valid amount and date.";
    }
}

// Fetch user's emergency fund contributions
$contributions = $db->emergency_fund->find(['email' => $email])->toArray();

// Calculate total saved in emergency fund
$totalSaved = 0;
foreach ($contributions as $contribution) {
    $totalSaved += $contribution['amount'];
}

// Helper function to format MongoDB date
function formatDate($mongoDate) {
    return date('Y-m-d', $mongoDate->toDateTime()->getTimestamp());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Emergency Fund - Finance Manager</title>
  <style>
    @import url('https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap');

    :root {
      --bg: #0a0f1c;
      --text: #e0e6f0;
      --input-bg: rgba(255, 255, 255, 0.1);
      --btn-bg: #3b82f6;
      --btn-bg-hover: #2563eb;
      --nav-bg: rgba(255, 255, 255, 0.05);
      --glass-bg: rgba(255, 255, 255, 0.08);
      --glass-border: rgba(255, 255, 255, 0.12);
      --error-bg: rgba(220, 38, 38, 0.85);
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
      --error-bg: rgba(220, 38, 38, 0.85);
    }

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
      padding: 1rem;
      transition: background 0.3s ease, color 0.3s ease;
    }

    .navbar {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 12px 25px;
      background-color: var(--nav-bg);
      backdrop-filter: blur(12px);
      position: fixed; /* pinned */
      top: 0;
      left: 0;
      right: 0;
      z-index: 1000;
      margin: 15px auto;
      border-radius: 16px;
      width: calc(100% - 30px);
      box-sizing: border-box;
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
      box-shadow: 0 0 8px rgba(0, 0, 0, 0.3);
    }

    .container {
      max-width: 900px;
      margin: 100px auto 3rem auto; /* account for fixed navbar height */
      background: var(--glass-bg);
      backdrop-filter: blur(14px);
      -webkit-backdrop-filter: blur(14px);
      border-radius: 16px;
      border: 1px solid var(--glass-border);
      box-shadow: 0 6px 30px rgba(0, 0, 0, 0.3);
      padding: 2rem 3rem;
      transition: background 0.3s ease, border-color 0.3s ease;
    }

    .container h2 {
      text-align: center;
      margin-bottom: 1.8rem;
      font-weight: 700;
      font-size: 1.8rem;
      color: var(--text);
    }

    .error {
      background-color: var(--error-bg);
      color: #fff;
      padding: 0.8rem 1rem;
      border-radius: 12px;
      margin-bottom: 1.5rem;
      text-align: center;
      font-weight: 600;
      box-shadow: 0 2px 8px rgba(220, 38, 38, 0.5);
    }

    form {
      display: flex;
      flex-wrap: wrap;
      gap: 1rem;
      justify-content: center;
      margin-bottom: 2rem;
    }

    form input[type="text"],
    form input[type="number"],
    form input[type="date"],
    form textarea {
      background: var(--input-bg);
      border: 1px solid rgba(255, 255, 255, 0.25);
      color: var(--text);
      padding: 0.8rem 1rem;
      border-radius: 12px;
      font-size: 1rem;
      min-width: 220px;
      transition: border-color 0.3s ease, background 0.3s ease, color 0.3s ease;
      font-family: 'Roboto', sans-serif;
      cursor: pointer;
    }

    form input[type="text"]:focus,
    form input[type="number"]:focus,
    form input[type="date"]:focus,
    form textarea:focus {
      border-color: var(--btn-bg);
      outline: none;
      background: rgba(255, 255, 255, 0.25);
      color: var(--text);
    }

    form textarea {
      resize: vertical;
      min-height: 80px;
      max-height: 150px;
      width: 100%;
      max-width: 500px;
      height: auto;
      padding-top: 0.8rem;
      padding-bottom: 0.8rem;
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
      transition: background-color 0.3s ease, color 0.3s ease, transform 0.3s ease;
      align-self: center;
      min-width: 140px;
    }

    form button:hover {
      background: var(--btn-bg-hover);
      color: #f0f9ff;
      transform: translateY(-2px);
    }

    table {
      width: 100%;
      border-collapse: collapse;
      background: var(--glass-bg);
      border-radius: 12px;
      overflow: hidden;
      box-shadow: 0 8px 20px rgba(0, 0, 0, 0.3);
      transition: background 0.3s ease;
    }

    thead tr {
      background: var(--btn-bg);
    }

    thead th {
      color: white;
      font-weight: 700;
      padding: 1rem 1.5rem;
      text-align: left;
      font-size: 1rem;
      user-select: none;
    }

    tbody tr {
      border-bottom: 1px solid rgba(255, 255, 255, 0.12);
      transition: background-color 0.2s ease;
    }

    tbody tr:hover {
      background: var(--btn-bg-hover);
    }

    tbody td {
      padding: 1rem 1.5rem;
      font-size: 1.1rem;
      color: var(--text);
      transition: color 0.3s ease;
    }

    tfoot tr {
      background: rgba(59, 130, 246, 0.3);
      font-weight: 700;
    }

    tfoot td {
      padding: 1rem 1.5rem;
      font-size: 1.15rem;
      color: #f0f9ff;
    }

    /* Responsive */
    @media (max-width: 600px) {
      form {
        flex-direction: column;
      }

      form input[type="text"],
      form input[type="number"],
      form input[type="date"],
      form textarea,
      form button {
        min-width: 100%;
      }
    }

    div.export-btn-container {
      text-align: center;
      margin-top: 2rem;
    }

    div.export-btn-container button {
      background: var(--btn-bg);
      color: white;
      border: none;
      padding: 0.8rem 2rem;
      border-radius: 30px;
      font-weight: 700;
      font-size: 1rem;
      cursor: pointer;
      backdrop-filter: blur(6px);
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
      transition: all 0.3s ease;
    }

    div.export-btn-container button:hover {
      background: var(--btn-bg-hover);
      color: #ffffff;
      transform: translateY(-2px);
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

  <div class="container">
    <h2>Emergency Fund Target: Rs. <?php echo number_format($emergencyFundTarget, 2); ?></h2>

    <?php if (!empty($error)) : ?>
      <div class="error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="POST" action="emergency_fund.php" autocomplete="off">
      <input type="number" name="amount" placeholder="Amount (Rs.)" min="0.01" step="0.01" required />
      <input type="date" name="date" required />
      <textarea name="notes" placeholder="Notes (optional)"></textarea>
      <button type="submit">Add Contribution</button>
    </form>

    <table>
      <thead>
        <tr>
          <th>Amount (Rs.)</th>
          <th>Date</th>
          <th>Notes</th>
        </tr>
      </thead>
      <tbody>
        <?php if (count($contributions) === 0): ?>
          <tr><td colspan="3" style="text-align:center;"><?php echo htmlspecialchars('No contributions added yet.'); ?></td></tr>
        <?php else: ?>
          <?php foreach ($contributions as $contrib): ?>
            <tr>
              <td><?php echo number_format($contrib['amount'], 2); ?></td>
              <td><?php echo formatDate($contrib['date']); ?></td>
              <td><?php echo htmlspecialchars($contrib['notes'] ?? ''); ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
      <tfoot>
        <tr>
          <td>Total Saved</td>
          <td colspan="2">Rs. <?php echo number_format($totalSaved, 2); ?></td>
        </tr>
        <tr>
          <td>Remaining to Target</td>
          <td colspan="2">Rs. <?php echo number_format(max($emergencyFundTarget - $totalSaved, 0), 2); ?></td>
        </tr>
      </tfoot>
    </table>

    <div class="export-btn-container">
      <button onclick="downloadEmergencyFundPDF()">Export to PDF</button>
    </div>
  </div>

  <!-- JS Libraries -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.29/jspdf.plugin.autotable.min.js"></script>

  <!-- Export PDF Script -->
  <script>
    async function downloadEmergencyFundPDF() {
      const { jsPDF } = window.jspdf;
      const doc = new jsPDF();

      doc.setFontSize(16);
      doc.text("Emergency Fund Report", 14, 20);

      const rows = [];
      document.querySelectorAll("table tbody tr").forEach(row => {
        const cells = row.querySelectorAll("td");
        if (cells.length === 3) {
          rows.push([
            cells[0].innerText.trim(),
            cells[1].innerText.trim(),
            cells[2].innerText.trim()
          ]);
        }
      });

      doc.autoTable({
        head: [["Amount (Rs.)", "Date", "Notes"]],
        body: rows,
        startY: 30,
        theme: "grid"
      });

      doc.save("Emergency_Fund_Report.pdf");
    }
  </script>

  <!-- Theme Script -->
  <script>
    const themeSelect = null; // no theme selector here, theme is from localStorage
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
