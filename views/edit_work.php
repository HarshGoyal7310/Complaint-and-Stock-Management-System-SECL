<?php
//startorresumethesessionn
session_start();
header('Content-Type: application/json');
//settheuotputtojsonn
//cuzbeingcalledviaajaxx

require_once '../db/db.php';
//setuppdotointeractwithwiththedbb

//onlyallowengineertoaccess
//checkifrolesettoengineer
if (!isset($_SESSION['user'], $_SESSION['role']) || $_SESSION['role'] !== 'engineer') {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

//verifyifcomplaintidpresetinurll
if (!isset($_GET['id'])) {
    echo json_encode(['success' => false, 'error' => 'Complaint ID not specified']);
    exit;
}

$complaint_id = $_GET['id'];

// Check if it's a JSON request (for engineer signing)
$input = json_decode(file_get_contents('php://input'), true);

$engineer_sign_only = false;
if ($input && isset($input['engineer_sign'])) {
    $engineer_sign_value = $_SESSION['user']['username']; // Use session username for signing
    $engineer_sign_only = true;
} else {
    // Existing logic for form submission
    $work_description = trim($_POST['work_description'] ?? '');
    date_default_timezone_set('Asia/Kolkata');
    $complaint_close_date = date('Y-m-d'); // Use current system date
    $engineer_sign_value = $_SESSION['user']['username']; // Use session username for signing
}

try {
    $stmt = $pdo->prepare("SELECT * FROM cwceo WHERE complaint_id = ?");
    $stmt->execute([$complaint_id]);
    $work = $stmt->fetch();

    if ($engineer_sign_only) {
        $complaint_close_date = date('Y-m-d'); // Set current date for engineer sign-off

        // Recalculate days_taken_to_resolve for engineer_sign_only path
        $stmtComplaintDate = $pdo->prepare("SELECT complaint_date FROM ccdrc WHERE complaint_id = ?");
        $stmtComplaintDate->execute([$complaint_id]);
        $complaintData = $stmtComplaintDate->fetch(PDO::FETCH_ASSOC);

        $days_taken_to_resolve = null;
        if ($complaintData && $complaintData['complaint_date'] && $complaint_close_date) {
            $date1 = new DateTime($complaintData['complaint_date']);
            $date2 = new DateTime($complaint_close_date);
            $interval = $date1->diff($date2);
            $days_taken_to_resolve = max(0, $interval->days + 1);
        }

        if ($work) {
            $update = $pdo->prepare("UPDATE cwceo SET engineer_sign = ?, complaint_close_date = ? WHERE complaint_id = ?");
            $update->execute([$engineer_sign_value, $complaint_close_date, $complaint_id]);
            error_log("Engineer signed complaint $complaint_id. Close Date saved: $complaint_close_date");
        } else {
            // If no work record exists, create one with just the engineer sign and close date
            $insert = $pdo->prepare("INSERT INTO cwceo (complaint_id, engineer_sign, complaint_close_date) VALUES (?, ?, ?)");
            $insert->execute([$complaint_id, $engineer_sign_value, $complaint_close_date]);
            error_log("Engineer signed new complaint $complaint_id. Close Date saved: $complaint_close_date");
        }
        echo json_encode([
            'success' => true,
            'engineer_sign' => $engineer_sign_value,
            'complaint_close_date' => date('d-m-Y', strtotime($complaint_close_date)), // Format for display
            'days_taken_to_resolve' => $days_taken_to_resolve // Include days_taken_to_resolve
        ]);
    } else {
        if (empty($work_description) || empty($complaint_close_date)) {
            echo json_encode(['success' => false, 'error' => 'Work description and close date are required.']);
            exit;
        }

        if ($work) {
            $update = $pdo->prepare("UPDATE cwceo SET work_description = ?, complaint_close_date = ?, engineer_sign = ? WHERE complaint_id = ?");
            $update->execute([$work_description, $complaint_close_date, $engineer_sign_value, $complaint_id]);
        } else {
            $insert = $pdo->prepare("INSERT INTO cwceo (complaint_id, work_description, complaint_close_date, engineer_sign) VALUES (?, ?, ?, ?)");
            $insert->execute([$complaint_id, $work_description, $complaint_close_date, $engineer_sign_value]);
        }

        // Recalculate days_taken_to_resolve
        $stmtComplaintDate = $pdo->prepare("SELECT complaint_date FROM ccdrc WHERE complaint_id = ?");
        $stmtComplaintDate->execute([$complaint_id]);
        $complaintData = $stmtComplaintDate->fetch(PDO::FETCH_ASSOC);

        $days_taken_to_resolve = null;
        if ($complaintData && $complaintData['complaint_date'] && $complaint_close_date) {
            $date1 = new DateTime($complaintData['complaint_date']);
            $date2 = new DateTime($complaint_close_date);
            $interval = $date1->diff($date2);
            $days_taken_to_resolve = max(0, $interval->days + 1);
        }

        echo json_encode([
            'success' => true,
            'new_work_description' => $work_description,
            'complaint_close_date' => $complaint_close_date,
            'engineer_sign' => $engineer_sign_value,
            'days_taken_to_resolve' => $days_taken_to_resolve
        ]);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}