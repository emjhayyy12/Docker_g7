<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_login();
header('Content-Type: application/json');

$date = clean_text($_GET['date'] ?? '', 20);
$exclude_id = (int)($_GET['exclude_id'] ?? 0);
$slots = appointment_time_slots();
$response = [];

if (!$date || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    echo json_encode(['ok' => false, 'message' => 'Invalid date.', 'slots' => []]);
    exit;
}

foreach ($slots as $value => $label) {
    $available = appointment_slot_is_available($conn, $date, $value, $exclude_id);
    $response[] = [
        'value' => $value,
        'label' => $label,
        'available' => $available,
        'display' => $available ? ($label . ' - Available') : ($label . ' - Unavailable')
    ];
}

echo json_encode(['ok' => true, 'date' => $date, 'slots' => $response]);
