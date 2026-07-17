<?php
require_once __DIR__ . '/../includes/auth_check.php';
header('Content-Type: application/json');

if (!verify_csrf()) {
    echo json_encode(['success' => false, 'message' => t('Your session expired, please try again.')]);
    exit;
}

$id = (int) ($_POST['id'] ?? 0);
$stmt = $pdo->prepare('DELETE FROM expenses WHERE id = ?');
$stmt->execute([$id]);

echo json_encode(['success' => $stmt->rowCount() > 0, 'message' => t('Expense deleted.')]);
