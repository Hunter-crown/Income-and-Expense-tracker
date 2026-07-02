<?php
require_once 'config.php';
require_once 'includes/functions.php';
requireLogin();

$id = (int)($_GET['id'] ?? 0);
$userId = $_SESSION['user_id'];

$stmt = $pdo->prepare('SELECT invoice_path FROM expenses WHERE id = ? AND user_id = ?');
$stmt->execute([$id, $userId]);
$expense = $stmt->fetch();

if ($expense) {
    deleteInvoiceFile($expense['invoice_path']);

    $del = $pdo->prepare('DELETE FROM expenses WHERE id = ? AND user_id = ?');
    $del->execute([$id, $userId]);

    setFlash('success', 'Transaction deleted.');
} else {
    setFlash('danger', 'Transaction not found.');
}

redirect('dashboard.php');
