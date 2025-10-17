<?php
require 'db_connect.php';
session_start();

if (!isset($_SESSION['email'])) {
    header("Location: index.php");
    exit();
}

$message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $category = htmlspecialchars($_POST['category']);
    $amount = floatval($_POST['amount']);
    $note = htmlspecialchars($_POST['note']);

    $insert = $db->expenses->insertOne([
        'email' => $_SESSION['email'],
        'category' => $category,
        'amount' => $amount,
        'note' => $note,
        'created_at' => new MongoDB\BSON\UTCDateTime()
    ]);

    if ($insert->getInsertedCount() > 0) {
        $message = "✅ Expense recorded";
    } else {
        $message = "❌ Failed to record expense";
    }
}

?>

<!DOCTYPE html>
<html>
<head><title>Add Expense</title><link rel="stylesheet" href="style.css"></head>
<body>
<div class="container">
  <h2>Add Expense</h2>
  <?php echo $message; ?>
  <form method="POST">
    <input type="text" name="category" placeholder="Category (e.g., Food)" required>
    <input type="number" name="amount" placeholder="Amount" required>
    <input type="text" name="note" placeholder="Optional Note">
    <button type="submit">Add Expense</button>
  </form>
  <a href="home.php">← Back to Home</a>
</div>
</body>
</html>
