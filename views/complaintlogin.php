<?php
session_start();
require_once '../db/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = trim($_POST['role'] ?? '');

    if (empty($email) || empty($password) || empty($role)) {
        $error = "Please fill in all fields.";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM cred WHERE email = ? AND role = ?");
            $stmt->execute([$email, $role]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['password'])) {
                if ($user['approved'] == 1) {
                    $_SESSION['user'] = ['username' => $user['name'], 'unique_code' => $user['unique_id']];
                    $_SESSION['role'] = $user['role'];

                    if ($user['role'] === 'engineer') {
                        header("Location: /views/engineer_dashboard.php");
                    } elseif ($user['role'] === 'officer') {
                        header("Location: /views/officer_dashboard.php");
                    }
                    exit();
                } else {
                    $error = "Your registration is pending admin approval.";
                }
            } else {
                $error = "Invalid credentials or role mismatch.";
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
    <title>Login - Complaint Management</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body style="margin: 0; padding: 0; height: 80vh; overflow: hidden; font-family: 'Segoe UI', sans-serif;">
    <div style="display: flex; justify-content: space-between; align-items: center; background: rgba(29, 112, 184, 0.46); color: white; position: relative; z-index: 5;">
        <img src="/img/logoo.png" alt="Company Logo" style="height: 100px;">
        <h1>COMPLAINT MANAGEMENT SYSTEM</h1>
        <div id="dateDisplay" style="margin-right: 20px; font-size: 1.1rem; font-weight: 500;"></div>
    </div>
    <script>
        document.getElementById('dateDisplay').textContent = new Date().toLocaleDateString('en-IN', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
    </script>
    <div style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: url('/img/secl_bg.webp') no-repeat center center; background-size: cover; filter: blur(8px); z-index: -1;"></div>

    <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); width: 100%; max-width: 350px; padding: 20px;">
        <h1 style="text-align: center; color: #fff; font-size: 2rem; font-weight: 700;">
            <a style="color: white; text-decoration: none; font-weight: 500" href="/views/login.php">LOGIN</a>
            <hr style="width: 50%; border: 1px solid #fff;">
            <a style="color: white; text-decoration: none; font-weight: 500" href="/views/register.php">REGISTER</a>
        </h1>

        <?php if ($error): ?>
            <p style="background: rgba(255, 0, 0, 0.2); padding: 10px; border-radius: 6px; color: #fff; text-align: center;"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <form method="POST" action="complaintlogin.php" style="display: flex; flex-direction: column; gap: 16px;">
            <input type="email" name="email" placeholder="Enter Email" required style="padding: 12px; border-radius: 60px; border: none; font-size: 1rem;">
            <input type="password" name="password" placeholder="Enter Password" required style="padding: 12px; border-radius: 60px; border: none; font-size: 1rem;">
            <select name="role" required style="padding: 12px; border-radius: 60px; border: none; font-size: 1rem;">
                <option value="">-- Select Role --</option>
                <option value="officer">Officer</option>
                <option value="engineer">Engineer</option>
            </select>
            <button type="submit" style="padding: 12px; background-color: rgba(29, 112, 184, 0.85); color: white; border: none; border-radius: 80px; font-size: 1.1rem; font-weight: bold;">Login</button>
            <p style="text-align: center; color: #fff; font-size: 1.1rem;"><a href="/views/check_status.php" style="color: #fff;">Check Registration Status</a></p>
            <p style="text-align: center; color: #fff; font-size: 1.1rem;">
                <a href="/views/login.php" style="color: #fff;">Back to Dashboard</a>
            </p>
        </form>
    </div>
</body>
</html>COMPLAINT MANAGEMENT SYSTEM