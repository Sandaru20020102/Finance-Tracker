<?php
require 'vendor/autoload.php';

$client = new MongoDB\Client("mongodb://localhost:27017");
$db = $client->finance_tracker;
$suggestionsCollection = $db->suggestions;

$suggestionsCollection->insertMany([
    [
        "trigger" => "low_balance",
        "message" => "⚠️ Your balance is very low. Try reducing additional expenses immediately."
    ],
    [
        "trigger" => "medium_balance",
        "message" => "💡 You have a moderate balance. Consider putting more into your emergency fund."
    ],
    [
        "trigger" => "high_balance",
        "message" => "✅ Great job! You can safely invest more this month."
    ]
]);

echo "Suggestions inserted successfully!";
