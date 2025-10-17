<?php
require 'db_connect.php';
session_start();

if (!isset($_SESSION['email'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

header('Content-Type: application/json');

$email = $_SESSION['email'];
$type = $_GET['type'] ?? '';

function formatDate($mongoDate) {
    return date('Y-m-d', $mongoDate->toDateTime()->getTimestamp());
}

$data = [
    'headers' => [],
    'rows' => []
];

switch ($type) {
    case 'salary':
        $cursor = $GLOBALS['db']->salary->find(['email' => $email]);
        $data['headers'] = ['Amount (Rs.)', 'Date'];
        foreach ($cursor as $doc) {
            $date = isset($doc['date']) ? formatDate($doc['date']) : '-';
            $data['rows'][] = [
                number_format($doc['amount'], 2),
                $date
            ];
        }
        break;

    case 'essential':
        $cursor = $GLOBALS['db']->essential_expenses->find(['email' => $email]);
        $data['headers'] = ['Category', 'Amount (Rs.)', 'Date', 'Notes'];
        foreach ($cursor as $doc) {
            $date = isset($doc['date']) ? formatDate($doc['date']) : '-';
            $notes = $doc['notes'] ?? '';
            $category = $doc['category'] ?? '';
            $data['rows'][] = [
                htmlspecialchars($category),
                number_format($doc['amount'], 2),
                $date,
                htmlspecialchars($notes)
            ];
        }
        break;

    case 'additional':
        $cursor = $GLOBALS['db']->additional_expenses->find(['email' => $email]);
        $data['headers'] = ['Category', 'Amount (Rs.)', 'Date', 'Notes'];
        foreach ($cursor as $doc) {
            $date = isset($doc['date']) ? formatDate($doc['date']) : '-';
            $notes = $doc['notes'] ?? '';
            $category = $doc['category'] ?? '';
            $data['rows'][] = [
                htmlspecialchars($category),
                number_format($doc['amount'], 2),
                $date,
                htmlspecialchars($notes)
            ];
        }
        break;

    case 'emergency':
        $cursor = $GLOBALS['db']->emergency_fund->find(['email' => $email]);
        $data['headers'] = ['Amount (Rs.)', 'Date', 'Notes'];
        foreach ($cursor as $doc) {
            $date = isset($doc['date']) ? formatDate($doc['date']) : '-';
            $notes = $doc['notes'] ?? '';
            $data['rows'][] = [
                number_format($doc['amount'], 2),
                $date,
                htmlspecialchars($notes)
            ];
        }
        break;

    case 'investment':
        $cursor = $GLOBALS['db']->investments->find(['email' => $email]);
        $data['headers'] = ['Investment Type', 'Amount (Rs.)', 'Date', 'Notes'];
        foreach ($cursor as $doc) {
            $date = isset($doc['date']) ? formatDate($doc['date']) : '-';
            $notes = $doc['notes'] ?? '';
            $typeInv = $doc['investment_type'] ?? '';
            $data['rows'][] = [
                htmlspecialchars($typeInv),
                number_format($doc['amount'], 2),
                $date,
                htmlspecialchars($notes)
            ];
        }
        break;

    default:
        http_response_code(400);
        echo json_encode(['error' => 'Invalid type']);
        exit();
}

echo json_encode($data);
