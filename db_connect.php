<?php
require 'vendor/autoload.php'; // MongoDB via Composer

try {
    // Localhost connection (change if using MongoDB Atlas)
    $client = new MongoDB\Client("mongodb://localhost:27017");

    // Select DB and Collection
    $db = $client->finance_tracker;
    $usersCollection = $db->users;
} catch (Exception $e) {
    die("Connection failed: " . $e->getMessage());
}
?>
