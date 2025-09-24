<?php
require_once '../db/db.php';

$status_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim($_POST['identifier'] ?? '');

    if (empty($identifier)) {
        $status_message = "Please provide your email or Unique ID.";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT approved FROM cred WHERE email = :email OR unique_id = :unique_id");
            $stmt->execute([':email' => $identifier, ':unique_id' => $identifier]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user) {
                $status_message = $user['approved'] ? "Your registration has been approved." : "Your registration is pending approval.";
            } else {
                $status_message = "No registration found with that identifier.";
            }
        } catch (PDOException $e) {
            $status_message = "A database error occurred. Please try again later.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Check Registration Status</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif;
            background-color: #f4f4f9;
            color: #333;
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }
        .container {
            background-color: #fff;
            padding: 40px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            border: 1px solid #e1e4e8;
            width: 100%;
            max-width: 420px;
            text-align: center;
        }
        h1 {
            font-size: 24px;
            font-weight: 600;
            margin-bottom: 25px;
            color: #24292e;
        }
        .form-group {
            margin-bottom: 20px;
            text-align: left;
        }
        label {
            display: block;
            font-weight: 500;
            margin-bottom: 8px;
            font-size: 14px;
        }
        input[type="text"] {
            width: 100%;
            padding: 10px;
            border: 1px solid #d1d5da;
            border-radius: 6px;
            font-size: 16px;
            box-sizing: border-box; /* Ensures padding doesn't affect width */
        }
        .btn {
            width: 100%;
            padding: 12px;
            background-color: #1976d2;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.2s ease-in-out;
        }
        .btn:hover {
            background-color: #0d47a1;
        }
        .status-message {
            margin-top: 25px;
            padding: 15px;
            border-radius: 6px;
            background-color: #f1f8ff;
            border: 1px solid #c8e1ff;
            color: #0366d6;
            font-weight: 500;
        }
        .back-link {
            display: block;
            margin-top: 25px;
            font-size: 14px;
            color: #0366d6;
            text-decoration: none;
        }
        .back-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Check Your Registration Status</h1>
        <form method="POST" action="check_status.php">
            <div class="form-group">
                <label for="identifier">Enter Your Email or Unique ID:</label>
                <input type="text" id="identifier" name="identifier" required>
            </div>
            <button type="submit" class="btn">Check Status</button>
        </form>

        <?php if (!empty($status_message)): ?>
            <div class="status-message">
                <p><?= htmlspecialchars($status_message) ?></p>
            </div>
        <?php endif; ?>

        <a href="/views/login.php" class="back-link">Return to Login</a>
    </div>
</body>
</html>