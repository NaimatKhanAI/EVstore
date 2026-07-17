<?php
// Shared helper functions used across all modules.

function h(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function money($amount): string
{
    return 'Rs. ' . number_format((float) $amount, 0);
}

function redirect(string $path): void
{
    header('Location: ' . BASE_URL . $path);
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . h(csrf_token()) . '">';
}

function verify_csrf(): bool
{
    $token = $_POST['csrf_token'] ?? '';
    return !empty($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function require_csrf(): void
{
    if (!verify_csrf()) {
        http_response_code(403);
        die('Invalid or expired form submission (CSRF check failed). Please go back and try again.');
    }
}

/** Generates a zero-padded serial number like CUST-0001 by counting existing rows. */
function generate_serial(PDO $pdo, string $table, string $prefix): string
{
    $count = (int) $pdo->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
    return $prefix . '-' . str_pad((string) ($count + 1), 4, '0', STR_PAD_LEFT);
}

function flash_set(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function flash_get(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    return [
        'id'        => $_SESSION['user_id'],
        'username'  => $_SESSION['username'] ?? '',
        'full_name' => $_SESSION['full_name'] ?? '',
        'role'      => $_SESSION['role'] ?? 'staff',
    ];
}

/** Reads ?page=N from the query string and returns [page, perPage, offset]. */
function paginate_params(int $perPage = 15): array
{
    $page   = max(1, (int) ($_GET['page'] ?? 1));
    $offset = ($page - 1) * $perPage;
    return [$page, $perPage, $offset];
}

/** Sum of remaining balances across all active installment plans. */
function total_receivables(PDO $pdo): float
{
    $rows = $pdo->query(
        "SELECT i.total_amount, i.advance_amount,
                (SELECT COALESCE(SUM(amount_paid),0) FROM installment_payments WHERE installment_id = i.id AND status = 'paid') AS paid_sum
         FROM installments i WHERE i.status = 'active'"
    )->fetchAll();

    $total = 0.0;
    foreach ($rows as $row) {
        $remaining = (float) $row['total_amount'] - (float) $row['advance_amount'] - (float) $row['paid_sum'];
        $total += max(0, $remaining);
    }
    return $total;
}

/** Renders Bootstrap pagination links, preserving other query params (e.g. search). */
function pagination_links(int $page, int $totalRows, int $perPage): string
{
    $totalPages = (int) ceil($totalRows / $perPage);
    if ($totalPages <= 1) {
        return '';
    }

    $params = $_GET;
    $html = '<nav><ul class="pagination pagination-sm mb-0">';
    for ($i = 1; $i <= $totalPages; $i++) {
        $params['page'] = $i;
        $active = $i === $page ? ' active' : '';
        $html .= '<li class="page-item' . $active . '"><a class="page-link" href="?' . h(http_build_query($params)) . '">' . $i . '</a></li>';
    }
    $html .= '</ul></nav>';
    return $html;
}
