<?php
require 'db_connect.php';
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['email'])) { http_response_code(401); exit; }
$email = $_SESSION['email'];

// 1. Pie chart data (by category)
$categoryTotals = [];
foreach (['essential_expenses', 'additional_expenses'] as $collection) {
    $results = $db->$collection->aggregate([
        ['$match' => ['email' => $email]],
        ['$group' => ['_id' => '$name', 'total' => ['$sum' => '$amount']]]
    ]);

    foreach ($results as $doc) {
        $category = $doc->_id;
        $categoryTotals[$category] = ($categoryTotals[$category] ?? 0) + $doc->total;
    }
}

// 2. Monthly spending bar chart (last 6 months)
$months = [];
for ($i = 5; $i >= 0; $i--) {
    $monthLabel = date('Y-m', strtotime("-$i months"));
    $months[$monthLabel] = 0;
}

foreach (['essential_expenses', 'additional_expenses'] as $collection) {
    $results = $db->$collection->aggregate([
        ['$match' => ['email' => $email]],
        ['$project' => [
            'amount' => 1,
            'month' => ['$dateToString' => ['format' => '%Y-%m', 'date' => '$created_at']]
        ]],
        ['$group' => ['_id' => '$month', 'total' => ['$sum' => '$amount']]]
    ]);

    foreach ($results as $doc) {
        if (isset($months[$doc->_id])) {
            $months[$doc->_id] += $doc->total;
        }
    }
}

// 3. Line chart (balance over time)
$balance = [];
foreach ($months as $month => $expenses) {
    $salary = 0;
    $salaryData = $db->salary->aggregate([
        ['$match' => ['email' => $email]],
        ['$project' => [
            'amount' => 1,
            'month' => ['$dateToString' => ['format' => '%Y-%m', 'date' => '$created_at']]
        ]],
        ['$group' => ['_id' => '$month', 'total' => ['$sum' => '$amount']]]
    ]);
    foreach ($salaryData as $s) {
        if ($s->_id === $month) {
            $salary = $s->total;
            break;
        }
    }
    $balance[$month] = $salary - $expenses;
}

echo json_encode([
    'pie' => [
        'labels' => array_keys($categoryTotals),
        'data' => array_values($categoryTotals)
    ],
    'bar' => [
        'labels' => array_keys($months),
        'data' => array_values($months)
    ],
    'line' => [
        'labels' => array_keys($balance),
        'data' => array_values($balance)
    ]
]);
