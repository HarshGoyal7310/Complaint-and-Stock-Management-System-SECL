<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user']) || !isset($_SESSION['role'])) {
    header("Location: /views/login.php");
    exit();
}

require_once 'db/db.php';
include 'includes/header.php';


$filterClause = "";
$params = [];
$pageTitle = "Unsolved Complaints";

// For officers, filter by the new code column in cwceo.
if (isset($_SESSION['role']) && $_SESSION['role'] === 'officer') {
    $filterClause = " AND w.code = ? ";
    $params[] = $_SESSION['user']['unique_code'];
}

if (isset($_GET['search']) && trim($_GET['search']) !== '') {
    $searchTerm = trim($_GET['search']);
    if ($searchTerm === 'unsigned') {
        $pageTitle = "Pending Complaints";
        $whereClause = "";
        if (isset($_SESSION['role']) && $_SESSION['role'] === 'engineer') {
            // Engineer sees complaints they haven't signed
            $whereClause = "WHERE (w.engineer_sign IS NULL OR w.engineer_sign = '')";
        } elseif (isset($_SESSION['role']) && $_SESSION['role'] === 'officer') {
            // Officer sees complaints signed by engineer but not by officer
            $whereClause = "WHERE (w.engineer_sign IS NOT NULL AND w.engineer_sign != '') AND (w.officer_sign IS NULL OR w.officer_sign = '')";
        } else {
            // Default for other roles or if role is not set (shouldn't happen with login check)
            $whereClause = "WHERE (w.officer_sign IS NULL OR w.officer_sign = '')";
        }

        $query = "
            SELECT c.*, w.work_description, w.complaint_close_date, w.engineer_sign, w.officer_sign,
                CASE WHEN w.complaint_close_date IS NOT NULL AND w.complaint_close_date != '0000-000-00' THEN GREATEST(0, DATEDIFF(w.complaint_close_date, c.complaint_date) + 1) ELSE NULL END AS days_taken_to_resolve
            FROM ccdrc c
            LEFT JOIN cwceo w ON c.complaint_id = w.complaint_id

            " . $whereClause . $filterClause . "
            ORDER BY c.complaint_id DESC
        ";
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
    } else if ($searchTerm === 'ALL DEPT') {
        $pageTitle = "All Department Complaints";
        // No department filter, just the officer filter if applicable
        $query = "
            SELECT c.*, w.work_description, w.complaint_close_date, w.engineer_sign, w.officer_sign,
                CASE WHEN w.complaint_close_date IS NOT NULL AND w.complaint_close_date != '0000-000-00' THEN GREATEST(0, DATEDIFF(w.complaint_close_date, c.complaint_date) + 1) ELSE NULL END AS days_taken_to_resolve 
            FROM ccdrc c 
            LEFT JOIN cwceo w ON c.complaint_id = w.complaint_id 
 
            WHERE 1 " . $filterClause . "
            ORDER BY c.complaint_id DESC
        ";
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
    }
    else {
        $pageTitle = "Complaints for " . htmlspecialchars($searchTerm);
        $query = "
            SELECT c.*, w.work_description, w.complaint_close_date, w.engineer_sign, w.officer_sign,
                CASE WHEN w.complaint_close_date IS NOT NULL AND w.complaint_close_date != '0000-000-00' THEN GREATEST(0, DATEDIFF(w.complaint_close_date, c.complaint_date) + 1) ELSE NULL END AS days_taken_to_resolve 
            FROM ccdrc c 
            LEFT JOIN cwceo w ON c.complaint_id = w.complaint_id 
 
            WHERE c.department = ? " . $filterClause . "
            ORDER BY c.complaint_id DESC
        ";
        $params = array_merge([$searchTerm], $params);
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
    }
} else {
    // Default to unsolved complaints
    $query = "
        SELECT c.*, w.work_description, w.complaint_close_date, w.engineer_sign, w.officer_sign,
            CASE WHEN w.complaint_close_date IS NOT NULL AND w.complaint_close_date != '0000-000-00' THEN GREATEST(0, DATEDIFF(w.complaint_close_date, c.complaint_date) + 1) ELSE NULL END AS days_taken_to_resolve 
        FROM ccdrc c
        LEFT JOIN cwceo w ON c.complaint_id = w.complaint_id
        WHERE (w.officer_sign IS NULL OR w.officer_sign = '')" . $filterClause . "
        ORDER BY c.complaint_id DESC
    ";
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
}

$complaints = $stmt->fetchAll();
$display_counter = count($complaints);
?>
<style>
/* Copied from all_complaints.php for consistency */
body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); min-height: 100vh; color: #333; }
.container { max-width: 1400px; margin: 0 auto; padding: 2rem; min-height: calc(100vh - 120px); }
.main-title { text-align: center; margin: 2rem 0; font-size: 2.5rem; font-weight: 700; color: #1d70b8; text-shadow: 2px 2px 4px rgba(0,0,0,0.1); }
.complaints-table-container { background: white; border-radius: 16px; box-shadow: 0 8px 32px rgba(0,0,0,0.1); overflow: hidden; margin: 2rem 0; border: 1px solid #e9ecef; }
.complaints-table-scroll { overflow-x: auto; overflow-y: auto; max-height: 70vh; }
.complaints-table { width: 100%; border-collapse: collapse; font-size: 0.95rem; }
.complaints-table thead { background: linear-gradient(135deg, #1d70b8 0%, #005499 100%); color: white; position: sticky; top: 0; z-index: 10; }
.complaints-table th { background: transparent !important; padding: 1rem 0.75rem; font-weight: 600; font-size: 0.9rem; text-align: center; border-right: 1px solid rgba(255,255,255,0.2); white-space: nowrap; }
.complaints-table th:last-child { border-right: none; }
.complaints-table tbody tr { transition: all 0.3s ease; border-bottom: 1px solid #f1f3f5; }
.complaints-table tbody tr:hover { background: #f8f9fa !important; transform: scale(1.005); box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
.complaints-table td { padding: 0.875rem 0.75rem; text-align: center; border-right: 1px solid #f1f3f5; vertical-align: middle; }
.complaints-table td:last-child { border-right: none; }
.footer { background: #2c3e50; color: white; text-align: center; padding: 1rem; margin-top: 2rem; }
/* Custom styles for this page */
.add-work { background-color: #28a745; color: white; border: none; padding: 5px 10px; border-radius: 5px; cursor: pointer; }
.add-work:hover { background-color: #218838; }
textarea { width: 100%; padding: 5px; border-radius: 3px; border: 1px solid #ccc; }
</style>

<div class="container my-4">
    <h2 class="text-center fw-bold text-danger"><?= $pageTitle ?></h2>
    <?php if (count($complaints) > 0): ?>
        <div class="complaints-table-container">
            <div class="complaints-table-scroll">
                <table class="table table-bordered table-striped text-center align-middle complaints-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Department</th>
                            <th>Room No</th>
                            <th>Complaint Description</th>
                            <th style="width: 300px;">Work Description</th>
                            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'officer'): ?>
                            <th>Close Date</th>
                            <?php endif; ?>
                            <th>Engineer's Sign</th>
                            <th>Officer's Sign</th>
                            <th>Days Taken</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($complaints as $complaint): 
                            $stmtWork = $pdo->prepare("SELECT * FROM cwceo WHERE complaint_id = ?");
                            $stmtWork->execute([$complaint['complaint_id']]);
                            $work = $stmtWork->fetch();
                        ?>
                        <tr>
                            <td>
                                <?php
                                if (!empty($complaint['complaint_date'])) {
                                    echo date('d-m-Y', strtotime($complaint['complaint_date']));
                                } else {
                                    echo '';
                                }
                                ?>
                            </td>
                            <td><?= htmlspecialchars($complaint['department'] ?? ''); ?></td>
                            <td><?= htmlspecialchars($complaint['room_no'] ?? ''); ?></td>
                            <td><?= htmlspecialchars($complaint['complaint_description'] ?? ''); ?></td>
                            <td id="work-desc-<?= $complaint['complaint_id']; ?>">
                                <?php if ($work && !empty($work['work_description'])):
                                    echo htmlspecialchars($work['work_description']);
                                 else:
                                    if (isset($_SESSION['user'], $_SESSION['role']) && $_SESSION['role'] === 'engineer'): ?>
                                        <button class="add-work" data-complaint-id="<?= $complaint['complaint_id']; ?>">Add</button>
                                        <div id="form-<?= $complaint['complaint_id']; ?>" style="display:none; margin-top:5px;">
                                            <form class="work-form" method="POST" action="/views/edit_work.php?id=<?= $complaint['complaint_id']; ?>">
                                                <textarea name="work_description" placeholder="Enter work description" maxlength="300" required></textarea>
                                                <br>
                                                <button type="submit">Save</button>
                                            </form>
                                        </div>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'officer'): ?>
                            <td id="close-date-<?= $complaint['complaint_id']; ?>">
                                <?= $work && !empty($work['complaint_close_date']) ? date('d-m-Y', strtotime($work['complaint_close_date'])) : '-'; ?>
                            </td>
                            <?php endif; ?>
                            <td id="engineer-sign-<?= $complaint['complaint_id']; ?>">
                                <?php if (isset($_SESSION['user'], $_SESSION['role']) && $_SESSION['role'] === 'engineer'): ?>
                                    <?php if ($work && !empty($work['engineer_sign'])):
                                        echo 'Signed';
                                     else:
                                        echo 'Not Signed';
                                     endif; ?>
                                <?php else:
                                    echo $work && !empty($work['engineer_sign']) ? 'Signed' : 'Not Signed';
                                 endif; ?>
                            </td>
                            <td id="officer-sign-<?= $complaint['complaint_id']; ?>">
                                <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'officer'): ?>
                                    <?php if ($work && !empty($work['officer_sign'])):
                                        echo 'Signed';
                                     else:
                                        echo '<button class="officer-sign" data-complaint-id="'.$complaint['complaint_id'].'">Sign</button>';
                                     endif; ?>
                                <?php else:
                                    echo $work && !empty($work['officer_sign']) ? 'Signed' : 'Not Signed';
                                 endif; ?>
                            </td>
                            <td id="days-taken-<?= $complaint['complaint_id']; ?>">
                                <?= htmlspecialchars($complaint['days_taken_to_resolve'] ?? '-') ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php else: ?>
        <div class="alert alert-info text-center">No complaints found.</div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>

<script>
document.addEventListener("DOMContentLoaded", function(){
    console.log('page Loaded. Implement notification and validations as needed.');

    document.querySelectorAll(".add-work").forEach(function(button){
        button.addEventListener("click", function(){
            var complaintId = this.getAttribute("data-complaint-id");
            var formDiv = document.getElementById("form-" + complaintId);
            formDiv.style.display = (formDiv.style.display === "none" || formDiv.style.display === "") ? "block" : "none";
        });
    });

    document.querySelectorAll(".work-form").forEach(function(form) {
        form.addEventListener("submit", function(e){
            e.preventDefault();
            var formData = new FormData(form);
            var actionUrl = form.getAttribute('action');
            
            fetch(actionUrl, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if(data.success) {
                    alert('Work details updated successfully');
                    const row = form.closest('tr');
                    if (row) {
                        row.remove();
                    }
                } else {
                    alert('Error: ' + data.error);
                }
            })
            .catch(err => {
                console.error(err);
                alert('An error occurred while saving the data.');
            });
        });
    });

    document.querySelectorAll(".officer-sign").forEach(function(button) {
        button.addEventListener("click", function(){
            var complaintId = this.getAttribute("data-complaint-id");
            fetch("/views/sign_officer.php?id=" + complaintId, {
                method: 'POST'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert("Officer sign updated successfully.");
                    const row = this.closest('tr');
                    if (row) {
                        row.remove();
                    }
                } else {
                    alert("Error: " + data.error);
                }
            })
            .catch(err => {
                console.error(err);
                alert("An error occurred while updating officer sign.");
            });
        });
    });

    document.querySelectorAll(".engineer-sign").forEach(function(button) {
        button.addEventListener("click", function(){
            if(confirm("Are you sure you want to sign this complaint?")) {
                var complaintId = this.getAttribute("data-complaint-id");
                fetch("/views/edit_work.php?id=" + complaintId, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ engineer_sign: '1' })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert("Engineer sign updated successfully.");
                        const row = this.closest('tr');
                        if (row) {
                            row.remove();
                        }
                    } else {
                        alert("Error: " + data.error);
                    }
                })
                .catch(err => {
                    console.error(err);
                    alert("An error occurred while updating engineer sign.");
                });
            }
        });
    });

    document.querySelectorAll(".engineer-sign-checkbox").forEach(function(checkbox) {
        checkbox.addEventListener("change", function(){
            if(this.checked) {
                var complaintId = this.getAttribute("data-complaint-id");
                fetch("/views/edit_work.php?id=" + complaintId, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ engineer_sign: '1' })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert("Engineer sign updated successfully.");
                        checkbox.disabled = true;
                        checkbox.checked = true;
                        // Update displayed close date and days taken
                        document.getElementById("close-date-" + complaintId).textContent = data.complaint_close_date;
                        document.getElementById("days-taken-" + complaintId).textContent = data.days_taken_to_resolve;
                    } else {
                        alert("Error: " + data.error);
                        checkbox.checked = false;
                    }
                })
                .catch(err => {
                    console.error(err);
                    alert("An error occurred while updating engineer sign.");
                    this.checked = false;
                });
            }
        });
    });
});
</script>