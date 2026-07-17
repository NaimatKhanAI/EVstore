<?php
require_once __DIR__ . '/../includes/auth_check.php';
header('Content-Type: application/json');

if (!verify_csrf()) {
    echo json_encode(['success' => false, 'message' => t('Your session expired, please try again.')]);
    exit;
}

$workerId = (int) ($_POST['worker_id'] ?? 0);
$date = trim($_POST['date'] ?? '');
$status = trim($_POST['status'] ?? '');

$validStatuses = ['present', 'absent', 'leave', 'half_day'];
if (!$workerId || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !in_array($status, $validStatuses, true)) {
    echo json_encode(['success' => false, 'message' => t('Invalid attendance data.')]);
    exit;
}

$stmt = $pdo->prepare('SELECT id FROM workers WHERE id = ?');
$stmt->execute([$workerId]);
if (!$stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => t('Worker not found.')]);
    exit;
}

$upsert = $pdo->prepare(
    'INSERT INTO worker_attendance (worker_id, attendance_date, status) VALUES (?, ?, ?)
     ON DUPLICATE KEY UPDATE status = VALUES(status)'
);
$upsert->execute([$workerId, $date, $status]);

echo json_encode(['success' => true, 'message' => t('Attendance saved.')]);
