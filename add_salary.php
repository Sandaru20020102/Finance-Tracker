<?php
require 'db_connect.php';
session_start();

if (!isset($_SESSION['email'])) {
    header("Location: index.php");
    exit();
}

$message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $amount = floatval($_POST['amount']);
    $month = htmlspecialchars($_POST['month']);

    $insert = $db->salary->insertOne([
        'email' => $_SESSION['email'],
        'amount' => $amount,
        'month' => $month,
        'created_at' => new MongoDB\BSON\UTCDateTime()
    ]);

    if ($insert->getInsertedCount() > 0) {
        $message = "✅ Salary added for $month";
    } else {
        $message = "❌ Failed to add salary";
    }
}
?>

<!DOCTYPE html>
<html>
<head><title>Add Salary</title><link rel="stylesheet" href="style.css"></head>
<body>
<div class="container">
  <h2>Add Monthly Salary</h2>
  <?php echo $message; ?>
  <form method="POST">
    <input type="number" name="amount" placeholder="Salary Amount" required>
    <input type="text" name="month" placeholder="Month (e.g., July 2025)" required>
    <button type="submit">Add Salary</button>
  </form>
  <a href="home.php">← Back to Home</a>
</div>
</body>
</html>
