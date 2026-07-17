<?php
require_once __DIR__ . '/../includes/auth_check.php';
header('Content-Type: application/json');

if (!verify_csrf()) {
    echo json_encode(['success' => false, 'message' => t('Your session expired, please try again.')]);
    exit;
}

$paymentId = (int) ($_POST['payment_id'] ?? 0);
$amountPaid = $_POST['amount_paid'] ?? '';

if (!is_numeric($amountPaid) || $amountPaid <= 0) {
    echo json_encode(['success' => false, 'message' => t('Enter a valid amount')]);
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM installment_payments WHERE id = ?');
$stmt->execute([$paymentId]);
$payment = $stmt->fetch();

if (!$payment) {
    echo json_encode(['success' => false, 'message' => t('Installment payment record not found.')]);
    exit;
}
if ($payment['status'] === 'paid') {
    echo json_encode(['success' => false, 'message' => t('This installment is already paid.')]);
    exit;
}

try {
    $pdo->beginTransaction();

    $u = $pdo->prepare('UPDATE installment_payments SET amount_paid = ?, paid_date = CURDATE(), status = "paid" WHERE id = ?');
    $u->execute([$amountPaid, $paymentId]);

    $remainingStmt = $pdo->prepare("SELECT COUNT(*) FROM installment_payments WHERE installment_id = ? AND status != 'paid'");
    $remainingStmt->execute([$payment['installment_id']]);
    $stillPending = (int) $remainingStmt->fetchColumn();

    if ($stillPending === 0) {
        $pdo->prepare('UPDATE installments SET status = "completed" WHERE id = ?')->execute([$payment['installment_id']]);
    }

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => t('Month') . ' ' . $payment['month_number'] . ' ' . t('marked as paid.')]);
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => t('Could not save') . ': ' . $e->getMessage()]);
}
