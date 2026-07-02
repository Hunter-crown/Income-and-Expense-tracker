<?php
/**
 * includes/header.php
 * Expects $pageTitle to optionally be set before including.
 */
$pageTitle = $pageTitle ?? 'Expense Tracker';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= clean($pageTitle) ?> | Expense Tracker</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<header class="navbar">
    <div class="navbar-inner">
        <a class="brand" href="<?= isLoggedIn() ? 'dashboard.php' : 'login.php' ?>">💰 Expense Tracker</a>
        <nav>
            <?php if (isLoggedIn()): ?>
                <a href="dashboard.php">Dashboard</a>
                <a href="add_expense.php">Add Expense</a>
                <span class="navbar-user">Hi, <?= clean($_SESSION['user_name']) ?></span>
                <a href="logout.php" class="btn-link">Logout</a>
            <?php else: ?>
                <a href="login.php">Login</a>
                <a href="register.php">Register</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main class="container">
    <?php $flash = getFlash(); if ($flash): ?>
        <div class="alert alert-<?= clean($flash['type']) ?>"><?= clean($flash['message']) ?></div>
    <?php endif; ?>
