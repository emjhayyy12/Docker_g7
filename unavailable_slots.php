<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
header('Content-Type: application/json');
$date = clean_text($_GET['date'] ?? '', 20);
$out = [];
if ($date) {
    $stmt = $conn->prepare("SELECT appointment_time FROM appointments WHERE appointment_date=? AND status IN ('Approved','Confirmed','Paid')");
    $stmt->bind_param('s', $date);
    $stmt->execute();
    $res = $stmt->get_result();
    while($r=$res->fetch_assoc()){ $out[] = substr($r['appointment_time'],0,5); }
    $stmt->close();
}
echo json_encode(['blocked'=>$out]);
