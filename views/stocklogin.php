<?php
session_start();
require_once '../db/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = "Please provide both email and password.";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM cred WHERE email = ? AND role = 'stockmanager'");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['password'])) {
                if ($user['approved'] == 1) {
                    $_SESSION['user'] = ['username' => $user['name']];
                    $_SESSION['role'] = $user['role'];
                    header("Location: /views/stock.php");
                    exit();
                } else {
                    // This case should ideally not happen for a pre-approved admin
                    $error = "Your account is not approved.";
                }
            } else {
                $error = "Invalid credentials for Stock Manager.";
            }
        } catch (PDOException $e) {
            $error = "Database error. Please try again later.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Stock Management</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body style="margin: 0; padding: 0; height: 80vh; overflow: hidden; font-family: 'Segoe UI', sans-serif;">
    <div style="display: flex; justify-content: space-between; align-items: center; background: rgba(29, 112, 184, 0.46); color: white; position: relative; z-index: 5;">
        <img src="/img/logoo.png" alt="Company Logo" style="height: 100px;">
        <h1>STOCK MANAGEMENT LOGIN</h1>
        <div id="dateDisplay" style="margin-right: 20px; font-size: 1.1rem; font-weight: 500;"></div>
    </div>
    <script>
        document.getElementById('dateDisplay').textContent = new Date().toLocaleDateString('en-IN', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
    </script>
    <div style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: url('/img/secl_bg.webp') no-repeat center center; background-size: cover; filter: blur(8px); z-index: -1;"></div>

    <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); width: 100%; max-width: 350px; padding: 20px;">
        <h1 style="text-align: center; color: #fff; font-size: 2rem; font-weight: 700;">
            <a style="color: white; text-decoration: none; font-weight: 500" href="/views/stocklogin.php">ADMIN LOGIN</a>
            <hr style="width: 50%; border: 1px solid #fff;">
        </h1>

        <?php if ($error): ?>
            <p style="background: rgba(255, 0, 0, 0.2); padding: 10px; border-radius: 6px; color: #fff; text-align: center;"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <form method="POST" action="stocklogin.php" style="display: flex; flex-direction: column; gap: 16px;">
            <input type="email" name="email" placeholder="Enter Admin Email" required style="padding: 12px; border-radius: 60px; border: none; font-size: 1rem;">
            <input type="password" name="password" placeholder="Enter Password" required style="padding: 12px; border-radius: 60px; border: none; font-size: 1rem;">
            <button type="submit" style="padding: 12px; background-color: rgba(29, 112, 184, 0.85); color: white; border: none; border-radius: 80px; font-size: 1.1rem; font-weight: bold;">Login</button>
        </form>

        <p style="text-align: center; color: #fff; font-size: 1.1rem;">
            <a href="/views/login.php" style="color: white; text-decoration: none;">Back to Dashboard</a>
        </p>
    </div>
</body>
</html>