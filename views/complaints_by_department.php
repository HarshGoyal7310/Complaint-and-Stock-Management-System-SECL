<?php
session_start();
if (!isset($_SESSION['user'], $_SESSION['role']) || $_SESSION['role'] !== 'officer') {
    header("Location: /index.php");
    exit;
}

require_once '../db/db.php';

$department = isset($_GET['department']) ? $_GET['department'] : '';
if (!$department) {
    echo '<h2>No department selected.</h2>';
    exit;
}

// Fetch complaints for the selected department
$stmt = $pdo->prepare("SELECT c.*, w.officer_sign FROM ccdrc c LEFT JOIN cwceo w ON c.complaint_id = w.complaint_id WHERE c.department = ?");
$stmt->execute([$department]);
$complaints = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Complaints for <?php echo htmlspecialchars($department); ?></title>
    <link rel="stylesheet" href="/css/style.css">
    <style>
        table { border-collapse: collapse; width: 100%; margin: 20px 0; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align: left; }
        th { background: #f1f1f1; }
        .solved { color: #27ae60; }
        .unsolved { color: #e67e22; }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    <h1>Complaints for Department: <?php echo htmlspecialchars($department); ?></h1>
    <a href="/views/officer_dashboard.php">&larr; Back to Dashboard</a>
    <?php if (count($complaints) === 0): ?>
        <p>No complaints found for this department.</p>
    <?php else: ?>
        <table>
            <tr>
                <th>Description</th>
                <th>Date</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
            <?php foreach ($complaints as $row): ?>
                <tr id="complaint-row-<?php echo $row['complaint_id']; ?>">
                    <td><?php echo htmlspecialchars($row['complaint_description'] ?? ''); ?></td>
                    <td>
                        <?php
                        if (!empty($row['complaint_date'])) {
                            $dt = DateTime::createFromFormat('Y-m-d', $row['complaint_date']);
                            echo $dt ? $dt->format('d-m-Y') : htmlspecialchars($row['complaint_date']);
                        } else {
                            echo '';
                        }
                        ?>
                    </td>
                    <td class="<?php echo ($row['officer_sign']) ? 'solved' : 'unsolved'; ?>">
                        <?php echo ($row['officer_sign']) ? 'Solved' : 'Unsolved'; ?>
                    </td>
                    <td>
                        <?php if (!$row['officer_sign']): ?>
                            <button onclick="openSignModal(<?php echo $row['complaint_id']; ?>)">Sign</button>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
    <?php include '../includes/footer.php'; ?>

<!-- Officer Sign Modal -->
<div id="signModal" style="display:none; position:fixed; top:0; left:0; width:100vw; height:100vh; background:rgba(0,0,0,0.4); z-index:1000; align-items:center; justify-content:center;">
    <div style="background:#fff; padding:30px; border-radius:8px; min-width:300px; max-width:90vw; position:relative;">
        <h2>Sign Complaint</h2>
        <form id="signForm" onsubmit="return submitSignForm();">
            <input type="hidden" name="complaint_id" id="modal_complaint_id">
            <p>Are you sure you want to sign this complaint?</p>
            <button type="submit" style="background:#1d70b8; color:#fff; padding:8px 16px; border:none; border-radius:4px;">Sign</button>
            <button type="button" onclick="closeSignModal()" style="margin-left:10px;">Cancel</button>
        </form>
    </div>
</div>

<script>
function openSignModal(complaintId) {
    document.getElementById('modal_complaint_id').value = complaintId;
    document.getElementById('signModal').style.display = 'flex';
}
function closeSignModal() {
    document.getElementById('signModal').style.display = 'none';
}
function submitSignForm() {
    var complaintId = document.getElementById('modal_complaint_id').value;
    fetch('/views/sign_officer.php?id=' + encodeURIComponent(complaintId), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({})
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Complaint signed successfully!');
            const row = document.getElementById('complaint-row-' + complaintId);
            if (row) {
                row.remove();
            }
            closeSignModal();
        } else {
            alert(data.error || 'Error signing complaint.');
        }
    })
    .catch(() => alert('Error signing complaint.'));
    return false;
}
</script>

</body>
</html>
