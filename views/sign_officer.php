<?php
session_start();
require_once '../db/db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_GET['id'])) {
    echo json_encode(['success' => false, 'error' => 'Invalid request.']);
    exit;
}

if (!isset($_SESSION['user']['username']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'officer') {
    echo json_encode(['success' => false, 'error' => 'Unauthorized. Please log in as an officer.']);
    exit;
}

$complaint_id = $_GET['id'];
$officer_sign = $_SESSION['user']['username'];

try {
    // Check if a record for this complaint exists in cwceo
    $checkStmt = $pdo->prepare("SELECT * FROM cwceo WHERE complaint_id = ?");
    $checkStmt->execute([$complaint_id]);
    $existingWork = $checkStmt->fetch();

    if ($existingWork) {
        // If a record exists, update it
        $stmt = $pdo->prepare("UPDATE cwceo SET officer_sign = ?, complaint_close_date = ? WHERE complaint_id = ?");
        date_default_timezone_set('Asia/Kolkata');
    $stmt->execute([$officer_sign, date('Y-m-d'), $complaint_id]);
    } else {
        // If no record exists, insert a new one
        $stmt = $pdo->prepare("INSERT INTO cwceo (complaint_id, officer_sign, complaint_close_date) VALUES (?, ?, ?)");
        $stmt->execute([$complaint_id, $officer_sign, date('Y-m-d')]);
    }

    // Recalculate days_taken_to_resolve for the response
    $stmtComplaintDate = $pdo->prepare("SELECT complaint_date FROM ccdrc WHERE complaint_id = ?");
    $stmtComplaintDate->execute([$complaint_id]);
    $complaintData = $stmtComplaintDate->fetch(PDO::FETCH_ASSOC);

    $days_taken_to_resolve = null;
    $complaint_close_date_formatted = date('d-m-Y'); // Current date for display
    if ($complaintData && $complaintData['complaint_date']) {
        $date1 = new DateTime($complaintData['complaint_date']);
        $date2 = new DateTime(date('Y-m-d')); // Use current date for calculation
        $interval = $date1->diff($date2);
        $days_taken_to_resolve = max(0, $interval->days + 1);
    }

    if ($stmt->rowCount() > 0 || ($existingWork && !empty($existingWork['officer_sign']))) { // Consider success if already signed
        echo json_encode([
            'success' => true,
            'complaint_close_date' => $complaint_close_date_formatted,
            'days_taken_to_resolve' => $days_taken_to_resolve
        ]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to sign complaint.']);
    }

} catch (Exception $e) {
    error_log('Error in sign_officer.php: ' . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'A database error occurred.']);
}

exit;
?>