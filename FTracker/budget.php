<?php require_once 'config.php'; 
if (!isLoggedIn()) { header("Location: index.php"); exit(); }
$user_id = $_SESSION['user_id'];
// Handle add budget
$message = '';
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'add') {
    $category = trim($_POST['category']);
    $amount = floatval($_POST['amount']);
    if (!empty($category) && $amount > 0) {
        $stmt = $pdo->prepare("INSERT INTO budgets (user_id, category, amount) VALUES (?, ?, ?)");
        if ($stmt->execute([$user_id, $category, $amount])) {
            $message = '<div class="alert alert-success">Budget added successfully!</div>';
        } else {
            $message = '<div class="alert alert-danger">Error adding budget. Try again.</div>';
        }
    } else {
        $message = '<div class="alert alert-warning">Please enter a valid category and amount greater than 0.</div>';
    }
}
// Fetch budgets
$stmt = $pdo->prepare("SELECT * FROM budgets WHERE user_id = ? ORDER BY category ASC");
$stmt->execute([$user_id]);
$budgets = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Budget - Financial Tracker</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <!-- Sidebar (same as dashboard.php) -->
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
            <li class="nav-item"><a class="nav-link active" href="budget.php">Budget</a></li>
            <li class="nav-item"><a class="nav-link" href="transactions.php">Transaction</a></li>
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
            <h2>Budget Management</h2>
            <?php echo $message; ?>
            
            <!-- Add Budget Form -->
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Add New Budget</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="add">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Category (e.g., Food, Rent)</label>
                                <input type="text" class="form-control" name="category" placeholder="Enter category" required maxlength="100">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Allocated Amount ($)</label>
                                <input type="number" class="form-control" name="amount" placeholder="0.00" step="0.01" min="0.01" required>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary">Add Budget</button>
                    </form>
                </div>
            </div>

            <!-- Budgets List -->
            <div class="card shadow-sm">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0">Your Budgets</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($budgets)): ?>
                        <div class="text-center text-muted py-4">
                            <p>No budgets yet. Add one above to get started!</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>Category</th>
                                        <th>Allocated Amount</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($budgets as $budget): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($budget['category']); ?></td>
                                            <td><strong>$<?php echo number_format($budget['amount'], 2); ?></strong></td>
                                            <td>
                                                <!-- Basic delete button (expand with confirmation/modal in production) -->
                                                <button class="btn btn-sm btn-outline-danger" onclick="deleteBudget(<?php echo $budget['id']; ?>)">Delete</button>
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
        // Basic delete confirmation (you can expand this to actually delete via AJAX/PHP)
        function deleteBudget(id) {
            if (confirm('Are you sure you want to delete this budget?')) {
                // In production, send AJAX request to delete
                alert('Budget deleted! (Simulated - implement actual delete in PHP)');
                location.reload(); // Reload to refresh list
            }
        }
    </script>
</body>
</html>