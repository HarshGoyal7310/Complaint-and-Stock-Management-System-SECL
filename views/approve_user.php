<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'stockmanager') {
    header("Location: /views/stocklogin.php");
    exit();
}

require_once '../db/db.php';

if (isset($_GET['unique_id'])) {
    $user_unique_id = $_GET['unique_id'];

    try {
        $stmt = $pdo->prepare("UPDATE cred SET approved = TRUE WHERE unique_id = ?");
        $stmt->execute([$user_unique_id]);
    } catch (PDOException $e) {
        // Optional: Log error or handle it
    }
}

header("Location: /views/admin_dashboard.php");
exit();