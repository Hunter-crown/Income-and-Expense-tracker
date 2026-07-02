<?php
require_once 'config.php';
require_once 'includes/functions.php';
requireLogin();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$userId = $_SESSION['user_id'];

$stmt = $pdo->prepare('SELECT * FROM expenses WHERE id = ? AND user_id = ?');
$stmt->execute([$id, $userId]);
$expense = $stmt->fetch();

if (!$expense) {
    setFlash('danger', 'Transaction not found.');
    redirect('dashboard.php');
}

$errors = [];
$transactionType = $expense['transaction_type'] ?? 'expense';
$title = $expense['title'];
$category = $expense['category'];
$amount = $expense['amount'];
$expenseDate = $expense['expense_date'];
$description = $expense['description'];
$paymentMethod = $expense['payment_method'] ?? '';
$referenceNumber = $expense['reference_number'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $transactionType = trim($_POST['transaction_type'] ?? 'expense');
    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $amount = trim($_POST['amount'] ?? '');
    $expenseDate = trim($_POST['expense_date'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $paymentMethod = trim($_POST['payment_method'] ?? '');
    $referenceNumber = trim($_POST['reference_number'] ?? '');
    $removeInvoice = isset($_POST['remove_invoice']);

    if (!in_array($transactionType, ['income', 'expense'], true)) {
        $errors[] = 'Please select a valid transaction type.';
    }
    if ($title === '') {
        $errors[] = 'Title is required.';
    }
    if (!in_array($category, transactionCategories($transactionType), true)) {
        $errors[] = 'Please select a valid category.';
    }
    if (!is_numeric($amount) || (float)$amount <= 0) {
        $errors[] = 'Amount must be a positive number.';
    }
    if ($expenseDate === '' || !DateTime::createFromFormat('Y-m-d', $expenseDate)) {
        $errors[] = 'Please provide a valid date.';
    }

    $invoiceFilename = $expense['invoice_path'];

    if (empty($errors)) {
        try {
            $newUpload = handleInvoiceUpload($_FILES['invoice'] ?? []);
            if ($newUpload) {
                deleteInvoiceFile($invoiceFilename);
                $invoiceFilename = $newUpload;
            } elseif ($removeInvoice) {
                deleteInvoiceFile($invoiceFilename);
                $invoiceFilename = null;
            }
        } catch (Exception $e) {
            $errors[] = $e->getMessage();
        }
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            'UPDATE expenses
             SET title = :title, category = :category, amount = :amount,
                 expense_date = :expense_date, description = :description,
                 invoice_path = :invoice_path, transaction_type = :transaction_type,
                 payment_method = :payment_method, reference_number = :reference_number
             WHERE id = :id AND user_id = :user_id'
        );
        $stmt->execute([
            'title' => $title,
            'category' => $category,
            'amount' => $amount,
            'expense_date' => $expenseDate,
            'description' => $description,
            'invoice_path' => $invoiceFilename,
            'transaction_type' => $transactionType,
            'payment_method' => $paymentMethod,
            'reference_number' => $referenceNumber,
            'id' => $id,
            'user_id' => $userId,
        ]);

        setFlash('success', 'Transaction updated successfully.');
        redirect('dashboard.php');
    }
}

$pageTitle = 'Edit Transaction';
require_once 'includes/header.php';
?>

<div class="form-card">
    <h1>Edit Transaction</h1>

    <?php foreach ($errors as $error): ?>
        <div class="alert alert-danger"><?= clean($error) ?></div>
    <?php endforeach; ?>

    <form method="post" action="edit_expense.php?id=<?= (int)$id ?>" enctype="multipart/form-data" novalidate>
        <input type="hidden" name="id" value="<?= (int)$id ?>">

        <div class="form-group">
            <label for="transaction_type">Type</label>
            <select id="transaction_type" name="transaction_type" required>
                <option value="expense" <?= $transactionType === 'expense' ? 'selected' : '' ?>>Expense</option>
                <option value="income" <?= $transactionType === 'income' ? 'selected' : '' ?>>Income</option>
            </select>
        </div>

        <div class="form-group">
            <label for="title">Title</label>
            <input type="text" id="title" name="title" value="<?= clean($title) ?>" required>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="category">Category</label>
                <select id="category" name="category" required>
                    <option value="">-- Select --</option>
                    <?php foreach (transactionCategories($transactionType) as $cat): ?>
                        <option value="<?= clean($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>><?= clean($cat) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="amount">Amount (₱)</label>
                <input type="number" id="amount" name="amount" step="0.01" min="0.01" value="<?= clean($amount) ?>" required>
            </div>
            <div class="form-group">
                <label for="expense_date">Date</label>
                <input type="date" id="expense_date" name="expense_date" value="<?= clean($expenseDate) ?>" required>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="payment_method">Payment Method</label>
                <select id="payment_method" name="payment_method">
                    <option value="">-- Select --</option>
                    <?php foreach (paymentMethods() as $method): ?>
                        <option value="<?= clean($method) ?>" <?= $paymentMethod === $method ? 'selected' : '' ?>><?= clean($method) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="reference_number">Reference / Receipt No.</label>
                <input type="text" id="reference_number" name="reference_number" value="<?= clean($referenceNumber) ?>" placeholder="Optional reference">
            </div>
        </div>

        <div class="form-group">
            <label for="description">Description (optional)</label>
            <textarea id="description" name="description" rows="3"><?= clean($description) ?></textarea>
        </div>

        <div class="form-group">
            <label>Current Receipt</label>
            <?php if ($expense['invoice_path']): ?>
                <p>
                    <a href="<?= UPLOAD_URL . clean($expense['invoice_path']) ?>" target="_blank" rel="noopener">View current receipt</a>
                    &nbsp;|&nbsp;
                    <label class="inline-checkbox">
                        <input type="checkbox" name="remove_invoice" value="1"> Remove it
                    </label>
                </p>
            <?php else: ?>
                <p class="text-muted">No receipt uploaded.</p>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="invoice">Replace Receipt (optional - JPG, PNG, or PDF, max 5MB)</label>
            <input type="file" id="invoice" name="invoice" accept=".jpg,.jpeg,.png,.pdf">
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Update Transaction</button>
            <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>
