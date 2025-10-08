<?php
require_once 'config.php'; 
if (!isLoggedIn()) { 
    header("Location: index.php"); 
    exit(); 
}
$user_id = $_SESSION['user_id'];

// Handle date range (default: current month if not provided)
$from_date = $_GET['from_date'] ?? date('Y-m-01');
$to_date = $_GET['to_date'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from_date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to_date)) {
    die('Invalid date format. Use YYYY-MM-DD.');
}
if (strtotime($from_date) > strtotime($to_date)) {
    die('From date must be before or equal to To date.');
}
$days_diff = (strtotime($to_date) - strtotime($from_date)) / (60 * 60 * 24);
if ($days_diff > 90) {
    die('Date range cannot exceed 90 days.');
}

// Fetch data for the date range
$stmt = $pdo->prepare("SELECT 
    SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) as total_income,
    SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) as total_expense
    FROM transactions WHERE user_id = ? AND date BETWEEN ? AND ?");
$stmt->execute([$user_id, $from_date, $to_date]);
$totals = $stmt->fetch();
$total_income = $totals['total_income'] ?? 0;
$total_expense = $totals['total_expense'] ?? 0;
$balance = $total_income - $total_expense;

$stmt = $pdo->prepare("SELECT description as category, SUM(amount) as spent 
    FROM transactions WHERE user_id = ? AND type = 'expense' AND date BETWEEN ? AND ? 
    GROUP BY description ORDER BY spent DESC");
$stmt->execute([$user_id, $from_date, $to_date]);
$expense_summary = $stmt->fetchAll();

// mPDF Setup (Use Composer autoload if installed; otherwise manual)
if (!class_exists('\Mpdf\Mpdf')) {
    // For Composer: This autoloads mPDF
    if (file_exists(__DIR__ . '/vendor/autoload.php')) {
        require_once __DIR__ . '/vendor/autoload.php';
    } else {
        // Manual fallback: Adjust path if needed (e.g., if mPDF is in a subfolder)
        require_once __DIR__ . '/vendor/mpdf/src/Mpdf.php';
    }
}

// Check if mPDF loaded successfully
if (!class_exists('\Mpdf\Mpdf')) {
    die('mPDF library not found. Please install via Composer (composer require mpdf/mpdf) or download manually to vendor/mpdf/.');
}

// Generate PDF
$mpdf = new \Mpdf\Mpdf([
    'mode' => 'utf-8',
    'format' => 'A4',
    'orientation' => 'P',
    'margin_left' => 15,
    'margin_right' => 15,
    'margin_top' => 20,
    'margin_bottom' => 20,
]);

// HTML Content for PDF (updated for date range)
$period_label = date('M d, Y', strtotime($from_date)) . ' to ' . date('M d, Y', strtotime($to_date));
$html = '
<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12pt; color: #333; line-height: 1.4; }
        h1 { color: #0d6efd; text-align: center; margin-bottom: 10px; font-size: 24pt; }
        h2 { color: #0d6efd; border-bottom: 2px solid #0d6efd; padding-bottom: 5px; margin-top: 30px; }
        .summary { display: flex; justify-content: space-around; margin: 20px 0; flex-wrap: wrap; }
        .summary div { text-align: center; padding: 15px; border-radius: 8px; flex: 1; margin: 5px; min-width: 200px; }
        .summary .income { background: #d4edda; border-left: 5px solid #28a745; }
        .summary .expense { background: #f8d7da; border-left: 5px solid #dc3545; }
        .summary .balance { background: #d1ecf1; border-left: 5px solid #0d6efd; }
        .summary h3 { margin: 0 0 5px 0; font-size: 18pt; }
        .summary .label { font-size: 10pt; color: #666; margin-bottom: 5px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        th { background-color: #0d6efd; color: white; font-weight: bold; }
        tr:nth-child(even) { background-color: #f9f9f9; }
        .percentage { text-align: center; font-weight: bold; color: #dc3545; }
        .footer { text-align: center; margin-top: 30px; font-size: 10pt; color: #999; border-top: 1px solid #ddd; padding-top: 10px; }
        .no-data { text-align: center; font-style: italic; color: #999; padding: 20px; background: #f8f9fa; border-radius: 8px; margin: 20px 0; }
    </style>
</head>
<body>
    <h1>Financial Tracker Report</h1>
    <p style="text-align: center; margin-bottom: 20px;">Generated for: ' . htmlspecialchars($_SESSION['username']) . ' | Period: ' . $period_label . ' | Generated on: ' . date('Y-m-d H:i:s') . '</p>
    
    <h2>Financial Summary (' . $period_label . ')</h2>
    ' . (($total_income + $total_expense == 0) ? '<div class="no-data">No transactions recorded for this period.</div>' : '
    <div class="summary">
        <div class="income">
            <div class="label">Total Income</div>
            <h3>$' . number_format($total_income, 2) . '</h3>
        </div>
        <div class="expense">
            <div class="label">Total Expenses</div>
            <h3>$' . number_format($total_expense, 2) . '</h3>
        </div>
        <div class="balance">
            <div class="label">Net Balance (Savings)</div>
            <h3>$' . number_format($balance, 2) . '</h3>
        </div>
    </div>
    ') . '
    
    <h2>Expenses by Category (' . $period_label . ')</h2>
    ' . (empty($expense_summary) ? '<div class="no-data">No expenses recorded for this period.</div>' : '
    <table>
        <thead>
            <tr>
                <th>Category</th>
                <th>Spent ($)</th>
                <th>Percentage (%)</th>
            </tr>
        </thead>
        <tbody>
            ' . implode('', array_map(function($item) use ($total_expense) {
                $percent = $total_expense > 0 ? round(($item['spent'] / $total_expense) * 100, 1) : 0;
                return '
                <tr>
                    <td>' . htmlspecialchars($item['category']) . '</td>
                    <td>$' . number_format($item['spent'], 2) . '</td>
                    <td class="percentage">' . $percent . '%</td>
                </tr>';
            }, $expense_summary)) . '
        </tbody>
    </table>
    ') . '
    
    <div class="footer">
        <p>This report was generated by Financial Tracker. For questions, contact support.</p>
    </div>
</body>
</html>';

// Write HTML to PDF and output as download
$mpdf->WriteHTML($html);
$filename = 'Financial_Report_' . str_replace('-', '', $from_date) . '_to_' . str_replace('-', '', $to_date) . '.pdf';
$mpdf->Output($filename, 'D'); // 'D' forces download
?>