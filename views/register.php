<?php
session_start();
require_once '../db/db.php';

$message = '';
$showPopup = false;
$popupText = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = trim($_POST['role'] ?? '');
    $unique_id = trim($_POST['unique_id'] ?? '');

    // Validate name: only capital letters, max 20 characters, no special characters or numbers
    if (!empty($name) && (!preg_match('/^[A-Z\s]+$/', $name) || strlen($name) > 20)) {
        $message = "Name must contain only capital letters and spaces, maximum 20 characters.";
    } elseif (!empty($email) && strlen($email) > 24) {
        $message = "Email must not exceed 24 characters.";
    } elseif (!empty($password) && strlen($password) > 14) {
        $message = "Password must not exceed 14 characters.";
    } elseif (!empty($unique_id) && (!preg_match('/^[A-Za-z0-9]{8}$/', $unique_id))) {
        $message = "Employee ID must be exactly 8 letters or numbers.";
    } elseif (empty($name) || empty($email) || empty($password) || empty($unique_id) || !in_array($role, ['officer', 'engineer'])) {
        $message = "Please fill in all fields and select a valid role.";
    } else {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        try {
            $stmt = $pdo->prepare("INSERT INTO cred (name, email, password, role, unique_id) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$name, $email, $hashed_password, $role, $unique_id]);
            
            $popupText = "Registration successful! Your registration is pending admin approval.";
            $showPopup = true;
        } catch (PDOException $e) {
            if ($e->errorInfo[1] == 1062) {
                $message = "Error: This email or Employee ID is already registered.";
            } else {
                $message = "An error occurred: " . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Complaint Monitoring System</title>
    <link rel="stylesheet" href="/css/style.css">
    <style> body { zoom: 0.9; } </style>
</head>
<body style="margin: 0; padding: 0; height: 80vh; overflow: hidden; font-family: 'Segoe UI', sans-serif;">
    <div style="display: flex; justify-content: space-between; align-items: center; background: rgba(29,112,184,0.46); color: white; position: relative; z-index: 5;">
        <img src="/img/logoo.png" alt="Company Logo" style="height: 100px;"><h1>Register To Access System</h1>
        <div id="dateDisplay" style="margin-right: 20px; font-size: 1.1rem; font-weight: 500;"></div>
    </div>
    <script>
        document.getElementById('dateDisplay').textContent = new Date().toLocaleDateString('en-IN', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
    </script>
    <div style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: url('/img/secl_bg.webp') no-repeat center center; background-size: cover; filter: blur(8px); z-index: -1;"></div>

    <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); width: 100%; max-width: 400px; display: flex; flex-direction: column; align-items: center;">
        <h1 style="text-align: center; color: #fff; font-size: 2rem; font-weight: 700;">
            <a style="color: white; text-decoration: none; font-weight: 500" href="/views/register.php">REGISTER</a><hr style="width: 100%; border: 1px solid #fff;">
        </h1>
        <?php if ($message): ?>
            <p style="background: rgba(255,0,0,0.2); border-radius: 8px; color: #fff; text-align: center; padding: 10px 15px; margin-bottom: 10px;"><?= htmlspecialchars($message) ?></p>
        <?php endif; ?>
        <form method="POST" action="register.php" style="display: flex; flex-direction: column; gap: 15px; width: 100%;">
            <input type="text" name="name" placeholder="Enter your name" required maxlength="20" pattern="[A-Z\s]+" title="Only capital letters and spaces allowed, maximum 20 characters" style="padding: 12px; border: none; border-radius: 60px; font-size: 1rem; width: 100%; background: rgba(255,255,255,0.85); outline: none; text-transform: uppercase;" oninput="this.value = this.value.toUpperCase().replace(/[^A-Z\s]/g, '')">
            <input type="email" name="email" placeholder="Enter your email" required maxlength="24" title="Maximum 24 characters allowed" style="padding: 12px; border: none; border-radius: 60px; font-size: 1rem; width: 100%; background: rgba(255,255,255,0.85); outline: none;">
            <input type="password" name="password" placeholder="Create a password" required maxlength="14" title="Maximum 14 characters allowed" style="padding: 12px; border: none; border-radius: 60px; font-size: 1rem; width: 100%; background: rgba(255,255,255,0.85); outline: none;">
            <input type="text" name="unique_id" placeholder="Employee ID" required maxlength="8" minlength="8" pattern="[A-Za-z0-9]{8}" title="Exactly 8 letters or numbers" style="padding: 12px; border: none; border-radius: 60px; font-size: 1rem; width: 100%; background: rgba(255,255,255,0.85); outline: none;" oninput="this.value = this.value.replace(/[^A-Za-z0-9]/g, '').slice(0,8)">
            <select name="role" required style="padding: 12px; border: none; border-radius: 60px; font-size: 1rem; width: 100%; background: rgba(255,255,255,0.85); outline: none;">
                <option value="">-- Select Role --</option>
                <option value="officer">Officer</option>
                <option value="engineer">Engineer</option>
            </select>
            <button type="submit" style="padding: 12px; background-color: rgba(29, 112, 184, 0.85); color: white; border: none; border-radius: 80px; font-size: 1.1rem; font-weight: bold;">Register</button>
            <p style="text-align: center; color: #fff; font-size: 1.1rem; margin-top: 10px;">Already have an account? <a href="/views/login.php" style="color: #fff;">Login</a></p>
            <p style="text-align: center; color: #fff; font-size: 1.1rem;">Want to check your status? <a href="/views/check_status.php" style="color: #fff;">Check Status</a></p>
        </form>
    </div>

    <?php if ($showPopup): ?>
        <script>
            alert("<?= addslashes($popupText) ?>");
            window.location.href = "/views/login.php";
        </script>
    <?php endif; ?>
</body>
</html>