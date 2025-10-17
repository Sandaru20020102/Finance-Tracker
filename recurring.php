<?php
require 'db_connect.php';
session_start();
if (!isset($_SESSION['email'])) header("Location: index.php");
$email = $_SESSION['email'];
$user = $db->users->findOne(['email' => $email]);
$photo = $_SESSION['photo'] ?? ($user['photo'] ?? 'upload/default.png');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add'])) {
        $db->recurring_transactions->insertOne([
            'email' => $email,
            'type' => $_POST['type'],
            'category' => $_POST['category'],
            'amount' => (float)$_POST['amount'],
            'start_date' => new MongoDB\BSON\UTCDateTime(strtotime($_POST['start_date']) * 1000),
            'repeat' => $_POST['repeat'],
            'last_generated' => new MongoDB\BSON\UTCDateTime(strtotime($_POST['start_date']) * 1000),
            'active' => true
        ]);
    }
    if (isset($_POST['toggle']) && isset($_POST['id'])) {
        $db->recurring_transactions->updateOne(
            ['_id' => new MongoDB\BSON\ObjectId($_POST['id']), 'email' => $email],
            ['$set' => ['active' => ($_POST['toggle'] === 'true')]]
        );
    }
    if (isset($_POST['delete']) && isset($_POST['id'])) {
        $db->recurring_transactions->deleteOne(['_id' => new MongoDB\BSON\ObjectId($_POST['id']), 'email' => $email]);
    }
}

$cursor = $db->recurring_transactions->find(['email' => $email]);
$patterns = iterator_to_array($cursor);
$today = new DateTime();
$today->setTime(0, 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Recurring Transactions</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <style>
    :root {
      --bg: #0a0f1c;
      --text: #e0e6f0;
      --input-bg: rgba(255, 255, 255, 0.08);
      --btn-bg: #3b82f6;
      --btn-bg-hover: #2563eb;
      --nav-bg: rgba(255, 255, 255, 0.05);
      --glass-bg: rgba(255, 255, 255, 0.08);
      --glass-border: rgba(255, 255, 255, 0.12);
      --error-bg: rgba(220, 38, 38, 0.85);
      --error-shadow: rgba(220, 38, 38, 0.5);
      --reminder-color: #facc15;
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
      --reminder-color: #b45309;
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
      padding: 1rem 0 3rem 0;
      transition: background 0.3s ease, color 0.3s ease;
    }

    .glass {
      background: var(--glass-bg);
      border-radius: 16px;
      backdrop-filter: blur(14px);
      -webkit-backdrop-filter: blur(14px);
      border: 1px solid var(--glass-border);
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
      position: relative;
      overflow: visible;
      transition: background 0.3s ease, border-color 0.3s ease;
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
      z-index: 1000;
      margin: 15px;
      border-radius: 16px;
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
      transition: background-color 0.3s ease;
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
      transition: border-color 0.3s ease;
    }

    main.container {
      max-width: 1100px;
      margin: 100px auto 2rem auto;
      padding: 0 1.5rem;
      z-index: 1;
    }

    main h2 {
      font-size: 1.8rem;
      text-align: center;
      margin-bottom: 1.5rem;
      color: var(--text);
    }

    form.glass-form {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
      gap: 1rem;
      padding: 2rem;
    }

    form input, form select, form button {
      padding: 0.75rem;
      border: none;
      border-radius: 12px;
      font-size: 1rem;
      transition: background-color 0.3s ease, color 0.3s ease;
    }

    form input, form select {
      background: var(--input-bg);
      color: var(--text);
      border: 1px solid rgba(255, 255, 255, 0.15);
    }

    form button {
      background: var(--btn-bg);
      color: var(--text);
      font-weight: 600;
      box-shadow: 0 4px 12px rgba(59, 130, 246, 0.5);
      transition: background-color 0.3s ease, color 0.3s ease, box-shadow 0.3s ease;
      cursor: pointer;
    }

    form button:hover {
      background: var(--btn-bg-hover);
      box-shadow: 0 6px 20px rgba(37, 99, 235, 0.7);
      color: #f0f9ff;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 2rem;
      color: var(--text);
    }

    table th, table td {
      padding: 0.75rem 1rem;
      border-bottom: 1px solid rgba(255,255,255,0.1);
      text-align: left;
    }

    table th {
      background: rgba(59, 130, 246, 0.9);
      color: white;
      font-weight: bold;
      user-select: none;
    }

    .action-buttons {
      display: flex;
      gap: 0.5rem;
    }

    .pause-btn, .delete-btn {
      border: none;
      padding: 6px 12px;
      border-radius: 8px;
      font-weight: 600;
      cursor: pointer;
      transition: background-color 0.3s ease;
    }

    .pause-btn {
      background: #facc15;
      color: #1f2937;
    }

    .pause-btn:hover {
      background: #fde68a;
    }

    .delete-btn {
      background: #ef4444;
      color: white;
    }

    .delete-btn:hover {
      background: #dc2626;
    }

    .reminder {
      color: var(--reminder-color);
      font-weight: bold;
    }

    @media (max-width: 600px) {
      form.glass-form {
        grid-template-columns: 1fr;
      }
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
              <img class='theme-icon' data-icon='{$icon}' src='icons/w{$icon}.png' alt='{$icon} icon'>
              <div class='nav-label'>" . ucfirst($icon) . "</div>
            </a>";
    }
    ?>
  </div>

  <div class="navbar-profile">
    <img src="<?php echo htmlspecialchars($photo); ?>" alt="Profile" />
  </div>
</div>

<main class="container">
  <section class="glass">
    <h2>Add Recurring Transaction</h2>
    <form class="glass-form" method="POST" autocomplete="off">
      <input name="type" list="types" placeholder="Type (salary/expense)" required />
      <datalist id="types"><option>salary<option>expense</datalist>
      <input name="category" placeholder="Category" required />
      <input name="amount" type="number" placeholder="Amount" min="0.01" step="0.01" required />
      <input name="start_date" type="date" required />
      <select name="repeat" required>
        <option value="monthly">Monthly</option>
        <option value="weekly">Weekly</option>
        <option value="custom">Custom (30 days)</option>
      </select>
      <button type="submit" name="add">Add Recurring</button>
    </form>
  </section>

  <section class="glass" style="margin-top: 2rem; padding: 2rem;">
    <h2>Recurring Transactions</h2>
    <table>
      <tr>
        <th>Type</th>
        <th>Category</th>
        <th>Amount</th>
        <th>Next Date</th>
        <th>Repeat</th>
        <th>Status</th>
        <th>Actions</th>
      </tr>
      <?php foreach ($patterns as $p):
        $last = $p['last_generated']->toDateTime();
        $interval = ($p['repeat'] === 'monthly' ? 'P1M' : ($p['repeat'] === 'weekly' ? 'P7D' : 'P30D'));
        $next = (clone $last)->add(new DateInterval($interval));
        $due = $next <= $today;
      ?>
      <tr>
        <td><?= ucfirst(htmlspecialchars($p['type'])) ?></td>
        <td><?= htmlspecialchars($p['category']) ?></td>
        <td>Rs. <?= number_format($p['amount'], 2) ?></td>
        <td><?= $next->format('Y-m-d') ?><?= $due ? ' <span class="reminder">Due</span>' : '' ?></td>
        <td><?= ucfirst(htmlspecialchars($p['repeat'])) ?></td>
        <td><?= $p['active'] ? 'Active' : 'Paused' ?></td>
        <td class="action-buttons">
          <form method="POST" style="margin:0;">
            <input type="hidden" name="id" value="<?= $p['_id'] ?>" />
            <button name="toggle" value="<?= $p['active'] ? 'false' : 'true' ?>" class="pause-btn">
              <?= $p['active'] ? 'Pause' : 'Resume' ?>
            </button>
          </form>
          <form method="POST" style="margin:0;">
            <input type="hidden" name="id" value="<?= $p['_id'] ?>" />
            <button name="delete" class="delete-btn" onclick="return confirm('Delete this pattern?')">Delete</button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
    </table>
  </section>
</main>

<script>
  const iconsMap = {
    home: ['icons/whome.png', 'icons/home.png'],
    salary: ['icons/wsalary.png', 'icons/salary.png'],
    essential: ['icons/wessential.png', 'icons/essential.png'],
    additional: ['icons/wadditional.png', 'icons/additional.png'],
    emergency: ['icons/wemergency.png', 'icons/emergency.png'],
    investment: ['icons/winvestment.png', 'icons/investment.png'],
    recurring: ['icons/wrecurring.png', 'icons/recurring.png'],
    chart: ['icons/wchart.png', 'icons/chart.png'],
    cal: ['icons/wcal.png', 'icons/cal.png'],
    settings: ['icons/wsettings.png', 'icons/settings.png']
  };

  function applyTheme(theme) {
    if (theme === 'light') {
      document.body.classList.add('light');
    } else {
      document.body.classList.remove('light');
    }

    document.querySelectorAll('.theme-icon').forEach(img => {
      const icon = img.dataset.icon;
      img.src = theme === 'light' ? iconsMap[icon][1] : iconsMap[icon][0];
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    const savedTheme = localStorage.getItem('theme') || 'dark';
    applyTheme(savedTheme);
  });
</script>

</body>
</html>
