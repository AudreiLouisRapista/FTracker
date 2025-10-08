<?php require_once 'config.php'; 
if (isLoggedIn()) { header("Location: dashboard.php"); exit(); }
$error = ''; $success = '';
if ($_POST) {
    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    try {
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
        $stmt->execute([$username, $email, $password]);
        $success = "Account created! <a href='index.php'>Login now</a>";
    } catch (PDOException $e) {
        $error = "Username or email already exists!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up - Financial Tracker</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body class="bg-light">
    <div class="container d-flex justify-content-center align-items-center vh-100">
        <div class="card shadow-lg" style="width: 400px;">
            <div class="card-body p-5">
                <div class="text-center mb-4">
                    <!-- SVG Icon -->
                    <svg width="80" height="80" viewBox="0 0 80 80" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <rect x="10" y="20" width="60" height="40" rx="5" fill="#0d6efd"/>
                        <path d="M10 30H70" stroke="white" stroke-width="3"/>
                        <circle cx="65" cy="40" r="8" fill="#28a745"/>
                    </svg>
                    <h2 class="mt-3">Financial Tracker</h2>
                    <p class="text-muted">Create a new account</p>
                </div>
                <form method="POST">
                    <?php if ($error) echo "<div class='alert alert-danger'>$error</div>"; ?>
                    <?php if ($success) echo "<div class='alert alert-success'>$success</div>"; ?>
                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" class="form-control" name="username" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" name="email" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" class="form-control" name="password" required minlength="6">
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Sign Up</button>
                </form>
                <div class="text-center mt-3">
                    <a href="index.php" class="text-decoration-none">Already have an account? Login</a>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="script.js"></script> <!-- For password validation if needed -->
</body>
</html>