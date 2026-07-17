<?php
require_once __DIR__ . '/../includes/auth_check.php';
header('Content-Type: application/json');

if (!verify_csrf()) {
    echo json_encode(['success' => false, 'message' => t('Your session expired, please try again.')]);
    exit;
}

$id = (int) ($_POST['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM bikes WHERE id = ?');
$stmt->execute([$id]);
$bike = $stmt->fetch();

if (!$bike) {
    echo json_encode(['success' => false, 'message' => t('Bike not found.')]);
    exit;
}
if ($bike['status'] !== 'in_stock') {
    echo json_encode(['success' => false, 'message' => t('A sold bike cannot be deleted.')]);
    exit;
}

try {
    $pdo->beginTransaction();
    $pdo->prepare('DELETE FROM purchase_items WHERE bike_id = ?')->execute([$id]);
    $pdo->prepare('DELETE FROM bikes WHERE id = ?')->execute([$id]);
    $pdo->commit();
    echo json_encode(['success' => true, 'message' => $bike['serial_no'] . ' ' . t('deleted.')]);
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => t('Could not delete') . ': ' . $e->getMessage()]);
}
