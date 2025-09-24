<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'stockmanager') {
    header("Location: /views/stocklogin.php");
    exit();
}

require_once '../db/db.php';

$stmt = $pdo->query("SELECT name, email, role, unique_id FROM cred WHERE approved = FALSE");
$unapproved_users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - User Approval</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif;
            background-color: #f7f8fa;
            color: #333;
            margin: 0;
        }
        .header {
            background-color: #fff;
            border-bottom: 1px solid #e1e4e8;
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .header h1 {
            font-size: 24px;
            font-weight: 600;
            margin: 0;
            color: #24292e;
        }
        .header .user-info {
            font-size: 16px;
            color: #586069;
        }
        .header .back-link {
            color: #0366d6;
            text-decoration: none;
            font-weight: 600;
            margin-left: 20px;
        }
        .container {
            padding: 40px;
            max-width: 1200px;
            margin: auto;
        }
        .dashboard-title {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 20px;
        }
        .table-container {
            background-color: #fff;
            border: 1px solid #e1e4e8;
            border-radius: 8px;
            overflow: hidden; /* Ensures the border-radius clips the table corners */
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 16px 20px;
            text-align: left;
            border-bottom: 1px solid #e1e4e8;
        }
        th {
            background-color: #f6f8fa;
            font-weight: 600;
            font-size: 14px;
            text-transform: uppercase;
            color: #586069;
        }
        td {
            font-size: 16px;
        }
        tr:last-child td {
            border-bottom: none;
        }
        .btn-approve {
            background-color: #2ea44f;
            color: white;
            padding: 8px 16px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            transition: background-color 0.2s ease-in-out;
            display: inline-block;
        }
        .btn-approve:hover {
            background-color: #22863a;
        }
        .no-users-message {
            padding: 40px;
            text-align: center;
            font-size: 18px;
            color: #586069;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>User Approval</h1>
        <div>
            <span class="user-info">Welcome, <strong><?= htmlspecialchars($_SESSION['user']['username']) ?></strong>!</span>
            <a href="/views/stock.php" class="back-link">Back to Dashboard</a>
        </div>
    </div>

    <div class="container">
        <h2 class="dashboard-title">Pending User Registrations</h2>
        
        <div class="table-container">
            <?php if (empty($unapproved_users)):
                echo "<p class='no-users-message'>There are no pending user registrations at this time.</p>";
            else:
            ?>
                <table>
                    <thead>
                        <tr><th>Name</th><th>Email</th><th>Role</th><th>Unique ID</th><th>Action</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($unapproved_users as $user): ?>
                            <tr>
                                <td><?= htmlspecialchars($user['name']) ?></td>
                                <td><?= htmlspecialchars($user['email']) ?></td>
                                <td><?= htmlspecialchars(ucfirst($user['role'])) ?></td>
                                <td><?= htmlspecialchars($user['unique_id']) ?></td>
                                <td><a href="approve_user.php?unique_id=<?= urlencode($user['unique_id']) ?>" class="btn-approve">Approve</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>