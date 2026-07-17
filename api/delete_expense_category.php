<?php
require_once __DIR__ . '/../includes/auth_check.php';
header('Content-Type: application/json');

if (!verify_csrf()) {
    echo json_encode(['success' => false, 'message' => t('Your session expired, please try again.')]);
    exit;
}

$id = (int) ($_POST['id'] ?? 0);

$usageStmt = $pdo->prepare('SELECT COUNT(*) FROM expenses WHERE category_id = ?');
$usageStmt->execute([$id]);
if ($usageStmt->fetchColumn() > 0) {
    echo json_encode(['success' => false, 'message' => t('This category is used in expenses and cannot be deleted.')]);
    exit;
}

$stmt = $pdo->prepare('DELETE FROM expense_categories WHERE id = ?');
$stmt->execute([$id]);

echo json_encode(['success' => $stmt->rowCount() > 0, 'message' => t('Category deleted.')]);
