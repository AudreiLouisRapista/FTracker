<?php require_once 'config.php'; 
if (!isLoggedIn()) { header("Location: index.php"); exit(); }
$user_id = $_SESSION['user_id'];

// Handle date range filter (default: current month)
$from_date = $_GET['from_date'] ?? date('Y-m-01');
$to_date = $_GET['to_date'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from_date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to_date)) {
    $from_date = date('Y-m-01');
    $to_date = date('Y-m-d');
}
if (strtotime($from_date) > strtotime($to_date)) {
    $error = 'From date must be before or equal to To date.';
    $from_date = date('Y-m-01');
    $to_date = date('Y-m-d');
}
$days_diff = (strtotime($to_date) - strtotime($from_date)) / (60 * 60 * 24);
if ($days_diff > 90) {
    $error = 'Date range cannot exceed 90 days.';
    $from_date = date('Y-m-01');
    $to_date = date('Y-m-d');
}

// Fetch totals for the date range
$stmt = $pdo->prepare("SELECT 
    SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) as total_income,
    SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) as total_expense
    FROM transactions WHERE user_id = ? AND date BETWEEN ? AND ?");
$stmt->execute([$user_id, $from_date, $to_date]);
$totals = $stmt->fetch();
$total_income = $totals['total_income'] ?? 0;
$total_expense = $totals['total_expense'] ?? 0;
$balance = $total_income - $total_expense;

// Fetch daily data for graph: Income and expenses between dates
$graph_labels = []; $income_data = []; $expense_data = [];
$stmt = $pdo->prepare("SELECT 
    date,
    SUM(CASE WHEN type='income' THEN amount ELSE 0 END) as daily_income,
    SUM(CASE WHEN type='expense' THEN amount ELSE 0 END) as daily_expense
    FROM transactions WHERE user_id = ? AND date BETWEEN ? AND ? 
    GROUP BY date ORDER BY date");
$stmt->execute([$user_id, $from_date, $to_date]);
$daily_totals = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fill all days in range with data or 0
$current_date = new DateTime($from_date);
$end_date = new DateTime($to_date);
while ($current_date <= $end_date) {
    $date_str = $current_date->format('Y-m-d');
    $label = $current_date->format('M d'); // e.g., "Oct 01"
    $graph_labels[] = $label;
    
    $found = false;
    foreach ($daily_totals as $day_data) {
        if ($day_data['date'] === $date_str) {
            $income_data[] = round($day_data['daily_income'], 2);
            $expense_data[] = round($day_data['daily_expense'], 2);
            $found = true;
            break;
        }
    }
    if (!$found) {
        $income_data[] = 0;
        $expense_data[] = 0;
    }
    $current_date->modify('+1 day');
}

// Fetch expense summary for the date range
$stmt = $pdo->prepare("SELECT description as category, SUM(amount) as spent 
    FROM transactions WHERE user_id = ? AND type = 'expense' AND date BETWEEN ? AND ? 
    GROUP BY description ORDER BY spent DESC");
$stmt->execute([$user_id, $from_date, $to_date]);
$expense_summary = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Financial Tracker</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <!-- Sidebar (unchanged) -->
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
            <li class="nav-item"><a class="nav-link" href="transactions.php">Transaction</a></li>
            <li class="nav-item"><a class="nav-link active" href="reports.php">Report</a></li>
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
            <h2>Financial Reports</h2>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-warning"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <!-- Date Range Filter Form -->
            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label">From Date</label>
                            <input type="date" class="form-control" name="from_date" value="<?php echo $from_date; ?>" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">To Date</label>
                            <input type="date" class="form-control" name="to_date" value="<?php echo $to_date; ?>" required>
                        </div>
                        <div class="col-md-6 d-flex align-items-end">
                            <button type="submit" class="btn btn-outline-primary me-2">Filter</button>
                            <a href="reports.php" class="btn btn-outline-secondary me-2">Reset</a>
                            <!-- PDF Export Button (Updated for Date Range) -->
                            <a href="export_pdf.php?from_date=<?php echo urlencode($from_date); ?>&to_date=<?php echo urlencode($to_date); ?>" class="btn btn-success" target="_blank">
                                <i class="bi bi-file-earmark-pdf me-1"></i>Export to PDF
                            </a>
                        </div>
                    </form>
                    <small class="text-muted">Selected Range: <?php echo date('M d, Y', strtotime($from_date)) . ' to ' . date('M d, Y', strtotime($to_date)); ?> (<?php echo $days_diff + 1; ?> days)</small>
                </div>
            </div>

            <!-- Summary Cards (Updated: For Date Range) -->
            <div class="row mb-4">
                <div class="col-md-4">
                    <div class="card text-white bg-success">
                        <div class="card-body">
                            <h5>Total Income (<?php echo date('M d, Y', strtotime($from_date)) . ' - ' . date('M d, Y', strtotime($to_date)); ?>)</h5>
                            <h3>$<?php echo number_format($total_income, 2); ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card text-white bg-danger">
                        <div class="card-body">
                            <h5>Total Expenses</h5>
                            <h3>$<?php echo number_format($total_expense, 2); ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card text-white bg-primary">
                        <div class="card-body">
                            <h5>Net Balance (Savings)</h5>
                            <h3>$<?php echo number_format($balance, 2); ?></h3>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Line Graph Card (Daily Income & Expenses for Date Range) -->
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0">Daily Income & Expenses (<?php echo date('M d, Y', strtotime($from_date)) . ' - ' . date('M d, Y', strtotime($to_date)); ?>)</h5>
                </div>
                <div class="card-body">
                    <?php if ($total_income + $total_expense == 0): ?>
                        <div class="text-center text-muted py-4">
                            <p>No transactions in the selected date range. Adjust dates or add transactions to see trends!</p>
                        </div>
                    <?php else: ?>
                        <canvas id="reportsChart" height="100"></canvas>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Expense Summary Table -->
            <div class="card shadow-sm">
                <div class="card-header bg-warning text-dark">
                    <h5 class="mb-0">Expenses by Category (<?php echo date('M d, Y', strtotime($from_date)) . ' - ' . date('M d, Y', strtotime($to_date)); ?>)</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($expense_summary)): ?>
                        <div class="text-center text-muted py-4">
                            <p>No expenses for this period.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Category</th>
                                        <th>Spent ($)</th>
                                        <th>Percentage</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($expense_summary as $item): ?>
                                        <?php $percent = $total_expense > 0 ? round(($item['spent'] / $total_expense) * 100, 1) : 0; ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($item['category']); ?></td>
                                            <td>$<?php echo number_format($item['spent'], 2); ?></td>
                                            <td>
                                                <div class="progress" style="height: 20px;">
                                                    <div class="progress-bar bg-danger" style="width: <?php echo $percent; ?>%;"></div>
                                                </div>
                                                <?php echo $percent; ?>%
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
        // Reports Line Graph: Daily Income & Expenses
        <?php if ($total_income + $total_expense > 0): ?>
        const ctxReports = document.getElementById('reportsChart').getContext('2d');
        const reportsChart = new Chart(ctxReports, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($graph_labels); ?>,
                datasets: [
                    {
                        label: 'Income ($)',
                        data: <?php echo json_encode($income_data); ?>,
                        borderColor: '#28a745',
                        backgroundColor: 'rgba(40, 167, 69, 0.1)',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.4,
                        yAxisID: 'y'
                    },
                    {
                        label: 'Expenses ($)',
                        data: <?php echo json_encode($expense_data); ?>,
                        borderColor: '#dc3545',
                        backgroundColor: 'rgba(220, 53, 69, 0.1)',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.4,
                        yAxisID: 'y'
                    }
                ]
            },
            options: {
                responsive: true,
                interaction: { mode: 'index', intersect: false },
                scales: {
                    y: {
                        type: 'linear',
                        display: true,
                        position: 'left',
                        beginAtZero: true,
                        grid: { color: 'rgba(0,0,0,0.1)' },
                        title: { display: true, text: 'Amount ($)' }
                    },
                    x: {
                        grid: { color: 'rgba(0,0,0,0.1)' },
                        title: { display: true, text: 'Date' }
                    }
                },
                plugins: {
                    legend: { display: true, position: 'top' },
                    tooltip: { mode: 'index', intersect: false }
                }
            }
        });
        <?php endif; ?>
    </script>
</body>
</html>