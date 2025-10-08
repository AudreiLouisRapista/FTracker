<?php require_once 'config.php'; 
if (!isLoggedIn()) { header("Location: index.php"); exit(); }
$user_id = $_SESSION['user_id'];
// Handle add transaction
$message = '';
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'add') {
    $description = trim($_POST['description']);
    $amount = floatval($_POST['amount']);
    $type = $_POST['type'];
    $date = $_POST['date'];
    if (!empty($description) && $amount > 0 && in_array($type, ['income', 'expense']) && !empty($date)) {
        $stmt = $pdo->prepare("INSERT INTO transactions (user_id, description, amount, type, date) VALUES (?, ?, ?, ?, ?)");
        if ($stmt->execute([$user_id, $description, $amount, $type, $date])) {
            $message = '<div class="alert alert-success">Transaction added successfully!</div>';
        } else {
            $message = '<div class="alert alert-danger">Error adding transaction. Try again.</div>';
        }
    } else {
        $message = '<div class="alert alert-warning">Please enter valid details (amount > 0, valid date).</div>';
    }
}
// Fetch transactions
$stmt = $pdo->prepare("SELECT * FROM transactions WHERE user_id = ? ORDER BY date DESC");
$stmt->execute([$user_id]);
$transactions = $stmt->fetchAll();
// Calculate running balance for display
$running_balance = 0;
foreach ($transactions as &$trans) {
    if ($trans['type'] === 'income') {
        $running_balance += $trans['amount'];
    } else {
        $running_balance -= $trans['amount'];
    }
    $trans['balance'] = $running_balance;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transactions - Financial Tracker</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <svg width="40" height="40" viewBox="0 0 80 80" fill="none" xmlns="http://www.w3.org/2000/svg">
                <rect x="10" y="20" width="60" height="40" rx="5" fill="#0d6efd"/>
                <path d="M10 30H70" stroke="white" stroke-width="3"/>
                <circle cx="65" cy="40" r="8" fill="#28a745"/>
            </svg>
            <h5>Financial Tracker</h5>
        </div>
        <ul class="nav flex-column">
            <li class="nav-item"><a class="nav-link" href="dashboard.php">Dashboard</a></li>
            <li class="nav-item"><a class="nav-link" href="budget.php">Budget</a></li>
            <li class="nav-item"><a class="nav-link active" href="transactions.php">Transaction</a></li>
            <li class="nav-item"><a class="nav-link" href="reports.php">Report</a></li>
        </ul>
        <div class="sidebar-footer">
            <a href="logout.php" class="btn btn-outline-danger w-100" onclick="return confirmLogout();">Logout</a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
            <div class="container-fluid">
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarToggle">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="ms-auto">
                    <span>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</span>
                </div>
            </div>
        </nav>
        <div class="container mt-4">
            <h2>Transaction Management</h2>
            <?php echo $message; ?>
            
            <!-- Add Transaction Form -->
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Add New Transaction</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="add">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Description</label>
                                <input type="text" class="form-control" name="description" placeholder="e.g., Grocery shopping" required maxlength="255">
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Amount ($)</label>
                                <input type="number" class="form-control" name="amount" placeholder="0.00" step="0.01" min="0.01" required>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Type</label>
                                <select class="form-select" name="type" required>
                                    <option value="">Select Type</option>
                                    <option value="income">Income</option>
                                    <option value="expense">Expense</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Date</label>
                                <input type="date" class="form-control" name="date" value="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary">Add Transaction</button>
                    </form>
                </div>
            </div>

            <!-- Transactions List -->
            <div class="card shadow-sm">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0">Your Transactions</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($transactions)): ?>
                        <div class="text-center text-muted py-4">
                            <p>No transactions yet. Add one above to get started!</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Description</th>
                                        <th>Amount</th>
                                        <th>Type</th>
                                        <th>Balance</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($transactions as $trans): ?>
                                        <tr>
                                            <td><?php echo date('M j, Y', strtotime($trans['date'])); ?></td>
                                            <td><?php echo htmlspecialchars($trans['description']); ?></td>
                                            <td class="<?php echo $trans['type'] === 'income' ? 'text-success' : 'text-danger'; ?>">
                                                <?php echo $trans['type'] === 'income' ? '+' : '-'; ?>$<?php echo number_format($trans['amount'], 2); ?>
                                            </td>
                                            <td><span class="badge bg-<?php echo $trans['type'] === 'income' ? 'success' : 'danger'; ?>"><?php echo ucfirst($trans['type']); ?></span></td>
                                            <td><strong>$<?php echo number_format($trans['balance'], 2); ?></strong></td>
                                            <td>
                                                <button class="btn btn-sm btn-outline-danger" onclick="deleteTransaction(<?php echo $trans['id']; ?>)">Delete</button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="script.js"></script>
    <script>
        function deleteTransaction(id) {
            if (confirm('Are you sure you want to delete this transaction?')) {
                // In production, send AJAX to delete
                alert('Transaction deleted! (Simulated - implement actual delete in PHP)');
                location.reload();
            }
        }
    </script>
</body>
</html>