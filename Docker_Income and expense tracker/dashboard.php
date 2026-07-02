<?php
require_once 'config.php';
require_once 'includes/functions.php';
requireLogin();

$userId = $_SESSION['user_id'];

$filterMonth = $_GET['month'] ?? date('Y-m');
$filterType = $_GET['type'] ?? '';
$filterCategory = $_GET['category'] ?? '';

$sql = 'SELECT * FROM expenses WHERE user_id = :user_id';
$params = ['user_id' => $userId];

if ($filterMonth !== '') {
    $sql .= ' AND DATE_FORMAT(expense_date, "%Y-%m") = :month';
    $params['month'] = $filterMonth;
}
if ($filterType !== '') {
    $sql .= ' AND transaction_type = :type';
    $params['type'] = $filterType;
}
if ($filterCategory !== '') {
    $sql .= ' AND category = :category';
    $params['category'] = $filterCategory;
}
$sql .= ' ORDER BY expense_date DESC, id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$transactions = $stmt->fetchAll();

$incomeMonth = 0;
$expenseMonth = 0;
foreach ($transactions as $transaction) {
    if (($transaction['transaction_type'] ?? 'expense') === 'income') {
        $incomeMonth += (float)$transaction['amount'];
    } else {
        $expenseMonth += (float)$transaction['amount'];
    }
}

$stmtAll = $pdo->prepare('SELECT COALESCE(SUM(CASE WHEN transaction_type = "income" THEN amount ELSE 0 END),0) AS income_total, COALESCE(SUM(CASE WHEN transaction_type = "expense" THEN amount ELSE 0 END),0) AS expense_total, COUNT(*) AS cnt FROM expenses WHERE user_id = ?');
$stmtAll->execute([$userId]);
$overall = $stmtAll->fetch();

$pageTitle = 'Dashboard';
require_once 'includes/header.php';
?>

<div class="page-head">
    <h1>Your Income &amp; Expenses</h1>
    <a href="add_expense.php" class="btn btn-primary">+ Add Transaction</a>
</div>

<div class="summary-cards">
    <div class="card">
        <span class="card-label">Selected Month Income</span>
        <span class="card-value"><?= formatCurrency($incomeMonth) ?></span>
    </div>
    <div class="card">
        <span class="card-label">Selected Month Expenses</span>
        <span class="card-value"><?= formatCurrency($expenseMonth) ?></span>
    </div>
    <div class="card">
        <span class="card-label">Net Balance</span>
        <span class="card-value"><?= formatCurrency($incomeMonth - $expenseMonth) ?></span>
    </div>
    <div class="card">
        <span class="card-label">All-Time Entries</span>
        <span class="card-value"><?= (int)$overall['cnt'] ?></span>
    </div>
</div>

<form method="get" action="dashboard.php" class="filter-bar">
    <div class="form-group">
        <label for="month">Month</label>
        <input type="month" id="month" name="month" value="<?= clean($filterMonth) ?>">
    </div>
    <div class="form-group">
        <label for="type">Type</label>
        <select id="type" name="type">
            <option value="">All Types</option>
            <option value="income" <?= $filterType === 'income' ? 'selected' : '' ?>>Income</option>
            <option value="expense" <?= $filterType === 'expense' ? 'selected' : '' ?>>Expense</option>
        </select>
    </div>
    <div class="form-group">
        <label for="category">Category</label>
        <select id="category" name="category">
            <option value="">All Categories</option>
            <?php foreach (allTransactionCategories() as $cat): ?>
                <option value="<?= clean($cat) ?>" <?= $filterCategory === $cat ? 'selected' : '' ?>><?= clean($cat) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button type="submit" class="btn btn-secondary">Filter</button>
    <a href="dashboard.php" class="btn-link">Reset</a>
</form>

<?php if (empty($transactions)): ?>
    <p class="empty-state">No transactions found for this period. <a href="add_expense.php">Add your first income or expense</a>.</p>
<?php else: ?>
    <div class="table-wrapper">
        <table class="expense-table">
            <thead>
            <tr>
                <th>Date</th>
                <th>Type</th>
                <th>Title</th>
                <th>Category</th>
                <th>Amount</th>
                <th>Method</th>
                <th>Details</th>
                <th>Actions</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($transactions as $transaction): ?>
                <tr>
                    <td><?= clean(date('M j, Y', strtotime($transaction['expense_date']))) ?></td>
                    <td><span class="badge"><?= clean(($transaction['transaction_type'] ?? 'expense') === 'income' ? 'Income' : 'Expense') ?></span></td>
                    <td><?= clean($transaction['title']) ?></td>
                    <td><span class="badge"><?= clean($transaction['category']) ?></span></td>
                    <td><?= formatCurrency($transaction['amount']) ?></td>
                    <td><?= clean($transaction['payment_method'] ?? '—') ?></td>
                    <td>
                        <?php if (!empty($transaction['description'])): ?>
                            <?= clean($transaction['description']) ?>
                        <?php endif; ?>
                        <?php if (!empty($transaction['reference_number'])): ?>
                            <br><small>Ref: <?= clean($transaction['reference_number']) ?></small>
                        <?php endif; ?>
                    </td>
                    <td class="actions">
                        <a href="edit_expense.php?id=<?= (int)$transaction['id'] ?>">Edit</a>
                        <a href="delete_expense.php?id=<?= (int)$transaction['id'] ?>"
                           class="text-danger"
                           onclick="return confirm('Delete this transaction? This cannot be undone.');">Delete</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
