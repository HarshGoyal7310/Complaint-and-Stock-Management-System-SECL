<?php
session_start();

// Simple test login for debugging
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $test_code = $_POST['test_code'] ?? '';
    $test_role = $_POST['test_role'] ?? '';
    
    if ($test_code === 'test123' && in_array($test_role, ['officer', 'engineer', 'stockmanager'])) {
        $_SESSION['user'] = [
            'username' => 'Test User',
            'unique_code' => 'test123'
        ];
        $_SESSION['role'] = $test_role;
        
        echo "<p style='color: green;'>Session set successfully!</p>";
        echo "<p>User: " . $_SESSION['user']['username'] . "</p>";
        echo "<p>Role: " . $_SESSION['role'] . "</p>";
        echo "<p><a href='/index.php'>Go to Home Page</a></p>";
        echo "<p><a href='/views/stock.php'>Go to Stock Page</a></p>";
        echo "<p><a href='/debug_session.php'>Check Session Debug</a></p>";
    } else {
        echo "<p style='color: red;'>Invalid test credentials!</p>";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Test Login</title>
</head>
<body>
    <h2>Test Login (For Debugging)</h2>
    <form method="POST">
        <p>Use code: test123</p>
        <input type="text" name="test_code" placeholder="Enter test123" required><br><br>
        <select name="test_role" required>
            <option value="">Select Role</option>
            <option value="officer">Officer</option>
            <option value="engineer">Engineer</option>
            <option value="stockmanager">Stock Manager</option>
        </select><br><br>
        <button type="submit">Test Login</button>
    </form>
    
    <hr>
    <p><a href="/views/login.php">Back to Main Login</a></p>
    <p><a href="/debug_session.php">Check Session Status</a></p>
</body>
</html>
