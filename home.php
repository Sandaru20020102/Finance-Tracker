<?php
require 'db_connect.php';
session_start();

if (!isset($_SESSION['email'])) {
    header("Location: index.php");
    exit();
}

$email = $_SESSION['email'];
$username = $_SESSION['username'];
$photo = $_SESSION['photo'] ?? '';

// Aggregate totals from collections
$salaryTotal = $db->salary->aggregate([
    ['$match' => ['email' => $email]],
    ['$group' => ['_id' => null, 'total' => ['$sum' => '$amount']]]
])->toArray();

$essentialExpensesTotal = $db->essential_expenses->aggregate([
    ['$match' => ['email' => $email]],
    ['$group' => ['_id' => null, 'total' => ['$sum' => '$amount']]]
])->toArray();

$additionalExpensesTotal = $db->additional_expenses->aggregate([
    ['$match' => ['email' => $email]],
    ['$group' => ['_id' => null, 'total' => ['$sum' => '$amount']]]
])->toArray();

$emergencyFundTotal = $db->emergency_fund->aggregate([
    ['$match' => ['email' => $email]],
    ['$group' => ['_id' => null, 'total' => ['$sum' => '$amount']]]
])->toArray();

$investmentsTotal = $db->investments->aggregate([
    ['$match' => ['email' => $email]],
    ['$group' => ['_id' => null, 'total' => ['$sum' => '$amount']]]
])->toArray();

$salary = $salaryTotal[0]['total'] ?? 0;
$essentialExpenses = $essentialExpensesTotal[0]['total'] ?? 0;
$additionalExpenses = $additionalExpensesTotal[0]['total'] ?? 0;
$emergencyFund = $emergencyFundTotal[0]['total'] ?? 0;
$investments = $investmentsTotal[0]['total'] ?? 0;

$totalExpenses = $essentialExpenses + $additionalExpenses + $emergencyFund + $investments;
$balance = $salary - $totalExpenses;

$suggestions = [];
if ($salary <= 0) {
    $suggestions[] = "⚠️ Please add your salary to start tracking your budget.";
} else {
    $essentialPct = $essentialExpenses / $salary;
    $additionalPct = $additionalExpenses / $salary;
    $emergencyPct = $emergencyFund / $salary;
    $investmentPct = $investments / $salary;
    $balancePct = $balance / $salary;

    if ($essentialPct > 0.50) {
        $suggestions[] = "🏠 Essential expenses are high (".round($essentialPct*100)."%). Try to reduce essential costs under 50%.";
    }
    if ($additionalPct > 0.20) {
        $suggestions[] = "🛍️ Additional expenses exceed 20%. Consider cutting back on non-essential spending.";
    }
    if ($emergencyPct < 0.09) {
        $suggestions[] = "🚨 Emergency fund is low (less than 10%). Build it up to cover unexpected needs.";
    }
    if ($investmentPct > 0.10) {
        $suggestions[] = "📈 Investments are quite high (".round($investmentPct*100)."%). Ensure liquidity before investing more.";
    }
    if ($balancePct < 0.10) {
        $suggestions[] = "💡 Your remaining balance is low (under 10%). Try optimizing your expenses.";
    }
    if (empty($suggestions)) {
        $suggestions[] = "🎉 Great job! Your budget proportions look healthy.";
    }
}

$allTipsHtml = implode("<br>", array_map('htmlspecialchars', $suggestions));
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Dashboard - Finance Manager</title>
  <style>
    /* 🌙 Light Mode Variables */
    body.light {
      background: #f2f4f8;
      color: #111;
    }

    body.light .navbar,
    body.light .glass {
      background-color: rgba(0, 0, 0, 0.07) !important;
      color: #111;
    }

    body.light .nav-icon,
    body.light .navbar-title {
      color: #111;
    }

    body.light .card p {
      color: #1d4ed8;
    }

    body.light .balance {
      background-color: rgba(29, 78, 216, 0.08);
      border: 1px solid rgba(29, 78, 216, 0.3);
      color: #1e3a8a;
    }

    body.light .navbar-profile img,
    .body.light .avatar {
      border: 2px solid #111;
    }

    body.light .actions a {
      background: rgba(29, 78, 216, 0.1);
      border: 1px solid rgba(29, 78, 216, 0.25);
      color: #1d4ed8;
    }

    body.light .actions a:hover {
      background: rgba(29, 78, 216, 0.25);
      color: #fff;
    }

    body.light button {
      background: #1d4ed8;
      color: #fff;
      box-shadow: 0 4px 12px rgba(29, 78, 216, 0.4);
    }

    body.light button:hover {
      background: #1e40af;
      box-shadow: 0 6px 20px rgba(30, 64, 175, 0.6);
    }

    body.light button:active {
      background: #1e3a8a;
    }

    @import url('https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap');

    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Roboto', sans-serif;
    }

    body {
      background: #0a0f1c;
      color: #e0e6f0;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      position: relative;
    }

    .glass {
      background: rgba(255, 255, 255, 0.08);
      border-radius: 16px;
      backdrop-filter: blur(14px);
      -webkit-backdrop-filter: blur(14px);
      border: 1px solid rgba(255, 255, 255, 0.12);
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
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
      color: #fff;
    }

    .navbar-right {
      display: flex;
      gap: 30px;
      margin-left: auto;
    }

    .nav-icon {
      position: relative;
      text-decoration: none;
      color: #e0e6f0;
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
      background: rgba(255, 255, 255, 0.1);
      color: #fff;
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
      border: 2px solid #fff;
      box-shadow: 0 0 8px rgba(255, 255, 255, 0.3);
    }

    main.container {
      max-width: 1100px;
      margin: 2rem auto;
      padding: 0 1.5rem;
      margin-top: 100px;
      opacity: 0;
      transform: translateY(20px);
      transition: opacity 0.8s ease, transform 0.8s ease;
    }

    main.container.loaded {
      opacity: 1;
      transform: translateY(0);
    }

    .topbar {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      margin-bottom: 20px;
      flex-wrap: wrap;
    }

    .avatar {
      width: 50px;
      height: 50px;
      border-radius: 50%;
      object-fit: cover;
      border: 2px solid #fff;
      box-shadow: 0 0 5px #000;
    }

    .card-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
      gap: 1.5rem;
      margin-bottom: 3rem;
    }

    .card {
      padding: 1.5rem;
      border-radius: 16px;
      opacity: 0;
      transform: translateY(15px);
      transition: opacity 0.5s ease, transform 0.5s ease;
    }

    .card.show {
      opacity: 1;
      transform: translateY(0);
    }

    .card h2 {
      font-size: 1.2rem;
      margin-bottom: 0.6rem;
    }

    .card p {
      font-size: 1.6rem;
      font-weight: bold;
    }

    .balance {
      background-color: rgba(59, 130, 246, 0.2);
      border: 1px solid rgba(59, 130, 246, 0.4);
      color: #f0f9ff;
    }

    .actions {
      display: flex;
      justify-content: center;
      flex-wrap: wrap;
      gap: 1rem;
      margin-bottom: 3rem;
    }

    .actions a {
      padding: 0.7rem 1.5rem;
      border-radius: 30px;
      background: rgba(59, 130, 246, 0.2);
      color: #3b82f6;
      text-decoration: none;
      font-weight: 600;
      transition: 0.3s;
      border: 1px solid rgba(59, 130, 246, 0.4);
    }

    .actions a:hover {
      background: rgba(59, 130, 246, 0.35);
      color: #fff;
    }

    footer {
      margin-top: auto;
      text-align: center;
      padding: 1.5rem 0;
    }

    footer a.logout-bottom {
      padding: 0.6rem 1.5rem;
      border-radius: 30px;
      background: rgba(255, 255, 255, 0.1);
      color: #fff;
      text-decoration: none;
      border: 1px solid rgba(255, 255, 255, 0.2);
      transition: 0.3s;
    }

    footer a.logout-bottom:hover {
      background: rgba(255, 255, 255, 0.2);
    }

    button {
      background: #3b82f6;
      color: #f0f9ff;
      border: none;
      padding: 0.85rem 2.2rem;
      border-radius: 30px;
      font-weight: 700;
      font-size: 1rem;
      cursor: pointer;
      transition: background-color 0.3s ease, color 0.3s ease;
      box-shadow: 0 4px 12px rgba(59, 130, 246, 0.5);
      user-select: none;
    }

    button:hover {
      background: #2563eb;
      color: #fff;
      box-shadow: 0 6px 20px rgba(37, 99, 235, 0.7);
    }

    button:active {
      background: #1d4ed8;
      box-shadow: 0 2px 8px rgba(29, 78, 216, 0.9);
      transform: scale(0.98);
    }

    button:focus {
      outline: none;
      box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.6);
    }

    /* Tips Popup */
    #suggestion-overlay {
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background: rgba(0, 0, 0, 0.5);
      backdrop-filter: blur(8px);
      display: none;
      justify-content: center;
      align-items: center;
      z-index: 15000;
    }

    #suggestion-overlay.light {
      background: rgba(255, 255, 255, 0.85);
      color: #111;
    }

    #suggestion-popup {
      background: rgba(255, 255, 255, 0.08);
      border-radius: 16px;
      padding: 2rem 2.5rem;
      max-width: 380px;
      width: 90%;
      box-shadow: 0 4px 30px rgba(0, 0, 0, 0.25);
      color: #e0e6f0;
      position: relative;
      font-size: 1.05rem;
      line-height: 1.5;
    }

    #suggestion-popup.light {
      background: #fff;
      color: #111;
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
    }

    #suggestion-popup h3 {
      font-size: 1.4rem;
      margin-bottom: 1rem;
      font-weight: 700;
    }

    #suggestion-popup p {
      white-space: pre-wrap;
    }

    #suggestion-popup .close-btn {
      position: absolute;
      top: 12px;
      right: 16px;
      background: none;
      border: none;
      font-size: 1.6rem;
      color: inherit;
      cursor: pointer;
      font-weight: bold;
      line-height: 1;
    }
  </style>
</head>

<body>

  <div class="navbar glass">
    <div class="navbar-left">
      <div class="navbar-title">Finance Tracker</div>
    </div>

    <div class="navbar-right">
      <?php
    $icons = ["home","salary","essential","additional","emergency","investment","recurring","chart","cal","settings"];
    foreach ($icons as $icon) {
        echo "<a class='nav-icon' href='{$icon}.php'>
                <img class='theme-icon' data-icon='{$icon}' src='icons/w{$icon}.png'>
                <div class='nav-label'>" . ucfirst($icon) . "</div>
              </a>";
    }
    ?>
    </div>
  </div>

  <main class="container">
    <div class="topbar">
      <div style="display:flex; align-items:center; gap:10px;">
        <?php if (!empty($photo)): ?>
        <img src="<?= htmlspecialchars($photo) ?>" class="avatar" alt="Profile">
        <?php endif; ?>
        <h2>Welcome,
          <?= htmlspecialchars($username) ?>!
        </h2>
      </div>
      <button id="open-suggestions-btn">Tips</button>
    </div>

    <section class="card-grid">
      <div class="card glass">
        <h2>Total Salary</h2>
        <p>Rs.
          <?= number_format($salary, 2) ?>
        </p>
      </div>
      <div class="card glass">
        <h2>Essential Expenses</h2>
        <p>Rs.
          <?= number_format($essentialExpenses, 2) ?>
        </p>
      </div>
      <div class="card glass">
        <h2>Additional Expenses</h2>
        <p>Rs.
          <?= number_format($additionalExpenses, 2) ?>
        </p>
      </div>
      <div class="card glass">
        <h2>Emergency Fund</h2>
        <p>Rs.
          <?= number_format($emergencyFund, 2) ?>
        </p>
      </div>
      <div class="card glass">
        <h2>Investments</h2>
        <p>Rs.
          <?= number_format($investments, 2) ?>
        </p>
      </div>
      <div class="card glass balance">
        <h2>Balance</h2>
        <p>Rs.
          <?= number_format($balance, 2) ?>
        </p>
      </div>
    </section>

    <section class="actions">
      <a href="salary.php">Manage Salary</a>
      <a href="essential_expenses.php">Essential Expenses</a>
      <a href="additional_expenses.php">Additional Expenses</a>
      <a href="emergency_fund.php">Emergency Fund</a>
      <a href="investments.php">Investments</a>
    </section>

    <div style="text-align:center; margin-top: 2rem;">
      <button onclick="exportFullSummaryPDF()">Download Full Summary (PDF)</button>
    </div>
  </main>

  <footer></footer>

  <div id="suggestion-overlay" role="dialog" aria-modal="true" aria-labelledby="suggestion-title" tabindex="-1">
    <div id="suggestion-popup" class="glass" role="document">
      <button class="close-btn" aria-label="Close suggestions">&times;</button>
      <h3 id="suggestion-title">Tips</h3>
      <p>
        <?= $allTipsHtml ?>
      </p>
    </div>
  </div>

  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.29/jspdf.plugin.autotable.min.js"></script>
  <script>
    function exportFullSummaryPDF() {
      const { jsPDF } = window.jspdf;
      const doc = new jsPDF();
      doc.setFontSize(18);
      doc.text("Finance Summary Report", 14, 20);
      let currentY = 30;
      const endpoints = [
        { title: "Salary", url: "summary_data.php?type=salary" },
        { title: "Essential Expenses", url: "summary_data.php?type=essential" },
        { title: "Additional Expenses", url: "summary_data.php?type=additional" },
        { title: "Emergency Fund", url: "summary_data.php?type=emergency" },
        { title: "Investments", url: "summary_data.php?type=investment" }
      ];
      (async () => {
        for (const section of endpoints) {
          try {
            const response = await fetch(section.url);
            if (!response.ok) continue;
            const data = await response.json();
            doc.setFontSize(14);
            doc.text(section.title, 14, currentY);
            currentY += 6;
            doc.autoTable({
              startY: currentY,
              head: [data.headers],
              body: data.rows,
              theme: "grid",
              margin: { left: 14, right: 14 }
            });
            currentY = doc.lastAutoTable.finalY + 10;
            if (currentY > 270) { doc.addPage(); currentY = 20; }
          } catch (err) { console.error(`Error loading ${section.title} data:`, err); }
        }
        doc.save("Finance_Full_Summary.pdf");
      })();
    }

    const body = document.body;
    const savedTheme = localStorage.getItem('theme') || 'dark';
    const icons = document.querySelectorAll('.theme-icon');
    const suggestionOverlay = document.getElementById('suggestion-overlay');
    const suggestionPopup = document.getElementById('suggestion-popup');

    function updateIcons() {
      icons.forEach(img => {
        const icon = img.dataset.icon;
        img.src = savedTheme === 'light' ? `icons/${icon}.png` : `icons/w${icon}.png`;
      });
    }

    if (savedTheme === 'light') { body.classList.add('light'); suggestionOverlay.classList.add('light'); suggestionPopup.classList.add('light'); }
    else { body.classList.remove('light'); suggestionOverlay.classList.remove('light'); suggestionPopup.classList.remove('light'); }
    updateIcons();

    document.getElementById('open-suggestions-btn').addEventListener('click', () => { suggestionOverlay.style.display = 'flex'; suggestionOverlay.focus(); });
    suggestionOverlay.querySelector('.close-btn').addEventListener('click', () => { suggestionOverlay.style.display = 'none'; });
    document.addEventListener('keydown', e => { if (e.key === "Escape" && suggestionOverlay.style.display === 'flex') { suggestionOverlay.style.display = 'none'; } });
    suggestionOverlay.addEventListener('keydown', e => {
      if (e.key === 'Tab') {
        const focusable = suggestionOverlay.querySelectorAll('button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])');
        const first = focusable[0]; const last = focusable[focusable.length - 1];
        if (e.shiftKey) { if (document.activeElement === first) { e.preventDefault(); last.focus(); } }
        else { if (document.activeElement === last) { e.preventDefault(); first.focus(); } }
      }
    });

    // Animate main container & cards
    window.addEventListener('load', () => {
      const container = document.querySelector('main.container');
      container.classList.add('loaded');
      const cards = document.querySelectorAll('.card');
      cards.forEach((card, i) => setTimeout(() => { card.classList.add('show'); }, i * 150));
    });
  </script>

</body>

</html>