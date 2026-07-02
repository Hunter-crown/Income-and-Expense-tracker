<?php
/**
 * includes/functions.php
 * Reusable helper functions used across the app.
 */

function isLoggedIn(): bool
{
    return isset($_SESSION['user_id']);
}

function requireLogin(): void
{
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function clean(string $value): string
{
    return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
}

function formatCurrency($amount): string
{
    return '₱' . number_format((float)$amount, 2);
}

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function incomeCategories(): array
{
    return [
        'Salary',
        'Freelance',
        'Business',
        'Investment',
        'Refund',
        'Bonus',
        'Other',
    ];
}

function expenseCategories(): array
{
    return [
        'Food',
        'Transport',
        'Utilities',
        'Shopping',
        'Health',
        'Entertainment',
        'Education',
        'Rent',
        'Other',
    ];
}

function transactionCategories(string $type): array
{
    return $type === 'income' ? incomeCategories() : expenseCategories();
}

function allTransactionCategories(): array
{
    return array_values(array_unique(array_merge(incomeCategories(), expenseCategories())));
}

function paymentMethods(): array
{
    return [
        'Cash',
        'Bank Transfer',
        'Card',
        'Mobile Wallet',
        'Other',
    ];
}

/**
 * Handles a single uploaded invoice file.
 * Returns the stored filename on success, null if no file was uploaded,
 * or throws an Exception (with a user-friendly message) on failure.
 */
function handleInvoiceUpload(array $file): ?string
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('There was a problem uploading the receipt file.');
    }

    if ($file['size'] > MAX_INVOICE_SIZE) {
        throw new Exception('Receipt file is too large. Maximum size is 5 MB.');
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_INVOICE_TYPES, true)) {
        throw new Exception('Invalid file type. Allowed: JPG, PNG, PDF.');
    }

    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }

    $newName = uniqid('receipt_', true) . '.' . $ext;
    $destination = UPLOAD_DIR . $newName;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new Exception('Failed to save the uploaded receipt.');
    }

    return $newName;
}

function deleteInvoiceFile(?string $filename): void
{
    if ($filename) {
        $path = UPLOAD_DIR . $filename;
        if (is_file($path)) {
            unlink($path);
        }
    }
}
