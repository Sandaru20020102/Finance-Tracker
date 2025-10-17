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

$sortField = $_GET['sort'] ?? 'date';
$sortOrder = strtolower($_GET['order'] ?? 'desc') === 'asc' ? 1 : -1;
$validSortFields = ['date', 'amount'];
if (!in_array($sortField, $validSortFields)) {
    $sortField = 'date';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_salary'])) {
    $amount = floatval($_POST['amount'] ?? 0);
    $date = $_POST['date'] ?? '';
    $notes = trim($_POST['notes'] ?? '');

    $validDate = strtotime($date) !== false;

    if ($amount > 0 && $validDate) {
        $db->salary->insertOne([
            'email' => $email,
            'amount' => $amount,
            'date' => new MongoDB\BSON\UTCDateTime(strtotime($date)*1000),
            'notes' => $notes,
            'created_at' => new MongoDB\BSON\UTCDateTime()
        ]);
        $success = "Salary record added successfully.";
    } else {
        $error = "Please enter a valid amount and date.";
    }
}

if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $db->salary->deleteOne([
        '_id' => new MongoDB\BSON\ObjectId($id),
        'email' => $email
    ]);
    header("Location: salary.php?sort=$sortField&order=" . ($sortOrder === 1 ? 'asc' : 'desc'));
    exit;
}

$totalSalaryResult = $db->salary->aggregate([
    ['$match' => ['email' => $email]],
    ['$group' => ['_id' => null, 'total' => ['$sum' => '$amount']]]
])->toArray();

$totalSalary = $totalSalaryResult[0]['total'] ?? 0;
$salaryCount = $db->salary->countDocuments(['email' => $email]);
$averageSalary = $salaryCount > 0 ? ($totalSalary / $salaryCount) : 0;
$latestSalary = $db->salary->findOne(
    ['email' => $email],
    ['sort' => ['date' => -1]]
);
$salaryEntries = $db->salary->find(
    ['email' => $email],
    ['sort' => [$sortField => $sortOrder]]
)->toArray();

function formatDate($mongoDate) {
    if ($mongoDate instanceof MongoDB\BSON\UTCDateTime) {
        return date('Y-m-d', $mongoDate->toDateTime()->getTimestamp());
    }
    return 'N/A';
}

function sortUrl($field, $currentField, $currentOrder) {
    $order = ($field === $currentField && $currentOrder === 1) ? 'desc' : 'asc';
    return "salary.php?sort=$field&order=$order";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title>Salary - Finance Manager</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap" rel="stylesheet" />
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
    box-sizing: border-box;
    font-family: 'Roboto', sans-serif;
    margin: 0; padding: 0;
  }

  body {
    background: var(--bg);
    color: var(--text);
    min-height: 100vh;
    overflow-x: hidden;
    transition: background 0.3s ease, color 0.3s ease;
  }

  .glass {
    background: var(--glass-bg);
    border-radius: 16px;
    backdrop-filter: blur(14px);
    -webkit-backdrop-filter: blur(14px);
    border: 1px solid var(--glass-border);
    box-shadow: 0 4px 20px rgba(0,0,0,0.2);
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
    max-width: 1000px;
    margin: 110px auto 2rem; /* margin top to avoid navbar overlap */
    background: rgba(255,255,255,0.06);
    padding: 2rem;
    border-radius: 16px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.2);
  }

  .salary-summary {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
  }

  .salary-box {
    background: rgba(255,255,255,0.08);
    padding: 1rem;
    border-radius: 12px;
    text-align: center;
  }

  form {
    display: flex;
    gap: 1rem;
    flex-wrap: wrap;
    margin-bottom: 2rem;
  }

  form input, form textarea {
    flex: 1 1 200px;
    padding: 0.5rem;
    border: none;
    border-radius: 8px;
    background: var(--input-bg);
    color: var(--text);
    font-size: 14px;
  }

  form textarea {
    min-height: 40px;
    resize: vertical;
  }

  form input:focus, form textarea:focus {
    outline: none;
    background: rgba(255,255,255,0.2);
  }

  form button {
    padding: 0.6rem 1.2rem;
    border: none;
    background-color: var(--btn-bg);
    color: white;
    border-radius: 8px;
    cursor: pointer;
    transition: background-color 0.3s ease;
  }

  form button:hover {
    background-color: var(--btn-bg-hover);
  }

  table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 1rem;
  }

  th, td {
    padding: 0.75rem;
    text-align: left;
    border-bottom: 1px solid rgba(255,255,255,0.1);
  }

  th {
    cursor: pointer;
    user-select: none;
  }

  .delete-btn {
    background-color: var(--logout-bg);
    color: white;
    padding: 0.3rem 0.8rem;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    transition: background-color 0.3s ease;
  }

  .delete-btn:hover {
    background-color: var(--logout-hover);
  }

  .msg.success {
    background-color: #22c55e33;
    color: #22c55e;
    padding: 0.75rem;
    border-radius: 8px;
    margin-bottom: 1rem;
  }

  .msg.error {
    background-color: #ef444433;
    color: #ef4444;
    padding: 0.75rem;
    border-radius: 8px;
    margin-bottom: 1rem;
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
              <img class='theme-icon' data-icon='{$icon}' src='icons/w{$icon}.png' alt='{$icon}'>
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
  <?php if (!empty($success)) : ?>
    <div class="msg success"><?=htmlspecialchars($success)?></div>
  <?php endif; ?>
  <?php if (!empty($error)) : ?>
    <div class="msg error"><?=htmlspecialchars($error)?></div>
  <?php endif; ?>

  <div class="salary-summary">
    <div class="salary-box">
      <h3>Total Salary</h3>
      <p>Rs. <?=number_format($totalSalary, 2)?></p>
    </div>
    <div class="salary-box">
      <h3>Latest Salary Entry</h3>
      <?php if ($latestSalary): ?>
        <p>Rs. <?=number_format($latestSalary['amount'], 2)?></p>
        <small><?= isset($latestSalary['date']) ? formatDate($latestSalary['date']) : 'N/A' ?></small>
      <?php else: ?>
        <p>No entries yet</p>
      <?php endif; ?>
    </div>
    <div class="salary-box">
      <h3>Entries Count</h3>
      <p><?= $salaryCount ?></p>
    </div>
    <div class="salary-box">
      <h3>Average Salary</h3>
      <p>Rs. <?=number_format($averageSalary, 2)?></p>
    </div>
  </div>

  <form method="POST" action="salary.php" autocomplete="off">
    <input type="number" name="amount" placeholder="Amount (Rs.)" min="0.01" step="0.01" required />
    <input type="date" name="date" required />
    <textarea name="notes" placeholder="Notes (optional)"></textarea>
    <button type="submit" name="add_salary">Add Salary</button>
  </form>

  <table>
    <thead>
      <tr>
        <th onclick="window.location.href='<?=sortUrl('amount', $sortField, $sortOrder)?>'" class="<?= $sortField === 'amount' ? ($sortOrder === 1 ? 'sort-asc' : 'sort-desc') : '' ?>">Amount (Rs.)</th>
        <th onclick="window.location.href='<?=sortUrl('date', $sortField, $sortOrder)?>'" class="<?= $sortField === 'date' ? ($sortOrder === 1 ? 'sort-asc' : 'sort-desc') : '' ?>">Date</th>
        <th>Notes</th>
        <th>Action</th>
      </tr>
    </thead>
    <tbody>
      <?php if (count($salaryEntries) === 0): ?>
        <tr><td colspan="4" style="text-align:center;">No salary records found.</td></tr>
      <?php else: ?>
        <?php foreach ($salaryEntries as $entry): ?>
          <tr>
            <td><?=number_format($entry['amount'], 2)?></td>
            <td><?= isset($entry['date']) ? formatDate($entry['date']) : 'N/A' ?></td>
            <td><?=htmlspecialchars($entry['notes'] ?? '')?></td>
            <td>
              <form method="GET" action="salary.php" onsubmit="return confirmDelete();" style="margin:0;">
                <input type="hidden" name="delete" value="<?= $entry['_id'] ?>" />
                <button type="submit" class="delete-btn">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<script>
  function confirmDelete() {
    return confirm('Are you sure you want to delete this salary entry?');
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
